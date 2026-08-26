import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { ComplexesPage } from './ComplexesPage'
import { renderWithProviders } from '../../test/render'
import { personalEntity } from '../../test/fixtures'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getComplexes: vi.fn(),
  createComplex: vi.fn(),
  createBodyCorporate: vi.fn(),
  createAgm: vi.fn(),
}))

import { getComplexes, getOwnershipEntities } from '../../api/endpoints'

describe('ComplexesPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getOwnershipEntities).mockResolvedValue([personalEntity])
    vi.mocked(getComplexes).mockResolvedValue([
      {
        id: 'c1',
        name: 'Die Hoewes Park Estate',
        suburb: 'Die Hoewes',
        body_corporates: [{ id: 'bc1', name: 'Hoewes BC', managing_agent: 'Pretor' }],
        agm_records: [{ id: 'a1', held_on: '2026-02-12', resolution: 'Special levy of R4,200 approved.' }],
      },
    ])
  })

  it('shows the owned complex with its body corporate and AGM', async () => {
    renderWithProviders(<ComplexesPage />)

    expect(await screen.findByText('Die Hoewes Park Estate')).toBeInTheDocument()
    expect(screen.getByText('Hoewes BC · Pretor')).toBeInTheDocument()
    expect(screen.getByText(/Special levy of R4,200 approved/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Save body corporate' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Save AGM' })).toBeInTheDocument()
    expect(screen.getByText(/PIP remains the market SoR/)).toBeInTheDocument()
  })
})
