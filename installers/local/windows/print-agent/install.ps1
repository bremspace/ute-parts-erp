$ErrorActionPreference = 'Stop'
$src = Split-Path -Parent $MyInvocation.MyCommand.Path
$dest = Join-Path $env:LOCALAPPDATA 'Bremspace\PrintAgent'
$stamp = Get-Date -Format 'yyyyMMddHHmmss'
$exe = Join-Path $dest ('BremspacePrintAgent_' + $stamp + '.exe')

Get-Process -Name 'BremspacePrintAgent' -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue
New-Item -ItemType Directory -Force -Path $dest | Out-Null
Copy-Item -LiteralPath (Join-Path $src 'BremspacePrintAgent.exe') -Destination $exe -Force

$runKey = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Run'
New-ItemProperty -Path $runKey -Name 'BremspacePrintAgent' -Value ('"' + $exe + '"') -PropertyType String -Force | Out-Null

$startMenu = Join-Path $env:APPDATA 'Microsoft\Windows\Start Menu\Programs'
$shortcut = Join-Path $startMenu 'Bremspace Print Agent.lnk'
$ws = New-Object -ComObject WScript.Shell
$sc = $ws.CreateShortcut($shortcut)
$sc.TargetPath = $exe
$sc.WorkingDirectory = $dest
$sc.Description = 'Bremspace Print Agent - cek status & printer'
$sc.Save()

Start-Process -FilePath $exe -WorkingDirectory $dest -ErrorAction SilentlyContinue | Out-Null
Write-Host ('Bremspace Print Agent terpasang di: ' + $exe)
Write-Host 'Ikon di system tray. Klik kanan -> Buka Status.'
