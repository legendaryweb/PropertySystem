/**
 * en-ZA UAT parsers. Humans type `9500,00` meaning R9 500.00, `11.50`
 * meaning 11.50%, and `20` meaning 20 years. Commas are never stripped
 * blindly — that stored 9500,00 as R950 000.
 */

function asText(raw: unknown): string | null {
  if (raw == null) return null
  const text = String(raw).trim()
  return text === '' ? null : text
}

/**
 * Parse a human number to an integer scaled by 100 (two fraction digits).
 * `11,50` → 1150; `9500,00` → 950000; `1 250 000` → 125000000.
 */
export function parseZaScaled2(raw: unknown): number | null {
  const text = asText(raw)
  if (text == null) return null

  let s = text.replace(/[\u00A0\u202F\u2007\u2009\s]/g, '')
  s = s.replace(/^[Rr]/, '')
  if (s === '' || s === '-' || s === '+') return null

  let sign = 1
  if (s.startsWith('-')) {
    sign = -1
    s = s.slice(1)
  } else if (s.startsWith('+')) {
    s = s.slice(1)
  }
  s = s.replace(/%$/, '')
  if (s === '') return null

  const lastComma = s.lastIndexOf(',')
  const lastDot = s.lastIndexOf('.')
  const lastSep = Math.max(lastComma, lastDot)

  let decimalSep: string | null = null
  if (lastSep >= 0) {
    const fraction = s.slice(lastSep + 1)
    if (/^\d{1,2}$/.test(fraction)) {
      decimalSep = s[lastSep] ?? null
    }
  }

  let whole: string
  let frac = '00'
  if (decimalSep != null) {
    const idx = s.lastIndexOf(decimalSep)
    whole = s.slice(0, idx).replace(/[.,]/g, '')
    const digits = s.slice(idx + 1)
    frac = digits.length === 1 ? `${digits}0` : digits
  } else {
    whole = s.replace(/[.,]/g, '')
  }

  if (whole === '') whole = '0'
  if (!/^\d+$/.test(whole) || !/^\d{2}$/.test(frac)) return null

  return sign * (Number(whole) * 100 + Number(frac))
}

export function parseZaMoneyToCents(raw: unknown): number | null {
  return parseZaScaled2(raw)
}

/**
 * Humans type percent (11 or 11.50), stored as basis points (1100 / 1150).
 * Values above 100% are refused so a leftover "1150 means 11.50%" habit
 * cannot silently store 1150%.
 */
export function parseZaPercentToBps(raw: unknown): number | null {
  const scaled = parseZaScaled2(raw)
  if (scaled == null) return null
  if (scaled > 10_000 || scaled < -10_000) return null
  return scaled
}

/**
 * Humans type 20 meaning 20 years. Values above 50 are already months
 * (a 240-month term pasted as-is).
 */
export function parseBondTermToMonths(raw: unknown): number | null {
  const scaled = parseZaScaled2(raw)
  if (scaled == null || scaled <= 0) return null
  if (scaled <= 5_000) {
    return Math.round((scaled * 12) / 100)
  }
  return Math.round(scaled / 100)
}

export function formMoneyCents(form: FormData, name: string, empty = 0): number {
  return parseZaMoneyToCents(form.get(name)) ?? empty
}

export function formPercentBps(form: FormData, name: string, empty = 0): number {
  return parseZaPercentToBps(form.get(name)) ?? empty
}

export function formBondTermMonths(form: FormData, name: string): number | null {
  return parseBondTermToMonths(form.get(name))
}
