import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { PageHeader } from '@property-system/ui'
import { getTaxEntity, getTaxEntityRelationships } from '../../api/endpoints'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'

export function EntityDetailPage() {
  const { id } = useParams<{ id: string }>()

  const { data: entity, isLoading, error } = useQuery({
    queryKey: ['tax-entity', id],
    queryFn: () => getTaxEntity(id!),
    enabled: id != null,
  })

  const { data: relationships } = useQuery({
    queryKey: ['tax-entity-relationships', id],
    queryFn: () => getTaxEntityRelationships(id!),
    enabled: id != null,
  })

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load tax entity." />
  if (!entity) return null

  return (
    <div className="space-y-6">
      <PageHeader title={entity.name} subtitle={`${entity.type} tax entity`} />

      <div className="grid gap-4 sm:grid-cols-3">
        <Panel title="Type">
          <p className="capitalize text-white">{entity.type}</p>
        </Panel>
        <Panel title="Tax reference number">
          <p className="text-white">{entity.tax_reference_number ?? '—'}</p>
        </Panel>
        <Panel title="Tax residency">
          <p className="text-white">{entity.tax_residency ?? '—'}</p>
        </Panel>
      </div>

      <Panel title="Relationships">
        {!relationships?.length ? (
          <p className="text-sm text-slate-500">No outgoing relationships recorded.</p>
        ) : (
          <ul className="divide-y divide-slate-800">
            {relationships.map((rel) => (
              <li key={rel.id} className="flex items-center justify-between py-3">
                <div>
                  <span className="text-sm text-white">{rel.type}</span>
                  {rel.target && (
                    <Link
                      to={`/entities/${rel.target.id}`}
                      className="ml-2 text-sm text-blue-400 hover:text-blue-300"
                    >
                      {rel.target.name}
                    </Link>
                  )}
                </div>
                {rel.share_count != null && (
                  <span className="text-xs text-slate-500">
                    {rel.share_count} {rel.share_class ?? 'shares'}
                  </span>
                )}
              </li>
            ))}
          </ul>
        )}
      </Panel>
    </div>
  )
}
