param(
    [string]$TargetDir = (Join-Path $env:USERPROFILE 'Documents\UTEDatabaseBackups'),
    [int]$KeepDays = 7,
    [string]$RemoteUrl = 'https://uteparts.id'
)

$ErrorActionPreference = 'Stop'
$skripsi = Join-Path $PSScriptRoot 'auto-backup.ps1'
if (-not (Test-Path $skripsi)) { throw "Skripsi tidak ditemukan: $skripsi" }

New-Item -ItemType Directory -Force -Path $TargetDir | Out-Null

# Secret tidak ditaruh di argumen tugas (tersimpan plain di XML Task Scheduler).
# Isi SYNC_API_SECRET di .env aplikasi, atau pakai aplikasi tray (DPAPI).
$argumen = '-NoProfile -ExecutionPolicy Bypass -File "{0}" -TargetDir "{1}" -KeepDays {2} -RemoteUrl "{3}"' -f $skripsi, $TargetDir, $KeepDays, $RemoteUrl
$aksi = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $argumen -WorkingDirectory $PSScriptRoot

$trigger = @(
    New-ScheduledTaskTrigger -Daily -At '03:30'
    New-ScheduledTaskTrigger -Daily -At '14:00'
)

$pengaturan = New-ScheduledTaskSettingsSet -StartWhenAvailable -ExecutionTimeLimit (New-TimeSpan -Minutes 30)

Register-ScheduledTask -TaskName 'UTE Database Backup' `
    -Action $aksi -Trigger $trigger -Settings $pengaturan `
    -User $env:USERNAME -Description 'Unduh backup database terbaru dari cloud Bremspace ERP' -Force | Out-Null

# Shortcut "Cek Backup" di Start Menu — karyawan tinggal klik.
$cekBackup = Join-Path $PSScriptRoot 'cek-backup.cmd'
if (Test-Path $cekBackup) {
    $shortcutPath = Join-Path $env:APPDATA 'Microsoft\Windows\Start Menu\Programs\Cek UTE Database Backup.lnk'
    $ws = New-Object -ComObject WScript.Shell
    $shortcut = $ws.CreateShortcut($shortcutPath)
    $shortcut.TargetPath = $cekBackup
    $shortcut.WorkingDirectory = $PSScriptRoot
    $shortcut.Description = 'Cek & unduh backup database terbaru dari cloud'
    $shortcut.Save()
}

Write-Host 'Tugas terjadwal dipasang: UTE Database Backup (03:30 & 14:00).'
Write-Host "Folder backup: $TargetDir"
Write-Host 'Start Menu: Cek UTE Database Backup'
Write-Host 'Uji sekarang: powershell -ExecutionPolicy Bypass -File auto-backup.ps1'
