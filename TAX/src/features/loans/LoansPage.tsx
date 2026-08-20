import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { PageHeader } from '@property-system/ui'
import { getTaxLoans } from '../../api/endpoints'
import { EmptyState, ErrorPanel, PageLoader } from '../../components/ui'
import { formatBps, formatZar } from '../../types'

export function LoansPage() {
  const { data: loans, isLoading, error } = useQuery({
    queryKey: ['tax-loans'],
    queryFn: getTaxLoans,
  })

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load tax loans." />

  return (
    <div className="space-y-6">
      <PageHeader title="Loans" subtitle="Shareholder and related-party loans" />

      {!loans?.length ? (
        <EmptyState>No loans are visible to you.</EmptyState>
      ) : (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {loans.map((loan) => (
            <Link
              key={loan.id}
              to={`/loans/${loan.id}`}
              className="group rounded-xl border border-slate-800 bg-slate-900 p-5 transition-colors hover:border-slate-700"
            >
              <div className="mb-3 flex items-center justify-between">
                <span className="text-sm text-slate-400">{loan.lender?.name ?? 'Lender'} → {loan.borrower?.name ?? 'Borrower'}</span>
                <span className="text-xs text-slate-500">{formatBps(loan.rate_bps)}</span>
              </div>
              <div className="text-xl font-bold text-white group-hover:text-blue-300">
                {formatZar(loan.principal)}
              </div>
              <p className="mt-2 text-xs text-slate-500">
                From {loan.start_date ?? '—'}
                {loan.maturity ? ` · to ${loan.maturity}` : ''}
              </p>
            </Link>
          ))}
        </div>
      )}
    </div>
  )
}
