param(
    [string]$TargetDir = (Join-Path $env:USERPROFILE 'Documents\UTEDatabaseBackups'),
    [int]$KeepDays = 7,
    [string]$RemoteUrl = 'https://uteparts.id',
    [string]$ApiSecret = ''
)

$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

function Write-Log([string]$pesan) {
    $baris = '{0} {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $pesan
    Write-Host $baris
    Add-Content -Path (Join-Path $TargetDir 'backup.log') -Value $baris -ErrorAction SilentlyContinue
}

function Get-EnvValue([string[]]$baris, [string]$kunci) {
    $barisEnv = $baris | Where-Object { $_ -match "^\s*$kunci\s*=" } | Select-Object -First 1
    if (-not $barisEnv) { return '' }
    $nilai = $barisEnv -replace "^\s*$kunci\s*=\s*", ''
    return $nilai.Trim().Trim('"', "'")
}

function New-SyncHeader([string]$secret, [string]$nodeId) {
    $ts = [DateTimeOffset]::UtcNow.ToUnixTimeSeconds()
    $hmac = [System.Security.Cryptography.HMACSHA256]::new([Text.Encoding]::UTF8.GetBytes($secret))
    # GET tanpa query → payload yang ditandatangani adalah "$ts."
    $tanda = -join ($hmac.ComputeHash([Text.Encoding]::UTF8.GetBytes("$ts.")) | ForEach-Object { $_.ToString('x2') })
    return @{
        'X-Sync-Node'      = $nodeId
        'X-Sync-Timestamp' = [string]$ts
        'X-Sync-Signature' = $tanda
        'Accept'           = 'application/json'
    }
}

New-Item -ItemType Directory -Force -Path $TargetDir | Out-Null

# Cari .env aplikasi (install WindowsNative atau Docker client).
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..\..\..')).Path
$envFile = @(
    (Join-Path $projectRoot '.env'),
    (Join-Path $projectRoot 'storage\.env')
) | Where-Object { Test-Path $_ } | Select-Object -First 1

# .env boleh tidak ada — kredensial bisa datang dari parameter tray app.
$barisEnv = if ($envFile) { Get-Content $envFile } else { @() }

$secret = Get-EnvValue $barisEnv 'SYNC_API_SECRET'
$nodeId = Get-EnvValue $barisEnv 'SYNC_NODE_ID'
$base = Get-EnvValue $barisEnv 'SYNC_REMOTE_URL'

# Environment variable lebih aman daripada argumen proses (terlihat di Task Manager).
if ([string]::IsNullOrWhiteSpace($secret)) { $secret = $env:BREM_BACKUP_SECRET }
if ([string]::IsNullOrWhiteSpace($secret)) { $secret = $ApiSecret }
if ([string]::IsNullOrWhiteSpace($secret)) {
    throw 'SYNC_API_SECRET belum terisi — isi .env atau berikan -ApiSecret'
}
if ([string]::IsNullOrWhiteSpace($base)) { $base = $RemoteUrl }
if ([string]::IsNullOrWhiteSpace($base)) { throw 'URL cloud belum tersedia' }
if ([string]::IsNullOrWhiteSpace($nodeId)) { $nodeId = 'PC-CLIENT' }
$base = $base.TrimEnd('/')

try {
    $header = New-SyncHeader $secret $nodeId
    $latest = Invoke-RestMethod -Uri "$base/api/internal/backup/latest" -Headers $header -UseBasicParsing -TimeoutSec 60
    if (-not $latest.success) { throw ($latest.message -or 'Gagal mengambil info backup') }

    $nama = [string]$latest.data.filename
    $ukuran = [int64]$latest.data.size
    $sha = ([string]$latest.data.sha256).ToLowerInvariant()
    $tujuan = Join-Path $TargetDir $nama

    if ((Test-Path $tujuan) -and ((Get-Item $tujuan).Length -eq $ukuran)) {
        Write-Log "Lewati: $nama sudah ada & ukuran sama."
    } else {
        $tmp = "$tujuan.tmp"
        $headerUnduh = New-SyncHeader $secret $nodeId
        $headerUnduh['Accept'] = 'application/octet-stream'
        Invoke-WebRequest -Uri "$base/api/internal/backup/download/$([uri]::EscapeDataString($nama))" `
            -Headers $headerUnduh -OutFile $tmp -UseBasicParsing -TimeoutSec 900

        if ((Get-Item $tmp).Length -ne $ukuran) { throw 'Ukuran berkas tidak sesuai' }
        $hashLokal = (Get-FileHash $tmp -Algorithm SHA256).Hash.ToLowerInvariant()
        if ($sha -and $hashLokal -ne $sha) { throw 'SHA256 tidak sesuai — berkas dibatalkan' }

        Move-Item -LiteralPath $tmp -Destination $tujuan -Force
        Write-Log "Berhasil: $nama ($ukuran bytes)"
    }

    Get-ChildItem -LiteralPath $TargetDir -File |
        Where-Object { $_.Extension -in '.gz', '.zip' -and $_.LastWriteTime -lt (Get-Date).AddDays(-$KeepDays) } |
        Remove-Item -Force -ErrorAction SilentlyContinue
} catch {
    Write-Log ("GAGAL: " + $_.Exception.Message)
    throw
}
