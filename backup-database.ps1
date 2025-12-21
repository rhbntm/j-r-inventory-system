# Database Backup Script for Inventory System
# Quick and easy backup solution

# Configuration
$DatabaseName = "inventory_system2"
$BackupDir = "C:\backups\inventory-system"
$MysqlDumpPath = "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe"
$Username = "root"

# Create backup directory if it doesn't exist
if (-not (Test-Path $BackupDir)) {
    New-Item -ItemType Directory -Force -Path $BackupDir | Out-Null
    Write-Host "Created backup directory: $BackupDir" -ForegroundColor Green
}

# Generate filename with timestamp
$Timestamp = Get-Date -Format "yyyy-MM-dd_HHmmss"
$BackupFile = Join-Path $BackupDir "backup_$Timestamp.sql"

# Perform backup
Write-Host "`nStarting backup of $DatabaseName..." -ForegroundColor Cyan
Write-Host "This may take a few seconds...`n" -ForegroundColor Gray

try {
    & $MysqlDumpPath -u $Username $DatabaseName > $BackupFile 2>&1
    
    if (Test-Path $BackupFile) {
        $FileSize = (Get-Item $BackupFile).Length / 1MB
        Write-Host "✅ Backup completed successfully!" -ForegroundColor Green
        Write-Host "   File: $BackupFile" -ForegroundColor Gray
        Write-Host "   Size: $([math]::Round($FileSize, 2)) MB" -ForegroundColor Gray
        
        # Keep only last 7 backups
        $OldBackups = Get-ChildItem $BackupDir -Filter "backup_*.sql" | 
            Sort-Object CreationTime -Descending | 
            Select-Object -Skip 7
        
        if ($OldBackups) {
            $OldBackups | Remove-Item -Force
            Write-Host "   Cleaned up $($OldBackups.Count) old backup(s)" -ForegroundColor Gray
        }
        
        Write-Host "`n📁 Backup location: $BackupDir" -ForegroundColor Cyan
        Write-Host "✨ You're all set!" -ForegroundColor Green
    } else {
        Write-Host "❌ Backup failed - file not created!" -ForegroundColor Red
    }
} catch {
    Write-Host "❌ Backup failed with error: $_" -ForegroundColor Red
}

Write-Host "`nPress any key to exit..."
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
