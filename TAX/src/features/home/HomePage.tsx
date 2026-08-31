import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Button, EmptyState, Page } from '@property-system/ui'
import { getEstimate, getTaxProfiles } from '../../api/endpoints'
import { PageLoader, Panel, QueryStatus, ValueLabelBadge } from '../../components/ui'
import { formatCents } from '../../types'

export function HomePage() {
  const { data: profiles, isLoading, error, refetch } = useQuery({
    queryKey: ['tax-profiles'],
    queryFn: getTaxProfiles,
  })

  const [selectedId, setSelectedId] = useState<string | null>(null)
  const activeId = selectedId ?? profiles?.[0]?.id ?? null
  const active = profiles?.find((profile) => profile.id === activeId)

  const { data: estimate, isLoading: estimateLoading } = useQuery({
    queryKey: ['estimate', activeId],
    queryFn: () => getEstimate(activeId!),
    enabled: activeId != null,
  })

  return (
    <Page
      title="Home"
      subtitle={
        profiles?.length
          ? 'Collect facts through the year. Confirm them. Watch the year-end outcome move.'
          : 'Who you are filing for, which year, and the running year-end outcome.'
      }
      actions={
        profiles?.length ? (
          <div className="flex flex-wrap items-center gap-2">
            <select
              aria-label="Tax year profile"
              value={activeId ?? ''}
              onChange={(e) => setSelectedId(e.target.value)}
              className="rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white focus:border-accent focus:outline-none"
            >
              {profiles.map((profile) => (
                <option key={profile.id} value={profile.id}>
                  {profile.entity?.name ?? 'Taxpayer'} · {profile.tax_year?.label ?? 'year'}
                </option>
              ))}
            </select>
            <Link to="/personal-details">
              <Button variant="secondary">Personal details</Button>
            </Link>
            <Link to={activeId ? `/slips?profile=${activeId}` : '/slips'}>
              <Button>Add slip</Button>
            </Link>
          </div>
        ) : undefined
      }
    >
      <QueryStatus
        isLoading={isLoading}
        error={error}
        errorTitle="Could not load tax profiles"
        onRetry={() => {
          void refetch()
        }}
      >
        {!profiles?.length ? (
          <EmptyState
            title="No tax profiles yet"
            description="Open a year for a person or company, then add a slip."
            action={
              <Link to="/people">
                <Button>Add a person or company</Button>
              </Link>
            }
          />
        ) : (
          <Panel title={active ? `${active.entity?.name ?? 'Taxpayer'} · ${active.tax_year?.label}` : 'This year'}>
            {estimateLoading ? (
              <PageLoader />
            ) : estimate ? (
              <div className="space-y-4">
                <div className="flex items-center gap-2">
                  <ValueLabelBadge label={estimate.value_label} />
                  {estimate.wording && <p className="text-sm text-slate-400">{estimate.wording}</p>}
                </div>
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                  <EstimateStat label="Income" cents={estimate.income_cents} />
                  <EstimateStat label="Deductions" cents={estimate.deduction_cents} />
                  <EstimateStat label="Taxable income" cents={estimate.taxable_income_cents} />
                  <EstimateStat label="Expected tax" cents={estimate.tax_payable_cents} />
                </div>
                <div className="grid gap-4 sm:grid-cols-3">
                  <EstimateStat label="Rebates" cents={estimate.rebate_cents} />
                  <EstimateStat label="Medical scheme credit" cents={estimate.msftc_cents} />
                  <EstimateStat label="Additional medical credit" cents={estimate.amtc_cents} />
                </div>
              </div>
            ) : (
              <p className="text-slate-400">No running estimate yet.</p>
            )}
          </Panel>
        )}
      </QueryStatus>
    </Page>
  )
}

function EstimateStat({ label, cents }: { label: string; cents: number }) {
  return (
    <div className="rounded-lg border border-slate-800 p-3">
      <p className="text-xs text-slate-500">{label}</p>
      <p className="text-lg font-semibold text-white">{formatCents(cents)}</p>
    </div>
  )
}
