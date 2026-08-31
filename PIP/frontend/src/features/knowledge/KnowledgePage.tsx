import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { EmptyState, PageError, PageHeader, PageLoader } from '@property-system/ui'
import { ENTITY_FETCHERS } from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'
import type { EntityRecord, EntityType } from '../../types'
import { entityDisplayName, entityLabel } from '../../types'

const BROWSABLE_ENTITIES: EntityType[] = [
  'property',
  'complex',
  'suburb',
  'municipality',
  'developer',
  'managing_agent',
  'body_corporate',
  'estate_agent',
  'inspection',
  'document',
]

export function KnowledgePage() {
  const [activeType, setActiveType] = useState<EntityType>('property')

  return (
    <div className="space-y-6">
      <PageHeader
        title="Knowledge Browser"
        subtitle="Explore entities and their associated intelligence"
      />

      <div className="flex flex-wrap gap-2">
        {BROWSABLE_ENTITIES.map((type) => (
          <button
            key={type}
            type="button"
            onClick={() => setActiveType(type)}
            className={`rounded-lg px-3 py-1.5 text-sm font-medium transition-colors ${
              activeType === type
                ? 'bg-blue-600 text-white'
                : 'border border-slate-700 text-slate-400 hover:border-slate-600 hover:text-slate-200'
            }`}
          >
            {entityLabel(type)}
          </button>
        ))}
      </div>

      <EntityList type={activeType} />
    </div>
  )
}

function EntityList({ type }: { type: EntityType }) {
  const { data, isLoading, error, refetch } = useQuery<EntityRecord[]>({
    queryKey: ['entities', type],
    queryFn: async () => {
      const fetcher = ENTITY_FETCHERS[type]
      return (await fetcher()) as EntityRecord[]
    },
  })

  if (isLoading) {
    return <PageLoader />
  }

  if (error) {
    return (
      <PageError
        title={`Could not load ${entityLabel(type).toLowerCase()} entities`}
        message="Check your connection and try again."
        onRetry={() => {
          void refetch()
        }}
      />
    )
  }

  const entities = data ?? []

  if (entities.length === 0) {
    return (
      <EmptyState
        title={`No ${entityLabel(type).toLowerCase()} entities yet`}
        description={`No ${entityLabel(type).toLowerCase()} entities found.`}
      />
    )
  }

  return (
    <div className="divide-y divide-slate-800 rounded-xl border border-slate-800 bg-slate-900">
      {entities.map((entity) => (
        <Link
          key={entity.id}
          to={`/knowledge/${type}/${entity.id}`}
          className="flex items-center justify-between px-5 py-4 transition-colors hover:bg-slate-850"
        >
          <div>
            <p className="font-medium text-white">{entityDisplayName(entity, type)}</p>
            <p className="mt-0.5 text-xs text-slate-500">ID {entity.id}</p>
          </div>
          <Badge variant="fact">{entityLabel(type)}</Badge>
        </Link>
      ))}
    </div>
  )
}
