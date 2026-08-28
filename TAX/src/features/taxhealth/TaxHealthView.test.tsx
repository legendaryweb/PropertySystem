import { describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import { TaxHealthView } from './TaxHealthView'
import type { TaxHealthSummary } from '../../types'

describe('TaxHealthView', () => {
  it('renders the profile metadata', () => {
    const summary: TaxHealthSummary = {
      profile_type: 'personal',
      tax_year: '2026/27',
      as_of: '2026-03-01',
      figures: [],
      warnings: [],
    }

    render(<TaxHealthView summary={summary} />)

    expect(screen.getByText('personal')).toBeInTheDocument()
    expect(screen.getByText('Tax year 2026/27')).toBeInTheDocument()
    expect(screen.getByText('As of 2026-03-01')).toBeInTheDocument()
  })

  it('formats integer cents into currency and shows each value label', () => {
    const summary: TaxHealthSummary = {
      profile_type: 'personal',
      tax_year: '2026/27',
      as_of: '2026-03-01',
      figures: [
        {
          key: 'section_7c_deemed_donation',
          label: 'REQUIRES REVIEW',
          cents: 6750,
          text: null,
          wording: 'Approximately R6,750.00',
        },
        {
          key: 'donations_exemption_utilisation',
          label: 'WARNING',
          cents: null,
          text: 'ORANGE',
          wording: 'Current 86% vs configured 85%',
        },
      ],
      warnings: [{ message: 'Projected amount may exceed the exemption.', label: 'WARNING' }],
    }

    render(<TaxHealthView summary={summary} />)

    expect(screen.getByText('Section 7C deemed donation')).toBeInTheDocument()
    expect(screen.getByText('REQUIRES REVIEW')).toBeInTheDocument()
    expect(screen.getByText('Approximately R6,750.00')).toBeInTheDocument()
    expect(screen.getByText('ORANGE')).toBeInTheDocument()
    expect(screen.getByText('Projected amount may exceed the exemption.')).toBeInTheDocument()
  })

  it('shows an empty message when there are no figures', () => {
    render(
      <TaxHealthView
        summary={{ profile_type: 'trust', tax_year: '2026/27', as_of: 'now', figures: [], warnings: [] }}
      />,
    )

    expect(
      screen.getByText('No tax-health figures are available for this profile.'),
    ).toBeInTheDocument()
  })
})
