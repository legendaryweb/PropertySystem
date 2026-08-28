import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Input, PageHeader } from '@property-system/ui'
import { createOrganisation, createPerson, getParties } from '../../api/endpoints'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'
import { useActiveEntity } from '../entities/useActiveEntity'
import type { FormEvent } from 'react'

export function PartiesPage() {
  const queryClient = useQueryClient()
  const { entities, activeId, setSelectedId } = useActiveEntity()
  const { data, isLoading, error } = useQuery({
    queryKey: ['parties', activeId],
    queryFn: () => getParties(activeId),
    enabled: activeId !== '',
  })
  const person = useMutation({
    mutationFn: createPerson,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['parties', activeId] }),
  })
  const organisation = useMutation({
    mutationFn: createOrganisation,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['parties', activeId] }),
  })

  async function onPerson(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await person.mutateAsync({
      ownership_entity_id: activeId,
      name: String(form.get('name')),
      role: String(form.get('role') || '') || null,
    })
    e.currentTarget.reset()
  }

  async function onOrganisation(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await organisation.mutateAsync({
      ownership_entity_id: activeId,
      name: String(form.get('name')),
      kind: String(form.get('kind') || '') || null,
    })
    e.currentTarget.reset()
  }

  if (!entities.length) return <ErrorPanel message="Create an ownership entity first." />
  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load people and organisations." />

  return (
    <div className="space-y-6">
      <PageHeader
        title="People"
        subtitle="Persons and organisations belonging to this ownership entity."
        actions={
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
        }
      />
      <div className="grid gap-4 lg:grid-cols-2">
        <Panel title="Person">
          <form onSubmit={onPerson} className="grid gap-3">
            <Input name="name" label="Name" required />
            <Input name="role" label="Role" />
            <Button type="submit" disabled={person.isPending}>
              Save person
            </Button>
          </form>
          <ul className="mt-4 divide-y divide-slate-800 text-sm text-slate-300">
            {(data?.persons ?? []).map((row) => (
              <li key={row.id} className="py-2">
                {row.name}
                {row.role ? ` · ${row.role}` : ''}
              </li>
            ))}
          </ul>
        </Panel>
        <Panel title="Organisation">
          <form onSubmit={onOrganisation} className="grid gap-3">
            <Input name="name" label="Name" required />
            <Input name="kind" label="Kind" />
            <Button type="submit" disabled={organisation.isPending}>
              Save organisation
            </Button>
          </form>
          <ul className="mt-4 divide-y divide-slate-800 text-sm text-slate-300">
            {(data?.organisations ?? []).map((row) => (
              <li key={row.id} className="py-2">
                {row.name}
                {row.kind ? ` · ${row.kind}` : ''}
              </li>
            ))}
          </ul>
        </Panel>
      </div>
    </div>
  )
}
