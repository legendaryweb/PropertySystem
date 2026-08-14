import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import {
  ENTITY_DETAIL_FETCHERS,
  getKnowledgeFacts,
  getObservations,
  getTimeline,
} from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'
import { ConfidenceBadge } from '../../components/ui/ConfidenceBadge'
import type { EntityRecord, EntityType, KnowledgeFact, Observation, TimelineEvent } from '../../types'
import { entityDisplayName, entityLabel } from '../../types'

async function fetchEntity(type: EntityType, id: number): Promise<EntityRecord> {
  return ENTITY_DETAIL_FETCHERS[type](id) as Promise<EntityRecord>
}

type Tab = 'timeline' | 'facts' | 'observations'

export function EntityDetailPage() {
  const { type, id } = useParams<{ type: string; id: string }>()
  const entityType = type as EntityType
  const entityId = Number(id)
  const [activeTab, setActiveTab] = useState<Tab>('timeline')

  const { data: entity, isLoading, error } = useQuery<EntityRecord>({
    queryKey: ['entity', entityType, entityId],
    queryFn: () => fetchEntity(entityType, entityId),
    enabled: !Number.isNaN(entityId) && entityType in ENTITY_DETAIL_FETCHERS,
  })

  const { data: facts } = useQuery({
    queryKey: ['facts', entityType, entityId],
    queryFn: () => getKnowledgeFacts({ entity_type: entityType, entity_id: entityId }),
    enabled: activeTab === 'facts',
  })

  const { data: observations } = useQuery({
    queryKey: ['observations', entityType, entityId],
    queryFn: () => getObservations(entityType, entityId),
    enabled: activeTab === 'observations',
  })

  const { data: timeline } = useQuery({
    queryKey: ['timeline', entityType, entityId],
    queryFn: () => getTimeline(entityType, entityId),
    enabled: activeTab === 'timeline',
  })

  if (isLoading) return <PageLoader />
  if (error || !entity) {
    return (
      <div className="rounded-xl border border-red-500/30 bg-red-950/30 p-6 text-red-300">
        Entity not found.
      </div>
    )
  }

  const tabs: { key: Tab; label: string }[] = [
    { key: 'timeline', label: 'Timeline' },
    { key: 'facts', label: 'Facts' },
    { key: 'observations', label: 'Observations' },
  ]

  return (
    <div className="space-y-6">
      <div>
        <Link to="/knowledge" className="text-sm text-slate-500 hover:text-slate-300">
          ← Back to knowledge
        </Link>
        <div className="mt-2 flex items-center gap-3">
          <h1 className="text-2xl font-bold text-white">
            {entityDisplayName(entity, entityType)}
          </h1>
          <Badge variant="fact">{entityLabel(entityType)}</Badge>
        </div>
        <p className="mt-1 text-sm text-slate-500">Entity ID {entityId}</p>
      </div>

      <div className="flex gap-1 border-b border-slate-800">
        {tabs.map((tab) => (
          <button
            key={tab.key}
            type="button"
            onClick={() => setActiveTab(tab.key)}
            className={`px-4 py-2.5 text-sm font-medium transition-colors ${
              activeTab === tab.key
                ? 'border-b-2 border-blue-500 text-white'
                : 'text-slate-400 hover:text-slate-200'
            }`}
          >
            {tab.label}
          </button>
        ))}
      </div>

      {activeTab === 'timeline' && <TimelineTab events={timeline ?? []} />}
      {activeTab === 'facts' && <FactsTab facts={facts ?? []} />}
      {activeTab === 'observations' && <ObservationsTab observations={observations ?? []} />}
    </div>
  )
}

function TimelineTab({ events }: { events: TimelineEvent[] }) {
  if (events.length === 0) {
    return <EmptyState message="No timeline events recorded yet." />
  }

  return (
    <div className="relative space-y-0">
      {events.map((event, index) => (
        <div key={event.id} className="relative flex gap-4 pb-6">
          {index < events.length - 1 && (
            <div className="absolute left-[11px] top-6 h-full w-px bg-slate-700" />
          )}
          <div className="relative z-10 mt-1 h-[22px] w-[22px] shrink-0 rounded-full border-2 border-slate-600 bg-slate-800" />
          <div className="flex-1 rounded-lg border border-slate-800 bg-slate-900 p-4">
            <div className="flex items-center justify-between gap-2">
              <Badge>{event.event_type.replace(/_/g, ' ')}</Badge>
              <time className="text-xs text-slate-500">
                {new Date(event.occurred_at).toLocaleString()}
              </time>
            </div>
            {Object.keys(event.payload).length > 0 && (
              <pre className="mt-2 overflow-x-auto text-xs text-slate-400">
                {JSON.stringify(event.payload, null, 2)}
              </pre>
            )}
          </div>
        </div>
      ))}
    </div>
  )
}

function FactsTab({ facts }: { facts: KnowledgeFact[] }) {
  if (facts.length === 0) {
    return <EmptyState message="No knowledge facts for this entity." />
  }

  return (
    <div className="space-y-3">
      {facts.map((fact) => (
        <div
          key={fact.id}
          className="rounded-lg border border-blue-500/20 bg-fact-muted p-4"
        >
          <div className="flex items-start justify-between gap-3">
            <div>
              <p className="font-medium text-blue-200">{fact.fact_key}</p>
              <p className="mt-1 text-sm text-slate-300">
                {typeof fact.fact_value === 'object'
                  ? JSON.stringify(fact.fact_value)
                  : String(fact.fact_value)}
              </p>
            </div>
            <ConfidenceBadge value={fact.confidence} level={fact.presentation_level} />
          </div>
          <div className="mt-3 flex flex-wrap gap-2">
            <Badge variant="fact">{fact.verification_status}</Badge>
            <span className="text-xs text-slate-500">
              {fact.evidence_count} evidence · {fact.source_count} sources
            </span>
          </div>
        </div>
      ))}
    </div>
  )
}

function ObservationsTab({ observations }: { observations: Observation[] }) {
  if (observations.length === 0) {
    return <EmptyState message="No observations recorded for this entity." />
  }

  return (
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
                  {new Date(obs.observed_at).toLocaleString()}
                </time>
              )}
            </div>
            <p className="mt-2 text-sm leading-relaxed text-slate-300">{obs.content}</p>
          </div>
        )
      })}
    </div>
  )
}

function EmptyState({ message }: { message: string }) {
  return (
    <div className="rounded-xl border border-slate-800 bg-slate-900 p-12 text-center text-slate-400">
      {message}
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
