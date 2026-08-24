import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MoneyPage } from './MoneyPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getTaxProfiles: vi.fn(),
  getLineCodes: vi.fn(),
  getTaxLineItems: vi.fn(),
  createTaxLineItem: vi.fn(),
  confirmTaxLineItem: vi.fn(),
  rejectTaxLineItem: vi.fn(),
  updateTaxLineItem: vi.fn(),
}))

import { createTaxLineItem, getLineCodes, getTaxLineItems, getTaxProfiles } from '../../api/endpoints'

const profile = {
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

const codes = [
  {
    code: 'EMPLOYMENT',
    direction: 'inflow',
    deductible: false,
    category: 'income',
    itr12_section: 'irp5',
    label: 'Income received (IRP5 / IT3(a))',
    profile_types: ['personal'],
  },
  {
    code: 'INTEREST',
    direction: 'inflow',
    deductible: false,
    category: 'income',
    itr12_section: 'investment',
    label: 'Local interest',
    profile_types: ['personal', 'business', 'trust'],
  },
]

describe('MoneyPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getTaxProfiles).mockResolvedValue([profile] as never)
    vi.mocked(getLineCodes).mockResolvedValue(codes as never)
    vi.mocked(getTaxLineItems).mockResolvedValue([])
    vi.mocked(createTaxLineItem).mockResolvedValue({ id: 'l1' } as never)
  })

  it('shows ITR12 expected fields instead of a code dropdown', async () => {
    renderWithProviders(<MoneyPage />)

    expect(await screen.findByText('Employee’s tax certificate (IRP5 / IT3(a))')).toBeInTheDocument()
    expect(screen.getByLabelText('Income received (IRP5 / IT3(a))')).toBeInTheDocument()
    expect(screen.getByLabelText('Local interest')).toBeInTheDocument()
    expect(screen.queryByLabelText('Code')).not.toBeInTheDocument()
    expect(screen.queryByRole('option', { name: /Employment/ })).not.toBeInTheDocument()
  })

  it('shows a field explainer when hovering an ITR12 amount', async () => {
    const user = userEvent.setup()
    renderWithProviders(<MoneyPage />)

    await screen.findByLabelText('Income received (IRP5 / IT3(a))')
    expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()
    await user.hover(screen.getByLabelText('Income received (IRP5 / IT3(a))'))
    expect(screen.getByRole('tooltip')).toHaveTextContent(
      'Year total from the IRP5 or IT3(a) your employer (or fund) issued — income received, not each payslip. If you have more than one certificate, add each one as its own amount.',
    )
  })

  it('saves a filled IRP5 amount against the tax year end', async () => {
    const user = userEvent.setup()
    renderWithProviders(<MoneyPage />)

    await screen.findByLabelText('Income received (IRP5 / IT3(a))')
    await user.type(screen.getByLabelText('Income received (IRP5 / IT3(a))'), '500000')
    await user.click(screen.getAllByRole('button', { name: 'Save section for review' })[0]!)

    expect(vi.mocked(createTaxLineItem).mock.calls[0]?.[0]).toEqual({
      tax_profile_id: 'p1',
      code: 'EMPLOYMENT',
      amount_cents: 50_000_000,
      occurred_on: '2027-02-28',
      supplier: undefined,
      property_label: undefined,
    })
  })
})
