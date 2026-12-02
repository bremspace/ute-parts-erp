$ErrorActionPreference = 'Stop'
Get-Process -ErrorAction SilentlyContinue |
    Where-Object { $_.ProcessName -like 'UTEPrintAgent*' } |
    Stop-Process -Force -ErrorAction SilentlyContinue
$runKey = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Run'
Remove-ItemProperty -Path $runKey -Name 'UTEPrintAgent' -ErrorAction SilentlyContinue
$dest = Join-Path $env:LOCALAPPDATA 'UTE\PrintAgent'
Remove-Item -LiteralPath $dest -Recurse -Force -ErrorAction SilentlyContinue
Write-Host 'UTE Print Agent dihapus.'
