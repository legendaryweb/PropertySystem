import axios from 'axios'

const API_BASE = import.meta.env.VITE_API_URL || '/api/v1'
const XSRF_COOKIE = import.meta.env.VITE_XSRF_COOKIE || 'pmd-xsrf-token'

export const apiClient = axios.create({
  baseURL: API_BASE,
  withCredentials: true,
  xsrfCookieName: XSRF_COOKIE,
  xsrfHeaderName: 'X-XSRF-TOKEN',
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

let csrfRequest: Promise<void> | null = null

export async function initCsrf(): Promise<void> {
  if (csrfRequest === null) {
    csrfRequest = axios.get('/sanctum/csrf-cookie', { withCredentials: true }).then(() => undefined)
  }
  await csrfRequest
}

export function resetCsrf(): void {
  csrfRequest = null
}

apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 419) {
      resetCsrf()
    }
    return Promise.reject(error)
  },
)

export { API_BASE }
