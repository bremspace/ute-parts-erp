param([switch]$CheckOnly)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing

$InstallerDir = $PSScriptRoot
$ProjectDir = (Resolve-Path (Join-Path $InstallerDir '../..')).Path
$UpdateScript = Join-Path $InstallerDir 'one-click-update.ps1'
$ComposeFile = Join-Path $InstallerDir 'docker-compose.yml'
$LogFile = Join-Path $InstallerDir 'one-click-update.log'
$StreamLog = Join-Path $InstallerDir 'updater-gui-stream.log'
$StreamErr = Join-Path $InstallerDir 'updater-gui-stream.err'
$Repo = 'bremspace/ute-parts-erp'

function Get-LocalCommit {
    # Commit yang benar-benar dipakai client ada di dalam image/container.
    try {
        if (Test-Path $ComposeFile) {
            $v = docker compose -f $ComposeFile exec -T app cat /var/www/html/version.json 2>$null | Out-String
            $obj = $v | ConvertFrom-Json
            if ($obj.commit) { return $obj.commit.Substring(0, [Math]::Min(8, $obj.commit.Length)) }
        }
    } catch {}
    try {
        if (Test-Path (Join-Path $ProjectDir '.git')) {
            $c = git -C $ProjectDir rev-parse --short HEAD 2>$null | Select-Object -First 1
            if ($c) { return $c.Trim() }
        }
    } catch {}
    try {
        if (Test-Path (Join-Path $ProjectDir 'version.json')) {
            $c = (Get-Content (Join-Path $ProjectDir 'version.json') -Raw | ConvertFrom-Json).commit
            if ($c) { return $c.Substring(0, [Math]::Min(8, $c.Length)) }
        }
    } catch {}
    return 'tidak diketahui'
}

function Get-RemoteCommit {
    try {
        $api = Invoke-RestMethod -Uri "https://api.github.com/repos/$Repo/commits/main" `
            -Headers @{ 'User-Agent' = 'ute-client-updater-gui' } -TimeoutSec 25
        if ($api.sha) { return $api.sha.Substring(0, 8) }
    } catch {}
    return 'tidak tersedia'
}

if ($CheckOnly) {
    "lokal=$(Get-LocalCommit) terbaru=$(Get-RemoteCommit)"
    exit 0
}

# ---------- Form ----------
$form = New-Object System.Windows.Forms.Form
$form.Text = 'UTEParts Client Updater'
$form.Size = New-Object System.Drawing.Size(760, 540)
$form.StartPosition = 'CenterScreen'
$form.FormBorderStyle = 'FixedDialog'
$form.MaximizeBox = $false

$lblLocal = New-Object System.Windows.Forms.Label
$lblLocal.Location = New-Object System.Drawing.Point(20, 22)
$lblLocal.Size = New-Object System.Drawing.Size(360, 20)
$lblLocal.Text = 'Commit lokal: -'
$form.Controls.Add($lblLocal)

$lblRemote = New-Object System.Windows.Forms.Label
$lblRemote.Location = New-Object System.Drawing.Point(20, 46)
$lblRemote.Size = New-Object System.Drawing.Size(360, 20)
$lblRemote.Text = 'Commit terbaru: -'
$form.Controls.Add($lblRemote)

$lblStatus = New-Object System.Windows.Forms.Label
$lblStatus.Location = New-Object System.Drawing.Point(20, 70)
$lblStatus.Size = New-Object System.Drawing.Size(710, 20)
$lblStatus.Text = 'Siap. Klik "Cek Update" atau langsung "Update Sekali Klik".'
$form.Controls.Add($lblStatus)

$btnCheck = New-Object System.Windows.Forms.Button
$btnCheck.Location = New-Object System.Drawing.Point(20, 104)
$btnCheck.Size = New-Object System.Drawing.Size(150, 34)
$btnCheck.Text = 'Cek Update'
$form.Controls.Add($btnCheck)

$btnUpdate = New-Object System.Windows.Forms.Button
$btnUpdate.Location = New-Object System.Drawing.Point(180, 104)
$btnUpdate.Size = New-Object System.Drawing.Size(190, 34)
$btnUpdate.Text = 'Update Sekali Klik'
$form.Controls.Add($btnUpdate)

$btnLog = New-Object System.Windows.Forms.Button
$btnLog.Location = New-Object System.Drawing.Point(380, 104)
$btnLog.Size = New-Object System.Drawing.Size(140, 34)
$btnLog.Text = 'Buka Log'
$form.Controls.Add($btnLog)

$btnClose = New-Object System.Windows.Forms.Button
$btnClose.Location = New-Object System.Drawing.Point(610, 104)
$btnClose.Size = New-Object System.Drawing.Size(120, 34)
$btnClose.Text = 'Tutup'
$form.Controls.Add($btnClose)

$bar = New-Object System.Windows.Forms.ProgressBar
$bar.Location = New-Object System.Drawing.Point(20, 150)
$bar.Size = New-Object System.Drawing.Size(710, 12)
$bar.Style = 'Blocks'
$form.Controls.Add($bar)

$log = New-Object System.Windows.Forms.RichTextBox
$log.Location = New-Object System.Drawing.Point(20, 174)
$log.Size = New-Object System.Drawing.Size(710, 305)
$log.ReadOnly = $true
$log.BackColor = [System.Drawing.Color]::FromArgb(18, 20, 28)
$log.ForeColor = [System.Drawing.Color]::FromArgb(220, 230, 240)
$log.Font = New-Object System.Drawing.Font('Consolas', 9)
$log.ScrollBars = 'Vertical'
$form.Controls.Add($log)

function Add-LogLine {
    param([string]$Text)
    if ([string]::IsNullOrWhiteSpace($Text)) { return }
    $log.AppendText($Text + [Environment]::NewLine)
    $log.SelectionStart = $log.TextLength
    $log.ScrollToCaret()
}

function Set-Busy {
    param([bool]$Busy)
    $btnCheck.Enabled = -not $Busy
    $btnUpdate.Enabled = -not $Busy
    if ($Busy) { $bar.Style = 'Marquee' } else { $bar.Style = 'Blocks'; $bar.Value = 0 }
}

$script:proc = $null
$script:reader = $null

$timer = New-Object System.Windows.Forms.Timer
$timer.Interval = 400
$timer.add_Tick({
    if ($script:reader) {
        try {
            while ($null -ne ($line = $script:reader.ReadLine())) { Add-LogLine $line }
        } catch {}
    }
    if ($script:proc -and $script:proc.HasExited) {
        $timer.Stop()
        if ($script:reader) { $script:reader.Dispose(); $script:reader = $null }
        $script:proc.Dispose()
        $script:proc = $null
        Set-Busy $false
        if (Test-Path $StreamErr) {
            $errText = (Get-Content $StreamErr -Raw -ErrorAction SilentlyContinue).Trim()
            if ($errText) { Add-LogLine "[stderr] $errText" }
        }
        $lblStatus.Text = 'Selesai. Cek baris terakhir di log. Tutup jendela ini kalau sudah benar.'
        $lblLocal.Text = "Commit lokal: $(Get-LocalCommit)"
    }
})
$form.Controls.Add($timer)

$btnCheck.add_Click({
    $lblStatus.Text = 'Mengecek commit terbaru di GitHub...'
    $lblLocal.Text = "Commit lokal: $(Get-LocalCommit)"
    $lblRemote.Text = "Commit terbaru: $(Get-RemoteCommit)"
    $lblStatus.Text = 'Cek selesai.'
})

$btnUpdate.add_Click({
    if (-not (Test-Path $UpdateScript)) {
        [System.Windows.Forms.MessageBox]::Show("File tidak ditemukan: $UpdateScript", 'Updater', 'OK', 'Error')
        return
    }
    Set-Busy $true
    Add-LogLine '=== Memulai update client ==='
    [System.IO.File]::WriteAllText($StreamLog, '')
    [System.IO.File]::WriteAllText($StreamErr, '')
    try {
        $script:proc = Start-Process powershell -NoProfile -ExecutionPolicy Bypass `
            -ArgumentList @('-File', "`"$UpdateScript`"") `
            -RedirectStandardOutput $StreamLog -RedirectStandardError $StreamErr `
            -WindowStyle Hidden -PassThru
        $script:reader = New-Object System.IO.StreamReader(
            [System.IO.File]::Open($StreamLog, 'Open', 'Read', 'ReadWrite'))
        $timer.Start()
    } catch {
        Set-Busy $false
        Add-LogLine "[ERROR] $($_.Exception.Message)"
    }
})

$btnLog.add_Click({
    if (Test-Path $LogFile) { Start-Process notepad.exe $LogFile }
    else { [System.Windows.Forms.MessageBox]::Show("Log belum ada: $LogFile", 'Updater') }
})

$btnClose.add_Click({ $form.Close() })

$lblLocal.Text = "Commit lokal: $(Get-LocalCommit)"
$lblRemote.Text = "Commit terbaru: $(Get-RemoteCommit)"
Add-LogLine "Updater GUI siap. Folder client: $ProjectDir"
[void]$form.ShowDialog()
