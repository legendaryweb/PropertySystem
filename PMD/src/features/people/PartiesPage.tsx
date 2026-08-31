import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Input } from '@property-system/ui'
import { createOrganisation, createPerson, getParties } from '../../api/endpoints'
import { Panel, QueryStatus } from '../../components/ui'
import { useActiveEntity } from '../entities/useActiveEntity'
import { EntityChrome } from '../entities/EntityChrome'
import type { FormEvent } from 'react'

export function PartiesPage() {
  const queryClient = useQueryClient()
  const { activeId } = useActiveEntity()
  const { data, isLoading, error, refetch } = useQuery({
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

  return (
    <EntityChrome title="People" subtitle="Persons and organisations belonging to this ownership entity.">
      <QueryStatus
        isLoading={isLoading}
        error={error}
        errorTitle="Could not load people and organisations"
        onRetry={() => {
          void refetch()
        }}
      >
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
            {(data?.persons ?? []).length === 0 ? (
              <li className="py-2 text-slate-400">No people recorded yet.</li>
            ) : (
              (data?.persons ?? []).map((row) => (
                <li key={row.id} className="py-2">
                  {row.name}
                  {row.role ? ` · ${row.role}` : ''}
                </li>
              ))
            )}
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
            {(data?.organisations ?? []).length === 0 ? (
              <li className="py-2 text-slate-400">No organisations recorded yet.</li>
            ) : (
              (data?.organisations ?? []).map((row) => (
                <li key={row.id} className="py-2">
                  {row.name}
                  {row.kind ? ` · ${row.kind}` : ''}
                </li>
              ))
            )}
          </ul>
        </Panel>
      </div>
      </QueryStatus>
    </EntityChrome>
  )
}
