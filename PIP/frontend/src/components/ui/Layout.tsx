import { NavLink, Outlet } from 'react-router-dom'
import { useAuth } from '../../features/auth/context'

const navItems = [
  { to: '/', label: 'Dashboard', icon: '◈' },
  { to: '/deals', label: 'Deals', icon: '◆' },
  { to: '/knowledge', label: 'Knowledge', icon: '◇' },
  { to: '/ingest', label: 'Ingest', icon: '↑' },
  { to: '/search', label: 'Search', icon: '⌕' },
]

export function Layout() {
  const { user, logout, isLoading } = useAuth()

  return (
    <div className="flex min-h-screen bg-slate-950">
      <aside className="flex w-64 flex-col border-r border-slate-800 bg-slate-925">
        <div className="border-b border-slate-800 px-6 py-5">
          <div className="flex items-center gap-3">
            <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-600 text-sm font-bold text-white">
              PI
            </div>
            <div>
              <h1 className="text-sm font-semibold text-white">Property Intel</h1>
              <p className="text-xs text-slate-500">Intelligence Platform</p>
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
          {isLoading ? (
            <p className="text-xs text-slate-500">Loading…</p>
          ) : user ? (
            <div className="space-y-2">
              <div>
                <p className="truncate text-sm font-medium text-slate-200">{user.name}</p>
                <p className="truncate text-xs text-slate-500">{user.email}</p>
              </div>
              <button
                type="button"
                onClick={() => logout()}
                className="w-full rounded-md border border-slate-700 px-3 py-1.5 text-xs text-slate-400 transition-colors hover:border-slate-600 hover:text-slate-200"
              >
                Sign out
              </button>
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
