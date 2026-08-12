import type { ReactNode } from 'react'

interface StatCardProps {
  label: string
  value: string | number
  subtitle?: string
  icon?: ReactNode
  accent?: 'blue' | 'amber' | 'purple' | 'green' | 'red' | 'slate'
}

const accentStyles = {
  blue: 'border-blue-500/30 bg-blue-500/5 text-blue-400',
  amber: 'border-amber-500/30 bg-amber-500/5 text-amber-400',
  purple: 'border-purple-500/30 bg-purple-500/5 text-purple-400',
  green: 'border-green-500/30 bg-green-500/5 text-green-400',
  red: 'border-red-500/30 bg-red-500/5 text-red-400',
  slate: 'border-slate-700 bg-slate-850 text-slate-400',
}

export function StatCard({ label, value, subtitle, icon, accent = 'slate' }: StatCardProps) {
  return (
    <div className={`rounded-xl border p-5 transition-all hover:scale-[1.02] hover:shadow-lg ${accentStyles[accent]}`}>
      <div className="flex items-start justify-between">
        <div>
          <p className="text-xs font-medium uppercase tracking-wider text-slate-500">{label}</p>
          <p className="mt-2 text-3xl font-bold text-white">{value}</p>
          {subtitle && <p className="mt-1 text-xs text-slate-500">{subtitle}</p>}
        </div>
        {icon && <div className="text-2xl opacity-60">{icon}</div>}
      </div>
    </div>
  )
}
