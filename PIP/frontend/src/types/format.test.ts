import { describe, expect, it } from 'vitest'
import {
  parseBondTermToMonths,
  parseZaMoneyToCents,
  parseZaPercentToBps,
} from '@property-system/ui'
import { formatCurrency } from './index'

describe('en-ZA parsers', () => {
  it('treats comma decimals as rands, not 100× too high', () => {
    expect(parseZaMoneyToCents('9500,00')).toBe(950_000)
    expect(parseZaMoneyToCents('9\u00a0500,00')).toBe(950_000)
    expect(parseZaMoneyToCents('1 250 000')).toBe(125_000_000)
  })

  it('treats 11.50 as 11.50%', () => {
    expect(parseZaPercentToBps('11,50')).toBe(1_150)
    expect(parseZaPercentToBps('1150')).toBeNull()
  })

  it('treats 20 as 20 years', () => {
    expect(parseBondTermToMonths('20')).toBe(240)
  })
})

describe('formatCurrency', () => {
  it('shows an em dash for unvalued amounts, not fake R0', () => {
    expect(formatCurrency(null)).toBe('—')
    expect(formatCurrency(undefined)).toBe('—')
    expect(formatCurrency('')).toBe('—')
    expect(formatCurrency(0)).toBe('—')
    expect(formatCurrency('0')).toBe('—')
    expect(formatCurrency('0.00')).toBe('—')
  })
})
