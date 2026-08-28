import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Button, PageHeader } from '@property-system/ui'
import { getDashboard, getPortfolio } from '../../api/endpoints'
import { ErrorPanel, MoneyStat, PageLoader, Panel, ValueLabelBadge } from '../../components/ui'
import { formatBps, formatZar, calendarMonth } from '../../types'
import { useActiveEntity } from '../entities/useActiveEntity'
import { useState } from 'react'

export function HomePage() {
  const { entities, activeId, active, setSelectedId, isLoading, error } = useActiveEntity()
  const [month, setMonth] = useState(calendarMonth)
  const [aggregateIds, setAggregateIds] = useState<string[]>([])
  const { data: dashboard, isLoading: dashLoading } = useQuery({
    queryKey: ['dashboard', activeId, month],
    queryFn: () => getDashboard(activeId, month),
    enabled: activeId !== '',
  })
  const integrable = entities.filter((row) =>
    ['integrate', 'admin', 'owner'].includes(row.grant_level ?? ''),
  )
  const { data: aggregate } = useQuery({
    queryKey: ['portfolio', activeId, month, aggregateIds],
    queryFn: () => getPortfolio(activeId, month, [activeId, ...aggregateIds]),
    enabled: activeId !== '' && aggregateIds.length > 0,
  })

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load ownership entities." />

  if (!entities.length) {
    return (
      <div className="space-y-6">
        <PageHeader
          title="Home"
          subtitle="Personal and business portfolios are separate. Create an ownership entity to start."
          actions={
            <Link to="/entities">
              <Button>Add an ownership entity</Button>
            </Link>
          }
        />
        <Panel>
          <p className="text-slate-400">No ownership entities yet. Personal and business money never mix.</p>
        </Panel>
      </div>
    )
  }

  const portfolio = dashboard?.portfolio
  const financing = dashboard?.financing

  return (
    <div className="space-y-6">
      <PageHeader
        title="Home"
        subtitle="Five panels: portfolio, property, financing, forecast, warnings. Projections never look like facts."
        actions={
          <div className="flex flex-wrap items-center gap-2">
            <select
              aria-label="Ownership entity"
              value={activeId}
              onChange={(e) => setSelectedId(e.target.value)}
              className="rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white focus:border-accent focus:outline-none"
            >
              {entities.map((entity) => (
                <option key={entity.id} value={entity.id}>
                  {entity.legal_name}
                </option>
              ))}
            </select>
            <label className="text-sm text-slate-300">
              Month
              <input
                aria-label="Dashboard month"
                type="month"
                className="ml-2 rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white"
                value={month.slice(0, 7)}
                onChange={(e) => setMonth(`${e.target.value}-01`)}
              />
            </label>
            <Link to="/properties">
              <Button>Add property</Button>
            </Link>
          </div>
        }
      />

      {dashLoading || !dashboard || !portfolio || !financing ? (
        <PageLoader />
      ) : (
        <>
          <Panel title={`Portfolio · ${active?.legal_name ?? ''}`}>
            <div className="mb-4">
              <ValueLabelBadge label={portfolio.value_label} />
            </div>
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <MoneyStat label="Profit after interest" value={formatZar(portfolio.total_profit)} />
              <MoneyStat label="Net cash flow" value={formatZar(portfolio.total_cash_flow)} />
              <MoneyStat label="Total debt" value={formatZar(portfolio.total_debt)} />
              <MoneyStat label="Equity" value={formatZar(portfolio.total_equity)} />
            </div>
            <div className="mt-4 grid gap-4 sm:grid-cols-4">
              <MoneyStat label="Recorded value" value={formatZar(portfolio.total_valuation)} />
              <MoneyStat label="Acquisition cost" value={formatZar(portfolio.total_acquisition_cost)} />
              <MoneyStat label="Rental" value={formatZar(portfolio.total_rental)} />
              <MoneyStat label="Expenses" value={formatZar(portfolio.total_expenses)} />
            </div>
            <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <MoneyStat
                label="LTV"
                value={formatBps(portfolio.ltv_bps)}
              />
              <MoneyStat label="Gross yield" value={formatBps(portfolio.gross_yield_bps)} />
              <MoneyStat label="Net yield" value={formatBps(portfolio.net_yield_bps)} />
              <MoneyStat label="Debt-service ratio" value={formatBps(portfolio.debt_service_bps)} />
            </div>
            <p className="mt-3 text-xs text-slate-500">
              LTV is {formatZar(portfolio.ltv_numerator ?? portfolio.total_debt)} debt over{' '}
              {formatZar(portfolio.ltv_denominator ?? portfolio.total_valuation)} recorded value.
              Net yield is {formatZar(portfolio.yield_numerator)} NOI over{' '}
              {formatZar(portfolio.yield_denominator ?? portfolio.total_acquisition_cost)} acquisition
              cost. Debt service is {formatZar(portfolio.debt_service_numerator)} payment over{' '}
              {formatZar(portfolio.debt_service_denominator)} NOI
              {portfolio.months_to_capacity == null
                ? '.'
                : `. Acquisition capacity is a projection of ${portfolio.months_to_capacity} months, not bank approval.`}
            </p>
            <div className="mt-4 border-t border-slate-800 pt-4">
              <p className="mb-2 text-sm text-slate-300">Strategy statuses</p>
              {(dashboard.strategy ?? []).length === 0 ? (
                <p className="text-xs text-slate-500">
                  No strategy rules yet. Thresholds live under Settings and are never literals in code.
                </p>
              ) : (
                <ul className="space-y-2">
                  {(dashboard.strategy ?? []).map((row) => (
                    <li key={`${row.property_id ?? 'portfolio'}-${row.key}-${row.status}`}>
                      <p className="text-sm text-white">{row.status}</p>
                      <p className="text-xs text-slate-400">{row.wording}</p>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </Panel>

          {integrable.filter((row) => row.id !== activeId).length > 0 && (
            <Panel title="Cross-entity aggregate">
              <p className="mb-3 text-xs text-slate-500">
                An aggregate is computed at read time under integrate. It is never stored. Missing
                integrate fails closed.
              </p>
              <div className="mb-3 flex flex-wrap gap-3">
                {integrable
                  .filter((row) => row.id !== activeId)
                  .map((row) => (
                    <label key={row.id} className="text-sm text-slate-300">
                      <input
                        type="checkbox"
                        className="mr-2"
                        checked={aggregateIds.includes(row.id)}
                        onChange={(e) =>
                          setAggregateIds((ids) =>
                            e.target.checked ? [...ids, row.id] : ids.filter((id) => id !== row.id),
                          )
                        }
                      />
                      Include {row.legal_name}
                    </label>
                  ))}
              </div>
              {aggregate ? (
                <div className="grid gap-3 sm:grid-cols-3">
                  <MoneyStat label="Combined profit" value={formatZar(String(aggregate.total_profit))} />
                  <MoneyStat label="Combined cash flow" value={formatZar(String(aggregate.total_cash_flow))} />
                  <MoneyStat label="Combined debt" value={formatZar(String(aggregate.total_debt))} />
                  <p className="col-span-full text-xs text-slate-500">
                    Includes{' '}
                    {(aggregate.included_entities as Array<{ legal_name: string }> | undefined)
                      ?.map((row) => row.legal_name)
                      .join(', ') ?? 'named entities'}
                    .
                  </p>
                </div>
              ) : (
                <p className="text-slate-400">Select another entity you may integrate to compute a named aggregate.</p>
              )}
            </Panel>
          )}

          <Panel title="Property — profitability beside cash flow">
            {dashboard.properties.length === 0 ? (
              <p className="text-slate-400">No owned units in this entity yet.</p>
            ) : (
              <ul className="space-y-3">
                {dashboard.properties.map((row) => (
                  <li key={row.property_id} className="rounded-lg border border-slate-800 p-3">
                    <div className="mb-2 flex items-center justify-between">
                      <Link to={`/properties/${row.property_id}`} className="text-white hover:text-accent">
                        {row.label}
                      </Link>
                      <ValueLabelBadge label={row.value_label} />
                    </div>
                    <div className="grid gap-3 sm:grid-cols-2">
                      <MoneyStat label="Profit after interest" value={formatZar(row.profit_after_interest)} />
                      <MoneyStat label="Net cash flow" value={formatZar(row.net_cash_flow)} />
                      <MoneyStat label="Rental" value={formatZar(row.received_rental)} />
                      <MoneyStat label="Expenses" value={formatZar(row.operating_expenses)} />
                      <MoneyStat label="Bond balance" value={formatZar(row.outstanding_debt)} />
                      <MoneyStat label="Equity" value={formatZar(row.equity)} />
                      <MoneyStat label="Net yield" value={formatBps(row.net_yield_bps)} />
                      <MoneyStat label="Gross yield" value={formatBps(row.gross_yield_bps)} />
                    </div>
                  </li>
                ))}
              </ul>
            )}
          </Panel>

          <Panel title="Financing">
            <div className="mb-4">
              <ValueLabelBadge label={financing.value_label} />
            </div>
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <MoneyStat label="Total debt" value={formatZar(financing.total_debt)} />
              <MoneyStat label="Interest cost" value={formatZar(financing.interest_cost)} />
              <MoneyStat label="Principal reduction" value={formatZar(financing.principal_reduction)} />
              <MoneyStat
                label="Unreconciled statements"
                value={String(financing.unreconciled_statements)}
              />
            </div>
            <p className="mt-3 text-xs text-slate-500">
              {financing.rate_changes_this_month} rate change(s) this month. Upcoming instalments are
              scheduled facts, not a forecast.
            </p>
            {financing.upcoming_repayments.length > 0 && (
              <ul className="mt-3 text-sm text-slate-300">
                {financing.upcoming_repayments.map((row) => (
                  <li key={row.bond_id}>
                    {row.bank} day {row.payment_day} · {formatZar(row.scheduled_repayment)}
                  </li>
                ))}
              </ul>
            )}
          </Panel>

          <Panel title="Forecast">
            {dashboard.capacity ? (
              <div className="space-y-2">
                <ValueLabelBadge label={dashboard.capacity.value_label} />
                <p className="text-sm text-slate-300">{dashboard.capacity.wording}</p>
                <p className="text-white">
                  {dashboard.capacity.months_to_capacity} months · usable{' '}
                  {formatZar(dashboard.capacity.available_capital)} of{' '}
                  {formatZar(dashboard.capacity.required_capital)} required
                </p>
                {dashboard.forecast && (
                  <div className="mt-4 grid gap-3 sm:grid-cols-3">
                    <MoneyStat label="Cash position" value={formatZar(dashboard.forecast.cash_position)} />
                    <MoneyStat label="Debt position" value={formatZar(dashboard.forecast.debt_position)} />
                    <MoneyStat label="Projected equity" value={formatZar(dashboard.forecast.projected_equity)} />
                  </div>
                )}
              </div>
            ) : (
              <p className="text-slate-400">
                Capacity is projected from versioned assumptions. Add cash, reserve, deposit and
                accumulation rows under Settings.
              </p>
            )}
          </Panel>

          <Panel title="Warnings">
            {dashboard.warnings.length === 0 ? (
              <p className="text-slate-400">No warnings this month.</p>
            ) : (
              <ul className="space-y-3">
                {dashboard.warnings.map((warning) => (
                  <li key={`${warning.code}-${warning.wording}`} className="rounded-lg border border-slate-800 p-3">
                    <div className="mb-1 flex items-center gap-2">
                      <ValueLabelBadge label={warning.label as never} />
                      <span className="text-xs text-slate-500">{warning.code}</span>
                    </div>
                    <p className="text-sm text-slate-300">{warning.wording}</p>
                  </li>
                ))}
              </ul>
            )}
          </Panel>
        </>
      )}
    </div>
  )
}
