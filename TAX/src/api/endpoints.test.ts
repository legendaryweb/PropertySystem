import { beforeEach, describe, expect, it, vi } from 'vitest'
import { apiClient, initCsrf } from './client'
import {
  createTaxLoan,
  decideRuleProposal,
  getEstimate,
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
    patch: vi.fn(),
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

  it('getTaxEntities treats an empty collection as [] not a throw', async () => {
    mockGet.mockResolvedValue({ data: { data: [] } })
    await expect(getTaxEntities()).resolves.toEqual([])
    mockGet.mockResolvedValue({ data: [] })
    await expect(getTaxEntities()).resolves.toEqual([])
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

  it('getEstimate unwraps the year-end estimate', async () => {
    const estimate = { tax_payable_cents: 18000, value_label: 'CALCULATED' }
    mockGet.mockResolvedValue({ data: { data: estimate } })

    await expect(getEstimate('p1')).resolves.toEqual(estimate)
    expect(mockGet).toHaveBeenCalledWith('/tax-profiles/p1/estimate')
  })

  it('createTaxLoan posts principal as a decimal string and rate in basis points', async () => {
    const loan = { id: 'l1', principal: '180000.00', rate_bps: 400 }
    mockPost.mockResolvedValue({ data: { data: loan } })

    const payload = {
      lender_entity_id: 'e1',
      borrower_entity_id: 'e2',
      principal: '180000.00',
      rate_bps: 400,
      accrual_frequency: 'annual',
      payment_frequency: 'annual',
      capitalises_interest: false,
      start_date: '2026-03-01',
    }

    await expect(createTaxLoan(payload)).resolves.toEqual(loan)
    expect(initCsrf).toHaveBeenCalled()
    expect(mockPost).toHaveBeenCalledWith('/tax-loans', payload)
  })
})
