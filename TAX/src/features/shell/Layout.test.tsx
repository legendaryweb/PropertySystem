import { describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { Layout } from '@property-system/ui'

describe('shared Layout', () => {
  it('collapses the sidebar and toggles theme', async () => {
    const user = userEvent.setup()
    render(
      <MemoryRouter>
        <Routes>
          <Route
            element={
              <Layout
                appName="TAX"
                appSubtitle="Tax Management"
                appIcon="TX"
                accent="teal"
                navItems={[{ to: '/', label: 'Home', icon: '⌂' }]}
                user={{ name: 'Darren', email: 'd@tax.local' }}
              />
            }
          >
            <Route index element={<div>home body</div>} />
          </Route>
        </Routes>
      </MemoryRouter>,
    )

    expect(screen.getByText('TAX')).toBeInTheDocument()
    expect(screen.getByText('Home')).toBeInTheDocument()
    expect(screen.getByText('home body')).toBeInTheDocument()

    await user.click(screen.getByLabelText('Collapse sidebar'))
    expect(screen.queryByText('TAX')).not.toBeInTheDocument()

    await user.click(screen.getByLabelText('Switch to light theme'))
    expect(document.documentElement.dataset.theme).toBe('light')
    expect(document.documentElement.dataset.accent).toBe('teal')
  })
})
