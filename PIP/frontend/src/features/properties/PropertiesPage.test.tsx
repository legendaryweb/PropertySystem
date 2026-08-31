import { render, screen } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { MemoryRouter } from 'react-router-dom'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { PropertiesPage } from './PropertiesPage'
import { getProperties } from '../../api/endpoints'
import type { Property } from '../../types'

vi.mock('../../api/endpoints', () => ({
  getProperties: vi.fn(),
}))

const getPropertiesMock = vi.mocked(getProperties)

function renderPage() {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { retry: false } },
  })
  return render(
    <QueryClientProvider client={queryClient}>
      <MemoryRouter>
        <PropertiesPage />
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

const property: Property = {
  id: 1,
  address: '12 Lighthouse Crescent',
  latitude: null,
  longitude: null,
  bedrooms: 2,
  bathrooms: 1,
  listing_price: 1_250_000,
  monthly_levies: null,
  monthly_rates: null,
  description: 'Sunny two-bedroom unit',
  metadata: null,
  created_at: '2026-01-01T00:00:00Z',
  updated_at: '2026-01-01T00:00:00Z',
}

describe('PropertiesPage', () => {
  beforeEach(() => {
    getPropertiesMock.mockReset()
  })

  it('renders the list of properties', async () => {
    getPropertiesMock.mockResolvedValue([property])
    renderPage()

    expect(await screen.findByText('12 Lighthouse Crescent')).toBeInTheDocument()
  })

  it('renders an empty state when there are no properties', async () => {
    getPropertiesMock.mockResolvedValue([])
    renderPage()

    expect(await screen.findByText('No properties yet')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Properties' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Add a property' })).toHaveAttribute('href', '/ingest')
    expect(screen.queryByText('Failed to load properties.')).not.toBeInTheDocument()
  })
})
