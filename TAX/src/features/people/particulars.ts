export type MaritalStatus = 'never_married' | 'married' | 'widow' | 'divorced_separated'
export type MarriageType =
  | 'in_community_of_property'
  | 'out_of_community'
  | 'out_of_community_with_accrual'

export const MARITAL_STATUS_OPTIONS: { value: MaritalStatus; label: string }[] = [
  { value: 'never_married', label: 'Never married' },
  { value: 'married', label: 'Married' },
  { value: 'widow', label: 'Widow / widower' },
  { value: 'divorced_separated', label: 'Divorced or separated' },
]

export const MARRIAGE_TYPE_OPTIONS: { value: MarriageType; label: string }[] = [
  { value: 'in_community_of_property', label: 'In community of property' },
  { value: 'out_of_community', label: 'Out of community of property' },
  { value: 'out_of_community_with_accrual', label: 'Out of community of property with accrual' },
]

export const TAX_RESIDENCY_OPTIONS = [
  { value: 'ZA', label: 'South Africa' },
  { value: 'non_resident', label: 'Non-resident' },
]

export const SELECT_CLASS =
  'mt-1 block w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2.5 text-sm text-white focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent'

const MONTHS = [
  'January',
  'February',
  'March',
  'April',
  'May',
  'June',
  'July',
  'August',
  'September',
  'October',
  'November',
  'December',
]

export function monthName(month: number): string {
  return MONTHS[month - 1] ?? ''
}

export function parseIsoDate(value: string | null | undefined): { year: string; month: string; day: string } | null {
  if (!value || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return null
  const [year, month, day] = value.split('-')
  return { year, month, day }
}

export function toIsoDate(year: string, month: string, day: string): string {
  if (!year || !month || !day) return ''
  return `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`
}

/** First six digits of an RSA ID number are YYMMDD. */
export function dateOfBirthFromIdentityNumber(identityNumber: string): string | null {
  const digits = identityNumber.replace(/\D/g, '')
  if (digits.length < 6) return null
  const yy = Number(digits.slice(0, 2))
  const mm = Number(digits.slice(2, 4))
  const dd = Number(digits.slice(4, 6))
  if (mm < 1 || mm > 12 || dd < 1 || dd > 31) return null
  const nowYear = new Date().getFullYear()
  let year = 2000 + yy
  if (year > nowYear) year = 1900 + yy
  return toIsoDate(String(year), String(mm), String(dd))
}

export function yearOptions(from = 1920): string[] {
  const current = new Date().getFullYear()
  const years: string[] = []
  for (let year = current; year >= from; year -= 1) years.push(String(year))
  return years
}

export function dayOptions(): string[] {
  return Array.from({ length: 31 }, (_, i) => String(i + 1).padStart(2, '0'))
}

export function monthOptions(): { value: string; label: string }[] {
  return MONTHS.map((label, i) => ({ value: String(i + 1).padStart(2, '0'), label }))
}
