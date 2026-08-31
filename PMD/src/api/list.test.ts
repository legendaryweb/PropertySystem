import { describe, expect, it } from 'vitest'
import { unwrapList } from './list'

describe('unwrapList', () => {
  it('returns an empty array for empty envelopes instead of throwing', () => {
    expect(unwrapList([])).toEqual([])
    expect(unwrapList({ data: [] })).toEqual([])
    expect(unwrapList({ data: null })).toEqual([])
    expect(unwrapList({ data: undefined })).toEqual([])
    expect(unwrapList(null)).toEqual([])
    expect(unwrapList(undefined)).toEqual([])
  })

  it('unwraps a populated Laravel collection envelope', () => {
    const rows = [{ id: 'e1' }]
    expect(unwrapList({ data: rows })).toEqual(rows)
    expect(unwrapList(rows)).toEqual(rows)
  })
})
