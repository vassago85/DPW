#!/usr/bin/env bash
# Runs once on first boot of dpw-pgsql (and dpw-dev-pgsql), while the
# container is bootstrapping the data directory. After the data directory
# exists this script is NOT re-run.
#
# Two Postgres roles — see dpw-server.mdc and DOMAIN.md section 3.5:
#
#   dpw_owner (POSTGRES_USER)  owns the schema; runs migrations.
#   dpw_app   (DPW_APP_USERNAME) is what the containers use at runtime.
#
# dpw_app must lack UPDATE, DELETE and TRUNCATE on the change_events table
# once it exists (enforced by migrations in phase W2 — this script only
# creates the role with LOGIN and basic privileges).

set -euo pipefail

APP_USER="${DPW_APP_USERNAME:-dpw_app}"
APP_PASS="${DPW_APP_PASSWORD:-}"

if [[ -z "${APP_PASS}" ]]; then
  echo "[postgres-init] ERROR: DPW_APP_PASSWORD is empty — refusing to create ${APP_USER} without a password." >&2
  exit 1
fi

echo "[postgres-init] Creating role ${APP_USER} in database ${POSTGRES_DB}."

psql --username "${POSTGRES_USER}" --dbname "${POSTGRES_DB}" -v ON_ERROR_STOP=1 <<-SQL
    DO \$\$
    BEGIN
        IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = '${APP_USER}') THEN
            CREATE ROLE "${APP_USER}" LOGIN PASSWORD '${APP_PASS}';
        ELSE
            ALTER ROLE "${APP_USER}" WITH LOGIN PASSWORD '${APP_PASS}';
        END IF;
    END
    \$\$;

    GRANT CONNECT ON DATABASE "${POSTGRES_DB}" TO "${APP_USER}";
    GRANT USAGE ON SCHEMA public TO "${APP_USER}";

    -- Future tables created by dpw_owner get SELECT/INSERT/UPDATE/DELETE for
    -- dpw_app. change_events is further restricted by a migration in phase W2
    -- (REVOKE UPDATE, DELETE, TRUNCATE ON change_events FROM dpw_app).
    ALTER DEFAULT PRIVILEGES FOR ROLE "${POSTGRES_USER}" IN SCHEMA public
        GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO "${APP_USER}";
    ALTER DEFAULT PRIVILEGES FOR ROLE "${POSTGRES_USER}" IN SCHEMA public
        GRANT USAGE, SELECT ON SEQUENCES TO "${APP_USER}";
SQL

echo "[postgres-init] Role ${APP_USER} ready."
