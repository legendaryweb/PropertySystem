import { Navigate, Route, Routes } from 'react-router-dom'
import type { ReactNode } from 'react'
import { Layout } from '@property-system/ui'
import { LoginForm } from './features/auth/LoginForm'
import { useAuth } from './features/auth/context'
import { HomePage } from './features/home/HomePage'
import { EntitiesPage } from './features/entities/EntitiesPage'
import { EntityDetailPage } from './features/entities/EntityDetailPage'
import { PropertiesPage } from './features/properties/PropertiesPage'
import { PropertyDetailPage } from './features/properties/PropertyDetailPage'
import { BondsPage } from './features/bonds/BondsPage'
import { BondDetailPage } from './features/bonds/BondDetailPage'
import { MoneyPage } from './features/money/MoneyPage'
import { TenantsPage } from './features/tenants/TenantsPage'
import { ScenarioPage } from './features/scenario/ScenarioPage'
import { SettingsPage } from './features/settings/SettingsPage'
import { ReviewPage } from './features/review/ReviewPage'
import { AdminUsersPage } from './features/admin/AdminUsersPage'
import { ComplexesPage } from './features/complexes/ComplexesPage'
import { DocumentsPage } from './features/documents/DocumentsPage'
import { PartiesPage } from './features/people/PartiesPage'
import { ActiveEntityProvider } from './features/entities/ActiveEntityContext'

function ProtectedRoute({ children }: { children: ReactNode }) {
  const { isAuthenticated, isLoading } = useAuth()

  if (isLoading) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-slate-950">
        <div className="h-8 w-8 animate-spin rounded-full border-2 border-slate-700 border-t-accent" />
      </div>
    )
  }

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />
  }

  return children
}

export default function App() {
  const { isAuthenticated, isLoading, user, logout } = useAuth()

  const navItems = [
    { to: '/', label: 'Home', icon: '⌂' },
    { to: '/entities', label: 'Entities', icon: '▣' },
    { to: '/properties', label: 'Properties', icon: '⌂' },
    { to: '/complexes', label: 'Complexes', icon: '▦' },
    { to: '/bonds', label: 'Bonds', icon: '⇄' },
    { to: '/money', label: 'Money', icon: 'R' },
    { to: '/tenants', label: 'Tenants', icon: '◉' },
    { to: '/people', label: 'People', icon: '☺' },
    { to: '/documents', label: 'Documents', icon: '▤' },
    { to: '/review', label: 'Review', icon: '▤' },
    { to: '/scenario', label: 'What-if', icon: 'Σ' },
    { to: '/settings', label: 'Settings', icon: '⚙' },
    ...(user?.is_admin ? [{ to: '/admin/users', label: 'Users', icon: '⚙' }] : []),
  ]

  return (
    <Routes>
      <Route
        path="/login"
        element={
          isLoading ? (
            <div className="flex min-h-screen items-center justify-center bg-slate-950">
              <div className="h-8 w-8 animate-spin rounded-full border-2 border-slate-700 border-t-accent" />
            </div>
          ) : isAuthenticated ? (
            <Navigate to="/" replace />
          ) : (
            <LoginForm />
          )
        }
      />
      <Route
        element={
          <ProtectedRoute>
            <ActiveEntityProvider>
              <Layout
                appName="PMD"
                appSubtitle="Property Management"
                appIcon="PM"
                accent="amber"
                navItems={navItems}
                user={user ? { name: user.name, email: user.email } : undefined}
                onLogout={logout}
              />
            </ActiveEntityProvider>
          </ProtectedRoute>
        }
      >
        <Route index element={<HomePage />} />
        <Route path="entities" element={<EntitiesPage />} />
        <Route path="entities/:id" element={<EntityDetailPage />} />
        <Route path="properties" element={<PropertiesPage />} />
        <Route path="properties/:id" element={<PropertyDetailPage />} />
        <Route path="complexes" element={<ComplexesPage />} />
        <Route path="bonds" element={<BondsPage />} />
        <Route path="bonds/:id" element={<BondDetailPage />} />
        <Route path="money" element={<MoneyPage />} />
        <Route path="tenants" element={<TenantsPage />} />
        <Route path="people" element={<PartiesPage />} />
        <Route path="documents" element={<DocumentsPage />} />
        <Route path="review" element={<ReviewPage />} />
        <Route path="scenario" element={<ScenarioPage />} />
        <Route path="settings" element={<SettingsPage />} />
        {user?.is_admin && <Route path="admin/users" element={<AdminUsersPage />} />}
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
