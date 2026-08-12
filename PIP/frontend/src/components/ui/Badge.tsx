import type { ReactNode } from 'react'

type BadgeVariant = 'default' | 'fact' | 'observation' | 'ai' | 'success' | 'warning' | 'danger' | 'info'

interface BadgeProps {
  children: ReactNode
  variant?: BadgeVariant
  className?: string
}

const variantStyles: Record<BadgeVariant, string> = {
  default: 'border-slate-600 bg-slate-800 text-slate-300',
  fact: 'border-blue-500/40 bg-fact-muted text-blue-300',
  observation: 'border-amber-500/40 bg-observation-muted text-amber-300',
  ai: 'border-purple-500/40 bg-ai-muted text-purple-300',
  success: 'border-green-500/40 bg-green-950 text-green-300',
  warning: 'border-amber-500/40 bg-amber-950 text-amber-300',
  danger: 'border-red-500/40 bg-red-950 text-red-300',
  info: 'border-slate-600/40 bg-slate-800/50 text-slate-300',
}

export function Badge({ children, variant = 'default', className = '' }: BadgeProps) {
  return (
    <span
      className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium ${variantStyles[variant]} ${className}`}
    >
      {children}
    </span>
  )
}
