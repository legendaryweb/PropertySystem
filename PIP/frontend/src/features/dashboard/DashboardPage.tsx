import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import {
  Bar,
  BarChart,
  CartesianGrid,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts'
import { EmptyState, Page, PageError, PageHeader, PageLoader } from '@property-system/ui'
import { getDashboardSummary } from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'
import { StatCard } from '../../components/ui/StatCard'
import { formatScore } from '../../types'

export function DashboardPage() {
  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ['dashboard', 'summary'],
    queryFn: getDashboardSummary,
  })

  if (isLoading) {
    return (
      <Page title="Intelligence Dashboard" subtitle="Overview of your property knowledge base and deal pipeline">
        <PageLoader />
      </Page>
    )
  }

  if (error || !data) {
    return (
      <Page title="Intelligence Dashboard" subtitle="Overview of your property knowledge base and deal pipeline">
        <PageError
          title="Could not load dashboard summary"
          message="Check your connection and try again."
          onRetry={() => {
            void refetch()
          }}
        />
      </Page>
    )
  }

  const knowledgeData = [
    { name: 'Facts', count: data.knowledge_facts, fill: '#3b82f6' },
    { name: 'Evidence', count: data.evidence, fill: '#8b5cf6' },
    { name: 'Properties', count: data.properties, fill: '#22c55e' },
    { name: 'Deals', count: data.active_deals, fill: '#f59e0b' },
  ]

  return (
    <div className="space-y-8">
      <PageHeader
        title="Intelligence Dashboard"
        subtitle="Overview of your property knowledge base and deal pipeline"
      />

      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <Link to="/properties">
          <StatCard
            label="Properties"
            value={data.properties}
            accent="green"
            icon="🏠"
            subtitle="View all"
          />
        </Link>
        <StatCard
          label="Knowledge Facts"
          value={data.knowledge_facts}
          accent="blue"
          subtitle="Verified intelligence"
          icon="◈"
        />
        <StatCard
          label="Evidence Items"
          value={data.evidence}
          accent="purple"
          subtitle="Source documents"
          icon="◇"
        />
        <Link to="/deals">
          <StatCard
            label="Active Deals"
            value={data.active_deals}
            accent="amber"
            subtitle="In pipeline"
            icon="◆"
          />
        </Link>
      </div>

      <div className="grid gap-6 lg:grid-cols-2">
        <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
          <h2 className="mb-1 text-lg font-semibold text-white">Knowledge Growth</h2>
          <p className="mb-6 text-sm text-slate-500">Current intelligence inventory</p>
          <div className="h-64">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={knowledgeData} margin={{ top: 8, right: 8, left: -16, bottom: 0 }}>
                <CartesianGrid strokeDasharray="3 3" stroke="#334155" vertical={false} />
                <XAxis dataKey="name" tick={{ fill: '#94a3b8', fontSize: 12 }} axisLine={false} tickLine={false} />
                <YAxis tick={{ fill: '#94a3b8', fontSize: 12 }} axisLine={false} tickLine={false} />
                <Tooltip
                  contentStyle={{
                    backgroundColor: '#1e293b',
                    border: '1px solid #334155',
                    borderRadius: '8px',
                    color: '#e2e8f0',
                  }}
                />
                <Bar dataKey="count" radius={[4, 4, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </section>

        <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
          <div className="mb-4 flex items-center justify-between">
            <div>
              <h2 className="text-lg font-semibold text-white">Top Deals</h2>
              <p className="text-sm text-slate-500">Ranked by composite score</p>
            </div>
            <Link
              to="/deals"
              className="text-sm text-blue-400 hover:text-blue-300"
            >
              View all →
            </Link>
          </div>

          {data.top_deals.length === 0 ? (
            <EmptyState title="No active deals yet" description="Ingest a listing to open the first deal in the pipeline." />
          ) : (
            <div className="space-y-3">
              {data.top_deals.map((deal, index) => (
                <Link
                  key={deal.id}
                  to={`/deals/${deal.id}`}
                  className="flex items-center gap-4 rounded-lg border border-slate-800 bg-slate-850 p-4 transition-colors hover:border-slate-700"
                >
                  <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-800 text-sm font-bold text-slate-400">
                    {index + 1}
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className="truncate font-medium text-white">
                      {deal.property_address ?? `Deal #${deal.id}`}
                    </p>
                    <div className="mt-1 flex flex-wrap gap-2">
                      <Badge variant="success">Inv {formatScore(deal.investment_score)}</Badge>
                      <Badge variant="warning">Risk {formatScore(deal.risk_score)}</Badge>
                      <Badge>{deal.stage}</Badge>
                    </div>
                  </div>
                  <div className="text-right">
                    <p className="text-lg font-bold text-blue-400">
                      {formatScore(deal.composite_rank)}
                    </p>
                    <p className="text-xs text-slate-500">rank</p>
                  </div>
                </Link>
              ))}
            </div>
          )}
        </section>
      </div>
    </div>
  )
}
