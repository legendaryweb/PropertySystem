import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { Button, Input, Page, parseZaMoneyToCents, parseZaPercentToBps } from '@property-system/ui'
import { createTaxLoan, getTaxEntities, getTaxLoans } from '../../api/endpoints'
import { EmptyState, ErrorPanel, Panel, QueryStatus } from '../../components/ui'
import { formatBps, formatZar } from '../../types'

export function LoansPage() {
  const queryClient = useQueryClient()
  const { data: loans, isLoading, error, refetch } = useQuery({
    queryKey: ['tax-loans'],
    queryFn: getTaxLoans,
  })
  const { data: entities } = useQuery({ queryKey: ['tax-entities'], queryFn: getTaxEntities })
  const [open, setOpen] = useState(false)
  const create = useMutation({
    mutationFn: createTaxLoan,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['tax-loans'] })
      setOpen(false)
    },
  })

  async function onCreate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    const principalCents = parseZaMoneyToCents(form.get('principal'))
    const rateBps = parseZaPercentToBps(form.get('rate_percent'))
    if (principalCents == null || rateBps == null) return
    await create.mutateAsync({
      lender_entity_id: String(form.get('lender_entity_id')),
      borrower_entity_id: String(form.get('borrower_entity_id')),
      principal: (principalCents / 100).toFixed(2),
      rate_bps: rateBps,
      accrual_frequency: String(form.get('accrual_frequency')),
      payment_frequency: String(form.get('payment_frequency')),
      capitalises_interest: form.get('capitalises_interest') === 'on',
      start_date: String(form.get('start_date')),
      notes: String(form.get('notes') || '') || null,
    })
  }

  return (
    <Page
      title="Loans"
      subtitle="Related-party loans are part of the engine. Rate, dates and movements feed section 7C and the estimate."
      actions={<Button onClick={() => setOpen((value) => !value)}>{open ? 'Close' : 'Record a loan'}</Button>}
    >
      <QueryStatus
        isLoading={isLoading}
        error={error}
        errorTitle="Could not load tax loans"
        onRetry={() => {
          void refetch()
        }}
      >

      {open && (
        <Panel title="New loan">
          <form onSubmit={onCreate} className="grid gap-3 sm:grid-cols-2">
            <label className="text-xs text-slate-400">
              Lender
              <select
                name="lender_entity_id"
                required
                className="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white"
              >
                {(entities ?? []).map((entity) => (
                  <option key={entity.id} value={entity.id}>
                    {entity.name}
                  </option>
                ))}
              </select>
            </label>
            <label className="text-xs text-slate-400">
              Borrower
              <select
                name="borrower_entity_id"
                required
                className="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white"
              >
                {(entities ?? []).map((entity) => (
                  <option key={entity.id} value={entity.id}>
                    {entity.name}
                  </option>
                ))}
              </select>
            </label>
            <Input name="principal" label="Principal (rands)" inputMode="decimal" required />
            <Input name="rate_percent" label="Rate (%)" inputMode="decimal" required />
            <label className="text-xs text-slate-400">
              Accrual
              <select name="accrual_frequency" className="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white">
                <option value="annual">Annual</option>
                <option value="monthly">Monthly</option>
              </select>
            </label>
            <label className="text-xs text-slate-400">
              Payment
              <select name="payment_frequency" className="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white">
                <option value="annual">Annual</option>
                <option value="monthly">Monthly</option>
                <option value="none">None</option>
              </select>
            </label>
            <Input name="start_date" label="Start date" type="date" required />
            <label className="flex items-center gap-2 text-sm text-slate-300">
              <input type="checkbox" name="capitalises_interest" />
              Interest capitalises
            </label>
            <Input name="notes" label="Notes" />
            <div className="flex items-end">
              <Button type="submit" disabled={create.isPending}>
                Save
              </Button>
            </div>
          </form>
        </Panel>
      )}

      {!loans?.length ? (
        <EmptyState
          title="No loans yet"
          description="Record a related-party loan. Rate, dates and movements feed section 7C and the estimate."
        />
      ) : (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {loans.map((loan) => (
            <Link
              key={loan.id}
              to={`/loans/${loan.id}`}
              className="group rounded-xl border border-slate-800 bg-slate-900 p-5 transition-colors hover:border-slate-700"
            >
              <div className="mb-3 flex items-center justify-between">
                <span className="text-sm text-slate-400">
                  {loan.lender?.name ?? 'Lender'} → {loan.borrower?.name ?? 'Borrower'}
                </span>
                <span className="text-xs text-slate-500">{formatBps(loan.rate_bps)}</span>
              </div>
              <div className="text-xl font-bold text-white group-hover:text-accent">{formatZar(loan.principal)}</div>
              <p className="mt-2 text-xs text-slate-500">
                From {loan.start_date ?? '—'}
                {loan.maturity ? ` · to ${loan.maturity}` : ''}
              </p>
            </Link>
          ))}
        </div>
      )}
      </QueryStatus>
    </Page>
  )
}
