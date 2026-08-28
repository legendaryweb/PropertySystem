import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { DocumentsPage } from './DocumentsPage'
import { renderWithProviders } from '../../test/render'
import { personalEntity, laRaigne } from '../../test/fixtures'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getDocuments: vi.fn(),
  getProperties: vi.fn(),
  uploadDocument: vi.fn(),
}))

import { getDocuments, getOwnershipEntities, getProperties } from '../../api/endpoints'

describe('DocumentsPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getOwnershipEntities).mockResolvedValue([personalEntity])
    vi.mocked(getProperties).mockResolvedValue([laRaigne])
    vi.mocked(getDocuments).mockResolvedValue([
      {
        id: 'd1',
        original_filename: 'levy-jan-2026.pdf',
        checksum: 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
      },
    ])
  })

  it('lists stored files with the checksum of the file bytes', async () => {
    renderWithProviders(<DocumentsPage />)

    expect(await screen.findByText('levy-jan-2026.pdf')).toBeInTheDocument()
    expect(
      screen.getByText('aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'),
    ).toBeInTheDocument()
    expect(screen.getByText(/checksum is of the file bytes/)).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Levy statement' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Special-levy resolution' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Municipal bill' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'Bond statement' })).toBeInTheDocument()
    expect(screen.getByLabelText('Document property')).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'La Raigne 12' })).toBeInTheDocument()
  })
})
