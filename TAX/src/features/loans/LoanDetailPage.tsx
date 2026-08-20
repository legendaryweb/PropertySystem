import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useParams } from 'react-router-dom'
import { PageHeader } from '@property-system/ui'
import { getLoanForecast, getTaxLoan } from '../../api/endpoints'
import { ErrorPanel, PageLoader, Panel, ValueLabelBadge } from '../../components/ui'
import { formatBps, formatCents, formatZar } from '../../types'

export function LoanDetailPage() {
  const { id } = useParams<{ id: string }>()

  const { data: loan, isLoading, error } = useQuery({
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

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load loan." />
  if (!loan) return null

  return (
    <div className="space-y-6">
      <PageHeader
        title={`${loan.lender?.name ?? 'Lender'} → ${loan.borrower?.name ?? 'Borrower'}`}
        subtitle="Loan detail and forecast"
      />

      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <Panel title="Principal">
          <p className="text-white">{formatZar(loan.principal)}</p>
        </Panel>
        <Panel title="Rate">
          <p className="text-white">{formatBps(loan.rate_bps)}</p>
        </Panel>
        <Panel title="Capitalises interest">
          <p className="text-white">{loan.capitalises_interest ? 'Yes' : 'No'}</p>
        </Panel>
        <Panel title="Period">
          <p className="text-sm text-white">{loan.start_date ?? '—'} → {loan.maturity ?? 'open'}</p>
        </Panel>
      </div>

      <Panel title="Forecast">
        <div className="mb-4 flex items-end gap-3">
          <label className="text-xs text-slate-400">
            End date
            <input
              type="date"
              value={endDate}
              onChange={(e) => setEndDate(e.target.value)}
              className="mt-1 block rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white focus:border-blue-500 focus:outline-none"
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
