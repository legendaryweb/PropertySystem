import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, EmptyState, Input, Page, PageError, PageLoader } from '@property-system/ui'
import { createOwnershipEntity, getOwnershipEntities } from '../../api/endpoints'
import { ErrorPanel, Panel } from '../../components/ui'
import type { FormEvent } from 'react'
import { Link } from 'react-router-dom'

export function EntitiesPage() {
  const queryClient = useQueryClient()
  const { data: entities, isLoading, error, refetch } = useQuery({
    queryKey: ['ownership-entities'],
    queryFn: getOwnershipEntities,
  })
  const create = useMutation({
    mutationFn: createOwnershipEntity,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['ownership-entities'] }),
  })

  async function onCreate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await create.mutateAsync({
      kind: String(form.get('kind')) as 'personal' | 'company' | 'trust' | 'partnership',
      legal_name: String(form.get('legal_name')),
      registration_number: String(form.get('registration_number') || '') || undefined,
      tax_number: String(form.get('tax_number') || '') || undefined,
      financial_year_start_month: Number(form.get('financial_year_start_month') || 1),
    })
    e.currentTarget.reset()
  }

  const createForm = (
    <Panel title="Create entity">
      <form onSubmit={onCreate} className="grid gap-3 sm:grid-cols-2">
        <label className="text-sm text-slate-300">
          Kind
          <select
            name="kind"
            className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
            defaultValue="personal"
          >
            <option value="personal">Personal</option>
            <option value="company">Company</option>
            <option value="trust">Trust</option>
            <option value="partnership">Partnership</option>
          </select>
        </label>
        <Input name="legal_name" label="Legal name" required />
        <Input name="registration_number" label="Registration number" />
        <Input name="tax_number" label="Tax number" />
        <label className="text-sm text-slate-300">
          Financial year starts
          <select
            name="financial_year_start_month"
            className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
            defaultValue="1"
          >
            {Array.from({ length: 12 }, (_, i) => (
              <option key={i + 1} value={i + 1}>
                {new Date(2026, i, 1).toLocaleString('en-ZA', { month: 'long' })}
              </option>
            ))}
          </select>
        </label>
        <Button type="submit" disabled={create.isPending}>
          Create
        </Button>
        {create.isError && <ErrorPanel message="Could not create the ownership entity." />}
      </form>
    </Panel>
  )

  return (
    <Page
      title="Ownership entities"
      subtitle="Personal and business portfolios are separate profiles. Access is by grant."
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
      ) : (
        <>
          {createForm}
          {(entities ?? []).length === 0 ? (
            <EmptyState
              title="No ownership entities yet"
              description="Create a personal or business profile to start capturing owned stock. Zero records is expected on a fresh login."
            />
          ) : (
            <Panel title="Entities you can see">
              <ul className="divide-y divide-slate-800">
                {entities!.map((entity) => (
                  <li key={entity.id} className="flex items-center justify-between py-3">
                    <div>
                      <p className="text-white">{entity.legal_name}</p>
                      <p className="text-xs text-slate-500">
                        {entity.kind} · grant {entity.grant_level ?? '—'}
                      </p>
                    </div>
                    <Link to={`/entities/${entity.id}`} className="text-sm text-accent">
                      Open
                    </Link>
                  </li>
                ))}
              </ul>
            </Panel>
          )}
        </>
      )}
    </Page>
  )
}
