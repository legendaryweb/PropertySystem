import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useParams } from 'react-router-dom'
import { Button, Input, Page, PageError, PageHeader, PageLoader } from '@property-system/ui'
import {
  createImprovement,
  createMaintenanceEvent,
  createPurchaseCost,
  createValuation,
  getMaintenanceEvents,
  getPeriods,
  getProperty,
  getPropertyCashFlow,
  getPropertyYear,
} from '../../api/endpoints'
import { MoneyStat, Panel, ValueLabelBadge } from '../../components/ui'
import { calendarMonth, formatZar } from '../../types'
import { useState, type FormEvent } from 'react'

export function PropertyDetailPage() {
  const { id } = useParams()
  const queryClient = useQueryClient()
  const [month, setMonth] = useState(calendarMonth)
  const { data: property } = useQuery({
    queryKey: ['property', id],
    queryFn: () => getProperty(id!),
    enabled: id != null,
  })
  const { data: flow, isLoading, error, refetch } = useQuery({
    queryKey: ['cash-flow', id, month],
    queryFn: () => getPropertyCashFlow(id!, month),
    enabled: id != null,
  })
  const { data: periods } = useQuery({
    queryKey: ['periods', id],
    queryFn: () => getPeriods(id!),
    enabled: id != null,
  })
  const { data: maintenanceEvents } = useQuery({
    queryKey: ['maintenance', property?.ownership_entity_id],
    queryFn: () => getMaintenanceEvents(property!.ownership_entity_id),
    enabled: property != null,
  })
  const [year, setYear] = useState(2026)
  const yearQuery = useQuery({
    queryKey: ['year', id, year],
    queryFn: () => getPropertyYear(id!, year),
    enabled: id != null,
    retry: false,
  })
  const valuation = useMutation({
    mutationFn: (payload: Record<string, unknown>) => createValuation(id!, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['property', id] }),
  })
  const improvement = useMutation({
    mutationFn: createImprovement,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['cash-flow', id] })
      queryClient.invalidateQueries({ queryKey: ['property', id] })
      queryClient.invalidateQueries({ queryKey: ['maintenance'] })
    },
  })
  const cost = useMutation({
    mutationFn: (payload: Record<string, unknown>) => createPurchaseCost(property!.purchase_id!, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['property', id] }),
  })
  const maintenance = useMutation({
    mutationFn: createMaintenanceEvent,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['cash-flow', id] })
      queryClient.invalidateQueries({ queryKey: ['property', id] })
      queryClient.invalidateQueries({ queryKey: ['maintenance'] })
    },
  })

  async function onValuation(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await valuation.mutateAsync({
      amount_cents: Math.round(Number(form.get('amount')) * 100),
      basis: String(form.get('basis')),
      valued_on: String(form.get('valued_on')),
    })
    e.currentTarget.reset()
  }

  async function onImprovement(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    if (!property) return
    const form = new FormData(e.currentTarget)
    await improvement.mutateAsync({
      ownership_entity_id: property.ownership_entity_id,
      property_id: property.id,
      kind: String(form.get('kind')),
      capital_cost_cents: Math.round(Number(form.get('capital_cost')) * 100),
      monthly_income_cents: Math.round(Number(form.get('monthly_income') || 0) * 100),
      monthly_expense_cents: Math.round(Number(form.get('monthly_expense') || 0) * 100),
      commissioned_on: String(form.get('commissioned_on')),
    })
    e.currentTarget.reset()
  }

  async function onCost(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await cost.mutateAsync({
      kind: String(form.get('kind')),
      amount_cents: Math.round(Number(form.get('amount')) * 100),
      occurred_on: String(form.get('occurred_on')),
    })
    e.currentTarget.reset()
  }

  async function onMaintenance(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    if (!property) return
    const form = new FormData(e.currentTarget)
    await maintenance.mutateAsync({
      ownership_entity_id: property.ownership_entity_id,
      property_id: property.id,
      kind: String(form.get('kind')),
      amount_cents: Math.round(Number(form.get('amount') || 0) * 100),
      occurred_on: String(form.get('occurred_on')),
      note: String(form.get('note') || '') || null,
    })
    e.currentTarget.reset()
  }

  if (isLoading) {
    return (
      <Page title="Property" subtitle="Owned stock cash flow">
        <PageLoader />
      </Page>
    )
  }
  if (error || !property || !flow) {
    return (
      <Page title="Property" subtitle="Owned stock cash flow">
        <PageError
          title="Could not load this property"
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
        title={property.label}
        subtitle={`property_uid ${property.property_uid}`}
        actions={
          <label className="text-sm text-slate-300">
            Month
            <input
              aria-label="Cash-flow month"
              type="month"
              className="ml-2 rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white"
              value={month.slice(0, 7)}
              onChange={(e) => setMonth(`${e.target.value}-01`)}
            />
          </label>
        }
      />
      <Panel title="This month — profitability beside cash flow">
        <div className="mb-4">
          <ValueLabelBadge label={flow.value_label} />
        </div>
        <div className="grid gap-4 sm:grid-cols-2">
          <MoneyStat label="Profit after interest" value={formatZar(flow.profit_after_interest)} />
          <MoneyStat label="Net cash flow" value={formatZar(flow.net_cash_flow)} />
          <MoneyStat label="Vacancy-adjusted rental" value={formatZar(flow.vacancy_adjusted_rental)} />
          <MoneyStat label="Gross (contractual) rental" value={formatZar(flow.gross_rental)} />
          <MoneyStat label="Received rental" value={formatZar(flow.received_rental)} />
          <MoneyStat label="Operating expenses" value={formatZar(flow.operating_expenses)} />
          <MoneyStat label="Financing cost (interest)" value={formatZar(flow.financing_cost)} />
          <MoneyStat label="Bond payment" value={formatZar(flow.total_bond_payment)} />
          <MoneyStat label="Debt reduction" value={formatZar(flow.debt_reduction)} />
        </div>
      </Panel>
      <Panel title="Annual roll-up">
        <p className="mb-3 text-xs text-slate-500">
          Annual figures are the sum of stored months. Missing months are refused, never invented.
        </p>
        <label className="mb-3 block text-sm text-slate-300">
          Year
          <input
            aria-label="Financial year"
            type="number"
            className="ml-2 rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white"
            value={year}
            onChange={(e) => setYear(Number(e.target.value))}
          />
        </label>
        {yearQuery.isError ? (
          <p className="text-sm text-amber-400">
            {((yearQuery.error as { response?: { data?: { message?: string } } })?.response?.data?.message
              ?? 'Annual roll-up needs every month stored.')}
          </p>
        ) : yearQuery.data ? (
          <div className="grid gap-3 sm:grid-cols-2">
            <MoneyStat
              label="Year profit"
              value={formatZar(String((yearQuery.data.figures as Record<string, string>)?.profit_after_interest_cents ?? ''))}
            />
            <MoneyStat
              label="Year cash flow"
              value={formatZar(String((yearQuery.data.figures as Record<string, string>)?.net_cash_flow_cents ?? ''))}
            />
            <MoneyStat
              label="Year received rental"
              value={formatZar(String((yearQuery.data.figures as Record<string, string>)?.received_rental_cents ?? ''))}
            />
          </div>
        ) : (
          <p className="text-slate-400">Open each month first so the year can sum stored figures.</p>
        )}
      </Panel>
      <Panel title="Financial periods">
        {(periods ?? []).length === 0 ? (
          <p className="text-slate-400">No periods stored yet. Opening cash flow persists the current month.</p>
        ) : (
          <ul className="divide-y divide-slate-800 text-sm text-slate-300">
            {(periods ?? []).map((row) => (
              <li key={String(row.id)} className="flex justify-between py-2">
                <span>
                  {String(row.period_on)} · {String(row.kind)}
                  {row.superseded_by ? ' · superseded' : ''}
                </span>
                <span>{String(row.value_label)}</span>
              </li>
            ))}
          </ul>
        )}
      </Panel>
      <Panel title="Acquisition costs">
        <p className="mb-3 text-xs text-slate-500">
          Yields divide by total acquisition cost, never the purchase price alone.
        </p>
        <ul className="mb-4 text-sm text-slate-300">
          {(property.acquisition_costs ?? []).map((row) => (
            <li key={row.id}>
              {row.kind} · {formatZar(row.amount)}
            </li>
          ))}
        </ul>
        {property.purchase_id && (
          <form onSubmit={onCost} className="grid gap-3 sm:grid-cols-2">
            <label className="text-sm text-slate-300">
              Kind
              <select
                name="kind"
                className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
                defaultValue="transfer"
              >
                <option value="transfer_duty">Transfer duty</option>
                <option value="transfer">Transfer</option>
                <option value="registration">Registration</option>
                <option value="legal">Legal</option>
                <option value="other">Other</option>
              </select>
            </label>
            <Input name="amount" label="Amount (R)" type="number" step="0.01" required />
            <Input name="occurred_on" label="Occurred on" type="date" required />
            <Button type="submit" disabled={cost.isPending}>
              Save cost
            </Button>
          </form>
        )}
      </Panel>
      <div className="grid gap-4 lg:grid-cols-2">
        <Panel title="Owned valuation">
          <p className="mb-3 text-xs text-slate-500">
            Bank, municipal, sworn or owner estimate — never a PIP asking price.
          </p>
          <ul className="mb-3 text-sm text-slate-300">
            {(property.valuations ?? []).map((row) => (
              <li key={row.id}>
                {row.basis} · {formatZar(row.amount)} on {row.valued_on}
              </li>
            ))}
          </ul>
          <form onSubmit={onValuation} className="grid gap-3">
            <Input name="amount" label="Amount (R)" type="number" step="0.01" required />
            <label className="text-sm text-slate-300">
              Basis
              <select
                name="basis"
                className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
                defaultValue="owner_estimate"
              >
                <option value="bank">Bank</option>
                <option value="municipal">Municipal</option>
                <option value="sworn">Sworn</option>
                <option value="owner_estimate">Owner estimate</option>
              </select>
            </label>
            <Input name="valued_on" label="Valued on" type="date" required />
            <Button type="submit" disabled={valuation.isPending}>
              Save valuation
            </Button>
          </form>
        </Panel>
        <Panel title="Improvement">
          <ul className="mb-3 text-sm text-slate-300">
            {(property.improvements ?? []).map((row) => (
              <li key={row.id}>
                {row.kind} · capital {formatZar(row.capital_cost)} from {row.commissioned_on}
              </li>
            ))}
          </ul>
          <form onSubmit={onImprovement} className="grid gap-3">
            <label className="text-sm text-slate-300">
              Kind
              <select
                name="kind"
                className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
                defaultValue="solar"
              >
                <option value="solar">Solar</option>
                <option value="inverter">Inverter</option>
                <option value="security">Security</option>
                <option value="other">Other</option>
              </select>
            </label>
            <Input name="capital_cost" label="Capital cost (R)" type="number" step="0.01" required />
            <Input name="monthly_income" label="Monthly income (R)" type="number" step="0.01" />
            <Input name="monthly_expense" label="Monthly expense (R)" type="number" step="0.01" />
            <Input name="commissioned_on" label="Commissioned on" type="date" required />
            <Button type="submit" disabled={improvement.isPending}>
              Save improvement
            </Button>
          </form>
        </Panel>
      </div>
      <Panel title="Maintenance event">
        <ul className="mb-3 text-sm text-slate-300">
          {(maintenanceEvents ?? [])
            .filter((row) => String(row.property_id) === property.id)
            .map((row) => (
              <li key={String(row.id)}>
                {String(row.kind)} · {formatZar(String(row.amount))} on {String(row.occurred_on)}
              </li>
            ))}
        </ul>
        <form onSubmit={onMaintenance} className="grid gap-3 sm:grid-cols-2">
          <Input name="kind" label="Kind" required />
          <Input name="amount" label="Amount (R)" type="number" step="0.01" />
          <Input name="occurred_on" label="Occurred on" type="date" required />
          <Input name="note" label="Note" />
          <Button type="submit" disabled={maintenance.isPending}>
            Save maintenance
          </Button>
        </form>
      </Panel>
    </div>
  )
}
