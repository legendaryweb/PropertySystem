import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Input, PageHeader } from '@property-system/ui'
import { createExpense, createOtherIncome, confirmExpense, getDocuments, getExpenses, getOtherIncomes, getProperties } from '../../api/endpoints'
import { useActiveEntity } from '../entities/useActiveEntity'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'
import { formatZar } from '../../types'
import { useState, type FormEvent } from 'react'

export function MoneyPage() {
  const queryClient = useQueryClient()
  const { activeId: entityId, entities, setSelectedId } = useActiveEntity()
  const { data: properties } = useQuery({
    queryKey: ['properties', entityId],
    queryFn: () => getProperties(entityId),
    enabled: entityId !== '',
  })
  const { data: expenses, isLoading, error } = useQuery({
    queryKey: ['expenses', entityId],
    queryFn: () => getExpenses(entityId),
    enabled: entityId !== '',
  })
  const { data: otherIncomes } = useQuery({
    queryKey: ['other-incomes', entityId],
    queryFn: () => getOtherIncomes(entityId),
    enabled: entityId !== '',
  })
  const { data: documents } = useQuery({
    queryKey: ['documents', entityId],
    queryFn: () => getDocuments(entityId),
    enabled: entityId !== '',
  })
  const [propertyId, setPropertyId] = useState('')
  const create = useMutation({
    mutationFn: createExpense,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['expenses', entityId] }),
  })
  const otherIncome = useMutation({
    mutationFn: createOtherIncome,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['expenses', entityId] })
      queryClient.invalidateQueries({ queryKey: ['other-incomes', entityId] })
    },
  })
  const confirm = useMutation({
    mutationFn: confirmExpense,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['expenses', entityId] }),
  })

  async function onCreate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await create.mutateAsync({
      ownership_entity_id: entityId,
      property_id: propertyId || properties?.[0]?.id,
      category: String(form.get('category')),
      amount_cents: Math.round(Number(form.get('amount')) * 100),
      occurred_on: String(form.get('occurred_on')),
      relates_to_on: String(form.get('relates_to_on') || form.get('occurred_on')),
      note: String(form.get('note') || '') || null,
      status: String(form.get('status') || 'confirmed'),
      document_id: String(form.get('document_id') || '') || null,
    })
    e.currentTarget.reset()
  }

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load expenses." />

  return (
    <div className="space-y-6">
      <PageHeader
        title="Money"
        subtitle="Levies and special levies are separate categories. TAX decides deductibility."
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
      <Panel title="Record an expense">
        <form onSubmit={onCreate} className="grid gap-3 sm:grid-cols-2">
          <label className="text-sm text-slate-300">
            Property
            <select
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
          <label className="text-sm text-slate-300">
            Category
            <select
              name="category"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
              defaultValue="levy"
            >
              <option value="levy">Levy</option>
              <option value="special_levy">Special levy</option>
              <option value="rates">Rates</option>
              <option value="municipal_tax">Municipal tax</option>
              <option value="insurance">Insurance</option>
              <option value="maintenance">Maintenance</option>
              <option value="repair">Repair</option>
              <option value="management">Management</option>
              <option value="utilities">Utilities</option>
              <option value="legal">Legal</option>
              <option value="other">Other</option>
            </select>
          </label>
          <Input name="amount" label="Amount (R)" type="number" step="0.01" required />
          <Input name="occurred_on" label="Paid on" type="date" required />
          <Input name="relates_to_on" label="Relates to" type="date" />
          <Input name="note" label="Note" />
          <label className="text-sm text-slate-300">
            Status
            <select
              name="status"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
              defaultValue="confirmed"
            >
              <option value="confirmed">Confirmed</option>
              <option value="proposed">Proposed</option>
            </select>
          </label>
          <label className="text-sm text-slate-300">
            Supporting document
            <select
              name="document_id"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
              defaultValue=""
            >
              <option value="">None</option>
              {(documents ?? []).map((row) => (
                <option key={String(row.id)} value={String(row.id)}>
                  {String(row.original_filename ?? row.id)}
                </option>
              ))}
            </select>
          </label>
          <Button type="submit" disabled={create.isPending}>
            Save expense
          </Button>
        </form>
      </Panel>
      <Panel title="Other property income">
        <p className="mb-3 text-xs text-slate-500">
          Parking, recoveries and signage are income, not a reduction of vacancy.
        </p>
        <form
          onSubmit={async (e) => {
            e.preventDefault()
            const form = new FormData(e.currentTarget)
            await otherIncome.mutateAsync({
              ownership_entity_id: entityId,
              property_id: propertyId || properties?.[0]?.id,
              kind: String(form.get('kind')),
              amount_cents: Math.round(Number(form.get('amount')) * 100),
              occurred_on: String(form.get('occurred_on')),
              relates_to_on: String(form.get('relates_to_on') || form.get('occurred_on')),
              document_id: String(form.get('document_id') || '') || null,
            })
            e.currentTarget.reset()
          }}
          className="grid gap-3 sm:grid-cols-2"
        >
          <label className="text-sm text-slate-300">
            Kind
            <select
              name="kind"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
              defaultValue="parking"
            >
              <option value="parking">Parking</option>
              <option value="utilities_recovery">Utilities recovery</option>
              <option value="signage">Signage</option>
              <option value="prepaid_recovery">Prepaid recovery</option>
              <option value="other">Other</option>
            </select>
          </label>
          <Input name="amount" label="Amount (R)" type="number" step="0.01" required />
          <Input name="occurred_on" label="Occurred on" type="date" required />
          <Input name="relates_to_on" label="Relates to" type="date" />
          <label className="text-sm text-slate-300">
            Supporting document
            <select
              name="document_id"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
              defaultValue=""
            >
              <option value="">None</option>
              {(documents ?? []).map((row) => (
                <option key={`oi-${String(row.id)}`} value={String(row.id)}>
                  {String(row.original_filename ?? row.id)}
                </option>
              ))}
            </select>
          </label>
          <Button type="submit" disabled={otherIncome.isPending}>
            Save other income
          </Button>
        </form>
      </Panel>
      <Panel title="Other income">
        <ul className="divide-y divide-slate-800">
          {(otherIncomes ?? []).length === 0 ? (
            <li className="py-3 text-slate-400">No parking, recoveries or signage recorded yet.</li>
          ) : (
            (otherIncomes ?? []).map((row) => (
              <li key={String(row.id)} className="flex items-center justify-between py-3">
                <p className="text-white">
                  {String(row.kind)} · {formatZar(String(row.amount))}
                </p>
                <p className="text-xs text-slate-500">{String(row.occurred_on)}</p>
              </li>
            ))
          )}
        </ul>
      </Panel>
      <Panel title="Expenses">
        <ul className="divide-y divide-slate-800">
          {(expenses ?? []).map((expense) => (
            <li key={expense.id} className="flex items-center justify-between py-3">
              <div>
                <p className="text-white">
                  {expense.category} · {formatZar(expense.amount)}
                </p>
                <p className="text-xs text-slate-500">
                  {expense.occurred_on} · relates {expense.relates_to_on} · {expense.status}
                </p>
              </div>
              {expense.status === 'proposed' && (
                <Button
                  type="button"
                  size="sm"
                  variant="secondary"
                  onClick={() => confirm.mutate(expense.id)}
                  disabled={confirm.isPending}
                >
                  Confirm
                </Button>
              )}
            </li>
          ))}
        </ul>
      </Panel>
    </div>
  )
}
