import { expect, test, type BrowserContext, type Page } from '@playwright/test'

/**
 * PIP critical workflow (M §5): login → search → open a property → run a
 * financial calculation → see the exact result.
 *
 * The calculation is posted through the authenticated browser session (same
 * origin as the frontend Vite proxy) and asserts exact figures that mirror the
 * unit-level vectors in PIP/backend/tests/Fixtures/Vectors.
 */

const EMAIL = process.env.PIP_E2E_EMAIL ?? 'admin@pip.local'
const PASSWORD = process.env.PIP_E2E_PASSWORD ?? 'password'

async function xsrfToken(context: BrowserContext): Promise<string> {
  const cookies = await context.cookies()
  const xsrf = cookies.find((c) => c.name === 'pip-xsrf-token' || c.name === 'XSRF-TOKEN')
  return xsrf ? decodeURIComponent(xsrf.value) : ''
}

async function login(page: Page): Promise<void> {
  await page.goto('/login')
  await page.getByLabel('Email').fill(EMAIL)
  await page.getByLabel('Password').fill(PASSWORD)
  await page.getByRole('button', { name: 'Sign in' }).click()

  await expect(page.getByRole('heading', { name: 'Intelligence Dashboard' })).toBeVisible()
}

test('unauthenticated users are redirected to login', async ({ page }) => {
  await page.goto('/')
  await expect(page).toHaveURL(/\/login/)
})

test('login → search → property → financial calculation', async ({ page }) => {
  await login(page)

  // Search for a deterministically seeded property.
  await page.goto('/search')
  await page.getByPlaceholder('Search intelligence database…').fill('Highveld')
  await page.getByRole('button', { name: 'Search' }).click()

  const firstProperty = page.locator('a[href^="/properties/"]').first()
  await expect(firstProperty).toBeVisible()
  await firstProperty.click()

  // Property detail renders the seeded address.
  await expect(page).toHaveURL(/\/properties\/\d+/)
  await expect(page.locator('h1').first()).toContainText('Highveld')

  // Run the financial calculation through the authenticated session.
  const propertyId = Number(page.url().split('/').pop())
  const origin = new URL(page.url()).origin
  const token = await xsrfToken(page.context())

  const response = await page.request.post(
    `${origin}/api/v1/calculations/financial/${propertyId}`,
    {
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-XSRF-TOKEN': token,
      },
      data: {
        purchase_price: 1_000_000,
        monthly_rent: 9_500,
        deposit: 0,
        bond_rate_annual: 10.5,
        bond_term_years: 20,
        monthly_levies: 0,
        monthly_rates: 0,
        monthly_insurance: 350,
        vacancy_percent: 5,
        maintenance_percent: 5,
        management_percent: 8,
        entity_type: 'natural_person',
      },
    },
  )

  expect(response.ok(), `calculation failed: ${await response.text()}`).toBeTruthy()

  const body = await response.json()
  const outputs = body.data.outputs

  expect(body.data.engine).toBe('financial')
  // R1,000,000 is below the R1,210,000 transfer-duty exemption (Act 3 of 2026):
  // duty R0 + 1% conveyancing (R10,000) + R1,500 registration = R11,500.
  // Bond payment on R1,000,000 at 10.5%/20y is R9,983.80.
  expect(Number(outputs.transfer_costs)).toBeCloseTo(11_500, 1)
  expect(Number(outputs.monthly_bond)).toBeCloseTo(9_983.8, 1)
})
