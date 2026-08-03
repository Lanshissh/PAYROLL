$ErrorActionPreference = 'Stop'

$source = Join-Path (Resolve-Path (Join-Path $PSScriptRoot '..')) 'REPORTS_BETA_TESTING.docx'
$output = Join-Path (Resolve-Path (Join-Path $PSScriptRoot '..')) 'REPORTS.docx'
$temp = Join-Path $env:TEMP ('reports_consistent_' + [guid]::NewGuid().ToString('N'))
$zip = Join-Path $temp 'report.zip'
$tree = Join-Path $temp 'tree'

New-Item -ItemType Directory -Path $temp | Out-Null
Copy-Item -LiteralPath $source -Destination $zip
Expand-Archive -LiteralPath $zip -DestinationPath $tree

$documentPath = Join-Path $tree 'word\document.xml'
[xml]$xml = Get-Content -LiteralPath $documentPath -Raw
$ns = New-Object System.Xml.XmlNamespaceManager($xml.NameTable)
$ns.AddNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main')

function Get-ParagraphText([System.Xml.XmlNode]$paragraph) {
    (($paragraph.SelectNodes('.//w:t', $ns) | ForEach-Object { $_.InnerText }) -join '')
}

function Remove-ParagraphByText([string]$text, [switch]$RemovePreviousPageBreak) {
    $paragraph = $xml.SelectNodes('//w:p', $ns) | Where-Object { (Get-ParagraphText $_) -eq $text } | Select-Object -First 1
    if ($null -eq $paragraph) { return }
    if ($RemovePreviousPageBreak) {
        $previous = $paragraph.PreviousSibling
        while ($null -ne $previous -and $previous.LocalName -ne 'p') { $previous = $previous.PreviousSibling }
        if ($null -ne $previous -and $null -ne $previous.SelectSingleNode('.//w:br[@w:type="page"]', $ns)) {
            [void]$previous.ParentNode.RemoveChild($previous)
        }
    }
    [void]$paragraph.ParentNode.RemoveChild($paragraph)
}

function Format-Paragraph([string]$text, [bool]$bold, [double]$size, [double]$spaceAfter) {
    $paragraph = $xml.SelectNodes('//w:p', $ns) | Where-Object { (Get-ParagraphText $_) -eq $text } | Select-Object -First 1
    if ($null -eq $paragraph) { throw "Paragraph not found: $text" }

    $pPr = $paragraph.SelectSingleNode('./w:pPr', $ns)
    if ($null -eq $pPr) {
        $pPr = $xml.CreateElement('w', 'pPr', $ns.LookupNamespace('w'))
        [void]$paragraph.PrependChild($pPr)
    }
    foreach ($name in @('jc','spacing')) {
        $old = $pPr.SelectSingleNode("./w:$name", $ns)
        if ($null -ne $old) { [void]$pPr.RemoveChild($old) }
    }
    $jc = $xml.CreateElement('w', 'jc', $ns.LookupNamespace('w'))
    $jc.SetAttribute('val', $ns.LookupNamespace('w'), 'left')
    [void]$pPr.AppendChild($jc)
    $spacing = $xml.CreateElement('w', 'spacing', $ns.LookupNamespace('w'))
    $spacing.SetAttribute('before', $ns.LookupNamespace('w'), '0')
    $spacing.SetAttribute('after', $ns.LookupNamespace('w'), [string][int]($spaceAfter * 20))
    $spacing.SetAttribute('line', $ns.LookupNamespace('w'), '240')
    $spacing.SetAttribute('lineRule', $ns.LookupNamespace('w'), 'auto')
    [void]$pPr.AppendChild($spacing)

    foreach ($run in $paragraph.SelectNodes('./w:r', $ns)) {
        $rPr = $run.SelectSingleNode('./w:rPr', $ns)
        if ($null -eq $rPr) {
            $rPr = $xml.CreateElement('w', 'rPr', $ns.LookupNamespace('w'))
            [void]$run.PrependChild($rPr)
        }
        foreach ($name in @('rFonts','sz','szCs','b','bCs','i','iCs','color')) {
            $old = $rPr.SelectSingleNode("./w:$name", $ns)
            if ($null -ne $old) { [void]$rPr.RemoveChild($old) }
        }
        $fonts = $xml.CreateElement('w', 'rFonts', $ns.LookupNamespace('w'))
        foreach ($attr in @('ascii','hAnsi','cs')) { $fonts.SetAttribute($attr, $ns.LookupNamespace('w'), 'Arial') }
        [void]$rPr.AppendChild($fonts)
        if ($bold) {
            [void]$rPr.AppendChild($xml.CreateElement('w', 'b', $ns.LookupNamespace('w')))
            [void]$rPr.AppendChild($xml.CreateElement('w', 'bCs', $ns.LookupNamespace('w')))
        }
        $halfPoints = [string][int]($size * 2)
        foreach ($name in @('sz','szCs')) {
            $node = $xml.CreateElement('w', $name, $ns.LookupNamespace('w'))
            $node.SetAttribute('val', $ns.LookupNamespace('w'), $halfPoints)
            [void]$rPr.AppendChild($node)
        }
    }
}

Remove-ParagraphByText 'BETA TESTING - NON-OBVIOUS SYSTEM REPORTS' -RemovePreviousPageBreak
Remove-ParagraphByText 'Verified scenarios from the July 16-31, 2026 test cutoff'
Remove-ParagraphByText 'This section documents beta issues that were not obvious from a single attendance or schedule screen. Each scenario compares system data across biometric logs, timesheets, position settings, and payroll computation, then records the verified result after correction.'

$captions = @($xml.SelectNodes('//w:p', $ns) | Where-Object { (Get-ParagraphText $_) -eq 'Beta-test evidence generated from the verified system records.' })
foreach ($caption in $captions) { [void]$caption.ParentNode.RemoveChild($caption) }

$titles = @(
    '1. Duplicate Biometric Punch Handling',
    '2. Cross-Module Consistency',
    '3. Stale Timesheet Recalculation',
    '4. Salary-Inclusive Night Shift',
    '5. Payroll #1 Regeneration Comparison'
)
$bodyTexts = @(
    'On July 31, 2026, Ruben Alipio had two biometric entries at 7:31 AM and two entries at 8:01 PM. These were duplicate device punches recorded within the same minute, not separate duties. After normalization, the attendance correctly shows one continuous duty from 7:31 AM to 8:01 PM, with 12 payable hours and no second duty.',
    'The approved schedule, Recent Logs, timesheet, and payroll comparison were reviewed for the same work date. Before correction, the voucher display created a false first and second duty and showed zero payable minutes even though the approved timesheet contained 720 minutes. After duplicate-punch normalization, all modules consistently show one 12-hour duty with Valid status.',
    'The beta review found 337 GRANDIOSE timesheets incorrectly marked as OT Pending Approval even though no overtime was scheduled. The records contained 73,481 incorrect raw overtime minutes caused by stale duty classifications. A total of 371 timesheets were regenerated, leaving no false OT-pending records. Ruben Alipio''s affected dates now contain 720 regular minutes, zero overtime, and Valid status.',
    'The Security Guard-6 position is classified as Night Shift with an approved monthly salary of PHP 38,822.37. Because the night-shift premium is already included in the monthly salary, the system continues to record eligible night minutes for audit but does not add regular night-differential pay again. The test recorded 4,020 night minutes with PHP 0.00 duplicate regular ND pay.',
    'Payroll #1 was recalculated after correcting the salary-inclusive night-shift rule and regenerating the stale timesheets. The final corrected draft contains 27 employees, PHP 0.00 regular night-differential pay, no false OT-pending records, and a total gross payroll of PHP 521,580.40. The payroll remains in Draft status and both recalculations were recorded in the audit trail.'
)

foreach ($title in $titles) { Format-Paragraph $title $true 11 3 }
foreach ($body in $bodyTexts) { Format-Paragraph $body $false 11 6 }

$settings = New-Object System.Xml.XmlWriterSettings
$settings.Encoding = New-Object System.Text.UTF8Encoding($false)
$settings.Indent = $false
$writer = [System.Xml.XmlWriter]::Create($documentPath, $settings)
$xml.Save($writer)
$writer.Close()

if (Test-Path $output) { Remove-Item -LiteralPath $output -Force }
$newZip = Join-Path $temp 'rebuilt.zip'
Compress-Archive -Path (Join-Path $tree '*') -DestinationPath $newZip
Move-Item -LiteralPath $newZip -Destination $output
Remove-Item -LiteralPath $temp -Recurse -Force
Get-Item -LiteralPath $output | Select-Object FullName, Length, LastWriteTime
