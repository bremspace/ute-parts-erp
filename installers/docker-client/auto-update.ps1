#Requires -Version 5.1
<#
.SYNOPSIS
    Auto-update client Docker: pull main, rebuild image, recreate container.
    Dijalankan oleh Task Scheduler. Aman dijalankan berulang.
#>
[CmdletBinding()]
param(
    [switch] $Install,
    [switch] $Uninstall
)

$ErrorActionPreference = 'Stop'
$InstallerDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$ProjectDir = (Resolve-Path (Join-Path $InstallerDir '../..')).Path
$LogFile = Join-Path $InstallerDir 'auto-update.log'
$LockFile = Join-Path $InstallerDir '.auto-update.lock'
$DisableFile = Join-Path $InstallerDir 'AUTO_UPDATE_DISABLED'
$TaskName = 'UTE-Parts-Client-AutoUpdate'
$ScriptPath = $MyInvocation.MyCommand.Path

function Write-Log {
    param([string] $Message)
    $line = "$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss') $Message"
    Add-Content -Path $LogFile -Value $line -Encoding UTF8
    Write-Host $line
}

if ($Uninstall) {
    Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false -ErrorAction SilentlyContinue
    Write-Log "Scheduled task '$TaskName' dihapus."
    exit 0
}

if ($Install) {
    $taskArgs = '-NoProfile -ExecutionPolicy Bypass -File "' + $ScriptPath + '"'
    $action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $taskArgs
    $trigger = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(10) `
        -RepetitionInterval (New-TimeSpan -Minutes 30)
    Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger `
        -RunLevel Highest -Force | Out-Null
    Write-Log "Scheduled task '$TaskName' terdaftar (tiap 30 menit)."
    exit 0
}

if (Test-Path $DisableFile) {
    Write-Log "Auto-update dinonaktifkan (AUTO_UPDATE_DISABLED ada)."
    exit 0
}

if (Test-Path $LockFile) {
    Write-Log "Proses lain masih berjalan - lewati."
    exit 0
}

New-Item -ItemType File -Path $LockFile -Force | Out-Null
try {
    $local = (& git -C $ProjectDir rev-parse HEAD 2>$null | Select-Object -First 1)
    if (-not $local) { throw 'Gagal membaca commit lokal (git tidak tersedia?).' }

    & git -C $ProjectDir fetch origin main --quiet 2>$null
    $remote = (& git -C $ProjectDir rev-parse origin/main 2>$null | Select-Object -First 1)
    if (-not $remote) { throw 'Gagal membaca origin/main.' }

    if ($local -eq $remote) {
        Write-Log ('Sudah mutakhir (' + $local.Substring(0,7) + ').')
        exit 0
    }

    Write-Log ('Update terdeteksi: ' + $local.Substring(0,7) + ' -> ' + $remote.Substring(0,7))
    & git -C $ProjectDir pull --ff-only origin main 2>&1 | ForEach-Object { Write-Log $_ }
    if ($LASTEXITCODE -ne 0) { throw 'git pull --ff-only gagal.' }

    $commit = (& git -C $ProjectDir rev-parse --short HEAD | Select-Object -First 1)
    $buildArg = 'VERSION_COMMIT=' + $commit
    & docker build --build-arg $buildArg -t ute-parts-client:latest -f (Join-Path $InstallerDir 'Dockerfile') $ProjectDir 2>&1 | ForEach-Object { Write-Log $_ }
    if ($LASTEXITCODE -ne 0) { throw 'docker build gagal.' }

    Push-Location $InstallerDir
    try {
        & docker compose up -d --force-recreate app 2>&1 | ForEach-Object { Write-Log $_ }
        if ($LASTEXITCODE -ne 0) { throw 'docker compose up gagal.' }
    } finally {
        Pop-Location
    }

    Write-Log ('Selesai. Client sekarang pakai commit ' + $commit + '.')
} catch {
    Write-Log ('GAGAL: ' + $_.Exception.Message)
    exit 1
} finally {
    Remove-Item $LockFile -Force -ErrorAction SilentlyContinue
}
