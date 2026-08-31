import { useMutation, useQuery } from '@tanstack/react-query'
import { Button, Input, parseZaMoneyToCents, parseZaPercentToBps } from '@property-system/ui'
import { compareScenarios, computeScenario, createScenario, getProperties, getScenarios } from '../../api/endpoints'
import { ErrorPanel, MoneyStat, Panel, QueryStatus, ValueLabelBadge } from '../../components/ui'
import { calendarMonth, formatZar, type CashFlow } from '../../types'
import { useActiveEntity } from '../entities/useActiveEntity'
import { EntityChrome } from '../entities/EntityChrome'
import { useState, type FormEvent } from 'react'

const FAMILIES = [
  { value: 'bond', label: 'Bond strategy' },
  { value: 'rental', label: 'Rental strategy' },
  { value: 'interest', label: 'Interest strategy' },
  { value: 'expense', label: 'Expense strategy' },
  { value: 'acquisition', label: 'Acquisition strategy' },
] as const

const FIELDS: Record<(typeof FAMILIES)[number]['value'], Array<{ value: string; label: string }>> = {
  bond: [
    { value: 'additional_capital', label: 'Additional capital' },
    { value: 'total_bond_payment', label: 'Total bond payment' },
    { value: 'bond_capital', label: 'Scheduled capital' },
  ],
  rental: [
    { value: 'contractual_rental', label: 'Contractual rental' },
    { value: 'vacancy', label: 'Vacancy' },
  ],
  interest: [{ value: 'rate_bps', label: 'Rate (%)' }],
  expense: [{ value: 'operating_expenses', label: 'Operating expenses' }],
  acquisition: [
    { value: 'required_capital', label: 'Required capital (one-off)' },
    { value: 'contractual_rental', label: 'New unit rental' },
    { value: 'operating_expenses', label: 'New unit expenses' },
    { value: 'bond_interest', label: 'New unit interest' },
    { value: 'total_bond_payment', label: 'New unit bond payment' },
  ],
}

type Family = (typeof FAMILIES)[number]['value']

interface DraftMod {
  family: Family
  field: string
  delta: string
}

export function ScenarioPage() {
  const { activeId: entityId, isLoading, error, refetch } = useActiveEntity()
  const { data: properties } = useQuery({
    queryKey: ['properties', entityId],
    queryFn: () => getProperties(entityId),
    enabled: entityId !== '',
  })
  const { data: stored } = useQuery({
    queryKey: ['scenarios', entityId],
    queryFn: () => getScenarios(entityId),
    enabled: entityId !== '',
  })
  const [result, setResult] = useState<{
    base: CashFlow
    modified: CashFlow
    required_capital: string
  } | null>(null)
  const [drafts, setDrafts] = useState<DraftMod[]>([
    { family: 'expense', field: 'operating_expenses', delta: '' },
  ])
  const [comparison, setComparison] = useState<{
    base: CashFlow
    left: { name: string; modified: CashFlow }
    right: { name: string; modified: CashFlow }
  } | null>(null)
  const compareStored = useMutation({
    mutationFn: async (payload: { left: string; right: string; month: string }) =>
      compareScenarios(payload.left, payload.right, payload.month),
    onSuccess: (data) =>
      setComparison({
        base: data.base,
        left: { name: data.left.name, modified: data.left.modified },
        right: { name: data.right.name, modified: data.right.modified },
      }),
  })
  const run = useMutation({
    mutationFn: async (payload: {
      propertyId: string
      month: string
      modifications: Array<{ family: Family; field: string; delta_cents: number }>
    }) => {
      const created = await createScenario({
        ownership_entity_id: entityId,
        property_id: payload.propertyId,
        name: 'What-if',
        modifications: payload.modifications,
      })
      return computeScenario(created.id, payload.month)
    },
    onSuccess: setResult,
  })

  async function onRun(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await run.mutateAsync({
      propertyId: String(form.get('property_id')),
      month: String(form.get('month')),
      modifications: drafts.map((draft) => ({
        family: draft.family,
        field: draft.field,
        delta_cents:
          draft.field === 'rate_bps'
            ? (parseZaPercentToBps(draft.delta) ?? 0)
            : (parseZaMoneyToCents(draft.delta) ?? 0),
      })),
    })
  }

  return (
    <EntityChrome
      title="What-if"
      subtitle="A scenario never writes to actual records. The engine presents the trade-off; it does not pick a winner."
    >
      <QueryStatus
        isLoading={isLoading}
        error={error}
        errorTitle="Could not load ownership entities"
        onRetry={() => {
          void refetch()
        }}
      >
      <Panel title="Modifications">
        <form onSubmit={onRun} className="grid gap-3">
          <label className="text-sm text-slate-300">
            Property
            <select
              name="property_id"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
            >
              {(properties ?? []).map((property) => (
                <option key={property.id} value={property.id}>
                  {property.label}
                </option>
              ))}
            </select>
          </label>
          <Input name="month" label="Month" type="date" required defaultValue={calendarMonth()} />
          <div className="flex flex-wrap gap-2">
            <span className="text-xs text-slate-500">Interest presets (percent, never written to the bond)</span>
            {[50, 100, 200].map((bps) => (
              <Button
                key={bps}
                type="button"
                variant="secondary"
                onClick={() =>
                  setDrafts((rows) => [...rows, { family: 'interest', field: 'rate_bps', delta: String(bps / 100) }])
                }
              >
                +{bps / 100}%
              </Button>
            ))}
          </div>
          {drafts.map((draft, index) => (
            <div key={`${draft.family}-${index}`} className="grid gap-3 rounded-lg border border-slate-800 p-3 sm:grid-cols-3">
              <label className="text-sm text-slate-300">
                Family
                <select
                  aria-label={`Family ${index + 1}`}
                  className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
                  value={draft.family}
                  onChange={(e) => {
                    const family = e.target.value as Family
                    setDrafts((rows) =>
                      rows.map((row, i) =>
                        i === index ? { family, field: FIELDS[family][0].value, delta: row.delta } : row,
                      ),
                    )
                  }}
                >
                  {FAMILIES.map((family) => (
                    <option key={family.value} value={family.value}>
                      {family.label}
                    </option>
                  ))}
                </select>
              </label>
              <label className="text-sm text-slate-300">
                Field
                <select
                  aria-label={`Field ${index + 1}`}
                  className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
                  value={draft.field}
                  onChange={(e) =>
                    setDrafts((rows) =>
                      rows.map((row, i) => (i === index ? { ...row, field: e.target.value } : row)),
                    )
                  }
                >
                  {FIELDS[draft.family].map((field) => (
                    <option key={field.value} value={field.value}>
                      {field.label}
                    </option>
                  ))}
                </select>
              </label>
              <Input
                label={draft.field === 'rate_bps' ? 'Delta (%)' : 'Delta (R)'}
                inputMode="decimal"
                required
                value={draft.delta}
                onChange={(e) =>
                  setDrafts((rows) =>
                    rows.map((row, i) => (i === index ? { ...row, delta: e.target.value } : row)),
                  )
                }
              />
            </div>
          ))}
          <div className="flex flex-wrap gap-2">
            <Button
              type="button"
              variant="secondary"
              onClick={() =>
                setDrafts((rows) => [...rows, { family: 'rental', field: 'contractual_rental', delta: '' }])
              }
            >
              Add modification
            </Button>
            <Button type="submit" disabled={run.isPending}>
              Compare
            </Button>
          </div>
        </form>
      </Panel>
      {run.isError && <ErrorPanel message="Scenario failed. Check the property and month." />}
      {result && (
        <div className="grid gap-4 lg:grid-cols-2">
          <Panel title="Base">
            <ValueLabelBadge label={result.base.value_label} />
            <div className="mt-3 grid gap-3">
              <MoneyStat label="Profit" value={formatZar(result.base.profit_after_interest)} />
              <MoneyStat label="Cash flow" value={formatZar(result.base.net_cash_flow)} />
            </div>
          </Panel>
          <Panel title="Modified">
            <ValueLabelBadge label={result.modified.value_label} />
            <div className="mt-3 grid gap-3">
              <MoneyStat label="Profit" value={formatZar(result.modified.profit_after_interest)} />
              <MoneyStat label="Cash flow" value={formatZar(result.modified.net_cash_flow)} />
              {result.required_capital !== '0.00' && (
                <MoneyStat label="Required capital (one-off)" value={formatZar(result.required_capital)} />
              )}
            </div>
          </Panel>
        </div>
      )}
      <Panel title="Compare stored scenarios">
        <p className="mb-3 text-xs text-slate-500">
          Two scenarios compare only on the same property, entity and period. The engine does not pick
          a winner.
        </p>
        <form
          onSubmit={async (e) => {
            e.preventDefault()
            const form = new FormData(e.currentTarget)
            await compareStored.mutateAsync({
              left: String(form.get('left')),
              right: String(form.get('right')),
              month: String(form.get('compare_month')),
            })
          }}
          className="grid gap-3 sm:grid-cols-3"
        >
          <label className="text-sm text-slate-300">
            Left
            <select
              name="left"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
            >
              {(stored ?? []).map((row) => (
                <option key={row.id} value={row.id}>
                  {row.name}
                </option>
              ))}
            </select>
          </label>
          <label className="text-sm text-slate-300">
            Right
            <select
              name="right"
              className="mt-1 w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-white"
            >
              {(stored ?? []).map((row) => (
                <option key={`r-${row.id}`} value={row.id}>
                  {row.name}
                </option>
              ))}
            </select>
          </label>
          <Input name="compare_month" label="Month" type="date" required defaultValue={calendarMonth()} />
          <Button type="submit" disabled={compareStored.isPending || (stored ?? []).length < 2}>
            Compare stored
          </Button>
        </form>
      </Panel>
      {compareStored.isError && (
        <ErrorPanel message="Those scenarios are not comparable. They must share a property and period." />
      )}
      {comparison && (
        <div className="grid gap-4 lg:grid-cols-3">
          <Panel title="Shared base">
            <ValueLabelBadge label={comparison.base.value_label} />
            <div className="mt-3 grid gap-3">
              <MoneyStat label="Profit" value={formatZar(comparison.base.profit_after_interest)} />
              <MoneyStat label="Cash flow" value={formatZar(comparison.base.net_cash_flow)} />
            </div>
          </Panel>
          <Panel title={comparison.left.name}>
            <ValueLabelBadge label={comparison.left.modified.value_label} />
            <div className="mt-3 grid gap-3">
              <MoneyStat label="Profit" value={formatZar(comparison.left.modified.profit_after_interest)} />
              <MoneyStat label="Cash flow" value={formatZar(comparison.left.modified.net_cash_flow)} />
            </div>
          </Panel>
          <Panel title={comparison.right.name}>
            <ValueLabelBadge label={comparison.right.modified.value_label} />
            <div className="mt-3 grid gap-3">
              <MoneyStat label="Profit" value={formatZar(comparison.right.modified.profit_after_interest)} />
              <MoneyStat label="Cash flow" value={formatZar(comparison.right.modified.net_cash_flow)} />
            </div>
          </Panel>
        </div>
      )}
      </QueryStatus>
    </EntityChrome>
  )
}
