import type { ReactNode } from 'react'
import { Button } from './Button'

export interface PageErrorProps {
  title?: string
  message?: ReactNode
  onRetry?: () => void
}

export function PageError({
  title = 'Could not load this page',
  message = 'Something went wrong.',
  onRetry,
}: PageErrorProps) {
  return (
    <div className="rounded-xl border border-red-500/30 bg-red-950/30 px-6 py-8" role="alert">
      <h2 className="text-lg font-semibold text-red-100">{title}</h2>
      <p className="mt-2 text-sm text-red-300">{message}</p>
      {onRetry ? (
        <div className="mt-4">
          <Button type="button" variant="secondary" onClick={onRetry}>
            Retry
          </Button>
        </div>
      ) : null}
    </div>
  )
}
