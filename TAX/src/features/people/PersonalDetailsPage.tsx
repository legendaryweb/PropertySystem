import { Link, useSearchParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Button, Page } from '@property-system/ui'
import { getTaxEntities } from '../../api/endpoints'
import { EmptyState, QueryStatus, Panel } from '../../components/ui'
import { EntityDetailPage } from '../entities/EntityDetailPage'
import { SELECT_CLASS } from './particulars'

export function PersonalDetailsPage() {
  const [params, setParams] = useSearchParams()
  const { data: entities, isLoading, error, refetch } = useQuery({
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

  if (isLoading || error || !personals.length) {
    return (
      <Page
        title="Personal details"
        subtitle="ITR12 particulars — identity, date of birth, marital status and medical scheme."
      >
        <QueryStatus
          isLoading={isLoading}
          error={error}
          errorTitle="Could not load personal details"
          onRetry={() => {
            void refetch()
          }}
        >
          <EmptyState
            title="No personal taxpayer yet"
            description="Add a person to fill ITR12 particulars — identity, date of birth, marital status and medical scheme."
            action={
              <Link to="/people?setup=1">
                <Button>Add a person</Button>
              </Link>
            }
          />
        </QueryStatus>
      </Page>
    )
  }

  return (
    <Page
      title="Personal details"
      subtitle="ITR12 particulars — identity, date of birth, marital status and medical scheme."
    >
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
    </Page>
  )
}
