#!/usr/bin/env bash
# DPW production deploy — always run this INSTEAD of raw `docker compose`
# commands.
#
# Background: Docker Compose interpolates `${VAR}` in docker-compose.yml
# from the shell env before falling back to `.env`. If the operator `cd`s
# from /opt/<other> (saprf, pprc, licentra, ...) with `DB_USERNAME` /
# `DB_PASSWORD` / `APP_KEY` exported, those values silently win over DPW's
# `.env` and the containers are created with the other project's creds.
# This is the DeadCenter lesson from 2026-08-24, ported to DPW.
#
# A leaked APP_KEY is just as damaging as a leaked DB password: it logs
# every user out and makes anything encrypted at rest undecryptable.
# Livewire v4 also derives its /livewire-<hash>/update endpoint from
# APP_KEY, so silent drift makes every open tab 404 on Livewire XHRs.
#
# This script:
#   1. Pulls first so the scrub list is derived from the compose file we
#      are about to deploy rather than a stale copy.
#   2. Unsets every variable the compose files interpolate (derived from
#      the files themselves so adding a new ${VAR} is auto-covered) and
#      refuses to run if any survives the unset.
#   3. Sanity-checks `docker compose config` — DB creds must resolve to
#      `dpw`, APP_URL must be HTTPS and not a placeholder, APP_KEY must
#      be present.
#   4. Runs the canonical rebuild → force-recreate deploy.
#   5. Prints an APP_KEY fingerprint so unexpected key drift is loud in
#      the deploy log without ever exposing the key itself.
#
# Usage (on the production server, as the deploy user):
#   cd /opt/dpw
#   ./scripts/deploy.sh

set -euo pipefail

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$REPO_DIR"

COMPOSE_FILE_PATH="docker-compose.prod.yml"

if [[ ! -f "${COMPOSE_FILE_PATH}" ]]; then
    echo "ERROR: ${COMPOSE_FILE_PATH} not found in ${REPO_DIR}." >&2
    echo "Are you in the right project directory?" >&2
    exit 1
fi

# ── 1. Pull ───────────────────────────────────────────────────────────────
echo "→ git pull"
git pull origin main

# ── 2. Scrub shell env ────────────────────────────────────────────────────
# Every ${VAR} referenced by the compose files. Derived from the files
# themselves so a new `${...}` reference is automatically covered.
mapfile -t INTERPOLATED < <(
    grep -hoE '\$\{[A-Za-z_][A-Za-z0-9_]*' "${COMPOSE_FILE_PATH}" \
        | sed 's/^\${//' \
        | sort -u
)

if [[ ${#INTERPOLATED[@]} -eq 0 ]]; then
    echo "ERROR: found no \${VAR} references in ${COMPOSE_FILE_PATH} — refusing to" >&2
    echo "deploy, because that means the scrub below would be a no-op." >&2
    exit 1
fi

# Explicit extras — the usual suspects that cross-project `cd`s drag in.
# Listed even if the compose file does not currently reference them, so the
# scrub doesn't weaken if someone edits the compose file in future.
EXTRA_VARS=(
    DB_CONNECTION DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD
    DB_OWNER_USERNAME DB_OWNER_PASSWORD
    MYSQL_ROOT_PASSWORD MYSQL_DATABASE MYSQL_USER MYSQL_PASSWORD
    COMPOSE_FILE COMPOSE_PROJECT_NAME
)

SCRUBBED_VARS=("${INTERPOLATED[@]}" "${EXTRA_VARS[@]}")

for v in "${SCRUBBED_VARS[@]}"; do
    unset "$v" 2>/dev/null || true
done

# Anything still exported at this point is either readonly or being
# re-exported by a shell profile — bail loudly instead of deploying with
# the wrong values. Secret-looking names are redacted.
LEAKED=""
for v in "${SCRUBBED_VARS[@]}"; do
    if [[ -n "${!v-}" ]]; then
        if [[ "$v" =~ (PASSWORD|KEY|SECRET|TOKEN) ]]; then
            LEAKED+="  ${v}=<redacted>\n"
        else
            LEAKED+="  ${v}=${!v}\n"
        fi
    fi
done
if [[ -n "$LEAKED" ]]; then
    echo "ERROR: shell env vars are still set after unset:" >&2
    printf "%b" "$LEAKED" >&2
    echo "" >&2
    echo "Fix your shell (check ~/.bashrc, ~/.profile, /etc/environment," >&2
    echo "systemd service EnvironmentFile, tmux/screen leftovers) then re-run." >&2
    exit 1
fi

# ── 3. Sanity-check compose interpolation ─────────────────────────────────
# `docker compose config` renders the fully-interpolated compose file. If
# any of these resolve to another project's values, stop before touching
# containers. Never echo the rendered config — it contains secrets.
CONFIG_OUT="$(docker compose -f "${COMPOSE_FILE_PATH}" config 2>&1)"

fail() {
    echo "ERROR: $1" >&2
    echo "Resolved (secrets omitted):" >&2
    grep -E '^\s+(DB_USERNAME|DB_DATABASE|DB_OWNER_USERNAME|APP_URL|APP_ENV):' <<<"$CONFIG_OUT" >&2 || true
    exit 1
}

grep -qE '^\s+DB_USERNAME:\s*dpw_app\s*$' <<<"$CONFIG_OUT" \
    || fail "DB_USERNAME resolved to something other than 'dpw_app'."
grep -qE '^\s+DB_DATABASE:\s*dpw\s*$' <<<"$CONFIG_OUT" \
    || fail "DB_DATABASE resolved to something other than 'dpw'."
grep -qE '^\s+DB_OWNER_USERNAME:\s*dpw_owner\s*$' <<<"$CONFIG_OUT" \
    || fail "DB_OWNER_USERNAME resolved to something other than 'dpw_owner'."
grep -qE '^\s+APP_URL:\s*"?https://' <<<"$CONFIG_OUT" \
    || fail "APP_URL is not https:// — set the real domain in .env before deploying."
if grep -qE '^\s+APP_URL:\s*"?https://[^[:space:]"]*example' <<<"$CONFIG_OUT"; then
    fail "APP_URL still points at an example domain — set the real DPW host in .env."
fi
grep -qE '^\s+APP_KEY:\s*"?base64:.+$' <<<"$CONFIG_OUT" \
    || fail "APP_KEY did not resolve to a base64: value — check .env."

echo "✓ Shell env clean; compose resolves to dpw DB, URL and APP_KEY."

# ── 4. Deploy ─────────────────────────────────────────────────────────────
echo "→ docker compose build --no-cache app"
docker compose -f "${COMPOSE_FILE_PATH}" build --no-cache app

echo "→ docker compose up -d --force-recreate app scheduler queue"
docker compose -f "${COMPOSE_FILE_PATH}" up -d --force-recreate app scheduler queue

echo ""
echo "✓ Deploy complete. Verifying container env:"
docker exec dpw-app printenv \
    | grep -E '^(APP_NAME|APP_ENV|APP_URL|DB_HOST|DB_DATABASE|DB_USERNAME)='

# ── 5. APP_KEY fingerprint ────────────────────────────────────────────────
echo ""
echo "→ APP_KEY fingerprint (should stay stable across deploys):"
docker exec dpw-app php -r '
    $k = getenv("APP_KEY") ?: "";
    echo "  key      : ", substr(hash("sha256", $k), 0, 12), "\n";
    echo "  livewire : /livewire-", substr(hash("sha256", $k."livewire-endpoint"), 0, 8), "/update\n";
'

echo ""
echo "→ Health check:"
sleep 3
docker exec dpw-app curl -fsS http://127.0.0.1/up || {
    echo "WARNING: /up did not return 200. Check: docker compose logs app --tail=100" >&2
    exit 1
}
echo "✓ /up returned 200."
