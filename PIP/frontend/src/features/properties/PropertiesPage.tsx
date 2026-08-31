import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { Button, EmptyState, Page, PageError, PageLoader } from '@property-system/ui'
import { getProperties } from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'
import { formatCurrency } from '../../types'

export function PropertiesPage() {
  const { data: properties, isLoading, error, refetch } = useQuery({
    queryKey: ['properties'],
    queryFn: getProperties,
  })

  return (
    <Page
      title="Properties"
      subtitle="Browse and explore property listings from the Centurion seed data"
    >
      {isLoading ? (
        <PageLoader />
      ) : error ? (
        <PageError
          title="Could not load properties"
          message="Check your connection and try again."
          onRetry={() => {
            void refetch()
          }}
        />
      ) : !properties?.length ? (
        <EmptyState
          title="No properties yet"
          description="No properties found in the system."
          action={
            <Link to="/ingest">
              <Button>Add a property</Button>
            </Link>
          }
        />
      ) : (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {properties.map((property) => (
            <Link
              key={property.id}
              to={`/properties/${property.id}`}
              className="group rounded-xl border border-slate-800 bg-slate-900 p-5 transition-all hover:border-slate-700 hover:shadow-lg hover:shadow-green-500/5"
            >
              <div className="mb-3">
                <h2 className="font-semibold text-white group-hover:text-green-300">
                  {property.address}
                </h2>
                {property.suburb && (
                  <p className="mt-1 text-sm text-slate-500">
                    {property.suburb.name}
                    {property.suburb.municipality && `, ${property.suburb.municipality.name}`}
                  </p>
                )}
              </div>

              {property.description && (
                <p className="mb-4 line-clamp-2 text-sm text-slate-400">
                  {property.description}
                </p>
              )}

              <div className="space-y-2 border-t border-slate-800 pt-4">
                {property.listing_price && (
                  <div className="flex items-baseline justify-between">
                    <span className="text-xs text-slate-500">Listing Price</span>
                    <span className="text-lg font-bold text-green-400">
                      {formatCurrency(property.listing_price)}
                    </span>
                  </div>
                )}

                <div className="flex flex-wrap gap-2">
                  {property.bedrooms != null && (
                    <Badge variant="info">🛏 {property.bedrooms}</Badge>
                  )}
                  {property.bathrooms != null && (
                    <Badge variant="info">🚿 {property.bathrooms}</Badge>
                  )}
                  {property.complex && (
                    <Badge variant="success">{property.complex.name}</Badge>
                  )}
                </div>

                {(property.monthly_levies || property.monthly_rates) && (
                  <div className="flex justify-between gap-4 text-xs text-slate-500">
                    {property.monthly_levies && (
                      <span>Levies: {formatCurrency(property.monthly_levies)}</span>
                    )}
                    {property.monthly_rates && (
                      <span>Rates: {formatCurrency(property.monthly_rates)}</span>
                    )}
                  </div>
                )}
              </div>
            </Link>
          ))}
        </div>
      )}
    </Page>
  )
}
