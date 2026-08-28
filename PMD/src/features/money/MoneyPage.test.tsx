import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { MoneyPage } from './MoneyPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getProperties: vi.fn(),
  getExpenses: vi.fn(),
  createExpense: vi.fn(),
  createOtherIncome: vi.fn(),
  getOtherIncomes: vi.fn(),
  getDocuments: vi.fn(),
  confirmExpense: vi.fn(),
}))

import { getExpenses, getOwnershipEntities, getOtherIncomes, getDocuments, getProperties } from '../../api/endpoints'

describe('MoneyPage', () => {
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
    vi.mocked(getOtherIncomes).mockResolvedValue([])
    vi.mocked(getDocuments).mockResolvedValue([])
    vi.mocked(getExpenses).mockResolvedValue([
      {
        id: 'x1',
        ownership_entity_id: 'e1',
        property_id: 'p1',
        category: 'levy',
        amount: '1850.00',
        amount_cents: 185_000,
        occurred_on: '2026-01-07',
        relates_to_on: '2026-01-01',
        status: 'confirmed',
        checksum: 'sha256:abc',
        note: null,
        currency: 'ZAR',
      },
    ])
  })

  it('keeps levy and special levy as separate categories and never mentions deductibility codes', async () => {
    renderWithProviders(<MoneyPage />)

    expect(await screen.findByText(/levy ·/i)).toBeInTheDocument()
    expect(screen.getByText(/2026-01-07 · relates 2026-01-01 · confirmed/)).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Levy' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Special levy' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Municipal tax' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Save other income' })).toBeInTheDocument()
    expect(screen.getByText(/No parking, recoveries or signage/)).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Proposed' })).toBeInTheDocument()
    expect(screen.getByText(/TAX decides deductibility/)).toBeInTheDocument()
    expect(screen.queryByText(/section 7c/i)).not.toBeInTheDocument()
    expect(screen.queryByText(/SARS/i)).not.toBeInTheDocument()
  })
})
