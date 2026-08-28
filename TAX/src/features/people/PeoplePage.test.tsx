import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { PeoplePage } from './PeoplePage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getTaxEntities: vi.fn(),
  getTaxYears: vi.fn(),
  createTaxEntity: vi.fn(),
  createTaxProfile: vi.fn(),
}))

import { getTaxEntities, getTaxYears } from '../../api/endpoints'

describe('PeoplePage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getTaxYears).mockResolvedValue([])
    vi.mocked(getTaxEntities).mockResolvedValue([
      {
        id: 'e1',
        type: 'personal',
        name: 'Darren Douglas Buckley',
        tax_reference_number: null,
        identity_number: null,
        tax_residency: 'ZA',
        date_of_birth: null,
        marital_status: null,
        marriage_type: null,
        has_disability: false,
        medical_scheme_member_months: 0,
        medical_scheme_dependants: 0,
        created_at: '',
        updated_at: '',
      },
    ] as never)
  })

  it('offers a set-up personal details action instead of only the name', async () => {
    renderWithProviders(<PeoplePage />)

    expect(await screen.findByText('Darren Douglas Buckley')).toBeInTheDocument()
    const link = screen.getByRole('link', { name: 'Set up personal details' })
    expect(link).toHaveAttribute('href', '/personal-details?person=e1')
  })

  it('opens the new taxpayer form when arriving from first-time setup', async () => {
    renderWithProviders(<PeoplePage />, { route: '/people?setup=1' })

    expect(await screen.findByText('New taxpayer')).toBeInTheDocument()
    expect(screen.getByLabelText('Marital status')).toBeInTheDocument()
  })
})
