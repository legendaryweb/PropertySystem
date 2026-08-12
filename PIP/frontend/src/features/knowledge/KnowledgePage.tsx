import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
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
      <header>
        <h1 className="text-2xl font-bold text-white">Knowledge Browser</h1>
        <p className="mt-1 text-sm text-slate-400">
          Explore entities and their associated intelligence
        </p>
      </header>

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
  const { data, isLoading, error } = useQuery<EntityRecord[]>({
    queryKey: ['entities', type],
    queryFn: async () => {
      const fetcher = ENTITY_FETCHERS[type]
      return (await fetcher()) as EntityRecord[]
    },
  })

  if (isLoading) {
    return (
      <div className="flex h-48 items-center justify-center">
        <div className="h-8 w-8 animate-spin rounded-full border-2 border-slate-700 border-t-blue-500" />
      </div>
    )
  }

  if (error) {
    return (
      <div className="rounded-xl border border-red-500/30 bg-red-950/30 p-6 text-red-300">
        Failed to load {entityLabel(type).toLowerCase()} entities.
      </div>
    )
  }

  const entities = data ?? []

  if (entities.length === 0) {
    return (
      <div className="rounded-xl border border-slate-800 bg-slate-900 p-12 text-center text-slate-400">
        No {entityLabel(type).toLowerCase()} entities found.
      </div>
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
