import { beforeEach, describe, expect, it, vi } from 'vitest'
import { initCsrf, resetCsrf } from './client'

const mocks = vi.hoisted(() => {
  const get = vi.fn()
  let reject: ((error: unknown) => unknown) | null = null

  const instance = {
    get,
    create: vi.fn(() => instance),
    interceptors: {
      response: {
        use: (_ok: unknown, onReject: (error: unknown) => unknown) => {
          reject = onReject
          return 0
        },
      },
    },
  }

  return { get, instance, getReject: () => reject }
})

vi.mock('axios', () => ({ default: mocks.instance }))

describe('client CSRF handling', () => {
  beforeEach(() => {
    mocks.get.mockReset()
    mocks.get.mockResolvedValue({})
    resetCsrf()
  })

  it('fetches the CSRF cookie once and memoizes', async () => {
    await initCsrf()
    await initCsrf()

    expect(mocks.get).toHaveBeenCalledTimes(1)
    expect(mocks.get).toHaveBeenCalledWith('/sanctum/csrf-cookie', { withCredentials: true })
    expect(mocks.instance.create).toHaveBeenCalledWith(
      expect.objectContaining({ xsrfCookieName: 'pip-xsrf-token' }),
    )
  })

  it('re-fetches after resetCsrf is called', async () => {
    await initCsrf()
    resetCsrf()
    await initCsrf()

    expect(mocks.get).toHaveBeenCalledTimes(2)
  })

  it('resets CSRF state when a 419 response is observed', async () => {
    await initCsrf()

    const reject = mocks.getReject()
    expect(reject).toBeTruthy()

    await expect(reject!({ response: { status: 419 } })).rejects.toEqual({
      response: { status: 419 },
    })

    await initCsrf()
    expect(mocks.get).toHaveBeenCalledTimes(2)
  })
})
