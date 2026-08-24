// Shared TAX API types. Money from Laravel arrives as a decimal *string*
// (D §5.3) and integer cents; the formatters below coerce the decimal strings
// to numbers before any arithmetic/toFixed (handoff rule 7).

export interface User {
  id: number
  name: string
  email: string
  is_admin: boolean
  is_active: boolean
}

export type EntityType = 'personal' | 'business' | 'trust'

export interface TaxEntity {
  id: string
  type: EntityType
  name: string
  tax_reference_number: string | null
  tax_residency: string | null
  date_of_birth: string | null
  identity_number: string | null
  marital_status: string | null
  marriage_type: string | null
  has_disability: boolean
  medical_scheme_member_months: number
  medical_scheme_dependants: number
  created_at: string
  updated_at: string
}

export interface TaxYear {
  id: string
  label: string
  start_date: string
  end_date: string
}

export interface TaxProfile {
  id: string
  tax_entity_id: string
  tax_year_id: string
  start_date: string | null
  end_date: string | null
  is_open: boolean
  entity?: TaxEntity
  tax_year?: TaxYear
  created_at: string
  updated_at: string
}

export type LoanMovementType = 'advance' | 'repayment' | 'interest_paid' | 'interest_capitalised'

export interface TaxLoanMovement {
  id: string
  type: LoanMovementType | null
  amount_cents: number
  occurred_on: string | null
  note: string | null
  created_at: string
  updated_at: string
}

export interface TaxLoan {
  id: string
  lender_entity_id: string
  borrower_entity_id: string
  principal: string
  rate_bps: number
  accrual_frequency: string
  payment_frequency: string
  interest_paid_cents: number
  interest_unpaid_cents: number
  capitalises_interest: boolean
  start_date: string | null
  maturity: string | null
  notes: string | null
  lender?: TaxEntity
  borrower?: TaxEntity
  movements?: TaxLoanMovement[]
  created_at: string
  updated_at: string
}

export interface LoanForecastSegment {
  from: string
  to: string
  balance_cents: number
  interest_cents: number
}

export interface LoanForecast {
  segments: LoanForecastSegment[]
  final_balance_cents: number
  total_interest_cents: number
  total_capitalised_cents: number
  value_label: ValueLabel
}

export type GrantLevel = 'view' | 'integrate' | 'admin' | 'owner'

export interface ProfileGrant {
  id: string
  tax_profile_id: string
  user_id: number
  grant_level: GrantLevel
  user?: User
  created_at: string
  updated_at: string
}

export interface TaxEntityRelationship {
  id: string
  source_entity_id: string
  target_entity_id: string
  type: string
  share_count: number | null
  share_class: string | null
  target?: TaxEntity
  created_at: string
  updated_at: string
}

export type ValueLabel = 'CALCULATED' | 'PROJECTED' | 'WARNING' | 'REQUIRES REVIEW'

export interface TaxHealthFigure {
  key: string
  label: ValueLabel
  cents: number | null
  text: string | null
  wording: string | null
}

export interface TaxHealthWarning {
  message: string
  label: ValueLabel
}

export interface TaxHealthSummary {
  profile_type: EntityType
  tax_year: string
  as_of: string
  figures: TaxHealthFigure[]
  warnings: TaxHealthWarning[]
}

export type RuleProposalStatus = 'PENDING_REVIEW' | 'APPROVED' | 'REJECTED'

export interface RuleProposal {
  id: string
  rule_id: string
  tax_type: string
  rule_name: string
  effective_from: string | null
  effective_to: string | null
  tax_year: string | null
  value: string | null
  unit: string | null
  calculation_method: string | null
  source_url: string
  source_document: string | null
  source_date: string | null
  confidence: string | null
  notes: string | null
  supersedes_rule_id: string | null
  status: RuleProposalStatus
  proposed_by: number | null
  approved_by: number | null
  rejected_by: number | null
  decided_at: string | null
  created_at: string
  updated_at: string
}

export interface ScenarioResult {
  scenario: 'A' | 'B' | 'C' | 'D'
  rate_bps: number
  annual_contractual_interest_cents: number
  company_interest_expense_cents: number
  potential_company_tax_effect_cents: number
  personal_interest_income_cents: number
  personal_interest_exemption_used_cents: number
  additional_taxable_personal_income_cents: number
  estimated_personal_income_tax_effect_cents: number
  section_7c_deemed_donation_cents: number
  donations_exemption_used_cents: number
  potential_donations_tax_cents: number
  net_company_cash_impact_cents: number
  net_personal_cash_impact_cents: number
  net_estimated_tax_impact_cents: number
  label: ValueLabel
}

export interface ScenarioResponse {
  assumptions: string
  scenarios: ScenarioResult[]
}

export interface ApiListResponse<T> {
  data: T[]
}

export interface ApiItemResponse<T> {
  data: T
}

export type LineDirection = 'inflow' | 'outflow'
export type LineStatus = 'proposed' | 'confirmed' | 'rejected'
export type LineProvenance = 'human' | 'ocr_stub' | 'slip_review' | 'pmd_reference'

export type SlipKind = 'medical' | 'property' | 'unknown'
export type SlipReviewStatus = 'needs_review' | 'confirmed'
export type SlipItemTreatment = 'qualifying_medical' | 'not_claimable' | 'rental_repair' | 'unknown'
export type SlipGap =
  | 'missing_date'
  | 'missing_kind'
  | 'missing_supplier'
  | 'missing_items'
  | 'missing_item_amount'
  | 'unknown_item'
  | 'total_mismatch'

export interface TaxSlipItem {
  id?: string
  sort_order: number
  description: string
  quantity: number
  line_total_cents: number | null
  catalogue_key: string | null
  treatment: SlipItemTreatment
  taxable: boolean | null
  tax_line_code: string | null
}

export interface TaxDocument {
  id: string
  tax_profile_id: string
  original_filename: string
  mime: string
  byte_size: number
  checksum_sha256: string
  kind: SlipKind
  supplier: string | null
  occurred_on: string | null
  property_label: string | null
  review_status: SlipReviewStatus
  printed_total_cents: number | null
  calculated_total_cents?: number
  gaps: SlipGap[]
  ocr_text: string | null
  items?: TaxSlipItem[]
  created_at: string
  updated_at: string
  confirmed_at: string | null
}

export interface LineCode {
  code: string
  direction: LineDirection
  deductible: boolean
  category: string
  itr12_section: string
  label: string
  profile_types: EntityType[]
}

export interface TaxLineItem {
  id: string
  tax_profile_id: string
  tax_document_id: string | null
  code: string
  direction: LineDirection
  amount_cents: number
  occurred_on: string
  supplier: string | null
  property_label: string | null
  status: LineStatus
  provenance: LineProvenance
  source_system: string | null
  source_entity: string | null
  source_id: string | null
  source_checksum: string | null
  review_reason: string | null
  created_at: string
  updated_at: string
}

export interface YearEndEstimate {
  income_cents: number
  deduction_cents: number
  taxable_income_cents: number
  tax_before_credits_cents: number
  rebate_cents: number
  msftc_cents: number
  amtc_cents: number
  tax_payable_cents: number
  value_label: ValueLabel
  rule_row_ids: string[]
  wording: string | null
}

export interface YearEndPack {
  who: {
    id: string | null
    name: string | null
    type: EntityType | null
    tax_reference_number: string | null
    identity_number: string | null
    tax_residency: string | null
    date_of_birth: string | null
    marital_status: string | null
    marriage_type: string | null
    has_disability: boolean
    medical_scheme_member_months: number
    medical_scheme_dependants: number
  }
  year: {
    id: string | null
    label: string | null
    start_date: string | null
    end_date: string | null
  }
  estimate: YearEndEstimate
  lines: TaxLineItem[]
  documents: TaxDocument[]
  loans: TaxLoan[]
  filing_note: string
}

export interface LoginResponse {
  user: User
}

/**
 * Coerce a Laravel decimal string (or number) to a number, or null when empty.
 */
export function toNumber(value: string | number | null | undefined): number | null {
  if (value == null || value === '') return null
  const n = typeof value === 'number' ? value : Number(value)
  return Number.isNaN(n) ? null : n
}

/**
 * Format integer cents as ZAR with two decimals.
 */
export function formatCents(cents: number | null | undefined): string {
  if (cents == null) return '—'
  return new Intl.NumberFormat('en-ZA', {
    style: 'currency',
    currency: 'ZAR',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(cents / 100)
}

/**
 * Format a decimal string or number as ZAR. Coerces the decimal string before
 * formatting (handoff rule 7).
 */
export function formatZar(value: string | number | null | undefined): string {
  const n = toNumber(value)
  if (n == null) return '—'
  return new Intl.NumberFormat('en-ZA', {
    style: 'currency',
    currency: 'ZAR',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(n)
}

/**
 * Format basis points as a percentage (400 → "4.00%").
 */
export function formatBps(bps: number | null | undefined): string {
  if (bps == null) return '—'
  return `${(bps / 100).toFixed(2)}%`
}
