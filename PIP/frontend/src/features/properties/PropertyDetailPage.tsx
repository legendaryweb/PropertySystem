import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import {
  getProperty,
  getKnowledgeFacts,
  getObservations,
  getDeals,
  getPropertyPriceHistory,
} from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'
import { ConfidenceBadge } from '../../components/ui/ConfidenceBadge'
import { formatCurrency, formatScore, formatCoord } from '../../types'

export function PropertyDetailPage() {
  const { id } = useParams<{ id: string }>()
  const propertyId = Number(id)

  const { data: property, isLoading, error } = useQuery({
    queryKey: ['properties', propertyId],
    queryFn: () => getProperty(propertyId),
    enabled: !Number.isNaN(propertyId),
  })

  const { data: facts } = useQuery({
    queryKey: ['facts', 'property', propertyId],
    queryFn: () => getKnowledgeFacts({ entity_type: 'property', entity_id: propertyId }),
    enabled: !Number.isNaN(propertyId),
  })

  const { data: observations } = useQuery({
    queryKey: ['observations', 'property', propertyId],
    queryFn: () => getObservations('property', propertyId),
    enabled: !Number.isNaN(propertyId),
  })

  const { data: deals } = useQuery({
    queryKey: ['deals-for-property', propertyId],
    queryFn: async () => {
      const allDeals = await getDeals()
      return allDeals.filter(deal => deal.property_id === propertyId)
    },
    enabled: !Number.isNaN(propertyId),
  })

  const { data: priceHistory } = useQuery({
    queryKey: ['price-history', propertyId],
    queryFn: () => getPropertyPriceHistory(propertyId),
    enabled: !Number.isNaN(propertyId),
  })

  if (isLoading) return <PageLoader />
  if (error || !property) {
    return (
      <div className="rounded-xl border border-red-500/30 bg-red-950/30 p-6 text-red-300">
        Property not found.
      </div>
    )
  }

  return (
    <div className="space-y-6">
      <div>
        <Link to="/properties" className="text-sm text-slate-500 hover:text-slate-300">
          ← Back to properties
        </Link>
        <h1 className="mt-2 text-2xl font-bold text-white">{property.address}</h1>
        {property.suburb && (
          <p className="mt-1 text-sm text-slate-400">
            {property.suburb.name}
            {property.suburb.municipality && `, ${property.suburb.municipality.name}`}
            {property.suburb.postal_code && ` · ${property.suburb.postal_code}`}
          </p>
        )}
      </div>

      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {property.listing_price && (
          <StatCard
            label="Listing Price"
            value={formatCurrency(property.listing_price)}
            variant="primary"
          />
        )}
        {property.bedrooms != null && (
          <StatCard label="Bedrooms" value={property.bedrooms.toString()} variant="info" />
        )}
        {property.bathrooms != null && (
          <StatCard label="Bathrooms" value={property.bathrooms.toString()} variant="info" />
        )}
        {property.monthly_levies && (
          <StatCard
            label="Monthly Levies"
            value={formatCurrency(property.monthly_levies)}
            variant="secondary"
          />
        )}
      </div>

      {property.description && (
        <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
          <h2 className="mb-3 text-lg font-semibold text-white">Description</h2>
          <p className="text-sm leading-relaxed text-slate-300">{property.description}</p>
        </section>
      )}

      {priceHistory && priceHistory.length > 1 && (
        <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
          <h2 className="mb-4 text-lg font-semibold text-white">Price History</h2>
          <div className="space-y-2">
            {priceHistory.map((point, index) => {
              const isLatest = index === priceHistory.length - 1
              const priceChange =
                index > 0
                  ? Number(point.amount) - Number(priceHistory[index - 1].amount)
                  : null

              return (
                <div
                  key={point.id}
                  className="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-850 p-4"
                >
                  <div className="flex-1">
                    <div className="flex items-center gap-2">
                      <p className="text-lg font-semibold text-white">
                        {formatCurrency(point.amount)}
                      </p>
                      {isLatest && (
                        <Badge variant="success">Current</Badge>
                      )}
                    </div>
                    <p className="mt-1 text-xs text-slate-500">
                      {new Date(point.observed_at).toLocaleDateString(undefined, {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                      })}
                    </p>
                  </div>
                  {priceChange !== null && (
                    <div
                      className={`text-sm font-medium ${
                        priceChange > 0
                          ? 'text-red-400'
                          : priceChange < 0
                            ? 'text-green-400'
                            : 'text-slate-400'
                      }`}
                    >
                      {priceChange > 0 ? '+' : ''}
                      {formatCurrency(priceChange)}
                    </div>
                  )}
                </div>
              )
            })}
          </div>
        </section>
      )}

      <div className="grid gap-6 lg:grid-cols-2">
        <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
          <h2 className="mb-4 text-lg font-semibold text-white">Property Details</h2>
          <dl className="grid gap-3">
            {property.complex && (
              <DetailRow
                label="Complex"
                value={
                  <Link
                    to={`/knowledge/complex/${property.complex.id}`}
                    className="text-blue-400 hover:text-blue-300"
                  >
                    {property.complex.name}
                  </Link>
                }
              />
            )}
            {property.suburb && (
              <DetailRow
                label="Suburb"
                value={
                  <Link
                    to={`/knowledge/suburb/${property.suburb.id}`}
                    className="text-blue-400 hover:text-blue-300"
                  >
                    {property.suburb.name}
                  </Link>
                }
              />
            )}
            {property.estate_agent && (
              <DetailRow
                label="Estate Agent"
                value={
                  <Link
                    to={`/knowledge/estate_agent/${property.estate_agent.id}`}
                    className="text-blue-400 hover:text-blue-300"
                  >
                    {property.estate_agent.name}
                    {property.estate_agent.agency && ` · ${property.estate_agent.agency}`}
                  </Link>
                }
              />
            )}
            {property.monthly_rates && (
              <DetailRow label="Monthly Rates" value={formatCurrency(property.monthly_rates)} />
            )}
            {property.latitude != null && property.longitude != null && (
              <DetailRow
                label="Coordinates"
                value={`${formatCoord(property.latitude)}, ${formatCoord(property.longitude)}`}
              />
            )}
            <DetailRow
              label="Created"
              value={new Date(property.created_at).toLocaleDateString()}
            />
          </dl>
        </section>

        {deals && deals.length > 0 && (
          <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
            <h2 className="mb-4 text-lg font-semibold text-white">Associated Deals</h2>
            <div className="space-y-3">
              {deals.map((deal) => (
                <Link
                  key={deal.id}
                  to={`/deals/${deal.id}`}
                  className="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-850 p-4 transition-colors hover:border-slate-700"
                >
                  <div className="space-y-1">
                    <div className="flex items-center gap-2">
                      <Badge>{deal.stage}</Badge>
                      {deal.notified && <Badge variant="success">Notified</Badge>}
                      {deal.dismissed_at && <Badge variant="danger">Dismissed</Badge>}
                    </div>
                    <div className="flex gap-3 text-xs text-slate-400">
                      <span>Inv: {formatScore(deal.investment_score)}</span>
                      <span>Risk: {formatScore(deal.risk_score)}</span>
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
          </section>
        )}
      </div>

      {facts && facts.length > 0 && (
        <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
          <h2 className="mb-4 text-lg font-semibold text-white">Knowledge Facts</h2>
          <div className="space-y-3">
            {facts.map((fact) => (
              <div
                key={fact.id}
                className="rounded-lg border border-blue-500/20 bg-fact-muted p-4"
              >
                <div className="flex items-start justify-between gap-3">
                  <div className="flex-1">
                    <p className="font-medium text-blue-200">{fact.fact_key}</p>
                    <p className="mt-1 text-sm text-slate-300">
                      {typeof fact.fact_value === 'object'
                        ? JSON.stringify(fact.fact_value)
                        : String(fact.fact_value)}
                    </p>
                  </div>
                  <ConfidenceBadge value={fact.confidence} level={fact.presentation_level} />
                </div>
                <div className="mt-2 flex gap-3 text-xs text-slate-500">
                  <Badge variant="fact">{fact.verification_status}</Badge>
                  <span>{fact.evidence_count} evidence</span>
                </div>
              </div>
            ))}
          </div>
          <Link
            to={`/knowledge/property/${property.id}`}
            className="mt-4 inline-block text-sm text-blue-400 hover:text-blue-300"
          >
            View full knowledge profile →
          </Link>
        </section>
      )}

      {observations && observations.length > 0 && (
        <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
          <h2 className="mb-4 text-lg font-semibold text-white">Observations</h2>
          <div className="space-y-3">
            {observations.map((obs) => {
              const isAi = obs.type === 'ai_summary'
              return (
                <div
                  key={obs.id}
                  className={`rounded-lg border p-4 ${
                    isAi
                      ? 'border-purple-500/20 bg-ai-muted'
                      : 'border-amber-500/20 bg-observation-muted'
                  }`}
                >
                  <div className="flex items-center justify-between gap-2">
                    <Badge variant={isAi ? 'ai' : 'observation'}>
                      {obs.type.replace(/_/g, ' ')}
                    </Badge>
                    {obs.observed_at && (
                      <time className="text-xs text-slate-500">
                        {new Date(obs.observed_at).toLocaleDateString()}
                      </time>
                    )}
                  </div>
                  <p className="mt-2 text-sm leading-relaxed text-slate-300">{obs.content}</p>
                </div>
              )
            })}
          </div>
        </section>
      )}
    </div>
  )
}

function StatCard({
  label,
  value,
  variant = 'primary',
}: {
  label: string
  value: string
  variant?: 'primary' | 'secondary' | 'info'
}) {
  const variants = {
    primary: 'border-green-500/30 bg-green-950/30 text-green-400',
    secondary: 'border-blue-500/30 bg-blue-950/30 text-blue-400',
    info: 'border-slate-700 bg-slate-850 text-slate-200',
  }

  return (
    <div className={`rounded-xl border p-5 ${variants[variant]}`}>
      <p className="text-xs text-slate-500">{label}</p>
      <p className="mt-1 text-2xl font-bold">{value}</p>
    </div>
  )
}

function DetailRow({ label, value }: { label: string; value: React.ReactNode }) {
  return (
    <div className="flex justify-between gap-4 border-b border-slate-800 pb-2">
      <dt className="text-sm text-slate-500">{label}</dt>
      <dd className="text-sm font-medium text-slate-200">{value}</dd>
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
