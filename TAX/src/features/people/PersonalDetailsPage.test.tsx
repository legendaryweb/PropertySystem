import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { PersonalDetailsPage } from './PersonalDetailsPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getTaxEntities: vi.fn(),
  getTaxEntity: vi.fn(),
  getTaxEntityRelationships: vi.fn(),
  updateTaxEntity: vi.fn(),
}))

import { getTaxEntities, getTaxEntity, getTaxEntityRelationships } from '../../api/endpoints'

const person = {
  id: 'e1',
  type: 'personal' as const,
  name: 'Darren Douglas Buckley',
  tax_reference_number: '2188488148',
  identity_number: null,
  tax_residency: 'ZA',
  date_of_birth: null,
  marital_status: null,
  marriage_type: null,
  has_disability: false,
  medical_scheme_member_months: 12,
  medical_scheme_dependants: 0,
  created_at: '',
  updated_at: '',
}

describe('PersonalDetailsPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getTaxEntities).mockResolvedValue([person] as never)
    vi.mocked(getTaxEntity).mockResolvedValue(person as never)
    vi.mocked(getTaxEntityRelationships).mockResolvedValue([])
  })

  it('opens ITR12 particulars without requiring a click on the person name', async () => {
    renderWithProviders(<PersonalDetailsPage />)

    expect(await screen.findByText('ITR12 personal particulars')).toBeInTheDocument()
    expect(screen.getByLabelText('Marital status')).toBeInTheDocument()
    expect(screen.getByLabelText('Day of birth')).toBeInTheDocument()
  })

  it('sends first-time setup to people when no personal taxpayer exists', async () => {
    vi.mocked(getTaxEntities).mockResolvedValue([])
    renderWithProviders(<PersonalDetailsPage />)

    expect(await screen.findByText(/No personal taxpayer yet/)).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Add a person' })).toHaveAttribute('href', '/people?setup=1')
  })

  it('opens the person named in the query string', async () => {
    const minette = { ...person, id: 'e2', name: 'Minette Buckley' }
    vi.mocked(getTaxEntities).mockResolvedValue([person, minette] as never)
    vi.mocked(getTaxEntity).mockResolvedValue(minette as never)
    renderWithProviders(<PersonalDetailsPage />, { route: '/personal-details?person=e2' })

    expect(await screen.findByDisplayValue('Minette Buckley')).toBeInTheDocument()
    expect(screen.getByLabelText('Person')).toHaveValue('e2')
  })
})
