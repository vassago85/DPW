import { defineConfig, devices } from '@playwright/test';

/**
 * DPW end-to-end browser tests. The webServer directive boots
 * `php artisan serve` on port 8000 against the same local Postgres
 * (dpw database, dpw_app role). Each `npm run test:e2e` run is
 * preceded by `php artisan migrate:fresh --seed --database=pgsql_owner`
 * via a globalSetup file so the browser hits a known-good tenant.
 */
export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    retries: 0,
    workers: 1,
    reporter: [['list']],
    timeout: 30_000,
    expect: { timeout: 10_000 },
    globalSetup: './tests/e2e/global-setup.ts',
    use: {
        baseURL: 'http://127.0.0.1:8000',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=8000',
        url: 'http://127.0.0.1:8000/up',
        reuseExistingServer: true,
        stdout: 'pipe',
        stderr: 'pipe',
        timeout: 20_000,
    },
});
