import { Navigate, Route, Routes } from 'react-router-dom'
import type { ReactNode } from 'react'
import { Layout } from '@property-system/ui'
import { LoginForm } from './features/auth/LoginForm'
import { useAuth } from './features/auth/context'
import { HomePage } from './features/home/HomePage'
import { DonationsThresholdPage } from './features/donations/DonationsThresholdPage'
import { EntitiesPage } from './features/entities/EntitiesPage'
import { EntityDetailPage } from './features/entities/EntityDetailPage'
import { LoansPage } from './features/loans/LoansPage'
import { LoanDetailPage } from './features/loans/LoanDetailPage'
import { MoneyPage } from './features/money/MoneyPage'
import { PeoplePage } from './features/people/PeoplePage'
import { PersonalDetailsPage } from './features/people/PersonalDetailsPage'
import { ProfilesPage } from './features/profiles/ProfilesPage'
import { ProfileDetailPage } from './features/profiles/ProfileDetailPage'
import { RulesPage } from './features/rules/RulesPage'
import { ScenarioCalculatorPage } from './features/scenario/ScenarioCalculatorPage'
import { SlipsPage } from './features/slips/SlipsPage'
import { TaxYearsPage } from './features/years/TaxYearsPage'
import { YearEndPackPage } from './features/yearend/YearEndPackPage'
import { AdminUsersPage } from './features/admin/AdminUsersPage'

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
    { to: '/personal-details', label: 'Personal details', icon: '◉' },
    { to: '/slips', label: 'Slips', icon: '▤' },
    { to: '/money', label: 'Money', icon: 'R' },
    { to: '/loans', label: 'Loans', icon: '⇄' },
    { to: '/people', label: 'People and companies', icon: '▣' },
    { to: '/year-end', label: 'Year-end pack', icon: '▣' },
    { to: '/scenario', label: 'What-if', icon: 'Σ' },
    { to: '/donations', label: 'Donations', icon: '⊘' },
    ...(user?.is_admin
      ? [
          { to: '/admin/users', label: 'Users', icon: '⚙' },
          { to: '/rules', label: 'SARS rule proposals', icon: '§' },
        ]
      : []),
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
            <Layout
              appName="TAX"
              appSubtitle="Tax Management"
              appIcon="TX"
              accent="teal"
              navItems={navItems}
              user={user ? { name: user.name, email: user.email } : undefined}
              onLogout={logout}
            />
          </ProtectedRoute>
        }
      >
        <Route index element={<HomePage />} />
        <Route path="personal-details" element={<PersonalDetailsPage />} />
        <Route path="slips" element={<SlipsPage />} />
        <Route path="money" element={<MoneyPage />} />
        <Route path="people" element={<PeoplePage />} />
        <Route path="entities" element={<EntitiesPage />} />
        <Route path="entities/:id" element={<EntityDetailPage />} />
        <Route path="profiles" element={<ProfilesPage />} />
        <Route path="profiles/:id" element={<ProfileDetailPage />} />
        <Route path="loans" element={<LoansPage />} />
        <Route path="loans/:id" element={<LoanDetailPage />} />
        <Route path="years" element={<TaxYearsPage />} />
        <Route path="year-end" element={<YearEndPackPage />} />
        <Route path="scenario" element={<ScenarioCalculatorPage />} />
        <Route path="donations" element={<DonationsThresholdPage />} />
        {user?.is_admin && <Route path="admin/users" element={<AdminUsersPage />} />}
        {user?.is_admin && <Route path="rules" element={<RulesPage />} />}
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
