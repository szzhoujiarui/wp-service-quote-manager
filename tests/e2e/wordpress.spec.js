const { test, expect } = require('@playwright/test');

test('WordPress homepage loads', async ({ page }) => {
  await page.goto('/');
  await expect(page).toHaveTitle(/WordPress/);
});

test('WordPress admin login page accessible', async ({ page }) => {
  await page.goto('/wp-admin/');
  await expect(page).toHaveTitle(/Log In/);
});