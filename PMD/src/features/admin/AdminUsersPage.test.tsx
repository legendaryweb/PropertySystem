import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { AdminUsersPage } from './AdminUsersPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getAdminUsers: vi.fn(),
  createAdminUser: vi.fn(),
}))

import { getAdminUsers } from '../../api/endpoints'

describe('AdminUsersPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getAdminUsers).mockResolvedValue([
      {
        id: 1,
        name: 'Darren',
        email: 'admin@pmd.local',
        is_admin: true,
        is_active: true,
      },
    ])
  })

  it('provisions logins without implying an ownership-entity grant', async () => {
    renderWithProviders(<AdminUsersPage />)

    expect(await screen.findByText('Darren')).toBeInTheDocument()
    expect(screen.getByText(/admin@pmd.local · admin · active/)).toBeInTheDocument()
    expect(screen.getByText(/Admin is not implicitly granted every ownership entity/)).toBeInTheDocument()
    expect(screen.getByRole('checkbox', { name: 'Platform admin' })).toBeInTheDocument()
  })
})
