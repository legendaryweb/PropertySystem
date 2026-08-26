import { describe, expect, it } from 'vitest'
import { DOCUMENT_KINDS } from './documentKinds'

describe('DOCUMENT_KINDS', () => {
  it('is the L §18 evidence catalogue', () => {
    expect(DOCUMENT_KINDS.map((kind) => kind.value)).toEqual([
      'bond_statement',
      'bank_statement',
      'lease',
      'rental_statement',
      'levy_statement',
      'special_levy_resolution',
      'municipal_bill',
      'insurance_schedule',
      'maintenance_invoice',
      'purchase_agreement',
      'transfer_account',
      'rate_change_letter',
      'valuation_report',
      'other',
    ])
  })
})
