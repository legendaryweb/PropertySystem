import { useState, type FormEvent } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { search } from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'
import type { EntityType } from '../../types'
import { entityLabel } from '../../types'

const ENTITY_FILTERS: { value: string; label: string }[] = [
  { value: '', label: 'All types' },
  { value: 'property', label: 'Properties' },
  { value: 'complex', label: 'Complexes' },
  { value: 'suburb', label: 'Suburbs' },
  { value: 'knowledge_fact', label: 'Facts' },
  { value: 'observation', label: 'Observations' },
  { value: 'document', label: 'Documents' },
  { value: 'deal', label: 'Deals' },
]

export function SearchPage() {
  const [query, setQuery] = useState('')
  const [entityType, setEntityType] = useState('')
  const [submitted, setSubmitted] = useState('')

  const { data: results, isLoading, isFetching } = useQuery({
    queryKey: ['search', submitted, entityType],
    queryFn: () => search({ q: submitted, entity_type: entityType || undefined }),
    enabled: submitted.length > 0,
  })

  function handleSearch(e: FormEvent) {
    e.preventDefault()
    setSubmitted(query.trim())
  }

  function resultLink(entityType: EntityType, entityId: number): string {
    if (entityType === 'document') return `/documents/${entityId}`
    if (entityType === 'deal') return `/deals/${entityId}`
    if (entityType === 'property') return `/properties/${entityId}`
    return `/knowledge/${entityType}/${entityId}`
  }

  return (
    <div className="space-y-6">
      <header>
        <h1 className="text-2xl font-bold text-white">Global Search</h1>
        <p className="mt-1 text-sm text-slate-400">
          Search across properties, knowledge, documents, and deals
        </p>
      </header>

      <form onSubmit={handleSearch} className="flex flex-col gap-3 sm:flex-row">
        <div className="relative flex-1">
          <span className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500">⌕</span>
          <input
            type="search"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Search intelligence database…"
            className="w-full rounded-xl border border-slate-700 bg-slate-900 py-3 pl-10 pr-4 text-white placeholder-slate-500 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
          />
        </div>
        <select
          value={entityType}
          onChange={(e) => setEntityType(e.target.value)}
          className="rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-slate-300 focus:border-blue-500 focus:outline-none"
        >
          {ENTITY_FILTERS.map((f) => (
            <option key={f.value} value={f.value}>
              {f.label}
            </option>
          ))}
        </select>
        <button
          type="submit"
          className="rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white hover:bg-blue-500"
        >
          Search
        </button>
      </form>

      {submitted && (
        <div>
          {(isLoading || isFetching) && (
            <div className="flex h-32 items-center justify-center">
              <div className="h-8 w-8 animate-spin rounded-full border-2 border-slate-700 border-t-blue-500" />
            </div>
          )}

          {!isLoading && !isFetching && (
            <>
              <p className="mb-4 text-sm text-slate-500">
                {results?.length ?? 0} results for &ldquo;{submitted}&rdquo;
              </p>

              {!results?.length ? (
                <div className="rounded-xl border border-slate-800 bg-slate-900 p-12 text-center text-slate-400">
                  No results found.
                </div>
              ) : (
                <div className="divide-y divide-slate-800 rounded-xl border border-slate-800 bg-slate-900">
                  {results.map((result) => (
                    <Link
                      key={`${result.entity_type}-${result.entity_id}`}
                      to={resultLink(result.entity_type, result.entity_id)}
                      className="flex items-start justify-between gap-4 px-5 py-4 transition-colors hover:bg-slate-850"
                    >
                      <div className="min-w-0">
                        <p className="font-medium text-white">
                          {result.title || result.name || result.address || 'Untitled'}
                        </p>
                        {result.body && (
                          <p className="mt-1 line-clamp-2 text-sm text-slate-400">{result.body}</p>
                        )}
                      </div>
                      <div className="flex shrink-0 flex-col items-end gap-1">
                        <Badge variant="fact">{entityLabel(result.entity_type)}</Badge>
                        {result._score != null && (
                          <span className="text-xs text-slate-500">
                            score {Number(result._score).toFixed(2)}
                          </span>
                        )}
                      </div>
                    </Link>
                  ))}
                </div>
              )}
            </>
          )}
        </div>
      )}
    </div>
  )
}
