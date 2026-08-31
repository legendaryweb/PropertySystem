import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useParams } from 'react-router-dom'
import { Button, Input, Page, PageError, PageHeader, PageLoader, formMoneyCents, parseZaPercentToBps } from '@property-system/ui'
import {
  createBondMovement,
  createBondRateChange,
  createBondStatement,
  getBond,
  getBondSchedule,
} from '../../api/endpoints'
import { Panel, ValueLabelBadge } from '../../components/ui'
import { formatTermMonths, formatZar } from '../../types'
import type { FormEvent } from 'react'

export function BondDetailPage() {
  const { id } = useParams()
  const queryClient = useQueryClient()
  const through = new Date().toISOString().slice(0, 10)
  const { data: bond } = useQuery({
    queryKey: ['bond', id],
    queryFn: () => getBond(id!),
    enabled: id != null,
  })
  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ['bond-schedule', id, through],
    queryFn: () => getBondSchedule(id!, through),
    enabled: id != null,
  })
  const rate = useMutation({
    mutationFn: (payload: Record<string, unknown>) => createBondRateChange(id!, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['bond-schedule', id] })
      queryClient.invalidateQueries({ queryKey: ['bond', id] })
    },
  })
  const movement = useMutation({
    mutationFn: (payload: Record<string, unknown>) => createBondMovement(id!, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['bond-schedule', id] })
      queryClient.invalidateQueries({ queryKey: ['bond', id] })
    },
  })
  const statement = useMutation({
    mutationFn: (payload: Record<string, unknown>) => createBondStatement(id!, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['bond-schedule', id] })
      queryClient.invalidateQueries({ queryKey: ['bond', id] })
    },
  })

  async function onRate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    const rateBps = parseZaPercentToBps(form.get('rate'))
    if (rateBps == null) return
    await rate.mutateAsync({
      effective_on: String(form.get('effective_on')),
      rate_bps: rateBps,
    })
    e.currentTarget.reset()
  }

  async function onMovement(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await movement.mutateAsync({
      type: String(form.get('type')),
      amount_cents: formMoneyCents(form, 'amount'),
      occurred_on: String(form.get('occurred_on')),
    })
    e.currentTarget.reset()
  }

  async function onStatement(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await statement.mutateAsync({
      statement_on: String(form.get('statement_on')),
      closing_balance_cents: formMoneyCents(form, 'closing'),
    })
    e.currentTarget.reset()
  }

  if (isLoading) {
    return (
      <Page title="Amortisation schedule" subtitle="Interest is actual/365, split at every rate change.">
        <PageLoader />
      </Page>
    )
  }
  if (error || !data) {
    return (
      <Page title="Amortisation schedule" subtitle="Interest is actual/365, split at every rate change.">
        <PageError
          title="Could not load the amortisation schedule"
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
        title={bond ? `${bond.bank} ${bond.account_number ?? ''}`.trim() : 'Amortisation schedule'}
        subtitle={`Engine v${data.engine_version}. Interest is actual/365, split at every rate change. A statement never silently overwrites the split.`}
      />
      {bond && (
        <Panel title="Instrument">
          <p className="text-sm text-slate-300">
            Principal {formatZar(bond.original_principal)} · {formatTermMonths(bond.original_term_months)} ·
            payment day {bond.payment_day} · {bond.rate_type}
            {data.remaining_months != null
              ? ` · ${data.remaining_months} months remaining on the reconstructed schedule`
              : ''}
          </p>
          {(bond.reconciliation_items ?? []).length > 0 && (
            <ul className="mt-3 text-sm text-amber-300">
              {(bond.reconciliation_items ?? []).map((row) => (
                <li key={row.id}>
                  Statement {formatZar(row.statement_closing)} vs schedule {formatZar(row.schedule_closing)}{' '}
                  · difference {formatZar(row.difference)}. The statement wins the balance; the
                  schedule wins the split.
                </li>
              ))}
            </ul>
          )}
        </Panel>
      )}
      <Panel>
        <div className="overflow-x-auto">
          <table className="w-full text-left text-sm">
            <thead className="text-xs text-slate-500">
              <tr>
                <th className="pb-2">Period</th>
                <th className="pb-2">Interest</th>
                <th className="pb-2">Capital</th>
                <th className="pb-2">Additional</th>
                <th className="pb-2">Advances</th>
                <th className="pb-2">Closing</th>
                <th className="pb-2">Label</th>
              </tr>
            </thead>
            <tbody>
              {data.data.map((row) => (
                <tr key={row.period_start} className="border-t border-slate-800 text-slate-200">
                  <td className="py-2">
                    {row.period_start} → {row.period_end}
                  </td>
                  <td>{formatZar(row.interest)}</td>
                  <td>{formatZar(row.capital)}</td>
                  <td>{formatZar(row.additional_capital)}</td>
                  <td>{formatZar(row.advances)}</td>
                  <td>{formatZar(row.closing)}</td>
                  <td>
                    <ValueLabelBadge label={row.value_label as never} />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Panel>
      <div className="grid gap-4 lg:grid-cols-3">
        <Panel title="Rate change">
          <form onSubmit={onRate} className="grid gap-3">
            <Input name="rate" label="Rate (%)" inputMode="decimal" required />
            <Input name="effective_on" label="Effective on" type="date" required />
            <Button type="submit" disabled={rate.isPending}>
              Append rate
            </Button>
          </form>
        </Panel>
        <Panel title="Movement">
          <form onSubmit={onMovement} className="grid gap-3">
            <label className="text-sm text-slate-300">
              Type
              <select
                name="type"
                className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
                defaultValue="scheduled_repayment"
              >
                <option value="scheduled_repayment">Scheduled repayment</option>
                <option value="additional_repayment">Additional repayment</option>
                <option value="advance">Advance</option>
                <option value="capitalised_cost">Capitalised cost</option>
                <option value="fee">Fee</option>
                <option value="penalty">Penalty</option>
              </select>
            </label>
            <Input name="amount" label="Amount (R)" inputMode="decimal" required />
            <Input name="occurred_on" label="Occurred on" type="date" required />
            <Button type="submit" disabled={movement.isPending}>
              Record movement
            </Button>
          </form>
        </Panel>
        <Panel title="Bank statement">
          <form onSubmit={onStatement} className="grid gap-3">
            <Input name="statement_on" label="Statement on" type="date" required />
            <Input name="closing" label="Closing balance (R)" inputMode="decimal" required />
            <Button type="submit" disabled={statement.isPending}>
              Reconcile
            </Button>
          </form>
          {statement.data && (
            <p className="mt-3 text-sm text-slate-300">
              Schedule closing {formatZar(statement.data.schedule_closing)} ·{' '}
              {statement.data.reconciled ? 'matched' : 'reconciliation item raised'}
            </p>
          )}
        </Panel>
      </div>
    </div>
  )
}
