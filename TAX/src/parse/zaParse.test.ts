import { describe, expect, it } from 'vitest'
import {
  parseBondTermToMonths,
  parseZaMoneyToCents,
  parseZaPercentToBps,
} from '@property-system/ui'

describe('en-ZA parsers', () => {
  it('treats comma decimals as rands, not 100× too high', () => {
    expect(parseZaMoneyToCents('9500,00')).toBe(950_000)
    expect(parseZaMoneyToCents('9\u00a0500,00')).toBe(950_000)
    expect(parseZaMoneyToCents('9.500,00')).toBe(950_000)
    expect(parseZaMoneyToCents('R 9 500,00')).toBe(950_000)
  })

  it('treats 11.50 as 11.50% (1150 bps), not 1150 as 11.50%', () => {
    expect(parseZaPercentToBps('11.50')).toBe(1_150)
    expect(parseZaPercentToBps('11,50')).toBe(1_150)
    expect(parseZaPercentToBps('11')).toBe(1_100)
    expect(parseZaPercentToBps('1150')).toBeNull()
  })

  it('treats 20 as 20 years', () => {
    expect(parseBondTermToMonths('20')).toBe(240)
    expect(parseBondTermToMonths('240')).toBe(240)
  })
})
