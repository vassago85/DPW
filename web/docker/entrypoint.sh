#!/usr/bin/env bash
# DPW container entrypoint. One image, three roles — dispatched by the
# compose `command:` (see docker-compose.prod.yml / docker-compose.yml):
#
#   app       → migrations (if the role is 'app' and APP_RUN_MIGRATIONS_ON_BOOT=true),
#               caches, storage link, permissions, then nginx + php-fpm.
#   queue     → Laravel Horizon.
#   scheduler → php artisan schedule:work.
#
# Only the app container runs migrations. queue and scheduler must set
# APP_RUN_MIGRATIONS_ON_BOOT=false (compose does this for them).
#
# See server-standard.mdc section 5 for the contract this script fulfils.

set -euo pipefail

ROLE="${1:-app}"
APP_HOME="/var/www/html"

log() { printf '[entrypoint] %s\n' "$*"; }

# ─── Wait for Postgres ────────────────────────────────────────────────────
wait_for_pgsql() {
  local host="${DB_HOST:-dpw-pgsql}"
  local port="${DB_PORT:-5432}"
  local tries=60
  log "Waiting for Postgres at ${host}:${port}..."
  until php -r "exit(@fsockopen('${host}', ${port}) ? 0 : 1);"; do
    tries=$((tries - 1))
    if [[ $tries -le 0 ]]; then
      log "ERROR: Postgres did not come up in time."
      exit 1
    fi
    sleep 1
  done
  log "Postgres is up."
}

# ─── Fix permissions on the bind-mounted storage volume ───────────────────
fix_storage_perms() {
  # /mnt/data/dpw/storage is bind-mounted here on prod. Ensure www-data owns
  # it so Laravel can write logs, cache, sessions and uploads.
  if [[ -d "${APP_HOME}/storage" ]]; then
    mkdir -p \
      "${APP_HOME}/storage/app/private" \
      "${APP_HOME}/storage/app/public" \
      "${APP_HOME}/storage/framework/cache/data" \
      "${APP_HOME}/storage/framework/sessions" \
      "${APP_HOME}/storage/framework/views" \
      "${APP_HOME}/storage/framework/testing" \
      "${APP_HOME}/storage/logs" \
      "${APP_HOME}/bootstrap/cache"
    chown -R www-data:www-data "${APP_HOME}/storage" "${APP_HOME}/bootstrap/cache" 2>/dev/null || true
    chmod -R 775 "${APP_HOME}/storage" "${APP_HOME}/bootstrap/cache" 2>/dev/null || true
  fi
}

# ─── Laravel housekeeping (only for the 'app' role) ───────────────────────
run_app_bootstrap() {
  cd "${APP_HOME}"

  log "Clearing caches."
  gosu www-data php artisan config:clear   || true
  gosu www-data php artisan route:clear    || true
  gosu www-data php artisan view:clear     || true
  # Remove any stale Livewire/Volt compiled classes that could reference
  # old namespaces after a rebuild. Compile cache lives under storage.
  find "${APP_HOME}/storage/framework/views" -type f -name '*.php' -delete 2>/dev/null || true

  # Migrations run as the schema owner (DB_OWNER_USERNAME / DB_OWNER_PASSWORD).
  # The app runtime uses the restricted dpw_app role via DB_USERNAME /
  # DB_PASSWORD. See DOMAIN.md 3.5 and web prompt B2 step 17.
  if [[ "${APP_RUN_MIGRATIONS_ON_BOOT:-true}" == "true" ]]; then
    log "Running migrations as ${DB_OWNER_USERNAME:-dpw_owner}."
    DB_USERNAME="${DB_OWNER_USERNAME:-dpw_owner}" \
    DB_PASSWORD="${DB_OWNER_PASSWORD}" \
      gosu www-data php artisan migrate --force --no-interaction
  else
    log "Skipping migrations (APP_RUN_MIGRATIONS_ON_BOOT=false)."
  fi

  # First-boot demo seeder (empty users table). Disabled on prod unless
  # APP_SEED_ON_BOOT=true is set explicitly.
  if [[ "${APP_SEED_ON_BOOT:-false}" == "true" ]]; then
    # Use `php -r` straight against the kernel so the count isn't polluted
    # by psysh's "Writing to directory /var/www/.config/psysh is not
    # allowed." notice (which previously made the count a long string and
    # skipped the seeder on empty databases).
    local user_count
    user_count="$(cd "${APP_HOME}" && gosu www-data php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\User::count();' 2>/dev/null || true)"
    if ! [[ "${user_count}" =~ ^[0-9]+$ ]]; then
      log "WARNING: could not read user count (got: '${user_count}'). Skipping DemoSeeder to be safe."
    elif [[ "${user_count}" == "0" ]]; then
      log "Running DemoSeeder on an empty users table."
      DB_USERNAME="${DB_OWNER_USERNAME:-dpw_owner}" \
      DB_PASSWORD="${DB_OWNER_PASSWORD}" \
        gosu www-data php artisan db:seed --class=DemoSeeder --force
    else
      log "Skipping DemoSeeder (${user_count} users already present)."
    fi
  fi

  log "Publishing Livewire and Filament assets."
  gosu www-data php artisan livewire:publish --assets    || true
  gosu www-data php artisan filament:upgrade             || true
  gosu www-data php artisan filament:optimize            || true

  log "Linking public/storage."
  gosu www-data php artisan storage:link                 || true

  log "Caching config, routes and views."
  gosu www-data php artisan config:cache
  gosu www-data php artisan route:cache  || true
  gosu www-data php artisan view:cache   || true

  # APP_KEY fingerprint (never prints the key itself). Loud log line if the
  # key silently changed between deploys — Livewire v4 endpoints and all
  # encrypted-at-rest columns depend on this value being stable.
  local app_key_fp
  app_key_fp="$(php -r 'echo substr(hash("sha256", getenv("APP_KEY") ?: ""), 0, 12);')"
  log "APP_KEY fingerprint: ${app_key_fp}  (should stay stable across deploys)"
}

# ─── Dispatch ─────────────────────────────────────────────────────────────
case "${ROLE}" in
  app)
    wait_for_pgsql
    fix_storage_perms
    run_app_bootstrap
    log "Starting supervisor (nginx + php-fpm)."
    exec supervisord -c /etc/supervisor/conf.d/app.conf -n
    ;;

  queue)
    wait_for_pgsql
    fix_storage_perms
    log "Starting Horizon."
    exec supervisord -c /etc/supervisor/conf.d/queue.conf -n
    ;;

  scheduler)
    wait_for_pgsql
    fix_storage_perms
    log "Starting scheduler."
    exec supervisord -c /etc/supervisor/conf.d/scheduler.conf -n
    ;;

  artisan)
    # Ad-hoc artisan runner. Example:
    #   docker exec -it dpw-app /usr/local/bin/entrypoint artisan tinker
    shift
    exec gosu www-data php artisan "$@"
    ;;

  *)
    # Any other command (e.g. `bash`, `sh -c "..."`) runs as-is.
    exec "$@"
    ;;
esac
