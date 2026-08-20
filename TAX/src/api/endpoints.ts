import { apiClient, initCsrf } from './client'
import type {
  ApiItemResponse,
  ApiListResponse,
  LoanForecast,
  LoginResponse,
  ProfileGrant,
  RuleProposal,
  ScenarioResponse,
  TaxEntity,
  TaxEntityRelationship,
  TaxHealthSummary,
  TaxLoan,
  TaxProfile,
  TaxYear,
  User,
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
  return data.data
}

export async function getTaxEntity(id: string): Promise<TaxEntity> {
  const { data } = await apiClient.get<ApiItemResponse<TaxEntity>>(`/tax-entities/${id}`)
  return data.data
}

export async function getTaxEntityRelationships(id: string): Promise<TaxEntityRelationship[]> {
  const { data } = await apiClient.get<ApiListResponse<TaxEntityRelationship>>(
    `/tax-entities/${id}/relationships`,
  )
  return data.data
}

// Tax years
export async function getTaxYears(): Promise<TaxYear[]> {
  const { data } = await apiClient.get<ApiListResponse<TaxYear>>('/tax-years')
  return data.data
}

// Tax profiles
export async function getTaxProfiles(): Promise<TaxProfile[]> {
  const { data } = await apiClient.get<ApiListResponse<TaxProfile>>('/tax-profiles')
  return data.data
}

export async function getTaxProfile(id: string): Promise<TaxProfile> {
  const { data } = await apiClient.get<ApiItemResponse<TaxProfile>>(`/tax-profiles/${id}`)
  return data.data
}

export async function getProfileGrants(id: string): Promise<ProfileGrant[]> {
  const { data } = await apiClient.get<ApiListResponse<ProfileGrant>>(
    `/tax-profiles/${id}/grants`,
  )
  return data.data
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
  return data.data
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
  return data.data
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
