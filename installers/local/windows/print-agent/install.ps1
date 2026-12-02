$ErrorActionPreference = 'Stop'
$src = Split-Path -Parent $MyInvocation.MyCommand.Path
$dest = Join-Path $env:LOCALAPPDATA 'UTE\PrintAgent'
$stamp = Get-Date -Format 'yyyyMMddHHmmss'
$exe = Join-Path $dest ('UTEPrintAgent_' + $stamp + '.exe')

# Nama proses mengikuti nama file versi (UTEPrintAgent_YYYY...).
Get-Process -ErrorAction SilentlyContinue |
    Where-Object { $_.ProcessName -like 'UTEPrintAgent*' } |
    Stop-Process -Force -ErrorAction SilentlyContinue
New-Item -ItemType Directory -Force -Path $dest | Out-Null
# Setup.exe mengekstrak ke folder temp (tanpa subfolder dist);jalankan manual
# dari repo memakai dist\UTEPrintAgent.exe.
$sumberExe = Join-Path $src 'dist\UTEPrintAgent.exe'
if (-not (Test-Path $sumberExe)) { $sumberExe = Join-Path $src 'UTEPrintAgent.exe' }
Copy-Item -LiteralPath $sumberExe -Destination $exe -Force

# Sisa versi lama tidak perlu menumpuk di %LOCALAPPDATA%. Simpan 2 terbaru.
Get-ChildItem -LiteralPath $dest -Filter 'UTEPrintAgent_*.exe' -File -ErrorAction SilentlyContinue |
    Sort-Object LastWriteTime -Descending |
    Select-Object -Skip 2 |
    Remove-Item -Force -ErrorAction SilentlyContinue

$runKey = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Run'
New-ItemProperty -Path $runKey -Name 'UTEPrintAgent' -Value ('"' + $exe + '"') -PropertyType String -Force | Out-Null

$startMenu = Join-Path $env:APPDATA 'Microsoft\Windows\Start Menu\Programs'
$shortcut = Join-Path $startMenu 'UTE Print Agent.lnk'
$ws = New-Object -ComObject WScript.Shell
$sc = $ws.CreateShortcut($shortcut)
$sc.TargetPath = $exe
$sc.WorkingDirectory = $dest
$sc.Description = 'UTE Print Agent - cek status & printer'
$sc.Save()

Start-Process -FilePath $exe -WorkingDirectory $dest -ErrorAction SilentlyContinue | Out-Null
Write-Host ('UTE Print Agent terpasang di: ' + $exe)
Write-Host 'Ikon di system tray. Klik kanan -> Buka Status.'
