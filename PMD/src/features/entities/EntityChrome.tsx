import type { ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { Button, EmptyState, Page, PageError, PageLoader } from '@property-system/ui'
import { useActiveEntity } from './useActiveEntity'

export function EntityChrome({
  title,
  subtitle,
  actions,
  children,
}: {
  title: string
  subtitle?: string
  actions?: ReactNode
  children: ReactNode
}) {
  const { entities, activeId, setSelectedId, isLoading, error, refetch } = useActiveEntity()

  return (
    <Page
      title={title}
      subtitle={subtitle}
      actions={
        entities.length > 0 ? (
          <div className="flex flex-wrap items-center gap-2">
            <select
              aria-label="Ownership entity"
              value={activeId}
              onChange={(e) => setSelectedId(e.target.value)}
              className="rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white"
            >
              {entities.map((entity) => (
                <option key={entity.id} value={entity.id}>
                  {entity.legal_name}
                </option>
              ))}
            </select>
            {actions}
          </div>
        ) : undefined
      }
    >
      {isLoading ? (
        <PageLoader />
      ) : error ? (
        <PageError
          title="Could not load ownership entities"
          message="Check your connection and try again. An empty list is not a failure."
          onRetry={() => {
            void refetch()
          }}
        />
      ) : entities.length === 0 ? (
        <EmptyState
          title="Create an ownership entity first"
          description="This page needs an ownership entity. Personal and business portfolios are separate profiles."
          action={
            <Link to="/entities">
              <Button>Add an entity</Button>
            </Link>
          }
        />
      ) : (
        children
      )}
    </Page>
  )
}
