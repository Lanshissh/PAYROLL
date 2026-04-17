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
  'operator_approved' => '#22c55e',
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
    grid-template-columns:minmax(0, 1.55fr) minmax(320px, 1fr);
    gap:16px;
    align-items:start;
  }

  .analytics-dashboard-main,
  .analytics-dashboard-side{
    display:flex;
    flex-direction:column;
    gap:16px;
  }

  .analytics-grid-primary .analytics-panel-month{
    grid-column:span 7;
    grid-row:span 2;
    align-self:start;
  }

  .analytics-grid-primary .analytics-panel-breakdown,
  .analytics-grid-primary .analytics-panel-status{
    grid-column:span 5;
  }

  .analytics-grid-secondary .analytics-panel-table{
    grid-column:span 8;
    grid-row:span 2;
  }

  .analytics-grid-secondary .analytics-panel-agency,
  .analytics-grid-secondary .analytics-panel-position{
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
      grid-template-columns:minmax(0, 1.35fr) minmax(0, 1fr);
    }

    .analytics-intro-panel,
    .analytics-grid-primary .analytics-panel-month,
    .analytics-grid-secondary .analytics-panel-table{
      grid-column:span 6;
      grid-row:auto;
    }

    .analytics-scope-panel,
    .analytics-grid-primary .analytics-panel-breakdown,
    .analytics-grid-primary .analytics-panel-status,
    .analytics-grid-secondary .analytics-panel-agency,
    .analytics-grid-secondary .analytics-panel-position{
      grid-column:span 3;
    }

    .analytics-scope-panel{
      grid-column:span 6;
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
    .analytics-scope-panel,
    .analytics-grid-primary .analytics-panel-month,
    .analytics-grid-primary .analytics-panel-breakdown,
    .analytics-grid-primary .analytics-panel-status,
    .analytics-grid-secondary .analytics-panel-table,
    .analytics-grid-secondary .analytics-panel-agency,
    .analytics-grid-secondary .analytics-panel-position{
      grid-column:span 2;
      grid-row:auto;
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
    .analytics-scope-grid{
      grid-template-columns:1fr;
    }

    .analytics-intro-panel,
    .analytics-scope-panel,
    .analytics-kpi,
    .analytics-kpi-wide,
    .analytics-grid-primary .analytics-panel-month,
    .analytics-grid-primary .analytics-panel-breakdown,
    .analytics-grid-primary .analytics-panel-status,
    .analytics-grid-secondary .analytics-panel-table,
    .analytics-grid-secondary .analytics-panel-agency,
    .analytics-grid-secondary .analytics-panel-position{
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
