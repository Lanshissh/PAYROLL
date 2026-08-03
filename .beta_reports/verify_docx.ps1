$ErrorActionPreference = 'Stop'
$root = Resolve-Path (Join-Path $PSScriptRoot '..')
$docx = Join-Path $root 'REPORTS_BETA_TESTING.docx'
$temp = Join-Path $env:TEMP ('report_verify_' + [guid]::NewGuid().ToString('N'))
$zip = Join-Path $temp 'report.zip'
$out = Join-Path $temp 'unzipped'
New-Item -ItemType Directory -Path $temp | Out-Null
Copy-Item -LiteralPath $docx -Destination $zip
Expand-Archive -LiteralPath $zip -DestinationPath $out
[xml]$xml = Get-Content -LiteralPath (Join-Path $out 'word\document.xml') -Raw
$textNodes = $xml.SelectNodes("//*[local-name()='t']") | ForEach-Object { $_.'#text' }
$text = (($textNodes -join ' ') -replace '\s+', ' ')
$expected = @(
  'BETA TESTING - NON-OBVIOUS SYSTEM REPORTS',
  '1. Duplicate Biometric Punch Handling',
  '2. Cross-Module Consistency',
  '3. Stale Timesheet Recalculation',
  '4. Salary-Inclusive Night Shift',
  '5. Payroll #1 Regeneration Comparison'
)
$media = Get-ChildItem -LiteralPath (Join-Path $out 'word\media') -File
foreach ($item in $expected) {
  [pscustomobject]@{ Check = $item; Present = $text.Contains($item) }
}
[pscustomobject]@{ Check = 'Embedded media files'; Present = ($media.Count -ge 5); Count = $media.Count }
[pscustomobject]@{ Check = 'Document text characters'; Present = ($text.Length -gt 1000); Count = $text.Length }
Remove-Item -LiteralPath $temp -Recurse -Force
