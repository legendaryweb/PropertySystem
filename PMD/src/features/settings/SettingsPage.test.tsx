import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { SettingsPage } from './SettingsPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getOwnershipEntities: vi.fn(),
  getAssumptions: vi.fn(),
  getStrategyRules: vi.fn(),
  createAssumption: vi.fn(),
  createStrategyRule: vi.fn(),
  copyAssumptions: vi.fn(),
}))

import { getAssumptions, getOwnershipEntities, getStrategyRules } from '../../api/endpoints'

describe('SettingsPage', () => {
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
      {
        id: 'e2',
        kind: 'company',
        legal_name: "Buckley's Dynasty",
        registration_number: null,
        tax_number: null,
        tax_entity_id: null,
        tax_profile_id: null,
        grant_level: 'owner',
        created_at: '',
        updated_at: '',
      },
    ])
    vi.mocked(getAssumptions).mockResolvedValue({
      data: [{ id: 'a1', key: 'AVAILABLE_CASH', value: 40000000, effective_from: '2026-01-01' }],
      keys: ['AVAILABLE_CASH', 'VACANCY_RATE'],
    })
    vi.mocked(getStrategyRules).mockResolvedValue({
      data: [],
      keys: ['MINIMUM_NET_CASH_FLOW', 'MAXIMUM_LTV'],
    })
  })

  it('lists catalogue keys from the API rather than inventing rates', async () => {
    renderWithProviders(<SettingsPage />)

    expect(await screen.findByLabelText('Assumption key')).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'AVAILABLE_CASH' })).toBeInTheDocument()
    expect(screen.getByRole('option', { name: 'MINIMUM_NET_CASH_FLOW' })).toBeInTheDocument()
    expect(screen.getByText(/AVAILABLE_CASH = 40000000/)).toBeInTheDocument()
    expect(screen.queryByDisplayValue('12')).not.toBeInTheDocument()
    expect(screen.getByLabelText('Copy assumptions from')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Copy assumptions' })).toBeInTheDocument()
    expect(screen.getByText(/never share an assumption set/)).toBeInTheDocument()
  })
})
