import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { PropertiesPage } from './PropertiesPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getProperties: vi.fn(),
  createProperty: vi.fn(),
  createPropertyFromPip: vi.fn(),
}))

import { getOwnershipEntities, getProperties } from '../../api/endpoints'

describe('PropertiesPage', () => {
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
    vi.mocked(getProperties).mockResolvedValue([
      {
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
        valuation: '0.00',
        valuation_basis: null,
        bond_bank: null,
        currency: 'ZAR',
        checksum: 'sha256:abc',
      },
    ])
  })

  it('lists owned stock by contract price and never an asking price', async () => {
    renderWithProviders(<PropertiesPage />)

    expect(await screen.findByText('La Raigne 12')).toBeInTheDocument()
    expect(screen.getByText(/uid uid-1 · purchase/)).toBeInTheDocument()
    expect(screen.getByLabelText('Contract price (R)')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Adopt from PIP' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Save property' })).toBeInTheDocument()
    expect(screen.getAllByText(/PIP asking prices are not/).length).toBeGreaterThanOrEqual(1)
    expect(screen.queryByLabelText(/asking price/i)).not.toBeInTheDocument()
    expect(screen.queryByLabelText(/listing price/i)).not.toBeInTheDocument()
  })

  it('shows an empty state, not a red failure, when there are no ownership entities', async () => {
    vi.mocked(getOwnershipEntities).mockResolvedValue([])
    renderWithProviders(<PropertiesPage />)

    expect(await screen.findByText('Create an ownership entity first')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Properties' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Add an entity' })).toHaveAttribute('href', '/entities')
    expect(screen.queryByText('Failed to load ownership entities.')).not.toBeInTheDocument()
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })
})
