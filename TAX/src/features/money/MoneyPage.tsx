import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, FieldHint, Input, Page, PageError, PageHeader, parseZaMoneyToCents } from '@property-system/ui'
import {
  confirmTaxLineItem,
  createTaxLineItem,
  getLineCodes,
  getTaxLineItems,
  getTaxProfiles,
  rejectTaxLineItem,
  updateTaxLineItem,
} from '../../api/endpoints'
import { EmptyState, ErrorPanel, PageLoader, Panel, ValueLabelBadge } from '../../components/ui'
import { formatCents, type EntityType, type LineCode, type TaxLineItem } from '../../types'
import {
  confirmedTotalCents,
  EXTRA_FIELD_HELP,
  formatOnFile,
  groupedItr12Sections,
  helpForCode,
  labelForCode,
  type Itr12SectionDef,
} from './itr12Layout'

export function MoneyPage() {
  const queryClient = useQueryClient()
  const { data: profiles } = useQuery({ queryKey: ['tax-profiles'], queryFn: getTaxProfiles })
  const { data: codes } = useQuery({ queryKey: ['tax-line-codes'], queryFn: getLineCodes })
  const [profileId, setProfileId] = useState('')
  const defaultId =
    profiles?.find((profile) => profile.entity?.type === 'personal')?.id ?? profiles?.[0]?.id ?? ''
  const activeId = profileId || defaultId
  const active = profiles?.find((profile) => profile.id === activeId)
  const profileType: EntityType = active?.entity?.type ?? 'personal'
  const yearEnd = active?.tax_year?.end_date ?? active?.end_date ?? ''

  const { data: lines, isLoading, error, refetch } = useQuery({
    queryKey: ['tax-line-items', activeId],
    queryFn: () => getTaxLineItems(activeId),
    enabled: activeId !== '',
  })

  const invalidate = () => {
    queryClient.invalidateQueries({ queryKey: ['tax-line-items'] })
    queryClient.invalidateQueries({ queryKey: ['estimate'] })
  }

  const confirm = useMutation({ mutationFn: confirmTaxLineItem, onSuccess: invalidate })
  const reject = useMutation({ mutationFn: rejectTaxLineItem, onSuccess: invalidate })
  const create = useMutation({ mutationFn: createTaxLineItem, onSuccess: invalidate })

  const proposed = lines?.filter((line) => line.status === 'proposed') ?? []
  const confirmed = lines?.filter((line) => line.status === 'confirmed') ?? []
  const sections = groupedItr12Sections(codes ?? [], profileType)

  async function onSaveSection(e: FormEvent<HTMLFormElement>, sectionCodes: LineCode[]) {
    e.preventDefault()
    if (!activeId || !yearEnd) return
    const formElement = e.currentTarget
    const form = new FormData(formElement)
    const propertyLabel = String(form.get('property_label') || '') || undefined
    const supplier = String(form.get('supplier') || '') || undefined
    const jobs = sectionCodes.flatMap((code) => {
      const cents = parseZaMoneyToCents(form.get(`amount:${code.code}`))
      if (cents == null || cents === 0) return []
      return [
        create.mutateAsync({
          tax_profile_id: activeId,
          code: code.code,
          amount_cents: cents,
          occurred_on: yearEnd,
          supplier,
          property_label: propertyLabel,
        }),
      ]
    })
    if (!jobs.length) return
    await Promise.all(jobs)
    formElement.reset()
  }

  if (error) {
    return (
      <Page
        title="Money"
        subtitle="SARS ITR12 expected fields for this year. Fill the amounts you have; proposed lines wait until you confirm."
      >
        <PageError
          title="Could not load money facts"
          message="Check your connection and try again."
          onRetry={() => {
            void refetch()
          }}
        />
      </Page>
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Money"
        subtitle="SARS ITR12 expected fields for this year. Fill the amounts you have; proposed lines wait until you confirm."
        actions={
          <select
            aria-label="Profile"
            value={activeId}
            onChange={(e) => setProfileId(e.target.value)}
            className="rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white"
          >
            {(profiles ?? []).map((profile) => (
              <option key={profile.id} value={profile.id}>
                {profile.entity?.name} · {profile.tax_year?.label}
              </option>
            ))}
          </select>
        }
      />

      {proposed.length > 0 && (
        <Panel title="Needs confirmation">
          <LineTable
            lines={proposed}
            codes={codes}
            onConfirm={(id) => confirm.mutate(id)}
            onReject={(id) => reject.mutate(id)}
          />
        </Panel>
      )}

      {sections.map((section) => (
        <Itr12SectionForm
          key={section.id}
          section={section}
          lines={confirmed}
          disabled={create.isPending || !activeId || !yearEnd}
          onSubmit={(event) => onSaveSection(event, section.codes)}
        />
      ))}

      {isLoading ? (
        <PageLoader />
      ) : !confirmed.length ? (
        <EmptyState title="No confirmed money facts yet" description="Fill the ITR12 amounts you have; proposed lines wait until you confirm." />
      ) : (
        <Panel title="Confirmed">
          <LineTable lines={confirmed} codes={codes} />
        </Panel>
      )}
    </div>
  )
}

function Itr12SectionForm({
  section,
  lines,
  disabled,
  onSubmit,
}: {
  section: Itr12SectionDef & { codes: LineCode[] }
  lines: TaxLineItem[]
  disabled: boolean
  onSubmit: (e: FormEvent<HTMLFormElement>) => void
}) {
  return (
    <Panel>
      <div className="mb-4 flex items-center gap-2">
        <h2 className="text-sm font-semibold text-white">{section.title}</h2>
        <FieldHint text={section.hint} subject={section.title} />
      </div>
      <form onSubmit={onSubmit} className="space-y-3">
        {section.property && (
          <Input
            name="property_label"
            label="Name of property / description of asset"
            tooltip={EXTRA_FIELD_HELP.property_label}
          />
        )}
        {section.supplierLabel && (
          <Input
            name="supplier"
            label={section.supplierLabel}
            tooltip={section.id === 'donations' ? EXTRA_FIELD_HELP.pbo : EXTRA_FIELD_HELP.medical_scheme}
          />
        )}
        <div className="grid gap-3 sm:grid-cols-2">
          {section.codes.map((code) => {
            const onFile = formatOnFile(confirmedTotalCents(lines, code.code))
            return (
              <div key={code.code}>
                <Input
                  name={`amount:${code.code}`}
                  label={code.label}
                  type="text"
                  inputMode="decimal"
                  min={0}
                  tooltip={helpForCode(code.code)}
                  helperText={onFile ?? (code.direction === 'outflow' && code.deductible ? 'Deductible expenditure' : undefined)}
                />
              </div>
            )
          })}
        </div>
        <Button type="submit" disabled={disabled}>
          Save section for review
        </Button>
      </form>
    </Panel>
  )
}

function LineTable({
  lines,
  codes,
  onConfirm,
  onReject,
}: {
  lines: TaxLineItem[]
  codes?: LineCode[]
  onConfirm?: (id: string) => void
  onReject?: (id: string) => void
}) {
  const queryClient = useQueryClient()
  const save = useMutation({
    mutationFn: ({ id, amount_cents }: { id: string; amount_cents: number }) =>
      updateTaxLineItem(id, { amount_cents }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['tax-line-items'] }),
  })

  return (
    <div className="overflow-x-auto">
      <table className="w-full text-sm">
        <thead className="text-left text-xs text-slate-500">
          <tr>
            <th className="py-2">Date</th>
            <th>Field</th>
            <th>Amount</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          {lines.map((line) => (
            <tr key={line.id} className="border-t border-slate-800">
              <td className="py-2 text-slate-300">{line.occurred_on}</td>
              <td className="text-white">{labelForCode(codes, line.code)}</td>
              <td className="text-white">
                {onConfirm ? (
                  <input
                    defaultValue={(line.amount_cents / 100).toFixed(2)}
                    className="w-28 rounded border border-slate-700 bg-slate-850 px-2 py-1 text-sm"
                    onBlur={(e) => {
                      const cents = parseZaMoneyToCents(e.target.value)
                      if (cents != null && cents !== line.amount_cents) save.mutate({ id: line.id, amount_cents: cents })
                    }}
                  />
                ) : (
                  formatCents(line.amount_cents)
                )}
              </td>
              <td>
                <ValueLabelBadge
                  label={line.status === 'confirmed' ? 'CALCULATED' : 'REQUIRES REVIEW'}
                />
              </td>
              <td className="text-right">
                {onConfirm && (
                  <Button size="sm" className="mr-2" onClick={() => onConfirm(line.id)}>
                    Confirm
                  </Button>
                )}
                {onReject && (
                  <Button size="sm" variant="ghost" onClick={() => onReject(line.id)}>
                    Reject
                  </Button>
                )}
                {line.review_reason && <p className="mt-1 text-xs text-amber-400">{line.review_reason}</p>}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
