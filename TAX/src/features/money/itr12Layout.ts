import type { EntityType, LineCode, TaxLineItem } from '../../types'
import { formatCents } from '../../types'

export interface Itr12SectionDef {
  id: string
  title: string
  hint: string
  property?: boolean
  supplierLabel?: string
}

/** SARS ITR12 layout (IT-AE-36-G05): wizard sections with expected amount fields. */
export const ITR12_SECTIONS: Itr12SectionDef[] = [
  {
    id: 'irp5',
    title: 'Employee’s tax certificate (IRP5 / IT3(a))',
    hint: 'Income received reflected on an IRP5 or IT3(a). Enter the year total from the certificate, not each payslip.',
  },
  {
    id: 'investment',
    title: 'Investment income',
    hint: 'Local interest and dividends (IT3(b)). Married in community of property: SARS splits this 50/50.',
  },
  {
    id: 'rental',
    title: 'Local rental income from the letting of fixed property',
    hint: 'ITR12 describes the property, then rental income and expenditure (interest, levies, rates, repairs). Bond capital is kept as a money fact but is not deductible.',
    property: true,
  },
  {
    id: 'other_income',
    title: 'Other taxable receipts and accruals',
    hint: 'Amounts that are not on an IRP5, an investment certificate, or the rental schedule.',
  },
  {
    id: 'medical',
    title: 'Medical',
    hint: 'Contributions to a registered medical scheme and qualifying expenses not recovered from the scheme. Months and dependants live on Personal details.',
    supplierLabel: 'Medical scheme',
  },
  {
    id: 'donations',
    title: 'Donations',
    hint: 'Section 18A donations to approved organisations. Section 7C deemed donations on low-interest connected-person loans sit here too.',
    supplierLabel: 'Approved organisation / PBO',
  },
]

export function sectionIdFor(code: Pick<LineCode, 'code' | 'category' | 'itr12_section'>): string {
  if (code.itr12_section) return code.itr12_section
  if (code.code === 'EMPLOYMENT') return 'irp5'
  if (code.code === 'INTEREST' || code.code === 'DIVIDEND') return 'investment'
  if (code.category === 'property' || code.code === 'RENTAL') return 'rental'
  if (code.category === 'medical') return 'medical'
  if (code.category === 'donation') return 'donations'
  if (code.category === 'review') return 'review'
  return 'other_income'
}

export function codesForProfile(codes: LineCode[], profileType: EntityType): LineCode[] {
  return codes.filter((code) => (code.profile_types ?? []).includes(profileType))
}

export function groupedItr12Sections(codes: LineCode[], profileType: EntityType) {
  const allowed = codesForProfile(codes, profileType)
  return ITR12_SECTIONS.map((section) => ({
    ...section,
    codes: allowed.filter((code) => sectionIdFor(code) === section.id),
  })).filter((section) => section.codes.length > 0)
}

export const FIELD_HELP: Record<string, string> = {
  EMPLOYMENT:
    'Year total from the IRP5 or IT3(a) your employer (or fund) issued — income received, not each payslip. If you have more than one certificate, add each one as its own amount.',
  INTEREST:
    'Local interest on the IT3(b) from your bank or similar. SARS applies the annual interest exemption. Married in community of property: SARS splits this 50/50.',
  DIVIDEND:
    'Taxable local dividends, including distributions from a REIT. Exempt dividends do not belong here.',
  RENTAL:
    'Gross rent received this year for this property, before expenses. Married in community of property: SARS splits rental from the communal estate 50/50.',
  RENTAL_INTEREST:
    'Bond interest and finance charges for this rental property. Only the interest, not the capital you paid off the loan.',
  RENTAL_LEVY: 'Body corporate or homeowners’ levies for the part of the property that is let.',
  RENTAL_RATES:
    'Municipal rates, taxes, electricity and water for the let portion. Leave out the private portion of a mixed-use property.',
  RENTAL_REPAIR:
    'Repairs and maintenance to keep the property in a condition to earn rent. Improvements that add value are not repairs.',
  RENTAL_SOLAR: 'Other deductible rental expense — typically a solar or energy installation for this property.',
  RENTAL_CAPITAL:
    'The capital portion of the bond repayment. SARS does not allow this as a deduction; it is kept here as a cash fact only.',
  OTHER_INCOME: 'Taxable amounts that are not employment, local interest, dividends, or this rental schedule.',
  MEDICAL_SCHEME_CONTRIBUTION:
    'Paid to a registered medical scheme (including via your employer). Hospital-cash or gap-cover insurance is not a medical scheme.',
  MEDICAL_QUALIFYING_EXPENSE:
    'Qualifying medical expenses you paid that the scheme did not refund. Months as a member and dependants are on Personal details.',
  DONATION:
    'Amount on a section 18A receipt from an approved public benefit organisation. SARS limits the deduction; TAX shows utilisation on Donations.',
  SECTION_7C_DEEMED_DONATION:
    'Deemed donation when a connected-person loan to a trust is below the official rate. Loans also tracks this.',
}

export const EXTRA_FIELD_HELP = {
  property_label:
    'Use the same property name as last year’s ITR12 so SARS can match the unique identifier. New rentals can use any clear description (erf, complex and unit).',
  medical_scheme: 'The registered medical scheme you (or your employer) paid. Repeat if you changed schemes mid-year.',
  pbo: 'Name of the approved organisation on the section 18A receipt. The PBO number lives on that receipt.',
}

export function helpForCode(code: string): string | undefined {
  return FIELD_HELP[code]
}

export function labelForCode(codes: LineCode[] | undefined, code: string): string {
  return codes?.find((row) => row.code === code)?.label ?? code
}

export function confirmedTotalCents(lines: TaxLineItem[] | undefined, code: string): number {
  return (lines ?? [])
    .filter((line) => line.code === code && line.status === 'confirmed')
    .reduce((sum, line) => sum + line.amount_cents, 0)
}

export function formatOnFile(cents: number): string | null {
  if (cents === 0) return null
  return `On file ${formatCents(cents)}`
}
