param()
$ErrorActionPreference = 'Stop'

$InstallerDir = $PSScriptRoot
$ProjectDir = (Resolve-Path (Join-Path $InstallerDir '../..')).Path
$ComposeFile = Join-Path $InstallerDir 'docker-compose.yml'
$LogFile = Join-Path $InstallerDir 'one-click-update.log'

function Write-UpdateLog {
    param([string]$Message)
    $line = "$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss') $Message"
    Write-Host $line
    try { Add-Content -Path $LogFile -Value $line -Encoding UTF8 } catch {}
}

function Stop-Update {
    param([string]$Message)
    Write-UpdateLog "[ERROR] $Message"
    Write-Host ''
    Write-Host "Update gagal. Detail: $LogFile"
    exit 1
}

try {
    Write-UpdateLog '=== UPDATE DOCKER CLIENT (satu klik) ==='

    if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
        Stop-Update 'Docker tidak ditemukan. Install Docker Desktop lalu jalankan lagi.'
    }
    docker info 2>&1 | Out-Null
    if ($LASTEXITCODE -ne 0) {
        Stop-Update 'Docker engine belum berjalan. Buka Docker Desktop dulu.'
    }
    if (-not (Test-Path $ComposeFile)) {
        Stop-Update "File compose tidak ditemukan: $ComposeFile"
    }

    # Jangan ganggu proses bootstrap yang sedang berjalan.
    $progress = ''
    try {
        $progress = docker compose -f $ComposeFile exec -T app cat /var/www/html/storage/framework/sync-bootstrap-progress.json 2>$null
    } catch {}
    if ($progress -match '"status"\s*:\s*"running"') {
        Stop-Update 'Bootstrap masih berjalan. Tunggu selesai lalu jalankan update lagi.'
    }

    # 1. Perbarui source aplikasi.
    if (Test-Path (Join-Path $ProjectDir '.git')) {
        Write-UpdateLog 'Source: git fetch + pull origin main'
        git -C $ProjectDir fetch origin main 2>&1 | ForEach-Object { Write-UpdateLog $_ }
        if ($LASTEXITCODE -ne 0) { Stop-Update 'git fetch gagal.' }
        git -C $ProjectDir pull --ff-only origin main 2>&1 | ForEach-Object { Write-UpdateLog $_ }
        if ($LASTEXITCODE -ne 0) { Stop-Update 'git pull gagal. Ada perubahan lokal di source.' }
        $commit = (git -C $ProjectDir rev-parse --short HEAD 2>$null | Select-Object -First 1)
    } else {
        Write-UpdateLog 'Source: download ZIP main dari GitHub (folder tanpa .git)'
        $tmpDir = Join-Path $env:TEMP ('ute-src-' + [guid]::NewGuid().ToString('N'))
        $zipFile = "$tmpDir.zip"
        try {
            Invoke-WebRequest -Uri 'https://github.com/bremspace/ute-parts-erp/archive/refs/heads/main.zip' -OutFile $zipFile -UseBasicParsing -TimeoutSec 120
            Expand-Archive -Path $zipFile -DestinationPath $tmpDir -Force
            $extracted = Get-ChildItem -Path $tmpDir -Directory | Select-Object -First 1
            if (-not $extracted) { throw 'ZIP kosong.' }
            Copy-Item (Join-Path $extracted.FullName '*') $ProjectDir -Recurse -Force
            $commit = 'zip'
            try {
                $api = Invoke-RestMethod -Uri 'https://api.github.com/repos/bremspace/ute-parts-erp/commits/main' -Headers @{ 'User-Agent' = 'ute-client-updater' } -TimeoutSec 20
                if ($api.sha) { $commit = $api.sha.Substring(0, 8) }
            } catch {}
        } finally {
            Remove-Item $tmpDir -Recurse -Force -ErrorAction SilentlyContinue
            Remove-Item $zipFile -Force -ErrorAction SilentlyContinue
        }
    }
    if (-not $commit) { $commit = 'unknown' }

    # 2. Build image baru.
    Write-UpdateLog "Build image ute-parts-client:latest (commit $commit)"
    docker build --build-arg "VERSION_COMMIT=$commit" -t ute-parts-client:latest -f (Join-Path $InstallerDir 'Dockerfile') $ProjectDir 2>&1 | ForEach-Object { Write-UpdateLog $_ }
    if ($LASTEXITCODE -ne 0) { Stop-Update 'docker build gagal.' }

    # 3. Recreate container app. Volume database tidak disentuh.
    Write-UpdateLog 'Recreate container app (data DB lokal aman)'
    docker compose -f $ComposeFile up -d --force-recreate app 2>&1 | ForEach-Object { Write-UpdateLog $_ }
    if ($LASTEXITCODE -ne 0) { Stop-Update 'docker compose up gagal.' }

    Start-Sleep -Seconds 5
    docker compose -f $ComposeFile ps 2>&1 | ForEach-Object { Write-UpdateLog $_ }
    Write-UpdateLog "SELESAI. Client memakai commit $commit. Database lokal tidak dihapus."
    Write-Host ''
    Write-Host 'Update selesai. Jendela ini bisa ditutup.'
} catch {
    Stop-Update $_.Exception.Message
}
