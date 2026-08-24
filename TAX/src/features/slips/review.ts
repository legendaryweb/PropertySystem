import type { SlipGap, SlipItemTreatment, SlipKind, TaxSlipItem } from '../../types'

export const SELECT_CLASS =
  'mt-1 block w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2.5 text-sm text-white focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent'

export const KIND_OPTIONS: { value: SlipKind; label: string }[] = [
  { value: 'medical', label: 'Medical (pharmacy / hospital)' },
  { value: 'property', label: 'Property (contractor / hardware)' },
  { value: 'unknown', label: 'Not sure yet' },
]

export const TREATMENT_OPTIONS: { value: SlipItemTreatment; label: string }[] = [
  { value: 'qualifying_medical', label: 'Qualifying medical expense' },
  { value: 'not_claimable', label: 'Not claimable' },
  { value: 'rental_repair', label: 'Rental repair / maintenance' },
  { value: 'unknown', label: 'Not sure yet' },
]

export const GAP_COPY: Record<SlipGap, string> = {
  missing_date: 'The date is missing. Enter the date printed on the slip.',
  missing_kind: 'We could not tell if this is a medical or a property slip.',
  missing_supplier: 'We could not read the shop or supplier.',
  missing_items: 'We could not read line items. Add them below.',
  missing_item_amount: 'One or more items have no amount.',
  unknown_item: 'An item is not in the common-item list. Mark whether it is claimable.',
  total_mismatch: 'The printed total does not match the sum of the items.',
}

export function slipTotalCents(items: Array<{ line_total_cents: number | null }>): number {
  return items.reduce((sum, item) => sum + (item.line_total_cents ?? 0), 0)
}

export function emptySlipItem(): TaxSlipItem {
  return {
    sort_order: 0,
    description: '',
    quantity: 1,
    line_total_cents: null,
    catalogue_key: null,
    treatment: 'unknown',
    taxable: null,
    tax_line_code: null,
  }
}

export function taxableFromTreatment(treatment: SlipItemTreatment): boolean | null {
  if (treatment === 'not_claimable') return false
  if (treatment === 'qualifying_medical' || treatment === 'rental_repair') return true
  return null
}

export function codeFromTreatment(treatment: SlipItemTreatment): string | null {
  if (treatment === 'qualifying_medical') return 'MEDICAL_QUALIFYING_EXPENSE'
  if (treatment === 'rental_repair') return 'RENTAL_REPAIR'
  return null
}

export function randsFromCents(cents: number | null): string {
  if (cents == null) return ''
  return (cents / 100).toFixed(2)
}

export function centsFromRands(raw: string): number | null {
  const value = raw.trim()
  if (value === '') return null
  const n = Number(value)
  if (!Number.isFinite(n)) return null
  return Math.round(n * 100)
}
