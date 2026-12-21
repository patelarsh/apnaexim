#!/usr/bin/env bash
set -euo pipefail

# Production PostgreSQL + Encrypted Backup Script for Ubuntu OCI Server
# Requires: BACKUP_ENCRYPTION_PASSPHRASE (or KMS/Age key) in environment.

BACKUP_DIR="${BACKUP_DIR:-/var/backups/apnaexim}"
TIMESTAMP="$(date -u +%Y%m%d-%H%M%S)"
DUMP_FILE="${BACKUP_DIR}/apnaexim-${TIMESTAMP}.dump"
ENC_FILE="${DUMP_FILE}.enc"

mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

docker compose -f /opt/apnaexim/docker-compose.prod.yml exec -T postgres \
  pg_dump -U apnaexim_migrator -d apnaexim -Fc > "${DUMP_FILE}"

sha256sum "${DUMP_FILE}" > "${DUMP_FILE}.sha256"

if [[ -n "${BACKUP_ENCRYPTION_PASSPHRASE:-}" ]]; then
  openssl enc -aes-256-cbc -pbkdf2 -salt \
    -in "${DUMP_FILE}" -out "${ENC_FILE}" \
    -pass env:BACKUP_ENCRYPTION_PASSPHRASE
  sha256sum "${ENC_FILE}" > "${ENC_FILE}.sha256"
  rm -f "${DUMP_FILE}"
  echo "ENCRYPTED_BACKUP_OK file=${ENC_FILE}"
else
  echo "UNENCRYPTED_BACKUP_OK file=${DUMP_FILE} (set BACKUP_ENCRYPTION_PASSPHRASE for production)"
fi

# Retention: keep 14 days locally; mirror encrypted files to private OCI Object Storage bucket via oci-cli/rclone.
find "${BACKUP_DIR}" -type f -mtime +14 -delete
