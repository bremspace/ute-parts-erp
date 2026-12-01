$ErrorActionPreference = 'Stop'
$src = Split-Path -Parent $MyInvocation.MyCommand.Path
$dest = Join-Path $env:LOCALAPPDATA 'Bremspace\PrintAgent'
$exe = Join-Path $dest 'BremspacePrintAgent.exe'

Get-Process -Name 'BremspacePrintAgent' -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue
New-Item -ItemType Directory -Force -Path $dest | Out-Null
Copy-Item -LiteralPath (Join-Path $src 'BremspacePrintAgent.exe') -Destination $exe -Force

$runKey = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Run'
New-ItemProperty -Path $runKey -Name 'BremspacePrintAgent' -Value ('"' + $exe + '"') -PropertyType String -Force | Out-Null

Start-Process -FilePath $exe -WorkingDirectory $dest | Out-Null
Write-Host ('Bremspace Print Agent terpasang di: ' + $dest)
Write-Host 'Agent akan otomatis jalan setiap login.'
