import { render, screen } from '@testing-library/react'
import { userEvent } from '@testing-library/user-event'
import { describe, it, expect } from 'vitest'
import { ActiveEntityProvider, useActiveEntityContext } from './ActiveEntityContext'

function TestComponent1() {
  const { selectedId, setSelectedId } = useActiveEntityContext()
  return (
    <div>
      <div data-testid="component1-id">{selectedId || 'empty'}</div>
      <button onClick={() => setSelectedId('ent-123')}>Select in Component 1</button>
    </div>
  )
}

function TestComponent2() {
  const { selectedId } = useActiveEntityContext()
  return <div data-testid="component2-id">{selectedId || 'empty'}</div>
}

describe('ActiveEntityContext', () => {
  it('shares selectedId state between components', async () => {
    const user = userEvent.setup()
    
    render(
      <ActiveEntityProvider>
        <TestComponent1 />
        <TestComponent2 />
      </ActiveEntityProvider>
    )

    // Initially both components see empty state
    expect(screen.getByTestId('component1-id')).toHaveTextContent('empty')
    expect(screen.getByTestId('component2-id')).toHaveTextContent('empty')

    // When Component1 updates the state
    await user.click(screen.getByText('Select in Component 1'))

    // Both components see the updated state
    expect(screen.getByTestId('component1-id')).toHaveTextContent('ent-123')
    expect(screen.getByTestId('component2-id')).toHaveTextContent('ent-123')
  })
})
