import fs from 'node:fs';
import path from 'node:path';
import { expect, type Page } from '@playwright/test';

export const DEMO_PASSWORD = 'password';
export const AUTH_DIR = 'playwright/.auth';

export const ADMIN_EMAIL =
    process.env.E2E_ADMIN_EMAIL ?? process.env.ADMIN_EMAIL ?? '';
export const ADMIN_PASSWORD =
    process.env.E2E_ADMIN_PASSWORD ?? process.env.ADMIN_PASSWORD ?? '';

export const ACCOUNTS: Record<string, string> = {
    'sales-executive': 'sales.executive@example.test',
    'sales-admin': 'sales.admin@example.test',
    'sales-manager': 'sales.manager@example.test',
    director: 'director@example.test',
    finance: 'finance@example.test',
};

export function authState(account: string): string {
    return path.join(AUTH_DIR, `${account}.json`);
}

export async function loginAs(page: Page, account: string) {
    const statePath = authState(account);
    type CookieParam = Parameters<ReturnType<Page['context']>['addCookies']>[0];
    const state = JSON.parse(fs.readFileSync(statePath, 'utf8')) as {
        cookies: CookieParam;
    };

    await page.context().addCookies(state.cookies);
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/dashboard$/, { timeout: 15_000 });
}
