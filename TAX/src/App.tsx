import { Navigate, Route, Routes } from 'react-router-dom'
import type { ReactNode } from 'react'
import { Layout } from '@property-system/ui'
import { LoginForm } from './features/auth/LoginForm'
import { useAuth } from './features/auth/context'
import { DashboardPage } from './features/dashboard/DashboardPage'
import { DonationsThresholdPage } from './features/donations/DonationsThresholdPage'
import { EntitiesPage } from './features/entities/EntitiesPage'
import { EntityDetailPage } from './features/entities/EntityDetailPage'
import { LoansPage } from './features/loans/LoansPage'
import { LoanDetailPage } from './features/loans/LoanDetailPage'
import { ProfilesPage } from './features/profiles/ProfilesPage'
import { ProfileDetailPage } from './features/profiles/ProfileDetailPage'
import { RulesPage } from './features/rules/RulesPage'
import { ScenarioCalculatorPage } from './features/scenario/ScenarioCalculatorPage'
import { TaxYearsPage } from './features/years/TaxYearsPage'

function ProtectedRoute({ children }: { children: ReactNode }) {
  const { isAuthenticated, isLoading } = useAuth()

  if (isLoading) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-slate-950">
        <div className="h-8 w-8 animate-spin rounded-full border-2 border-slate-700 border-t-blue-500" />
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
    { to: '/', label: 'Tax Health', icon: '◈' },
    { to: '/entities', label: 'Entities', icon: '▣' },
    { to: '/profiles', label: 'Profiles', icon: '◇' },
    { to: '/loans', label: 'Loans', icon: '⇄' },
    { to: '/years', label: 'Tax Years', icon: '▤' },
    { to: '/scenario', label: 'Scenario', icon: 'Σ' },
    { to: '/donations', label: 'Donations', icon: '⊘' },
    ...(user?.is_admin ? [{ to: '/rules', label: 'Rules', icon: '§' }] : []),
  ]

  return (
    <Routes>
      <Route
        path="/login"
        element={
          isLoading ? (
            <div className="flex min-h-screen items-center justify-center bg-slate-950">
              <div className="h-8 w-8 animate-spin rounded-full border-2 border-slate-700 border-t-blue-500" />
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
            <Layout
              appName="TAX"
              appSubtitle="Tax Intelligence"
              appIcon="TX"
              navItems={navItems}
              user={user ? { name: user.name, email: user.email } : undefined}
              onLogout={logout}
            />
          </ProtectedRoute>
        }
      >
        <Route index element={<DashboardPage />} />
        <Route path="entities" element={<EntitiesPage />} />
        <Route path="entities/:id" element={<EntityDetailPage />} />
        <Route path="profiles" element={<ProfilesPage />} />
        <Route path="profiles/:id" element={<ProfileDetailPage />} />
        <Route path="loans" element={<LoansPage />} />
        <Route path="loans/:id" element={<LoanDetailPage />} />
        <Route path="years" element={<TaxYearsPage />} />
        <Route path="scenario" element={<ScenarioCalculatorPage />} />
        <Route path="donations" element={<DonationsThresholdPage />} />
        {user?.is_admin && <Route path="rules" element={<RulesPage />} />}
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
