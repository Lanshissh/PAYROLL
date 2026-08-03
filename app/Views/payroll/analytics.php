<?php
use App\Core\Response;

$user = current_user();
$agencies = $agencies ?? [];
$availableYears = $availableYears ?? [];
$selectedAgencyId = $selectedAgencyId ?? null;
$selectedAgencyName = $selectedAgencyName ?? 'All visible agencies';
$selectedYear = $selectedYear ?? (int)date('Y');
if ($availableYears === []) {
  $availableYears = [(int)$selectedYear];
}
$summary = $summary ?? [
  'headcount' => 0,
  'payroll_runs' => 0,
  'total_payroll' => 0.0,
  'total_salaries' => 0.0,
  'total_benefits' => 0.0,
  'average_salary' => 0.0,
  'average_benefit' => 0.0,
];
$monthlyTotals = $monthlyTotals ?? [];
$payrollBreakdown = $payrollBreakdown ?? [
  'salary' => 0.0,
  'overtime' => 0.0,
  'holiday' => 0.0,
  'night_diff' => 0.0,
  'adjustments' => 0.0,
];
$statusBreakdown = $statusBreakdown ?? [];
$topEmployees = $topEmployees ?? [];
$agencyTotals = $agencyTotals ?? [];
$positionTotals = $positionTotals ?? [];
$reportCatalog = $reportCatalog ?? [];
$reportFilters = $reportFilters ?? [];
$reportFilters = array_merge([
  'key' => '',
  'from' => sprintf('%04d-01-01', (int)$selectedYear),
  'to' => sprintf('%04d-12-31', (int)$selectedYear),
  'agency_id' => null,
  'building_id' => null,
  'employee_id' => null,
  'position' => '',
  'agency_name' => 'All visible agencies',
  'building_name' => 'All visible buildings',
  'employee_name' => 'All visible employees',
  'position_name' => 'Select a position',
], $reportFilters);
$reportBuildings = $reportBuildings ?? [];
$reportEmployees = $reportEmployees ?? [];
$reportPositionOptionsByLocation = is_array($reportPositionOptionsByLocation ?? null) ? $reportPositionOptionsByLocation : [];
$finishedVoucherDates = $finishedVoucherDates ?? [];
$activeReport = isset($activeReport) && is_array($activeReport) ? $activeReport : null;

if (!function_exists('analytics_compact_money')) {
  function analytics_compact_money(float $value): string {
    $absolute = abs($value);
    if ($absolute >= 1000000) {
      return number_format($value / 1000000, 2) . 'M';
    }
    if ($absolute >= 1000) {
      return number_format($value / 1000, 1) . 'K';
    }
    return number_format($value, 0);
  }
}

if (!function_exists('analytics_money')) {
  function analytics_money(float $value): string {
    return number_format($value, 2);
  }
}

if (!function_exists('analytics_bar_height')) {
  function analytics_bar_height(float $value, float $maxValue): float {
    if ($maxValue <= 0 || $value <= 0) {
      return 10.0;
    }

    return max(14.0, min(100.0, ($value / $maxValue) * 100.0));
  }
}

if (!function_exists('analytics_delta_label')) {
  function analytics_delta_label(?float $delta): string {
    if ($delta === null) {
      return 'New';
    }

    $sign = $delta >= 0 ? '+' : '';
    return $sign . number_format($delta, 1) . '%';
  }
}

if (!function_exists('analytics_delta_class')) {
  function analytics_delta_class(?float $delta): string {
    if ($delta === null) {
      return 'neutral';
    }

    if ($delta > 0) {
      return 'positive';
    }

    if ($delta < 0) {
      return 'negative';
    }

    return 'neutral';
  }
}

if (!function_exists('analytics_gradient_segments')) {
  function analytics_gradient_segments(array $segments): string {
    $total = 0.0;
    foreach ($segments as $segment) {
      $total += max(0.0, (float)($segment['value'] ?? 0));
    }

    if ($total <= 0) {
      return 'conic-gradient(#e2e8f0 0% 100%)';
    }

    $start = 0.0;
    $parts = [];
    foreach ($segments as $segment) {
      $value = max(0.0, (float)($segment['value'] ?? 0));
      if ($value <= 0) {
        continue;
      }

      $end = $start + (($value / $total) * 100.0);
      $parts[] = ($segment['color'] ?? '#cbd5e1') . ' ' . number_format($start, 4, '.', '') . '% ' . number_format($end, 4, '.', '') . '%';
      $start = $end;
    }

    if (empty($parts)) {
      return 'conic-gradient(#e2e8f0 0% 100%)';
    }

    return 'conic-gradient(' . implode(', ', $parts) . ')';
  }
}

if (!function_exists('analytics_percent')) {
  function analytics_percent(float $value, float $total): string {
    if ($total <= 0) {
      return '0.0%';
    }

    return number_format(($value / $total) * 100.0, 1) . '%';
  }
}

if (!function_exists('analytics_report_url')) {
  function analytics_report_url(array $params = []): string {
    $cleanParams = array_filter($params, static function ($value): bool {
      return $value !== null && $value !== '';
    });
    $query = http_build_query($cleanParams);

    return \App\Core\Response::url('/payroll/analytics') . ($query !== '' ? '?' . $query : '');
  }
}

if (!function_exists('analytics_action_url')) {
  function analytics_action_url(string $path, array $params = []): string {
    $cleanParams = array_filter($params, static function ($value): bool {
      return $value !== null && $value !== '';
    });
    $query = http_build_query($cleanParams);

    return \App\Core\Response::url($path) . ($query !== '' ? '?' . $query : '');
  }
}

if (!function_exists('analytics_report_employee_option_label')) {
  function analytics_report_employee_option_label(array $employee): string {
    $employeeNo = trim((string)($employee['employee_no'] ?? ''));
    $firstName = trim((string)($employee['first_name'] ?? ''));
    $lastName = trim((string)($employee['last_name'] ?? ''));
    $status = strtolower(trim((string)($employee['status'] ?? '')));

    $name = 'Unknown Employee';
    if ($lastName !== '' && $firstName !== '') {
      $name = $lastName . ', ' . $firstName;
    } elseif ($lastName !== '') {
      $name = $lastName;
    } elseif ($firstName !== '') {
      $name = $firstName;
    }

    $label = ($employeeNo !== '' ? $employeeNo . ' - ' : '') . $name;
    if ($status === 'inactive') {
      $label .= ' (Inactive)';
    }

    return $label;
  }
}

if (!function_exists('analytics_report_support_items')) {
  function analytics_report_support_items(string $supports): array {
    $items = array_map('trim', explode(',', $supports));

    return array_values(array_filter($items, static function ($item): bool {
      return $item !== '';
    }));
  }
}

$monthlyChart = [];
$previousPayroll = null;
foreach ($monthlyTotals as $monthRow) {
  $totalPayroll = (float)($monthRow['total_payroll'] ?? 0);
  $delta = null;

  if ($previousPayroll !== null && abs($previousPayroll) > 0.009) {
    $delta = (($totalPayroll - $previousPayroll) / $previousPayroll) * 100.0;
  }

  $monthlyChart[] = [
    'month_label' => (string)($monthRow['month_label'] ?? ''),
    'payroll_runs' => (int)($monthRow['payroll_runs'] ?? 0),
    'total_payroll' => $totalPayroll,
    'delta' => $delta,
  ];

  $previousPayroll = $totalPayroll;
}

$maxMonthlyValue = 0.0;
$totalMonthlyRuns = 0;
foreach ($monthlyChart as $monthRow) {
  $maxMonthlyValue = max($maxMonthlyValue, (float)$monthRow['total_payroll']);
  $totalMonthlyRuns += (int)($monthRow['payroll_runs'] ?? 0);
}
$hasMonthlyChartData = $maxMonthlyValue > 0.0 || $totalMonthlyRuns > 0;

$breakdownSegments = [
  ['label' => 'Salary', 'value' => (float)($payrollBreakdown['salary'] ?? 0), 'color' => '#22c55e'],
  ['label' => 'Overtime', 'value' => (float)($payrollBreakdown['overtime'] ?? 0), 'color' => '#06b6d4'],
  ['label' => 'Holiday', 'value' => (float)($payrollBreakdown['holiday'] ?? 0), 'color' => '#fb7185'],
  ['label' => 'Night Diff', 'value' => (float)($payrollBreakdown['night_diff'] ?? 0), 'color' => '#a78bfa'],
  ['label' => 'Adjustments', 'value' => (float)($payrollBreakdown['adjustments'] ?? 0), 'color' => '#f59e0b'],
];
$breakdownTotal = 0.0;
foreach ($breakdownSegments as $segment) {
  $breakdownTotal += (float)$segment['value'];
}

$statusColors = [
  'draft' => '#38bdf8',
  'agency_submitted' => '#a78bfa',
  'operation_approved' => '#22c55e',
  'finance_approved' => '#fb7185',
  'bu_head_approved' => '#14b8a6',
  'treasury_released' => '#f59e0b',
];

$statusSegments = [];
$statusTotalPayroll = 0.0;
foreach ($statusBreakdown as $item) {
  $statusValue = (float)($item['total_payroll'] ?? 0);
  $statusSegments[] = [
    'label' => (string)($item['label'] ?? 'Unknown Status'),
    'status' => (string)($item['status'] ?? ''),
    'value' => $statusValue,
    'payroll_runs' => (int)($item['payroll_runs'] ?? 0),
    'color' => $statusColors[(string)($item['status'] ?? '')] ?? '#94a3b8',
  ];
  $statusTotalPayroll += $statusValue;
}

$rankingPalette = ['#22c55e', '#06b6d4', '#fb7185', '#a78bfa', '#f59e0b', '#10b981'];
$maxAgencyValue = 0.0;
foreach ($agencyTotals as $row) {
  $maxAgencyValue = max($maxAgencyValue, (float)($row['value'] ?? 0));
}
$maxPositionValue = 0.0;
foreach ($positionTotals as $row) {
  $maxPositionValue = max($maxPositionValue, (float)($row['value'] ?? 0));
}

$contributorsTotal = count($topEmployees);
$contributorsPerPage = 5;
$contributorsPageCount = max(1, (int)ceil($contributorsTotal / $contributorsPerPage));
$requestedContributorsPage = $_GET['contributors_page'] ?? 1;
$requestedContributorsPage = is_scalar($requestedContributorsPage) ? (int)$requestedContributorsPage : 1;
$requestedContributorsPage = max(1, $requestedContributorsPage);
$contributorsPage = min($requestedContributorsPage, $contributorsPageCount);
$contributorsOffset = ($contributorsPage - 1) * $contributorsPerPage;
$topEmployeesPage = array_slice($topEmployees, $contributorsOffset, $contributorsPerPage);
$contributorsFrom = $contributorsTotal > 0 ? $contributorsOffset + 1 : 0;
$contributorsTo = min($contributorsTotal, $contributorsOffset + count($topEmployeesPage));
$contributorsBaseQuery = $_GET;
unset($contributorsBaseQuery['contributors_page']);

$reportBaseParams = ['year' => (int)$selectedYear];
if ($selectedAgencyId !== null && $selectedAgencyId > 0) {
  $reportBaseParams['agency_id'] = (int)$selectedAgencyId;
}

$reportCatalogList = array_values(is_array($reportCatalog) ? $reportCatalog : []);

$selectedReportTemplate = null;
foreach ($reportCatalogList as $reportTemplate) {
  if ((string)($reportTemplate['key'] ?? '') === (string)($reportFilters['key'] ?? '')) {
    $selectedReportTemplate = $reportTemplate;
    break;
  }
}

if ($selectedReportTemplate === null && $activeReport !== null) {
  $selectedReportTemplate = [
    'key' => (string)($activeReport['key'] ?? ''),
    'title' => (string)($activeReport['title'] ?? 'Selected Report'),
    'category' => (string)($activeReport['category'] ?? 'Reports'),
    'description' => (string)($activeReport['description'] ?? ''),
    'supports' => (string)($activeReport['supports'] ?? 'Date range, agency, building, employee'),
  ];
}

if ($selectedReportTemplate === null && $reportCatalogList !== []) {
  $selectedReportTemplate = $reportCatalogList[0];
}

if ($selectedReportTemplate === null) {
  $selectedReportTemplate = [
    'key' => '',
    'title' => 'Select a standard report',
    'category' => 'Reports',
    'description' => 'Choose a report template, adjust the scope, then generate a preview below.',
    'supports' => 'Date range, agency, building, employee',
  ];
}

$selectedReportSupportItems = analytics_report_support_items((string)($selectedReportTemplate['supports'] ?? ''));
$reportHasAdvancedFilters = !empty($reportFilters['building_id']) || !empty($reportFilters['employee_id']) || !empty($reportFilters['position']);
$reportSubmitLabel = 'Generate ' . (string)($selectedReportTemplate['title'] ?? 'Report');
$reportExportParams = $reportBaseParams;
$reportExportParams['report_key'] = (string)($reportFilters['key'] ?? '');
$reportExportParams['report_from'] = (string)($reportFilters['from'] ?? '');
$reportExportParams['report_to'] = (string)($reportFilters['to'] ?? '');
if (!empty($reportFilters['agency_id'])) {
  $reportExportParams['report_agency_id'] = (int)$reportFilters['agency_id'];
}
if (!empty($reportFilters['building_id'])) {
  $reportExportParams['report_building_id'] = (int)$reportFilters['building_id'];
}
if (!empty($reportFilters['employee_id'])) {
  $reportExportParams['report_employee_id'] = (int)$reportFilters['employee_id'];
}
if (!empty($reportFilters['position'])) {
  $reportExportParams['report_position'] = (string)$reportFilters['position'];
}
$reportExcelUrl = analytics_action_url('/payroll/analytics/export-excel', $reportExportParams);
$reportPdfParams = $reportExportParams;
$reportPdfParams['auto_print'] = 1;
$reportPdfUrl = analytics_action_url('/payroll/analytics/export-pdf', $reportPdfParams);
$activeReportData = is_array($activeReport) ? $activeReport : [];
$employeeAttendanceSheet = is_array($activeReportData['employee_attendance_sheet'] ?? null) ? $activeReportData['employee_attendance_sheet'] : [];
$attendanceDtrSummary = is_array($activeReportData['attendance_dtr_summary'] ?? null) ? $activeReportData['attendance_dtr_summary'] : [];
$showEmployeeAttendanceSheet = $employeeAttendanceSheet !== []
  && (string)($activeReportData['key'] ?? '') === 'attendance_employee'
  && !empty($reportFilters['employee_id']);
$showAttendanceDtrSummary = $attendanceDtrSummary !== []
  && (string)($activeReportData['key'] ?? '') === 'attendance_employee'
  && empty($reportFilters['employee_id']);
$isPersonnelDeploymentReport = (string)($activeReportData['key'] ?? $reportFilters['key'] ?? '') === 'personnel_deployment';
$personnelDeploymentRows = $isPersonnelDeploymentReport && is_array($activeReportData['rows'] ?? null)
  ? $activeReportData['rows']
  : [];
$personnelDeploymentSingleMonth = !empty($activeReportData['single_month_range']);
$personnelDeploymentDateLabel = static function (string $value) use ($personnelDeploymentSingleMonth): string {
  $timestamp = strtotime($value);
  if ($timestamp === false) {
    return $value;
  }

  return date($personnelDeploymentSingleMonth ? 'j' : 'M j, Y', $timestamp);
};
$personnelDeploymentFromTs = strtotime((string)($reportFilters['from'] ?? ''));
$personnelDeploymentToTs = strtotime((string)($reportFilters['to'] ?? ''));
$personnelDeploymentDateRange = ($personnelDeploymentFromTs !== false ? date('m/d/Y', $personnelDeploymentFromTs) : (string)($reportFilters['from'] ?? ''))
  . ' to '
  . ($personnelDeploymentToTs !== false ? date('m/d/Y', $personnelDeploymentToTs) : (string)($reportFilters['to'] ?? ''));
$personnelDeploymentTotalHours = (string)($activeReportData['total_hours_label'] ?? '0 HOURS');
?>

<style>
  .analytics-page{
    display:grid;
    gap:16px;
  }

  .analytics-hero{
    position:relative;
    overflow:hidden;
    padding:22px;
    border-radius:24px;
    border:1px solid #dbeafe;
    background:
      linear-gradient(135deg, rgba(37, 99, 235, 0.10), rgba(16, 185, 129, 0.08)),
      linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    box-shadow:0 18px 44px rgba(15, 23, 42, 0.08);
  }

  .analytics-hero::before{
    content:"";
    position:absolute;
    inset:auto -10% 78% 10%;
    height:130px;
    background:linear-gradient(90deg, #2563eb 0%, #10b981 100%);
    clip-path:polygon(6% 0, 100% 0, 86% 100%, 0 100%);
    opacity:.95;
  }

  .analytics-hero::after{
    content:"";
    position:absolute;
    inset:auto 18% -70px 28%;
    height:110px;
    background:linear-gradient(90deg, rgba(37, 99, 235, 0.95), rgba(16, 185, 129, 0.95));
    clip-path:polygon(12% 0, 100% 0, 88% 100%, 0 100%);
    opacity:.14;
  }

  .analytics-hero-body{
    position:relative;
    z-index:1;
    display:grid;
    gap:18px;
  }

  .analytics-hero-top{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:18px;
    flex-wrap:wrap;
  }

  .analytics-brand{
    display:grid;
    gap:10px;
  }

  .analytics-brand-chip{
    display:inline-flex;
    width:max-content;
    align-items:center;
    gap:8px;
    padding:8px 12px;
    border-radius:999px;
    border:1px solid #bfdbfe;
    background:#eff6ff;
    color:#1d4ed8;
    font-size:12px;
    font-weight:800;
    letter-spacing:.04em;
    text-transform:uppercase;
  }

  .analytics-title{
    margin:0;
    font-size:42px;
    line-height:1;
    letter-spacing:-0.03em;
    color:#0f172a;
  }

  .analytics-title .accent{
    color:#10b981;
  }

  .analytics-subtitle{
    max-width:760px;
    color:#475569;
    font-size:14px;
    line-height:1.7;
  }

  .analytics-hero-actions{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
  }

  .analytics-filter{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:12px;
    align-items:end;
  }

  .analytics-filter-card{
    padding:14px;
    border-radius:18px;
    border:1px solid #e2e8f0;
    background:rgba(255, 255, 255, 0.92);
    box-shadow:0 10px 28px rgba(15, 23, 42, 0.05);
  }

  .analytics-filter-card label{
    display:block;
    margin-bottom:6px;
    font-size:12px;
    font-weight:700;
    color:#64748b;
    text-transform:uppercase;
    letter-spacing:.06em;
  }

  .analytics-filter-card .input{
    width:100%;
  }

  .analytics-filter-meta{
    display:grid;
    gap:8px;
  }

  .analytics-scope{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
  }

  .analytics-scope-item{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:9px 12px;
    border-radius:999px;
    background:#ffffff;
    border:1px solid #e2e8f0;
    color:#0f172a;
    font-size:13px;
  }

  .analytics-scope-item b{
    color:#0f172a;
  }

  .analytics-kpi-grid{
    display:grid;
    grid-template-columns:repeat(6, minmax(0, 1fr));
    gap:12px;
  }

  .analytics-kpi{
    overflow:hidden;
    border-radius:22px;
    border:1px solid #e2e8f0;
    background:#ffffff;
    box-shadow:0 16px 36px rgba(15, 23, 42, 0.06);
  }

  .analytics-kpi-band{
    height:14px;
  }

  .analytics-kpi-body{
    padding:16px 18px 18px;
    display:grid;
    gap:8px;
  }

  .analytics-kpi-label{
    font-size:13px;
    font-weight:700;
    color:#64748b;
    letter-spacing:.02em;
    text-transform:uppercase;
  }

  .analytics-kpi-value{
    font-size:30px;
    line-height:1;
    font-weight:800;
    color:#0f172a;
  }

  .analytics-kpi-note{
    font-size:12px;
    color:#64748b;
    line-height:1.5;
  }

  .analytics-grid{
    display:grid;
    grid-template-columns:1.35fr .9fr .9fr;
    gap:16px;
  }

  .analytics-panel{
    border-radius:24px;
    border:1px solid #e2e8f0;
    background:#ffffff;
    box-shadow:0 16px 36px rgba(15, 23, 42, 0.06);
    overflow:hidden;
  }

  .analytics-panel-wide{
    grid-column:span 2;
  }

  .analytics-panel-body{
    padding:18px;
  }

  .analytics-panel-head{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:12px;
    margin-bottom:16px;
  }

  .analytics-panel-head h2{
    margin:0 0 6px;
    font-size:26px;
    line-height:1;
    letter-spacing:-0.02em;
    color:#0f172a;
  }

  .analytics-panel-head p{
    margin:0;
    color:#64748b;
    font-size:13px;
    line-height:1.6;
  }

  .analytics-pill{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:76px;
    padding:8px 12px;
    border-radius:999px;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#1d4ed8;
    font-size:12px;
    font-weight:800;
  }

  .analytics-month-chart{
    display:grid;
    grid-template-columns:repeat(12, minmax(0, 1fr));
    gap:10px;
    align-items:end;
  }

  .analytics-month-item{
    display:grid;
    gap:8px;
    align-items:end;
  }

  .analytics-month-trend{
    font-size:12px;
    font-weight:800;
    text-align:center;
  }

  .analytics-month-trend.positive{ color:#10b981; }
  .analytics-month-trend.negative{ color:#ef4444; }
  .analytics-month-trend.neutral{ color:#64748b; }

  .analytics-month-track{
    height:156px;
    display:flex;
    align-items:flex-end;
    padding:8px 0 0;
  }

  .analytics-month-bar{
    width:100%;
    border-radius:18px 18px 10px 10px;
    background:linear-gradient(180deg, #deb5ff 0%, #b778f4 100%);
    box-shadow:0 14px 28px rgba(183, 120, 244, 0.24);
    border:1px solid rgba(167, 139, 250, 0.35);
  }

  .analytics-month-label{
    text-align:center;
    font-weight:800;
    color:#0f172a;
    font-size:13px;
  }

  .analytics-month-value{
    text-align:center;
    color:#64748b;
    font-size:12px;
  }

  .analytics-month-runs{
    text-align:center;
    color:#94a3b8;
    font-size:11px;
    text-transform:uppercase;
    letter-spacing:.05em;
  }

  .analytics-donut-wrap{
    display:grid;
    justify-items:center;
    gap:18px;
  }

  .analytics-donut{
    width:min(220px, 100%);
    aspect-ratio:1;
    border-radius:50%;
    display:grid;
    place-items:center;
    box-shadow:inset 0 0 0 1px rgba(148, 163, 184, 0.16);
  }

  .analytics-donut-hole{
    width:62%;
    height:62%;
    border-radius:50%;
    background:#ffffff;
    display:grid;
    place-items:center;
    text-align:center;
    box-shadow:0 12px 28px rgba(15, 23, 42, 0.08);
    padding:12px;
  }

  .analytics-donut-total{
    font-size:26px;
    font-weight:800;
    line-height:1;
    color:#0f172a;
  }

  .analytics-donut-caption{
    margin-top:4px;
    font-size:11px;
    color:#64748b;
    line-height:1.5;
    text-transform:uppercase;
    letter-spacing:.08em;
  }

  .analytics-legend{
    display:grid;
    gap:10px;
    width:100%;
  }

  .analytics-legend-item{
    display:grid;
    grid-template-columns:auto 1fr auto;
    gap:10px;
    align-items:center;
  }

  .analytics-legend-dot{
    width:12px;
    height:12px;
    border-radius:999px;
  }

  .analytics-legend-label{
    font-size:13px;
    color:#0f172a;
    font-weight:700;
  }

  .analytics-legend-meta{
    text-align:right;
    font-size:12px;
    color:#64748b;
    line-height:1.45;
  }

  .analytics-table-wrap{
    border-radius:14px;
    border:1px solid #e2e8f0;
    overflow:auto;
    background:#ffffff;
    box-shadow:none;
  }

  .analytics-table-wrap table{
    width:100%;
    min-width:860px;
    border-collapse:separate;
    border-spacing:0;
  }

  .analytics-table-wrap thead th{
    position:sticky;
    top:0;
    z-index:1;
    padding:11px 10px;
    background:var(--table-head-bg);
    color:var(--table-head-text);
    font-size:12px;
    font-weight:700;
    letter-spacing:.05em;
    text-transform:uppercase;
    text-align:left;
    border-bottom:1px solid #e2e8f0;
  }

  .analytics-table-wrap tbody td{
    padding:11px 10px;
    border-bottom:1px solid #e2e8f0;
    color:#0f172a;
    font-size:14px;
    vertical-align:middle;
    line-height:1.45;
  }

  .analytics-table-wrap tbody tr:nth-child(even) td{
    background:var(--table-row-alt);
  }

  .analytics-table-wrap tbody tr:hover td{
    background:var(--table-row-hover);
  }

  .analytics-card-pagination{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    margin-top:14px;
    padding:12px 14px;
    border:1px solid #dbeafe;
    border-radius:18px;
    background:#f8fbff;
  }

  .analytics-page-count{
    color:#64748b;
    font-size:12px;
    line-height:1.4;
  }

  .analytics-page-count strong{
    color:#0f172a;
    font-weight:800;
  }

  .analytics-page-actions{
    display:flex;
    align-items:center;
    flex-wrap:wrap;
    gap:8px;
  }

  .analytics-page-button,
  .analytics-page-number{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-height:34px;
    border:1px solid #cfe0f5;
    border-radius:999px;
    background:#ffffff;
    color:#0f3cc9;
    font-size:12px;
    font-weight:800;
    text-decoration:none;
    transition:background .16s ease, border-color .16s ease, color .16s ease, transform .16s ease;
  }

  .analytics-page-button{
    padding:0 13px;
  }

  .analytics-page-number{
    width:34px;
  }

  .analytics-page-button:hover,
  .analytics-page-number:hover{
    border-color:#0f3cc9;
    background:#eef5ff;
    transform:translateY(-1px);
  }

  .analytics-page-number.active{
    border-color:#0f3cc9;
    background:#0f3cc9;
    color:#ffffff;
    box-shadow:0 10px 22px rgba(15, 60, 201, 0.22);
  }

  .analytics-page-button.disabled{
    pointer-events:none;
    border-color:#e2e8f0;
    background:#f1f5f9;
    color:#94a3b8;
  }

  .analytics-name{
    font-weight:800;
    color:#0f172a;
  }

  .analytics-subtext{
    margin-top:4px;
    color:#64748b;
    font-size:12px;
  }

  .analytics-rank-list{
    display:grid;
    gap:14px;
  }

  .analytics-rank-item{
    display:grid;
    gap:8px;
  }

  .analytics-rank-row{
    display:flex;
    justify-content:space-between;
    gap:10px;
    align-items:baseline;
  }

  .analytics-rank-label{
    color:#0f172a;
    font-size:13px;
    font-weight:800;
  }

  .analytics-rank-value{
    color:#64748b;
    font-size:12px;
    font-weight:700;
  }

  .analytics-rank-track{
    height:14px;
    border-radius:999px;
    background:#ecfeff;
    overflow:hidden;
  }

  .analytics-rank-bar{
    height:100%;
    border-radius:999px;
  }

  .analytics-empty{
    padding:28px 18px;
    border-radius:18px;
    border:1px dashed #cbd5e1;
    background:#f8fafc;
    text-align:center;
    color:#64748b;
    font-size:14px;
    line-height:1.7;
  }

  @media (max-width: 1280px){
    .analytics-kpi-grid{
      grid-template-columns:repeat(3, minmax(0, 1fr));
    }

    .analytics-grid{
      grid-template-columns:1fr 1fr;
    }

    .analytics-panel-wide{
      grid-column:span 2;
    }
  }

  @media (max-width: 960px){
    .analytics-title{
      font-size:34px;
    }

    .analytics-filter{
      grid-template-columns:1fr 1fr;
    }

    .analytics-grid,
    .analytics-panel-wide{
      grid-template-columns:1fr;
      grid-column:span 1;
    }

    .analytics-month-chart{
      grid-template-columns:repeat(6, minmax(0, 1fr));
    }
  }

  @media (max-width: 720px){
    .analytics-kpi-grid,
    .analytics-filter,
    .analytics-month-chart{
      grid-template-columns:1fr;
    }

    .analytics-hero{
      padding:18px;
    }

    .analytics-title{
      font-size:30px;
    }

    .analytics-panel-body{
      padding:16px;
    }
  }
</style>

<style>
  .analytics-page{
    gap:18px;
  }

  .analytics-top-grid,
  .analytics-grid{
    display:grid;
    grid-template-columns:repeat(12, minmax(0, 1fr));
    gap:16px;
    align-items:start;
  }

  .analytics-kpi-grid{
    display:grid;
    grid-template-columns:repeat(6, minmax(0, 1fr));
    gap:16px;
  }

  .analytics-panel,
  .analytics-kpi{
    border-radius:28px;
    background:linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    box-shadow:0 18px 42px rgba(15, 23, 42, 0.07);
  }

  .analytics-hero{
    display:none;
  }

  .analytics-intro-panel{
    grid-column:span 7;
    align-self:start;
    padding:0;
    background:
      radial-gradient(circle at top right, rgba(56, 189, 248, 0.18), transparent 28%),
      radial-gradient(circle at bottom left, rgba(16, 185, 129, 0.16), transparent 34%),
      linear-gradient(135deg, #f8fbff 0%, #ffffff 55%, #f0fdf4 100%);
  }

  .analytics-intro-body{
    display:grid;
    align-content:start;
    gap:22px;
  }

  .analytics-title{
    max-width:580px;
    font-size:46px;
  }

  .analytics-title .accent{
    color:#0f766e;
  }

  .analytics-subtitle{
    max-width:640px;
  }

  .analytics-meta-row{
    display:flex;
    align-items:center;
    flex-wrap:wrap;
    gap:10px;
  }

  .analytics-meta-pill{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:10px 14px;
    border-radius:999px;
    border:1px solid rgba(148, 163, 184, 0.24);
    background:rgba(255, 255, 255, 0.9);
    color:#0f172a;
    font-size:13px;
    font-weight:700;
  }

  .analytics-meta-pill strong{
    color:#64748b;
    font-size:11px;
    text-transform:uppercase;
    letter-spacing:.08em;
  }

  .analytics-scope-panel{
    grid-column:span 5;
  }

  .analytics-scope-panel .analytics-panel-head h2{
    font-size:18px;
  }

  .analytics-page-button:focus-visible,
  .analytics-page-number:focus-visible{
    outline:3px solid rgba(37, 99, 235, 0.28);
    outline-offset:3px;
  }

  .analytics-filter-form{
    display:grid;
    gap:16px;
  }

  .analytics-field{
    display:grid;
    gap:8px;
  }

  .analytics-field span{
    font-size:12px;
    font-weight:800;
    color:#64748b;
    text-transform:uppercase;
    letter-spacing:.07em;
  }

  .analytics-filter-actions{
    display:flex;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
  }

  .analytics-filter-button{
    min-width:148px;
    justify-content:center;
  }

  .analytics-reset-link{
    color:#64748b;
    font-size:13px;
    font-weight:700;
    text-decoration:none;
  }

  .analytics-filter-modal{
    background:rgba(15, 23, 42, 0.42);
    backdrop-filter:blur(8px);
  }

  .analytics-filter-modal .modal{
    width:min(560px, 100%);
    max-width:560px;
    border-radius:28px;
    border:1px solid #dbeafe;
    background:linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    box-shadow:0 28px 70px rgba(15, 23, 42, 0.24);
  }

  .analytics-filter-modal .modal-header{
    align-items:flex-start;
    padding:22px 22px 0;
    border-bottom:0;
  }

  .analytics-filter-modal .modal-title{
    margin:0 0 6px;
    color:#0f172a;
    font-size:24px;
    line-height:1;
  }

  .analytics-filter-modal .modal-intro{
    margin:0;
    color:#64748b;
    font-size:13px;
    line-height:1.6;
  }

  .analytics-filter-modal .modal-close{
    width:38px;
    height:38px;
    border:1px solid #dbeafe;
    border-radius:999px;
    background:#ffffff;
    color:#0f172a;
  }

  .analytics-filter-modal .modal-body{
    padding:18px 22px 22px;
  }

  .analytics-scope-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:12px;
  }

  .analytics-scope-card{
    padding:14px;
    border-radius:20px;
    border:1px solid #e2e8f0;
    background:linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
  }

  .analytics-scope-label{
    font-size:11px;
    font-weight:800;
    letter-spacing:.08em;
    text-transform:uppercase;
    color:#64748b;
  }

  .analytics-scope-value{
    margin-top:8px;
    color:#0f172a;
    font-size:20px;
    line-height:1.15;
    font-weight:800;
  }

  .analytics-scope-value.small{
    font-size:15px;
    line-height:1.45;
  }

  .analytics-kpi,
  .analytics-kpi-wide{
    grid-column:span 1;
  }

  .analytics-kpi-band{
    height:5px;
    margin:18px 18px 0;
  }

  .analytics-kpi-wide .analytics-kpi-value{
    font-size:38px;
  }

  .analytics-dashboard{
    display:grid;
    grid-template-columns:repeat(12, minmax(0, 1fr));
    gap:16px;
    align-items:start;
    grid-auto-flow:row dense;
  }

  .analytics-dashboard-main,
  .analytics-dashboard-side{
    display:contents;
  }

  .analytics-panel-month,
  .analytics-panel-table,
  .analytics-panel-position,
  .analytics-panel-breakdown,
  .analytics-panel-status,
  .analytics-panel-agency{
    min-width:0;
  }

  .analytics-panel-month,
  .analytics-panel-table,
  .analytics-panel-position{
    grid-column:span 8;
  }

  .analytics-panel-breakdown,
  .analytics-panel-status,
  .analytics-panel-agency{
    grid-column:span 4;
  }

  .analytics-table-wrap thead th{
    background:var(--table-head-bg);
    color:var(--table-head-text);
    border-bottom:1px solid #e2e8f0;
  }

  .analytics-table-wrap tbody tr:nth-child(even) td{
    background:var(--table-row-alt);
  }

  .analytics-table-wrap tbody tr:hover td{
    background:var(--table-row-hover);
  }

  html[data-theme="dark"] .analytics-panel,
  html[data-theme="dark"] .analytics-kpi,
  html[data-theme="dark"] .analytics-intro-panel,
  html[data-theme="dark"] .analytics-scope-card,
  html[data-theme="dark"] .analytics-filter-card,
  html[data-theme="dark"] .analytics-filter-modal .modal{
    border-color:#2b3546 !important;
    background:linear-gradient(180deg, #171e2a 0%, #141a24 100%) !important;
    color:#e8edf5 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .analytics-title,
  html[data-theme="dark"] .analytics-panel-head h2,
  html[data-theme="dark"] .analytics-kpi-value,
  html[data-theme="dark"] .analytics-scope-value,
  html[data-theme="dark"] .analytics-donut-total,
  html[data-theme="dark"] .analytics-name,
  html[data-theme="dark"] .analytics-rank-label,
  html[data-theme="dark"] .analytics-page-count strong,
  html[data-theme="dark"] .analytics-meta-pill,
  html[data-theme="dark"] .analytics-scope-item,
  html[data-theme="dark"] .analytics-scope-item b,
  html[data-theme="dark"] .analytics-filter-modal .modal-title{
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .analytics-title .accent{
    color:#2dd4bf !important;
  }

  html[data-theme="dark"] .analytics-subtitle,
  html[data-theme="dark"] .analytics-panel-head p,
  html[data-theme="dark"] .analytics-kpi-label,
  html[data-theme="dark"] .analytics-kpi-note,
  html[data-theme="dark"] .analytics-scope-label,
  html[data-theme="dark"] .analytics-meta-pill strong,
  html[data-theme="dark"] .analytics-month-value,
  html[data-theme="dark"] .analytics-month-runs,
  html[data-theme="dark"] .analytics-legend-meta,
  html[data-theme="dark"] .analytics-rank-value,
  html[data-theme="dark"] .analytics-subtext,
  html[data-theme="dark"] .analytics-page-count,
  html[data-theme="dark"] .analytics-field span,
  html[data-theme="dark"] .analytics-reset-link,
  html[data-theme="dark"] .analytics-filter-modal .modal-intro{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .analytics-brand-chip,
  html[data-theme="dark"] .analytics-pill{
    border-color:rgba(93,183,255,.34) !important;
    background:rgba(93,183,255,.14) !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .analytics-meta-pill,
  html[data-theme="dark"] .analytics-scope-item,
  html[data-theme="dark"] .analytics-page-button,
  html[data-theme="dark"] .analytics-page-number,
  html[data-theme="dark"] .analytics-filter-modal .modal-close{
    border-color:#2b3546 !important;
    background:#141b26 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .analytics-page-button:hover,
  html[data-theme="dark"] .analytics-page-number:hover,
  html[data-theme="dark"] .analytics-filter-modal .modal-close:hover{
    border-color:rgba(93,183,255,.38) !important;
    background:#1b2432 !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .analytics-page-number.active{
    border-color:#2563eb !important;
    background:#123fc9 !important;
    color:#ffffff !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .analytics-page-button.disabled{
    border-color:#2b3546 !important;
    background:#111823 !important;
    color:#657287 !important;
  }

  html[data-theme="dark"] .analytics-donut-hole{
    border:1px solid #2b3546 !important;
    background:#101722 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .analytics-donut-caption{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .analytics-legend-label,
  html[data-theme="dark"] .analytics-month-label{
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .analytics-table-wrap,
  html[data-theme="dark"] .analytics-card-pagination,
  html[data-theme="dark"] .analytics-rank-track,
  html[data-theme="dark"] .analytics-empty{
    border-color:#2b3546 !important;
    background:#101722 !important;
    color:#9aa7b8 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .analytics-table-wrap thead th{
    border-bottom-color:#2b3546 !important;
    background:var(--table-head-bg) !important;
    color:var(--table-head-text) !important;
  }

  html[data-theme="dark"] .analytics-table-wrap tbody td{
    border-bottom-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .analytics-table-wrap tbody tr:nth-child(even) td{
    background:var(--table-row-alt) !important;
  }

  html[data-theme="dark"] .analytics-table-wrap tbody tr:hover td{
    background:var(--table-row-hover) !important;
  }

  html[data-theme="dark"] .analytics-filter-modal{
    background:rgba(0,0,0,.68) !important;
  }

  @media (max-width: 1280px){
    .analytics-top-grid,
    .analytics-grid{
      grid-template-columns:repeat(6, minmax(0, 1fr));
    }

    .analytics-kpi-grid{
      grid-template-columns:repeat(3, minmax(0, 1fr));
    }

    .analytics-dashboard{
      grid-template-columns:repeat(6, minmax(0, 1fr));
    }

    .analytics-intro-panel,
    .analytics-panel-month,
    .analytics-panel-table,
    .analytics-panel-position{
      grid-column:span 6;
    }

    .analytics-scope-panel{
      grid-column:span 6;
    }

    .analytics-panel-breakdown,
    .analytics-panel-status,
    .analytics-panel-agency{
      grid-column:span 2;
    }

    .analytics-kpi,
    .analytics-kpi-wide{
      grid-column:span 1;
    }
  }

  @media (max-width: 960px){
    .analytics-top-grid,
    .analytics-grid{
      grid-template-columns:repeat(2, minmax(0, 1fr));
    }

    .analytics-kpi-grid{
      grid-template-columns:repeat(2, minmax(0, 1fr));
    }

    .analytics-dashboard{
      grid-template-columns:1fr;
    }

    .analytics-intro-panel,
    .analytics-scope-panel{
      grid-column:span 2;
    }

    .analytics-panel-month,
    .analytics-panel-breakdown,
    .analytics-panel-status,
    .analytics-panel-table,
    .analytics-panel-agency,
    .analytics-panel-position{
      grid-column:span 1;
    }

    .analytics-kpi-wide{
      grid-column:span 1;
    }

    .analytics-title{
      font-size:38px;
    }
  }

  @media (max-width: 720px){
    .analytics-top-grid,
    .analytics-kpi-grid,
    .analytics-grid,
    .analytics-dashboard,
    .analytics-scope-grid{
      grid-template-columns:1fr;
    }

    .analytics-intro-panel,
    .analytics-scope-panel,
    .analytics-kpi,
    .analytics-kpi-wide,
    .analytics-panel-month,
    .analytics-panel-breakdown,
    .analytics-panel-status,
    .analytics-panel-table,
    .analytics-panel-agency,
    .analytics-panel-position{
      grid-column:span 1;
    }

    .analytics-title{
      font-size:32px;
    }

    .analytics-card-pagination{
      align-items:stretch;
      flex-direction:column;
    }

    .analytics-page-actions{
      justify-content:space-between;
    }
  }
</style>

<style>
  .analytics-report-hub{
    display:grid;
    grid-template-columns:minmax(0, 1.2fr) minmax(320px, .8fr);
    gap:16px;
    margin-bottom:16px;
    align-items:start;
  }

  .analytics-report-launch-panel{
    margin-bottom:16px;
  }

  .analytics-report-launch{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:16px;
    flex-wrap:wrap;
    padding:18px;
    border-radius:22px;
    border:1px solid rgba(148, 163, 184, .18);
    background:
      linear-gradient(135deg, rgba(37, 99, 235, .08), rgba(16, 185, 129, .06)),
      linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    box-shadow:0 14px 32px rgba(15, 23, 42, .06);
  }

  .analytics-report-launch-copy{
    display:grid;
    gap:6px;
    min-width:min(100%, 420px);
  }

  .analytics-report-launch-copy h2{
    margin:0;
    color:#0f172a;
    font-size:22px;
    line-height:1.25;
  }

  .analytics-report-launch-copy p{
    margin:0;
    color:#64748b;
    font-size:13px;
    line-height:1.7;
  }

  .analytics-standard-report-modal{
    background:rgba(15, 23, 42, .48);
  }

  .analytics-standard-report-modal .modal{
    width:min(1180px, calc(100vw - 32px));
    max-width:none;
    border-radius:24px;
  }

  .analytics-standard-report-modal .modal-header{
    align-items:flex-start;
    padding:20px 22px;
  }

  .analytics-standard-report-modal .modal-title{
    font-size:22px;
    font-weight:900;
  }

  .analytics-standard-report-modal .modal-intro{
    margin:4px 0 0;
    color:#64748b;
    font-size:13px;
    line-height:1.7;
  }

  .analytics-standard-report-modal .modal-body{
    padding:18px 22px 22px;
  }

  .analytics-standard-report-modal .analytics-report-hub{
    margin-bottom:0;
  }

  .analytics-report-side-panel{
    position:sticky;
    top:18px;
  }

  .analytics-report-builder-form{
    display:grid;
    gap:16px;
  }

  .analytics-report-step{
    display:grid;
    gap:14px;
    padding:18px;
    border-radius:22px;
    border:1px solid rgba(148, 163, 184, .18);
    background:linear-gradient(180deg, rgba(255, 255, 255, .98) 0%, rgba(248, 250, 252, .92) 100%);
    box-shadow:0 14px 34px rgba(15, 23, 42, .05);
  }

  .analytics-report-step-head{
    display:flex;
    align-items:flex-start;
    gap:12px;
    flex-wrap:wrap;
  }

  .analytics-report-step-badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:32px;
    height:32px;
    border-radius:999px;
    background:linear-gradient(135deg, #2563eb 0%, #0f766e 100%);
    color:#ffffff;
    font-size:13px;
    font-weight:800;
    box-shadow:0 12px 24px rgba(37, 99, 235, .18);
  }

  .analytics-report-step-copy{
    display:grid;
    gap:4px;
    max-width:680px;
  }

  .analytics-report-step-copy strong{
    color:#0f172a;
    font-size:16px;
  }

  .analytics-report-step-copy p{
    margin:0;
    color:#64748b;
    font-size:12px;
    line-height:1.6;
  }

  .analytics-report-chooser{
    display:grid;
    gap:16px;
  }

  .analytics-report-group{
    display:grid;
    gap:12px;
  }

  .analytics-report-group-head{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:10px;
    flex-wrap:wrap;
  }

  .analytics-report-group-title{
    display:grid;
    gap:4px;
  }

  .analytics-report-group-title strong{
    color:#0f172a;
    font-size:14px;
  }

  .analytics-report-group-title p{
    margin:0;
    color:#64748b;
    font-size:12px;
    line-height:1.6;
  }

  .analytics-report-group-count{
    display:inline-flex;
    align-items:center;
    padding:7px 10px;
    border-radius:999px;
    border:1px solid rgba(148, 163, 184, .18);
    background:#ffffff;
    color:#475569;
    font-size:11px;
    font-weight:700;
    white-space:nowrap;
  }

  .analytics-report-option-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:12px;
  }

  .analytics-report-option{
    position:relative;
    display:block;
  }

  .analytics-report-option-input{
    position:absolute;
    opacity:0;
    pointer-events:none;
  }

  .analytics-report-option-card{
    display:grid;
    gap:10px;
    min-height:178px;
    padding:16px;
    border-radius:20px;
    border:1px solid rgba(148, 163, 184, .18);
    background:linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    box-shadow:0 14px 28px rgba(15, 23, 42, .05);
    cursor:pointer;
    transition:border-color .2s ease, box-shadow .2s ease, transform .2s ease;
  }

  .analytics-report-option-card:hover{
    border-color:rgba(37, 99, 235, .28);
    box-shadow:0 18px 32px rgba(37, 99, 235, .10);
    transform:translateY(-1px);
  }

  .analytics-report-option-input:checked + .analytics-report-option-card{
    border-color:#2563eb;
    background:linear-gradient(180deg, rgba(239, 246, 255, .98) 0%, rgba(236, 253, 245, .92) 100%);
    box-shadow:0 20px 36px rgba(37, 99, 235, .14);
  }

  .analytics-report-option-input:focus-visible + .analytics-report-option-card{
    outline:3px solid rgba(37, 99, 235, .24);
    outline-offset:3px;
  }

  .analytics-report-option-top{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:10px;
    flex-wrap:wrap;
  }

  .analytics-report-option-title{
    color:#0f172a;
    font-size:15px;
    font-weight:800;
    line-height:1.4;
  }

  .analytics-report-option-text{
    color:#64748b;
    font-size:12px;
    line-height:1.65;
  }

  .analytics-report-option-support{
    margin-top:auto;
    color:#475569;
    font-size:12px;
    line-height:1.65;
  }

  .analytics-report-tag{
    display:inline-flex;
    width:max-content;
    align-items:center;
    padding:4px 10px;
    border-radius:999px;
    background:rgba(16, 185, 129, .10);
    color:#047857;
    font-size:11px;
    font-weight:700;
    letter-spacing:.03em;
    text-transform:uppercase;
  }

  .analytics-report-filter-grid{
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:12px;
  }

  .analytics-report-field--wide{
    grid-column:span 2;
  }

  .analytics-report-helper{
    margin:0;
    color:#64748b;
    font-size:12px;
    line-height:1.7;
  }

  .analytics-report-advanced{
    border:1px dashed rgba(148, 163, 184, .34);
    border-radius:20px;
    background:rgba(248, 250, 252, .92);
    padding:14px;
  }

  .analytics-report-advanced[open]{
    background:linear-gradient(180deg, rgba(255, 255, 255, .98) 0%, rgba(248, 250, 252, .96) 100%);
  }

  .analytics-report-advanced summary{
    list-style:none;
    cursor:pointer;
    color:#0f172a;
    font-size:14px;
    font-weight:700;
  }

  .analytics-report-advanced summary::-webkit-details-marker{
    display:none;
  }

  .analytics-report-advanced-note{
    margin:6px 0 0;
    color:#64748b;
    font-size:12px;
    line-height:1.6;
  }

  .analytics-report-advanced-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:12px;
    margin-top:14px;
  }

  .analytics-report-actions{
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    gap:10px;
  }

  .analytics-report-action-note{
    color:#64748b;
    font-size:12px;
    line-height:1.6;
  }

  .analytics-report-selected{
    display:grid;
    gap:10px;
    padding:18px;
    margin-bottom:16px;
    border-radius:22px;
    border:1px solid rgba(37, 99, 235, .14);
    background:
      linear-gradient(135deg, rgba(37, 99, 235, .08), rgba(16, 185, 129, .06)),
      linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
  }

  .analytics-report-selected h3{
    margin:0;
    color:#0f172a;
    font-size:22px;
    line-height:1.25;
  }

  .analytics-report-selected p{
    margin:0;
    color:#64748b;
    line-height:1.7;
  }

  .analytics-report-coverage{
    display:flex;
    flex-wrap:wrap;
    gap:8px;
    margin-bottom:16px;
  }

  .analytics-report-coverage-pill{
    display:inline-flex;
    align-items:center;
    padding:8px 10px;
    border-radius:999px;
    border:1px solid rgba(148, 163, 184, .22);
    background:#ffffff;
    color:#334155;
    font-size:12px;
    font-weight:600;
  }

  .analytics-report-tip-list{
    display:grid;
    gap:10px;
    margin-bottom:16px;
  }

  .analytics-report-tip{
    padding:12px 14px;
    border-radius:18px;
    border:1px solid rgba(148, 163, 184, .16);
    background:linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    color:#475569;
    font-size:12px;
    line-height:1.7;
  }

  .analytics-report-tip strong{
    display:block;
    margin-bottom:4px;
    color:#0f172a;
    font-size:13px;
  }

  .analytics-report-scope{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
  }

  .analytics-report-scope-pill{
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:10px 12px;
    border-radius:14px;
    border:1px solid rgba(148, 163, 184, .22);
    background:rgba(248, 250, 252, .95);
    color:#334155;
    font-size:12px;
    box-shadow:0 10px 22px rgba(148, 163, 184, .10);
  }

  .analytics-report-scope-pill strong{
    color:#0f172a;
  }

  .analytics-report-output{
    margin-bottom:16px;
  }

  .analytics-report-preview-head{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:14px;
    flex-wrap:wrap;
  }

  .analytics-report-kicker{
    display:inline-flex;
    align-items:center;
    padding:4px 10px;
    border-radius:999px;
    background:rgba(37, 99, 235, .10);
    color:#1d4ed8;
    font-size:11px;
    font-weight:700;
    letter-spacing:.04em;
    text-transform:uppercase;
    margin-bottom:10px;
  }

  .analytics-report-preview-head h2{
    margin:0 0 6px;
  }

  .analytics-report-preview-head p{
    margin:0;
    color:#64748b;
    line-height:1.7;
  }

  .analytics-report-preview-meta{
    display:grid;
    gap:8px;
  }

  .analytics-report-export-actions{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    margin-top:10px;
  }

  .analytics-report-summary{
    display:flex;
    flex-wrap:wrap;
    gap:12px;
    margin:14px 0 10px;
  }

  .analytics-report-metric{
    min-width:150px;
    padding:12px 14px;
    border-radius:16px;
    border:1px solid rgba(148, 163, 184, .18);
    background:linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    box-shadow:0 12px 30px rgba(15, 23, 42, .06);
  }

  .analytics-report-metric-label{
    color:#64748b;
    font-size:12px;
    font-weight:600;
    margin-bottom:6px;
  }

  .analytics-report-metric-value{
    color:#0f172a;
    font-size:22px;
    font-weight:800;
    line-height:1.1;
  }

  .analytics-report-snapshot{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    margin-bottom:12px;
  }

  .analytics-report-note{
    margin:0 0 10px;
    color:#64748b;
    font-size:12px;
    line-height:1.7;
  }

  .analytics-report-table-wrap{
    border-radius:20px;
    overflow:auto;
  }

  .analytics-report-empty{
    padding:22px 18px;
    border-radius:18px;
    border:1px dashed rgba(148, 163, 184, .35);
    background:linear-gradient(180deg, rgba(248, 250, 252, .95) 0%, rgba(241, 245, 249, .95) 100%);
    color:#475569;
    text-align:center;
    line-height:1.7;
  }

  .deployment-report-shell{
    overflow:auto;
    border:1px solid #d8dee8;
    border-radius:18px;
    background:#e9eef5;
    padding:18px;
  }

  .deployment-report{
    width:min(100%, 1120px);
    min-width:820px;
    margin:0 auto;
    padding:28px 28px 34px;
    color:#111827;
    background:#ffffff;
    box-shadow:0 12px 32px rgba(15, 23, 42, .10);
    font-family:Arial, Helvetica, sans-serif;
  }

  .deployment-report-heading{
    margin-bottom:24px;
    text-align:center;
    text-transform:uppercase;
  }

  .deployment-report-heading h2{
    margin:0 0 2px;
    color:#050505;
    font-size:30px;
    font-weight:800;
    line-height:1.05;
  }

  .deployment-report-meta{
    margin:1px 0;
    font-size:15px;
    line-height:1.18;
  }

  .deployment-report table{
    width:100%;
    border-collapse:collapse;
    table-layout:fixed;
  }

  .deployment-report th,
  .deployment-report td{
    border:2px solid #202020;
    padding:10px 8px;
    color:#111827;
    background:#ffffff;
    font-size:14px;
    vertical-align:middle;
  }

  .deployment-report th{
    height:38px;
    text-align:center;
    font-weight:800;
  }

  .deployment-report tbody td{
    height:34px;
  }

  .deployment-report .col-date{width:8%;}
  .deployment-report .col-time{width:9%;}
  .deployment-report .col-schedule{width:17%;}
  .deployment-report .col-position{width:17%;}
  .deployment-report .col-reliever{width:18%;}
  .deployment-report .col-name{width:22%;}
  .deployment-report .center{text-align:center;}

  .deployment-report .employee-name{
    text-align:center;
    text-transform:uppercase;
  }

  .deployment-report .vacant{
    color:#b91c1c;
    font-weight:700;
  }

  .deployment-report .total-row td{
    font-weight:800;
  }

  .deployment-report .total-hours{
    text-align:center;
    font-weight:400 !important;
  }

  .attendance-report-sheet{
    width:min(760px, 100%);
    margin:14px auto 0;
    padding:0;
    background:#ffffff;
    color:#111827;
    font-family:Arial, Helvetica, sans-serif;
  }

  .attendance-report-title{
    margin:0;
    text-align:center;
    color:#000000;
    font-size:32px;
    line-height:1;
    font-weight:900;
    letter-spacing:0;
    text-transform:uppercase;
  }

  .attendance-report-meta{
    margin:6px 0 18px;
    display:grid;
    gap:2px;
    text-align:center;
    color:#000000;
    font-size:16px;
    line-height:1.15;
    font-weight:800;
    text-transform:uppercase;
  }

  .attendance-report-table{
    width:100%;
    border-collapse:collapse;
    table-layout:fixed;
    border:2px solid #111111;
    background:#ffffff;
  }

  .attendance-report-table th,
  .attendance-report-table td{
    height:48px;
    padding:8px 6px;
    border:2px solid #111111;
    color:#111111;
    background:#ffffff;
    text-align:center;
    vertical-align:middle;
    font-size:14px;
    line-height:1.15;
  }

  .attendance-report-table th{
    font-weight:900;
    text-transform:uppercase;
  }

  .attendance-report-table .date-col{
    width:64px;
    font-weight:900;
  }

  .attendance-report-table .attendance-day-off{
    font-weight:900;
    letter-spacing:.08em;
  }

  .attendance-report-table tfoot td{
    font-weight:900;
  }

  .attendance-report-table tfoot td:not(:first-child){
    font-weight:500;
  }

  .attendance-report-table tfoot .attendance-grand-total{
    height:auto;
    padding:12px;
    background:#f4f7fb;
    font-weight:900;
    text-align:right;
  }

  .attendance-grand-total span{
    margin-left:8px;
    color:#526078;
    font-size:12px;
    font-weight:700;
  }

  .attendance-dtr-summary{
    margin-top:14px;
    padding:10px;
    overflow:auto;
    border:1px solid #111111;
    background:#ffffff;
    color:#111111;
    font-family:Arial, Helvetica, sans-serif;
  }

  .attendance-dtr-head{
    display:grid;
    grid-template-columns:1.3fr 1.2fr;
    gap:8px;
    align-items:end;
    margin-bottom:4px;
    color:#111111;
  }

  .attendance-dtr-brand{
    font-size:22px;
    font-weight:900;
    letter-spacing:.02em;
    text-transform:uppercase;
  }

  .attendance-dtr-post{
    text-align:center;
    font-size:13px;
    font-weight:800;
    text-transform:uppercase;
  }

  .attendance-dtr-title{
    text-align:center;
    font-size:14px;
    font-weight:900;
    text-transform:uppercase;
  }

  .attendance-dtr-table{
    min-width:1360px;
    width:100%;
    border-collapse:collapse;
    table-layout:fixed;
    border:2px solid #111111;
    background:#ffffff;
  }

  .attendance-dtr-table th,
  .attendance-dtr-table td{
    border:2px solid #111111;
    padding:3px 4px;
    color:#111111;
    background:#ffffff;
    text-align:center;
    vertical-align:middle;
    font-size:11px;
    line-height:1.15;
  }

  .attendance-dtr-table th{
    font-weight:900;
    text-transform:uppercase;
  }

  .attendance-dtr-table .yellow{
    background:#fff35a;
  }

  .attendance-dtr-name{
    width:230px;
    text-align:left !important;
    font-size:13px !important;
    font-weight:900;
    text-transform:uppercase;
  }

  .attendance-dtr-name-column{
    width:250px;
  }

  .attendance-dtr-label-column{
    width:42px;
  }

  .attendance-dtr-day-column{
    width:52px;
  }

  .attendance-dtr-total-column{
    width:72px;
  }

  .attendance-dtr-table tbody tr{
    height:24px;
  }

  .attendance-dtr-person-name{
    overflow:hidden;
    padding:5px 7px !important;
    font-size:12px !important;
  }

  .attendance-dtr-person-name-text{
    display:block;
    width:100%;
    max-width:100%;
    white-space:normal;
    overflow-wrap:normal;
    word-break:keep-all;
    hyphens:none;
    line-height:1.2;
  }

  .attendance-dtr-label{
    width:42px;
    font-size:10px !important;
    font-weight:800;
    text-transform:uppercase;
  }

  .attendance-dtr-day{
    width:52px;
  }

  .attendance-dtr-total{
    width:72px;
    font-weight:900;
  }

  html[data-theme="dark"] .analytics-report-step,
  html[data-theme="dark"] .analytics-report-option-card,
  html[data-theme="dark"] .analytics-report-selected,
  html[data-theme="dark"] .analytics-report-tip,
  html[data-theme="dark"] .analytics-report-advanced,
  html[data-theme="dark"] .analytics-report-scope-pill,
  html[data-theme="dark"] .analytics-report-coverage-pill,
  html[data-theme="dark"] .analytics-report-metric,
  html[data-theme="dark"] .analytics-report-empty{
    background:#10131b;
    border-color:#2b3546;
    color:#e8edf5;
    box-shadow:none;
  }

  html[data-theme="dark"] .attendance-report-sheet,
  html[data-theme="dark"] .deployment-report,
  html[data-theme="dark"] .deployment-report th,
  html[data-theme="dark"] .deployment-report td,
  html[data-theme="dark"] .attendance-report-table,
  html[data-theme="dark"] .attendance-report-table th,
  html[data-theme="dark"] .attendance-report-table td,
  html[data-theme="dark"] .attendance-dtr-summary,
  html[data-theme="dark"] .attendance-dtr-table,
  html[data-theme="dark"] .attendance-dtr-table th,
  html[data-theme="dark"] .attendance-dtr-table td{
    background:#ffffff !important;
    color:#111111 !important;
  }

  html[data-theme="dark"] .deployment-report-shell{
    border-color:#334155;
    background:#0f172a;
  }

  html[data-theme="dark"] .attendance-dtr-table .yellow{
    background:#fff35a !important;
  }

  html[data-theme="dark"] .analytics-report-group-count{
    border-color:#2b3546;
    background:#141b26;
    color:#9aa7b8;
  }

  html[data-theme="dark"] .analytics-report-step-copy strong,
  html[data-theme="dark"] .analytics-report-group-title strong,
  html[data-theme="dark"] .analytics-report-option-title,
  html[data-theme="dark"] .analytics-report-title strong,
  html[data-theme="dark"] .analytics-report-selected h3,
  html[data-theme="dark"] .analytics-report-metric-value,
  html[data-theme="dark"] .analytics-report-scope-pill strong{
    color:#e8edf5;
  }

  html[data-theme="dark"] .analytics-report-option-text,
  html[data-theme="dark"] .analytics-report-option-support,
  html[data-theme="dark"] .analytics-report-group-title p,
  html[data-theme="dark"] .analytics-report-title p,
  html[data-theme="dark"] .analytics-report-selected p,
  html[data-theme="dark"] .analytics-report-action-note,
  html[data-theme="dark"] .analytics-report-advanced-note,
  html[data-theme="dark"] .analytics-report-note,
  html[data-theme="dark"] .analytics-report-helper,
  html[data-theme="dark"] .analytics-report-metric-label{
    color:#9aa7b8;
  }

  html[data-theme="dark"] .analytics-report-option-input:checked + .analytics-report-option-card{
    border-color:#3b82f6;
    background:linear-gradient(180deg, rgba(37, 99, 235, .16) 0%, rgba(16, 185, 129, .10) 100%);
  }

  html[data-theme="dark"] .analytics-report-tag,
  html[data-theme="dark"] .analytics-report-kicker{
    background:rgba(93, 183, 255, .12);
    color:#7dd3fc;
  }

  html[data-theme="dark"] .analytics-report-step-badge{
    box-shadow:none;
  }

  @media (max-width: 1180px){
    .analytics-report-hub{
      grid-template-columns:1fr;
    }

    .analytics-report-side-panel{
      position:static;
    }

    .analytics-report-option-grid,
    .analytics-report-filter-grid{
      grid-template-columns:repeat(2, minmax(0, 1fr));
    }
  }

  @media (max-width: 720px){
    .analytics-report-option-grid,
    .analytics-report-filter-grid,
    .analytics-report-advanced-grid{
      grid-template-columns:1fr;
    }

    .analytics-report-field--wide{
      grid-column:span 1;
    }

    .analytics-report-step{
      padding:16px;
    }

    .analytics-report-selected h3{
      font-size:19px;
    }

    .analytics-report-metric{
      min-width:unset;
      width:100%;
    }
  }
</style>

<style>
  .analytics-report-hub{
    grid-template-columns:1fr;
  }

  .analytics-report-builder-form{
    gap:14px;
  }

  .analytics-report-selected{
    gap:8px;
    padding:16px 18px;
    margin-bottom:0;
  }

  .analytics-report-selected h3{
    font-size:20px;
  }

  .analytics-report-coverage{
    margin-bottom:0;
  }

  .analytics-report-section{
    display:grid;
    gap:12px;
    padding:16px 18px;
    border-radius:20px;
    border:1px solid rgba(148, 163, 184, .18);
    background:linear-gradient(180deg, rgba(255, 255, 255, .98) 0%, rgba(248, 250, 252, .94) 100%);
    box-shadow:0 12px 28px rgba(15, 23, 42, .05);
  }

  .analytics-report-section-head{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
  }

  .analytics-report-section-head strong{
    color:#0f172a;
    font-size:14px;
  }

  .analytics-report-count{
    display:inline-flex;
    align-items:center;
    padding:6px 10px;
    border-radius:999px;
    border:1px solid rgba(148, 163, 184, .2);
    background:#ffffff;
    color:#475569;
    font-size:11px;
    font-weight:700;
  }

  .analytics-report-section-note{
    margin:0;
    color:#64748b;
    font-size:12px;
    line-height:1.6;
  }

  .analytics-report-template-wrap{
    max-height:340px;
    overflow:auto;
    padding-right:4px;
  }

  .analytics-report-option-grid{
    grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));
    gap:10px;
  }

  .analytics-report-option-card{
    min-height:118px;
    padding:12px;
    gap:8px;
    border-radius:16px;
  }

  .analytics-report-option-title{
    font-size:13px;
  }

  .analytics-report-option-text{
    font-size:11px;
    line-height:1.55;
    display:-webkit-box;
    -webkit-box-orient:vertical;
    -webkit-line-clamp:2;
    line-clamp:2;
    overflow:hidden;
  }

  .analytics-report-option-support{
    font-size:11px;
    line-height:1.5;
    color:#64748b;
  }

  .analytics-report-filter-grid{
    grid-template-columns:repeat(3, minmax(0, 1fr));
  }

  .analytics-report-advanced{
    padding:12px 14px;
    border-radius:16px;
  }

  .analytics-report-advanced-grid{
    gap:10px;
  }

  .analytics-report-actions{
    justify-content:flex-start;
  }

  .analytics-report-action-note{
    margin-left:auto;
  }

  html[data-theme="dark"] .analytics-report-section,
  html[data-theme="dark"] .analytics-report-count,
  html[data-theme="dark"] .analytics-report-launch,
  html[data-theme="dark"] .analytics-standard-report-modal .modal{
    background:#10131b;
    border-color:#2b3546;
    color:#9aa7b8;
    box-shadow:none;
  }

  html[data-theme="dark"] .analytics-report-section-head strong,
  html[data-theme="dark"] .analytics-report-launch-copy h2,
  html[data-theme="dark"] .analytics-standard-report-modal .modal-title{
    color:#e8edf5;
  }

  html[data-theme="dark"] .analytics-report-launch-copy p,
  html[data-theme="dark"] .analytics-standard-report-modal .modal-intro{
    color:#9aa7b8;
  }

  @media (max-width: 960px){
    .analytics-report-filter-grid{
      grid-template-columns:repeat(2, minmax(0, 1fr));
    }

    .analytics-standard-report-modal .modal{
      width:calc(100vw - 20px);
    }
  }

  @media (max-width: 720px){
    .analytics-report-launch{
      padding:16px;
      align-items:stretch;
    }

    .analytics-report-launch .btn{
      width:100%;
      justify-content:center;
    }

    .analytics-standard-report-modal{
      padding:10px;
    }

    .analytics-standard-report-modal .modal{
      width:100%;
      border-radius:18px;
    }

    .analytics-standard-report-modal .modal-header,
    .analytics-standard-report-modal .modal-body{
      padding-left:16px;
      padding-right:16px;
    }

    .analytics-report-section{
      padding:14px 16px;
    }

    .analytics-report-option-grid,
    .analytics-report-filter-grid,
    .analytics-report-advanced-grid{
      grid-template-columns:1fr;
    }

    .analytics-report-selected h3{
      font-size:18px;
    }

    .analytics-report-action-note{
      margin-left:0;
      width:100%;
    }

    .analytics-report-export-actions .btn{
      width:100%;
      justify-content:center;
    }
  }
</style>

<div class="analytics-page">
  <section class="analytics-top-grid">
    <article class="analytics-panel analytics-intro-panel">
      <div class="analytics-panel-body analytics-intro-body">
        <div style="display:grid; gap:14px;">
          <span class="analytics-brand-chip">Payroll Intelligence</span>
          <h1 class="analytics-title">ANALYTICS <span class="accent">&amp; REPORTS</span></h1>
          <div class="analytics-subtitle">
            A cleaner payroll dashboard built from your real voucher data, with a brighter bento layout for monthly trends,
            payroll mix, agencies, and top contributors.
          </div>
        </div>

        <div class="analytics-meta-row">
          <span class="analytics-meta-pill"><strong>Scope</strong> <?= e($selectedAgencyName) ?></span>
          <span class="analytics-meta-pill"><strong>Year</strong> <?= e((string)$selectedYear) ?></span>
          <span class="analytics-meta-pill"><strong>Runs</strong> <?= e((string)($summary['payroll_runs'] ?? 0)) ?> vouchers</span>
        </div>
      </div>
    </article>

    <article class="analytics-panel analytics-scope-panel">
      <div class="analytics-panel-body">
        <div class="analytics-panel-head">
          <div>
            <h2>Current Scope</h2>
            <p>Quick context for everything showing in this view.</p>
          </div>
        </div>

        <div class="analytics-scope-grid">
          <div class="analytics-scope-card">
            <div class="analytics-scope-label">Agency</div>
            <div class="analytics-scope-value small"><?= e($selectedAgencyName) ?></div>
          </div>
          <div class="analytics-scope-card">
            <div class="analytics-scope-label">Report Year</div>
            <div class="analytics-scope-value"><?= e((string)$selectedYear) ?></div>
          </div>
          <div class="analytics-scope-card">
            <div class="analytics-scope-label">Payroll Runs</div>
            <div class="analytics-scope-value"><?= e((string)($summary['payroll_runs'] ?? 0)) ?></div>
          </div>
          <div class="analytics-scope-card">
            <div class="analytics-scope-label">Payroll Total</div>
            <div class="analytics-scope-value"><?= e(analytics_compact_money((float)($summary['total_payroll'] ?? 0))) ?></div>
          </div>
        </div>
      </div>
    </article>
  </section>

  <div class="modal-overlay analytics-filter-modal" id="analyticsFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="analyticsFilterTitle" data-modal-static="false">
    <div class="modal" role="document">
      <div class="modal-header">
        <div>
          <h2 class="modal-title" id="analyticsFilterTitle">Filter Report</h2>
          <p class="modal-intro">Choose a report year and agency scope, then apply the filter to refresh this analytics view.</p>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
      </div>

      <div class="modal-body">
        <form method="get" action="<?= e(Response::url('/payroll/analytics')) ?>" class="analytics-filter-form">
          <label class="analytics-field">
            <span>Report Year</span>
            <select class="input" name="year">
              <?php foreach ($availableYears as $year): ?>
                <option value="<?= e((string)$year) ?>" <?= (int)$selectedYear === (int)$year ? 'selected' : '' ?>>
                  <?= e((string)$year) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>

          <label class="analytics-field">
            <span>Agency Scope</span>
            <?php if (is_role('agency')): ?>
              <input class="input" value="<?= e($selectedAgencyName) ?>" disabled>
              <input type="hidden" name="agency_id" value="<?= e((string)$selectedAgencyId) ?>">
            <?php else: ?>
              <select class="input" name="agency_id">
                <option value="">All visible agencies</option>
                <?php foreach ($agencies as $agency): ?>
                  <option value="<?= e((string)($agency['id'] ?? '')) ?>" <?= (int)$selectedAgencyId === (int)($agency['id'] ?? 0) ? 'selected' : '' ?>>
                    <?= e((string)($agency['name'] ?? '')) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>
          </label>

          <?php if ((string)($reportFilters['key'] ?? '') !== ''): ?>
            <input type="hidden" name="report_key" value="<?= e((string)($reportFilters['key'] ?? '')) ?>">
            <input type="hidden" name="report_from" value="<?= e((string)($reportFilters['from'] ?? '')) ?>">
            <input type="hidden" name="report_to" value="<?= e((string)($reportFilters['to'] ?? '')) ?>">
            <?php if (!empty($reportFilters['agency_id'])): ?>
              <input type="hidden" name="report_agency_id" value="<?= e((string)$reportFilters['agency_id']) ?>">
            <?php endif; ?>
            <?php if (!empty($reportFilters['building_id'])): ?>
              <input type="hidden" name="report_building_id" value="<?= e((string)$reportFilters['building_id']) ?>">
            <?php endif; ?>
            <?php if (!empty($reportFilters['employee_id'])): ?>
              <input type="hidden" name="report_employee_id" value="<?= e((string)$reportFilters['employee_id']) ?>">
            <?php endif; ?>
          <?php endif; ?>

          <div class="analytics-filter-actions">
            <button class="btn primary analytics-filter-button" type="submit">Apply Filter</button>
            <a class="analytics-reset-link" href="<?= e(Response::url('/payroll/analytics')) ?>">Clear</a>
          </div>
        </form>
      </div>
    </div>
  </div>

  <section class="analytics-kpi-grid">
    <?php
      $kpis = [
        ['label' => 'Headcount', 'value' => number_format((float)($summary['headcount'] ?? 0), 0), 'note' => 'Distinct employees with payroll rows in scope.', 'color' => 'linear-gradient(90deg, #06b6d4 0%, #22d3ee 100%)', 'class' => ''],
        ['label' => 'Total Payroll', 'value' => analytics_compact_money((float)($summary['total_payroll'] ?? 0)), 'note' => 'Combined subtotal pay across payroll voucher items.', 'color' => 'linear-gradient(90deg, #c084fc 0%, #a855f7 100%)', 'class' => 'analytics-kpi-wide'],
        ['label' => 'Total Salary', 'value' => analytics_compact_money((float)($summary['total_salaries'] ?? 0)), 'note' => 'Base salary contribution inside the current payroll scope.', 'color' => 'linear-gradient(90deg, #22c55e 0%, #10b981 100%)', 'class' => 'analytics-kpi-wide'],
        ['label' => 'Total Benefits', 'value' => analytics_compact_money((float)($summary['total_benefits'] ?? 0)), 'note' => 'Holiday, overtime, night diff, and adjustments combined.', 'color' => 'linear-gradient(90deg, #fb7185 0%, #f43f5e 100%)', 'class' => ''],
        ['label' => 'Average Salary', 'value' => analytics_compact_money((float)($summary['average_salary'] ?? 0)), 'note' => 'Average base salary per payroll item in scope.', 'color' => 'linear-gradient(90deg, #10b981 0%, #14b8a6 100%)', 'class' => ''],
        ['label' => 'Average Benefit', 'value' => analytics_compact_money((float)($summary['average_benefit'] ?? 0)), 'note' => 'Average variable pay per payroll item in scope.', 'color' => 'linear-gradient(90deg, #f59e0b 0%, #fb923c 100%)', 'class' => ''],
      ];
    ?>
    <?php foreach ($kpis as $kpi): ?>
      <div class="<?= e(trim('analytics-kpi ' . ($kpi['class'] ?? ''))) ?>">
        <div class="analytics-kpi-band" style="background:<?= e($kpi['color']) ?>"></div>
        <div class="analytics-kpi-body">
          <div class="analytics-kpi-label"><?= e($kpi['label']) ?></div>
          <div class="analytics-kpi-value"><?= e($kpi['value']) ?></div>
          <div class="analytics-kpi-note"><?= e($kpi['note']) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="analytics-report-launch-panel">
    <div class="analytics-report-launch">
      <div class="analytics-report-launch-copy">
        <span class="analytics-report-kicker">Standard Reports</span>
        <h2>Generate Standard Reports</h2>
        <p>Choose a report template, set the scope, and generate a clean preview without crowding the analytics dashboard.</p>
      </div>
      <button class="btn primary" type="button" data-open-modal="analyticsStandardReportModal">Generate Standard Reports</button>
    </div>
  </section>

  <div class="modal-overlay analytics-standard-report-modal" id="analyticsStandardReportModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="analyticsStandardReportTitle" data-modal-static="false">
    <div class="modal" role="document">
      <div class="modal-header">
        <div>
          <h2 class="modal-title" id="analyticsStandardReportTitle">Generate Standard Reports</h2>
          <p class="modal-intro">Pick a report, keep the scope broad or narrow it if needed, then generate the preview below.</p>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close standard reports">&times;</button>
      </div>
      <div class="modal-body">
  <section class="analytics-report-hub">
    <article class="analytics-panel">
      <div class="analytics-panel-body">
        <form method="get" action="<?= e(Response::url('/payroll/analytics')) ?>" class="analytics-report-builder-form" id="analyticsReportBuilder">
          <input type="hidden" name="year" value="<?= e((string)$selectedYear) ?>">
          <?php if ($selectedAgencyId !== null && $selectedAgencyId > 0): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$selectedAgencyId) ?>">
          <?php endif; ?>

          <div class="analytics-report-selected">
            <span class="analytics-report-kicker" data-report-selected-category><?= e((string)($selectedReportTemplate['category'] ?? 'Reports')) ?> Report</span>
            <h3 data-report-selected-title><?= e((string)($selectedReportTemplate['title'] ?? 'Select a standard report')) ?></h3>
            <p data-report-selected-description><?= e((string)($selectedReportTemplate['description'] ?? '')) ?></p>
            <div class="analytics-report-coverage" data-report-selected-supports>
              <?php foreach ($selectedReportSupportItems as $supportItem): ?>
                <span class="analytics-report-coverage-pill"><?= e((string)$supportItem) ?></span>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="analytics-report-section">
            <div class="analytics-report-section-head">
              <strong>Choose a template</strong>
              <span class="analytics-report-count"><?= e((string)count($reportCatalogList)) ?> templates</span>
            </div>
            <p class="analytics-report-section-note">Pick the report type first. The current selection is highlighted, and the list stays compact so it does not push the rest of the page down.</p>

            <?php if ($reportCatalogList !== []): ?>
              <div class="analytics-report-template-wrap">
                <div class="analytics-report-option-grid">
                  <?php foreach ($reportCatalogList as $reportTemplate): ?>
                    <?php
                      $reportKey = (string)($reportTemplate['key'] ?? '');
                      $isSelectedReport = $reportKey === (string)($selectedReportTemplate['key'] ?? '');
                      $reportSupports = (string)($reportTemplate['supports'] ?? '');
                    ?>
                    <label class="analytics-report-option">
                      <input class="analytics-report-option-input" type="radio" name="report_key" value="<?= e($reportKey) ?>" <?= $isSelectedReport ? 'checked' : '' ?> required>
                      <span
                        class="analytics-report-option-card"
                        data-report-option-card
                        data-report-title="<?= e((string)($reportTemplate['title'] ?? 'Standard Report')) ?>"
                        data-report-category="<?= e((string)($reportTemplate['category'] ?? 'Reports')) ?>"
                        data-report-description="<?= e((string)($reportTemplate['description'] ?? '')) ?>"
                        data-report-supports="<?= e($reportSupports) ?>"
                      >
                        <span class="analytics-report-option-top">
                          <span class="analytics-report-tag"><?= e((string)($reportTemplate['category'] ?? 'Reports')) ?></span>
                        </span>
                        <span class="analytics-report-option-title"><?= e((string)($reportTemplate['title'] ?? 'Standard Report')) ?></span>
                        <span class="analytics-report-option-text"><?= e((string)($reportTemplate['description'] ?? '')) ?></span>
                        <span class="analytics-report-option-support">Coverage: <?= e($reportSupports) ?></span>
                      </span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php else: ?>
              <div class="analytics-report-empty">No standard report templates are available yet.</div>
            <?php endif; ?>
          </div>

          <?php
            $activeReportKey = (string)($reportFilters['key'] ?? ($activeReport['key'] ?? ''));
            $selectedPositionLocationKey = (int)($reportFilters['agency_id'] ?? 0)
              . '|'
              . (int)($reportFilters['building_id'] ?? 0);
            $selectedPositionOptions = (array)($reportPositionOptionsByLocation[$selectedPositionLocationKey] ?? []);
          ?>

          <div class="analytics-report-section" id="analyticsFilterSection">
            <div class="analytics-report-section-head">
              <strong>Filter the preview</strong>
              <span class="analytics-report-section-note">Choose the scope required by the selected report.</span>
            </div>

            <div class="analytics-report-filter-grid">
              <label class="analytics-field" data-report-date-range-field>
                <span>From</span>
                <input class="input" type="date" name="report_from" value="<?= e((string)($reportFilters['from'] ?? '')) ?>">
              </label>

              <label class="analytics-field" data-report-date-range-field>
                <span>To</span>
                <input class="input" type="date" name="report_to" value="<?= e((string)($reportFilters['to'] ?? '')) ?>">
              </label>

              <label class="analytics-field analytics-report-field--wide" data-report-voucher-date-field style="display:none;">
                <span>Finished voucher date</span>
                <select class="input" name="report_from" data-report-voucher-date disabled>
                  <?php if (empty($finishedVoucherDates)): ?>
                    <option value="">No finished payroll vouchers found</option>
                  <?php else: ?>
                    <?php foreach ($finishedVoucherDates as $dateLabel): ?>
                      <?php
                        $dateValue = (string)($dateLabel['value'] ?? '');
                        if ($dateValue === '') continue;
                        $dateText = $dateValue;
                        $dateTs = strtotime($dateValue);
                        if ($dateTs !== false) {
                          $dateText = date('M d, Y', $dateTs);
                        }
                      ?>
                      <option value="<?= e($dateValue) ?>" <?= (string)($reportFilters['from'] ?? '') === $dateValue ? 'selected' : '' ?>>
                        <?= e($dateText) ?>
                      </option>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </select>
                <input type="hidden" name="report_to" value="<?= e((string)($reportFilters['from'] ?? '')) ?>" data-report-voucher-to disabled>
              </label>

              <label class="analytics-field">
                <span>Agency</span>
                <?php if (is_role('agency')): ?>
                  <input class="input" value="<?= e((string)($reportFilters['agency_name'] ?? $selectedAgencyName)) ?>" disabled>
                  <input type="hidden" name="report_agency_id" value="<?= e((string)($reportFilters['agency_id'] ?? $selectedAgencyId ?? '')) ?>" data-report-agency-input>
                <?php else: ?>
                  <select class="input" name="report_agency_id" data-report-agency-input>
                    <option value="">All visible agencies</option>
                    <?php foreach ($agencies as $agency): ?>
                      <option value="<?= e((string)($agency['id'] ?? '')) ?>" <?= (int)($reportFilters['agency_id'] ?? 0) === (int)($agency['id'] ?? 0) ? 'selected' : '' ?>>
                        <?= e((string)($agency['name'] ?? '')) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                <?php endif; ?>
              </label>
            </div>

            <details class="analytics-report-advanced" <?= $reportHasAdvancedFilters ? 'open' : '' ?>>
              <summary>Building, position, and employee filters</summary>
              <p class="analytics-report-advanced-note">Personnel Deployment requires a building and position; other reports can use these fields to narrow the preview.</p>

              <div class="analytics-report-advanced-grid">
                <label class="analytics-field" data-report-building-field>
                  <span>Building</span>
                  <select class="input" name="report_building_id" data-report-building-input>
                    <option value="">All visible buildings</option>
                    <?php foreach ($reportBuildings as $building): ?>
                      <option value="<?= e((string)($building['id'] ?? '')) ?>" <?= (int)($reportFilters['building_id'] ?? 0) === (int)($building['id'] ?? 0) ? 'selected' : '' ?>>
                        <?= e((string)($building['name'] ?? '')) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>

                <label class="analytics-field" data-report-position-field style="<?= $activeReportKey === 'personnel_deployment' ? '' : 'display:none;' ?>">
                  <span>Position</span>
                  <select class="input" name="report_position" data-report-position-input <?= $activeReportKey === 'personnel_deployment' ? '' : 'disabled' ?>>
                    <option value="">-- select position --</option>
                    <?php foreach ($selectedPositionOptions as $positionOption): ?>
                      <option value="<?= e((string)$positionOption) ?>" <?= strcasecmp((string)($reportFilters['position'] ?? ''), (string)$positionOption) === 0 ? 'selected' : '' ?>>
                        <?= e((string)$positionOption) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>

                <label class="analytics-field" data-report-employee-field>
                  <span>Employee</span>
                  <select class="input" name="report_employee_id" data-report-employee-input>
                    <option value="">All visible employees</option>
                    <?php foreach ($reportEmployees as $employee): ?>
                      <option value="<?= e((string)($employee['id'] ?? '')) ?>" data-agency-id="<?= e((string)($employee['agency_id'] ?? '')) ?>" <?= (int)($reportFilters['employee_id'] ?? 0) === (int)($employee['id'] ?? 0) ? 'selected' : '' ?>>
                        <?= e(analytics_report_employee_option_label($employee)) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>
              </div>
            </details>

            <div class="analytics-report-actions">
              <button class="btn primary" type="submit" <?= $reportCatalogList === [] ? 'disabled' : '' ?>><span data-report-submit-label><?= e($reportSubmitLabel) ?></span></button>
              <a class="btn" href="<?= e(analytics_report_url($reportBaseParams)) ?>">Clear Report</a>
              <span class="analytics-report-action-note">The preview opens below as a clean table.</span>
            </div>
          </div>

          <div class="analytics-report-scope">
            <span class="analytics-report-scope-pill"><strong>Date</strong> <?= e($reportFilters['from'] . ' to ' . $reportFilters['to']) ?></span>
            <span class="analytics-report-scope-pill"><strong>Agency</strong> <?= e((string)($reportFilters['agency_name'] ?? 'All visible agencies')) ?></span>
            <span class="analytics-report-scope-pill"><strong>Building</strong> <?= e((string)($reportFilters['building_name'] ?? 'All visible buildings')) ?></span>
            <?php if ($activeReportKey === 'personnel_deployment'): ?>
              <span class="analytics-report-scope-pill"><strong>Position</strong> <?= e((string)($reportFilters['position_name'] ?? 'Select a position')) ?></span>
            <?php else: ?>
              <span class="analytics-report-scope-pill"><strong>Employee</strong> <?= e((string)($reportFilters['employee_name'] ?? 'All visible employees')) ?></span>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </article>
  </section>


      </div>
    </div>
  </div>

  <section class="analytics-panel analytics-report-output">
    <div class="analytics-panel-body">
      <?php if ($activeReport !== null): ?>
        <div class="analytics-report-preview-head">
          <div>
            <span class="analytics-report-kicker"><?= e((string)($activeReport['category'] ?? 'Reports')) ?> Report</span>
            <h2><?= e((string)($activeReport['title'] ?? 'Generated Report')) ?></h2>
            <p><?= e((string)($activeReport['description'] ?? '')) ?></p>
          </div>
          <div class="analytics-report-preview-meta">
            <span class="analytics-pill"><?= e((string)($activeReport['supports'] ?? 'Standard scope')) ?></span>
            <span class="analytics-pill">Generated <?= e(date('M d, Y h:i A', strtotime((string)($activeReport['generated_at'] ?? 'now')))) ?></span>
            <div class="analytics-report-export-actions">
              <a class="btn primary" href="<?= e($reportExcelUrl) ?>">Export Excel</a>
              <a class="btn" target="_blank" rel="noopener" href="<?= e($reportPdfUrl) ?>">Save PDF / Print</a>
            </div>
          </div>
        </div>

        <?php if (!$isPersonnelDeploymentReport && !empty($activeReport['summary']) && is_array($activeReport['summary'])): ?>
          <div class="analytics-report-summary">
            <?php foreach ($activeReport['summary'] as $metric): ?>
              <div class="analytics-report-metric">
                <div class="analytics-report-metric-label"><?= e((string)($metric['label'] ?? 'Metric')) ?></div>
                <div class="analytics-report-metric-value"><?= e((string)($metric['value'] ?? '0')) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!$isPersonnelDeploymentReport): ?>
          <div class="analytics-report-snapshot">
            <span class="analytics-report-scope-pill"><strong>Date</strong> <?= e($reportFilters['from'] . ' to ' . $reportFilters['to']) ?></span>
            <span class="analytics-report-scope-pill"><strong>Agency</strong> <?= e((string)($reportFilters['agency_name'] ?? 'All visible agencies')) ?></span>
            <span class="analytics-report-scope-pill"><strong>Building</strong> <?= e((string)($reportFilters['building_name'] ?? 'All visible buildings')) ?></span>
            <span class="analytics-report-scope-pill"><strong>Employee</strong> <?= e((string)($reportFilters['employee_name'] ?? 'All visible employees')) ?></span>
          </div>
        <?php endif; ?>

        <?php if (!empty($activeReport['preview_note'])): ?>
          <p class="analytics-report-note"><?= e((string)$activeReport['preview_note']) ?></p>
        <?php endif; ?>

        <?php if ($isPersonnelDeploymentReport): ?>
          <?php if ($personnelDeploymentRows !== []): ?>
            <div class="deployment-report-shell">
              <section class="deployment-report" aria-label="Personnel Deployment Report">
                <header class="deployment-report-heading">
                  <h2>Personnel Deployment Report</h2>
                  <div class="deployment-report-meta"><strong>Date Range:</strong> <?= e($personnelDeploymentDateRange) ?></div>
                  <div class="deployment-report-meta">Building: <?= e((string)($reportFilters['building_name'] ?? '')) ?></div>
                  <div class="deployment-report-meta">Position: <?= e((string)($reportFilters['position_name'] ?? $reportFilters['position'] ?? '')) ?></div>
                  <div class="deployment-report-meta">Agency: <?= e((string)($reportFilters['agency_name'] ?? '')) ?></div>
                </header>

                <table>
                  <colgroup>
                    <col class="col-date">
                    <col class="col-time">
                    <col class="col-time">
                    <col class="col-schedule">
                    <col class="col-position">
                    <col class="col-reliever">
                    <col class="col-name">
                  </colgroup>
                  <thead>
                    <tr>
                      <th rowspan="2">DATE</th>
                      <th colspan="2">ACTUAL ATTENDANCE</th>
                      <th rowspan="2">SCHEDULE</th>
                      <th rowspan="2">POSITION</th>
                      <th rowspan="2">RELIEVER</th>
                      <th rowspan="2">NAME OF THE<br>EMPLOYEE ON DUTY</th>
                    </tr>
                    <tr>
                      <th>IN</th>
                      <th>OUT</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($personnelDeploymentRows as $deploymentRow): ?>
                      <?php $isVacant = !empty($deploymentRow['is_vacant']); ?>
                      <tr>
                        <td class="center"><strong><?= e($personnelDeploymentDateLabel((string)($deploymentRow['date'] ?? ''))) ?></strong></td>
                        <td class="center"><?= e((string)($deploymentRow['actual_in'] ?? '')) ?></td>
                        <td class="center"><?= e((string)($deploymentRow['actual_out'] ?? '')) ?></td>
                        <td class="center"><?= e((string)($deploymentRow['schedule'] ?? '')) ?></td>
                        <td><?= e((string)($deploymentRow['position'] ?? '')) ?></td>
                        <td><?= e((string)($deploymentRow['reliever'] ?? '')) ?></td>
                        <td class="employee-name<?= $isVacant ? ' vacant' : '' ?>"><?= e((string)($deploymentRow['employee_on_duty'] ?? '')) ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                      <td class="center">TOTAL</td>
                      <td class="total-hours" colspan="2"><?= e($personnelDeploymentTotalHours) ?></td>
                      <td></td>
                      <td></td>
                      <td></td>
                      <td></td>
                    </tr>
                  </tbody>
                </table>
              </section>
            </div>
          <?php else: ?>
            <div class="analytics-report-empty"><?= e((string)($activeReportData['empty_message'] ?? 'No personnel deployment rows matched the selected filters.')) ?></div>
          <?php endif; ?>
        <?php elseif ($showAttendanceDtrSummary): ?>
          <?php
            $dtrDays = is_array($attendanceDtrSummary['days'] ?? null) ? $attendanceDtrSummary['days'] : [];
            $dtrEmployees = is_array($attendanceDtrSummary['employees'] ?? null) ? $attendanceDtrSummary['employees'] : [];
          ?>
          <?php if ($dtrDays !== [] && $dtrEmployees !== []): ?>
            <div class="attendance-dtr-summary">
              <div class="attendance-dtr-head">
                <div>
                  <div class="attendance-dtr-brand"><?= e(strtoupper((string)($reportFilters['agency_name'] ?? 'Agency'))) ?></div>
                  <div class="small">Daily Time Record Summary</div>
                </div>
                <div class="attendance-dtr-post">Post / Detachment: <?= e((string)($attendanceDtrSummary['post_label'] ?? '')) ?></div>
              </div>
              <div class="attendance-dtr-title">Daily Time Record Summary</div>

              <table class="attendance-dtr-table">
                <colgroup>
                  <col class="attendance-dtr-name-column">
                  <col class="attendance-dtr-label-column">
                  <?php foreach ($dtrDays as $_day): ?>
                    <col class="attendance-dtr-day-column">
                  <?php endforeach; ?>
                  <col class="attendance-dtr-total-column">
                </colgroup>
                <thead>
                  <tr>
                    <th class="yellow" colspan="2">Covered for the period month of:</th>
                    <th class="yellow" colspan="<?= e((string)count($dtrDays)) ?>"><?= e((string)($attendanceDtrSummary['period_label'] ?? '')) ?></th>
                    <th class="yellow">Duty Hours<br>Shift:<br><?= e((string)($attendanceDtrSummary['shift_label'] ?? '')) ?></th>
                  </tr>
                  <tr>
                    <th class="attendance-dtr-name">Name of Personnel</th>
                    <th class="attendance-dtr-label"></th>
                    <?php foreach ($dtrDays as $index => $day): ?>
                      <th class="attendance-dtr-day yellow"><?= e((string)($index + 1)) ?></th>
                    <?php endforeach; ?>
                    <th class="attendance-dtr-total" rowspan="2">Total<br>Hours</th>
                  </tr>
                  <tr>
                    <th class="attendance-dtr-name small">(Last Name, Given Name, M.I.)</th>
                    <th class="attendance-dtr-label"></th>
                    <?php foreach ($dtrDays as $day): ?>
                      <th class="attendance-dtr-day"><?= e((string)($day['day'] ?? '')) ?></th>
                    <?php endforeach; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($dtrEmployees as $employee): ?>
                    <?php $employeeDays = is_array($employee['days'] ?? null) ? $employee['days'] : []; ?>
                    <?php foreach (['in' => 'IN', 'out' => 'OUT', 'total' => 'TOTAL'] as $rowKey => $rowLabel): ?>
                      <tr>
                        <?php if ($rowKey === 'in'): ?>
                          <td class="attendance-dtr-name attendance-dtr-person-name" rowspan="3"><span class="attendance-dtr-person-name-text"><?= e((string)($employee['employee_name'] ?? '')) ?></span></td>
                        <?php endif; ?>
                        <td class="attendance-dtr-label"><?= e($rowLabel) ?></td>
                        <?php foreach ($dtrDays as $day): ?>
                          <?php $dateKey = (string)($day['date'] ?? ''); ?>
                          <td><?= e((string)($employeeDays[$dateKey][$rowKey] ?? '')) ?></td>
                        <?php endforeach; ?>
                        <?php if ($rowKey === 'in'): ?>
                          <td class="attendance-dtr-total" rowspan="3"><?= e((string)($employee['total_hours'] ?? '')) ?></td>
                        <?php endif; ?>
                      </tr>
                    <?php endforeach; ?>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="analytics-report-empty"><?= e((string)($activeReportData['empty_message'] ?? 'No employee attendance rows matched the current report filters.')) ?></div>
          <?php endif; ?>
        <?php elseif ($showEmployeeAttendanceSheet): ?>
          <?php
            $sheetRows = is_array($employeeAttendanceSheet['rows'] ?? null) ? $employeeAttendanceSheet['rows'] : [];
            $sheetTotals = is_array($employeeAttendanceSheet['totals'] ?? null) ? $employeeAttendanceSheet['totals'] : [];
            $sheetFromTs = strtotime((string)($reportFilters['from'] ?? ''));
            $sheetToTs = strtotime((string)($reportFilters['to'] ?? ''));
            $sheetDateRange = ($sheetFromTs !== false ? date('m/d/Y', $sheetFromTs) : (string)($reportFilters['from'] ?? ''))
              . ' to '
              . ($sheetToTs !== false ? date('m/d/Y', $sheetToTs) : (string)($reportFilters['to'] ?? ''));
          ?>
          <?php if ($sheetRows !== []): ?>
            <div class="attendance-report-sheet">
              <h2 class="attendance-report-title">Attendance Report</h2>
              <div class="attendance-report-meta">
                <div>Date Range: <?= e($sheetDateRange) ?></div>
                <div>Employee: <?= e(strtoupper((string)($reportFilters['employee_name'] ?? 'Selected employee'))) ?></div>
                <div>Agency: <?= e((string)($reportFilters['agency_name'] ?? 'Selected agency')) ?></div>
                <div>Building: <?= e((string)($reportFilters['building_name'] ?? 'Selected building')) ?></div>
              </div>

              <table class="attendance-report-table">
                <thead>
                  <tr>
                    <th class="date-col">Date</th>
                    <th colspan="2">1st Duty</th>
                    <th colspan="2">2nd Duty</th>
                    <th colspan="2">3rd Duty</th>
                  </tr>
                  <tr>
                    <th></th>
                    <th>In</th>
                    <th>Out</th>
                    <th>In</th>
                    <th>Out</th>
                    <th>In</th>
                    <th>Out</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($sheetRows as $sheetRow): ?>
                    <tr>
                      <td class="date-col"><?= e((string)($sheetRow['date_day'] ?? '-')) ?></td>
                      <?php if (!empty($sheetRow['is_day_off'])): ?>
                        <td colspan="6" class="attendance-day-off">DAY OFF</td>
                      <?php else: ?>
                        <td><?= e((string)($sheetRow['first_in'] ?? '-')) ?></td>
                        <td><?= e((string)($sheetRow['first_out'] ?? '-')) ?></td>
                        <td><?= e((string)($sheetRow['second_in'] ?? '-')) ?></td>
                        <td><?= e((string)($sheetRow['second_out'] ?? '-')) ?></td>
                        <td><?= e((string)($sheetRow['third_in'] ?? '-')) ?></td>
                        <td><?= e((string)($sheetRow['third_out'] ?? '-')) ?></td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot>
                  <tr>
                    <td>Total</td>
                    <td colspan="2"><?= e((string)($sheetTotals['first_duty'] ?? '')) ?></td>
                    <td colspan="2"><?= e((string)($sheetTotals['second_duty'] ?? '')) ?></td>
                    <td colspan="2"><?= e((string)($sheetTotals['third_duty'] ?? '')) ?></td>
                  </tr>
                  <tr>
                    <td colspan="7" class="attendance-grand-total">
                      Grand Total: <?= e((string)($sheetTotals['grand_total'] ?? '0 MIN')) ?>
                      <span>(<?= e((string)($sheetTotals['grand_total_decimal'] ?? '0.00 DECIMAL HRS')) ?>)</span>
                    </td>
                  </tr>
                </tfoot>
              </table>
            </div>
          <?php else: ?>
            <div class="analytics-report-empty"><?= e((string)($activeReportData['empty_message'] ?? 'No employee attendance rows matched the current report filters.')) ?></div>
          <?php endif; ?>
        <?php elseif (!empty($activeReport['rows']) && !empty($activeReport['columns'])): ?>
          <div class="table-wrap analytics-report-table-wrap">
            <table class="table responsive-table">
              <thead>
                <tr>
                  <?php foreach (($activeReport['columns'] ?? []) as $column): ?>
                    <th><?= e((string)($column['label'] ?? 'Column')) ?></th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach (($activeReport['rows'] ?? []) as $row): ?>
                  <tr>
                    <?php foreach (($activeReport['columns'] ?? []) as $column): ?>
                      <?php $columnKey = (string)($column['key'] ?? ''); ?>
                      <td data-label="<?= e((string)($column['label'] ?? 'Column')) ?>"><?= e((string)($row[$columnKey] ?? '-')) ?></td>
                    <?php endforeach; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="analytics-report-empty"><?= e((string)($activeReport['empty_message'] ?? 'No report rows were generated for the selected filters.')) ?></div>
        <?php endif; ?>
      <?php else: ?>
        <div class="analytics-report-empty">
          Open <strong>Generate Standard Reports</strong>, choose a template, then generate a clean table for payroll, workforce, scheduling, overtime, day-off, or reliever approvals.
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="analytics-dashboard">
    <div class="analytics-dashboard-main">
      <div class="analytics-panel analytics-panel-month">
        <div class="analytics-panel-body">
          <div class="analytics-panel-head">
            <div>
              <h2>Total Payroll by Month</h2>
              <p>Monthly subtotal pay based on payroll vouchers ending inside <?= e((string)$selectedYear) ?>.</p>
            </div>
            <span class="analytics-pill"><?= e((string)($summary['payroll_runs'] ?? 0)) ?> vouchers</span>
          </div>

          <?php if ($hasMonthlyChartData): ?>
            <div class="analytics-month-chart">
              <?php foreach ($monthlyChart as $monthRow): ?>
                <div class="analytics-month-item">
                  <div class="analytics-month-trend <?= e(analytics_delta_class($monthRow['delta'])) ?>">
                    <?= e(analytics_delta_label($monthRow['delta'])) ?>
                  </div>
                  <div class="analytics-month-track">
                    <div class="analytics-month-bar" style="height:<?= e(number_format(analytics_bar_height((float)$monthRow['total_payroll'], $maxMonthlyValue), 2, '.', '')) ?>%"></div>
                  </div>
                  <div class="analytics-month-label"><?= e((string)$monthRow['month_label']) ?></div>
                  <div class="analytics-month-value"><?= e(analytics_compact_money((float)$monthRow['total_payroll'])) ?></div>
                  <div class="analytics-month-runs"><?= e((string)$monthRow['payroll_runs']) ?> runs</div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="analytics-empty">No monthly payroll data is available for the selected scope yet. Once vouchers are recorded for <?= e((string)$selectedYear) ?>, the month-by-month chart will appear here.</div>
          <?php endif; ?>
        </div>
      </div>

      <div class="analytics-panel analytics-panel-table">
        <div class="analytics-panel-body">
          <div class="analytics-panel-head">
            <div>
              <h2>Top Payroll Contributors</h2>
              <p>Employee-level totals for the current filter in a clean report view.</p>
            </div>
            <span class="analytics-pill"><?= e((string)count($topEmployees)) ?> employees</span>
          </div>

          <?php if (!empty($topEmployees)): ?>
            <div class="analytics-table-wrap">
              <table class="table responsive-table">
                <thead>
                  <tr>
                    <th>Employee Name</th>
                    <th>Position</th>
                    <th>Total Payroll</th>
                    <th>Total Salary</th>
                    <th>Overtime</th>
                    <th>Holiday</th>
                    <th>Night Diff</th>
                    <th>Adjustments</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($topEmployeesPage as $employee): ?>
                    <?php $fullName = trim((string)($employee['last_name'] ?? '') . ', ' . (string)($employee['first_name'] ?? '')); ?>
                    <tr>
                      <td data-label="Employee Name">
                        <div class="analytics-name"><?= e($fullName !== ',' ? $fullName : 'Unknown Employee') ?></div>
                        <div class="analytics-subtext"><?= e((string)($employee['employee_no'] ?? '')) ?></div>
                      </td>
                      <td data-label="Position"><?= e((string)($employee['position'] ?? '')) ?></td>
                      <td data-label="Total Payroll"><?= e(analytics_money((float)($employee['total_payroll'] ?? 0))) ?></td>
                      <td data-label="Total Salary"><?= e(analytics_money((float)($employee['total_salary'] ?? 0))) ?></td>
                      <td data-label="Overtime"><?= e(analytics_money((float)($employee['overtime_pay'] ?? 0))) ?></td>
                      <td data-label="Holiday"><?= e(analytics_money((float)($employee['holiday_pay'] ?? 0))) ?></td>
                      <td data-label="Night Diff"><?= e(analytics_money((float)($employee['night_diff_pay'] ?? 0))) ?></td>
                      <td data-label="Adjustments"><?= e(analytics_money((float)($employee['adjustments'] ?? 0))) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php if ($contributorsPageCount > 1): ?>
              <div class="analytics-card-pagination" aria-label="Top payroll contributors pagination">
                <div class="analytics-page-count">
                  Showing <strong><?= e((string)$contributorsFrom) ?>-<?= e((string)$contributorsTo) ?></strong>
                  of <strong><?= e((string)$contributorsTotal) ?></strong> employees
                </div>
                <div class="analytics-page-actions">
                  <?php if ($contributorsPage > 1): ?>
                    <a class="analytics-page-button" href="<?= e(analytics_report_url(array_merge($contributorsBaseQuery, ['contributors_page' => $contributorsPage - 1]))) ?>">Previous</a>
                  <?php else: ?>
                    <span class="analytics-page-button disabled" aria-disabled="true">Previous</span>
                  <?php endif; ?>

                  <?php for ($page = 1; $page <= $contributorsPageCount; $page++): ?>
                    <?php if ($page === $contributorsPage): ?>
                      <span class="analytics-page-number active" aria-current="page"><?= e((string)$page) ?></span>
                    <?php else: ?>
                      <a class="analytics-page-number" href="<?= e(analytics_report_url(array_merge($contributorsBaseQuery, ['contributors_page' => $page]))) ?>"><?= e((string)$page) ?></a>
                    <?php endif; ?>
                  <?php endfor; ?>

                  <?php if ($contributorsPage < $contributorsPageCount): ?>
                    <a class="analytics-page-button" href="<?= e(analytics_report_url(array_merge($contributorsBaseQuery, ['contributors_page' => $contributorsPage + 1]))) ?>">Next</a>
                  <?php else: ?>
                    <span class="analytics-page-button disabled" aria-disabled="true">Next</span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>
          <?php else: ?>
            <div class="analytics-empty">No payroll employee rows are available for the selected filters.</div>
          <?php endif; ?>
        </div>
      </div>

      <div class="analytics-panel analytics-panel-position">
        <div class="analytics-panel-body">
          <div class="analytics-panel-head">
            <div>
              <h2>Payroll by Job Title</h2>
              <p>Highest-paying positions in the selected payroll scope.</p>
            </div>
          </div>

          <?php if (!empty($positionTotals)): ?>
            <div class="analytics-rank-list">
              <?php foreach ($positionTotals as $index => $positionRow): ?>
                <?php $color = $rankingPalette[($index + 2) % count($rankingPalette)]; ?>
                <div class="analytics-rank-item">
                  <div class="analytics-rank-row">
                    <div class="analytics-rank-label"><?= e((string)($positionRow['label'] ?? 'Unassigned')) ?></div>
                    <div class="analytics-rank-value"><?= e(analytics_compact_money((float)($positionRow['value'] ?? 0))) ?></div>
                  </div>
                  <div class="analytics-rank-track">
                    <div class="analytics-rank-bar" style="width:<?= e(number_format(analytics_bar_height((float)($positionRow['value'] ?? 0), $maxPositionValue), 2, '.', '')) ?>%; background:<?= e($color) ?>"></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="analytics-empty">Job-title totals will appear here once payroll items are available.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="analytics-dashboard-side">
      <div class="analytics-panel analytics-panel-breakdown">
        <div class="analytics-panel-body">
          <div class="analytics-panel-head">
            <div>
              <h2>Payroll Breakdown</h2>
              <p>Distribution of salary and variable pay components.</p>
            </div>
          </div>

          <div class="analytics-donut-wrap">
            <div class="analytics-donut" style="background:<?= e(analytics_gradient_segments($breakdownSegments)) ?>">
              <div class="analytics-donut-hole">
                <div>
                  <div class="analytics-donut-total"><?= e(analytics_compact_money($breakdownTotal)) ?></div>
                  <div class="analytics-donut-caption">Payroll Total</div>
                </div>
              </div>
            </div>

            <div class="analytics-legend">
              <?php foreach ($breakdownSegments as $segment): ?>
                <div class="analytics-legend-item">
                  <span class="analytics-legend-dot" style="background:<?= e((string)$segment['color']) ?>"></span>
                  <div class="analytics-legend-label"><?= e((string)$segment['label']) ?></div>
                  <div class="analytics-legend-meta">
                    <div><?= e(analytics_compact_money((float)$segment['value'])) ?></div>
                    <div><?= e(analytics_percent((float)$segment['value'], $breakdownTotal)) ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="analytics-panel analytics-panel-status">
        <div class="analytics-panel-body">
          <div class="analytics-panel-head">
            <div>
              <h2>Payroll by Workflow Stage</h2>
              <p>How current payroll value is distributed across voucher status.</p>
            </div>
          </div>

          <div class="analytics-donut-wrap">
            <div class="analytics-donut" style="background:<?= e(analytics_gradient_segments($statusSegments)) ?>">
              <div class="analytics-donut-hole">
                <div>
                  <div class="analytics-donut-total"><?= e(analytics_compact_money($statusTotalPayroll)) ?></div>
                  <div class="analytics-donut-caption">Status Value</div>
                </div>
              </div>
            </div>

            <div class="analytics-legend">
              <?php foreach ($statusSegments as $segment): ?>
                <div class="analytics-legend-item">
                  <span class="analytics-legend-dot" style="background:<?= e((string)$segment['color']) ?>"></span>
                  <div class="analytics-legend-label"><?= e((string)$segment['label']) ?></div>
                  <div class="analytics-legend-meta">
                    <div><?= e((string)$segment['payroll_runs']) ?> runs</div>
                    <div><?= e(analytics_percent((float)$segment['value'], $statusTotalPayroll)) ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="analytics-panel analytics-panel-agency">
        <div class="analytics-panel-body">
          <div class="analytics-panel-head">
            <div>
              <h2>Payroll by Agency</h2>
              <p>Agency totals inside the current analytics scope.</p>
            </div>
          </div>

          <?php if (!empty($agencyTotals)): ?>
            <div class="analytics-rank-list">
              <?php foreach ($agencyTotals as $index => $agencyRow): ?>
                <?php $color = $rankingPalette[$index % count($rankingPalette)]; ?>
                <div class="analytics-rank-item">
                  <div class="analytics-rank-row">
                    <div class="analytics-rank-label"><?= e((string)($agencyRow['label'] ?? 'Unknown Agency')) ?></div>
                    <div class="analytics-rank-value"><?= e(analytics_compact_money((float)($agencyRow['value'] ?? 0))) ?></div>
                  </div>
                  <div class="analytics-rank-track">
                    <div class="analytics-rank-bar" style="width:<?= e(number_format(analytics_bar_height((float)($agencyRow['value'] ?? 0), $maxAgencyValue), 2, '.', '')) ?>%; background:<?= e($color) ?>"></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="analytics-empty">Agency totals will appear here once payroll vouchers exist in scope.</div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </section>
</div>

<script>
  (function () {
    var reportBuilder = document.getElementById('analyticsReportBuilder');
    if (!reportBuilder) {
      return;
    }

    var reportRadios = reportBuilder.querySelectorAll('.analytics-report-option-input[name="report_key"]');
    if (!reportRadios.length) {
      return;
    }

    var selectedCategory = document.querySelector('[data-report-selected-category]');
    var selectedTitle = document.querySelector('[data-report-selected-title]');
    var selectedDescription = document.querySelector('[data-report-selected-description]');
    var selectedSupports = document.querySelector('[data-report-selected-supports]');
    var submitLabel = document.querySelector('[data-report-submit-label]');
    var dateRangeFields = reportBuilder.querySelectorAll('[data-report-date-range-field]');
    var voucherDateField = reportBuilder.querySelector('[data-report-voucher-date-field]');
    var voucherDateInput = reportBuilder.querySelector('[data-report-voucher-date]');
    var voucherToInput = reportBuilder.querySelector('[data-report-voucher-to]');
    var agencyInput = reportBuilder.querySelector('[data-report-agency-input]');
    var buildingInput = reportBuilder.querySelector('[data-report-building-input]');
    var positionField = reportBuilder.querySelector('[data-report-position-field]');
    var positionInput = reportBuilder.querySelector('[data-report-position-input]');
    var employeeField = reportBuilder.querySelector('[data-report-employee-field]');
    var employeeInput = reportBuilder.querySelector('[data-report-employee-input]');
    var advancedFilters = reportBuilder.querySelector('.analytics-report-advanced');
    var positionOptionsByLocation = <?= json_encode($reportPositionOptionsByLocation, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    var initialPosition = <?= json_encode((string)($reportFilters['position'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
    var employeeOptions = employeeInput ? Array.prototype.slice.call(employeeInput.options, 1).map(function (option) {
      return option.cloneNode(true);
    }) : [];

    function setFieldDisabled(field, disabled) {
      if (!field) {
        return;
      }

      Array.prototype.forEach.call(field.querySelectorAll('input, select, textarea'), function (input) {
        input.disabled = disabled;
      });
    }

    function syncVoucherToDate() {
      if (voucherDateInput && voucherToInput) {
        voucherToInput.value = voucherDateInput.value || '';
      }
    }

    function setRequired(input, required) {
      if (!input || input.type === 'hidden') {
        return;
      }

      input.required = required;
    }

    function populatePositionOptions(preferred) {
      if (!positionInput) {
        return;
      }

      var agencyId = agencyInput ? agencyInput.value : '';
      var buildingId = buildingInput ? buildingInput.value : '';
      var key = String(agencyId || '') + '|' + String(buildingId || '');
      var options = positionOptionsByLocation[key] || [];
      var selected = String(preferred || positionInput.value || '');
      positionInput.innerHTML = '';
      positionInput.appendChild(new Option('-- select position --', ''));
      options.forEach(function (position) {
        positionInput.appendChild(new Option(position, position));
      });

      var matchingOption = options.find(function (position) {
        return String(position).toLowerCase() === selected.toLowerCase();
      });
      if (matchingOption) {
        positionInput.value = matchingOption;
      }
    }

    function populateEmployeeOptions(preferred) {
      if (!employeeInput) {
        return;
      }

      var agencyId = agencyInput ? String(agencyInput.value || '') : '';
      var selected = String(preferred || employeeInput.value || '');
      employeeInput.innerHTML = '';
      employeeInput.appendChild(new Option('All visible employees', ''));

      employeeOptions.forEach(function (sourceOption) {
        var optionAgencyId = String(sourceOption.getAttribute('data-agency-id') || '');
        if (!agencyId || optionAgencyId === agencyId) {
          employeeInput.appendChild(sourceOption.cloneNode(true));
        }
      });

      if (selected && Array.prototype.some.call(employeeInput.options, function (option) {
        return option.value === selected;
      })) {
        employeeInput.value = selected;
      }
    }

    function updateReportFilterMode(reportKey) {
      var isPersonnelDeployment = reportKey === 'personnel_deployment';

      if (positionField) {
        positionField.style.display = isPersonnelDeployment ? '' : 'none';
        setFieldDisabled(positionField, !isPersonnelDeployment);
      }
      if (employeeField) {
        employeeField.style.display = isPersonnelDeployment ? 'none' : '';
        setFieldDisabled(employeeField, isPersonnelDeployment);
      }

      setRequired(agencyInput, isPersonnelDeployment);
      setRequired(buildingInput, isPersonnelDeployment);
      setRequired(positionInput, isPersonnelDeployment);

      if (isPersonnelDeployment) {
        if (advancedFilters) {
          advancedFilters.open = true;
        }
        populatePositionOptions(initialPosition);
        initialPosition = '';
      }
    }

    function updateDateMode(reportKey) {
      Array.prototype.forEach.call(dateRangeFields, function (field) {
        field.style.display = '';
        setFieldDisabled(field, false);
      });

      if (voucherDateField) {
        voucherDateField.style.display = 'none';
        setFieldDisabled(voucherDateField, true);
      }

      if (voucherDateInput) {
        voucherDateInput.required = false;
      }

      syncVoucherToDate();
    }

    function parseSupports(value) {
      return value.split(',').map(function (item) {
        return item.trim();
      }).filter(function (item) {
        return item !== '';
      });
    }

    function updateReportSummary(radio) {
      if (!radio || !radio.nextElementSibling) {
        return;
      }

      var card = radio.nextElementSibling;
      var reportKey = radio.value || '';
      var title = card.getAttribute('data-report-title') || 'Selected Report';
      var category = card.getAttribute('data-report-category') || 'Reports';
      var description = card.getAttribute('data-report-description') || 'Choose a report template, adjust the scope, then generate the preview below.';
      var supports = parseSupports(card.getAttribute('data-report-supports') || '');
      updateDateMode(reportKey);
      updateReportFilterMode(reportKey);

      if (selectedCategory) {
        selectedCategory.textContent = category + ' Report';
      }

      if (selectedTitle) {
        selectedTitle.textContent = title;
      }

      if (selectedDescription) {
        selectedDescription.textContent = description;
      }

      if (submitLabel) {
        submitLabel.textContent = 'Generate ' + title;
      }

      if (selectedSupports) {
        selectedSupports.innerHTML = '';
        if (!supports.length) {
          supports = ['Standard scope'];
        }

        supports.forEach(function (item) {
          var pill = document.createElement('span');
          pill.className = 'analytics-report-coverage-pill';
          pill.textContent = item;
          selectedSupports.appendChild(pill);
        });
      }
    }

    Array.prototype.forEach.call(reportRadios, function (radio) {
      radio.addEventListener('change', function () {
        updateReportSummary(radio);
      });
    });

    if (voucherDateInput) {
      voucherDateInput.addEventListener('change', syncVoucherToDate);
    }
    if (agencyInput) {
      agencyInput.addEventListener('change', function () {
        populatePositionOptions('');
        populateEmployeeOptions('');
      });
    }
    if (buildingInput) {
      buildingInput.addEventListener('change', function () {
        populatePositionOptions('');
      });
    }

    populateEmployeeOptions(employeeInput ? employeeInput.value : '');
    updateReportSummary(reportBuilder.querySelector('.analytics-report-option-input[name="report_key"]:checked') || reportRadios[0]);
  }());
</script>
