import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { ReviewPage } from './ReviewPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getProposedRecords: vi.fn(),
  confirmProposedRecord: vi.fn(),
  rejectProposedRecord: vi.fn(),
}))

import { getOwnershipEntities, getProposedRecords } from '../../api/endpoints'

describe('ReviewPage', () => {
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
  })

  it('does not auto-confirm proposed records', async () => {
    vi.mocked(getProposedRecords).mockResolvedValue([
      {
        id: 'pr1',
        ownership_entity_id: 'e1',
        property_id: 'p1',
        entity: 'expense',
        payload: { amount_cents: 185_000 },
        status: 'proposed',
        source: 'hermes',
      },
    ])
    renderWithProviders(<ReviewPage />)

    expect(await screen.findByText('expense')).toBeInTheDocument()
    expect(screen.getByText('hermes · proposed')).toBeInTheDocument()
    expect(screen.getByText('{"amount_cents":185000}')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Confirm' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Reject' })).toBeInTheDocument()
    expect(screen.getByText(/Proposed records never become actuals on their own/)).toBeInTheDocument()
  })
})
