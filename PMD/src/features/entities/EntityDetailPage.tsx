import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useNavigate, useParams } from 'react-router-dom'
import { Button, EmptyState, Input, Page, PageError, PageLoader } from '@property-system/ui'
import {
  deleteOwnershipEntity,
  getOwnershipEntities,
  getTimeline,
  issueGrant,
  revokeGrant,
  transferOwnership,
  updateOwnershipEntity,
} from '../../api/endpoints'
import { Panel } from '../../components/ui'
import type { FormEvent } from 'react'

function errorMessage(error: unknown): string {
  if (error && typeof error === 'object' && 'response' in error) {
    const data = (error as { response?: { data?: { message?: string } } }).response?.data
    if (data?.message) return data.message
  }
  return 'Request failed.'
}

export function EntityDetailPage() {
  const { id } = useParams()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const { data: entities, isLoading, error, refetch } = useQuery({
    queryKey: ['ownership-entities'],
    queryFn: getOwnershipEntities,
  })
  const entity = entities?.find((row) => row.id === id)
  const { data: timeline } = useQuery({
    queryKey: ['timeline', id],
    queryFn: () => getTimeline(id!),
    enabled: id != null,
  })
  const grant = useMutation({
    mutationFn: (payload: { email: string; grantLevel: string }) =>
      issueGrant(id!, { email: payload.email, grantLevel: payload.grantLevel }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['ownership-entities'] }),
  })
  const revoke = useMutation({
    mutationFn: (userId: number) => revokeGrant(id!, userId),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['ownership-entities'] }),
  })
  const yearStart = useMutation({
    mutationFn: (month: number) => updateOwnershipEntity(id!, { financial_year_start_month: month }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['ownership-entities'] }),
  })
  const taxRefs = useMutation({
    mutationFn: (payload: Record<string, unknown>) => updateOwnershipEntity(id!, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['ownership-entities'] }),
  })
  const transfer = useMutation({
    mutationFn: (email: string) => transferOwnership(id!, email),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['ownership-entities'] }),
  })
  const remove = useMutation({
    mutationFn: () => deleteOwnershipEntity(id!),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['ownership-entities'] })
      navigate('/entities')
    },
  })

  async function onGrant(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await grant.mutateAsync({
      email: String(form.get('email')),
      grantLevel: String(form.get('grant_level')),
    })
    e.currentTarget.reset()
  }

  if (isLoading) {
    return (
      <Page title="Ownership entity" subtitle="Access is by grant.">
        <PageLoader />
      </Page>
    )
  }
  if (error) {
    return (
      <Page title="Ownership entity" subtitle="Access is by grant.">
        <PageError
          title="Could not load this entity"
          message="Check your connection and try again."
          onRetry={() => {
            void refetch()
          }}
        />
      </Page>
    )
  }
  if (!entity) {
    return (
      <Page title="Ownership entity" subtitle="Access is by grant.">
        <EmptyState
          title="This entity is not visible to you"
          description="You need a grant on the ownership entity before it appears here."
          action={
            <Button type="button" variant="secondary" onClick={() => navigate('/entities')}>
              Back to entities
            </Button>
          }
        />
      </Page>
    )
  }

  return (
    <Page title={entity.legal_name} subtitle={`${entity.kind} · your grant is ${entity.grant_level}`}>
      <Panel title="Financial year">
        <p className="mb-3 text-sm text-slate-400">
          Annual roll-ups follow this entity&apos;s year, not the calendar year or a tax year.
        </p>
        <form
          onSubmit={async (e) => {
            e.preventDefault()
            const form = new FormData(e.currentTarget)
            await yearStart.mutateAsync(Number(form.get('financial_year_start_month')))
          }}
          className="grid gap-3 sm:grid-cols-2"
        >
          <label className="text-sm text-slate-300">
            Starts in
            <select
              name="financial_year_start_month"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
              defaultValue={entity.financial_year_start_month ?? 1}
            >
              {Array.from({ length: 12 }, (_, i) => (
                <option key={i + 1} value={i + 1}>
                  {new Date(2026, i, 1).toLocaleString('en-ZA', { month: 'long' })}
                </option>
              ))}
            </select>
          </label>
          <Button type="submit" disabled={yearStart.isPending}>
            Save year start
          </Button>
        </form>
      </Panel>
      <Panel title="TAX correspondence">
        <p className="mb-3 text-sm text-slate-400">
          A PMD ownership entity and a TAX tax entity may correspond. Neither is authoritative for
          the other. Grants do not propagate.
        </p>
        <form
          onSubmit={async (e) => {
            e.preventDefault()
            const form = new FormData(e.currentTarget)
            await taxRefs.mutateAsync({
              tax_entity_id: String(form.get('tax_entity_id') || '') || null,
              tax_profile_id: String(form.get('tax_profile_id') || '') || null,
            })
          }}
          className="grid gap-3 sm:grid-cols-2"
        >
          <Input name="tax_entity_id" label="TAX entity id" defaultValue={entity.tax_entity_id ?? ''} />
          <Input name="tax_profile_id" label="TAX profile id" defaultValue={entity.tax_profile_id ?? ''} />
          <Button type="submit" disabled={taxRefs.isPending}>
            Save TAX references
          </Button>
        </form>
      </Panel>
      <Panel title="Issue a grant">
        <p className="mb-3 text-sm text-slate-400">
          Owner and admin may share this entity. Integrate is required before it can enter a
          cross-entity aggregate. Ungranted ids 404.
        </p>
        <form onSubmit={onGrant} className="grid gap-3 sm:grid-cols-3">
          <Input name="email" label="User email" type="email" required />
          <label className="text-sm text-slate-300">
            Level
            <select
              name="grant_level"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
              defaultValue="view"
            >
              <option value="view">view</option>
              <option value="integrate">integrate</option>
              <option value="admin">admin</option>
              <option value="owner">owner</option>
            </select>
          </label>
          <Button type="submit" disabled={grant.isPending}>
            Save grant
          </Button>
        </form>
        <ul className="mt-4 divide-y divide-slate-800 text-sm text-slate-300">
          {(entity.grants ?? []).map((row) => (
            <li key={`${row.user_id}-${row.grant_level}`} className="flex items-center justify-between py-2">
              <span>
                {row.email ?? `user ${row.user_id}`} · {row.grant_level}
              </span>
              <Button
                type="button"
                size="sm"
                variant="secondary"
                disabled={revoke.isPending}
                onClick={() => revoke.mutate(row.user_id)}
              >
                Revoke
              </Button>
            </li>
          ))}
        </ul>
      </Panel>
      {entity.grant_level === 'owner' && (
        <Panel title="Ownership">
          <p className="mb-3 text-sm text-slate-400">
            Transfer grants the successor owner and demotes you to admin. Deleting is only
            allowed when this entity holds no owned stock.
          </p>
          <form
            onSubmit={async (e) => {
              e.preventDefault()
              const form = new FormData(e.currentTarget)
              await transfer.mutateAsync(String(form.get('email')))
              e.currentTarget.reset()
            }}
            className="grid gap-3 sm:grid-cols-2"
          >
            <Input name="email" label="Successor email" type="email" required />
            <Button type="submit" disabled={transfer.isPending}>
              Transfer ownership
            </Button>
          </form>
          {transfer.error && (
            <p className="mt-2 text-sm text-rose-400">{errorMessage(transfer.error)}</p>
          )}
          <div className="mt-6 border-t border-slate-800 pt-4">
            <Button
              type="button"
              variant="secondary"
              disabled={remove.isPending}
              onClick={() => remove.mutate()}
            >
              Delete empty entity
            </Button>
            {remove.error && (
              <p className="mt-2 text-sm text-rose-400">{errorMessage(remove.error)}</p>
            )}
          </div>
        </Panel>
      )}
      <Panel title="Timeline">
        {(timeline ?? []).length === 0 ? (
          <p className="text-slate-400">No events recorded yet.</p>
        ) : (
          <ul className="divide-y divide-slate-800 text-sm text-slate-300">
            {(timeline ?? []).map((row) => (
              <li key={String(row.id)} className="py-2">
                {String(row.entity)} · {String(row.event ?? 'event')}
              </li>
            ))}
          </ul>
        )}
      </Panel>
    </Page>
  )
}
