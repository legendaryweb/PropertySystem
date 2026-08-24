import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Route, Routes } from 'react-router-dom'
import { EntityDetailPage } from './EntityDetailPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getTaxEntity: vi.fn(),
  getTaxEntityRelationships: vi.fn(),
  updateTaxEntity: vi.fn(),
}))

import { getTaxEntity, getTaxEntityRelationships } from '../../api/endpoints'

const person = {
  id: 'e1',
  type: 'personal',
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

describe('EntityDetailPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getTaxEntity).mockResolvedValue(person as never)
    vi.mocked(getTaxEntityRelationships).mockResolvedValue([])
  })

  it('shows ITR12 marital status and reveals nature of marriage when married', async () => {
    const user = userEvent.setup()
    renderWithProviders(
      <Routes>
        <Route path="/entities/:id" element={<EntityDetailPage />} />
      </Routes>,
      { route: '/entities/e1' },
    )

    expect(await screen.findByText('ITR12 personal particulars')).toBeInTheDocument()
    expect(screen.getByLabelText('Full name')).toBeInTheDocument()
    expect(screen.getByLabelText('Marital status')).toBeInTheDocument()
    expect(screen.getByLabelText('Day of birth')).toBeInTheDocument()
    expect(screen.getByLabelText('Month of birth')).toBeInTheDocument()
    expect(screen.getByLabelText('Year of birth')).toBeInTheDocument()
    expect(screen.queryByLabelText('Nature of marriage')).not.toBeInTheDocument()
    expect(screen.getByText(/Ownership and trust links/)).toBeInTheDocument()

    await user.selectOptions(screen.getByLabelText('Marital status'), 'married')
    expect(screen.getByLabelText('Nature of marriage')).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'In community of property' })).toBeInTheDocument()
  })
})
