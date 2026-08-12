import { type ReactNode } from 'react'
import { NavLink, Outlet } from 'react-router-dom'

export interface LayoutProps {
  /** Application name displayed in sidebar */
  appName: string
  /** Short application subtitle/description */
  appSubtitle?: string
  /** Application icon/logo initials (1-2 characters) */
  appIcon: string
  /** Navigation menu items */
  navItems: Array<{
    to: string
    label: string
    icon: string
  }>
  /** User information for footer */
  user?: {
    name: string
    email: string
  }
  /** Logout callback */
  onLogout?: () => void
  /** Loading state for user data */
  isLoadingUser?: boolean
}

export function Layout({
  appName,
  appSubtitle,
  appIcon,
  navItems,
  user,
  onLogout,
  isLoadingUser = false,
}: LayoutProps) {
  return (
    <div className="flex min-h-screen bg-slate-950">
      <aside className="flex w-64 flex-col border-r border-slate-800 bg-slate-925">
        <div className="border-b border-slate-800 px-6 py-5">
          <div className="flex items-center gap-3">
            <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-600 text-sm font-bold text-white">
              {appIcon}
            </div>
            <div>
              <h1 className="text-sm font-semibold text-white">{appName}</h1>
              {appSubtitle && <p className="text-xs text-slate-500">{appSubtitle}</p>}
            </div>
          </div>
        </div>

        <nav className="flex-1 space-y-1 px-3 py-4">
          {navItems.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.to === '/'}
              className={({ isActive }) =>
                `flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors ${
                  isActive
                    ? 'bg-slate-800 text-white'
                    : 'text-slate-400 hover:bg-slate-850 hover:text-slate-200'
                }`
              }
            >
              <span className="text-slate-500">{item.icon}</span>
              {item.label}
            </NavLink>
          ))}
        </nav>

        <div className="border-t border-slate-800 px-4 py-4">
          {isLoadingUser ? (
            <p className="text-xs text-slate-500">Loading…</p>
          ) : user ? (
            <div className="space-y-2">
              <div>
                <p className="truncate text-sm font-medium text-slate-200">{user.name}</p>
                <p className="truncate text-xs text-slate-500">{user.email}</p>
              </div>
              {onLogout && (
                <button
                  type="button"
                  onClick={onLogout}
                  className="w-full rounded-md border border-slate-700 px-3 py-1.5 text-xs text-slate-400 transition-colors hover:border-slate-600 hover:text-slate-200"
                >
                  Sign out
                </button>
              )}
            </div>
          ) : null}
        </div>
      </aside>

      <main className="flex-1 overflow-auto">
        <div className="mx-auto max-w-7xl px-6 py-8">
          <Outlet />
        </div>
      </main>
    </div>
  )
}

export interface PageHeaderProps {
  title: string
  subtitle?: string
  actions?: ReactNode
}

export function PageHeader({ title, subtitle, actions }: PageHeaderProps) {
  return (
    <div className="mb-6 flex items-start justify-between">
      <div>
        <h1 className="text-2xl font-bold text-white">{title}</h1>
        {subtitle && <p className="mt-1 text-sm text-slate-400">{subtitle}</p>}
      </div>
      {actions && <div className="flex gap-2">{actions}</div>}
    </div>
  )
}
