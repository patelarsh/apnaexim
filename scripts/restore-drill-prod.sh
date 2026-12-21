#!/usr/bin/env bash
set -euo pipefail

# Isolated Production Restore Drill Script for Ubuntu OCI Server
# Never overwrites the live 'apnaexim' database.

INPUT_FILE="${1:?Usage: $0 <path-to-dump-or-enc-file>}"
WORK_DUMP="/tmp/apnaexim_drill_${RANDOM}.dump"
DRILL_DB="apnaexim_restore_drill"

cleanup() {
  rm -f "${WORK_DUMP}"
  docker compose -f /opt/apnaexim/docker-compose.prod.yml exec -T postgres \
    psql -U apnaexim_migrator -d postgres -c "DROP DATABASE IF EXISTS ${DRILL_DB};" >/dev/null 2>&1 || true
}
trap cleanup EXIT

if [[ "${INPUT_FILE}" == *.enc ]]; then
  : "${BACKUP_ENCRYPTION_PASSPHRASE:?BACKUP_ENCRYPTION_PASSPHRASE is required to decrypt .enc backup}"
  openssl enc -d -aes-256-cbc -pbkdf2 \
    -in "${INPUT_FILE}" -out "${WORK_DUMP}" \
    -pass env:BACKUP_ENCRYPTION_PASSPHRASE
else
  cp "${INPUT_FILE}" "${WORK_DUMP}"
fi

START_MS=$(date +%s%3N)
docker compose -f /opt/apnaexim/docker-compose.prod.yml exec -T postgres \
  psql -U apnaexim_migrator -d postgres -c "DROP DATABASE IF EXISTS ${DRILL_DB};"
docker compose -f /opt/apnaexim/docker-compose.prod.yml exec -T postgres \
  psql -U apnaexim_migrator -d postgres -c "CREATE DATABASE ${DRILL_DB} OWNER apnaexim_migrator;"

docker compose -f /opt/apnaexim/docker-compose.prod.yml exec -T postgres \
  pg_restore -U apnaexim_migrator -d "${DRILL_DB}" --no-owner < "${WORK_DUMP}"

RLS_COUNT=$(docker compose -f /opt/apnaexim/docker-compose.prod.yml exec -T postgres \
  psql -U apnaexim_migrator -d "${DRILL_DB}" -tAc \
  "SELECT COUNT(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND c.relforcerowsecurity=true;")
TENANT_COUNT=$(docker compose -f /opt/apnaexim/docker-compose.prod.yml exec -T postgres \
  psql -U apnaexim_migrator -d "${DRILL_DB}" -tAc "SELECT COUNT(*) FROM tenants;")
END_MS=$(date +%s%3N)

echo "PROD_RESTORE_DRILL_OK rls_tables=${RLS_COUNT} tenants=${TENANT_COUNT} elapsed_ms=$((END_MS - START_MS))"
