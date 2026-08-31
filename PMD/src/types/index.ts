export interface User {
  id: number
  name: string
  email: string
  is_admin: boolean
  is_active: boolean
}

export interface OwnershipEntity {
  id: string
  kind: 'personal' | 'company' | 'trust' | 'partnership'
  legal_name: string
  registration_number: string | null
  tax_number: string | null
  tax_entity_id: string | null
  tax_profile_id: string | null
  financial_year_start_month?: number
  grant_level: string | null
  grants?: Array<{
    user_id: number
    email: string | null
    name: string | null
    grant_level: string
  }>
  created_at: string
  updated_at: string
}

export interface Property {
  id: string
  ownership_entity_id: string
  property_uid: string
  label: string
  erf_number: string | null
  scheme_name: string | null
  scheme_number: string | null
  unit_number: string | null
  purchase_id: string | null
  purchase_price: string | null
  valuation: string | null
  valuation_basis: string | null
  bond_bank: string | null
  currency: string
  checksum: string
  acquisition_costs?: Array<{ id: string; kind: string; amount: string; currency: string }>
  valuations?: Array<{ id: string; amount: string; basis: string; valued_on: string | null; currency: string }>
  improvements?: Array<{
    id: string
    kind: string
    capital_cost: string
    monthly_income: string
    monthly_expense: string
    commissioned_on: string | null
    currency: string
  }>
}

export interface CashFlow {
  gross_rental: string
  other_income: string
  received_rental: string
  vacancy_adjusted_rental: string
  operating_expenses: string
  net_operating_income: string
  financing_cost: string
  profit_after_interest: string
  bond_capital: string
  total_bond_payment: string
  net_cash_flow: string
  debt_reduction: string
  currency: string
  value_label: ValueLabel
}

export interface Bond {
  id: string
  property_id: string
  bank: string
  account_number: string | null
  original_principal: string
  scheduled_repayment: string
  currency: string
  original_term_months: number
  payment_day: number
  first_payment_on: string | null
  rate_type: string
  rate_changes?: Array<{ id: string; effective_on: string | null; rate_bps: number }>
  reconciliation_items?: Array<{
    id: string
    schedule_closing: string
    statement_closing: string
    difference: string
    message: string | null
    currency: string
  }>
}

export interface Expense {
  id: string
  ownership_entity_id: string
  property_id: string
  category: string
  amount: string
  amount_cents: number
  currency: string
  occurred_on: string | null
  relates_to_on: string | null
  status: string
  checksum: string | null
  note: string | null
  document_id?: string | null
}

export interface Lease {
  id: string
  property_id: string
  tenant?: { id: string; name: string }
  contractual_rent: string
  contractual_rent_cents: number
  original_contractual_rent?: string
  currency: string
  starts_on: string | null
  ends_on: string | null
  deposit: string
  receipts?: Array<{ id: string; received_on: string | null; amount: string; status: string }>
  invoices?: Array<{ id: string; period_on: string | null; amount: string }>
  escalations?: Array<{ id: string; effective_on: string | null; new_rent: string }>
}

export interface Dashboard {
  ownership_entity_id: string
  month: string
  as_of: string
  portfolio: {
    total_acquisition_cost: string
    total_valuation: string | null
    total_debt: string
    total_equity: string | null
    total_rental: string
    total_expenses: string
    total_profit: string
    total_cash_flow: string
    ltv_bps: number | null
    ltv_numerator?: string
    ltv_denominator?: string
    gross_yield_bps: number
    net_yield_bps: number
    debt_service_bps?: number
    debt_service_numerator?: string
    debt_service_denominator?: string
    yield_numerator?: string
    yield_denominator?: string
    months_to_capacity?: number | null
    currency: string
    value_label: ValueLabel
  }
  properties: Array<
    CashFlow & {
      property_id: string
      label: string
      outstanding_debt?: string
      valuation?: string | null
      equity?: string | null
      vacancy_days?: number
      net_yield_bps?: number | null
      gross_yield_bps?: number | null
    }
  >
  financing: {
    total_debt: string
    interest_cost: string
    principal_reduction: string
    rate_changes_this_month: number
    unreconciled_statements: number
    upcoming_repayments: Array<{
      bond_id: string
      bank: string
      payment_day: number
      scheduled_repayment: string
      currency: string
    }>
    currency: string
    value_label: ValueLabel
  }
  capacity: {
    available_capital: string
    required_capital: string
    monthly_accumulation: string
    protected_reserve: string
    months_to_capacity: number
    value_label: ValueLabel
    wording: string
    assumption_ids: string[]
    currency: string
  } | null
  forecast?: {
    cash_position: string | null
    debt_position: string
    projected_equity: string
    capacity: Dashboard['capacity']
    scenario_comparison: Array<Record<string, unknown>>
    value_label: ValueLabel
    currency: string
  }
  warnings: Array<{
    code: string
    label: string
    wording: string
    actual_cents: number
    threshold_cents: number
  }>
  strategy?: Array<{
    key: string
    status: string
    actual: number
    threshold: number
    wording: string
    property_id: string | null
  }>
}

export type ValueLabel =
  | 'ACTUAL'
  | 'CALCULATED'
  | 'PROJECTED'
  | 'ASSUMED'
  | 'WARNING'
  | 'REQUIRES REVIEW'

export interface ApiListResponse<T> {
  data: T[]
  meta?: { current_page: number; last_page: number; per_page: number; total: number }
}

export interface ApiItemResponse<T> {
  data: T
}

export interface LoginResponse {
  user: User
}

export function toNumber(value: string | number | null | undefined): number | null {
  if (value == null || value === '') return null
  const n = typeof value === 'number' ? value : Number(value)
  return Number.isNaN(n) ? null : n
}

export function formatTermMonths(months: number | null | undefined): string {
  if (months == null) return '—'
  if (months % 12 === 0) return `${months / 12} years`
  return `${months} months`
}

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

export function calendarMonth(date = new Date()): string {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-01`
}

export function formatBps(bps: number | null | undefined): string {
  if (bps == null) return '—'
  return `${(bps / 100).toFixed(2)}%`
}
