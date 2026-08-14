import type { ConfidenceLevel, PresentationLevel } from '../../types'
import { confidenceLevel } from '../../types'

interface ConfidenceBadgeProps {
  value?: number
  level?: PresentationLevel | null
  showValue?: boolean
  className?: string
}

const numericStyles: Record<ConfidenceLevel, string> = {
  high: 'border-green-500/40 bg-green-950 text-green-300',
  medium: 'border-amber-500/40 bg-amber-950 text-amber-300',
  low: 'border-red-500/40 bg-red-950 text-red-300',
}

const numericLabels: Record<ConfidenceLevel, string> = {
  high: 'High',
  medium: 'Medium',
  low: 'Low',
}

const presentationStyles: Record<PresentationLevel, string> = {
  fact: 'border-emerald-500/40 bg-emerald-950 text-emerald-300',
  likely: 'border-green-500/40 bg-green-950 text-green-300',
  uncertain: 'border-amber-500/40 bg-amber-950 text-amber-300',
  speculative: 'border-orange-500/40 bg-orange-950 text-orange-300',
  unsupported: 'border-red-500/40 bg-red-950 text-red-300',
}

const presentationLabels: Record<PresentationLevel, string> = {
  fact: 'Fact',
  likely: 'Likely',
  uncertain: 'Uncertain',
  speculative: 'Speculative',
  unsupported: 'Unsupported',
}

export function ConfidenceBadge({ value, level, showValue = true, className = '' }: ConfidenceBadgeProps) {
  const numValue = Number(value)
  const style = level ? presentationStyles[level] : numericStyles[confidenceLevel(numValue)]
  const label = level ? presentationLabels[level] : numericLabels[confidenceLevel(numValue)]

  return (
    <span
      className={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium ${style} ${className}`}
    >
      <span className="h-1.5 w-1.5 rounded-full bg-current" />
      {label}
      {showValue && !Number.isNaN(numValue) && (
        <span className="opacity-70">({(numValue * 100).toFixed(0)}%)</span>
      )}
    </span>
  )
}
