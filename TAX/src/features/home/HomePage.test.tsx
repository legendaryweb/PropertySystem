import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { HomePage } from './HomePage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getTaxProfiles: vi.fn(),
  getEstimate: vi.fn(),
}))

import { getEstimate, getTaxProfiles } from '../../api/endpoints'

const mockProfiles = [
  {
    id: 'p1',
    tax_entity_id: 'e1',
    tax_year_id: 'y1',
    start_date: '2026-03-01',
    end_date: '2027-02-28',
    is_open: true,
    entity: { id: 'e1', name: 'Darren Buckley', type: 'personal' },
    tax_year: { id: 'y1', label: '2026/27', start_date: '2026-03-01', end_date: '2027-02-28' },
    created_at: '',
    updated_at: '',
  },
]

describe('HomePage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getTaxProfiles).mockResolvedValue(mockProfiles as never)
    vi.mocked(getEstimate).mockResolvedValue({
      income_cents: 10_000_000,
      deduction_cents: 0,
      taxable_income_cents: 10_000_000,
      tax_before_credits_cents: 1_800_000,
      rebate_cents: 1_782_000,
      msftc_cents: 0,
      amtc_cents: 0,
      tax_payable_cents: 18_000,
      value_label: 'CALCULATED',
      rule_row_ids: ['row-1'],
      wording: null,
    })
  })

  it('shows who, the year, the running estimate and an add-slip action', async () => {
    renderWithProviders(<HomePage />)

    expect(await screen.findByText('Expected tax')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Darren Buckley · 2026/27' })).toBeInTheDocument()
    expect(screen.getByText('CALCULATED')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Add slip' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Personal details' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Personal details' })).toHaveAttribute('href', '/personal-details')
    expect(screen.getByLabelText('Tax year profile')).toHaveValue('p1')
    expect(screen.queryByText('Section 7C deemed donation')).not.toBeInTheDocument()
    expect(screen.queryByText('Annual donations exemption')).not.toBeInTheDocument()
    expect(screen.queryByText('Donations exemption available')).not.toBeInTheDocument()
  })

  it('shows an empty state, not a failure, when there are no tax profiles', async () => {
    vi.mocked(getTaxProfiles).mockResolvedValue([])
    renderWithProviders(<HomePage />)

    expect(await screen.findByText('No tax profiles yet')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Home' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Add a person or company' })).toHaveAttribute('href', '/people')
    expect(screen.queryByText('Failed to load tax profiles.')).not.toBeInTheDocument()
  })
})
