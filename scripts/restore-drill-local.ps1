param(
    [Parameter(Mandatory = $true)]
    [string]$DumpFile
)
$ErrorActionPreference = "Stop"
$sw = [System.Diagnostics.Stopwatch]::StartNew()
docker compose exec -T postgres psql -U apnaexim_migrator -d postgres -c "DROP DATABASE IF EXISTS apnaexim_restore_drill;"
docker compose exec -T postgres psql -U apnaexim_migrator -d postgres -c "CREATE DATABASE apnaexim_restore_drill OWNER apnaexim_migrator;"
docker compose cp $DumpFile postgres:/tmp/apnaexim-restore.dump
docker compose exec -T postgres pg_restore -U apnaexim_migrator -d apnaexim_restore_drill --no-owner /tmp/apnaexim-restore.dump
docker compose exec -T postgres rm -f /tmp/apnaexim-restore.dump
$rlsCount = docker compose exec -T postgres psql -U apnaexim_migrator -d apnaexim_restore_drill -tAc "SELECT COUNT(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND c.relforcerowsecurity=true;"
$tenantCount = docker compose exec -T postgres psql -U apnaexim_migrator -d apnaexim_restore_drill -tAc "SELECT COUNT(*) FROM tenants;"
docker compose exec -T postgres psql -U apnaexim_migrator -d postgres -c "DROP DATABASE IF EXISTS apnaexim_restore_drill;"
$sw.Stop()
Write-Output "RESTORE_DRILL_OK rls_tables=$rlsCount tenants=$tenantCount elapsed_ms=$($sw.ElapsedMilliseconds)"
