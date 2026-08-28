import { describe, expect, it, vi, beforeEach } from 'vitest'
import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { SlipsPage } from './SlipsPage'
import { renderWithProviders } from '../../test/render'

vi.mock('../../api/endpoints', () => ({
  getTaxProfiles: vi.fn(),
  getTaxDocuments: vi.fn(),
  uploadTaxDocument: vi.fn(),
  updateTaxDocument: vi.fn(),
  confirmTaxDocument: vi.fn(),
}))

import {
  confirmTaxDocument,
  getTaxDocuments,
  getTaxProfiles,
  updateTaxDocument,
  uploadTaxDocument,
} from '../../api/endpoints'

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

const clicksSlip = {
  id: 'd1',
  tax_profile_id: 'p1',
  original_filename: 'Clicks-Centurion.jpg',
  mime: 'image/jpeg',
  byte_size: 20,
  checksum_sha256: 'abc',
  kind: 'medical',
  supplier: 'Clicks',
  occurred_on: null,
  property_label: null,
  review_status: 'needs_review',
  printed_total_cents: null,
  calculated_total_cents: 0,
  gaps: ['missing_date', 'missing_items'],
  ocr_text: null,
  items: [],
  created_at: '',
  updated_at: '',
  confirmed_at: null,
}

describe('SlipsPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vi.mocked(getTaxProfiles).mockResolvedValue([profile] as never)
    vi.mocked(getTaxDocuments).mockResolvedValue([])
    vi.mocked(uploadTaxDocument).mockResolvedValue(clicksSlip as never)
    vi.mocked(updateTaxDocument).mockResolvedValue(clicksSlip as never)
    vi.mocked(confirmTaxDocument).mockResolvedValue({ ...clicksSlip, review_status: 'confirmed' } as never)
  })

  it('uploads every chosen file', async () => {
    const user = userEvent.setup()
    renderWithProviders(<SlipsPage />)

    const input = await screen.findByLabelText('Choose slip files')
    const one = new File(['a'], 'Clicks.jpg', { type: 'image/jpeg' })
    const two = new File(['b'], 'Chamberlains.pdf', { type: 'application/pdf' })
    await user.upload(input, [one, two])

    expect(vi.mocked(uploadTaxDocument)).toHaveBeenCalledTimes(2)
    expect(vi.mocked(uploadTaxDocument).mock.calls[0]?.[1]).toBe(one)
    expect(vi.mocked(uploadTaxDocument).mock.calls[1]?.[1]).toBe(two)
  })

  it('shows the first unconfirmed slip for manual correction', async () => {
    vi.mocked(getTaxDocuments).mockResolvedValue([clicksSlip] as never)
    renderWithProviders(<SlipsPage />)

    expect(await screen.findByText(/The date is missing/)).toBeInTheDocument()
    expect(screen.getByLabelText('Shop / supplier')).toHaveValue('Clicks')
    expect(screen.getByRole('button', { name: 'Confirm this slip' })).toBeInTheDocument()
  })

  it('shows the text read from the photo', async () => {
    vi.mocked(getTaxDocuments).mockResolvedValue([
      { ...clicksSlip, ocr_text: "Clicks\nPanado 45.99" },
    ] as never)
    renderWithProviders(<SlipsPage />)

    expect(await screen.findByText('What was read from the photo')).toBeInTheDocument()
    expect(screen.getByText(/Panado 45.99/)).toBeInTheDocument()
  })
})
