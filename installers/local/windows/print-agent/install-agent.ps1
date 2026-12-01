$ErrorActionPreference = 'Stop'
$dir = Split-Path -Parent $MyInvocation.MyCommand.Path
$startup = [Environment]::GetFolderPath('Startup')
$source = Join-Path $dir 'start-print-agent.vbs'
$target = Join-Path $startup 'BremspacePrintAgent.vbs'
Copy-Item -LiteralPath $source -Destination $target -Force

# Jalankan langsung sekarang (tanpa admin)
$node = (Get-Command node).Source
Start-Process -FilePath $node -ArgumentList "`"$dir\agent.js`"" -WorkingDirectory $dir -WindowStyle Hidden
Write-Host "Bremspace Print Agent terpasang di Startup & berjalan sekarang."
Write-Host "Startup: $target"
