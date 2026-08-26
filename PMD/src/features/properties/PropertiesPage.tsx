import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { Button, Input, PageHeader } from '@property-system/ui'
import { createProperty, createPropertyFromPip, getOwnershipEntities, getProperties } from '../../api/endpoints'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'
import { formatZar } from '../../types'
import { useState, type FormEvent } from 'react'

function errorMessage(error: unknown): string {
  if (error && typeof error === 'object' && 'response' in error) {
    const data = (error as { response?: { data?: { message?: string } } }).response?.data
    if (data?.message) return data.message
  }
  return 'Request failed.'
}

export function PropertiesPage() {
  const queryClient = useQueryClient()
  const { data: entities } = useQuery({ queryKey: ['ownership-entities'], queryFn: getOwnershipEntities })
  const [entityId, setEntityId] = useState<string>('')
  const activeId = entityId || entities?.[0]?.id || ''
  const { data: properties, isLoading, error } = useQuery({
    queryKey: ['properties', activeId],
    queryFn: () => getProperties(activeId),
    enabled: activeId !== '',
  })
  const create = useMutation({
    mutationFn: createProperty,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['properties', activeId] }),
  })
  const fromPip = useMutation({
    mutationFn: createPropertyFromPip,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['properties', activeId] }),
  })

  async function onCreate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await create.mutateAsync({
      ownership_entity_id: activeId,
      label: String(form.get('label')),
      erf_number: String(form.get('erf_number') || '') || null,
      unit_number: String(form.get('unit_number') || '') || null,
      purchase_price_cents: Math.round(Number(form.get('purchase_price')) * 100),
      deposit_cents: Math.round(Number(form.get('deposit') || 0) * 100),
      bond_funded_cents: Math.round(Number(form.get('bond_funded') || 0) * 100),
      purchased_on: String(form.get('purchased_on')),
    })
    e.currentTarget.reset()
  }

  if (!entities?.length) return <ErrorPanel message="Create an ownership entity first." />
  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load properties." />

  return (
    <div className="space-y-6">
      <PageHeader
        title="Properties"
        subtitle="Owned stock only. The contract price is captured here; PIP asking prices are not."
        actions={
          <select
            aria-label="Ownership entity"
            value={activeId}
            onChange={(e) => setEntityId(e.target.value)}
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
      <Panel title="Capture a purchase">
        <form onSubmit={onCreate} className="grid gap-3 sm:grid-cols-2">
          <Input name="label" label="Label" required />
          <Input name="erf_number" label="Erf number" />
          <Input name="unit_number" label="Unit number" />
          <Input name="purchase_price" label="Contract price (R)" type="number" step="0.01" required />
          <Input name="deposit" label="Deposit (R)" type="number" step="0.01" />
          <Input name="bond_funded" label="Bond-funded (R)" type="number" step="0.01" />
          <Input name="purchased_on" label="Purchased on" type="date" required />
          <Button type="submit" disabled={create.isPending}>
            Save property
          </Button>
          {create.error && (
            <p className="text-sm text-rose-400 sm:col-span-2">{errorMessage(create.error)}</p>
          )}
        </form>
      </Panel>
      <Panel title="Adopt from PIP">
        <p className="mb-3 text-xs text-slate-500">
          The registry uid is shared. The contract price is captured here; PIP asking prices are not
          copied.
        </p>
        <form
          onSubmit={async (e) => {
            e.preventDefault()
            const form = new FormData(e.currentTarget)
            await fromPip.mutateAsync({
              ownership_entity_id: activeId,
              pip_property_id: String(form.get('pip_property_id')),
              purchase_price_cents: Math.round(Number(form.get('purchase_price')) * 100),
              purchased_on: String(form.get('purchased_on')),
              label: String(form.get('label') || '') || undefined,
            })
            e.currentTarget.reset()
          }}
          className="grid gap-3 sm:grid-cols-2"
        >
          <Input name="pip_property_id" label="PIP property id" required />
          <Input name="label" label="PIP label" />
          <Input name="purchase_price" label="PIP contract price (R)" type="number" step="0.01" required />
          <Input name="purchased_on" label="Purchased on" type="date" required />
          <Button type="submit" disabled={fromPip.isPending}>
            Adopt from PIP
          </Button>
        </form>
      </Panel>
      <Panel title="Owned units">
        <ul className="divide-y divide-slate-800">
          {(properties ?? []).map((property) => (
            <li key={property.id} className="flex items-center justify-between py-3">
              <div>
                <p className="text-white">{property.label}</p>
                <p className="text-xs text-slate-500">
                  uid {property.property_uid} · purchase {formatZar(property.purchase_price)}
                </p>
              </div>
              <Link to={`/properties/${property.id}`} className="text-sm text-accent">
                Open
              </Link>
            </li>
          ))}
        </ul>
      </Panel>
    </div>
  )
}
