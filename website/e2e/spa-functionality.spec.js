import { test, expect } from '@playwright/test'

test.describe('Sauti Yetu Foundation SPA', () => {
  test.beforeEach(async ({ page }) => {
    // Suppress console warnings for cleaner test output
    page.on('console', (msg) => {
      if (msg.type() === 'warning') return
      console.log(`${msg.type()}: ${msg.text()}`)
    })
  })

  test('homepage loads with fallback content', async ({ page }) => {
    await page.goto('/')

    // Check title
    await expect(page).toHaveTitle(/Sauti Yetu Foundation/)

    // Check navigation exists
    await expect(page.locator('nav.navbar')).toBeVisible()

    // Check logo loads
    await expect(page.locator('img[alt="Sauti Yetu Foundation"]').first()).toBeVisible()

    // Check carousel exists (from fallback content)
    await expect(page.locator('#carouselExampleCaptions')).toBeVisible()

    // Check footer exists
    await expect(page.locator('footer.main-footer')).toBeVisible()
  })

  test('navigation between pages works', async ({ page }) => {
    await page.goto('/')

    // Navigate to About page
    await page.click('text=About Us')
    await expect(page).toHaveURL('/about-us')
    await expect(page.locator('h1')).toContainText('About')

    // Navigate to Contact page
    await page.click('text=Contact Us')
    await expect(page).toHaveURL('/contact')

    // Navigate back to Home
    await page.click('text=Home')
    await expect(page).toHaveURL('/')
  })

  test('all main routes are accessible', async ({ page }) => {
    const routes = [
      '/',
      '/about-us',
      '/contact',
      '/donate',
      '/gallery',
      '/news',
      '/team',
      '/programs'
    ]

    for (const route of routes) {
      await page.goto(route)
      await expect(page.locator('nav.navbar')).toBeVisible()
      await expect(page.locator('footer.main-footer')).toBeVisible()
      // Ensure no major error on page
      await expect(page.locator('body')).not.toContainText('Error')
    }
  })

  test('static assets load from Sauti-Yetu-main directory', async ({ page }) => {
    await page.goto('/')

    // Check logo asset loads
    const logoResponse = await page.request.get('/Sauti-Yetu-main/sylogo1.png')
    expect(logoResponse.status()).toBe(200)

    // Check CSS file loads
    const cssResponse = await page.request.get('/Sauti-Yetu-main/styles.css')
    expect(cssResponse.status()).toBe(200)
  })

  test('404 page displays for unknown routes', async ({ page }) => {
    await page.goto('/nonexistent-page')

    await expect(page.locator('h1')).toContainText('404')
    await expect(page.locator('text=Page Not Found')).toBeVisible()
    await expect(page.locator('text=Go Home')).toBeVisible()
  })

  test('fallback data displays when API is disabled', async ({ page }) => {
    // Set environment variable to simulate API failure
    await page.addInitScript(() => {
      window.localStorage.setItem('VITE_FAKE_API', 'true')
    })

    await page.goto('/')

    // Should still render content (fallback)
    await expect(page.locator('body')).not.toContainText('Loading...')
    await expect(page.locator('nav.navbar')).toBeVisible()
  })

  test('responsive design works on mobile', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 }) // iPhone size
    await page.goto('/')

    // Navigation should be collapsible on mobile
    await expect(page.locator('.navbar-toggler')).toBeVisible()
    await expect(page.locator('.offcanvas')).toBeHidden()

    // Click hamburger menu
    await page.click('.navbar-toggler')
    await expect(page.locator('.offcanvas')).toBeVisible()
  })

  test('contact form exists and is functional', async ({ page }) => {
    await page.goto('/contact')

    // Check form elements exist
    await expect(page.locator('input[name="name"]')).toBeVisible()
    await expect(page.locator('input[name="email"]')).toBeVisible()
    await expect(page.locator('textarea[name="message"]')).toBeVisible()
    await expect(page.locator('button[type="submit"]')).toBeVisible()
  })

  test('newsletter form exists in footer', async ({ page }) => {
    await page.goto('/')

    await expect(page.locator('input[name="email"]')).toBeVisible()
    await expect(page.locator('.send-btn')).toBeVisible()
  })
})
