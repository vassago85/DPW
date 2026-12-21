import { execSync } from 'node:child_process';

/**
 * Reset the local dpw database and reseed Blue Consult before any
 * Playwright test runs. Uses the dpw_owner role so migrations have
 * CREATE on public; runtime still uses dpw_app.
 */
export default async function globalSetup() {
    const cmd = 'php artisan migrate:fresh --seed --database=pgsql_owner --force --no-interaction';
    execSync(cmd, { cwd: process.cwd(), stdio: 'inherit' });
}
