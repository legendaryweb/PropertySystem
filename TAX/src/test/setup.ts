import '@testing-library/jest-dom/vitest'
import { afterEach } from 'vitest'
import { cleanup } from '@testing-library/react'

// Testing Library auto-cleanup only runs when `afterEach` is a global; keep it
// explicit so the DOM is reset regardless of Vitest globals configuration.
afterEach(() => {
  cleanup()
})
