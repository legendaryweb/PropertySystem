import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Input, PageHeader } from '@property-system/ui'
import { createAgm, createBodyCorporate, createComplex, getComplexes } from '../../api/endpoints'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'
import { useActiveEntity } from '../entities/useActiveEntity'
import type { FormEvent } from 'react'

export function ComplexesPage() {
  const queryClient = useQueryClient()
  const { entities, activeId, setSelectedId } = useActiveEntity()
  const { data: complexes, isLoading, error } = useQuery({
    queryKey: ['complexes', activeId],
    queryFn: () => getComplexes(activeId),
    enabled: activeId !== '',
  })
  const create = useMutation({
    mutationFn: createComplex,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['complexes', activeId] }),
  })
  const bodyCorporate = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Record<string, unknown> }) =>
      createBodyCorporate(id, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['complexes', activeId] }),
  })
  const agm = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Record<string, unknown> }) => createAgm(id, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['complexes', activeId] }),
  })

  async function onCreate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await create.mutateAsync({
      ownership_entity_id: activeId,
      name: String(form.get('name')),
      suburb: String(form.get('suburb') || '') || null,
    })
    e.currentTarget.reset()
  }

  if (!entities.length) return <ErrorPanel message="Create an ownership entity first." />
  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load complexes." />

  return (
    <div className="space-y-6">
      <PageHeader
        title="Complexes"
        subtitle="Owned-view complexes, body corporates and AGM records. PIP remains the market SoR."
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
      <Panel title="Capture a complex">
        <form onSubmit={onCreate} className="grid gap-3 sm:grid-cols-2">
          <Input name="name" label="Name" required />
          <Input name="suburb" label="Suburb" />
          <Button type="submit" disabled={create.isPending}>
            Save complex
          </Button>
        </form>
      </Panel>
      {(complexes ?? []).map((row) => {
        const id = String(row.id)
        const corporates = Array.isArray(row.body_corporates) ? row.body_corporates : []
        const agms = Array.isArray(row.agm_records) ? row.agm_records : []
        return (
          <Panel key={id} title={String(row.name)}>
            <p className="mb-4 text-xs text-slate-500">{String(row.suburb ?? '')}</p>
            <div className="grid gap-4 lg:grid-cols-2">
              <div>
                <h3 className="mb-2 text-sm text-white">Body corporate</h3>
                <ul className="mb-3 text-sm text-slate-300">
                  {corporates.map((item) => {
                    const corp = item as { id: string; name: string; managing_agent?: string | null }
                    return (
                      <li key={corp.id}>
                        {corp.name}
                        {corp.managing_agent ? ` · ${corp.managing_agent}` : ''}
                      </li>
                    )
                  })}
                </ul>
                <form
                  onSubmit={async (e) => {
                    e.preventDefault()
                    const form = new FormData(e.currentTarget)
                    await bodyCorporate.mutateAsync({
                      id,
                      payload: {
                        name: String(form.get('name')),
                        managing_agent: String(form.get('managing_agent') || '') || null,
                      },
                    })
                    e.currentTarget.reset()
                  }}
                  className="grid gap-3"
                >
                  <Input name="name" label="Body corporate name" required />
                  <Input name="managing_agent" label="Managing agent" />
                  <Button type="submit" disabled={bodyCorporate.isPending} size="sm">
                    Save body corporate
                  </Button>
                </form>
              </div>
              <div>
                <h3 className="mb-2 text-sm text-white">AGM records</h3>
                <ul className="mb-3 text-sm text-slate-300">
                  {agms.map((item) => {
                    const record = item as { id: string; held_on: string | null; resolution?: string | null }
                    return (
                      <li key={record.id}>
                        {record.held_on}
                        {record.resolution ? ` · ${record.resolution}` : ''}
                      </li>
                    )
                  })}
                </ul>
                <form
                  onSubmit={async (e) => {
                    e.preventDefault()
                    const form = new FormData(e.currentTarget)
                    await agm.mutateAsync({
                      id,
                      payload: {
                        held_on: String(form.get('held_on')),
                        resolution: String(form.get('resolution') || '') || null,
                      },
                    })
                    e.currentTarget.reset()
                  }}
                  className="grid gap-3"
                >
                  <Input name="held_on" label="Held on" type="date" required />
                  <Input name="resolution" label="Resolution" />
                  <Button type="submit" disabled={agm.isPending} size="sm">
                    Save AGM
                  </Button>
                </form>
              </div>
            </div>
          </Panel>
        )
      })}
    </div>
  )
}
