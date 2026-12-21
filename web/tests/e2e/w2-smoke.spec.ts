import { test, expect } from '@playwright/test';

/**
 * W2 browser walk-through:
 *   1. Panel login page loads.
 *   2. Sign in as the Blue Consult tenant admin.
 *   3. Dashboard renders and the eight nav items are reachable.
 *
 * Rating an item through the UI is a W3 concern — W2 ships the data
 * model and services only. The service-level rate + change_event
 * chain is covered by Pest in tests/Feature/Domain/.
 */
test.describe('DPW staff panel — W2 smoke', () => {
    test('loads the login page', async ({ page }) => {
        await page.goto('/app/login');
        await expect(page).toHaveTitle(/Sign in|DPW/i);
    });

    test('signs in as tenant admin and lands on the dashboard', async ({ page }) => {
        await page.goto('/app/login');

        await page.getByRole('textbox', { name: 'Email address' }).fill('admin@blueconsult.test');
        await page.getByRole('textbox', { name: 'Password' }).fill('dpw-pilot-2026');
        await page.getByRole('button', { name: 'Sign in', exact: true }).click();

        await expect(page).toHaveURL(/\/app(\/dashboard)?$/);
        await expect(page.getByRole('heading', { name: /dashboard/i })).toBeVisible();
    });

    test('every navigation group opens', async ({ page }) => {
        await page.goto('/app/login');
        await page.getByRole('textbox', { name: 'Email address' }).fill('admin@blueconsult.test');
        await page.getByRole('textbox', { name: 'Password' }).fill('dpw-pilot-2026');
        await page.getByRole('button', { name: 'Sign in', exact: true }).click();
        await expect(page).toHaveURL(/\/app(\/dashboard)?$/);

        const pages = [
            { path: '/app/audit-setup', title: 'Audit setup' },
            { path: '/app/review-queue', title: 'Review queue' },
            { path: '/app/publish', title: 'Publish' },
            { path: '/app/report-preview', title: 'Report preview' },
            { path: '/app/closeout', title: 'Close-out' },
            { path: '/app/library', title: 'Library' },
            { path: '/app/users-and-devices', title: 'Users and devices' },
        ];

        for (const p of pages) {
            await page.goto(p.path);
            await expect(page.getByRole('heading', { name: p.title })).toBeVisible();
        }
    });
});
