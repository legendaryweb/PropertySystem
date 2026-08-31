import { describe, expect, it, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { EmptyState, Page, PageError, PageHeader } from '@property-system/ui'

describe('kit EmptyState', () => {
  it('renders a title, description and action without looking like an error', () => {
    render(
      <EmptyState
        title="No ownership entities yet"
        description="Create an entity to start."
        action={<button type="button">Add an entity</button>}
      />,
    )

    expect(screen.getByRole('heading', { name: 'No ownership entities yet' })).toBeInTheDocument()
    expect(screen.getByText('Create an entity to start.')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Add an entity' })).toBeInTheDocument()
    expect(screen.queryByRole('alert')).not.toBeInTheDocument()
  })
})

describe('kit PageError', () => {
  it('renders an inline page error with retry, not a toast-only failure', async () => {
    const user = userEvent.setup()
    const onRetry = vi.fn()
    render(
      <PageError title="Could not load ownership entities" message="Check your connection." onRetry={onRetry} />,
    )

    expect(screen.getByRole('alert')).toBeInTheDocument()
    expect(screen.getByText('Could not load ownership entities')).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'Retry' }))
    expect(onRetry).toHaveBeenCalled()
  })
})

describe('kit Page', () => {
  it('always shows the page header around the body', () => {
    render(
      <Page title="Ownership entities" subtitle="Access is by grant.">
        <EmptyState title="No ownership entities yet" />
      </Page>,
    )

    expect(screen.getByRole('heading', { name: 'Ownership entities' })).toBeInTheDocument()
    expect(screen.getByText('Access is by grant.')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'No ownership entities yet' })).toBeInTheDocument()
  })
})

describe('kit PageHeader', () => {
  it('renders title and optional action', () => {
    render(<PageHeader title="Home" actions={<button type="button">Add</button>} />)
    expect(screen.getByRole('heading', { name: 'Home' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Add' })).toBeInTheDocument()
  })
})
