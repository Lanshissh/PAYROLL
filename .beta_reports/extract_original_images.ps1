$ErrorActionPreference = 'Stop'
$source = 'C:\Users\JDNSI\Downloads\REPORTS_backup_before_beta_update.docx'
$out = Join-Path $PSScriptRoot 'original_images'
$temp = Join-Path $env:TEMP ('extract_report_' + [guid]::NewGuid().ToString('N'))
$zip = Join-Path $temp 'report.zip'
$tree = Join-Path $temp 'tree'
if (Test-Path $out) { Remove-Item -LiteralPath $out -Recurse -Force }
New-Item -ItemType Directory -Path $out | Out-Null
New-Item -ItemType Directory -Path $temp | Out-Null
Copy-Item -LiteralPath $source -Destination $zip
Expand-Archive -LiteralPath $zip -DestinationPath $tree
Copy-Item -Path (Join-Path $tree 'word\media\*') -Destination $out
Add-Type -AssemblyName System.Drawing
Get-ChildItem -LiteralPath $out -File | ForEach-Object {
    try {
        $img = [System.Drawing.Image]::FromFile($_.FullName)
        [pscustomobject]@{ Name=$_.Name; Width=$img.Width; Height=$img.Height; Length=$_.Length }
        $img.Dispose()
    } catch {
        [pscustomobject]@{ Name=$_.Name; Width=0; Height=0; Length=$_.Length }
    }
} | Sort-Object Name
Remove-Item -LiteralPath $temp -Recurse -Force
