import type { ReactNode } from 'react'
import { PageError, PageLoader } from '@property-system/ui'
import type { ValueLabel } from '../types'

const styles: Record<ValueLabel, string> = {
  CALCULATED: 'border-blue-500/30 bg-blue-950/40 text-blue-300',
  PROJECTED: 'border-violet-500/30 bg-violet-950/40 text-violet-300',
  WARNING: 'border-amber-500/30 bg-amber-950/40 text-amber-300',
  'REQUIRES REVIEW': 'border-red-500/30 bg-red-950/40 text-red-300',
}

/**
 * The K §18 value-provenance badge. Never rendered without its wording where
 * the label demands it — the parent supplies the accompanying explanation.
 */
export function ValueLabelBadge({ label }: { label: ValueLabel }) {
  return (
    <span
      className={`inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide ${styles[label]}`}
    >
      {label}
    </span>
  )
}

export { EmptyState, PageError, PageLoader } from '@property-system/ui'

export function QueryStatus({
  isLoading,
  error,
  onRetry,
  errorTitle,
  children,
}: {
  isLoading: boolean
  error: unknown
  onRetry?: () => void
  errorTitle: string
  children: ReactNode
}) {
  if (isLoading) return <PageLoader />
  if (error) {
    return (
      <PageError
        title={errorTitle}
        message="Check your connection and try again."
        onRetry={onRetry}
      />
    )
  }
  return children
}

export function ErrorPanel({ message = 'Something went wrong.' }: { message?: string }) {
  return (
    <div className="rounded-xl border border-red-500/30 bg-red-950/30 p-6 text-red-300">
      {message}
    </div>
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
