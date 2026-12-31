import { expect, type Page } from '@playwright/test';

export const DEMO_PASSWORD = 'password';

export const ADMIN_EMAIL =
    process.env.E2E_ADMIN_EMAIL ?? process.env.ADMIN_EMAIL ?? '';
export const ADMIN_PASSWORD =
    process.env.E2E_ADMIN_PASSWORD ?? process.env.ADMIN_PASSWORD ?? '';

export async function login(
    page: Page,
    email: string,
    password = DEMO_PASSWORD,
) {
    await page.goto('/login');
    await page.getByLabel('Email address').fill(email);
    await page.getByLabel('Password', { exact: true }).fill(password);
    await page.getByRole('button', { name: 'Log in' }).click();
    await expect(page).toHaveURL(/\/dashboard$/, { timeout: 15_000 });
}
