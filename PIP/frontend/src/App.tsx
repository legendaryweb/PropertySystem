import { Navigate, Route, Routes } from 'react-router-dom'
import type { ReactNode } from 'react'
import { Layout } from './components/ui/Layout'
import { AdminUsersPage } from './features/admin/AdminUsersPage'
import { LoginForm } from './features/auth/LoginForm'
import { useAuth } from './features/auth/context'
import { DashboardPage } from './features/dashboard/DashboardPage'
import { DealDetailPage } from './features/deals/DealDetailPage'
import { DealsPage } from './features/deals/DealsPage'
import { DocumentDetailPage } from './features/documents/DocumentDetailPage'
import { IngestPage } from './features/ingestion/IngestPage'
import { EntityDetailPage } from './features/knowledge/EntityDetailPage'
import { KnowledgePage } from './features/knowledge/KnowledgePage'
import { PropertiesPage } from './features/properties/PropertiesPage'
import { PropertyDetailPage } from './features/properties/PropertyDetailPage'
import { SearchPage } from './features/search/SearchPage'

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
  const { isAuthenticated, isLoading } = useAuth()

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
            <Layout />
          </ProtectedRoute>
        }
      >
        <Route index element={<DashboardPage />} />
        <Route path="properties" element={<PropertiesPage />} />
        <Route path="properties/:id" element={<PropertyDetailPage />} />
        <Route path="deals" element={<DealsPage />} />
        <Route path="deals/:id" element={<DealDetailPage />} />
        <Route path="knowledge" element={<KnowledgePage />} />
        <Route path="knowledge/:type/:id" element={<EntityDetailPage />} />
        <Route path="ingest" element={<IngestPage />} />
        <Route path="search" element={<SearchPage />} />
        <Route path="admin/users" element={<AdminUsersPage />} />
        <Route path="documents/:id" element={<DocumentDetailPage />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
