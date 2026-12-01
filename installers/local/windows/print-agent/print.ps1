param(
    [Parameter(Mandatory = $true)][string]$PrinterName,
    [string]$TextFile = '',
    [string]$ImageFile = '',
    [int]$FontSize = 9,
    [switch]$Landscape
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing

$doc = New-Object System.Drawing.Printing.PrintDocument
$doc.PrinterSettings.PrinterName = $PrinterName
if (-not $doc.PrinterSettings.IsValid) {
    throw "Printer tidak valid: $PrinterName"
}

$doc.DefaultPageSettings.Landscape = [bool]$Landscape
$doc.DefaultPageSettings.Margins = New-Object System.Drawing.Printing.Margins(5, 5, 5, 5)

$lines = @()
if ($TextFile -ne '' -and (Test-Path -LiteralPath $TextFile)) {
    $lines = @(Get-Content -LiteralPath $TextFile -Encoding UTF8)
}

$img = $null
if ($ImageFile -ne '' -and (Test-Path -LiteralPath $ImageFile)) {
    $img = [System.Drawing.Image]::FromFile($ImageFile)
}

$font = New-Object System.Drawing.Font('Consolas', [single]$FontSize)
$brush = [System.Drawing.Brushes]::Black
$script:posY = 0

$onPrint = {
    param($sender, $e)
    $g = $e.Graphics
    $margin = 6

    if ($null -ne $img) {
        $maxW = $e.PageBounds.Width - (2 * $margin)
        $maxH = $e.PageBounds.Height - (2 * $margin)
        $ratio = [Math]::Min($maxW / $img.Width, $maxH / $img.Height)
        $w = [int]($img.Width * $ratio)
        $h = [int]($img.Height * $ratio)
        $g.DrawImage($img, $margin, $margin, $w, $h)
        $e.HasMorePages = $false
        return
    }

    $lineH = $g.MeasureString('Mg', $font).Height + 1
    $bottom = $e.PageBounds.Height - $margin

    foreach ($line in $lines) {
        if (($script:posY + $lineH) -gt $bottom) {
            $script:posY = 0
            $e.HasMorePages = $true
            return
        }
        $g.DrawString([string]$line, $font, $brush, [single]$margin, [single]($margin + $script:posY))
        $script:posY += $lineH
    }
    $script:posY = 0
    $e.HasMorePages = $false
}

$doc.add_PrintPage($onPrint)
try {
    $doc.Print()
    Write-Output 'PRINT_OK'
} finally {
    $doc.remove_PrintPage($onPrint)
    $font.Dispose()
    if ($null -ne $img) { $img.Dispose() }
    $doc.Dispose()
}
