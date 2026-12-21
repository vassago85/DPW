#!/usr/bin/env bash
# DPW on-demand or scheduled backup.
#
# Writes two artefacts to /mnt/data/dpw/backups:
#   dpw-db-<timestamp>.sql.gz       Postgres dump (pg_dump --clean --if-exists)
#   dpw-minio-<timestamp>.tar.gz    Mirror of both MinIO buckets
#
# Keeps the 30 newest of each, prunes older ones. Does NOT replicate
# off-box — because /mnt/data is a single disk, that step is mandatory
# before pilot. Record the chosen off-box target (rsync, rclone, mc mirror
# to a second South African bucket) in docs/DECISIONS-LOG.md when you add
# it, and extend this script to call it.
#
# Usage (on the server, as the deploy user):
#   sudo /opt/dpw/scripts/backup.sh

set -euo pipefail

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$REPO_DIR"

BACKUP_DIR="/mnt/data/dpw/backups"
TIMESTAMP="$(date +%Y%m%d-%H%M%S)"
KEEP=30

mkdir -p "${BACKUP_DIR}"

# Load .env so we have DB_OWNER_* and MINIO_* credentials.
if [[ -f .env ]]; then
    # shellcheck disable=SC2046
    set -a
    # shellcheck disable=SC1091
    . .env
    set +a
else
    echo "ERROR: .env not found in ${REPO_DIR}." >&2
    exit 1
fi

log() { printf '[backup] %s\n' "$*"; }

# ── 1. Postgres ───────────────────────────────────────────────────────────
DB_FILE="${BACKUP_DIR}/dpw-db-${TIMESTAMP}.sql.gz"
log "Dumping ${DB_DATABASE:-dpw} as ${DB_OWNER_USERNAME:-dpw_owner} → ${DB_FILE}"

docker exec -e PGPASSWORD="${DB_OWNER_PASSWORD}" dpw-pgsql \
    pg_dump \
        --username "${DB_OWNER_USERNAME:-dpw_owner}" \
        --dbname "${DB_DATABASE:-dpw}" \
        --clean --if-exists --no-owner --no-privileges \
    | gzip > "${DB_FILE}"

log "DB dump: $(du -h "${DB_FILE}" | awk '{print $1}')"

# ── 2. MinIO ──────────────────────────────────────────────────────────────
# Mirror both buckets into a tarball. Reports are versioned by MinIO
# itself (see minio-init in docker-compose.prod.yml), so this is a
# point-in-time snapshot of the current heads.
MINIO_FILE="${BACKUP_DIR}/dpw-minio-${TIMESTAMP}.tar.gz"
log "Mirroring MinIO buckets → ${MINIO_FILE}"

MIRROR_DIR="$(mktemp -d)"
trap 'rm -rf "${MIRROR_DIR}"' EXIT

docker run --rm \
    --network dpw_default \
    -v "${MIRROR_DIR}:/out" \
    -e MINIO_ROOT_USER="${MINIO_ROOT_USER}" \
    -e MINIO_ROOT_PASSWORD="${MINIO_ROOT_PASSWORD}" \
    minio/mc:latest \
    /bin/sh -c "
        mc alias set local http://dpw-minio:9000 \"\$MINIO_ROOT_USER\" \"\$MINIO_ROOT_PASSWORD\" >/dev/null && \
        mc mirror --quiet --overwrite local/${AWS_BUCKET_PHOTOS:-dpw-photos}  /out/${AWS_BUCKET_PHOTOS:-dpw-photos}  && \
        mc mirror --quiet --overwrite local/${AWS_BUCKET_REPORTS:-dpw-reports} /out/${AWS_BUCKET_REPORTS:-dpw-reports}
    "

tar -C "${MIRROR_DIR}" -czf "${MINIO_FILE}" .
log "MinIO snapshot: $(du -h "${MINIO_FILE}" | awk '{print $1}')"

# ── 3. Prune ──────────────────────────────────────────────────────────────
prune_old() {
    local pattern="$1"
    local keep="$2"
    local to_delete
    to_delete=$(ls -1t ${BACKUP_DIR}/${pattern} 2>/dev/null | tail -n +$((keep + 1)) || true)
    if [[ -n "${to_delete}" ]]; then
        log "Pruning $(echo "${to_delete}" | wc -l) old ${pattern} files."
        echo "${to_delete}" | xargs -r rm -f
    fi
}

prune_old "dpw-db-*.sql.gz"  "${KEEP}"
prune_old "dpw-minio-*.tar.gz" "${KEEP}"

log "Done. Latest DB backup:    $(ls -1t ${BACKUP_DIR}/dpw-db-*.sql.gz | head -n1)"
log "Done. Latest MinIO backup: $(ls -1t ${BACKUP_DIR}/dpw-minio-*.tar.gz | head -n1)"
log ""
log "REMINDER: /mnt/data is a single disk. Rsync these files off-box to"
log "a second South African location before relying on them."
