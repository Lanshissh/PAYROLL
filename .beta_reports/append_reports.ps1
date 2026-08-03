$ErrorActionPreference = 'Stop'

$docPath = 'C:\xampp\htdocs\JDN-PAYROLL\REPORTS_BETA_TESTING.docx'
$pdfPath = 'C:\xampp\htdocs\JDN-PAYROLL\.beta_reports\REPORTS_BETA_TESTING.pdf'
$evidenceDir = 'C:\xampp\htdocs\JDN-PAYROLL\.beta_reports'

$reports = @(
  @{
    Title = '1. Duplicate Biometric Punch Handling'
    Image = '01_duplicate_punches.png'
    Text = 'On July 31, 2026, Ruben Alipio had two biometric entries at 7:31 AM and two entries at 8:01 PM. These were duplicate device punches recorded within the same minute, not separate duties. After normalization, the attendance correctly shows one continuous duty from 7:31 AM to 8:01 PM, with 12 payable hours and no second duty.'
  },
  @{
    Title = '2. Cross-Module Consistency'
    Image = '02_cross_module_final.png'
    Text = 'The approved schedule, Recent Logs, timesheet, and payroll comparison were reviewed for the same work date. Before correction, the voucher display created a false first and second duty and showed zero payable minutes even though the approved timesheet contained 720 minutes. After duplicate-punch normalization, all modules consistently show one 12-hour duty with Valid status.'
  },
  @{
    Title = '3. Stale Timesheet Recalculation'
    Image = '03_stale_timesheets.png'
    Text = 'The beta review found 337 GRANDIOSE timesheets incorrectly marked as OT Pending Approval even though no overtime was scheduled. The records contained 73,481 incorrect raw overtime minutes caused by stale duty classifications. A total of 371 timesheets were regenerated, leaving no false OT-pending records. Ruben Alipio''s affected dates now contain 720 regular minutes, zero overtime, and Valid status.'
  },
  @{
    Title = '4. Salary-Inclusive Night Shift'
    Image = '04_night_shift.png'
    Text = 'The Security Guard-6 position is classified as Night Shift with an approved monthly salary of PHP 38,822.37. Because the night-shift premium is already included in the monthly salary, the system continues to record eligible night minutes for audit but does not add regular night-differential pay again. The test recorded 4,020 night minutes with PHP 0.00 duplicate regular ND pay.'
  },
  @{
    Title = '5. Payroll #1 Regeneration Comparison'
    Image = '05_payroll_regeneration.png'
    Text = 'Payroll #1 was recalculated after correcting the salary-inclusive night-shift rule and regenerating the stale timesheets. The final corrected draft contains 27 employees, PHP 0.00 regular night-differential pay, no false OT-pending records, and a total gross payroll of PHP 521,580.40. The payroll remains in Draft status and both recalculations were recorded in the audit trail.'
  }
)

$word = New-Object -ComObject Word.Application
$word.Visible = $false
$word.DisplayAlerts = 0
$doc = $null

try {
  $doc = $word.Documents.Open($docPath)
  $selection = $word.Selection
  $selection.SetRange($doc.Content.End - 1, $doc.Content.End - 1)
  $selection.InsertBreak(7)

  $selection.ParagraphFormat.Alignment = 1
  $selection.Font.Name = 'Arial'
  $selection.Font.Size = 20
  $selection.Font.Bold = 1
  $selection.TypeText('BETA TESTING - NON-OBVIOUS SYSTEM REPORTS')
  $selection.TypeParagraph()
  $selection.Font.Size = 11
  $selection.Font.Bold = 0
  $selection.TypeText('Verified scenarios from the July 16-31, 2026 test cutoff')
  $selection.TypeParagraph()
  $selection.TypeParagraph()
  $selection.ParagraphFormat.Alignment = 0
  $selection.Font.Size = 11
  $selection.TypeText('This section documents beta issues that were not obvious from a single attendance or schedule screen. Each scenario compares system data across biometric logs, timesheets, position settings, and payroll computation, then records the verified result after correction.')

  foreach ($report in $reports) {
    $selection.InsertBreak(7)
    $selection.ParagraphFormat.Alignment = 0
    $selection.Font.Name = 'Arial'
    $selection.Font.Size = 15
    $selection.Font.Bold = 1
    $selection.TypeText($report.Title)
    $selection.TypeParagraph()
    $selection.Font.Size = 10.5
    $selection.Font.Bold = 0
    $selection.TypeText($report.Text)
    $selection.TypeParagraph()
    $selection.TypeParagraph()

    $selection.ParagraphFormat.Alignment = 1
    $imagePath = Join-Path $evidenceDir $report.Image
    $shape = $selection.InlineShapes.AddPicture($imagePath, $false, $true)
    $shape.LockAspectRatio = -1
    $shape.Width = 470
    $selection.SetRange($doc.Content.End - 1, $doc.Content.End - 1)
    $selection.TypeParagraph()
    $selection.ParagraphFormat.Alignment = 1
    $selection.Font.Size = 9
    $selection.Font.Italic = 1
    $selection.TypeText('Beta-test evidence generated from the verified system records.')
    $selection.Font.Italic = 0
  }

  $doc.Save()
  $doc.ExportAsFixedFormat($pdfPath, 17)
  $doc.Close()
  $doc = $null
} finally {
  if ($null -ne $doc) { $doc.Close($false) }
  $word.Quit()
  [System.Runtime.InteropServices.Marshal]::ReleaseComObject($word) | Out-Null
}

Get-Item -LiteralPath $docPath, $pdfPath | Select-Object FullName, Length, LastWriteTime
