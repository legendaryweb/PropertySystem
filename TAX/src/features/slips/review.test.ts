import { describe, expect, it } from 'vitest'
import { centsFromRands, slipTotalCents } from './review'

describe('slip review maths', () => {
  it('sums item cents without recomputing in the assertion', () => {
    expect(
      slipTotalCents([
        { line_total_cents: 4599 },
        { line_total_cents: 1800 },
      ]),
    ).toBe(6399)
  })

  it('converts rands to integer cents', () => {
    expect(centsFromRands('45.99')).toBe(4599)
    expect(centsFromRands('399.00')).toBe(39900)
    expect(centsFromRands('9 500,00')).toBe(950_000)
    expect(centsFromRands('R 45,99')).toBe(4599)
    expect(centsFromRands('')).toBeNull()
  })
})
