$ErrorActionPreference = 'Stop'
$docPath = 'C:\xampp\htdocs\JDN-PAYROLL\REPORTS_BETA_TESTING.docx'
$outDir = 'C:\xampp\htdocs\JDN-PAYROLL\.beta_reports\qa_pages'
New-Item -ItemType Directory -Path $outDir -Force | Out-Null
$word = New-Object -ComObject Word.Application
$word.Visible = $false
$word.DisplayAlerts = 0
$doc = $null
try {
  $doc = $word.Documents.Open($docPath, $false, $true)
  $pages = $doc.ComputeStatistics(2)
  $first = [Math]::Max(1, $pages - 5)
  for ($page = $first; $page -le $pages; $page++) {
    $pdf = Join-Path $outDir ("page-{0}.pdf" -f $page)
    $doc.ExportAsFixedFormat($pdf, 17, $false, 0, 3, $page, $page)
  }
  $doc.Close($false)
  $doc = $null
  "PAGE_COUNT=$pages"
} finally {
  if ($null -ne $doc) { $doc.Close($false) }
  $word.Quit()
  [System.Runtime.InteropServices.Marshal]::ReleaseComObject($word) | Out-Null
}
