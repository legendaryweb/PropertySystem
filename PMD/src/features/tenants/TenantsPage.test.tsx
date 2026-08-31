import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { TenantsPage } from './TenantsPage'
import { renderWithProviders } from '../../test/render'
import { laRaigne, personalEntity } from '../../test/fixtures'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getProperties: vi.fn(),
  getLeases: vi.fn(),
  createLease: vi.fn(),
  createLeaseReceipt: vi.fn(),
  createLeaseInvoice: vi.fn(),
  createLeaseVacancy: vi.fn(),
  createLeaseEscalation: vi.fn(),
  createLeaseWriteOff: vi.fn(),
  createDepositInterest: vi.fn(),
}))

import { getLeases, getOwnershipEntities, getProperties } from '../../api/endpoints'

describe('TenantsPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getOwnershipEntities).mockResolvedValue([personalEntity])
    vi.mocked(getProperties).mockResolvedValue([laRaigne])
    vi.mocked(getLeases).mockResolvedValue([
      {
        id: 'l1',
        property_id: 'p1',
        tenant: { id: 't1', name: 'Aisha Nkosi' },
        contractual_rent: '10450.00',
        contractual_rent_cents: 1_045_000,
        original_contractual_rent: '9500.00',
        currency: 'ZAR',
        starts_on: '2025-03-01',
        ends_on: null,
        deposit: '19000.00',
        receipts: [{ id: 'r1', received_on: '2026-01-01', amount: '5000.00', status: 'confirmed' }],
      },
    ])
  })

  it('keeps contractual rent, received rent and the deposit as separate facts', async () => {
    renderWithProviders(<TenantsPage />)

    expect(await screen.findByText('Aisha Nkosi')).toBeInTheDocument()
    expect(screen.getByLabelText('Contractual rent (R)')).toBeInTheDocument()
    expect(screen.getByText(/original/)).toBeInTheDocument()
    expect(screen.getAllByText(/liability, not income/).length).toBeGreaterThanOrEqual(1)
    expect(screen.getByLabelText('Received rental (R)')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Record receipt' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Record vacancy' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Record write-off' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Accrue deposit interest' })).toBeInTheDocument()
  })

  it('gives each lease its own receipt field so confirming one row cannot edit another', async () => {
    vi.mocked(getLeases).mockResolvedValue([
      {
        id: 'l1',
        property_id: 'p1',
        tenant: { id: 't1', name: 'Aisha Nkosi' },
        contractual_rent: '9500.00',
        contractual_rent_cents: 950_000,
        original_contractual_rent: '9500.00',
        currency: 'ZAR',
        starts_on: '2025-03-01',
        ends_on: null,
        deposit: '19000.00',
        receipts: [],
      },
      {
        id: 'l2',
        property_id: 'p1',
        tenant: { id: 't2', name: 'Thabo Dlamini' },
        contractual_rent: '8000.00',
        contractual_rent_cents: 800_000,
        original_contractual_rent: '8000.00',
        currency: 'ZAR',
        starts_on: '2025-06-01',
        ends_on: null,
        deposit: '16000.00',
        receipts: [],
      },
    ])
    renderWithProviders(<TenantsPage />)

    expect(await screen.findByText('Aisha Nkosi')).toBeInTheDocument()
    const receipts = screen.getAllByLabelText('Received rental (R)')
    expect(receipts).toHaveLength(2)
    expect(receipts[0]).not.toHaveAttribute('id', receipts[1].getAttribute('id'))
  })
})
