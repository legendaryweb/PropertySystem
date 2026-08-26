import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, PageHeader } from '@property-system/ui'
import { confirmProposedRecord, rejectProposedRecord, getProposedRecords } from '../../api/endpoints'
import { useActiveEntity } from '../entities/useActiveEntity'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'

export function ReviewPage() {
  const queryClient = useQueryClient()
  const { entities, activeId: entityId, setSelectedId } = useActiveEntity()
  const { data: rows, isLoading, error } = useQuery({
    queryKey: ['proposed-records', entityId],
    queryFn: () => getProposedRecords(entityId),
    enabled: entityId !== '',
  })
  const confirm = useMutation({
    mutationFn: confirmProposedRecord,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['proposed-records', entityId] }),
  })
  const reject = useMutation({
    mutationFn: rejectProposedRecord,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['proposed-records', entityId] }),
  })

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load proposed records." />

  return (
    <div className="space-y-6">
      <PageHeader
        title="Review queue"
        subtitle="Hermes or OCR may propose. A human confirms. Proposed records never become actuals on their own."
        actions={
          <select
            aria-label="Ownership entity"
            value={entityId}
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
      <Panel>
        {(rows ?? []).length === 0 ? (
          <p className="text-slate-400">Nothing waiting for confirmation.</p>
        ) : (
          <ul className="space-y-3">
            {(rows ?? []).map((row) => (
              <li key={String(row.id)} className="flex items-center justify-between rounded-lg border border-slate-800 p-3">
                <div>
                  <p className="text-white">{String(row.entity)}</p>
                  <p className="text-xs text-slate-500">{String(row.source)} · {String(row.status)}</p>
                  <p className="mt-1 font-mono text-xs text-slate-400">
                    {JSON.stringify(row.payload ?? {})}
                  </p>
                </div>
                <div className="flex gap-2">
                  <Button
                    size="sm"
                    onClick={() => confirm.mutate(String(row.id))}
                    disabled={confirm.isPending || reject.isPending}
                  >
                    Confirm
                  </Button>
                  <Button
                    size="sm"
                    variant="secondary"
                    onClick={() => reject.mutate(String(row.id))}
                    disabled={confirm.isPending || reject.isPending}
                  >
                    Reject
                  </Button>
                </div>
              </li>
            ))}
          </ul>
        )}
      </Panel>
    </div>
  )
}
