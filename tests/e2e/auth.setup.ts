import fs from 'node:fs/promises';
import { expect, test } from '@playwright/test';
import {
    ACCOUNTS,
    ADMIN_EMAIL,
    ADMIN_PASSWORD,
    AUTH_DIR,
    DEMO_PASSWORD,
    authState,
} from './helpers';

test('authenticate role accounts once', async ({ browser, baseURL }) => {
    test.setTimeout(120_000);
    await fs.mkdir(AUTH_DIR, { recursive: true });

    const entries = Object.entries(ACCOUNTS).map(([key, email]) => ({
        key,
        email,
        password: DEMO_PASSWORD,
    }));

    if (ADMIN_EMAIL && ADMIN_PASSWORD) {
        entries.push({
            key: 'admin',
            email: ADMIN_EMAIL,
            password: ADMIN_PASSWORD,
        });
    }

    for (const entry of entries) {
        const context = await browser.newContext({ baseURL });
        const page = await context.newPage();

        await page.goto('/login');
        await page.getByLabel('Email address').fill(entry.email);
        await page.getByLabel('Password', { exact: true }).fill(entry.password);
        await page.getByRole('button', { name: 'Log in' }).click();
        await expect(page).toHaveURL(/\/dashboard$/, { timeout: 15_000 });
        await context.storageState({ path: authState(entry.key) });
        await context.close();
    }
});
