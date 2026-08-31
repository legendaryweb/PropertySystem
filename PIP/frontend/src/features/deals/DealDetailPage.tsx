import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { dismissDeal, explainDeal, getDeal, rescoreDeal } from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'
import { ConfidenceBadge } from '../../components/ui/ConfidenceBadge'
import { formatCurrency, formatScore } from '../../types'

export function DealDetailPage() {
  const { id } = useParams<{ id: string }>()
  const dealId = Number(id)
  const queryClient = useQueryClient()

  const { data: deal, isLoading, error } = useQuery({
    queryKey: ['deals', dealId],
    queryFn: () => getDeal(dealId),
    enabled: !Number.isNaN(dealId),
  })

  const dismissMutation = useMutation({
    mutationFn: () => dismissDeal(dealId),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['deals'] }),
  })

  const rescoreMutation = useMutation({
    mutationFn: () => rescoreDeal(dealId),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['deals', dealId] }),
  })

  const explainMutation = useMutation({
    mutationFn: () => explainDeal(dealId),
  })

  if (isLoading) return <PageLoader />
  if (error || !deal) {
    return (
      <div className="rounded-xl border border-red-500/30 bg-red-950/30 p-6 text-red-300">
        Deal not found.
      </div>
    )
  }

  const property = deal.property

  return (
    <div className="space-y-6">
      <div className="flex items-start justify-between gap-4">
        <div>
          <Link to="/deals" className="text-sm text-slate-500 hover:text-slate-300">
            ← Back to deals
          </Link>
          <h1 className="mt-2 text-2xl font-bold text-white">
            {property?.address ?? `Deal #${deal.id}`}
          </h1>
          <div className="mt-2 flex flex-wrap gap-2">
            <Badge>{deal.stage}</Badge>
            {deal.notified && <Badge variant="success">Notified</Badge>}
            {deal.dismissed_at && <Badge variant="danger">Dismissed</Badge>}
          </div>
        </div>

        <div className="flex flex-wrap gap-2">
          <button
            type="button"
            onClick={() => rescoreMutation.mutate()}
            disabled={rescoreMutation.isPending}
            className="rounded-lg border border-slate-700 px-4 py-2 text-sm text-slate-300 hover:border-slate-600 hover:text-white disabled:opacity-50"
          >
            {rescoreMutation.isPending ? 'Rescoring…' : 'Rescore'}
          </button>
          <button
            type="button"
            onClick={() => explainMutation.mutate()}
            disabled={explainMutation.isPending}
            className="rounded-lg border border-purple-500/40 bg-ai-muted px-4 py-2 text-sm text-purple-300 hover:border-purple-500/60 disabled:opacity-50"
          >
            {explainMutation.isPending ? 'Analyzing…' : 'AI Explain'}
          </button>
          {!deal.dismissed_at && (
            <button
              type="button"
              onClick={() => dismissMutation.mutate()}
              disabled={dismissMutation.isPending}
              className="rounded-lg border border-red-500/40 px-4 py-2 text-sm text-red-300 hover:border-red-500/60 disabled:opacity-50"
            >
              Dismiss
            </button>
          )}
        </div>
      </div>

      <div className="grid gap-4 sm:grid-cols-3">
        <ScoreCard label="Investment Score" value={deal.investment_score} color="green" />
        <ScoreCard label="Risk Score" value={deal.risk_score} color="amber" />
        <ScoreCard label="Composite Rank" value={deal.composite_rank} color="blue" highlight />
      </div>

      <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
        <h2 className="mb-3 text-lg font-semibold text-white">Score assumptions</h2>
        <p className="mb-4 text-sm text-slate-400">
          The rank is only as good as the bond terms behind it. Unvalued inputs show an em dash, not
          R0.
        </p>
        <dl className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <DetailItem
            label="Bond rate"
            value={
              deal.score_assumptions?.bond_rate_percent != null
                ? `${deal.score_assumptions.bond_rate_percent}%`
                : '—'
            }
          />
          <DetailItem
            label="Bond term"
            value={
              deal.score_assumptions?.bond_term_years != null
                ? `${deal.score_assumptions.bond_term_years} years`
                : '—'
            }
          />
          <DetailItem
            label="LTV"
            value={
              deal.score_assumptions?.ltv_percent != null
                ? `${deal.score_assumptions.ltv_percent}%`
                : '—'
            }
          />
          <DetailItem
            label="Instalment"
            value={formatCurrency(deal.score_assumptions?.monthly_instalment)}
          />
        </dl>
      </section>

      {property && (
        <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
          <h2 className="mb-4 text-lg font-semibold text-white">Property Details</h2>
          <dl className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <DetailItem label="Listing Price" value={formatCurrency(property.listing_price)} />
            <DetailItem label="Bedrooms" value={property.bedrooms ?? '—'} />
            <DetailItem label="Bathrooms" value={property.bathrooms ?? '—'} />
            <DetailItem label="Monthly Levies" value={formatCurrency(property.monthly_levies)} />
            <DetailItem label="Monthly Rates" value={formatCurrency(property.monthly_rates)} />
            <DetailItem label="Suburb" value={property.suburb?.name ?? '—'} />
          </dl>
          {property.description && (
            <p className="mt-4 text-sm leading-relaxed text-slate-400">{property.description}</p>
          )}
          <div className="mt-4">
            <Link
              to={`/knowledge/property/${property.id}`}
              className="text-sm text-blue-400 hover:text-blue-300"
            >
              View knowledge profile →
            </Link>
          </div>
        </section>
      )}

      {explainMutation.data && (
        <section className="rounded-xl border border-purple-500/30 bg-ai-muted p-6">
          <div className="mb-3 flex items-center justify-between">
            <h2 className="text-lg font-semibold text-purple-200">AI Analysis</h2>
            <ConfidenceBadge value={explainMutation.data.confidence} />
          </div>
          <div className="space-y-2 text-sm text-purple-100/90">
            {Object.entries(explainMutation.data.data).map(([key, value]) => (
              <div key={key}>
                <span className="font-medium capitalize text-purple-300">
                  {key.replace(/_/g, ' ')}:
                </span>{' '}
                {typeof value === 'object' ? JSON.stringify(value) : String(value)}
              </div>
            ))}
          </div>
          <p className="mt-3 text-xs text-purple-400/60">
            Provider: {explainMutation.data.provider}
            {explainMutation.data.from_cache && ' (cached)'}
          </p>
        </section>
      )}
    </div>
  )
}

function ScoreCard({
  label,
  value,
  color,
  highlight = false,
}: {
  label: string
  value: number | null
  color: 'green' | 'amber' | 'blue'
  highlight?: boolean
}) {
  const colors = {
    green: 'border-green-500/30 bg-green-950/30 text-green-400',
    amber: 'border-amber-500/30 bg-amber-950/30 text-amber-400',
    blue: 'border-blue-500/30 bg-blue-950/30 text-blue-400',
  }

  return (
    <div className={`rounded-xl border p-5 text-center ${colors[color]}`}>
      <p className={`font-bold ${highlight ? 'text-4xl' : 'text-3xl'}`}>{formatScore(value)}</p>
      <p className="mt-1 text-xs text-slate-400">{label}</p>
    </div>
  )
}

function DetailItem({ label, value }: { label: string; value: string | number }) {
  return (
    <div>
      <dt className="text-xs text-slate-500">{label}</dt>
      <dd className="mt-0.5 text-sm font-medium text-slate-200">{value}</dd>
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
