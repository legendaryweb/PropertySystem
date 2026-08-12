import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { PageHeader } from '@property-system/ui'
import { getProperties } from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'
import { formatCurrency } from '../../types'

export function PropertiesPage() {
  const { data: properties, isLoading, error } = useQuery({
    queryKey: ['properties'],
    queryFn: getProperties,
  })

  if (isLoading) {
    return <PageLoader />
  }

  if (error) {
    return (
      <div className="rounded-xl border border-red-500/30 bg-red-950/30 p-6 text-red-300">
        Failed to load properties.
      </div>
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Properties"
        subtitle="Browse and explore property listings from the Centurion seed data"
      />

      {!properties?.length ? (
        <div className="rounded-xl border border-slate-800 bg-slate-900 p-12 text-center">
          <p className="text-slate-400">No properties found in the system.</p>
          <Link to="/ingest" className="mt-2 inline-block text-sm text-blue-400 hover:text-blue-300">
            Add a property →
          </Link>
        </div>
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
