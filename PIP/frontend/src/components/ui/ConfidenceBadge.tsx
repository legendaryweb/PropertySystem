import type { ConfidenceLevel } from '../../types'
import { confidenceLevel } from '../../types'

interface ConfidenceBadgeProps {
  value: number
  showValue?: boolean
  className?: string
}

const levelStyles: Record<ConfidenceLevel, string> = {
  high: 'border-green-500/40 bg-green-950 text-green-300',
  medium: 'border-amber-500/40 bg-amber-950 text-amber-300',
  low: 'border-red-500/40 bg-red-950 text-red-300',
}

const levelLabels: Record<ConfidenceLevel, string> = {
  high: 'High',
  medium: 'Medium',
  low: 'Low',
}

export function ConfidenceBadge({ value, showValue = true, className = '' }: ConfidenceBadgeProps) {
  const numValue = Number(value)
  const level = confidenceLevel(numValue)

  return (
    <span
      className={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium ${levelStyles[level]} ${className}`}
    >
      <span className="h-1.5 w-1.5 rounded-full bg-current" />
      {levelLabels[level]}
      {showValue && !Number.isNaN(numValue) && (
        <span className="opacity-70">({(numValue * 100).toFixed(0)}%)</span>
      )}
    </span>
  )
}
