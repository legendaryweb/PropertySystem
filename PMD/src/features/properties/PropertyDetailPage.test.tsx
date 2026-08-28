import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { Route, Routes } from 'react-router-dom'
import { PropertyDetailPage } from './PropertyDetailPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getProperty: vi.fn(),
  getPropertyCashFlow: vi.fn(),
  getPeriods: vi.fn(),
  getPropertyYear: vi.fn(),
  getMaintenanceEvents: vi.fn(),
  createValuation: vi.fn(),
  createImprovement: vi.fn(),
  createPurchaseCost: vi.fn(),
  createMaintenanceEvent: vi.fn(),
}))

import { getMaintenanceEvents, getPeriods, getProperty, getPropertyCashFlow, getPropertyYear } from '../../api/endpoints'

describe('PropertyDetailPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getProperty).mockResolvedValue({
      id: 'p1',
      ownership_entity_id: 'e1',
      property_uid: 'uid-1',
      label: 'La Raigne 12',
      erf_number: '1234',
      scheme_name: null,
      scheme_number: null,
      unit_number: '12',
      purchase_id: 'pur-1',
      purchase_price: '1050000.00',
      valuation: '1150000.00',
      valuation_basis: 'bank',
      bond_bank: 'Standard Bank',
      currency: 'ZAR',
      checksum: 'sha256:abc',
      acquisition_costs: [{ id: 'c1', kind: 'transfer', amount: '21000.00', currency: 'ZAR' }],
    })
    vi.mocked(getPropertyCashFlow).mockResolvedValue({
      gross_rental: '9500.00',
      other_income: '0.00',
      received_rental: '9500.00',
      vacancy_adjusted_rental: '9500.00',
      operating_expenses: '3100.00',
      net_operating_income: '6400.00',
      financing_cost: '12230.14',
      profit_after_interest: '-5830.14',
      bond_capital: '982.87',
      total_bond_payment: '13213.01',
      net_cash_flow: '-6813.01',
      debt_reduction: '982.87',
      currency: 'ZAR',
      value_label: 'CALCULATED',
    })
    vi.mocked(getPeriods).mockResolvedValue([])
    vi.mocked(getMaintenanceEvents).mockResolvedValue([])
    vi.mocked(getPropertyYear).mockRejectedValue({
      response: { data: { message: 'Annual roll-up requires every month. Missing 2026-02-01.' } },
    })
  })

  it('shows profitability beside cash flow with the contractual rental distinct', async () => {
    renderWithProviders(
      <Routes>
        <Route path="/properties/:id" element={<PropertyDetailPage />} />
      </Routes>,
      { route: '/properties/p1' },
    )

    expect(await screen.findByText('La Raigne 12')).toBeInTheDocument()
    expect(screen.getByText('Profit after interest')).toBeInTheDocument()
    expect(screen.getByText('Net cash flow')).toBeInTheDocument()
    expect(screen.getByText('Gross (contractual) rental')).toBeInTheDocument()
    expect(screen.getByText('Received rental')).toBeInTheDocument()
    expect(screen.getByText('Vacancy-adjusted rental')).toBeInTheDocument()
    expect(await screen.findByText(/Annual roll-up requires every month/)).toBeInTheDocument()
    expect(screen.getByText('CALCULATED')).toBeInTheDocument()
    expect(screen.getByText(/total acquisition cost/)).toBeInTheDocument()
    expect(screen.getByText(/transfer ·/)).toBeInTheDocument()
    expect(screen.queryByText('asking price')).not.toBeInTheDocument()
  })
})
