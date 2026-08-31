import { apiClient, initCsrf } from './client'
import { unwrapList } from './list'
import type {
  ApiItemResponse,
  ApiListResponse,
  LineCode,
  LoanForecast,
  LoginResponse,
  ProfileGrant,
  RuleProposal,
  ScenarioResponse,
  TaxDocument,
  TaxEntity,
  TaxEntityRelationship,
  TaxHealthSummary,
  TaxLineItem,
  TaxLoan,
  TaxLoanMovement,
  TaxProfile,
  TaxYear,
  User,
  YearEndEstimate,
  YearEndPack,
} from '../types'

export interface LoginCredentials {
  email: string
  password: string
}

// Auth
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

// Tax entities
export async function getTaxEntities(): Promise<TaxEntity[]> {
  const { data } = await apiClient.get<ApiListResponse<TaxEntity>>('/tax-entities')
  return unwrapList<TaxEntity>(data)
}

export async function getTaxEntity(id: string): Promise<TaxEntity> {
  const { data } = await apiClient.get<ApiItemResponse<TaxEntity>>(`/tax-entities/${id}`)
  return data.data
}

export async function getTaxEntityRelationships(id: string): Promise<TaxEntityRelationship[]> {
  const { data } = await apiClient.get<ApiListResponse<TaxEntityRelationship>>(
    `/tax-entities/${id}/relationships`,
  )
  return unwrapList<TaxEntityRelationship>(data)
}

// Tax years
export async function getTaxYears(): Promise<TaxYear[]> {
  const { data } = await apiClient.get<ApiListResponse<TaxYear>>('/tax-years')
  return unwrapList<TaxYear>(data)
}

// Tax profiles
export async function getTaxProfiles(): Promise<TaxProfile[]> {
  const { data } = await apiClient.get<ApiListResponse<TaxProfile>>('/tax-profiles')
  return unwrapList<TaxProfile>(data)
}

export async function getTaxProfile(id: string): Promise<TaxProfile> {
  const { data } = await apiClient.get<ApiItemResponse<TaxProfile>>(`/tax-profiles/${id}`)
  return data.data
}

export async function getProfileGrants(id: string): Promise<ProfileGrant[]> {
  const { data } = await apiClient.get<ApiListResponse<ProfileGrant>>(
    `/tax-profiles/${id}/grants`,
  )
  return unwrapList<ProfileGrant>(data)
}

export async function getTaxHealth(id: string): Promise<TaxHealthSummary> {
  const { data } = await apiClient.get<ApiItemResponse<TaxHealthSummary>>(
    `/tax-profiles/${id}/tax-health`,
  )
  return data.data
}

// Tax loans
export async function getTaxLoans(): Promise<TaxLoan[]> {
  const { data } = await apiClient.get<ApiListResponse<TaxLoan>>('/tax-loans')
  return unwrapList<TaxLoan>(data)
}

export async function getTaxLoan(id: string): Promise<TaxLoan> {
  const { data } = await apiClient.get<ApiItemResponse<TaxLoan>>(`/tax-loans/${id}`)
  return data.data
}

export async function getLoanForecast(id: string, endDate?: string): Promise<LoanForecast> {
  const { data } = await apiClient.get<ApiItemResponse<LoanForecast>>(`/tax-loans/${id}/forecast`, {
    params: endDate ? { end_date: endDate } : undefined,
  })
  return data.data
}

// Rule proposals (admin listing/decision)
export async function getRuleProposals(status?: string): Promise<RuleProposal[]> {
  const { data } = await apiClient.get<ApiListResponse<RuleProposal>>('/rules/proposals', {
    params: status ? { status } : undefined,
  })
  return unwrapList<RuleProposal>(data)
}

export async function decideRuleProposal(
  id: string,
  decision: 'approve' | 'reject',
): Promise<RuleProposal> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<RuleProposal>>(
    `/rules/proposals/${id}/decision`,
    { decision },
  )
  return data.data
}

// Scenario calculator
export interface ScenarioPayload {
  principal: string
  contractual_rate_bps: number
  user_defined_rate_bps: number
  from: string
  to: string
  as_of: string
  tax_year: string
  age_band: 'under_65' | '65_and_over'
  employment_income?: string
  other_taxable_income?: string
  donations_already_using_exemption?: string
  connected_person?: boolean | null
  borrower_type: 'company' | 'trust'
}

export async function runScenario(payload: ScenarioPayload): Promise<ScenarioResponse> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<ScenarioResponse>>(
    '/calculations/scenario',
    payload,
  )
  return data.data
}

export async function createTaxEntity(
  payload: Partial<TaxEntity> & { type: string; name: string },
): Promise<TaxEntity> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<TaxEntity>>('/tax-entities', payload)
  return data.data
}

export async function updateTaxEntity(id: string, payload: Partial<TaxEntity>): Promise<TaxEntity> {
  await initCsrf()
  const { data } = await apiClient.patch<ApiItemResponse<TaxEntity>>(`/tax-entities/${id}`, payload)
  return data.data
}

export async function createTaxProfile(payload: {
  tax_entity_id: string
  tax_year_id: string
  is_open?: boolean
}): Promise<TaxProfile> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<TaxProfile>>('/tax-profiles', payload)
  return data.data
}

export async function createProfileGrant(
  profileId: string,
  payload: { user_id: number; grant_level: string },
): Promise<ProfileGrant> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<ProfileGrant>>(
    `/tax-profiles/${profileId}/grants`,
    payload,
  )
  return data.data
}

export async function getEstimate(profileId: string): Promise<YearEndEstimate> {
  const { data } = await apiClient.get<ApiItemResponse<YearEndEstimate>>(
    `/tax-profiles/${profileId}/estimate`,
  )
  return data.data
}

export async function getYearEndPack(profileId: string): Promise<YearEndPack> {
  const { data } = await apiClient.get<ApiItemResponse<YearEndPack>>(
    `/tax-profiles/${profileId}/year-end-pack`,
  )
  return data.data
}

export async function getLineCodes(): Promise<LineCode[]> {
  const { data } = await apiClient.get<ApiListResponse<LineCode>>('/tax-line-codes')
  return unwrapList<LineCode>(data)
}

export async function getTaxDocuments(profileId?: string): Promise<TaxDocument[]> {
  const { data } = await apiClient.get<ApiListResponse<TaxDocument>>('/tax-documents', {
    params: profileId ? { tax_profile_id: profileId } : undefined,
  })
  return unwrapList<TaxDocument>(data)
}

export async function uploadTaxDocument(profileId: string, file: File): Promise<TaxDocument> {
  await initCsrf()
  const body = new FormData()
  body.append('tax_profile_id', profileId)
  body.append('file', file)
  const { data } = await apiClient.post<ApiItemResponse<TaxDocument>>('/tax-documents', body)
  return data.data
}

export async function extractTaxDocument(id: string): Promise<TaxDocument> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<TaxDocument>>(`/tax-documents/${id}/extract`)
  return data.data
}

export async function updateTaxDocument(
  id: string,
  payload: {
    kind?: TaxDocument['kind']
    supplier?: string | null
    occurred_on?: string | null
    property_label?: string | null
    items?: Array<{
      description: string
      quantity?: number
      line_total_cents?: number | null
      catalogue_key?: string | null
      treatment?: NonNullable<TaxDocument['items']>[number]['treatment']
      taxable?: boolean | null
      tax_line_code?: string | null
    }>
  },
): Promise<TaxDocument> {
  await initCsrf()
  const { data } = await apiClient.patch<ApiItemResponse<TaxDocument>>(`/tax-documents/${id}`, payload)
  return data.data
}

export async function confirmTaxDocument(id: string): Promise<TaxDocument> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<TaxDocument>>(`/tax-documents/${id}/confirm`)
  return data.data
}

export async function getTaxLineItems(profileId?: string, status?: string): Promise<TaxLineItem[]> {
  const { data } = await apiClient.get<ApiListResponse<TaxLineItem>>('/tax-line-items', {
    params: {
      ...(profileId ? { tax_profile_id: profileId } : {}),
      ...(status ? { status } : {}),
    },
  })
  return unwrapList<TaxLineItem>(data)
}

export async function createTaxLineItem(payload: {
  tax_profile_id: string
  code: string
  amount_cents: number
  occurred_on: string
  supplier?: string
  property_label?: string
}): Promise<TaxLineItem> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<TaxLineItem>>('/tax-line-items', payload)
  return data.data
}

export async function updateTaxLineItem(
  id: string,
  payload: Partial<Pick<TaxLineItem, 'code' | 'amount_cents' | 'occurred_on' | 'supplier' | 'property_label'>>,
): Promise<TaxLineItem> {
  await initCsrf()
  const { data } = await apiClient.patch<ApiItemResponse<TaxLineItem>>(`/tax-line-items/${id}`, payload)
  return data.data
}

export async function confirmTaxLineItem(id: string): Promise<TaxLineItem> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<TaxLineItem>>(`/tax-line-items/${id}/confirm`)
  return data.data
}

export async function rejectTaxLineItem(id: string): Promise<TaxLineItem> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<TaxLineItem>>(`/tax-line-items/${id}/reject`)
  return data.data
}

export async function createTaxLoan(payload: {
  lender_entity_id: string
  borrower_entity_id: string
  principal: string
  rate_bps: number
  accrual_frequency: string
  payment_frequency: string
  capitalises_interest: boolean
  start_date: string
  maturity?: string | null
  notes?: string | null
}): Promise<TaxLoan> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<TaxLoan>>('/tax-loans', payload)
  return data.data
}

export async function updateTaxLoan(
  id: string,
  payload: { rate_bps?: number; notes?: string | null },
): Promise<TaxLoan> {
  await initCsrf()
  const { data } = await apiClient.patch<ApiItemResponse<TaxLoan>>(`/tax-loans/${id}`, payload)
  return data.data
}

export async function createLoanMovement(
  loanId: string,
  payload: { type: 'advance' | 'repayment'; amount_cents: number; occurred_on: string; note?: string },
): Promise<TaxLoanMovement> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<TaxLoanMovement>>(
    `/tax-loans/${loanId}/movements`,
    payload,
  )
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
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<User>>('/admin/users', payload)
  return data.data
}

export async function updateAdminUser(id: number, payload: Partial<User>): Promise<User> {
  await initCsrf()
  const { data } = await apiClient.patch<ApiItemResponse<User>>(`/admin/users/${id}`, payload)
  return data.data
}

export async function resetAdminUserPassword(id: number, password: string): Promise<void> {
  await initCsrf()
  await apiClient.post(`/admin/users/${id}/reset-password`, { password })
}
