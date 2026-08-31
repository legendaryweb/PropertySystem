import { beforeEach, describe, expect, it, vi } from 'vitest'
import { apiClient, initCsrf } from './client'
import {
  computeScenario,
  copyAssumptions,
  createBond,
  createExpense,
  getBondSchedule,
  getDashboard,
  getOwnershipEntities,
  getPropertyCashFlow,
  login,
  rejectProposedRecord,
  transferOwnership,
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

describe('PMD API endpoints', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('login initialises CSRF before posting credentials', async () => {
    const user = { id: 1, name: 'Darren', email: 'd@pmd.local', is_admin: true, is_active: true }
    mockPost.mockResolvedValue({ data: { user } })

    await expect(login({ email: 'd@pmd.local', password: 'secret' })).resolves.toEqual(user)
    expect(initCsrf).toHaveBeenCalled()
    expect(mockPost).toHaveBeenCalledWith('/auth/login', {
      email: 'd@pmd.local',
      password: 'secret',
    })
  })

  it('getOwnershipEntities unwraps the list envelope', async () => {
    const entities = [{ id: 'e1', legal_name: 'Personal' }]
    mockGet.mockResolvedValue({ data: { data: entities } })

    await expect(getOwnershipEntities()).resolves.toEqual(entities)
    expect(mockGet).toHaveBeenCalledWith('/ownership-entities')
  })

  it('getOwnershipEntities treats an empty collection as [] not a throw', async () => {
    mockGet.mockResolvedValue({ data: { data: [] } })
    await expect(getOwnershipEntities()).resolves.toEqual([])

    mockGet.mockResolvedValue({ data: [] })
    await expect(getOwnershipEntities()).resolves.toEqual([])

    mockGet.mockResolvedValue({ data: { data: null } })
    await expect(getOwnershipEntities()).resolves.toEqual([])
  })

  it('getDashboard requests the nested entity route', async () => {
    mockGet.mockResolvedValue({ data: { data: { portfolio: {} } } })

    await getDashboard('ent-1', '2026-01-01')
    expect(mockGet).toHaveBeenCalledWith('/ownership-entities/ent-1/dashboard', {
      params: { month: '2026-01-01' },
    })
  })

  it('getPropertyCashFlow passes month as a query param', async () => {
    mockGet.mockResolvedValue({ data: { data: { net_cash_flow: '-6813.01' } } })

    await expect(getPropertyCashFlow('p1', '2026-01-01')).resolves.toEqual({
      net_cash_flow: '-6813.01',
    })
    expect(mockGet).toHaveBeenCalledWith('/properties/p1/cash-flow', {
      params: { month: '2026-01-01' },
    })
  })

  it('createExpense posts integer cents, not a tax code', async () => {
    mockPost.mockResolvedValue({ data: { data: { id: 'x1', category: 'levy' } } })

    await createExpense({
      ownership_entity_id: 'e1',
      property_id: 'p1',
      category: 'levy',
      amount_cents: 185_000,
      occurred_on: '2026-01-07',
    })
    expect(mockPost).toHaveBeenCalledWith('/expenses', {
      ownership_entity_id: 'e1',
      property_id: 'p1',
      category: 'levy',
      amount_cents: 185_000,
      occurred_on: '2026-01-07',
    })
    const payload = mockPost.mock.calls[0][1] as Record<string, unknown>
    expect(payload).not.toHaveProperty('code')
  })

  it('createBond posts principal in integer cents', async () => {
    mockPost.mockResolvedValue({ data: { data: { id: 'b1' } } })

    await createBond({
      ownership_entity_id: 'e1',
      original_principal_cents: 120_000_000,
    })
    expect(mockPost).toHaveBeenCalledWith('/bonds', {
      ownership_entity_id: 'e1',
      original_principal_cents: 120_000_000,
    })
  })

  it('computeScenario hits the compute route with the month', async () => {
    mockGet.mockResolvedValue({
      data: { data: { base: { net_cash_flow: '-6813.01' }, modified: { net_cash_flow: '-7013.01' } } },
    })

    await computeScenario('s1', '2026-01-01')
    expect(mockGet).toHaveBeenCalledWith('/scenarios/s1/compute', {
      params: { month: '2026-01-01' },
    })
  })

  it('getBondSchedule returns remaining months from the schedule payload', async () => {
    mockGet.mockResolvedValue({
      data: { data: [], remaining_months: 240, engine_version: '1' },
    })

    await expect(getBondSchedule('b1', '2026-01-31')).resolves.toEqual({
      data: [],
      remaining_months: 240,
      engine_version: '1',
    })
    expect(mockGet).toHaveBeenCalledWith('/bonds/b1/schedule', {
      params: { through: '2026-01-31' },
    })
  })

  it('rejectProposedRecord posts to reject without confirming', async () => {
    mockPost.mockResolvedValue({ data: {} })
    await rejectProposedRecord('pr1')
    expect(mockPost).toHaveBeenCalledWith('/proposed-records/pr1/reject')
  })

  it('copyAssumptions writes new rows onto the destination entity', async () => {
    mockPost.mockResolvedValue({ data: { copied: 4 } })
    await expect(
      copyAssumptions({
        fromOwnershipEntityId: 'e1',
        ownershipEntityId: 'e2',
        effectiveFrom: '2026-03-01',
      }),
    ).resolves.toEqual({ copied: 4 })
    expect(mockPost).toHaveBeenCalledWith('/assumptions/copy', {
      from_ownership_entity_id: 'e1',
      ownership_entity_id: 'e2',
      effective_from: '2026-03-01',
    })
  })

  it('transferOwnership posts the successor email', async () => {
    mockPost.mockResolvedValue({ data: { message: 'Ownership transferred' } })
    await transferOwnership('e1', 'successor@pmd.local')
    expect(mockPost).toHaveBeenCalledWith('/ownership-entities/e1/transfer', {
      email: 'successor@pmd.local',
    })
  })
})
