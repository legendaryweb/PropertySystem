import { describe, expect, it, vi } from 'vitest'
import axios from 'axios'
import { apiClient, initCsrf, resetCsrf } from './client'

describe('PMD API client', () => {
  it('sends credentials and reads the namespaced CSRF cookie', () => {
    expect(apiClient.defaults.withCredentials).toBe(true)
    expect(apiClient.defaults.xsrfCookieName).toBe('pmd-xsrf-token')
    expect(apiClient.defaults.xsrfHeaderName).toBe('X-XSRF-TOKEN')
    expect(apiClient.defaults.headers.Accept).toBe('application/json')
  })

  it('fetches the CSRF cookie once when login and session bootstrap overlap', async () => {
    resetCsrf()
    const get = vi.spyOn(axios, 'get').mockResolvedValue({})
    try {
      await Promise.all([initCsrf(), initCsrf()])
      expect(get).toHaveBeenCalledTimes(1)
      expect(get).toHaveBeenCalledWith('/sanctum/csrf-cookie', { withCredentials: true })
    } finally {
      get.mockRestore()
      resetCsrf()
    }
  })
})
