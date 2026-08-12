import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { getDeals } from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'
import { formatScore } from '../../types'

export function DealsPage() {
  const { data: deals, isLoading, error } = useQuery({
    queryKey: ['deals'],
    queryFn: () => getDeals(),
  })

  if (isLoading) {
    return <PageLoader />
  }

  if (error) {
    return (
      <div className="rounded-xl border border-red-500/30 bg-red-950/30 p-6 text-red-300">
        Failed to load deals.
      </div>
    )
  }

  return (
    <div className="space-y-6">
      <header>
        <h1 className="text-2xl font-bold text-white">Deal Pipeline</h1>
        <p className="mt-1 text-sm text-slate-400">
          Investment opportunities ranked by composite score
        </p>
      </header>

      {!deals?.length ? (
        <div className="rounded-xl border border-slate-800 bg-slate-900 p-12 text-center">
          <p className="text-slate-400">No deals in your pipeline yet.</p>
          <Link to="/ingest" className="mt-2 inline-block text-sm text-blue-400 hover:text-blue-300">
            Ingest a property listing →
          </Link>
        </div>
      ) : (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {deals.map((deal) => (
            <Link
              key={deal.id}
              to={`/deals/${deal.id}`}
              className="group rounded-xl border border-slate-800 bg-slate-900 p-5 transition-all hover:border-slate-700 hover:shadow-lg hover:shadow-blue-500/5"
            >
              <div className="mb-3 flex items-start justify-between gap-2">
                <h2 className="font-semibold text-white group-hover:text-blue-300">
                  {deal.property?.address ?? `Deal #${deal.id}`}
                </h2>
                <Badge>{deal.stage}</Badge>
              </div>

              {deal.property?.description && (
                <p className="mb-4 line-clamp-2 text-sm text-slate-400">
                  {deal.property.description}
                </p>
              )}

              <div className="grid grid-cols-3 gap-3 border-t border-slate-800 pt-4">
                <ScoreBlock
                  label="Investment"
                  value={deal.investment_score}
                  color="text-green-400"
                />
                <ScoreBlock
                  label="Risk"
                  value={deal.risk_score}
                  color="text-amber-400"
                />
                <ScoreBlock
                  label="Rank"
                  value={deal.composite_rank}
                  color="text-blue-400"
                  highlight
                />
              </div>
            </Link>
          ))}
        </div>
      )}
    </div>
  )
}

function ScoreBlock({
  label,
  value,
  color,
  highlight = false,
}: {
  label: string
  value: number | null
  color: string
  highlight?: boolean
}) {
  return (
    <div className="text-center">
      <p className={`text-lg font-bold ${color} ${highlight ? 'text-xl' : ''}`}>
        {formatScore(value)}
      </p>
      <p className="text-xs text-slate-500">{label}</p>
    </div>
  )
}

function PageLoader() {
  return (
    <div className="flex h-64 items-center justify-center">
      <div className="h-8 w-8 animate-spin rounded-full border-2 border-slate-700 border-t-blue-500" />
    </div>
  )
}
