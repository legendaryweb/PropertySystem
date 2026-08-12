import { Component, type ReactNode } from 'react'

interface Props {
  children: ReactNode
}

interface State {
  hasError: boolean
  error: Error | null
}

export class ErrorBoundary extends Component<Props, State> {
  constructor(props: Props) {
    super(props)
    this.state = { hasError: false, error: null }
  }

  static getDerivedStateFromError(error: Error) {
    return { hasError: true, error }
  }

  componentDidCatch(error: Error, errorInfo: { componentStack: string }) {
    console.error('ErrorBoundary caught an error:', error, errorInfo)
  }

  render() {
    if (this.state.hasError) {
      return (
        <div className="flex min-h-screen items-center justify-center bg-slate-950 p-6">
          <div className="w-full max-w-lg space-y-4 rounded-xl border border-red-500/30 bg-red-950/30 p-8">
            <div className="flex items-center gap-3">
              <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-500/20 text-xl">
                ⚠
              </div>
              <div>
                <h1 className="text-xl font-bold text-red-200">Something went wrong</h1>
                <p className="text-sm text-red-300/80">The application encountered an unexpected error.</p>
              </div>
            </div>

            {this.state.error && (
              <details className="rounded-lg border border-red-500/20 bg-red-950/20 p-4">
                <summary className="cursor-pointer text-sm font-medium text-red-300 hover:text-red-200">
                  Error details
                </summary>
                <pre className="mt-3 overflow-auto text-xs text-red-400">
                  {this.state.error.toString()}
                  {this.state.error.stack && `\n\n${this.state.error.stack}`}
                </pre>
              </details>
            )}

            <button
              type="button"
              onClick={() => {
                this.setState({ hasError: false, error: null })
                window.location.href = '/'
              }}
              className="w-full rounded-lg border border-red-500/40 bg-red-500/10 px-4 py-2.5 text-sm font-medium text-red-200 transition-colors hover:border-red-500/60 hover:bg-red-500/20"
            >
              Return to Dashboard
            </button>
          </div>
        </div>
      )
    }

    return this.props.children
  }
}
