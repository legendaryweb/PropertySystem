import { Link, useSearchParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Button, PageHeader } from '@property-system/ui'
import { getTaxEntities } from '../../api/endpoints'
import { EmptyState, ErrorPanel, PageLoader, Panel } from '../../components/ui'
import { EntityDetailPage } from '../entities/EntityDetailPage'
import { SELECT_CLASS } from './particulars'

export function PersonalDetailsPage() {
  const [params, setParams] = useSearchParams()
  const { data: entities, isLoading, error } = useQuery({
    queryKey: ['tax-entities'],
    queryFn: getTaxEntities,
  })
  const personals = (entities ?? [])
    .filter((entity) => entity.type === 'personal')
    .slice()
    .sort((a, b) => a.name.localeCompare(b.name))
  const requestedId = params.get('person')
  const activeId =
    personals.find((entity) => entity.id === requestedId)?.id ?? personals[0]?.id ?? null

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load personal details." />

  if (!personals.length) {
    return (
      <div className="space-y-6">
        <PageHeader
          title="Personal details"
          subtitle="ITR12 particulars — identity, date of birth, marital status and medical scheme."
        />
        <Panel>
          <EmptyState>No personal taxpayer yet. Add one to fill ITR12 particulars.</EmptyState>
          <div className="mt-4">
            <Link to="/people?setup=1">
              <Button>Add a person</Button>
            </Link>
          </div>
        </Panel>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      {personals.length > 1 && (
        <label className="block text-sm font-medium text-slate-300">
          Person
          <select
            aria-label="Person"
            value={activeId ?? ''}
            onChange={(e) => {
              const next = new URLSearchParams(params)
              next.set('person', e.target.value)
              setParams(next, { replace: true })
            }}
            className={SELECT_CLASS}
          >
            {personals.map((entity) => (
              <option key={entity.id} value={entity.id}>
                {entity.name}
              </option>
            ))}
          </select>
        </label>
      )}
      <EntityDetailPage key={activeId} entityId={activeId ?? undefined} />
    </div>
  )
}
