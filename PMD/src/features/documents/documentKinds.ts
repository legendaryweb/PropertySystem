/** L §18 financial evidence kinds. Must match App\Domain\Documents\DocumentKind. */
export const DOCUMENT_KINDS = [
  { value: 'bond_statement', label: 'Bond statement' },
  { value: 'bank_statement', label: 'Bank statement' },
  { value: 'lease', label: 'Lease agreement' },
  { value: 'rental_statement', label: 'Rental statement' },
  { value: 'levy_statement', label: 'Levy statement' },
  { value: 'special_levy_resolution', label: 'Special-levy resolution' },
  { value: 'municipal_bill', label: 'Municipal bill' },
  { value: 'insurance_schedule', label: 'Insurance schedule' },
  { value: 'maintenance_invoice', label: 'Maintenance invoice' },
  { value: 'purchase_agreement', label: 'Purchase agreement' },
  { value: 'transfer_account', label: 'Transfer and registration account' },
  { value: 'rate_change_letter', label: 'Rate-change letter' },
  { value: 'valuation_report', label: 'Valuation report' },
  { value: 'other', label: 'Other' },
] as const

export type DocumentKind = (typeof DOCUMENT_KINDS)[number]['value']
