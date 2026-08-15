import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { LoginForm } from './LoginForm'

const { loginMock } = vi.hoisted(() => ({ loginMock: vi.fn() }))

vi.mock('./context', () => ({
  useAuth: () => ({ login: loginMock }),
}))

describe('LoginForm', () => {
  beforeEach(() => {
    loginMock.mockReset()
  })

  it('submits the entered credentials', async () => {
    loginMock.mockResolvedValue(undefined)
    render(<LoginForm />)

    await userEvent.type(screen.getByLabelText('Email'), 'admin@pip.local')
    await userEvent.type(screen.getByLabelText('Password'), 'password')
    await userEvent.click(screen.getByRole('button', { name: /sign in/i }))

    expect(loginMock).toHaveBeenCalledWith('admin@pip.local', 'password')
  })

  it('shows a server-side error message on failed login', async () => {
    loginMock.mockRejectedValue({
      response: { data: { errors: { email: ['The provided credentials are incorrect.'] } } },
    })
    render(<LoginForm />)

    await userEvent.type(screen.getByLabelText('Email'), 'bad@pip.local')
    await userEvent.type(screen.getByLabelText('Password'), 'wrong')
    await userEvent.click(screen.getByRole('button', { name: /sign in/i }))

    expect(
      await screen.findByText('The provided credentials are incorrect.'),
    ).toBeInTheDocument()
  })

  it('shows a fallback error message when the error shape is unexpected', async () => {
    loginMock.mockRejectedValue(new Error('boom'))
    render(<LoginForm />)

    await userEvent.type(screen.getByLabelText('Email'), 'bad@pip.local')
    await userEvent.type(screen.getByLabelText('Password'), 'wrong')
    await userEvent.click(screen.getByRole('button', { name: /sign in/i }))

    expect(
      await screen.findByText('Login failed. Please check your credentials.'),
    ).toBeInTheDocument()
  })
})
