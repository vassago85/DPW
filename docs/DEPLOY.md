# DPW deployment

First-time server setup, in order. Run on the Johannesburg box (41.72.157.26) as the deploy user with sudo. The DPW workspace rule at `.cursor/rules/dpw-server.mdc` and the shared standard at `C:\laragon\www\.cursor\rules\server-standard.mdc` are the authoritative companions to this page.

The agent on your laptop **cannot** reach the server. Treat every command here as something a human runs, pastes the output of, and shares.

## Prerequisites

- Project directory `/opt/dpw` exists and the GitHub remote has been set.
- Nginx Proxy Manager is already running on this host (it serves every other project on the box).
- You have chosen a host-side port for DPW. The standard proposes `8101`. Confirm it is free:
  ```bash
  sudo ss -tulpn | grep LISTEN | awk '{print $5}' | sort -u
  ```
  If 8101 is taken, pick the next free port in the 810x range and update `docker-compose.prod.yml` and the port register in `server-standard.mdc`.

## 1. Clone the repo

```bash
sudo mkdir -p /opt/dpw
sudo chown "$(id -u):$(id -g)" /opt/dpw
cd /opt/dpw
git clone https://github.com/<org>/dpw.git .   # exact URL recorded in docs/DECISIONS-LOG.md
```

## 2. Create the data directories

```bash
sudo mkdir -p /mnt/data/dpw/{storage,pgsql,valkey,minio,backups}
sudo chown -R 33:33     /mnt/data/dpw/storage
sudo chown -R 999:999   /mnt/data/dpw/pgsql
sudo chown -R 999:999   /mnt/data/dpw/valkey
sudo chown -R 1000:1000 /mnt/data/dpw/minio
sudo chmod -R 750       /mnt/data/dpw
```

`/mnt/data` is a single disk, no RAID. Off-box backups are mandatory before pilot — see `scripts/backup.sh` and the open decision in [DECISIONS-LOG.md](DECISIONS-LOG.md).

## 3. Write `.env`

```bash
cd /opt/dpw/web
cp .env.example .env
# Edit .env and fill in every blank. In particular:
#   APP_KEY            run `php artisan key:generate --show` on your laptop
#                      or in any PHP container, then paste the base64:... value
#   APP_URL            the final DPW domain (https://). The deploy.sh check
#                      refuses example domains and non-https URLs.
#   DB_PASSWORD        a long random password for dpw_app
#   DB_OWNER_PASSWORD  a different long random password for dpw_owner
#   MINIO_ROOT_USER    and MINIO_ROOT_PASSWORD
#   AWS_ACCESS_KEY_ID  and AWS_SECRET_ACCESS_KEY (Laravel's S3 driver uses
#                      these; set them to the same values as the MinIO root
#                      credentials, or create a dedicated MinIO service account)
#   MAILGUN_SECRET, MAILGUN_DOMAIN
#   TURNSTILE_SITE_KEY, TURNSTILE_SECRET_KEY
```

Confirm `COMPOSE_FILE=docker-compose.prod.yml` is in `.env`. Without it, bare `docker compose` picks up `docker-compose.yml` (the dev file) and spins up a different stack.

## 4. First build

```bash
cd /opt/dpw/web
./scripts/deploy.sh
```

The script pulls, scrubs leaked shell env, sanity-checks compose interpolation, builds `app` with `--no-cache`, force-recreates `app scheduler queue`, and prints an `APP_KEY` fingerprint plus a `/up` smoke check.

Expected output ends with:
```
→ APP_KEY fingerprint (should stay stable across deploys):
  key      : <12 hex chars>
  livewire : /livewire-<8 hex chars>/update

→ Health check:
✓ /up returned 200.
```

Write the first key fingerprint into [DECISIONS-LOG.md](DECISIONS-LOG.md). Every future deploy must show the same fingerprint; if it changes, stop and investigate before users notice Livewire 404s.

## 5. Wire Nginx Proxy Manager

See `server-standard.mdc` section 3 for the full one-time wiring. In summary:

1. Confirm `docker network ls | grep dpw_default` shows the network.
2. Edit NPM's compose file to attach to `dpw_default` as an external network, or attach at runtime:
   ```bash
   docker network connect dpw_default nginx-proxy-manager
   ```
3. Smoke-test from inside NPM (must print `200`):
   ```bash
   docker exec nginx-proxy-manager curl -s -o /dev/null -w "%{http_code}\n" --max-time 3 http://dpw-app:80/up
   ```
4. In the NPM UI, create a Proxy Host:
   - Domain: the DPW domain
   - Scheme: `http`
   - Forward Hostname / IP: `dpw-app` (container name, **not** an IP, host, or `127.0.0.1`)
   - Forward Port: `80`
   - Enable Block Common Exploits, Websockets Support, Force SSL, HTTP/2, HSTS
   - SSL: Let's Encrypt
   - Advanced custom nginx config:
     ```
     client_max_body_size 64m;
     proxy_read_timeout 180s;
     proxy_send_timeout 180s;
     ```

The `client_max_body_size` is set to 64m for DPW because photo uploads land on the resumable chunked upload API in 2 MB chunks by default (DOMAIN section 5), so 32m would be enough in practice — 64m leaves headroom for larger chunks on Wi-Fi.

## 6. Verify

```bash
# Services up?
docker compose ps

# Migrations ran?
docker exec dpw-app php artisan migrate:status

# Horizon running?
docker exec dpw-app php artisan horizon:status

# Gotenberg reachable?
docker exec dpw-app curl -fs http://dpw-gotenberg:3000/health && echo " gotenberg ok"

# MinIO reachable and buckets created?
docker exec dpw-app curl -fs http://dpw-minio:9000/minio/health/live && echo " minio ok"

# change_events is append-only for dpw_app (should fail at the DB)?
docker exec dpw-pgsql psql -U dpw_app -d dpw -c "DELETE FROM change_events;" 2>&1 | grep -i "permission denied" && echo " change_events protected"
```

Once all green, open the DPW domain in a browser: the Filament login should appear with the DPW logo, Turnstile, and sentence-case labels.

## Routine deploy

Every subsequent release:

```bash
cd /opt/dpw/web
./scripts/deploy.sh
```

Never run raw `docker compose build` or `up` on the server — the env scrub and sanity checks won't run and you may silently deploy with another project's credentials.

## Rollback

Deploys are idempotent, so the usual rollback is to revert the offending commit, push, and re-run `./scripts/deploy.sh`.

For a database rollback:
```bash
sudo /opt/dpw/web/scripts/backup.sh     # snapshot current state first
docker compose stop app scheduler queue
zcat /mnt/data/dpw/backups/dpw-db-<timestamp>.sql.gz \
  | docker exec -i dpw-pgsql psql -U dpw_owner -d dpw
docker compose up -d
```

Published report PDFs and snapshots never change (DOMAIN section 3.5). If a published report is restored from backup, the stored `pdf_sha256` will still match — do not mutate `report_versions` rows.
