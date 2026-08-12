import { Routes, Route } from 'react-router-dom'
import { Layout, PageHeader, Heading, Text } from '@property-system/ui'

function HomePage() {
  return (
    <>
      <PageHeader
        title="PMD"
        subtitle="Property Management Data"
      />
      <div className="mx-auto max-w-4xl px-6 py-12">
        <div className="rounded-lg border border-slate-800 bg-slate-900 p-8 text-center">
          <Heading>Coming Soon</Heading>
          <Text className="mt-4 text-slate-400">
            Property management data interface is under development.
          </Text>
        </div>
      </div>
    </>
  )
}

export default function App() {
  return (
    <Routes>
      <Route
        element={
          <Layout
            appName="PMD"
            appSubtitle="Property Management Data"
            appIcon="PM"
            navItems={[
              { to: '/', label: 'Home', icon: '🏠' }
            ]}
          />
        }
      >
        <Route index element={<HomePage />} />
      </Route>
    </Routes>
  )
}
