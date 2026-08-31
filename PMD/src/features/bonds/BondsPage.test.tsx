import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { BondsPage } from './BondsPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getProperties: vi.fn(),
  getBonds: vi.fn(),
  createBond: vi.fn(),
}))

import { getBonds, getOwnershipEntities, getProperties } from '../../api/endpoints'

describe('BondsPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getOwnershipEntities).mockResolvedValue([
      {
        id: 'e1',
        kind: 'personal',
        legal_name: 'Personal',
        registration_number: null,
        tax_number: null,
        tax_entity_id: null,
        tax_profile_id: null,
        grant_level: 'owner',
        created_at: '',
        updated_at: '',
      },
    ])
    vi.mocked(getProperties).mockResolvedValue([])
    vi.mocked(getBonds).mockResolvedValue([
      {
        id: 'b1',
        property_id: 'p1',
        bank: 'Standard Bank',
        account_number: '123',
        original_principal: '1200000.00',
        scheduled_repayment: '13213.01',
        original_term_months: 240,
        payment_day: 1,
        first_payment_on: '2026-01-01',
        rate_type: 'linked',
        currency: 'ZAR',
        rate_changes: [],
      },
    ])
  })

  it('shows the captured bank bond and links to the computed schedule', async () => {
    renderWithProviders(<BondsPage />)

    expect(await screen.findByText('Standard Bank')).toBeInTheDocument()
    expect(screen.getByText(/instalment/)).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Schedule' })).toHaveAttribute('href', '/bonds/b1')
    expect(screen.getByLabelText('Term (years)')).toBeInTheDocument()
    expect(screen.getByLabelText('Rate (%)')).toBeInTheDocument()
    expect(screen.queryByLabelText('Term (months)')).not.toBeInTheDocument()
    expect(screen.getByText(/statement never silently overwrites the split/)).toBeInTheDocument()
  })
})
