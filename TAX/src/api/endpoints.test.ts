import { beforeEach, describe, expect, it, vi } from 'vitest'
import { apiClient, initCsrf } from './client'
import {
  decideRuleProposal,
  getLoanForecast,
  getRuleProposals,
  getTaxEntities,
  getTaxHealth,
  login,
  runScenario,
} from './endpoints'

vi.mock('./client', () => ({
  initCsrf: vi.fn().mockResolvedValue(undefined),
  apiClient: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

const mockGet = apiClient.get as ReturnType<typeof vi.fn>
const mockPost = apiClient.post as ReturnType<typeof vi.fn>

describe('TAX API endpoints', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('getTaxEntities returns the data payload from /tax-entities', async () => {
    const entities = [{ id: 'e1', name: 'Darren Buckley', type: 'personal' }]
    mockGet.mockResolvedValue({ data: { data: entities } })

    await expect(getTaxEntities()).resolves.toEqual(entities)
    expect(mockGet).toHaveBeenCalledWith('/tax-entities')
  })

  it('getTaxHealth requests the nested profile route and unwraps data', async () => {
    const summary = { profile_type: 'personal', tax_year: '2026/27', figures: [], warnings: [] }
    mockGet.mockResolvedValue({ data: { data: summary } })

    await expect(getTaxHealth('p1')).resolves.toEqual(summary)
    expect(mockGet).toHaveBeenCalledWith('/tax-profiles/p1/tax-health')
  })

  it('getLoanForecast passes end_date as a query param when provided', async () => {
    const forecast = { segments: [], final_balance_cents: 0, total_interest_cents: 0 }
    mockGet.mockResolvedValue({ data: { data: forecast } })

    await getLoanForecast('l1', '2027-02-28')
    expect(mockGet).toHaveBeenCalledWith('/tax-loans/l1/forecast', {
      params: { end_date: '2027-02-28' },
    })
  })

  it('getRuleProposals filters by status when provided', async () => {
    mockGet.mockResolvedValue({ data: { data: [] } })

    await getRuleProposals('PENDING_REVIEW')
    expect(mockGet).toHaveBeenCalledWith('/rules/proposals', {
      params: { status: 'PENDING_REVIEW' },
    })
  })

  it('login initialises CSRF before posting credentials', async () => {
    const user = { id: 1, name: 'Darren', email: 'd@example.com', is_admin: true, is_active: true }
    mockPost.mockResolvedValue({ data: { user } })

    await expect(login({ email: 'd@example.com', password: 'secret' })).resolves.toEqual(user)
    expect(initCsrf).toHaveBeenCalled()
    expect(mockPost).toHaveBeenCalledWith('/auth/login', {
      email: 'd@example.com',
      password: 'secret',
    })
  })

  it('runScenario posts the scenario payload and returns the response', async () => {
    const response = { assumptions: '…', scenarios: [] }
    mockPost.mockResolvedValue({ data: { data: response } })

    const payload = {
      principal: '180000.00',
      contractual_rate_bps: 400,
      user_defined_rate_bps: 900,
      from: '2026-03-01',
      to: '2027-02-28',
      as_of: '2026-03-01',
      tax_year: '2026/27',
      age_band: 'under_65' as const,
      borrower_type: 'company' as const,
    }

    await expect(runScenario(payload)).resolves.toEqual(response)
    expect(mockPost).toHaveBeenCalledWith('/calculations/scenario', payload)
  })

  it('decideRuleProposal posts the decision to the proposal endpoint', async () => {
    const proposal = { id: 'rp1', status: 'APPROVED' }
    mockPost.mockResolvedValue({ data: { data: proposal } })

    await decideRuleProposal('rp1', 'approve')
    expect(initCsrf).toHaveBeenCalled()
    expect(mockPost).toHaveBeenCalledWith('/rules/proposals/rp1/decision', { decision: 'approve' })
  })
})
