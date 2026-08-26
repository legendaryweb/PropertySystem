import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Input, PageHeader } from '@property-system/ui'
import { createAssumption, copyAssumptions, createStrategyRule, getAssumptions, getStrategyRules } from '../../api/endpoints'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'
import { useActiveEntity } from '../entities/useActiveEntity'
import type { FormEvent } from 'react'

export function SettingsPage() {
  const queryClient = useQueryClient()
  const { entities, activeId, setSelectedId } = useActiveEntity()
  const { data: assumptions, isLoading } = useQuery({
    queryKey: ['assumptions', activeId],
    queryFn: () => getAssumptions(activeId),
    enabled: activeId !== '',
  })
  const { data: rules } = useQuery({
    queryKey: ['strategy-rules', activeId],
    queryFn: () => getStrategyRules(activeId),
    enabled: activeId !== '',
  })
  const assumption = useMutation({
    mutationFn: createAssumption,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['assumptions', activeId] }),
  })
  const rule = useMutation({
    mutationFn: createStrategyRule,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['strategy-rules', activeId] }),
  })
  const copy = useMutation({
    mutationFn: copyAssumptions,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['assumptions', activeId] }),
  })

  async function onAssumption(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await assumption.mutateAsync({
      ownership_entity_id: activeId,
      set_name: 'Default',
      key: String(form.get('key')),
      value: Number(form.get('value')),
      effective_from: String(form.get('effective_from')),
    })
    e.currentTarget.reset()
  }

  async function onRule(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await rule.mutateAsync({
      ownership_entity_id: activeId,
      key: String(form.get('key')),
      threshold: Number(form.get('threshold')),
      watch_band: Number(form.get('watch_band') || 0),
      effective_from: String(form.get('effective_from')),
    })
    e.currentTarget.reset()
  }

  if (!entities.length) return <ErrorPanel message="Create an ownership entity first." />
  if (isLoading) return <PageLoader />

  return (
    <div className="space-y-6">
      <PageHeader
        title="Settings"
        subtitle="Assumptions and strategy thresholds are versioned data. Changing them is privileged."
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
      <Panel title="Assumption row">
        <form onSubmit={onAssumption} className="grid gap-3 sm:grid-cols-2">
          <label className="text-sm text-slate-300">
            Key
            <select
              name="key"
              aria-label="Assumption key"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
            >
              {(assumptions?.keys ?? []).map((key) => (
                <option key={key} value={key}>
                  {key}
                </option>
              ))}
            </select>
          </label>
          <Input name="value" label="Value (integer cents or bps)" type="number" required />
          <Input name="effective_from" label="Effective from" type="date" required />
          <Button type="submit" disabled={assumption.isPending}>
            Append assumption
          </Button>
        </form>
        <ul className="mt-4 divide-y divide-slate-800 text-sm text-slate-300">
          {(assumptions?.data ?? []).map((row) => (
            <li key={row.id} className="py-2">
              {row.key} = {row.value} from {row.effective_from}
            </li>
          ))}
        </ul>
      </Panel>
      <Panel title="Copy assumptions onto this entity">
        <p className="mb-3 text-sm text-slate-400">
          Copy writes new rows. Entities never share an assumption set.
        </p>
        {entities.filter((row) => row.id !== activeId).length === 0 ? (
          <p className="text-sm text-slate-500">Create another ownership entity before copying.</p>
        ) : (
          <form
            onSubmit={async (e) => {
              e.preventDefault()
              const form = new FormData(e.currentTarget)
              await copy.mutateAsync({
                fromOwnershipEntityId: String(form.get('from_ownership_entity_id')),
                ownershipEntityId: activeId,
                effectiveFrom: String(form.get('effective_from')),
              })
            }}
            className="grid gap-3 sm:grid-cols-2"
          >
            <label className="text-sm text-slate-300">
              Copy from
              <select
                name="from_ownership_entity_id"
                aria-label="Copy assumptions from"
                className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
              >
                {entities
                  .filter((row) => row.id !== activeId)
                  .map((entity) => (
                    <option key={entity.id} value={entity.id}>
                      {entity.legal_name}
                    </option>
                  ))}
              </select>
            </label>
            <Input name="effective_from" label="Effective from" type="date" required />
            <Button type="submit" disabled={copy.isPending}>
              Copy assumptions
            </Button>
          </form>
        )}
      </Panel>
      <Panel title="Strategy rule">
        <form onSubmit={onRule} className="grid gap-3 sm:grid-cols-2">
          <label className="text-sm text-slate-300">
            Key
            <select
              name="key"
              aria-label="Strategy rule key"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
            >
              {(rules?.keys ?? []).map((key) => (
                <option key={key} value={key}>
                  {key}
                </option>
              ))}
            </select>
          </label>
          <Input name="threshold" label="Threshold" type="number" required />
          <Input name="watch_band" label="Watch band" type="number" />
          <Input name="effective_from" label="Effective from" type="date" required />
          <Button type="submit" disabled={rule.isPending}>
            Append rule
          </Button>
        </form>
        <ul className="mt-4 divide-y divide-slate-800 text-sm text-slate-300">
          {(rules?.data ?? []).map((row) => (
            <li key={row.id} className="py-2">
              {row.key}: actual vs {row.threshold} (watch {row.watch_band}) from {row.effective_from}
            </li>
          ))}
        </ul>
      </Panel>
    </div>
  )
}
