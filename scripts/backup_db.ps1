<#>
.SYNOPSIS
    Creates a MySQL database backup with timestamp.

.DESCRIPTION
    Creates a compressed SQL dump of the apsdreamhome database.
    Stores in backups/db/ directory with timestamp.

.NOTES
    Run as scheduled task daily at 00:30.
#>

param(
    [string]$BackupDir = "C:\xampp\htdocs\apsdreamhome\backups\db",
    [string]$DbName = "apsdreamhome",
    [string]$DbUser = "root",
    [string]$DbPass = "",
    [string]$MySQLPath = "C:\xampp\mysql\bin"
)

$ErrorActionPreference = 'Stop'

# Create backup directory if not exists
if (-not (Test-Path $BackupDir)) {
    New-Item -ItemType Directory -Path $BackupDir -Force | Out-Null
}

$timestamp = Get-Date -Format "yyyy-MM-dd_HH-mm-ss"
$backupFile = "$BackupDir\apsdreamhome_$timestamp.sql"
$compressedFile = "$backupFile.gz"

Write-Host "=== Database Backup Started ===" -ForegroundColor Cyan
Write-Host "Database: $DbName"
Write-Host "Output: $compressedFile"

try {
    # Build mysqldump command
    $cmd = "$MySQLPath\mysqldump.exe"
    $args = @(
        "--user=$DbUser",
        "--databases", $DbName,
        "--single-transaction",
        "--routines",
        "--triggers",
        "--events",
        "--hex-blob",
        "--skip-lock-tables",
        "--quick",
        "--max_allowed_packet=1G"
    )
    
    if ($DbPass) {
        $args += "--password=$DbPass"
    }
    
    Write-Host "Running mysqldump..."
    $process = Start-Process -FilePath $cmd -ArgumentList $args -NoNewWindow -Wait -PassThru -RedirectStandardOutput $backupFile -RedirectStandardError "$backupFile.err"
    
    if ($process.ExitCode -ne 0) {
        $err = Get-Content "$backupFile.err" -Raw
        throw "mysqldump failed with exit code $($process.ExitCode): $err"
    }
    
    # Compress (prefer 7-Zip .gz, fallback to built-in Compress-Archive .zip)
    Write-Host "Compressing backup..."
    $sevenZip = "C:\Program Files\7-Zip\7z.exe"
    if (Test-Path $sevenZip) {
        & $sevenZip a -tgzip $compressedFile $backupFile | Out-Null
        $finalFile = $compressedFile
    } else {
        $finalFile = "$backupFile.zip"
        Compress-Archive -Path $backupFile -DestinationPath $finalFile -Force
    }

    # Remove uncompressed file
    Remove-Item $backupFile -Force
    Remove-Item "$backupFile.err" -Force -ErrorAction SilentlyContinue

    $size = (Get-Item $finalFile).Length
    $sizeMB = [math]::Round($size / 1MB, 2)

    Write-Host "Backup completed: $finalFile ($sizeMB MB)" -ForegroundColor Green

    # Cleanup old backups (keep last 30 days)
    $cutoff = (Get-Date).AddDays(-30)
    Get-ChildItem $BackupDir -Filter "apsdreamhome_*.sql*" | Where-Object { $_.LastWriteTime -lt $cutoff -and $_.Name -notlike "*.err" } | Remove-Item -Force
    Write-Host "Old backups cleaned up (older than 30 days)"
    
    Write-Host "=== Backup Completed Successfully ===" -ForegroundColor Green
    
} catch {
    Write-Error "Backup failed: $_"
    exit 1
}
