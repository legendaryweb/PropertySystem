import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { Button, EmptyState, Page, PageError, PageLoader } from '@property-system/ui'
import { getDeals } from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'
import { formatScore } from '../../types'

export function DealsPage() {
  const { data: deals, isLoading, error, refetch } = useQuery({
    queryKey: ['deals'],
    queryFn: () => getDeals(),
  })

  if (isLoading) {
    return (
      <Page title="Deal Pipeline" subtitle="Investment opportunities ranked by composite score">
        <PageLoader />
      </Page>
    )
  }

  if (error) {
    return (
      <Page title="Deal Pipeline" subtitle="Investment opportunities ranked by composite score">
        <PageError
          title="Could not load deals"
          message="Check your connection and try again."
          onRetry={() => {
            void refetch()
          }}
        />
      </Page>
    )
  }

  return (
    <Page title="Deal Pipeline" subtitle="Investment opportunities ranked by composite score">
      {!deals?.length ? (
        <EmptyState
          title="No deals yet"
          description="No deals in your pipeline yet."
          action={
            <Link to="/ingest">
              <Button>Ingest a listing</Button>
            </Link>
          }
        />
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
    </Page>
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
