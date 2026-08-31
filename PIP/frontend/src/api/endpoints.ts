import { apiClient, initCsrf } from './client'
import { unwrapList } from './list'
import type {
  AiResponse,
  ApiItemResponse,
  ApiListResponse,
  BodyCorporate,
  CalculationSnapshot,
  Complex,
  DashboardSummary,
  Deal,
  Developer,
  Document,
  EstateAgent,
  Evidence,
  IngestResponse,
  IngestType,
  Inspection,
  KnowledgeFact,
  ListingPricePoint,
  LoginResponse,
  ManagingAgent,
  Municipality,
  Observation,
  Property,
  SearchResult,
  Suburb,
  TimelineEvent,
  User,
} from '../types'

export interface LoginCredentials {
  email: string
  password: string
}

export interface KnowledgeFactFilters {
  entity_type?: string
  entity_id?: number
  fact_key?: string
  min_confidence?: number
}

export interface SearchParams {
  q?: string
  entity_type?: string
  limit?: number
}

export interface IngestPayload {
  type: IngestType
  entity_type?: string
  entity_id?: number
  content?: string
  address?: string
  description?: string
  listing_price?: number
  file?: File
  document_type?: string
  source?: string
  url?: string
  observed_at?: string
  complex_id?: number
  suburb_id?: number
  estate_agent_id?: number
  metadata?: Record<string, unknown>
}

export interface AiCompletePayload {
  task: string
  data?: Record<string, unknown>
  facts?: Record<string, unknown>
}

export interface StoreKnowledgeFactPayload {
  entity_type: string
  entity_id: number
  fact_key: string
  fact_value: unknown
  evidence_ids?: number[]
  confidence?: number
  verification_status?: string
}

export interface StoreObservationPayload {
  type: string
  content: string
  entity_type: string
  entity_id: number
  observed_at?: string
}

export interface StoreEvidencePayload {
  source: string
  source_type: string
  document_id?: number
  url?: string
  captured_date?: string
  confidence?: number
  entity_type?: string
  entity_id?: number
}

export interface StoreTimelinePayload {
  entity_type: string
  entity_id: number
  event_type: string
  payload?: Record<string, unknown>
  occurred_at?: string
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

// Admin users
export interface StoreAdminUserPayload {
  name: string
  email: string
  password: string
  is_admin?: boolean
}

export interface UpdateAdminUserPayload {
  name?: string
  email?: string
  is_admin?: boolean
  is_active?: boolean
}

export async function getUsers(): Promise<User[]> {
  const { data } = await apiClient.get<ApiListResponse<User>>('/admin/users')
  return unwrapList<User>(data)
}

export async function createUser(payload: StoreAdminUserPayload): Promise<User> {
  await initCsrf()
  const { data } = await apiClient.post<ApiItemResponse<User>>('/admin/users', payload)
  return data.data
}

export async function updateUser(id: number, payload: UpdateAdminUserPayload): Promise<User> {
  await initCsrf()
  const { data } = await apiClient.patch<ApiItemResponse<User>>(`/admin/users/${id}`, payload)
  return data.data
}

export async function resetUserPassword(id: number, password: string): Promise<void> {
  await initCsrf()
  await apiClient.post(`/admin/users/${id}/reset-password`, { password })
}

// Dashboard
export async function getDashboardSummary(): Promise<DashboardSummary> {
  const { data } = await apiClient.get<DashboardSummary>('/dashboard/summary')
  return data
}

// Knowledge
export async function getKnowledgeFacts(
  filters?: KnowledgeFactFilters,
): Promise<KnowledgeFact[]> {
  const { data } = await apiClient.get<ApiListResponse<KnowledgeFact>>('/knowledge/facts', {
    params: filters,
  })
  return data.data
}

export async function getKnowledgeFact(id: number): Promise<KnowledgeFact> {
  const { data } = await apiClient.get<ApiItemResponse<KnowledgeFact>>(`/knowledge/facts/${id}`)
  return data.data
}

export async function createKnowledgeFact(
  payload: StoreKnowledgeFactPayload,
): Promise<KnowledgeFact> {
  const { data } = await apiClient.post<ApiItemResponse<KnowledgeFact>>('/knowledge/facts', payload)
  return data.data
}

export async function getKnowledgeFactEvidence(id: number): Promise<Evidence[]> {
  const { data } = await apiClient.get<ApiListResponse<Evidence>>(
    `/knowledge/facts/${id}/evidence`,
  )
  return data.data
}

export async function getEvidence(id?: number): Promise<Evidence | Evidence[]> {
  if (id != null) {
    const { data } = await apiClient.get<ApiItemResponse<Evidence>>(`/evidence/${id}`)
    return data.data
  }
  const { data } = await apiClient.get<ApiListResponse<Evidence>>('/evidence')
  return data.data
}

export async function createEvidence(payload: StoreEvidencePayload): Promise<Evidence> {
  const { data } = await apiClient.post<ApiItemResponse<Evidence>>('/evidence', payload)
  return data.data
}

export async function getObservations(
  entityType?: string,
  entityId?: number,
): Promise<Observation[]> {
  const { data } = await apiClient.get<ApiListResponse<Observation>>('/observations', {
    params: { entity_type: entityType, entity_id: entityId },
  })
  return data.data
}

export async function createObservation(payload: StoreObservationPayload): Promise<Observation> {
  const { data } = await apiClient.post<ApiItemResponse<Observation>>('/observations', payload)
  return data.data
}

export async function getTimeline(
  entityType: string,
  entityId: number,
): Promise<TimelineEvent[]> {
  const { data } = await apiClient.get<ApiListResponse<TimelineEvent>>(
    `/timeline/${entityType}/${entityId}`,
  )
  return data.data
}

export async function createTimelineEvent(payload: StoreTimelinePayload): Promise<TimelineEvent> {
  const { data } = await apiClient.post<ApiItemResponse<TimelineEvent>>('/timeline', payload)
  return data.data
}

// Properties & entities
export async function getProperties(): Promise<Property[]> {
  const { data } = await apiClient.get<ApiListResponse<Property>>('/properties')
  return unwrapList<Property>(data)
}

export async function getProperty(id: number): Promise<Property> {
  const { data } = await apiClient.get<ApiItemResponse<Property>>(`/properties/${id}`)
  return data.data
}

export async function getPropertyPriceHistory(id: number): Promise<ListingPricePoint[]> {
  const { data } = await apiClient.get<ApiListResponse<ListingPricePoint>>(
    `/properties/${id}/price-history`,
  )
  return data.data
}

export async function getComplexes(): Promise<Complex[]> {
  const { data } = await apiClient.get<ApiListResponse<Complex>>('/complexes')
  return data.data
}

export async function getComplex(id: number): Promise<Complex> {
  const { data } = await apiClient.get<ApiItemResponse<Complex>>(`/complexes/${id}`)
  return data.data
}

export async function getSuburbs(): Promise<Suburb[]> {
  const { data } = await apiClient.get<ApiListResponse<Suburb>>('/suburbs')
  return data.data
}

export async function getSuburb(id: number): Promise<Suburb> {
  const { data } = await apiClient.get<ApiItemResponse<Suburb>>(`/suburbs/${id}`)
  return data.data
}

export async function getMunicipalities(): Promise<Municipality[]> {
  const { data } = await apiClient.get<ApiListResponse<Municipality>>('/municipalities')
  return data.data
}

export async function getMunicipality(id: number): Promise<Municipality> {
  const { data } = await apiClient.get<ApiItemResponse<Municipality>>(`/municipalities/${id}`)
  return data.data
}

export async function getDevelopers(): Promise<Developer[]> {
  const { data } = await apiClient.get<ApiListResponse<Developer>>('/developers')
  return data.data
}

export async function getDeveloper(id: number): Promise<Developer> {
  const { data } = await apiClient.get<ApiItemResponse<Developer>>(`/developers/${id}`)
  return data.data
}

export async function getManagingAgents(): Promise<ManagingAgent[]> {
  const { data } = await apiClient.get<ApiListResponse<ManagingAgent>>('/managing-agents')
  return data.data
}

export async function getManagingAgent(id: number): Promise<ManagingAgent> {
  const { data } = await apiClient.get<ApiItemResponse<ManagingAgent>>(`/managing-agents/${id}`)
  return data.data
}

export async function getBodyCorporates(): Promise<BodyCorporate[]> {
  const { data } = await apiClient.get<ApiListResponse<BodyCorporate>>('/body-corporates')
  return data.data
}

export async function getBodyCorporate(id: number): Promise<BodyCorporate> {
  const { data } = await apiClient.get<ApiItemResponse<BodyCorporate>>(`/body-corporates/${id}`)
  return data.data
}

export async function getEstateAgents(): Promise<EstateAgent[]> {
  const { data } = await apiClient.get<ApiListResponse<EstateAgent>>('/estate-agents')
  return data.data
}

export async function getEstateAgent(id: number): Promise<EstateAgent> {
  const { data } = await apiClient.get<ApiItemResponse<EstateAgent>>(`/estate-agents/${id}`)
  return data.data
}

export async function getInspections(): Promise<Inspection[]> {
  const { data } = await apiClient.get<ApiListResponse<Inspection>>('/inspections')
  return data.data
}

export async function getInspection(id: number): Promise<Inspection> {
  const { data } = await apiClient.get<ApiItemResponse<Inspection>>(`/inspections/${id}`)
  return data.data
}

// Documents
export async function getDocuments(): Promise<Document[]> {
  const { data } = await apiClient.get<ApiListResponse<Document>>('/documents')
  return data.data
}

export async function getDocument(id: number): Promise<Document> {
  const { data } = await apiClient.get<ApiItemResponse<Document>>(`/documents/${id}`)
  return data.data
}

// Ingest
export async function ingest(payload: IngestPayload): Promise<IngestResponse> {
  await initCsrf()
  const formData = new FormData()
  formData.append('type', payload.type)

  const fields: Array<keyof IngestPayload> = [
    'entity_type',
    'entity_id',
    'content',
    'address',
    'description',
    'listing_price',
    'document_type',
    'source',
    'url',
    'observed_at',
    'complex_id',
    'suburb_id',
    'estate_agent_id',
  ]

  for (const field of fields) {
    const value = payload[field]
    if (value != null && value !== '') {
      formData.append(field, String(value))
    }
  }

  if (payload.metadata) {
    formData.append('metadata', JSON.stringify(payload.metadata))
  }

  if (payload.file) {
    formData.append('file', payload.file)
  }

  const { data } = await apiClient.post<IngestResponse>('/ingest', formData, {
    headers: { 'Content-Type': 'multipart/form-data' },
  })
  return data
}

// Calculations
export async function runFinancialCalculation(
  propertyId: number,
  inputs?: Record<string, unknown>,
): Promise<CalculationSnapshot> {
  const { data } = await apiClient.post<ApiItemResponse<CalculationSnapshot>>(
    `/calculations/financial/${propertyId}`,
    inputs ?? {},
  )
  return data.data
}

export async function runRiskCalculation(
  propertyId: number,
  inputs?: Record<string, unknown>,
): Promise<CalculationSnapshot> {
  const { data } = await apiClient.post<ApiItemResponse<CalculationSnapshot>>(
    `/calculations/risk/${propertyId}`,
    inputs ?? {},
  )
  return data.data
}

export async function runInvestmentCalculation(
  propertyId: number,
  inputs?: Record<string, unknown>,
): Promise<CalculationSnapshot> {
  const { data } = await apiClient.post<ApiItemResponse<CalculationSnapshot>>(
    `/calculations/investment/${propertyId}`,
    inputs ?? {},
  )
  return data.data
}

// Deals
export async function getDeals(stage?: string): Promise<Deal[]> {
  const { data } = await apiClient.get<ApiListResponse<Deal>>('/deals', {
    params: stage ? { stage } : undefined,
  })
  return unwrapList<Deal>(data)
}

export async function getDeal(id: number): Promise<Deal> {
  const { data } = await apiClient.get<ApiItemResponse<Deal>>(`/deals/${id}`)
  return data.data
}

export async function dismissDeal(id: number): Promise<Deal> {
  const { data } = await apiClient.patch<ApiItemResponse<Deal>>(`/deals/${id}/dismiss`)
  return data.data
}

export async function rescoreDeal(id: number): Promise<Deal> {
  const { data } = await apiClient.post<ApiItemResponse<Deal>>(`/deals/${id}/rescore`)
  return data.data
}

export async function explainDeal(id: number): Promise<AiResponse> {
  const { data } = await apiClient.post<AiResponse>(`/deals/${id}/explain`)
  return data
}

// Search
export async function search(params: SearchParams): Promise<SearchResult[]> {
  const { data } = await apiClient.get<{ data: SearchResult[] }>('/search', { params })
  return data.data
}

// AI
export async function aiComplete(payload: AiCompletePayload): Promise<AiResponse> {
  const { data } = await apiClient.post<AiResponse>('/ai/complete', payload)
  return data
}

export const ENTITY_FETCHERS = {
  property: getProperties,
  complex: getComplexes,
  suburb: getSuburbs,
  municipality: getMunicipalities,
  developer: getDevelopers,
  managing_agent: getManagingAgents,
  body_corporate: getBodyCorporates,
  estate_agent: getEstateAgents,
  inspection: getInspections,
  document: getDocuments,
  evidence: () => getEvidence() as Promise<Evidence[]>,
  knowledge_fact: getKnowledgeFacts,
  observation: getObservations,
  deal: getDeals,
} as const

export const ENTITY_DETAIL_FETCHERS = {
  property: getProperty,
  complex: getComplex,
  suburb: getSuburb,
  municipality: getMunicipality,
  developer: getDeveloper,
  managing_agent: getManagingAgent,
  body_corporate: getBodyCorporate,
  estate_agent: getEstateAgent,
  inspection: getInspection,
  document: getDocument,
  evidence: (id: number) => getEvidence(id) as Promise<Evidence>,
  knowledge_fact: getKnowledgeFact,
  observation: async (id: number) => {
    const observations = await getObservations()
    const found = observations.find((o) => o.id === id)
    if (!found) throw new Error('Observation not found')
    return found
  },
  deal: getDeal,
} as const
