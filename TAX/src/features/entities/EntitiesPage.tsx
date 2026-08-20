import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { PageHeader } from '@property-system/ui'
import { getTaxEntities } from '../../api/endpoints'
import { EmptyState, ErrorPanel, PageLoader } from '../../components/ui'

const TYPE_LABELS: Record<string, string> = {
  personal: 'Personal',
  business: 'Business',
  trust: 'Trust',
}

export function EntitiesPage() {
  const { data: entities, isLoading, error } = useQuery({
    queryKey: ['tax-entities'],
    queryFn: getTaxEntities,
  })

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load tax entities." />

  return (
    <div className="space-y-6">
      <PageHeader title="Entities" subtitle="Tax entities scoped to you through profile grants" />

      {!entities?.length ? (
        <EmptyState>No tax entities are visible to you.</EmptyState>
      ) : (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {entities.map((entity) => (
            <Link
              key={entity.id}
              to={`/entities/${entity.id}`}
              className="group rounded-xl border border-slate-800 bg-slate-900 p-5 transition-colors hover:border-slate-700"
            >
              <div className="mb-2 flex items-center justify-between">
                <span className="rounded-md border border-slate-700 px-2 py-0.5 text-xs text-slate-400 capitalize">
                  {TYPE_LABELS[entity.type] ?? entity.type}
                </span>
              </div>
              <h2 className="font-semibold text-white group-hover:text-blue-300">{entity.name}</h2>
              {entity.tax_reference_number && (
                <p className="mt-1 text-sm text-slate-500">TRN {entity.tax_reference_number}</p>
              )}
            </Link>
          ))}
        </div>
      )}
    </div>
  )
}
