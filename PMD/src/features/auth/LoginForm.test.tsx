import { describe, expect, it, vi } from 'vitest'
import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { LoginForm } from './LoginForm'
import { renderWithProviders } from '../../test/render'

const { login } = vi.hoisted(() => ({ login: vi.fn() }))

vi.mock('./context', () => ({
  useAuth: () => ({
    login,
    logout: vi.fn(),
    user: null,
    isAuthenticated: false,
    isLoading: false,
  }),
}))

describe('LoginForm', () => {
  it('submits email and password to the auth login', async () => {
    const user = userEvent.setup()
    login.mockResolvedValue(undefined)
    renderWithProviders(<LoginForm />)

    await user.type(screen.getByLabelText('Email'), 'admin@pmd.local')
    await user.type(screen.getByLabelText('Password'), 'password')
    await user.click(screen.getByRole('button', { name: 'Sign in' }))

    expect(login).toHaveBeenCalledWith('admin@pmd.local', 'password')
  })

  it('shows the server error when login is rejected', async () => {
    const user = userEvent.setup()
    login.mockRejectedValue({
      response: { data: { errors: { email: ['The provided credentials are incorrect.'] } } },
    })
    renderWithProviders(<LoginForm />)

    await user.type(screen.getByLabelText('Email'), 'admin@pmd.local')
    await user.type(screen.getByLabelText('Password'), 'wrong')
    await user.click(screen.getByRole('button', { name: 'Sign in' }))

    expect(await screen.findByText('The provided credentials are incorrect.')).toBeInTheDocument()
  })
})
