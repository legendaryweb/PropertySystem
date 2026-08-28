import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { ScenarioPage } from './ScenarioPage'
import { renderWithProviders } from '../../test/render'
import { laRaigne, personalEntity } from '../../test/fixtures'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getProperties: vi.fn(),
  createScenario: vi.fn(),
  computeScenario: vi.fn(),
  getScenarios: vi.fn(),
  compareScenarios: vi.fn(),
}))

import { computeScenario, createScenario, getOwnershipEntities, getProperties, getScenarios } from '../../api/endpoints'

describe('ScenarioPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getOwnershipEntities).mockResolvedValue([personalEntity])
    vi.mocked(getProperties).mockResolvedValue([laRaigne])
    vi.mocked(createScenario).mockResolvedValue({ id: 's1' })
    vi.mocked(getScenarios).mockResolvedValue([])
    vi.mocked(computeScenario).mockResolvedValue({
      base: {
        gross_rental: '9500.00',
        other_income: '0.00',
        received_rental: '9500.00',
        vacancy_adjusted_rental: '9500.00',
        operating_expenses: '3100.00',
        net_operating_income: '6400.00',
        financing_cost: '5900.00',
        profit_after_interest: '500.00',
        bond_capital: '1400.00',
        total_bond_payment: '7300.00',
        net_cash_flow: '-900.00',
        debt_reduction: '1400.00',
        currency: 'ZAR',
        value_label: 'ACTUAL',
      },
      modified: {
        gross_rental: '9500.00',
        other_income: '0.00',
        received_rental: '9500.00',
        vacancy_adjusted_rental: '9500.00',
        operating_expenses: '3300.00',
        net_operating_income: '6200.00',
        financing_cost: '5900.00',
        profit_after_interest: '300.00',
        bond_capital: '1400.00',
        total_bond_payment: '7300.00',
        net_cash_flow: '-1100.00',
        debt_reduction: '1400.00',
        currency: 'ZAR',
        value_label: 'PROJECTED',
      },
      required_capital: '0.00',
      currency: 'ZAR',
    })
  })

  it('exposes every scenario family and never declares a winner', async () => {
    const user = userEvent.setup()
    renderWithProviders(<ScenarioPage />)

    expect(await screen.findByRole('option', { name: 'La Raigne 12' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Bond strategy' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Rental strategy' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Interest strategy' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Expense strategy' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Acquisition strategy' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: '+0.5%' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: '+1%' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: '+2%' })).toBeInTheDocument()

    await user.type(screen.getByLabelText('Delta (R)'), '200')
    await user.click(screen.getByRole('button', { name: 'Compare' }))

    expect(await screen.findByText('Base')).toBeInTheDocument()
    expect(screen.getByText('Modified')).toBeInTheDocument()
    expect(screen.getByText('ACTUAL')).toBeInTheDocument()
    expect(screen.getByText('PROJECTED')).toBeInTheDocument()
    expect(createScenario).toHaveBeenCalledWith(
      expect.objectContaining({
        modifications: [{ family: 'expense', field: 'operating_expenses', delta_cents: 20000 }],
      }),
    )
    expect(computeScenario).toHaveBeenCalledWith('s1', expect.any(String))
    expect(screen.getByRole('button', { name: 'Compare stored' })).toBeInTheDocument()
  })
})
