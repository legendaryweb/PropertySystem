import type { ReactNode } from 'react'
import type { ValueLabel } from '../types'

const styles: Record<ValueLabel, string> = {
  ACTUAL: 'border-emerald-500/30 bg-emerald-950/40 text-emerald-300',
  CALCULATED: 'border-blue-500/30 bg-blue-950/40 text-blue-300',
  PROJECTED: 'border-violet-500/30 bg-violet-950/40 text-violet-300',
  ASSUMED: 'border-slate-500/30 bg-slate-900 text-slate-300',
  WARNING: 'border-amber-500/30 bg-amber-950/40 text-amber-300',
  'REQUIRES REVIEW': 'border-red-500/30 bg-red-950/40 text-red-300',
}

export function ValueLabelBadge({ label }: { label: ValueLabel }) {
  return (
    <span
      className={`inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide ${styles[label]}`}
    >
      {label}
    </span>
  )
}

export function PageLoader({ label = 'Loading…' }: { label?: string }) {
  return (
    <div className="flex h-64 items-center justify-center">
      <div className="flex flex-col items-center gap-3">
        <div className="h-8 w-8 animate-spin rounded-full border-2 border-slate-700 border-t-accent" />
        <p className="text-xs text-slate-500">{label}</p>
      </div>
    </div>
  )
}

export function ErrorPanel({ message = 'Something went wrong.' }: { message?: string }) {
  return (
    <div className="rounded-xl border border-red-500/30 bg-red-950/30 p-6 text-red-300">{message}</div>
  )
}

export function Panel({ title, children }: { title?: string; children: ReactNode }) {
  return (
    <section className="rounded-xl border border-slate-800 bg-slate-900 p-5">
      {title && <h2 className="mb-4 text-sm font-semibold text-white">{title}</h2>}
      {children}
    </section>
  )
}

export function MoneyStat({
  label,
  value,
  hint,
}: {
  label: string
  value: string
  hint?: string
}) {
  return (
    <div className="rounded-lg border border-slate-800 p-3">
      <p className="text-xs text-slate-500">{label}</p>
      <p className="text-lg font-semibold text-white">{value}</p>
      {hint && <p className="mt-1 text-xs text-slate-500">{hint}</p>}
    </div>
  )
}
