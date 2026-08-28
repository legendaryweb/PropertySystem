import { describe, expect, it } from 'vitest'
import { dateOfBirthFromIdentityNumber, toIsoDate } from './particulars'

describe('ITR12 particulars helpers', () => {
  it('builds an ISO date from day month year', () => {
    expect(toIsoDate('1982', '4', '12')).toBe('1982-04-12')
    expect(toIsoDate('', '04', '12')).toBe('')
  })

  it('derives date of birth from the first six digits of an RSA ID', () => {
    expect(dateOfBirthFromIdentityNumber('8204125800083')).toBe('1982-04-12')
    expect(dateOfBirthFromIdentityNumber('123')).toBeNull()
  })
})
