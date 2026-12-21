# ApnaExim Backup & Disaster Recovery Runbook (`BACKUP_AND_DISASTER_RECOVERY.md`)

**Targets:** RPO <= 1 hour (WAL/frequent snapshots in production), RTO <= 4 hours.

## 1. Local Backup & Restore Drill Scripts
- **Backup Script:** `scripts/backup-local.ps1` — dumps PostgreSQL (`pg_dump --format=custom`) and records SHA-256 checksum into `storage/app/backups/`.
- **Isolated Restore Drill Script:** `scripts/restore-drill-local.ps1` — creates a temporary isolated database (`apnaexim_restore_drill`), restores the dump into it without touching the live development database, verifies table counts and RLS status, and drops the drill database.

## 2. Production OCI Backup Strategy (Prepared Locally, Not Executed)
1. Nightly full `pg_dump` + hourly WAL archiving encrypted with age/GPG before upload to private OCI Object Storage bucket (`apnaexim-backups-private`).
2. MinIO / OCI Object Storage versioning enabled for finalized immutable PDFs and compliance attachments.
3. Off-server backup key stored outside the OCI compute node.
