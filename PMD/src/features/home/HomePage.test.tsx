import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { HomePage } from './HomePage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getDashboard: vi.fn(),
  getPortfolio: vi.fn(),
}))

import { getDashboard, getOwnershipEntities } from '../../api/endpoints'

const entity = {
  id: 'ent-1',
  kind: 'personal' as const,
  legal_name: 'Personal',
  registration_number: null,
  tax_number: null,
  tax_entity_id: null,
  tax_profile_id: null,
  grant_level: 'owner',
  created_at: '',
  updated_at: '',
}

const dashboard = {
  ownership_entity_id: 'ent-1',
  month: '2026-01-01',
  as_of: '2026-01-01',
  portfolio: {
    total_acquisition_cost: '1082500.00',
    total_valuation: '1150000.00',
    total_debt: '1199017.13',
    total_equity: '-46517.13',
    total_rental: '9500.00',
    total_expenses: '3100.00',
    total_profit: '-5830.14',
    total_cash_flow: '-6813.01',
    ltv_bps: 10420,
    gross_yield_bps: 1053,
    net_yield_bps: 709,
    debt_service_bps: 20645,
    debt_service_numerator: '13213.01',
    debt_service_denominator: '6400.00',
    yield_numerator: '6400.00',
    yield_denominator: '1082500.00',
    ltv_numerator: '1199017.13',
    ltv_denominator: '1150000.00',
    currency: 'ZAR',
    value_label: 'CALCULATED' as const,
  },
  properties: [
    {
      property_id: 'p1',
      label: 'La Raigne 12',
      profit_after_interest: '-5830.14',
      net_cash_flow: '-6813.01',
      net_yield_bps: 709,
      gross_yield_bps: 1053,
      value_label: 'CALCULATED' as const,
      gross_rental: '9500.00',
      other_income: '0.00',
      received_rental: '9500.00',
      vacancy_adjusted_rental: '9500.00',
      operating_expenses: '3100.00',
      net_operating_income: '6400.00',
      financing_cost: '12230.14',
      bond_capital: '982.87',
      total_bond_payment: '13213.01',
      debt_reduction: '982.87',
      currency: 'ZAR',
    },
  ],
  financing: {
    total_debt: '1199017.13',
    interest_cost: '12230.14',
    principal_reduction: '982.87',
    rate_changes_this_month: 0,
    unreconciled_statements: 0,
    upcoming_repayments: [],
    currency: 'ZAR',
    value_label: 'CALCULATED' as const,
  },
  capacity: {
    available_capital: '350000.00',
    required_capital: '200000.00',
    monthly_accumulation: '20000.00',
    protected_reserve: '50000.00',
    months_to_capacity: 0,
    value_label: 'PROJECTED' as const,
    wording:
      'PROJECTED acquisition capacity is 0 months on the named assumptions. This is capital accumulation, not bank approval.',
    assumption_ids: ['a1'],
    currency: 'ZAR',
  },
  warnings: [],
}

describe('HomePage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getOwnershipEntities).mockResolvedValue([entity])
    vi.mocked(getDashboard).mockResolvedValue(dashboard)
  })

  it('shows an empty state, not a failure, when there are no ownership entities', async () => {
    vi.mocked(getOwnershipEntities).mockResolvedValue([])
    renderWithProviders(<HomePage />)

    expect(await screen.findByText('Create an ownership entity first')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Home' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Add an entity' })).toHaveAttribute('href', '/entities')
    expect(screen.queryByText('Failed to load ownership entities.')).not.toBeInTheDocument()
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })

  it('keeps the page header and offers retry when the entities request fails', async () => {
    vi.mocked(getOwnershipEntities).mockRejectedValue(new Error('network'))
    renderWithProviders(<HomePage />)

    expect(await screen.findByRole('alert')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Home' })).toBeInTheDocument()
    expect(screen.getByText('Could not load ownership entities')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Retry' })).toBeInTheDocument()
    expect(screen.queryByText('Failed to load ownership entities.')).not.toBeInTheDocument()
  })

  it('shows the five dashboard panels with profitability beside cash flow', async () => {
    renderWithProviders(<HomePage />)

    expect(await screen.findByText('Portfolio · Personal')).toBeInTheDocument()
    expect(screen.getByText('Property — profitability beside cash flow')).toBeInTheDocument()
    expect(screen.getByText('Financing')).toBeInTheDocument()
    expect(screen.getByText('Forecast')).toBeInTheDocument()
    expect(screen.getByText('Warnings')).toBeInTheDocument()
    expect(screen.getAllByText('Profit after interest').length).toBeGreaterThanOrEqual(2)
    expect(screen.getAllByText('Net cash flow').length).toBeGreaterThanOrEqual(2)
    expect(screen.getByText('La Raigne 12')).toBeInTheDocument()
    expect(screen.getByLabelText('Ownership entity')).toHaveValue('ent-1')
    expect(screen.getAllByText(/not bank approval/).length).toBeGreaterThanOrEqual(1)
    expect(screen.getByText('Recorded value')).toBeInTheDocument()
    expect(screen.getByText('Strategy statuses')).toBeInTheDocument()
    expect(screen.getByText(/debt over/)).toBeInTheDocument()
    expect(screen.getByText('Debt-service ratio')).toBeInTheDocument()
    expect(screen.getByText(/payment over/)).toBeInTheDocument()
    expect(screen.getAllByText('CALCULATED').length).toBeGreaterThan(0)
    expect(screen.getByText('PROJECTED')).toBeInTheDocument()
    expect(screen.getByText(/Assumptions: reserve/)).toBeInTheDocument()
  })
})
