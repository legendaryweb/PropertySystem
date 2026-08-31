import { describe, expect, it } from 'vitest'
import {
  parseBondTermToMonths,
  parseZaMoneyToCents,
  parseZaPercentToBps,
} from '@property-system/ui'

describe('en-ZA parsers', () => {
  it.each([
    ['9500,00', 950_000],
    ['9\u00a0500,00', 950_000],
    ['9 500,00', 950_000],
    ['9.500,00', 950_000],
    ['9,500.00', 950_000],
    ['9500.00', 950_000],
    ['9500', 950_000],
    ['R9 500,00', 950_000],
    ['R 9 500,00', 950_000],
    ['1,50', 150],
    ['1.5', 150],
    ['1,234', 123_400],
    ['1.234.567,89', 123_456_789],
    ['1,234,567.89', 123_456_789],
    ['1 250 000', 125_000_000],
    ['', null],
    ['abc', null],
  ] as const)('money %s → %s cents', (raw, expected) => {
    expect(parseZaMoneyToCents(raw)).toBe(expected)
  })

  it.each([
    ['11', 1_100],
    ['11.50', 1_150],
    ['11,50', 1_150],
    ['11.5', 1_150],
    ['4', 400],
    ['11%', 1_100],
    ['1150', null],
    ['', null],
  ] as const)('percent %s → %s bps', (raw, expected) => {
    expect(parseZaPercentToBps(raw)).toBe(expected)
  })

  it.each([
    ['20', 240],
    ['20,0', 240],
    ['30', 360],
    ['240', 240],
    ['1', 12],
    ['', null],
  ] as const)('term %s → %s months', (raw, expected) => {
    expect(parseBondTermToMonths(raw)).toBe(expected)
  })
})
