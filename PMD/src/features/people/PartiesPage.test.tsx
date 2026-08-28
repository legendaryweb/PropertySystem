import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { PartiesPage } from './PartiesPage'
import { renderWithProviders } from '../../test/render'
import { personalEntity } from '../../test/fixtures'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getParties: vi.fn(),
  createPerson: vi.fn(),
  createOrganisation: vi.fn(),
}))

import { getOwnershipEntities, getParties } from '../../api/endpoints'

describe('PartiesPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getOwnershipEntities).mockResolvedValue([personalEntity])
    vi.mocked(getParties).mockResolvedValue({
      persons: [{ id: 'p1', name: 'Aisha Nkosi', role: 'tenant' }],
      organisations: [{ id: 'o1', name: 'Pretor Group', kind: 'managing_agent' }],
    })
  })

  it('lists persons and organisations belonging to the ownership entity', async () => {
    renderWithProviders(<PartiesPage />)

    expect(await screen.findByText('Aisha Nkosi · tenant')).toBeInTheDocument()
    expect(screen.getByText('Pretor Group · managing_agent')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Save person' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Save organisation' })).toBeInTheDocument()
  })
})
