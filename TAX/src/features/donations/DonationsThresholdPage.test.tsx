import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import { DonationsThresholdPage, exemptionTotalUsed } from './DonationsThresholdPage'
import { renderWithProviders } from '../../test/render'
import type { TaxHealthFigure } from '../../types'

vi.mock('../../api/endpoints', () => ({
  getTaxProfiles: vi.fn(),
  getTaxHealth: vi.fn(),
}))

import { getTaxHealth, getTaxProfiles } from '../../api/endpoints'

const personalProfile = {
  id: 'p1',
  tax_entity_id: 'e1',
  tax_year_id: 'y1',
  start_date: '2026-03-01',
  end_date: '2027-02-28',
  is_open: true,
  entity: { id: 'e1', name: 'Darren Buckley', type: 'personal' },
  tax_year: { id: 'y1', label: '2026/27', start_date: '2026-03-01', end_date: '2027-02-28' },
  created_at: '',
  updated_at: '',
}

function figure(
  key: string,
  extras: Partial<TaxHealthFigure> = {},
): TaxHealthFigure {
  return {
    key,
    label: 'CALCULATED',
    cents: null,
    text: null,
    wording: null,
    ...extras,
  }
}

describe('exemptionTotalUsed', () => {
  it('combines annual exemption and remaining available into total / used', () => {
    expect(
      exemptionTotalUsed([
        figure('annual_donations_exemption', { cents: 10_000_000 }),
        figure('donations_exemption_available', { cents: 7_500_000 }),
      ]),
    ).toEqual({ totalCents: 10_000_000, usedCents: 2_500_000, label: 'CALCULATED' })
  })

  it('returns null when neither exemption figure is present', () => {
    expect(exemptionTotalUsed([figure('taxable_donation', { cents: 0 })])).toBeNull()
  })
})

describe('DonationsThresholdPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getTaxProfiles).mockResolvedValue([personalProfile] as never)
    vi.mocked(getTaxHealth).mockResolvedValue({
      profile_type: 'personal',
      tax_year: '2026/27',
      as_of: '2027-02-28',
      figures: [
        figure('annual_donations_exemption', { cents: 10_000_000 }),
        figure('donations_exemption_available', { cents: 10_000_000 }),
        figure('taxable_donation', { cents: 0 }),
        figure('section_7c_deemed_donation', { cents: 0 }),
        figure('donations_exemption_utilisation', { text: 'GREEN', wording: '0% utilised' }),
      ],
      warnings: [],
    })
  })

  it('shows one total / used exemption block instead of two separate cards', async () => {
    renderWithProviders(<DonationsThresholdPage />)

    expect(await screen.findByText('Donations exemption')).toBeInTheDocument()
    expect(screen.getByText('Total / used')).toBeInTheDocument()
    expect(
      screen.getByText((content) => /R\s*100\s*000,00/.test(content.replace(/\u00a0/g, ' '))),
    ).toBeInTheDocument()

    expect(screen.queryByText('Annual donations exemption')).not.toBeInTheDocument()
    expect(screen.queryByText('Donations exemption available')).not.toBeInTheDocument()
    expect(screen.queryByText('Exemption available')).not.toBeInTheDocument()

    expect(screen.getByText('Section 7C deemed donation')).toBeInTheDocument()
    expect(screen.getByText('Taxable donation')).toBeInTheDocument()
    expect(screen.getByText('Exemption utilisation')).toBeInTheDocument()
  })
})
