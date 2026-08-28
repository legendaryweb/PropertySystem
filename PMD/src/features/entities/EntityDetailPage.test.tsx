import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { Route, Routes } from 'react-router-dom'
import { EntityDetailPage } from './EntityDetailPage'
import { renderWithProviders } from '../../test/render'
import { personalEntity } from '../../test/fixtures'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getTimeline: vi.fn(),
  issueGrant: vi.fn(),
  revokeGrant: vi.fn(),
  updateOwnershipEntity: vi.fn(),
  transferOwnership: vi.fn(),
  deleteOwnershipEntity: vi.fn(),
}))

import { getOwnershipEntities, getTimeline } from '../../api/endpoints'

describe('EntityDetailPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getOwnershipEntities).mockResolvedValue([personalEntity])
    vi.mocked(getTimeline).mockResolvedValue([
      { id: 'tl1', entity: 'lease', event: 'created' },
    ])
  })

  it('shows grant levels including integrate and the entity timeline', async () => {
    renderWithProviders(
      <Routes>
        <Route path="/entities/:id" element={<EntityDetailPage />} />
      </Routes>,
      { route: '/entities/e1' },
    )

    expect(await screen.findByText('Personal')).toBeInTheDocument()
    expect(screen.getByText(/your grant is owner/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Save year start' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'integrate' })).toBeInTheDocument()
    expect(screen.getByLabelText('User email')).toBeInTheDocument()
    expect(screen.getByText(/admin@pmd.local · owner/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Revoke' })).toBeInTheDocument()
    expect(screen.getByText(/TAX correspondence/i)).toBeInTheDocument()
    expect(screen.getByText('lease · created')).toBeInTheDocument()
    expect(screen.getByText(/Ungranted ids 404/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Transfer ownership' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Delete empty entity' })).toBeInTheDocument()
    expect(screen.getByLabelText('Successor email')).toBeInTheDocument()
  })
})
