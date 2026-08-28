import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { Route, Routes } from 'react-router-dom'
import { BondDetailPage } from './BondDetailPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getBond: vi.fn(),
  getBondSchedule: vi.fn(),
  createBondRateChange: vi.fn(),
  createBondMovement: vi.fn(),
  createBondStatement: vi.fn(),
}))

import { getBond, getBondSchedule } from '../../api/endpoints'

describe('BondDetailPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getBond).mockResolvedValue({
      id: 'b1',
      property_id: 'p1',
      bank: 'Standard Bank',
      account_number: '0001234567',
      original_principal: '1200000.00',
      scheduled_repayment: '13213.01',
      currency: 'ZAR',
      original_term_months: 240,
      payment_day: 1,
      first_payment_on: '2026-01-01',
      rate_type: 'linked',
      reconciliation_items: [
        {
          id: 'r1',
          schedule_closing: '1199017.13',
          statement_closing: '1199017.14',
          difference: '0.01',
          message: 'Statement disagrees',
          currency: 'ZAR',
        },
      ],
    })
    vi.mocked(getBondSchedule).mockResolvedValue({
      engine_version: '1',
      remaining_months: 240,
      data: [
        {
          period_start: '2026-01-01',
          period_end: '2026-01-31',
          interest: '12230.14',
          capital: '982.87',
          additional_capital: '0.00',
          advances: '0.00',
          closing: '1199017.13',
          value_label: 'ACTUAL',
        },
      ],
    })
  })

  it('renders the January schedule and will not silently absorb a statement', async () => {
    renderWithProviders(
      <Routes>
        <Route path="/bonds/:id" element={<BondDetailPage />} />
      </Routes>,
      { route: '/bonds/b1' },
    )

    expect(await screen.findByText('Standard Bank 0001234567')).toBeInTheDocument()
    expect(screen.getByText(/Engine v1/)).toBeInTheDocument()
    expect(screen.getByText('2026-01-01 → 2026-01-31')).toBeInTheDocument()
    expect(screen.getByText('ACTUAL')).toBeInTheDocument()
    expect(screen.getByText(/240 months remaining on the reconstructed schedule/)).toBeInTheDocument()
    expect(screen.getByText(/statement wins the balance/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Reconcile' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Fee' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Capitalised cost' })).toBeInTheDocument()
    expect(getBondSchedule).toHaveBeenCalledWith('b1', expect.any(String))
  })
})
