import { useEffect, useState, type ReactNode } from 'react'
import { NavLink, Outlet } from 'react-router-dom'

export type ShellAccent = 'blue' | 'teal' | 'amber'
export type ShellTheme = 'dark' | 'light'

export interface LayoutProps {
  appName: string
  appSubtitle?: string
  appIcon: string
  navItems: Array<{
    to: string
    label: string
    icon: string
  }>
  user?: {
    name: string
    email: string
  }
  onLogout?: () => void
  isLoadingUser?: boolean
  accent?: ShellAccent
}

const THEME_KEY = 'ps-theme'
const COLLAPSE_KEY = 'ps-nav-collapsed'

function readTheme(): ShellTheme {
  try {
    return localStorage.getItem(THEME_KEY) === 'light' ? 'light' : 'dark'
  } catch {
    return 'dark'
  }
}

function readCollapsed(): boolean {
  try {
    return localStorage.getItem(COLLAPSE_KEY) === '1'
  } catch {
    return false
  }
}

export function Layout({
  appName,
  appSubtitle,
  appIcon,
  navItems,
  user,
  onLogout,
  isLoadingUser = false,
  accent = 'blue',
}: LayoutProps) {
  const [theme, setTheme] = useState<ShellTheme>(readTheme)
  const [collapsed, setCollapsed] = useState(readCollapsed)

  useEffect(() => {
    document.documentElement.dataset.theme = theme
    document.documentElement.dataset.accent = accent
    try {
      localStorage.setItem(THEME_KEY, theme)
    } catch {
      /* ignore quota */
    }
  }, [theme, accent])

  useEffect(() => {
    try {
      localStorage.setItem(COLLAPSE_KEY, collapsed ? '1' : '0')
    } catch {
      /* ignore quota */
    }
  }, [collapsed])

  return (
    <div className="flex min-h-screen bg-slate-950">
      <aside
        className={`flex flex-col border-r border-slate-800 bg-slate-925 transition-[width] ${
          collapsed ? 'w-16' : 'w-64'
        }`}
      >
        <div className="flex items-center gap-3 border-b border-slate-800 px-3 py-5">
          <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-accent text-sm font-bold text-white">
            {appIcon}
          </div>
          {!collapsed && (
            <div className="min-w-0">
              <h1 className="truncate text-sm font-semibold text-white">{appName}</h1>
              {appSubtitle && <p className="truncate text-xs text-slate-500">{appSubtitle}</p>}
            </div>
          )}
        </div>

        <nav className="flex-1 space-y-1 px-2 py-4">
          {navItems.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.to === '/'}
              title={item.label}
              className={({ isActive }) =>
                `flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors ${
                  isActive
                    ? 'bg-slate-800 text-white'
                    : 'text-slate-400 hover:bg-slate-850 hover:text-slate-200'
                }`
              }
            >
              <span className="w-4 shrink-0 text-center text-slate-500">{item.icon}</span>
              {!collapsed && <span className="truncate">{item.label}</span>}
            </NavLink>
          ))}
        </nav>

        <div className="space-y-2 border-t border-slate-800 px-2 py-3">
          <div className={`flex ${collapsed ? 'flex-col' : 'flex-row'} gap-1`}>
            <button
              type="button"
              onClick={() => setTheme((current) => (current === 'dark' ? 'light' : 'dark'))}
              className="rounded-md border border-slate-700 px-2 py-1.5 text-xs text-slate-400 hover:text-slate-200"
              aria-label={theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'}
            >
              {collapsed ? (theme === 'dark' ? '☀' : '☾') : theme === 'dark' ? 'Light' : 'Dark'}
            </button>
            <button
              type="button"
              onClick={() => setCollapsed((current) => !current)}
              className="rounded-md border border-slate-700 px-2 py-1.5 text-xs text-slate-400 hover:text-slate-200"
              aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
            >
              {collapsed ? '»' : '«'}
            </button>
          </div>
          {isLoadingUser ? (
            <p className="px-1 text-xs text-slate-500">Loading…</p>
          ) : user ? (
            <div className="space-y-2 px-1">
              {!collapsed && (
                <div>
                  <p className="truncate text-sm font-medium text-slate-200">{user.name}</p>
                  <p className="truncate text-xs text-slate-500">{user.email}</p>
                </div>
              )}
              {onLogout && (
                <button
                  type="button"
                  onClick={onLogout}
                  className="w-full rounded-md border border-slate-700 px-3 py-1.5 text-xs text-slate-400 transition-colors hover:border-slate-600 hover:text-slate-200"
                >
                  {collapsed ? 'Out' : 'Sign out'}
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
    <div className="mb-6 flex items-start justify-between gap-4">
      <div>
        <h1 className="text-2xl font-bold text-white">{title}</h1>
        {subtitle && <p className="mt-1 text-sm text-slate-400">{subtitle}</p>}
      </div>
      {actions && <div className="flex flex-wrap items-center justify-end gap-2">{actions}</div>}
    </div>
  )
}

export interface PageProps extends PageHeaderProps {
  children: ReactNode
}

export function Page({ title, subtitle, actions, children }: PageProps) {
  return (
    <div className="space-y-6">
      <PageHeader title={title} subtitle={subtitle} actions={actions} />
      {children}
    </div>
  )
}
