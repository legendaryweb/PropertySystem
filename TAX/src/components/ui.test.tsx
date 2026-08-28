import { describe, expect, it } from 'vitest'
import { render, screen } from '@testing-library/react'
import { EmptyState, ErrorPanel, ValueLabelBadge } from './ui'

describe('ValueLabelBadge', () => {
  it('renders a CALCULATED label', () => {
    render(<ValueLabelBadge label="CALCULATED" />)
    expect(screen.getByText('CALCULATED')).toBeInTheDocument()
  })

  it('renders the spaced REQUIRES REVIEW label verbatim', () => {
    render(<ValueLabelBadge label="REQUIRES REVIEW" />)
    expect(screen.getByText('REQUIRES REVIEW')).toBeInTheDocument()
  })
})

describe('ErrorPanel', () => {
  it('shows the provided message', () => {
    render(<ErrorPanel message="boom" />)
    expect(screen.getByText('boom')).toBeInTheDocument()
  })

  it('falls back to a default message', () => {
    render(<ErrorPanel />)
    expect(screen.getByText('Something went wrong.')).toBeInTheDocument()
  })
})

describe('EmptyState', () => {
  it('renders its children', () => {
    render(<EmptyState>Nothing here</EmptyState>)
    expect(screen.getByText('Nothing here')).toBeInTheDocument()
  })
})
