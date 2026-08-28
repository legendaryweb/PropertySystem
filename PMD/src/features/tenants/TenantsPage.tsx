import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Input, PageHeader } from '@property-system/ui'
import {
  createLease,
  createLeaseEscalation,
  createLeaseInvoice,
  createLeaseReceipt,
  createLeaseVacancy,
  createLeaseWriteOff,
  createDepositInterest,
  getLeases,
  getProperties,
} from '../../api/endpoints'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'
import { formatZar } from '../../types'
import { useActiveEntity } from '../entities/useActiveEntity'
import { useState, type FormEvent } from 'react'

export function TenantsPage() {
  const queryClient = useQueryClient()
  const { activeId: entityId, entities, setSelectedId } = useActiveEntity()
  const { data: properties } = useQuery({
    queryKey: ['properties', entityId],
    queryFn: () => getProperties(entityId),
    enabled: entityId !== '',
  })
  const { data: leases, isLoading, error } = useQuery({
    queryKey: ['leases', entityId],
    queryFn: () => getLeases(entityId),
    enabled: entityId !== '',
  })
  const [propertyId, setPropertyId] = useState('')
  const create = useMutation({
    mutationFn: createLease,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['leases', entityId] }),
  })
  const receipt = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Record<string, unknown> }) =>
      createLeaseReceipt(id, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['leases', entityId] }),
  })
  const invoice = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Record<string, unknown> }) =>
      createLeaseInvoice(id, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['leases', entityId] }),
  })
  const vacancy = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Record<string, unknown> }) =>
      createLeaseVacancy(id, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['leases', entityId] }),
  })
  const writeOff = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Record<string, unknown> }) =>
      createLeaseWriteOff(id, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['leases', entityId] }),
  })
  const depositInterest = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Record<string, unknown> }) =>
      createDepositInterest(id, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['leases', entityId] }),
  })
  const escalation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Record<string, unknown> }) =>
      createLeaseEscalation(id, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['leases', entityId] }),
  })

  async function onCreate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await create.mutateAsync({
      ownership_entity_id: entityId,
      property_id: propertyId || properties?.[0]?.id,
      tenant_name: String(form.get('tenant_name')),
      tenant_email: String(form.get('tenant_email') || '') || null,
      contractual_rent_cents: Math.round(Number(form.get('rent')) * 100),
      escalation_bps: Math.round(Number(form.get('escalation') || 0) * 100),
      starts_on: String(form.get('starts_on')),
      ends_on: String(form.get('ends_on') || '') || null,
      deposit_cents: Math.round(Number(form.get('deposit') || 0) * 100),
    })
    e.currentTarget.reset()
  }

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load leases." />

  return (
    <div className="space-y-6">
      <PageHeader
        title="Tenants"
        subtitle="Contractual rental and received rental are different facts. Deposits are a liability, not income."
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
      <Panel title="New lease">
        <form onSubmit={onCreate} className="grid gap-3 sm:grid-cols-2">
          <label className="text-sm text-slate-300">
            Property
            <select
              aria-label="Lease property"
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
          <Input name="tenant_name" label="Tenant" required />
          <Input name="tenant_email" label="Email" type="email" />
          <Input name="rent" label="Contractual rent (R)" type="number" step="0.01" required />
          <Input name="escalation" label="Escalation (%)" type="number" step="0.01" />
          <Input name="deposit" label="Deposit (R)" type="number" step="0.01" />
          <Input name="starts_on" label="Starts" type="date" required />
          <Input name="ends_on" label="Ends" type="date" />
          <Button type="submit" disabled={create.isPending}>
            Save lease
          </Button>
        </form>
      </Panel>
      {(leases ?? []).map((lease) => (
        <Panel key={lease.id} title={lease.tenant?.name ?? 'Tenant'}>
          <p className="mb-3 text-xs text-slate-500">
            Contractual {formatZar(lease.contractual_rent)} in force
            {lease.original_contractual_rent != null &&
            lease.original_contractual_rent !== lease.contractual_rent
              ? ` (original ${formatZar(lease.original_contractual_rent)})`
              : ''}{' '}
            from {lease.starts_on} · deposit {formatZar(lease.deposit)} (liability, not income)
          </p>
          <ul className="mb-4 text-sm text-slate-300">
            {(lease.receipts ?? []).map((row) => (
              <li key={row.id}>
                Received {formatZar(row.amount)} on {row.received_on} · {row.status}
              </li>
            ))}
          </ul>
          <div className="grid gap-4 lg:grid-cols-2">
            <form
              onSubmit={async (e) => {
                e.preventDefault()
                const form = new FormData(e.currentTarget)
                await receipt.mutateAsync({
                  id: lease.id,
                  payload: {
                    received_on: String(form.get('received_on')),
                    amount_cents: Math.round(Number(form.get('amount')) * 100),
                  },
                })
                e.currentTarget.reset()
              }}
              className="grid gap-3"
            >
              <Input name="amount" label="Received rental (R)" type="number" step="0.01" required />
              <Input name="received_on" label="Received on" type="date" required />
              <Button type="submit" disabled={receipt.isPending} size="sm">
                Record receipt
              </Button>
            </form>
            <form
              onSubmit={async (e) => {
                e.preventDefault()
                const form = new FormData(e.currentTarget)
                await invoice.mutateAsync({
                  id: lease.id,
                  payload: {
                    period_on: String(form.get('period_on')),
                    amount_cents: Math.round(Number(form.get('amount')) * 100),
                  },
                })
                e.currentTarget.reset()
              }}
              className="grid gap-3"
            >
              <Input name="amount" label="Invoice (R)" type="number" step="0.01" required />
              <Input name="period_on" label="Invoice period" type="date" required />
              <Button type="submit" disabled={invoice.isPending} size="sm">
                Issue invoice
              </Button>
            </form>
            <form
              onSubmit={async (e) => {
                e.preventDefault()
                const form = new FormData(e.currentTarget)
                await vacancy.mutateAsync({
                  id: lease.id,
                  payload: {
                    starts_on: String(form.get('starts_on')),
                    ends_on: String(form.get('ends_on') || '') || null,
                  },
                })
                e.currentTarget.reset()
              }}
              className="grid gap-3"
            >
              <Input name="starts_on" label="Vacancy starts" type="date" required />
              <Input name="ends_on" label="Vacancy ends" type="date" />
              <Button type="submit" disabled={vacancy.isPending} size="sm">
                Record vacancy
              </Button>
            </form>
            <form
              onSubmit={async (e) => {
                e.preventDefault()
                const form = new FormData(e.currentTarget)
                await escalation.mutateAsync({
                  id: lease.id,
                  payload: {
                    effective_on: String(form.get('effective_on')),
                    new_rent_cents: Math.round(Number(form.get('new_rent')) * 100),
                  },
                })
                e.currentTarget.reset()
              }}
              className="grid gap-3"
            >
              <Input name="new_rent" label="New contractual rent (R)" type="number" step="0.01" required />
              <Input name="effective_on" label="Effective on" type="date" required />
              <Button type="submit" disabled={escalation.isPending} size="sm">
                Record escalation
              </Button>
            </form>
            <form
              onSubmit={async (e) => {
                e.preventDefault()
                const form = new FormData(e.currentTarget)
                await writeOff.mutateAsync({
                  id: lease.id,
                  payload: {
                    period_on: String(form.get('period_on')),
                    amount_cents: Math.round(Number(form.get('amount')) * 100),
                  },
                })
                e.currentTarget.reset()
              }}
              className="grid gap-3"
            >
              <Input name="amount" label="Bad-debt write-off (R)" type="number" step="0.01" required />
              <Input name="period_on" label="Write-off period" type="date" required />
              <Button type="submit" disabled={writeOff.isPending} size="sm">
                Record write-off
              </Button>
            </form>
            <form
              onSubmit={async (e) => {
                e.preventDefault()
                const form = new FormData(e.currentTarget)
                await depositInterest.mutateAsync({
                  id: lease.id,
                  payload: { amount_cents: Math.round(Number(form.get('amount')) * 100) },
                })
                e.currentTarget.reset()
              }}
              className="grid gap-3"
            >
              <Input name="amount" label="Deposit interest (R)" type="number" step="0.01" required />
              <Button type="submit" disabled={depositInterest.isPending} size="sm">
                Accrue deposit interest
              </Button>
            </form>
          </div>
        </Panel>
      ))}
    </div>
  )
}
