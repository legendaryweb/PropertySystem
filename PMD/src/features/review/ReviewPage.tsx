import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button } from '@property-system/ui'
import { confirmProposedRecord, rejectProposedRecord, getProposedRecords } from '../../api/endpoints'
import { useActiveEntity } from '../entities/useActiveEntity'
import { EntityChrome } from '../entities/EntityChrome'
import { EmptyState, Panel, QueryStatus } from '../../components/ui'

export function ReviewPage() {
  const queryClient = useQueryClient()
  const { activeId: entityId } = useActiveEntity()
  const { data: rows, isLoading, error, refetch } = useQuery({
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

  return (
    <EntityChrome
      title="Review queue"
      subtitle="Hermes or OCR may propose. A human confirms. Proposed records never become actuals on their own."
    >
      <QueryStatus
        isLoading={isLoading}
        error={error}
        errorTitle="Could not load proposed records"
        onRetry={() => {
          void refetch()
        }}
      >
      <Panel>
        {(rows ?? []).length === 0 ? (
          <EmptyState
            title="Nothing waiting for confirmation"
            description="Proposed records from Hermes or OCR will appear here. They never become actuals on their own."
          />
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
      </QueryStatus>
    </EntityChrome>
  )
}
