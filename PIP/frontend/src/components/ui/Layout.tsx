import { Layout as UILayout } from '@property-system/ui'
import { useAuth } from '../../features/auth/context'

const navItems = [
  { to: '/', label: 'Dashboard', icon: '◈' },
  { to: '/properties', label: 'Properties', icon: '🏠' },
  { to: '/deals', label: 'Deals', icon: '◆' },
  { to: '/knowledge', label: 'Knowledge', icon: '◇' },
  { to: '/ingest', label: 'Ingest', icon: '↑' },
  { to: '/search', label: 'Search', icon: '⌕' },
]

export function Layout() {
  const { user, logout, isLoading } = useAuth()

  return (
    <UILayout
      appName="Property Intel"
      appSubtitle="Intelligence Platform"
      appIcon="PI"
      navItems={navItems}
      user={user ?? undefined}
      onLogout={logout}
      isLoadingUser={isLoading}
    />
  )
}
