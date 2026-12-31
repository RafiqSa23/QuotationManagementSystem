import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { ADMIN_EMAIL, ADMIN_PASSWORD, login } from './helpers';

const roleCases = [
    {
        role: 'Sales Executive',
        email: 'sales.executive@example.test',
        workspace: 'Perlu ditindaklanjuti',
        canCreate: true,
    },
    {
        role: 'Sales Admin',
        email: 'sales.admin@example.test',
        workspace: 'Perlu ditindaklanjuti',
        canCreate: true,
    },
    {
        role: 'Sales Manager',
        email: 'sales.manager@example.test',
        workspace: 'Antrean approval',
        canCreate: true,
    },
    {
        role: 'Director',
        email: 'director@example.test',
        workspace: 'Siap diekspor',
        canCreate: false,
    },
    {
        role: 'Finance',
        email: 'finance@example.test',
        workspace: 'Siap diekspor',
        canCreate: false,
    },
];

test.describe('authentication', () => {
    test('guest is redirected to login', async ({ page }) => {
        await page.goto('/dashboard');

        await expect(page).toHaveURL(/\/login$/);
        await expect(
            page.getByRole('button', { name: 'Log in' }),
        ).toBeVisible();
    });

    test('invalid password is rejected', async ({ page }) => {
        await page.goto('/login');
        await page
            .getByLabel('Email address')
            .fill('sales.executive@example.test');
        await page
            .getByLabel('Password', { exact: true })
            .fill('wrong-password');
        await page.getByRole('button', { name: 'Log in' }).click();

        await expect(page).toHaveURL(/\/login$/);
        await expect(
            page.getByText(/These credentials do not match/),
        ).toBeVisible();
    });

    test('inactive account is rejected', async ({ page }) => {
        await page.goto('/login');
        await page
            .getByLabel('Email address')
            .fill('inactive.sales@example.test');
        await page.getByLabel('Password', { exact: true }).fill('password');
        await page.getByRole('button', { name: 'Log in' }).click();

        await expect(page).toHaveURL(/\/login$/);
        await expect(page.getByText(/Akun Anda dinonaktifkan/)).toBeVisible();
    });
});

test.describe('role dashboards', () => {
    for (const roleCase of roleCases) {
        test(`${roleCase.role} sees their dashboard workspace`, async ({
            page,
        }) => {
            await login(page, roleCase.email);

            await expect(
                page
                    .getByRole('main')
                    .getByText(roleCase.role, { exact: true }),
            ).toBeVisible();
            await expect(
                page.getByText(roleCase.workspace).first(),
            ).toBeVisible();

            const createButton = page.getByRole('link', {
                name: 'Buat Quotation',
            });

            if (roleCase.canCreate) {
                await expect(createButton).toBeVisible();
            } else {
                await expect(createButton).toHaveCount(0);
            }
        });
    }

    test('Admin sees approval queue and team summary', async ({ page }) => {
        test.skip(
            !ADMIN_EMAIL || !ADMIN_PASSWORD,
            'ADMIN_EMAIL / ADMIN_PASSWORD not configured',
        );

        await login(page, ADMIN_EMAIL, ADMIN_PASSWORD);

        await expect(
            page.getByRole('main').getByText('Admin', { exact: true }),
        ).toBeVisible();
        await expect(page.getByText('Antrean approval').first()).toBeVisible();
        await expect(page.getByText('Akun tim', { exact: true })).toBeVisible();
    });
});

test.describe('permissions and quotation detail', () => {
    test('sales executive can open a quotation detail', async ({ page }) => {
        await login(page, 'sales.executive@example.test');
        await page.goto('/quotations');

        const quotationLink = page
            .locator('a[href*="/quotations/"]')
            .filter({ hasText: /^QT\// })
            .first();
        await expect(quotationLink).toBeVisible();
        await quotationLink.click();

        await expect(page).toHaveURL(/\/quotations\/[0-9a-f-]{36}$/i);
        await expect(
            page.getByText(
                'Detail Quotation dan snapshot item yang tersimpan.',
            ),
        ).toBeVisible();
        await expect(page.getByRole('link', { name: 'Kembali' })).toBeVisible();
    });

    test('director gets read-only quotation actions', async ({ page }) => {
        await login(page, 'director@example.test');
        await page.goto('/quotations');

        await expect(
            page.getByRole('link', { name: 'Buat Quotation' }),
        ).toHaveCount(0);

        await page
            .locator('a[href*="/quotations/"]')
            .filter({ hasText: /^QT\// })
            .first()
            .click();

        await expect(page).toHaveURL(/\/quotations\/[0-9a-f-]{36}$/i);
        await expect(page.getByRole('button', { name: 'Ubah' })).toHaveCount(0);
        await expect(page.getByRole('button', { name: 'Submit' })).toHaveCount(
            0,
        );
        await expect(page.getByRole('button', { name: 'Approve' })).toHaveCount(
            0,
        );
        await expect(
            page.getByRole('button', { name: 'Revision' }),
        ).toHaveCount(0);
    });

    test('non-admin cannot open users page', async ({ page }) => {
        await login(page, 'sales.executive@example.test');

        const response = await page.goto('/users');

        expect(response?.status()).toBe(403);
    });

    test('admin can open users page', async ({ page }) => {
        test.skip(
            !ADMIN_EMAIL || !ADMIN_PASSWORD,
            'ADMIN_EMAIL / ADMIN_PASSWORD not configured',
        );

        await login(page, ADMIN_EMAIL, ADMIN_PASSWORD);
        const response = await page.goto('/users');

        expect(response?.status()).toBe(200);
        await expect(
            page.getByRole('heading', { name: 'Users' }),
        ).toBeVisible();
    });
});

test.describe('appearance and accessibility', () => {
    test('dark mode preference applies', async ({ page }) => {
        await login(page, 'sales.executive@example.test');
        await page.goto('/settings/appearance');

        await page.getByRole('button', { name: 'Dark', exact: true }).click();
        await expect(page.locator('html')).toHaveClass(/dark/);
    });

    test('axe finds no serious or critical issues on login and dashboard', async ({
        page,
    }) => {
        await page.goto('/login');
        await expect(
            page.getByRole('button', { name: 'Log in' }),
        ).toBeVisible();

        const loginResults = await new AxeBuilder({ page })
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
            .analyze();
        const seriousLogin = loginResults.violations.filter((violation) =>
            ['serious', 'critical'].includes(violation.impact ?? ''),
        );
        expect(seriousLogin).toEqual([]);

        await login(page, 'sales.executive@example.test');

        const dashboardResults = await new AxeBuilder({ page })
            .exclude('#herd-ai-host')
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
            .analyze();
        const seriousDashboard = dashboardResults.violations.filter(
            (violation) =>
                ['serious', 'critical'].includes(violation.impact ?? ''),
        );
        expect(seriousDashboard).toEqual([]);
    });
});

test.describe('mobile', () => {
    test('@mobile dashboard has no horizontal overflow and menu opens', async ({
        page,
    }) => {
        await login(page, 'sales.executive@example.test');

        const hasOverflow = await page.evaluate(
            () => document.documentElement.scrollWidth > window.innerWidth,
        );
        expect(hasOverflow).toBe(false);

        await page.getByRole('button', { name: 'Toggle sidebar' }).click();
        await expect(
            page.getByRole('link', { name: 'Quotation' }).first(),
        ).toBeVisible();
    });
});
