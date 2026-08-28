import { describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { Layout } from '@property-system/ui'

describe('shared Layout', () => {
  it('uses the amber PMD accent and collapses the sidebar', async () => {
    const user = userEvent.setup()
    render(
      <MemoryRouter>
        <Routes>
          <Route
            element={
              <Layout
                appName="PMD"
                appSubtitle="Property Management"
                appIcon="PM"
                accent="amber"
                navItems={[{ to: '/', label: 'Home', icon: '⌂' }]}
                user={{ name: 'Darren', email: 'admin@pmd.local' }}
              />
            }
          >
            <Route index element={<div>home body</div>} />
          </Route>
        </Routes>
      </MemoryRouter>,
    )

    expect(screen.getByText('PMD')).toBeInTheDocument()
    expect(screen.getByText('Home')).toBeInTheDocument()
    expect(screen.getByText('home body')).toBeInTheDocument()
    expect(document.documentElement.dataset.accent).toBe('amber')

    await user.click(screen.getByLabelText('Collapse sidebar'))
    expect(screen.queryByText('PMD')).not.toBeInTheDocument()
  })
})
