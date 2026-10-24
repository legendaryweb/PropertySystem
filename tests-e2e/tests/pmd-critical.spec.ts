import { expect, test, type Page } from '@playwright/test'

/**
 * PMD critical workflow (M §5): login → create an ownership entity → capture
 * a purchase at the contract price → open the property and confirm PMD never
 * surfaces an asking price.
 *
 * Run against the PMD Vite origin (port 5176). CI full starts the PMD compose
 * stack; locally: `cd PMD && docker compose up -d` then
 * `FRONTEND_URL=http://localhost:5176 npx playwright test tests/pmd-critical.spec.ts`.
 */

const EMAIL = process.env.PMD_E2E_EMAIL ?? 'admin@pmd.local'
const PASSWORD = process.env.PMD_E2E_PASSWORD ?? 'password'

async function login(page: Page): Promise<void> {
  await page.goto('/login')
  await page.getByLabel('Email').fill(EMAIL)
  await page.getByLabel('Password').fill(PASSWORD)
  await expect(page.getByRole('button', { name: 'Sign in' })).toBeEnabled()
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible({ timeout: 15_000 })
}

test('unauthenticated users are redirected to login', async ({ page }) => {
  await page.goto('/')
  await expect(page).toHaveURL(/\/login/)
  await expect(page.getByRole('heading', { name: 'Property Management' })).toBeVisible()
})

test('login → entity → purchase capture never writes an asking price', async ({ page }) => {
  await login(page)
  const stamp = Date.now()
  const entityName = `Personal E2E ${stamp}`
  const propertyLabel = `La Raigne E2E ${stamp}`

  await page.goto('/entities')
  await page.getByLabel('Legal name').fill(entityName)
  await page.getByRole('button', { name: 'Create' }).click()
  await expect(page.getByText(entityName)).toBeVisible()

  await page.goto('/properties')
  await page.getByLabel('Ownership entity').selectOption({ label: entityName })
  const capture = page.locator('form').filter({ has: page.getByLabel('Erf number') })
  await capture.getByRole('textbox', { name: 'Label', exact: true }).fill(propertyLabel)
  await capture.getByLabel('Erf number').fill('1234')
  await capture.getByLabel('Contract price (R)', { exact: true }).fill('1050000.00')
  await capture.getByLabel('Purchased on').fill('2025-03-01')
  await capture.getByRole('button', { name: 'Save property' }).click()
  await expect(page.locator('li', { hasText: propertyLabel })).toBeVisible({ timeout: 15_000 })
  await expect(page.getByLabel(/asking price/i)).toHaveCount(0)
  await expect(page.getByLabel(/listing price/i)).toHaveCount(0)

  await page.locator('li', { hasText: propertyLabel }).getByRole('link', { name: 'Open' }).click()
  await expect(page).toHaveURL(/\/properties\//)
  await expect(page.getByRole('heading', { name: propertyLabel })).toBeVisible()
  await expect(page.getByLabel(/asking price/i)).toHaveCount(0)
  await expect(page.getByText('Profit after interest')).toBeVisible()
  await expect(page.getByText('Net cash flow')).toBeVisible()
  await expect(page.getByText('Received rental')).toBeVisible()

  await page.goto('/')
  await page.getByLabel('Ownership entity').selectOption({ label: entityName })
  
  // Wait for dashboard API to respond after changing the month
  const dashboardPromise = page.waitForResponse(
    response => response.url().includes('/api/v1/dashboard') && response.status() === 200,
    { timeout: 15_000 }
  )
  await page.getByLabel('Dashboard month').fill('2026-01')
  await dashboardPromise
  
  await expect(page.getByText(`Portfolio · ${entityName}`)).toBeVisible({ timeout: 10_000 })
  await expect(page.getByText('Property — profitability beside cash flow')).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Financing' })).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Forecast' })).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Warnings' })).toBeVisible()
  await expect(page.getByText('Debt-service ratio')).toBeVisible()

  await page.goto('/tenants')
  await page.getByLabel('Ownership entity').selectOption({ label: entityName })
  await expect(page.getByLabel('Lease property').locator('option', { hasText: propertyLabel })).toHaveCount(1)
  await page.getByLabel('Lease property').selectOption({ label: propertyLabel })
  await page.getByLabel('Tenant').fill(`Aisha E2E ${stamp}`)
  await page.getByLabel('Contractual rent (R)').fill('9500.00')
  await page.getByLabel('Starts').fill('2025-03-01')
  await page.getByRole('button', { name: 'Save lease' }).click()
  await expect(page.getByText(`Aisha E2E ${stamp}`)).toBeVisible()
  await expect(page.getByLabel('Bad-debt write-off (R)')).toBeVisible()

  await page.goto('/money')
  await expect(page.getByRole('heading', { name: 'Money' })).toBeVisible()
  await page.getByLabel('Ownership entity').selectOption({ label: entityName })
  await page.getByLabel('Amount (R)').first().fill('1850.00')
  await page.getByLabel('Paid on').fill('2026-01-07')
  await page.getByRole('button', { name: 'Save expense' }).click()
  await expect(page.getByText(/levy ·/i).first()).toBeVisible()

  await page.goto('/bonds')
  await expect(page.getByRole('heading', { name: 'Bonds', level: 1 })).toBeVisible()
  await page.getByLabel('Ownership entity').selectOption({ label: entityName })
  await page.getByLabel('Bank').fill('Standard Bank')
  await page.getByLabel('Original principal (R)').fill('1200000.00')
  await page.getByLabel('Term (years)').fill('20')
  await page.getByLabel('Payment day').fill('1')
  await page.getByLabel('Scheduled repayment (R)').fill('13213.01')
  await page.getByLabel('First payment').fill('2026-01-01')
  await page.getByLabel('Rate (%)').fill('12')
  await page.getByLabel('Rate effective on').fill('2025-01-01')
  await page.getByRole('button', { name: 'Save bond' }).click()
  await expect(page.getByText('Standard Bank')).toBeVisible()
  await page.getByRole('link', { name: 'Schedule' }).click()
  await expect(page).toHaveURL(/\/bonds\//)
  await expect(page.getByText(/months remaining on the reconstructed schedule/)).toBeVisible()

  await page.goto('/scenario')
  await expect(page.getByRole('heading', { name: 'What-if' })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Compare stored' })).toBeVisible()
  await expect(page.getByText(/A scenario never writes to actual records/)).toBeVisible()
})
