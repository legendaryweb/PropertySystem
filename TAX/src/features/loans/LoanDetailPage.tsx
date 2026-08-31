import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useParams } from 'react-router-dom'
import { Button, Input, Page, PageError, PageHeader, PageLoader, formMoneyCents, parseZaPercentToBps } from '@property-system/ui'
import { createLoanMovement, getLoanForecast, getTaxLoan, updateTaxLoan } from '../../api/endpoints'
import { Panel, ValueLabelBadge } from '../../components/ui'
import { formatBps, formatCents, formatZar } from '../../types'

export function LoanDetailPage() {
  const { id } = useParams<{ id: string }>()
  const queryClient = useQueryClient()

  const { data: loan, isLoading, error, refetch } = useQuery({
    queryKey: ['tax-loan', id],
    queryFn: () => getTaxLoan(id!),
    enabled: id != null,
  })

  const [endDate, setEndDate] = useState('')

  const { data: forecast } = useQuery({
    queryKey: ['loan-forecast', id, endDate],
    queryFn: () => getLoanForecast(id!, endDate || undefined),
    enabled: id != null,
  })

  const saveRate = useMutation({
    mutationFn: (rate_bps: number) => updateTaxLoan(id!, { rate_bps }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['tax-loan', id] }),
  })

  const addMovement = useMutation({
    mutationFn: (payload: { type: 'advance' | 'repayment'; amount_cents: number; occurred_on: string; note?: string }) =>
      createLoanMovement(id!, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['tax-loan', id] })
      queryClient.invalidateQueries({ queryKey: ['loan-forecast', id] })
    },
  })

  if (isLoading) {
    return (
      <Page title="Loan">
        <PageLoader />
      </Page>
    )
  }
  if (error) {
    return (
      <Page title="Loan">
        <PageError
          title="Could not load loan"
          message="Check your connection and try again."
          onRetry={() => {
            void refetch()
          }}
        />
      </Page>
    )
  }
  if (!loan) return null

  function onRate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const percent = parseZaPercentToBps(new FormData(e.currentTarget).get('rate_percent'))
    if (percent == null) return
    saveRate.mutate(percent)
  }

  function onMovement(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    addMovement.mutate({
      type: String(form.get('type')) as 'advance' | 'repayment',
      amount_cents: formMoneyCents(form, 'amount'),
      occurred_on: String(form.get('occurred_on')),
      note: String(form.get('note') || '') || undefined,
    })
    e.currentTarget.reset()
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={`${loan.lender?.name ?? 'Lender'} → ${loan.borrower?.name ?? 'Borrower'}`}
        subtitle="Loan detail, movements, and forecast"
      />

      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <Panel title="Principal">
          <p className="text-white">{formatZar(loan.principal)}</p>
        </Panel>
        <Panel title="Rate">
          <form onSubmit={onRate} className="flex items-end gap-2">
            <Input
              name="rate_percent"
              label="Percent"
              type="text"
              inputMode="decimal"
              defaultValue={(loan.rate_bps / 100).toFixed(2)}
            />
            <Button size="sm" type="submit">
              Save
            </Button>
          </form>
          <p className="mt-1 text-xs text-slate-500">{formatBps(loan.rate_bps)}</p>
        </Panel>
        <Panel title="Capitalises interest">
          <p className="text-white">{loan.capitalises_interest ? 'Yes' : 'No'}</p>
        </Panel>
        <Panel title="Period">
          <p className="text-sm text-white">
            {loan.start_date ?? '—'} → {loan.maturity ?? 'open'}
          </p>
        </Panel>
      </div>

      <Panel title="Movements">
        <form onSubmit={onMovement} className="mb-4 grid gap-3 sm:grid-cols-4">
          <label className="text-xs text-slate-400">
            Type
            <select name="type" className="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white">
              <option value="advance">Advance</option>
              <option value="repayment">Repayment</option>
            </select>
          </label>
          <Input name="amount" label="Amount (rands)" inputMode="decimal" required />
          <Input name="occurred_on" label="Date" type="date" required />
          <div className="flex items-end">
            <Button type="submit" disabled={addMovement.isPending}>
              Append
            </Button>
          </div>
        </form>
        {!loan.movements?.length ? (
          <p className="text-sm text-slate-500">No movements yet. Advances and repayments are append-only.</p>
        ) : (
          <ul className="divide-y divide-slate-800">
            {loan.movements.map((movement) => (
              <li key={movement.id} className="flex justify-between py-2 text-sm">
                <span className="text-slate-300">
                  {movement.occurred_on} · {movement.type}
                </span>
                <span className="text-white">{formatCents(movement.amount_cents)}</span>
              </li>
            ))}
          </ul>
        )}
      </Panel>

      <Panel title="Forecast">
        <div className="mb-4 flex items-end gap-3">
          <label className="text-xs text-slate-400">
            End date
            <input
              type="date"
              value={endDate}
              onChange={(e) => setEndDate(e.target.value)}
              className="mt-1 block rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white focus:border-accent focus:outline-none"
            />
          </label>
          {forecast && <ValueLabelBadge label={forecast.value_label} />}
        </div>

        {forecast && (
          <div className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-3">
              <div className="rounded-lg border border-slate-800 p-3">
                <p className="text-xs text-slate-500">Final balance</p>
                <p className="text-lg font-semibold text-white">{formatCents(forecast.final_balance_cents)}</p>
              </div>
              <div className="rounded-lg border border-slate-800 p-3">
                <p className="text-xs text-slate-500">Total interest</p>
                <p className="text-lg font-semibold text-white">{formatCents(forecast.total_interest_cents)}</p>
              </div>
              <div className="rounded-lg border border-slate-800 p-3">
                <p className="text-xs text-slate-500">Capitalised</p>
                <p className="text-lg font-semibold text-white">{formatCents(forecast.total_capitalised_cents)}</p>
              </div>
            </div>

            <table className="w-full text-sm">
              <thead>
                <tr className="text-left text-xs text-slate-500">
                  <th className="py-2">From</th>
                  <th className="py-2">To</th>
                  <th className="py-2">Balance</th>
                  <th className="py-2">Interest</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {forecast.segments.map((segment, i) => (
                  <tr key={i}>
                    <td className="py-2 text-slate-400">{segment.from}</td>
                    <td className="py-2 text-slate-400">{segment.to}</td>
                    <td className="py-2 text-white">{formatCents(segment.balance_cents)}</td>
                    <td className="py-2 text-white">{formatCents(segment.interest_cents)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Panel>
    </div>
  )
}
