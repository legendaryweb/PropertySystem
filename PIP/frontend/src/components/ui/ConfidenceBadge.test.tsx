import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { ConfidenceBadge } from './ConfidenceBadge'

describe('ConfidenceBadge', () => {
  it('renders the presentation level label when a level is supplied', () => {
    render(<ConfidenceBadge level="fact" value={0.95} />)

    expect(screen.getByText('Fact')).toBeInTheDocument()
  })

  it('falls back to numeric confidence when no level is supplied', () => {
    render(<ConfidenceBadge value={0.85} />)

    expect(screen.getByText('High')).toBeInTheDocument()
    expect(screen.getByText('(85%)')).toBeInTheDocument()
  })

  it('hides the percentage when showValue is false', () => {
    render(<ConfidenceBadge level="uncertain" value={0.5} showValue={false} />)

    expect(screen.getByText('Uncertain')).toBeInTheDocument()
    expect(screen.queryByText(/\(/)).not.toBeInTheDocument()
  })

  it('renders the unsupported level for zero evidence', () => {
    render(<ConfidenceBadge level="unsupported" value={0} />)

    expect(screen.getByText('Unsupported')).toBeInTheDocument()
  })
})
