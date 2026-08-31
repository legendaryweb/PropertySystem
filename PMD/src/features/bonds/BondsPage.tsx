import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { Button, Input, formBondTermMonths, formMoneyCents, parseZaPercentToBps } from '@property-system/ui'
import { createBond, getBonds, getProperties } from '../../api/endpoints'
import { useActiveEntity } from '../entities/useActiveEntity'
import { EntityChrome } from '../entities/EntityChrome'
import { EmptyState, Panel, QueryStatus } from '../../components/ui'
import { formatTermMonths, formatZar } from '../../types'
import { useState, type FormEvent } from 'react'

export function BondsPage() {
  const queryClient = useQueryClient()
  const { activeId } = useActiveEntity()
  const entityId = activeId
  const { data: properties } = useQuery({
    queryKey: ['properties', entityId],
    queryFn: () => getProperties(entityId),
    enabled: entityId !== '',
  })
  const { data: bonds, isLoading, error, refetch } = useQuery({
    queryKey: ['bonds', entityId],
    queryFn: () => getBonds(entityId),
    enabled: entityId !== '',
  })
  const [propertyId, setPropertyId] = useState('')
  const create = useMutation({
    mutationFn: createBond,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['bonds', entityId] }),
  })

  async function onCreate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    const termMonths = formBondTermMonths(form, 'term')
    const rateBps = parseZaPercentToBps(form.get('rate'))
    if (termMonths == null || rateBps == null) return
    await create.mutateAsync({
      ownership_entity_id: entityId,
      property_id: propertyId || properties?.[0]?.id,
      bank: String(form.get('bank')),
      original_principal_cents: formMoneyCents(form, 'principal'),
      original_term_months: termMonths,
      payment_day: Number(form.get('payment_day')),
      scheduled_repayment_cents: formMoneyCents(form, 'repayment'),
      first_payment_on: String(form.get('first_payment_on')),
      rate_bps: rateBps,
      rate_effective_on: String(form.get('rate_effective_on')),
    })
    e.currentTarget.reset()
  }

  return (
    <EntityChrome
      title="Bonds"
      subtitle="Bank bonds only. The schedule is computed; a statement never silently overwrites the split."
    >
      <QueryStatus
        isLoading={isLoading}
        error={error}
        errorTitle="Could not load bonds"
        onRetry={() => {
          void refetch()
        }}
      >
      <Panel title="Capture a bond">
        <form onSubmit={onCreate} className="grid gap-3 sm:grid-cols-2">
          <label className="text-sm text-slate-300">
            Property
            <select
              aria-label="Bond property"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
              value={propertyId}
              onChange={(e) => setPropertyId(e.target.value)}
            >
              {(properties ?? []).map((property) => (
                <option key={property.id} value={property.id}>
                  {property.label}
                </option>
              ))}
            </select>
          </label>
          <Input name="bank" label="Bank" required />
          <Input name="principal" label="Original principal (R)" inputMode="decimal" required />
          <Input name="term" label="Term (years)" inputMode="decimal" required />
          <Input name="payment_day" label="Payment day" type="number" required />
          <Input name="repayment" label="Scheduled repayment (R)" inputMode="decimal" required />
          <Input name="first_payment_on" label="First payment" type="date" required />
          <Input name="rate" label="Rate (%)" inputMode="decimal" required />
          <Input name="rate_effective_on" label="Rate effective on" type="date" required />
          <Button type="submit" disabled={create.isPending}>
            Save bond
          </Button>
        </form>
      </Panel>
      <Panel title="Bonds">
        {(bonds ?? []).length === 0 ? (
          <EmptyState
            title="No bonds yet"
            description="Capture a bank bond against an owned unit. The schedule is computed; statements never silently overwrite the split."
          />
        ) : (
          <ul className="divide-y divide-slate-800">
            {(bonds ?? []).map((bond) => (
              <li key={bond.id} className="flex items-center justify-between py-3">
                <div>
                  <p className="text-white">{bond.bank}</p>
                  <p className="text-xs text-slate-500">
                    principal {formatZar(bond.original_principal)} · {formatTermMonths(bond.original_term_months)} ·
                    instalment {formatZar(bond.scheduled_repayment)}
                  </p>
                </div>
                <Link to={`/bonds/${bond.id}`} className="text-sm text-accent">
                  Schedule
                </Link>
              </li>
            ))}
          </ul>
        )}
      </Panel>
      </QueryStatus>
    </EntityChrome>
  )
}
