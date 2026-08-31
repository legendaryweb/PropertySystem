import type { ReactNode } from 'react'

export interface EmptyStateProps {
  title?: string
  description?: ReactNode
  action?: ReactNode
  children?: ReactNode
}

export function EmptyState({ title, description, action, children }: EmptyStateProps) {
  return (
    <div className="rounded-xl border border-slate-800 bg-slate-900 px-6 py-12 text-center">
      {title ? <h2 className="text-lg font-semibold text-white">{title}</h2> : null}
      {description ? (
        <p className={`mx-auto max-w-md text-sm text-slate-400 ${title ? 'mt-2' : ''}`}>{description}</p>
      ) : null}
      {children ? (
        title || description ? (
          <div className="mt-2 text-sm text-slate-400">{children}</div>
        ) : (
          <p className="text-slate-400">{children}</p>
        )
      ) : null}
      {action ? <div className="mt-6 flex justify-center">{action}</div> : null}
    </div>
  )
}
