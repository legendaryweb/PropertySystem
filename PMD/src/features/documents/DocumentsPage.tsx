import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, PageHeader } from '@property-system/ui'
import { getDocuments, getProperties, uploadDocument } from '../../api/endpoints'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'
import { useActiveEntity } from '../entities/useActiveEntity'
import { DOCUMENT_KINDS } from './documentKinds'
import type { FormEvent } from 'react'

export function DocumentsPage() {
  const queryClient = useQueryClient()
  const { entities, activeId, setSelectedId } = useActiveEntity()
  const { data: properties } = useQuery({
    queryKey: ['properties', activeId],
    queryFn: () => getProperties(activeId),
    enabled: activeId !== '',
  })
  const { data: rows, isLoading, error } = useQuery({
    queryKey: ['documents', activeId],
    queryFn: () => getDocuments(activeId),
    enabled: activeId !== '',
  })
  const upload = useMutation({
    mutationFn: ({
      file,
      kind,
      propertyId,
    }: {
      file: File
      kind: string
      propertyId?: string
    }) => uploadDocument(activeId, file, kind, propertyId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['documents', activeId] })
      queryClient.invalidateQueries({ queryKey: ['proposed-records', activeId] })
    },
  })

  async function onUpload(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    const file = form.get('file')
    if (!(file instanceof File) || file.size === 0) return
    const propertyId = String(form.get('property_id') || '')
    await upload.mutateAsync({
      file,
      kind: String(form.get('kind') || 'other'),
      propertyId: propertyId === '' ? undefined : propertyId,
    })
    e.currentTarget.reset()
  }

  if (!entities.length) return <ErrorPanel message="Create an ownership entity first." />
  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load documents." />

  return (
    <div className="space-y-6">
      <PageHeader
        title="Documents"
        subtitle="Every material fact needs evidence. The checksum is of the file bytes. OCR proposes; a human confirms."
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
      <Panel title="Upload evidence">
        <form onSubmit={onUpload} className="grid gap-3 sm:grid-cols-2">
          <label className="text-sm text-slate-300">
            File
            <input
              name="file"
              type="file"
              required
              className="mt-1 block w-full text-sm text-slate-300"
            />
          </label>
          <label className="text-sm text-slate-300">
            Kind
            <select
              name="kind"
              aria-label="Document kind"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
              defaultValue="levy_statement"
            >
              {DOCUMENT_KINDS.map((kind) => (
                <option key={kind.value} value={kind.value}>
                  {kind.label}
                </option>
              ))}
            </select>
          </label>
          <label className="text-sm text-slate-300">
            Property (optional)
            <select
              name="property_id"
              aria-label="Document property"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
              defaultValue=""
            >
              <option value="">Unassigned</option>
              {(properties ?? []).map((property) => (
                <option key={property.id} value={property.id}>
                  {property.label}
                </option>
              ))}
            </select>
          </label>
          <Button type="submit" disabled={upload.isPending}>
            Upload
          </Button>
        </form>
      </Panel>
      <Panel title="Stored files">
        <ul className="divide-y divide-slate-800">
          {(rows ?? []).map((row) => (
            <li key={String(row.id)} className="py-3">
              <p className="text-white">{String(row.original_filename)}</p>
              <p className="text-xs text-slate-500">
                {row.kind != null ? String(row.kind) : 'unspecified'}
                {row.proposed_record_id != null ? ' · proposed a record' : ''}
              </p>
              <p className="font-mono text-xs text-slate-500">{String(row.checksum)}</p>
            </li>
          ))}
        </ul>
      </Panel>
    </div>
  )
}
