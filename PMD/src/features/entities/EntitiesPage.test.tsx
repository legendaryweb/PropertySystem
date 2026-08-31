import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { EntitiesPage } from './EntitiesPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  createOwnershipEntity: vi.fn(),
}))

import { getOwnershipEntities } from '../../api/endpoints'

describe('EntitiesPage', () => {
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

  it('lists granted entities and keeps personal as a first-class kind', async () => {
    renderWithProviders(<EntitiesPage />)

    expect(await screen.findByText('personal · grant owner')).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Personal' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Company' })).toBeInTheDocument()
    expect(screen.getByText(/Access is by grant/)).toBeInTheDocument()
    expect(screen.getByText('Financial year starts')).toBeInTheDocument()
  })

  it('shows an empty state instead of a failure when the list is empty', async () => {
    vi.mocked(getOwnershipEntities).mockResolvedValue([])
    renderWithProviders(<EntitiesPage />)

    expect(await screen.findByText('No ownership entities yet')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Ownership entities' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Create' })).toBeInTheDocument()
    expect(screen.queryByText('Failed to load ownership entities.')).not.toBeInTheDocument()
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })

  it('keeps the page chrome and a retry action when the list request fails', async () => {
    vi.mocked(getOwnershipEntities).mockRejectedValue(new Error('network'))
    renderWithProviders(<EntitiesPage />)

    expect(await screen.findByRole('alert')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Ownership entities' })).toBeInTheDocument()
    expect(screen.getByText('Could not load ownership entities')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Retry' })).toBeInTheDocument()
  })
})
