import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { Button, Page, PageError, PageHeader, PageLoader } from '@property-system/ui'
import { getTaxEntity, getTaxEntityRelationships, updateTaxEntity } from '../../api/endpoints'
import { Panel } from '../../components/ui'
import type { TaxEntity } from '../../types'
import { readParticulars, TaxpayerParticularsFields } from '../people/TaxpayerParticularsFields'

export function EntityDetailPage({ entityId }: { entityId?: string } = {}) {
  const { id: routeId } = useParams<{ id: string }>()
  const id = entityId ?? routeId

  const { data: entity, isLoading, error, refetch } = useQuery({
    queryKey: ['tax-entity', id],
    queryFn: () => getTaxEntity(id!),
    enabled: id != null,
  })

  const { data: relationships } = useQuery({
    queryKey: ['tax-entity-relationships', id],
    queryFn: () => getTaxEntityRelationships(id!),
    enabled: id != null,
  })

  if (isLoading) {
    return (
      <Page title="Tax entity">
        <PageLoader />
      </Page>
    )
  }
  if (error) {
    return (
      <Page title="Tax entity">
        <PageError
          title="Could not load tax entity"
          message="Check your connection and try again."
          onRetry={() => {
            void refetch()
          }}
        />
      </Page>
    )
  }
  if (!entity) return null

  const personal = entity.type === 'personal'

  return (
    <div className="space-y-6">
      <PageHeader
        title={entity.name}
        subtitle={personal ? 'Personal details · ITR12 particulars' : `${entity.type} tax entity`}
      />

      {personal && !entity.date_of_birth && (
        <p className="rounded-lg border border-amber-500/30 bg-amber-950/30 px-4 py-3 text-sm text-amber-200">
          Date of birth is missing, so only the primary rebate can be applied. Set it below for the
          65–74 and 75+ rebates on ITR12.
        </p>
      )}

      <TaxpayerForm entity={entity} />

      <Panel title="Ownership and trust links">
        <p className="mb-3 text-xs text-slate-500">
          Shareholdings, trust founder and beneficiary links — not marital status. Marital status is
          saved in personal details above.
        </p>
        {!relationships?.length ? (
          <p className="text-sm text-slate-500">No shareholding or trust links recorded.</p>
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

function TaxpayerForm({ entity }: { entity: TaxEntity }) {
  const queryClient = useQueryClient()
  const [saved, setSaved] = useState(false)
  const save = useMutation({
    mutationFn: (payload: Partial<TaxEntity>) => updateTaxEntity(entity.id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['tax-entity', entity.id] })
      setSaved(true)
    },
  })

  function onSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    save.mutate(readParticulars(new FormData(e.currentTarget)))
  }

  return (
    <Panel title={entity.type === 'personal' ? 'ITR12 personal particulars' : 'Entity details'}>
      <form onSubmit={onSubmit} className="grid gap-3 sm:grid-cols-2">
        <TaxpayerParticularsFields
          entity={entity}
          showPersonal={entity.type === 'personal'}
          includeName
        />
        <div className="flex items-end gap-3 sm:col-span-2">
          <Button type="submit" disabled={save.isPending}>
            Save personal details
          </Button>
          {saved && <span className="text-xs text-slate-500">Saved</span>}
        </div>
      </form>
    </Panel>
  )
}
