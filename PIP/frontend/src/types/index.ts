export type DealStage =
  | 'discovered'
  | 'analysing'
  | 'researching'
  | 'scored'
  | 'ranked'
  | 'notified'
  | 'dismissed'

export type ObservationType =
  | 'inspection'
  | 'phone_call'
  | 'resident_feedback'
  | 'agent_discussion'
  | 'visit'
  | 'neighbour_interview'
  | 'ai_summary'
  | 'other'

export type VerificationStatus =
  | 'unverified'
  | 'pending'
  | 'verified'
  | 'disputed'
  | 'superseded'

export type SourceType =
  | 'manual'
  | 'document'
  | 'listing'
  | 'inspection'
  | 'web'
  | 'email'
  | 'phone'
  | 'ai'
  | 'other'

export type DocumentType =
  | 'agm_minutes'
  | 'financial_statement'
  | 'inspection_report'
  | 'municipal_notice'
  | 'listing'
  | 'contract'
  | 'image'
  | 'email'
  | 'other'

export type TimelineEventType =
  | 'property_listed'
  | 'price_reduced'
  | 'price_increased'
  | 'offer_submitted'
  | 'sold'
  | 'levy_increased'
  | 'special_levy'
  | 'agm'
  | 'roof_replacement'
  | 'managing_agent_changed'
  | 'court_case'
  | 'crime_incident'
  | 'maintenance_completed'
  | 'fact_created'
  | 'fact_superseded'
  | 'observation_recorded'
  | 'document_ingested'
  | 'calculation_run'
  | 'deal_discovered'
  | 'deal_scored'
  | 'other'

export type EntityType =
  | 'property'
  | 'complex'
  | 'suburb'
  | 'municipality'
  | 'developer'
  | 'managing_agent'
  | 'body_corporate'
  | 'estate_agent'
  | 'inspection'
  | 'document'
  | 'evidence'
  | 'knowledge_fact'
  | 'observation'
  | 'deal'

export type ConfidenceLevel = 'high' | 'medium' | 'low'

export type PresentationLevel = 'fact' | 'likely' | 'uncertain' | 'speculative' | 'unsupported'

export type IngestType = 'manual_note' | 'property_listing' | 'pdf' | 'document'

export interface User {
  id: number
  name: string
  email: string
  is_admin: boolean
  is_active: boolean
}

export interface Municipality {
  id: number
  name: string
  province: string | null
  metadata: Record<string, unknown> | null
  created_at: string
  updated_at: string
}

export interface Suburb {
  id: number
  name: string
  postal_code: string | null
  metadata: Record<string, unknown> | null
  municipality?: Municipality
  created_at: string
  updated_at: string
}

export interface Complex {
  id: number
  name: string
  construction_year: number | null
  unit_count: number | null
  metadata: Record<string, unknown> | null
  suburb?: Suburb
  created_at: string
  updated_at: string
}

export interface EstateAgent {
  id: number
  name: string
  agency: string | null
  contact_email: string | null
  contact_phone: string | null
  metadata: Record<string, unknown> | null
  created_at: string
  updated_at: string
}

export interface Property {
  id: number
  address: string
  latitude: number | null
  longitude: number | null
  bedrooms: number | null
  bathrooms: number | null
  listing_price: number | null
  monthly_levies: number | null
  monthly_rates: number | null
  description: string | null
  metadata: Record<string, unknown> | null
  complex?: Complex
  suburb?: Suburb
  estate_agent?: EstateAgent
  created_at: string
  updated_at: string
}

export interface Developer {
  id: number
  name: string
  contact_email: string | null
  contact_phone: string | null
  metadata: Record<string, unknown> | null
  created_at: string
  updated_at: string
}

export interface ManagingAgent {
  id: number
  name: string
  contact_email: string | null
  contact_phone: string | null
  metadata: Record<string, unknown> | null
  created_at: string
  updated_at: string
}

export interface BodyCorporate {
  id: number
  name: string
  registration_number: string | null
  metadata: Record<string, unknown> | null
  created_at: string
  updated_at: string
}

export interface Inspection {
  id: number
  property_id: number
  type: string
  findings: string | null
  inspected_at: string | null
  metadata: Record<string, unknown> | null
  property?: Property
  created_at: string
  updated_at: string
}

export interface Document {
  id: number
  original_filename: string
  mime_type: string
  checksum: string | null
  document_type: DocumentType | null
  ocr_text: string | null
  ingested_at: string | null
  created_at: string
  updated_at: string
}

export interface Evidence {
  id: number
  source: string
  source_type: SourceType
  document_id: number | null
  url: string | null
  captured_date: string | null
  verified_date: string | null
  confidence: number
  verified: boolean
  checksum: string | null
  entity_type: string | null
  entity_id: number | null
  created_at: string
  updated_at: string
}

export interface KnowledgeFact {
  id: number
  entity_type: string
  entity_id: number
  fact_key: string
  fact_value: unknown
  confidence: number
  verification_status: VerificationStatus
  presentation_level: PresentationLevel | null
  source_count: number
  evidence_count: number
  last_verified_at: string | null
  supersedes_id: number | null
  evidence?: Evidence[]
  created_at: string
  updated_at: string
}

export interface Observation {
  id: number
  type: ObservationType
  content: string
  entity_type: string
  entity_id: number
  observed_at: string | null
  created_at: string
  updated_at: string
}

export interface TimelineEvent {
  id: number
  entity_type: string
  entity_id: number
  event_type: TimelineEventType
  payload: Record<string, unknown>
  occurred_at: string
  created_by: number | null
  created_at: string
}

export interface ListingPricePoint {
  id: number
  property_id: number
  amount: number | string
  currency: string
  observed_at: string
  previous_amount: number | string | null
  source: string | null
  evidence_id: number | null
  user_id: number | null
  created_at: string
}

export interface Deal {
  id: number
  property_id: number
  stage: DealStage
  investment_score: number | null
  risk_score: number | null
  composite_rank: number | null
  notified: boolean
  notified_at: string | null
  dismissed_at: string | null
  metadata: Record<string, unknown> | null
  score_assumptions?: {
    bond_rate_percent: number | null
    bond_term_years: number | null
    ltv_percent: number | null
    monthly_instalment: number | null
  } | null
  property?: Property
  created_at: string
  updated_at: string
}

export interface CalculationSnapshot {
  id: number
  engine: string
  engine_version: string
  entity_type: string
  entity_id: number
  inputs: Record<string, unknown>
  outputs: Record<string, unknown>
  calculated_at: string
  created_at: string
}

export interface DashboardSummary {
  properties: number
  knowledge_facts: number
  evidence: number
  active_deals: number
  top_deals: Array<{
    id: number
    property_address: string | null
    composite_rank: number | null
    investment_score: number | null
    risk_score: number | null
    stage: DealStage
  }>
}

export interface SearchResult {
  entity_type: EntityType
  entity_id: number
  title: string
  body?: string
  address?: string
  name?: string
  _score?: number
}

export interface AiResponse {
  data: Record<string, unknown>
  confidence: number
  provider: string
  from_cache: boolean
}

export interface ApiListResponse<T> {
  data: T[]
}

export interface ApiItemResponse<T> {
  data: T
}

export interface LoginResponse {
  user: User
}

export interface IngestResponse {
  data: Record<string, unknown>
}

export type EntityRecord =
  | Property
  | Complex
  | Suburb
  | Municipality
  | Developer
  | ManagingAgent
  | BodyCorporate
  | EstateAgent
  | Inspection
  | Document
  | Evidence
  | KnowledgeFact
  | Observation
  | Deal

export function confidenceLevel(value: number): ConfidenceLevel {
  if (value >= 0.75) return 'high'
  if (value >= 0.5) return 'medium'
  return 'low'
}

export function formatCurrency(value: number | string | null | undefined): string {
  if (value == null || value === '') return '—'
  const n = typeof value === 'number' ? value : Number(value)
  if (Number.isNaN(n) || n === 0) return '—'
  return new Intl.NumberFormat('en-ZA', {
    style: 'currency',
    currency: 'ZAR',
    maximumFractionDigits: 0,
  }).format(n)
}

export function formatPercent(value: number | string | null | undefined): string {
  if (value == null || value === '') return '—'
  const n = typeof value === 'number' ? value : Number(value)
  if (Number.isNaN(n)) return '—'
  return `${(n * 100).toFixed(1)}%`
}

export function formatScore(value: number | string | null | undefined): string {
  if (value == null || value === '') return '—'
  const n = typeof value === 'number' ? value : Number(value)
  if (Number.isNaN(n)) return '—'
  return n.toFixed(1)
}

export function formatCoord(value: number | string | null | undefined, digits = 6): string {
  if (value == null || value === '') return '—'
  const n = typeof value === 'number' ? value : Number(value)
  if (Number.isNaN(n)) return '—'
  return n.toFixed(digits)
}

export function entityLabel(type: EntityType): string {
  const labels: Record<EntityType, string> = {
    property: 'Property',
    complex: 'Complex',
    suburb: 'Suburb',
    municipality: 'Municipality',
    developer: 'Developer',
    managing_agent: 'Managing Agent',
    body_corporate: 'Body Corporate',
    estate_agent: 'Estate Agent',
    inspection: 'Inspection',
    document: 'Document',
    evidence: 'Evidence',
    knowledge_fact: 'Knowledge Fact',
    observation: 'Observation',
    deal: 'Deal',
  }
  return labels[type]
}

export function entityDisplayName(entity: EntityRecord, type: EntityType): string {
  if ('address' in entity && entity.address) return entity.address
  if ('name' in entity && entity.name) return entity.name
  if ('original_filename' in entity && entity.original_filename) return entity.original_filename
  if ('fact_key' in entity && entity.fact_key) return entity.fact_key
  if ('content' in entity && entity.content) {
    const content = entity.content
    return content.length > 60 ? `${content.slice(0, 60)}…` : content
  }
  return `${entityLabel(type)} #${'id' in entity ? entity.id : '?'}`
}
