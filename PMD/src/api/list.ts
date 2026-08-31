/**
 * Laravel list envelopes are `{ data: T[] }`. An empty collection is still 200.
 * Never throw for `[]`, `{ data: [] }`, or a missing inner `data` — callers treat
 * those as "no records", not a load failure.
 */
export function unwrapList<T>(payload: unknown): T[] {
  if (Array.isArray(payload)) {
    return payload as T[]
  }
  if (payload && typeof payload === 'object' && 'data' in payload) {
    const inner = (payload as { data: unknown }).data
    if (Array.isArray(inner)) {
      return inner as T[]
    }
    return []
  }
  return []
}
