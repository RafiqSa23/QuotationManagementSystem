import fs from 'node:fs';
import { defineConfig, devices } from '@playwright/test';

if (fs.existsSync('.env')) {
    for (const line of fs.readFileSync('.env', 'utf8').split(/\r?\n/)) {
        const match = line.match(/^\s*([A-Z0-9_]+)=(.*)$/);

        if (match && process.env[match[1]] === undefined) {
            process.env[match[1]] = match[2].replace(/^['"]|['"]$/g, '');
        }
    }
}

const ci = Boolean(process.env.CI);
const baseURL =
    process.env.E2E_BASE_URL ??
    (ci ? 'http://127.0.0.1:8000' : 'http://quotationweb.test');

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    forbidOnly: ci,
    retries: ci ? 1 : 0,
    workers: 1,
    reporter: ci
        ? [['github'], ['html', { open: 'never' }]]
        : [['list'], ['html', { open: 'never' }]],
    use: {
        baseURL,
        trace: 'on-first-retry',
        screenshot: 'only-on-failure',
    },
    projects: [
        {
            name: 'setup',
            testMatch: /auth\.setup\.ts/,
        },
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
            grepInvert: /@mobile/,
            dependencies: ['setup'],
        },
        {
            name: 'mobile-chromium',
            use: {
                ...devices['Desktop Chrome'],
                viewport: { width: 390, height: 844 },
                isMobile: true,
                hasTouch: true,
            },
            grep: /@mobile/,
            dependencies: ['setup'],
        },
    ],
    webServer: ci
        ? {
              command: 'php artisan serve --host=127.0.0.1 --port=8000',
              url: `${baseURL}/login`,
              reuseExistingServer: false,
              timeout: 120_000,
          }
        : undefined,
});
