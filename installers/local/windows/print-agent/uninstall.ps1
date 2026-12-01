$ErrorActionPreference = 'Stop'
Get-Process -Name 'BremspacePrintAgent' -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue
$runKey = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Run'
Remove-ItemProperty -Path $runKey -Name 'BremspacePrintAgent' -ErrorAction SilentlyContinue
$dest = Join-Path $env:LOCALAPPDATA 'Bremspace\PrintAgent'
Remove-Item -LiteralPath $dest -Recurse -Force -ErrorAction SilentlyContinue
Write-Host 'Bremspace Print Agent dihapus.'
