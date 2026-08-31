import { apiClient, initCsrf } from './client'
import { unwrapList } from './list'
import type {
  ApiItemResponse,
  ApiListResponse,
  Bond,
  CashFlow,
  Dashboard,
  Expense,
  Lease,
  LoginResponse,
  OwnershipEntity,
  Property,
  User,
} from '../types'

export interface LoginCredentials {
  email: string
  password: string
}

export async function login(credentials: LoginCredentials): Promise<User> {
  await initCsrf()
  const { data } = await apiClient.post<LoginResponse>('/auth/login', credentials)
  return data.user
}

export async function logout(): Promise<void> {
  await apiClient.post('/auth/logout')
}

export async function getUser(): Promise<User> {
  const { data } = await apiClient.get<ApiItemResponse<User>>('/auth/user')
  return data.data
}

export async function getOwnershipEntities(): Promise<OwnershipEntity[]> {
  const { data } = await apiClient.get<ApiListResponse<OwnershipEntity>>('/ownership-entities')
  return unwrapList<OwnershipEntity>(data)
}

export async function createOwnershipEntity(payload: {
  kind: OwnershipEntity['kind']
  legal_name: string
  registration_number?: string
  tax_number?: string
  tax_profile_id?: string
  financial_year_start_month?: number
}): Promise<OwnershipEntity> {
  const { data } = await apiClient.post<ApiItemResponse<OwnershipEntity>>('/ownership-entities', payload)
  return data.data
}

export async function getDashboard(entityId: string, month?: string): Promise<Dashboard> {
  const { data } = await apiClient.get<ApiItemResponse<Dashboard>>(
    `/ownership-entities/${entityId}/dashboard`,
    { params: month ? { month } : undefined },
  )
  return data.data
}

export async function getProperties(entityId: string): Promise<Property[]> {
  const { data } = await apiClient.get<ApiListResponse<Property>>('/properties', {
    params: { ownership_entity_id: entityId },
  })
  return unwrapList<Property>(data)
}

export async function createProperty(payload: Record<string, unknown>): Promise<Property> {
  const { data } = await apiClient.post<ApiItemResponse<Property>>('/properties', payload)
  return data.data
}

export async function getPropertyCashFlow(propertyId: string, month: string): Promise<CashFlow> {
  const { data } = await apiClient.get<ApiItemResponse<CashFlow>>(`/properties/${propertyId}/cash-flow`, {
    params: { month },
  })
  return data.data
}

export async function getBonds(entityId: string): Promise<Bond[]> {
  const { data } = await apiClient.get<ApiListResponse<Bond>>('/bonds', {
    params: { ownership_entity_id: entityId },
  })
  return unwrapList<Bond>(data)
}

export async function getBond(id: string): Promise<Bond> {
  const { data } = await apiClient.get<ApiItemResponse<Bond>>(`/bonds/${id}`)
  return data.data
}

export async function getBondSchedule(bondId: string, through: string): Promise<{
  data: Array<Record<string, string>>
  engine_version: string
  remaining_months: number
}> {
  const { data } = await apiClient.get(`/bonds/${bondId}/schedule`, { params: { through } })
  return data
}

export async function getExpenses(entityId: string): Promise<Expense[]> {
  const { data } = await apiClient.get<ApiListResponse<Expense>>('/expenses', {
    params: { ownership_entity_id: entityId },
  })
  return unwrapList<Expense>(data)
}

export async function createExpense(payload: Record<string, unknown>): Promise<Expense> {
  const { data } = await apiClient.post<ApiItemResponse<Expense>>('/expenses', payload)
  return data.data
}

export async function getLeases(entityId: string): Promise<Lease[]> {
  const { data } = await apiClient.get<ApiListResponse<Lease>>('/leases', {
    params: { ownership_entity_id: entityId },
  })
  return unwrapList<Lease>(data)
}

export async function createLease(payload: Record<string, unknown>): Promise<Lease> {
  const { data } = await apiClient.post<ApiItemResponse<Lease>>('/leases', payload)
  return data.data
}

export async function createBond(payload: Record<string, unknown>): Promise<Bond> {
  const { data } = await apiClient.post<ApiItemResponse<Bond>>('/bonds', payload)
  return data.data
}

export async function getProposedRecords(entityId: string): Promise<Array<Record<string, unknown>>> {
  const { data } = await apiClient.get<ApiListResponse<Record<string, unknown>>>('/proposed-records', {
    params: { ownership_entity_id: entityId },
  })
  return unwrapList<Record<string, unknown>>(data)
}

export async function confirmProposedRecord(id: string): Promise<void> {
  await apiClient.post(`/proposed-records/${id}/confirm`)
}

export async function rejectProposedRecord(id: string): Promise<void> {
  await apiClient.post(`/proposed-records/${id}/reject`)
}

export async function createScenario(payload: Record<string, unknown>): Promise<{ id: string }> {
  const { data } = await apiClient.post<ApiItemResponse<{ id: string }>>('/scenarios', payload)
  return data.data
}

export async function computeScenario(id: string, month: string): Promise<{
  base: CashFlow
  modified: CashFlow
  required_capital: string
  currency: string
}> {
  const { data } = await apiClient.get(`/scenarios/${id}/compute`, { params: { month } })
  return data.data
}

export async function getAdminUsers(): Promise<User[]> {
  const { data } = await apiClient.get<ApiListResponse<User>>('/admin/users')
  return unwrapList<User>(data)
}

export async function createAdminUser(payload: {
  name: string
  email: string
  password: string
  is_admin?: boolean
}): Promise<User> {
  const { data } = await apiClient.post<ApiItemResponse<User>>('/admin/users', payload)
  return data.data
}

export async function createAssumption(payload: Record<string, unknown>): Promise<void> {
  await apiClient.post('/assumptions', payload)
}

export async function copyAssumptions(payload: {
  fromOwnershipEntityId: string
  ownershipEntityId: string
  effectiveFrom: string
}): Promise<{ copied: number }> {
  const { data } = await apiClient.post('/assumptions/copy', {
    from_ownership_entity_id: payload.fromOwnershipEntityId,
    ownership_entity_id: payload.ownershipEntityId,
    effective_from: payload.effectiveFrom,
  })
  return data
}

export async function createStrategyRule(payload: Record<string, unknown>): Promise<void> {
  await apiClient.post('/strategy-rules', payload)
}

export async function getAssumptions(entityId: string): Promise<{
  data: Array<{ id: string; key: string; value: number; effective_from: string }>
  keys: string[]
}> {
  const { data } = await apiClient.get('/assumptions', { params: { ownership_entity_id: entityId } })
  return data
}

export async function getStrategyRules(entityId: string): Promise<{
  data: Array<{ id: string; key: string; threshold: number; watch_band: number; effective_from: string }>
  keys: string[]
}> {
  const { data } = await apiClient.get('/strategy-rules', { params: { ownership_entity_id: entityId } })
  return data
}

export async function issueGrant(
  entityId: string,
  payload: { userId?: number; email?: string; grantLevel: string },
): Promise<void> {
  await apiClient.post(`/ownership-entities/${entityId}/grants`, {
    ...(payload.userId != null ? { user_id: payload.userId } : {}),
    ...(payload.email ? { email: payload.email } : {}),
    grant_level: payload.grantLevel,
  })
}

export async function revokeGrant(entityId: string, userId: number): Promise<void> {
  await apiClient.delete(`/ownership-entities/${entityId}/grants/${userId}`)
}

export async function transferOwnership(entityId: string, email: string): Promise<void> {
  await apiClient.post(`/ownership-entities/${entityId}/transfer`, { email })
}

export async function deleteOwnershipEntity(entityId: string): Promise<void> {
  await apiClient.delete(`/ownership-entities/${entityId}`)
}

export async function createPurchaseCost(
  purchaseId: string,
  payload: Record<string, unknown>,
): Promise<{ id: string; amount: string; kind: string; currency: string }> {
  const { data } = await apiClient.post(`/purchases/${purchaseId}/costs`, payload)
  return data.data
}

export async function createValuation(
  propertyId: string,
  payload: Record<string, unknown>,
): Promise<{ id: string; amount: string; basis: string; currency: string }> {
  const { data } = await apiClient.post(`/properties/${propertyId}/valuations`, payload)
  return data.data
}

export async function createImprovement(payload: Record<string, unknown>): Promise<void> {
  await apiClient.post('/improvements', payload)
}

export async function createBondRateChange(bondId: string, payload: Record<string, unknown>): Promise<Bond> {
  const { data } = await apiClient.post<ApiItemResponse<Bond>>(`/bonds/${bondId}/rate-changes`, payload)
  return data.data
}

export async function createBondMovement(bondId: string, payload: Record<string, unknown>): Promise<void> {
  await apiClient.post(`/bonds/${bondId}/movements`, payload)
}

export async function createBondStatement(
  bondId: string,
  payload: Record<string, unknown>,
): Promise<{ reconciled: boolean; schedule_closing: string }> {
  const { data } = await apiClient.post(`/bonds/${bondId}/statements`, payload)
  return data
}

export async function createLeaseReceipt(leaseId: string, payload: Record<string, unknown>): Promise<void> {
  await apiClient.post(`/leases/${leaseId}/receipts`, payload)
}

export async function createLeaseInvoice(leaseId: string, payload: Record<string, unknown>): Promise<void> {
  await apiClient.post(`/leases/${leaseId}/invoices`, payload)
}

export async function createLeaseVacancy(leaseId: string, payload: Record<string, unknown>): Promise<void> {
  await apiClient.post(`/leases/${leaseId}/vacancies`, payload)
}

export async function createLeaseEscalation(leaseId: string, payload: Record<string, unknown>): Promise<void> {
  await apiClient.post(`/leases/${leaseId}/escalations`, payload)
}

export async function getProperty(id: string): Promise<Property> {
  const { data } = await apiClient.get<ApiItemResponse<Property>>(`/properties/${id}`)
  return data.data
}

export async function getComplexes(entityId: string): Promise<Array<Record<string, unknown>>> {
  const { data } = await apiClient.get<ApiListResponse<Record<string, unknown>>>('/complexes', {
    params: { ownership_entity_id: entityId },
  })
  return unwrapList<Record<string, unknown>>(data)
}

export async function createComplex(payload: Record<string, unknown>): Promise<Record<string, unknown>> {
  const { data } = await apiClient.post('/complexes', payload)
  return data.data
}

export async function createBodyCorporate(complexId: string, payload: Record<string, unknown>): Promise<void> {
  await apiClient.post(`/complexes/${complexId}/body-corporates`, payload)
}

export async function createAgm(complexId: string, payload: Record<string, unknown>): Promise<void> {
  await apiClient.post(`/complexes/${complexId}/agms`, payload)
}

export async function getDocuments(entityId: string): Promise<Array<Record<string, unknown>>> {
  const { data } = await apiClient.get<ApiListResponse<Record<string, unknown>>>('/documents', {
    params: { ownership_entity_id: entityId },
  })
  return unwrapList<Record<string, unknown>>(data)
}

export async function uploadDocument(
  entityId: string,
  file: File,
  kind?: string,
  propertyId?: string,
): Promise<Record<string, unknown>> {
  const form = new FormData()
  form.append('ownership_entity_id', entityId)
  form.append('file', file)
  if (kind) form.append('kind', kind)
  if (propertyId) form.append('property_id', propertyId)
  const { data } = await apiClient.post('/documents', form)
  return data.data
}

export async function getParties(entityId: string): Promise<{
  persons: Array<{ id: string; name: string; role: string | null }>
  organisations: Array<{ id: string; name: string; kind: string | null }>
}> {
  const { data } = await apiClient.get(`/parties`, { params: { ownership_entity_id: entityId } })
  return data.data
}

export async function createPerson(payload: Record<string, unknown>): Promise<void> {
  await apiClient.post('/persons', payload)
}

export async function createOrganisation(payload: Record<string, unknown>): Promise<void> {
  await apiClient.post('/organisations', payload)
}

export async function getPeriods(propertyId: string): Promise<Array<Record<string, unknown>>> {
  const { data } = await apiClient.get(`/properties/${propertyId}/periods`)
  return unwrapList<Record<string, unknown>>(data)
}

export async function getMaintenanceEvents(entityId: string): Promise<Array<Record<string, unknown>>> {
  const { data } = await apiClient.get('/maintenance-events', {
    params: { ownership_entity_id: entityId },
  })
  return unwrapList<Record<string, unknown>>(data)
}

export async function createMaintenanceEvent(payload: Record<string, unknown>): Promise<void> {
  await apiClient.post('/maintenance-events', payload)
}

export async function createOtherIncome(payload: Record<string, unknown>): Promise<void> {
  await apiClient.post('/other-incomes', payload)
}

export async function createLeaseWriteOff(leaseId: string, payload: Record<string, unknown>): Promise<void> {
  await apiClient.post(`/leases/${leaseId}/write-offs`, payload)
}

export async function createDepositInterest(leaseId: string, payload: Record<string, unknown>): Promise<void> {
  await apiClient.post(`/leases/${leaseId}/deposit-interest`, payload)
}

export async function getPropertyYear(propertyId: string, year: number): Promise<Record<string, unknown>> {
  const { data } = await apiClient.get(`/properties/${propertyId}/year`, { params: { year } })
  return data.data
}

export async function getTimeline(entityId: string): Promise<Array<Record<string, unknown>>> {
  const { data } = await apiClient.get('/timeline', {
    params: { ownership_entity_id: entityId },
  })
  return unwrapList<Record<string, unknown>>(data)
}

export async function updateOwnershipEntity(
  id: string,
  payload: Record<string, unknown>,
): Promise<OwnershipEntity> {
  const { data } = await apiClient.patch<ApiItemResponse<OwnershipEntity>>(`/ownership-entities/${id}`, payload)
  return data.data
}

export async function createPropertyFromPip(payload: Record<string, unknown>): Promise<Property> {
  const { data } = await apiClient.post<ApiItemResponse<Property>>('/properties/from-pip', payload)
  return data.data
}

export async function getPortfolio(
  entityId: string,
  month: string,
  entityIds?: string[],
): Promise<Record<string, unknown>> {
  const { data } = await apiClient.get(`/ownership-entities/${entityId}/portfolio`, {
    params: {
      month,
      ...(entityIds && entityIds.length > 0 ? { entities: entityIds.join(',') } : {}),
    },
  })
  return data.data
}

export async function getScenarios(entityId: string): Promise<Array<{
  id: string
  name: string
  property_id: string | null
  modifications: unknown
}>> {
  const { data } = await apiClient.get(`/scenarios`, {
    params: { ownership_entity_id: entityId },
  })
  return unwrapList(data)
}

export async function compareScenarios(
  leftId: string,
  rightId: string,
  month: string,
): Promise<{
  comparable: boolean
  month: string
  base: CashFlow
  left: { id: string; name: string; modified: CashFlow; required_capital: string }
  right: { id: string; name: string; modified: CashFlow; required_capital: string }
  currency: string
}> {
  const { data } = await apiClient.get(`/scenarios/${leftId}/compare/${rightId}`, { params: { month } })
  return data.data
}

export async function getOtherIncomes(entityId: string): Promise<Array<Record<string, unknown>>> {
  const { data } = await apiClient.get('/other-incomes', {
    params: { ownership_entity_id: entityId },
  })
  return unwrapList<Record<string, unknown>>(data)
}

export async function confirmExpense(id: string): Promise<Expense> {
  const { data } = await apiClient.post<ApiItemResponse<Expense>>(`/expenses/${id}/confirm`)
  return data.data
}
