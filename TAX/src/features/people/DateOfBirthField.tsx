import { useEffect, useState } from 'react'
import {
  dayOptions,
  monthOptions,
  parseIsoDate,
  SELECT_CLASS,
  toIsoDate,
  yearOptions,
} from './particulars'

export function DateOfBirthField({
  name,
  value,
  onChange,
}: {
  name: string
  value?: string | null
  onChange?: (iso: string) => void
}) {
  const parsed = parseIsoDate(value)
  const [day, setDay] = useState(parsed?.day ?? '')
  const [month, setMonth] = useState(parsed?.month ?? '')
  const [year, setYear] = useState(parsed?.year ?? '')

  useEffect(() => {
    const next = parseIsoDate(value)
    if (!next) return
    setDay(next.day)
    setMonth(next.month)
    setYear(next.year)
  }, [value])

  function update(next: { year?: string; month?: string; day?: string }) {
    const nextYear = next.year ?? year
    const nextMonth = next.month ?? month
    const nextDay = next.day ?? day
    setYear(nextYear)
    setMonth(nextMonth)
    setDay(nextDay)
    const iso = toIsoDate(nextYear, nextMonth, nextDay)
    if (iso) onChange?.(iso)
  }

  return (
    <div className="space-y-1.5 sm:col-span-2">
      <span className="block text-sm font-medium text-slate-300">Date of birth</span>
      <div className="grid grid-cols-3 gap-2">
        <select
          id={`${name}-day`}
          aria-label="Day of birth"
          value={day}
          onChange={(e) => update({ day: e.target.value })}
          className={SELECT_CLASS}
        >
          <option value="">Day</option>
          {dayOptions().map((option) => (
            <option key={option} value={option}>
              {Number(option)}
            </option>
          ))}
        </select>
        <select
          id={`${name}-month`}
          aria-label="Month of birth"
          value={month}
          onChange={(e) => update({ month: e.target.value })}
          className={SELECT_CLASS}
        >
          <option value="">Month</option>
          {monthOptions().map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
        <select
          id={`${name}-year`}
          aria-label="Year of birth"
          value={year}
          onChange={(e) => update({ year: e.target.value })}
          className={SELECT_CLASS}
        >
          <option value="">Year</option>
          {yearOptions().map((option) => (
            <option key={option} value={option}>
              {option}
            </option>
          ))}
        </select>
      </div>
      <input type="hidden" name={name} value={toIsoDate(year, month, day)} />
      <p className="text-xs text-slate-500">
        ITR12 uses this for age rebates (under 65, 65–74, 75+). Choose day, month and year.
      </p>
    </div>
  )
}
