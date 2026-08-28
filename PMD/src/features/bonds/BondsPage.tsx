import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { Button, Input, PageHeader } from '@property-system/ui'
import { createBond, getBonds, getProperties } from '../../api/endpoints'
import { useActiveEntity } from '../entities/useActiveEntity'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'
import { formatZar } from '../../types'
import { useState, type FormEvent } from 'react'

export function BondsPage() {
  const queryClient = useQueryClient()
  const { entities, activeId, setSelectedId } = useActiveEntity()
  const entityId = activeId
  const { data: properties } = useQuery({
    queryKey: ['properties', entityId],
    queryFn: () => getProperties(entityId),
    enabled: entityId !== '',
  })
  const { data: bonds, isLoading, error } = useQuery({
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
    await create.mutateAsync({
      ownership_entity_id: entityId,
      property_id: propertyId || properties?.[0]?.id,
      bank: String(form.get('bank')),
      original_principal_cents: Math.round(Number(form.get('principal')) * 100),
      original_term_months: Number(form.get('term')),
      payment_day: Number(form.get('payment_day')),
      scheduled_repayment_cents: Math.round(Number(form.get('repayment')) * 100),
      first_payment_on: String(form.get('first_payment_on')),
      rate_bps: Math.round(Number(form.get('rate')) * 100),
      rate_effective_on: String(form.get('rate_effective_on')),
    })
    e.currentTarget.reset()
  }

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load bonds." />

  return (
    <div className="space-y-6">
      <PageHeader
        title="Bonds"
        subtitle="Bank bonds only. The schedule is computed; a statement never silently overwrites the split."
        actions={
          <select
            aria-label="Ownership entity"
            value={entityId}
            onChange={(e) => setSelectedId(e.target.value)}
            className="rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white"
          >
            {entities.map((entity) => (
              <option key={entity.id} value={entity.id}>
                {entity.legal_name}
              </option>
            ))}
          </select>
        }
      />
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
          <Input name="principal" label="Original principal (R)" type="number" step="0.01" required />
          <Input name="term" label="Term (months)" type="number" required />
          <Input name="payment_day" label="Payment day" type="number" required />
          <Input name="repayment" label="Scheduled repayment (R)" type="number" step="0.01" required />
          <Input name="first_payment_on" label="First payment" type="date" required />
          <Input name="rate" label="Rate (%)" type="number" step="0.01" required />
          <Input name="rate_effective_on" label="Rate effective on" type="date" required />
          <Button type="submit" disabled={create.isPending}>
            Save bond
          </Button>
        </form>
      </Panel>
      <Panel title="Bonds">
        <ul className="divide-y divide-slate-800">
          {(bonds ?? []).map((bond) => (
            <li key={bond.id} className="flex items-center justify-between py-3">
              <div>
                <p className="text-white">{bond.bank}</p>
                <p className="text-xs text-slate-500">
                  principal {formatZar(bond.original_principal)} · instalment {formatZar(bond.scheduled_repayment)}
                </p>
              </div>
              <Link to={`/bonds/${bond.id}`} className="text-sm text-accent">
                Schedule
              </Link>
            </li>
          ))}
        </ul>
      </Panel>
    </div>
  )
}
