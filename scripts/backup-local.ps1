param(
    [string]$BackupDir = "storage/app/backups"
)
$ErrorActionPreference = "Stop"
New-Item -ItemType Directory -Force -Path $BackupDir | Out-Null
$ts = Get-Date -Format "yyyyMMdd-HHmmss"
$outFile = Join-Path $BackupDir "apnaexim-$ts.dump"
docker compose exec -T postgres pg_dump -U apnaexim_migrator -d apnaexim -Fc -f /tmp/apnaexim-backup.dump
docker compose cp postgres:/tmp/apnaexim-backup.dump $outFile
docker compose exec -T postgres rm -f /tmp/apnaexim-backup.dump
$hash = (Get-FileHash $outFile -Algorithm SHA256).Hash
"$hash  $outFile" | Out-File -FilePath "$outFile.sha256" -Encoding utf8
Write-Output "BACKUP_OK file=$outFile sha256=$hash"
