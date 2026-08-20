import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Button, PageHeader } from '@property-system/ui'
import { decideRuleProposal, getRuleProposals } from '../../api/endpoints'
import { EmptyState, ErrorPanel, PageLoader } from '../../components/ui'
import type { RuleProposalStatus } from '../../types'

const STATUS_STYLES: Record<RuleProposalStatus, string> = {
  PENDING_REVIEW: 'border-amber-500/30 bg-amber-950/40 text-amber-300',
  APPROVED: 'border-green-500/30 bg-green-950/40 text-green-300',
  REJECTED: 'border-red-500/30 bg-red-950/40 text-red-300',
}

export function RulesPage() {
  const queryClient = useQueryClient()
  const [status, setStatus] = useState('')

  const { data: proposals, isLoading, error } = useQuery({
    queryKey: ['rule-proposals', status],
    queryFn: () => getRuleProposals(status || undefined),
  })

  const decision = useMutation({
    mutationFn: ({ id, value }: { id: string; value: 'approve' | 'reject' }) =>
      decideRuleProposal(id, value),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['rule-proposals'] }),
  })

  if (isLoading) return <PageLoader />
  if (error) {
    return (
      <ErrorPanel message="Failed to load rule proposals. This view requires an administrator." />
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Rule Proposals"
        subtitle="Machine-submitted SARS rule changes awaiting human approval"
        actions={
          <select
            aria-label="Filter by status"
            value={status}
            onChange={(e) => setStatus(e.target.value)}
            className="rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white focus:border-blue-500 focus:outline-none"
          >
            <option value="">All statuses</option>
            <option value="PENDING_REVIEW">Pending review</option>
            <option value="APPROVED">Approved</option>
            <option value="REJECTED">Rejected</option>
          </select>
        }
      />

      {!proposals?.length ? (
        <EmptyState>No rule proposals found.</EmptyState>
      ) : (
        <div className="space-y-3">
          {proposals.map((proposal) => (
            <div
              key={proposal.id}
              className="rounded-xl border border-slate-800 bg-slate-900 p-5"
            >
              <div className="flex items-start justify-between gap-4">
                <div>
                  <h2 className="font-semibold text-white">{proposal.rule_name}</h2>
                  <p className="mt-1 text-sm text-slate-500">
                    <code className="text-slate-400">{proposal.rule_id}</code>
                    {proposal.tax_year ? ` · ${proposal.tax_year}` : ''}
                  </p>
                  <p className="mt-1 text-xs text-slate-500">
                    Effective {proposal.effective_from ?? '—'}
                    {proposal.effective_to ? ` → ${proposal.effective_to}` : ''}
                    {proposal.value ? ` · value ${proposal.value} ${proposal.unit ?? ''}` : ''}
                  </p>
                  <a
                    href={proposal.source_url}
                    target="_blank"
                    rel="noreferrer"
                    className="mt-1 inline-block text-xs text-blue-400 hover:text-blue-300"
                  >
                    {proposal.source_document ?? proposal.source_url}
                  </a>
                </div>

                <div className="flex shrink-0 items-center gap-2">
                  <span
                    className={`rounded-md border px-2 py-0.5 text-xs ${STATUS_STYLES[proposal.status]}`}
                  >
                    {proposal.status}
                  </span>
                  {proposal.status === 'PENDING_REVIEW' && (
                    <>
                      <Button
                        variant="secondary"
                        size="sm"
                        disabled={decision.isPending}
                        onClick={() => decision.mutate({ id: proposal.id, value: 'reject' })}
                      >
                        Reject
                      </Button>
                      <Button
                        size="sm"
                        disabled={decision.isPending}
                        onClick={() => decision.mutate({ id: proposal.id, value: 'approve' })}
                      >
                        Approve
                      </Button>
                    </>
                  )}
                </div>
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
