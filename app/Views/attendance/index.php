<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\View;

$isAdminAttendanceReadOnly = is_role('admin');
$canSyncAttendance = is_role('admin', 'operation', 'bu_head', 'security_head', 'agency');
$attendanceRealtimeSyncEnabled = filter_var(
  $_ENV['ATTENDANCE_REALTIME_SYNC_ENABLED'] ?? '1',
  FILTER_VALIDATE_BOOLEAN
);
$canGenerateAttendance = !$isAdminAttendanceReadOnly && is_role('operation', 'agency');

// Safe defaults for templates / static analysis
$agencyId = $agencyId ?? null;
$agencies = $agencies ?? [];
$from = $from ?? ($_GET['from'] ?? '');
$to = $to ?? ($_GET['to'] ?? '');
$attendanceBuildingOptions = $attendanceBuildingOptions ?? [];
$attendanceSchedules = $attendanceSchedules ?? [];
$biometricsDevices = $biometricsDevices ?? [];
$employeeOptions = is_array($employeeOptions ?? null) ? $employeeOptions : [];
$selectedEmployeeId = max(0, (int)($selectedEmployeeId ?? $_GET['employee_id'] ?? 0));
$selectedBiometricDeviceId = max(0, (int)($_GET['biometric_device_id'] ?? 0));
$logs = $logs ?? [];
$timesheets = $timesheets ?? [];
$attendanceApproval = $attendanceApproval ?? null;
$attendanceWorkflowStage = $attendanceWorkflowStage ?? 'draft';
$attendanceWorkflowLabel = $attendanceWorkflowLabel ?? 'Draft';
$attendanceBuildingOptions = $attendanceBuildingOptions ?? [];
$scheduleSummary = $scheduleSummary ?? ['total_rows' => 0, 'total_employees' => 0];
$attendanceSummary = $attendanceSummary ?? ['rows_count' => 0, 'employees_count' => 0, 'total_minutes_worked' => 0, 'total_minutes_late' => 0, 'total_minutes_ut' => 0, 'total_minutes_ot' => 0, 'total_minutes_nd' => 0];
$agencyCategory = 'housekeeping';

// Ensure common template variables exist to satisfy static analyzers
$agencyId = $agencyId ?? null;
$agencies = $agencies ?? [];
$from = $from ?? '';
$to = $to ?? '';
if ($agencyId) {
  foreach ($agencies as $a) {
    if ((int)($a['id'] ?? 0) === (int)$agencyId) {
      $agencyCategory = strtolower(trim((string)($a['category'] ?? 'housekeeping')));
      break;
    }
  }
}
$isHousekeepingAttendance = $agencyCategory === 'housekeeping';
$isSecurityAttendance = $agencyCategory === 'security';
$canSubmitAttendance = is_role('agency');
$canOperationApproveAttendance = is_role('operation') && $isHousekeepingAttendance;
$canSecurityHeadFinalApproveAttendance = is_role('security_head') && $isSecurityAttendance;

$agencies = $agencies ?? [];
$agencyId = $agencyId ?? null;
$attendanceApproval = $attendanceApproval ?? null;
$attendanceWorkflowStage = $attendanceWorkflowStage ?? 'draft';
$attendanceWorkflowLabel = $attendanceWorkflowLabel ?? 'Draft';
$attendanceBuildingOptions = $attendanceBuildingOptions ?? [];
$selectedBuildingId = (int)($selectedBuildingId ?? 0);
$selectedBuildingName = trim((string)($selectedBuildingName ?? ''));
$timesheets = $timesheets ?? [];
$scheduleSummary = $scheduleSummary ?? [
  'total_rows' => 0,
  'total_employees' => 0,
];
$attendanceSummary = $attendanceSummary ?? [
  'rows_count' => 0,
  'employees_count' => 0,
  'total_minutes_worked' => 0,
  'total_minutes_late' => 0,
  'total_minutes_ut' => 0,
  'total_minutes_ot' => 0,
  'total_minutes_nd' => 0,
];
$useTwoStepWorkflow = (bool)($attendanceUsesTwoStepWorkflow ?? false);

$canSubmitNow = $canSubmitNow ??
(
  $canSubmitAttendance &&
  !empty($agencyId) &&
  $attendanceWorkflowStage === 'draft' &&
  (
    (int)($attendanceSummary['rows_count'] ?? 0) > 0 ||
    (int)($scheduleSummary['total_rows'] ?? 0) > 0
  )
);

$canApproveNow = $canApproveNow ??
(
  $canOperationApproveAttendance &&
  !empty($agencyId) &&
  $selectedBuildingId > 0 &&
  $attendanceWorkflowStage === 'agency_submitted'
);

$canFinalApproveNow = $canFinalApproveNow ??
(
  $canSecurityHeadFinalApproveAttendance &&
  !empty($agencyId) &&
  $selectedBuildingId > 0 &&
  $attendanceWorkflowStage === 'agency_submitted'
);

$canRejectNow = $canRejectNow ??
(
  !empty($agencyId) &&
  $selectedBuildingId > 0 &&
  $attendanceWorkflowStage === 'agency_submitted' &&
  ($canOperationApproveAttendance || $canSecurityHeadFinalApproveAttendance)
);

$workflowSteps = $workflowSteps ?? ($useTwoStepWorkflow
  ? [
      [
        'key' => 'draft',
        'label' => 'Draft / Generated',
        'time' => $attendanceApproval['generated_at'] ?? null,
      ],
      [
        'key' => 'agency_submitted',
        'label' => 'Submitted by Agency',
        'time' => $attendanceApproval['submitted_at'] ?? null,
      ],
      [
        'key' => 'operation_approved',
        'label' => 'Approved by BU Operation',
        'time' => $attendanceApproval['operation_approved_at'] ?? null,
      ],
      [
        'key' => 'bu_head_approved',
        'label' => 'Approved Schedule Period / Ready for Billing',
        'time' => $attendanceApproval['bu_head_approved_at'] ?? null,
      ],
    ]
  : [
      [
        'key' => 'draft',
        'label' => 'Draft / Generated',
        'time' => $attendanceApproval['generated_at'] ?? null,
      ],
      [
        'key' => 'agency_submitted',
        'label' => 'Submitted by Agency',
        'time' => $attendanceApproval['submitted_at'] ?? null,
      ],
      [
        'key' => 'bu_head_approved',
        'label' => 'Approved / Ready for Billing',
        'time' => $attendanceApproval['bu_head_approved_at'] ?? null,
      ],
    ]);

$stageOrder = $stageOrder ?? ($useTwoStepWorkflow
  ? [
      'draft' => 1,
      'agency_submitted' => 2,
      'operation_approved' => 3,
      'bu_head_approved' => 4,
    ]
  : [
      'draft' => 1,
      'agency_submitted' => 2,
      'bu_head_approved' => 3,
    ]);

$currentStageRank = $currentStageRank ?? ($stageOrder[$attendanceWorkflowStage] ?? 1);

$fmtHours = $fmtHours ?? static function (int $minutes): string {
  return number_format($minutes / 60, 2);
};

$fmtDate = $fmtDate ?? static function (?string $date): string {
  if (!$date) {
    return '-';
  }
  $ts = strtotime($date);
  return $ts ? date('M d, Y', $ts) : $date;
};

$fmtDateTime = $fmtDateTime ?? static function (?string $value): string {
  if (!$value) {
    return '-';
  }
  $ts = strtotime($value);
  return $ts ? date('M d, Y h:i A', $ts) : $value;
};

$fmtTime = $fmtTime ?? static function (?string $value): string {
  if (!$value) {
    return '-';
  }
  $ts = strtotime($value);
  return $ts ? date('h:i A', $ts) : $value;
};

$selectedAgencyName = $selectedAgencyName ?? '-';
if ($selectedAgencyName === '-') {
  foreach ($agencies as $a) {
    if ((string)$agencyId === (string)$a['id']) {
      $selectedAgencyName = $a['name'] . (!empty($a['building_name']) ? ' (' . $a['building_name'] . ')' : '');
      break;
    }
  }
}

$periodLabel = $periodLabel ?? (
  trim((string)$from) !== '' && trim((string)$to) !== ''
  ? date('M d, Y', strtotime($from)) . ' to ' . date('M d, Y', strtotime($to))
  : 'No period selected'
);
$openAttendanceSheetModal =
  (string)($_GET['view_sheet'] ?? '') === '1' ||
  (string)($_GET['view_schedule'] ?? '') === '1' ||
  (string)($_GET['view_attendance'] ?? '') === '1';

$attendancePartialData = [
  'agencyId' => $agencyId,
  'attendanceApproval' => $attendanceApproval ?? null,
  'attendanceSchedules' => $attendanceSchedules ?? [],
  'attendanceBuildingOptions' => $attendanceBuildingOptions,
  'attendanceSummary' => $attendanceSummary,
  'attendanceWorkflowLabel' => $attendanceWorkflowLabel,
  'canApproveNow' => $canApproveNow,
  'canFinalApproveNow' => $canFinalApproveNow,
  'canRejectNow' => $canRejectNow,
  'canSubmitNow' => $canSubmitNow,
  'currentStageRank' => $currentStageRank,
  'fmtDate' => $fmtDate,
  'fmtDateTime' => $fmtDateTime,
  'fmtHours' => $fmtHours,
  'from' => $from,
  'logs' => $logs ?? [],
  'periodLabel' => $periodLabel,
  'pendingAttendanceApprovals' => $pendingAttendanceApprovals ?? [],
  'scheduleSummary' => $scheduleSummary,
  'selectedAgencyName' => $selectedAgencyName,
  'selectedBuildingId' => $selectedBuildingId,
  'selectedBuildingName' => $selectedBuildingName,
  'selectedEmployeeId' => $selectedEmployeeId,
  'stageOrder' => $stageOrder,
  'timesheets' => $timesheets ?? [],
  'to' => $to,
  'workflowSteps' => $workflowSteps,
];
?>

<style>
  .attendance-page{
    display:grid;
    gap:14px;
  }

  .attendance-hero{
    display:grid;
    grid-template-columns:1.4fr .9fr;
    gap:14px;
  }

  .attendance-process-grid{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:10px;
  }

  .attendance-process-step{
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
  }

  .attendance-process-step.is-final{
    background:#ecfdf5;
    border-color:#86efac;
  }

  .attendance-process-step-num{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:28px;
    height:28px;
    border-radius:999px;
    background:#e2e8f0;
    color:#0f172a;
    font-size:12px;
    font-weight:800;
    margin-bottom:10px;
  }

  .attendance-process-step.is-final .attendance-process-step-num{
    background:#bbf7d0;
  }

  .attendance-kicker{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:6px 10px;
    border-radius:999px;
    background:#eff6ff;
    color:#1d4ed8;
    border:1px solid #dbeafe;
    font-size:12px;
    font-weight:800;
    margin-bottom:10px;
  }

  .attendance-summary-grid{
    display:grid;
    grid-template-columns:repeat(3, minmax(0,1fr));
    gap:10px;
  }

  .attendance-mini-stat{
    padding:12px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
  }

  .attendance-mini-stat-value{
    font-size:20px;
    font-weight:800;
    color:#0f172a;
    margin-top:4px;
  }

  .attendance-live-meta{
    margin-top:12px;
    color:#64748b;
  }

  .attendance-section-title{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:14px;
    margin-bottom:10px;
  }

  .attendance-approval-dashboard-grid{
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:12px;
  }

  .attendance-approval-dashboard-card{
    display:grid;
    gap:12px;
    min-height:190px;
    padding:16px;
    border:1px solid #dbe5f2;
    border-radius:16px;
    background:linear-gradient(135deg, #f8fbff 0%, #eff6ff 100%);
    color:#0f172a;
    text-decoration:none;
    box-shadow:0 12px 26px rgba(15, 23, 42, .06);
    transition:transform .15s ease, border-color .15s ease, box-shadow .15s ease;
  }

  .attendance-approval-dashboard-card:hover{
    border-color:#93c5fd;
    box-shadow:0 18px 36px rgba(59, 130, 246, .12);
    transform:translateY(-1px);
  }

  .attendance-approval-dashboard-card h3{
    margin:4px 0;
    font-size:18px;
  }

  .attendance-approval-dashboard-kicker{
    display:inline-flex;
    width:max-content;
    padding:5px 10px;
    border-radius:999px;
    background:#dcfce7;
    color:#166534;
    font-size:11px;
    font-weight:900;
    text-transform:uppercase;
  }

  .attendance-approval-dashboard-meta{
    display:grid;
    gap:4px;
    color:#475569;
    font-size:13px;
    line-height:1.45;
  }

  .attendance-approval-dashboard-open{
    width:max-content;
    align-self:end;
  }

  .attendance-approval-empty{
    padding:16px;
    border:1px dashed #cbd5e1;
    border-radius:14px;
    background:#f8fafc;
    color:#64748b;
  }

  .attendance-guide{
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
    margin-bottom:12px;
  }

  .attendance-guide-grid{
    display:grid;
    gap:8px;
  }

  .attendance-tip-box{
    margin-top:12px;
    padding:12px 14px;
    border:1px solid #fde68a;
    border-radius:14px;
    background:#fffbeb;
  }

  .attendance-period-bar{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    padding:12px 14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
    flex-wrap:wrap;
  }

  .attendance-metric-grid{
    display:grid;
    grid-template-columns:repeat(6, minmax(0,1fr));
    gap:12px;
  }

  .attendance-metric-card{
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#fff;
  }

  .attendance-metric-card strong{
    display:block;
    font-size:24px;
    line-height:1.1;
    margin-top:6px;
    color:#0f172a;
  }

  .attendance-filter-modal .modal{
    max-width:520px;
    border-radius:20px;
  }

  .attendance-submit-modal .modal{
    max-width:560px;
    border-radius:20px;
  }

  .attendance-review-modal .modal{
    max-width:560px;
    border-radius:20px;
  }

  .attendance-sheet-modal .modal{
    width:100%;
    max-width:none;
    border-radius:20px;
  }

  .attendance-sheet-modal{
    padding:10px;
  }

  .attendance-sheet-modal .modal-body{
    padding:16px;
  }

  .attendance-help-fab{
    position:fixed;
    right:24px;
    bottom:24px;
    z-index:21000;
    width:52px;
    height:52px;
    border-radius:999px;
    border:1px solid #bfdbfe;
    background:#2563eb;
    color:#fff;
    display:grid;
    place-items:center;
    font-size:24px;
    line-height:1;
    font-weight:900;
    box-shadow:0 18px 34px rgba(37,99,235,.28);
    cursor:pointer;
    transition:transform .16s ease, box-shadow .16s ease, background .16s ease;
  }

  .attendance-help-fab:hover,
  .attendance-help-fab:focus-visible{
    transform:translateY(-2px);
    box-shadow:0 22px 42px rgba(37,99,235,.34);
    background:#1d4ed8;
    outline:none;
  }

  .attendance-workflow-help-modal .modal{
    max-width:900px;
    border-radius:20px;
  }

  .attendance-workflow-help-modal .modal-header{
    align-items:flex-start;
    padding:20px 22px;
  }

  .attendance-workflow-help-modal .modal-title{
    font-size:22px;
    font-weight:900;
  }

  .attendance-workflow-help-modal .modal-body{
    padding:20px 22px 22px;
    background:linear-gradient(180deg, #fff, #f8fafc);
  }

  .attendance-modal-section{
    display:grid;
    gap:12px;
  }

  .attendance-modal-section + .attendance-modal-section{
    margin-top:24px;
    padding-top:22px;
    border-top:1px solid var(--line);
  }

  .attendance-submit-form{
    display:grid;
    gap:14px;
  }

  .attendance-submit-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
  }

  .attendance-filter-form{
    display:grid;
    gap:14px;
  }

  .attendance-filter-dates{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
  }

  .attendance-filter-actions{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
  }

  .attendance-sheet-wrap{
    display:grid;
    gap:18px;
  }

  .attendance-sheet-legend{
    display:flex;
    align-items:center;
    gap:8px;
    flex-wrap:wrap;
    margin:0 0 14px;
    padding:10px 12px;
    border:1px solid var(--line);
    border-radius:12px;
    background:#f8fafc;
  }

  .attendance-sheet-legend-title{
    margin-right:2px;
    color:#334155;
    font-size:12px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.04em;
  }

  .attendance-sheet-legend-item,
  .attendance-row-indicator{
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:4px 8px;
    border:1px solid;
    border-radius:999px;
    font-size:11px;
    line-height:1.2;
    font-weight:800;
  }

  .attendance-sheet-legend-item i{
    width:8px;
    height:8px;
    border-radius:999px;
    background:currentColor;
  }

  .attendance-sheet-legend-item.danger,
  .attendance-row-indicator.danger{
    border-color:#fecaca;
    background:#fef2f2;
    color:#b91c1c;
  }

  .attendance-sheet-legend-item.success,
  .attendance-row-indicator.success{
    border-color:#bbf7d0;
    background:#ecfdf5;
    color:#166534;
  }

  .attendance-sheet-legend-item.pending,
  .attendance-row-indicator.pending{
    border-color:#fed7aa;
    background:#fff7ed;
    color:#c2410c;
  }

  .attendance-row-indicator.info{
    border-color:#bfdbfe;
    background:#eff6ff;
    color:#1d4ed8;
  }

  .attendance-employee-block{
    border:1px solid var(--line);
    border-radius:8px;
    overflow:hidden;
    background:#fff;
  }

  .attendance-employee-title{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    padding:10px 12px;
    border-bottom:1px solid var(--line);
    background:#f8fafc;
    font-weight:800;
  }

  .attendance-employee-sheet-scroll{
    overflow:auto;
  }

  .attendance-employee-sheet-table{
    width:100%;
    border-collapse:collapse;
    min-width:1280px;
    table-layout:fixed;
  }

  .attendance-employee-sheet-table th,
  .attendance-employee-sheet-table td{
    border-right:1px solid #d9dee7;
    border-bottom:1px solid #d9dee7;
    padding:6px 8px;
    height:52px;
    font-size:24px;
    line-height:1.1;
    font-weight:400;
    color:#000;
    background:#fff;
  }

  .attendance-employee-sheet-table th:last-child,
  .attendance-employee-sheet-table td:last-child{
    border-right:0;
  }

  .attendance-employee-sheet-table thead tr:nth-child(2) th:last-child{
    border-right:1px solid #d9dee7;
  }

  .attendance-employee-sheet-table tbody tr:last-child td{
    border-bottom:0;
  }

  .attendance-employee-sheet-table th:first-child,
  .attendance-employee-sheet-table td:first-child{
    width:230px;
    text-align:left;
  }

  .attendance-employee-sheet-table th:not(:first-child),
  .attendance-employee-sheet-table td:not(:first-child){
    width:118px;
    text-align:center;
  }

  .attendance-employee-sheet-table th{
    text-align:left;
    height:44px;
    font-size:13px;
    line-height:1.2;
    font-weight:800;
    letter-spacing:.03em;
    color:#334155;
    background:#f8fafc;
  }

  .attendance-employee-sheet-table .attendance-schedule-cell{
    width:290px;
    min-width:290px;
    text-align:left;
    white-space:normal;
    font-size:13px;
    line-height:1.5;
  }

  .attendance-employee-sheet-table tr.is-rest-day td{
    background:#fafafa;
  }

  .attendance-employee-date{
    white-space:nowrap;
  }

  .attendance-row-indicators{
    display:flex;
    gap:4px;
    flex-wrap:wrap;
    margin-top:5px;
  }

  .attendance-row-indicator{
    padding:3px 7px;
    font-size:10px;
  }

  .attendance-employee-time{
    white-space:nowrap;
  }

  .attendance-employee-sheet-table td.attendance-employee-time.is-attendance-alert{
    border-color:#fecaca;
    background:#fef2f2;
    color:#b91c1c;
    font-weight:800;
  }

  .attendance-employee-sheet-table td.attendance-employee-time.is-missing-out{
    border-color:#fecaca;
    background:#fef2f2;
    color:#b91c1c;
    font-size:11px;
    font-weight:900;
    letter-spacing:.02em;
  }

  .attendance-employee-sheet-table td.attendance-employee-time.is-overtime-approved{
    border-color:#bbf7d0;
    background:#ecfdf5;
    color:#166534;
    font-weight:800;
  }

  .attendance-employee-sheet-table td.attendance-employee-time.is-overtime-pending{
    border-color:#fed7aa;
    background:#fff7ed;
    color:#c2410c;
    font-weight:800;
  }

  .attendance-day-cell{
    min-height:104px;
    display:grid;
    gap:6px;
    align-content:start;
  }

  .attendance-day-cell.is-outside{
    color:#94a3b8;
    background:#f8fafc;
  }

  .attendance-day-status{
    display:inline-flex;
    align-items:center;
    width:max-content;
    max-width:100%;
    padding:4px 8px;
    border-radius:999px;
    font-size:12px;
    font-weight:800;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#1d4ed8;
  }

  .attendance-day-status.off{
    border-color:#ddd6fe;
    background:#f5f3ff;
    color:#6d28d9;
  }

  .attendance-day-status.warn{
    border-color:#fde68a;
    background:#fffbeb;
    color:#92400e;
  }

  .attendance-day-status.bad{
    border-color:#fecaca;
    background:#fef2f2;
    color:#b91c1c;
  }

  .attendance-day-times,
  .attendance-day-metrics{
    font-size:12px;
    color:#475569;
    line-height:1.35;
  }

  .attendance-empty{
    padding:22px 16px;
    text-align:center;
    border:1px dashed var(--line);
    border-radius:14px;
    background:#fafafa;
  }

  .attendance-log-wrap{
    border:1px solid var(--line);
    border-radius:14px;
    overflow:auto;
    background:#ffffff;
    box-shadow:none;
  }

  .timekeeping-table-wrap{
    border:1px solid var(--line);
    border-radius:14px;
    overflow:auto;
    background:#ffffff;
    box-shadow:none;
  }

  .time-badge{
    display:inline-flex;
    align-items:center;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:800;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#1d4ed8;
  }

  .metric-badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:52px;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:800;
    border:1px solid #e5e7eb;
    background:#f8fafc;
    color:#0f172a;
  }

  .metric-badge.warn{
    border-color:#fde68a;
    background:#fffbeb;
    color:#92400e;
  }

  .metric-badge.success{
    border-color:#bbf7d0;
    background:#ecfdf5;
    color:#166534;
  }

  .metric-badge.muted{
    border-color:#e5e7eb;
    background:#f8fafc;
    color:#64748b;
  }

  .holiday-badge{
    display:inline-flex;
    align-items:center;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:800;
    border:1px solid #fecaca;
    background:#fef2f2;
    color:#b91c1c;
  }

  .restday-badge{
    display:inline-flex;
    align-items:center;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:800;
    border:1px solid #ddd6fe;
    background:#f5f3ff;
    color:#6d28d9;
  }

  html[data-theme="dark"] .attendance-filter-modal .modal,
  html[data-theme="dark"] .attendance-submit-modal .modal,
  html[data-theme="dark"] .attendance-review-modal .modal,
  html[data-theme="dark"] .attendance-sheet-modal .modal,
  html[data-theme="dark"] .attendance-workflow-help-modal .modal,
  html[data-theme="dark"] .attendance-workflow-help-modal .modal-body,
  html[data-theme="dark"] .attendance-approval-empty,
  html[data-theme="dark"] .attendance-guide,
  html[data-theme="dark"] .attendance-process-step,
  html[data-theme="dark"] .attendance-period-bar,
  html[data-theme="dark"] .attendance-mini-stat,
  html[data-theme="dark"] .attendance-metric-card,
  html[data-theme="dark"] .attendance-empty,
  html[data-theme="dark"] .attendance-employee-block,
  html[data-theme="dark"] .attendance-log-wrap,
  html[data-theme="dark"] .timekeeping-table-wrap{
    border-color:#2b3546 !important;
    background:#141b26 !important;
    color:#e8edf5 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .attendance-section-title h2,
  html[data-theme="dark"] .attendance-workflow-help-modal :is(h2,h3),
  html[data-theme="dark"] .attendance-guide > div:first-child,
  html[data-theme="dark"] .attendance-period-bar div[style*="font-weight"],
  html[data-theme="dark"] .attendance-empty div[style*="font-weight"],
  html[data-theme="dark"] .attendance-approval-dashboard-card h3,
  html[data-theme="dark"] .attendance-mini-stat-value,
  html[data-theme="dark"] .attendance-metric-card strong{
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .attendance-guide .small,
  html[data-theme="dark"] .attendance-workflow-help-modal .small,
  html[data-theme="dark"] .attendance-live-meta,
  html[data-theme="dark"] .attendance-approval-dashboard-meta,
  html[data-theme="dark"] .attendance-period-bar .small,
  html[data-theme="dark"] .attendance-empty .small,
  html[data-theme="dark"] .attendance-day-times,
  html[data-theme="dark"] .attendance-day-metrics{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .attendance-employee-title,
  html[data-theme="dark"] .attendance-sheet-legend,
  html[data-theme="dark"] .attendance-day-cell.is-outside{
    border-color:#2b3546 !important;
    background:#121824 !important;
  }

  html[data-theme="dark"] .attendance-approval-dashboard-card{
    border-color:#334155 !important;
    background:linear-gradient(135deg, #182230 0%, #111827 100%) !important;
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .attendance-employee-sheet-table th,
  html[data-theme="dark"] .attendance-employee-sheet-table td{
    border-color:#2b3546 !important;
    background:#141b26 !important;
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .attendance-employee-sheet-table tr.is-rest-day td{
    background:#121824 !important;
  }

  html[data-theme="dark"] .attendance-employee-sheet-table td.attendance-employee-time.is-attendance-alert{
    border-color:rgba(248,113,113,.34) !important;
    background:rgba(248,113,113,.12) !important;
    color:#fca5a5 !important;
  }

  html[data-theme="dark"] .attendance-employee-sheet-table td.attendance-employee-time.is-missing-out{
    border-color:rgba(248,113,113,.34) !important;
    background:rgba(248,113,113,.12) !important;
    color:#fca5a5 !important;
  }

  html[data-theme="dark"] .attendance-employee-sheet-table td.attendance-employee-time.is-overtime-approved{
    border-color:rgba(74,222,128,.34) !important;
    background:rgba(74,222,128,.14) !important;
    color:#86efac !important;
  }

  html[data-theme="dark"] .attendance-employee-sheet-table td.attendance-employee-time.is-overtime-pending{
    border-color:rgba(251,146,60,.34) !important;
    background:rgba(251,146,60,.14) !important;
    color:#fdba74 !important;
  }

  html[data-theme="dark"] .attendance-kicker,
  html[data-theme="dark"] .time-badge{
    border-color:rgba(93,183,255,.34) !important;
    background:rgba(93,183,255,.14) !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .metric-badge,
  html[data-theme="dark"] .metric-badge.muted{
    border-color:#2b3546 !important;
    background:#121824 !important;
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .attendance-tip-box,
  html[data-theme="dark"] .metric-badge.warn{
    border-color:rgba(251,191,36,.34) !important;
    background:rgba(251,191,36,.12) !important;
    color:#fde68a !important;
  }

  html[data-theme="dark"] .metric-badge.success{
    border-color:rgba(74,222,128,.34) !important;
    background:rgba(74,222,128,.14) !important;
    color:#86efac !important;
  }

  html[data-theme="dark"] .holiday-badge{
    border-color:rgba(248,113,113,.34) !important;
    background:rgba(248,113,113,.12) !important;
    color:#fca5a5 !important;
  }

  html[data-theme="dark"] .restday-badge{
    border-color:rgba(167,139,250,.34) !important;
    background:rgba(167,139,250,.14) !important;
    color:#c4b5fd !important;
  }

  @media (max-width: 1100px){
    .attendance-hero{
      grid-template-columns:1fr;
    }

    .attendance-approval-dashboard-grid,
    .attendance-process-grid{
      grid-template-columns:repeat(2, minmax(0, 1fr));
    }

    .attendance-summary-grid{
      grid-template-columns:1fr;
    }

    .attendance-metric-grid{
      grid-template-columns:repeat(3, minmax(0,1fr));
    }
  }

  @media (max-width: 700px){
    .attendance-approval-dashboard-grid,
    .attendance-process-grid,
    .attendance-metric-grid{
      grid-template-columns:1fr;
    }

    .attendance-section-title,
    .attendance-period-bar{
      flex-direction:column;
      align-items:flex-start;
    }

    .attendance-filter-dates,
    .attendance-submit-grid{
      grid-template-columns:1fr;
    }
  }
</style>

<div
  class="attendance-page"
  id="attendance-page"
  data-live-url="<?= e(Response::url('/attendance/live')) ?>"
  data-live-interval="30000"
  data-auto-sync-url="<?= e($canSyncAttendance && $attendanceRealtimeSyncEnabled ? Response::url('/attendance/auto-sync') : '') ?>"
  data-csrf="<?= e(CSRF::token()) ?>"
  data-from="<?= e((string)$from) ?>"
  data-to="<?= e((string)$to) ?>"
  data-agency-id="<?= e((string)$agencyId) ?>"
  data-building-id="<?= e((string)$selectedBuildingId) ?>"
  data-employee-id="<?= e((string)$selectedEmployeeId) ?>"
>
  <div class="modal-overlay attendance-filter-modal" id="attendanceFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="attendanceFilterTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="attendanceFilterTitle">Filter Attendance</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Choose the attendance period to review.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
      </div>

      <form method="get" action="<?= e(Response::url('/attendance')) ?>" class="attendance-filter-form">
        <div class="modal-body">
          <?php if (is_role('agency')): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            <div class="small" style="margin-bottom:12px;">
              Agency:
              <b><?= e($selectedAgencyName) ?></b>
            </div>
          <?php else: ?>
            <div style="margin-bottom:12px;">
              <label>Agency</label>
              <select class="input" name="agency_id" id="attendance_filter_agency_id">
                <option value="">-- select --</option>
                <?php foreach ($agencies as $a): ?>
                  <option value="<?= e((string)$a['id']) ?>" <?= (string)$agencyId === (string)$a['id'] ? 'selected' : '' ?>>
                    <?= e($a['name']) ?><?= !empty($a['building_name']) ? ' (' . e($a['building_name']) . ')' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="attendance-filter-dates">
            <div>
              <label>From</label>
              <input class="input" type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div>
              <label>To</label>
              <input class="input" type="date" name="to" value="<?= e($to) ?>">
            </div>
          </div>

          <div style="margin-top:12px;">
            <label>Employee Name</label>
            <select class="input" name="employee_id" id="attendance_employee_id">
              <option value="">All employees</option>
              <?php foreach ($employeeOptions as $employeeOption): ?>
                <?php
                  $employeeOption = is_array($employeeOption) ? $employeeOption : [];
                  $employeeOptionId = (int)($employeeOption['id'] ?? 0);
                  $employeeOptionAgencyId = (int)($employeeOption['agency_id'] ?? 0);
                  $employeeOptionName = trim(
                    (string)($employeeOption['last_name'] ?? '')
                    . ', '
                    . (string)($employeeOption['first_name'] ?? '')
                  );
                  $employeeOptionNumber = trim((string)($employeeOption['employee_no'] ?? ''));
                  $employeeOptionLabel = ($employeeOptionNumber !== '' ? $employeeOptionNumber . ' - ' : '') . $employeeOptionName;
                ?>
                <option
                  value="<?= e((string)$employeeOptionId) ?>"
                  data-agency-id="<?= e((string)$employeeOptionAgencyId) ?>"
                  <?= $selectedEmployeeId === $employeeOptionId ? 'selected' : '' ?>
                >
                  <?= e($employeeOptionLabel) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <?php if ($canSyncAttendance): ?>
            <div style="margin-top:12px;">
              <label>Saved Biometrics Device</label>
              <select class="input" name="biometric_device_id" id="attendance_biometric_device_id">
                <option value="">-- select device --</option>
                <?php foreach ($biometricsDevices as $device): ?>
                  <option
                    value="<?= e((string)($device['id'] ?? '')) ?>"
                    <?= (string)$selectedBiometricDeviceId === (string)($device['id'] ?? '') ? 'selected' : '' ?>
                  >
                    <?= e((string)($device['device_name'] ?? '')) ?>
                    <?= !empty($device['building_name']) ? ' - ' . e((string)$device['building_name']) : '' ?>
                    <?= !empty($device['ip_address']) ? ' (' . e((string)$device['ip_address']) . ')' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>
        </div>

        <div class="modal-actions attendance-filter-actions">
          <button class="btn primary" type="submit">Apply Filter</button>
          <a class="btn" href="<?= e(Response::url('/attendance')) ?>">Clear</a>
        </div>
      </form>
    </div>
  </div>

  <div class="modal-overlay attendance-submit-modal" id="attendanceSubmitModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="attendanceSubmitTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="attendanceSubmitTitle">Submit Attendance</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Review the attendance sheet before submitting it for approval.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close submit attendance">&times;</button>
      </div>

      <form method="post" action="<?= e(Response::url('/attendance/submit')) ?>" class="attendance-submit-form" id="attendanceSubmitForm">
        <div class="modal-body">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="return_to" value="attendance">
          <?php
            $currentSubmitBuildingOptions = !empty($agencyId) ? ($attendanceBuildingOptions[(int)$agencyId] ?? []) : [];
            $defaultSubmitBuildingId = $selectedBuildingId > 0
              ? $selectedBuildingId
              : (count($currentSubmitBuildingOptions) === 1 ? (int)($currentSubmitBuildingOptions[0]['id'] ?? 0) : 0);
          ?>

          <?php if (is_role('agency')): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            <label>Building</label>
            <select class="input" name="building_id" id="attendance_submit_building_id" required>
              <option value="">-- select building --</option>
              <?php foreach ($currentSubmitBuildingOptions as $buildingOption): ?>
                <option
                  value="<?= e((string)($buildingOption['id'] ?? '')) ?>"
                  <?= (string)$defaultSubmitBuildingId === (string)($buildingOption['id'] ?? '') ? 'selected' : '' ?>
                >
                  <?= e((string)($buildingOption['name'] ?? 'Building')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <label>Agency</label>
            <select class="input" name="agency_id" id="attendance_submit_agency_id" required>
              <option value="">-- select agency --</option>
              <?php foreach ($agencies as $a): ?>
                <option value="<?= e((string)$a['id']) ?>" <?= (string)$agencyId === (string)$a['id'] ? 'selected' : '' ?>>
                  <?= e((string)($a['name'] ?? 'Agency')) ?><?= !empty($a['building_name']) ? ' (' . e((string)$a['building_name']) . ')' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>

            <div style="margin-top:14px;">
              <label>Building</label>
              <select class="input" name="building_id" id="attendance_submit_building_id" required>
                <option value="">-- select building --</option>
                <?php foreach ($currentSubmitBuildingOptions as $buildingOption): ?>
                  <option
                    value="<?= e((string)($buildingOption['id'] ?? '')) ?>"
                    <?= (string)$defaultSubmitBuildingId === (string)($buildingOption['id'] ?? '') ? 'selected' : '' ?>
                  >
                    <?= e((string)($buildingOption['name'] ?? 'Building')) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="attendance-submit-grid" style="margin-top:14px;">
            <div>
              <label>From</label>
              <input class="input" type="date" name="from" value="<?= e($from) ?>" required>
            </div>
            <div>
              <label>To</label>
              <input class="input" type="date" name="to" value="<?= e($to) ?>" required>
            </div>
          </div>
        </div>

        <div class="modal-actions attendance-filter-actions">
          <button class="btn" type="button" id="attendanceSubmitViewBtn">View Attendance &amp; Schedule</button>
          <button class="btn primary" type="submit">Submit Attendance</button>
        </div>
      </form>
    </div>
  </div>

  <div class="modal-overlay attendance-review-modal" id="attendanceReviewRemarksModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="attendanceReviewRemarksTitle" data-modal-static="true">
    <div class="modal" tabindex="-1">
      <form method="post" id="attendanceReviewRemarksForm">
        <div class="modal-header">
          <div>
            <h3 class="modal-title" id="attendanceReviewRemarksTitle">Attendance Remarks</h3>
            <div class="small" id="attendanceReviewRemarksSubtitle" style="margin-top:4px; opacity:.8;">Add remarks before continuing.</div>
          </div>
          <button class="modal-close" type="button" data-close-modal aria-label="Close attendance remarks">&times;</button>
        </div>

        <div class="modal-body">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="agency_id" id="attendanceReviewRemarksAgencyId">
          <input type="hidden" name="building_id" id="attendanceReviewRemarksBuildingId">
          <input type="hidden" name="from" id="attendanceReviewRemarksFrom">
          <input type="hidden" name="to" id="attendanceReviewRemarksTo">
          <input type="hidden" name="return_to" value="attendance">

          <label for="attendanceReviewRemarksText">Remarks</label>
          <textarea class="input" name="remarks" id="attendanceReviewRemarksText" rows="5" placeholder="Add remarks, minimum 5 words." required autofocus></textarea>
          <div class="field-hint">Please include at least 5 words so the review decision has a clear audit trail.</div>
        </div>

        <div class="modal-actions attendance-filter-actions">
          <button class="btn" type="button" data-close-modal>Cancel</button>
          <button class="btn primary" type="submit" id="attendanceReviewRemarksSubmit">Continue</button>
        </div>
      </form>
    </div>
  </div>

  <div
    class="modal-overlay attendance-sheet-modal<?= $openAttendanceSheetModal ? ' is-open' : '' ?>"
    id="attendanceSheetModal"
    role="dialog"
    aria-modal="true"
    aria-hidden="<?= $openAttendanceSheetModal ? 'false' : 'true' ?>"
    aria-labelledby="attendanceSheetModalTitle"
    data-modal-static="false"
  >
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="attendanceSheetModalTitle">Attendance &amp; Schedule by Employee</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Daily attendance rows with punch times across the sheet.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close attendance sheet">&times;</button>
      </div>
      <div class="modal-body" id="attendance-sheet">
        <?= View::capture('attendance/partials/attendance_sheet', array_merge($attendancePartialData, [
          'standaloneLayout' => true,
        ])) ?>
      </div>
    </div>
  </div>

  <button class="attendance-help-fab" type="button" data-open-modal="attendanceWorkflowHelpModal" aria-label="Show attendance workflow guide" title="Attendance workflow guide">?</button>

  <div
    class="modal-overlay attendance-workflow-help-modal"
    id="attendanceWorkflowHelpModal"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="attendanceWorkflowHelpTitle"
    data-modal-static="false"
  >
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <div class="attendance-kicker">Attendance guide</div>
          <h3 class="modal-title" id="attendanceWorkflowHelpTitle">Attendance workflow guide</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Workflow steps, selected period, and current approval status in one place.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close attendance workflow guide">&times;</button>
      </div>

      <div class="modal-body">
        <div class="attendance-modal-section">
          <div>
            <div class="attendance-kicker">Attendance Workflow</div>
            <h2 style="margin-bottom:8px;">Attendance Sheet Workflow</h2>
            <div class="small" style="margin-bottom:12px;">
              Attendance sheet approval follows this flow before the cutoff becomes ready for billing preparation.
            </div>
          </div>

          <div class="attendance-process-grid">
            <div class="attendance-process-step">
              <div class="attendance-process-step-num">1</div>
              <div style="font-weight:800; margin-bottom:6px;">Agency Submission</div>
              <div class="small">Agency representative submits the attendance sheet for the selected period.</div>
            </div>

            <div class="attendance-process-step">
              <div class="attendance-process-step-num">2</div>
              <div style="font-weight:800; margin-bottom:6px;">BU Operation Approval</div>
              <div class="small">BU Operation reviews and approves the submitted attendance sheet.</div>
            </div>

            <div class="attendance-process-step is-final">
              <div class="attendance-process-step-num">3</div>
              <div style="font-weight:800; margin-bottom:6px;">Approved Attendance Sheet</div>
              <div class="small">The approved attendance sheet is finalized and ready for billing preparation.</div>
            </div>
          </div>
        </div>

        <div class="attendance-modal-section" id="attendance-selected-period">
          <?= View::capture('attendance/partials/selected_period', array_merge($attendancePartialData, [
            'liveStatusText' => $canSyncAttendance ? 'Realtime sync every 10 seconds.' : 'Auto-refresh every 10 seconds.',
            'standaloneLayout' => true,
          ])) ?>
        </div>

        <div class="attendance-modal-section" id="attendance-workflow-status">
          <?= View::capture('attendance/partials/workflow_status', array_merge($attendancePartialData, [
            'standaloneLayout' => true,
          ])) ?>
        </div>
      </div>
    </div>
  </div>

  <?php if ($canGenerateAttendance): ?>
    <div class="grid grid-2">
      <div class="card">
        <div class="attendance-section-title">
          <div>
            <h2 style="margin:0 0 6px;">Refresh Timesheets</h2>
            <div class="small">Realtime does this automatically; use this only to refresh an older selected period manually.</div>
          </div>
        </div>

        <form method="post" action="<?= e(Response::url('/attendance/generate-timesheets')) ?>">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="building_id" value="<?= e((string)$selectedBuildingId) ?>">

          <?php if (!is_role('agency')): ?>
            <label>Agency</label>
            <select class="input" name="agency_id" required>
              <option value="">-- select --</option>
              <?php foreach ($agencies as $a): ?>
                <option value="<?= e((string)$a['id']) ?>" <?= (string)$agencyId === (string)$a['id'] ? 'selected' : '' ?>>
                  <?= e($a['name']) ?><?= !empty($a['building_name']) ? ' (' . e($a['building_name']) . ')' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            <div class="small" style="margin-bottom:10px;">
              Agency:
              <b><?= e($selectedAgencyName) ?></b>
            </div>
          <?php endif; ?>

          <div class="row">
            <div>
              <label>From</label>
              <input class="input" type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div>
              <label>To</label>
              <input class="input" type="date" name="to" value="<?= e($to) ?>">
            </div>
          </div>

          <div style="height:10px"></div>

          <button class="btn primary" type="submit">Refresh Timesheets</button>

          <div class="small" style="margin-top:10px">
            This manually refreshes attendance records for the selected period before agency submission.
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!$isAdminAttendanceReadOnly): ?>
    <div class="card" id="attendance-approval-dashboard">
      <?= View::capture('attendance/partials/attendance_approval_dashboard', array_merge($attendancePartialData, [
        'standaloneLayout' => true,
      ])) ?>
    </div>

    <div class="card" id="attendance-approval-actions">
      <?= View::capture('attendance/partials/approval_actions', array_merge($attendancePartialData, [
        'standaloneLayout' => true,
      ])) ?>
    </div>
  <?php endif; ?>

  <div class="card" id="attendance-recent-logs">
    <?= View::capture('attendance/partials/recent_logs', array_merge($attendancePartialData, [
      'canRefreshRecentLogs' => !$isAdminAttendanceReadOnly,
      'standaloneLayout' => true,
    ])) ?>
  </div>
</div>

<script>
(function(){
  var agencySelect = document.getElementById('attendance_filter_agency_id');
  var employeeSelect = document.getElementById('attendance_employee_id');
  if (!agencySelect || !employeeSelect) return;

  function syncEmployeeOptions(){
    var agencyId = agencySelect.value || '';
    var selectedOptionIsVisible = true;

    Array.prototype.forEach.call(employeeSelect.options, function(option, index){
      if (index === 0) {
        option.hidden = false;
        option.disabled = false;
        return;
      }

      var optionAgencyId = option.getAttribute('data-agency-id') || '';
      var isVisible = agencyId === '' || optionAgencyId === agencyId;
      option.hidden = !isVisible;
      option.disabled = !isVisible;
      if (option.selected && !isVisible) {
        selectedOptionIsVisible = false;
      }
    });

    if (!selectedOptionIsVisible) {
      employeeSelect.value = '';
    }
  }

  agencySelect.addEventListener('change', syncEmployeeOptions);
  syncEmployeeOptions();
})();

(function(){
  function setValue(id, value){
    var field = document.getElementById(id);
    if (field) {
      field.value = value || '';
    }
  }

  function populateAttendanceReviewModal(trigger){
    var form = document.getElementById('attendanceReviewRemarksForm');
    var title = document.getElementById('attendanceReviewRemarksTitle');
    var subtitle = document.getElementById('attendanceReviewRemarksSubtitle');
    var remarks = document.getElementById('attendanceReviewRemarksText');
    var submit = document.getElementById('attendanceReviewRemarksSubmit');

    if (form) {
      form.action = trigger.getAttribute('data-attendance-review-action') || '';
      form.removeAttribute('data-confirm');
    }

    if (title) {
      title.textContent = trigger.getAttribute('data-attendance-review-title') || 'Attendance Remarks';
    }

    if (subtitle) {
      subtitle.textContent = trigger.getAttribute('data-attendance-review-subtitle') || 'Add remarks before continuing.';
    }

    setValue('attendanceReviewRemarksAgencyId', trigger.getAttribute('data-attendance-review-agency-id'));
    setValue('attendanceReviewRemarksBuildingId', trigger.getAttribute('data-attendance-review-building-id'));
    setValue('attendanceReviewRemarksFrom', trigger.getAttribute('data-attendance-review-from'));
    setValue('attendanceReviewRemarksTo', trigger.getAttribute('data-attendance-review-to'));

    if (remarks) {
      remarks.value = '';
      remarks.placeholder = trigger.getAttribute('data-attendance-review-placeholder') || 'Add remarks, minimum 5 words.';
    }

    if (submit) {
      submit.textContent = trigger.getAttribute('data-attendance-review-submit-label') || 'Continue';
      submit.classList.remove('primary', 'danger');
      submit.classList.add((trigger.getAttribute('data-attendance-review-tone') || 'primary') === 'danger' ? 'danger' : 'primary');
    }
  }

  document.addEventListener('click', function(event){
    var trigger = event.target.closest('[data-attendance-review-action]');
    if (!trigger) {
      return;
    }

    populateAttendanceReviewModal(trigger);
  });
})();

(function(){
  var form = document.getElementById('attendanceSubmitForm');
  var viewBtn = document.getElementById('attendanceSubmitViewBtn');
  if (!form || !viewBtn) return;

  var buildingOptionsByAgency = <?= json_encode($attendanceBuildingOptions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?: '{}' ?>;
  var selectedBuildingId = '<?= e((string)$selectedBuildingId) ?>';
  var agencySelect = document.getElementById('attendance_submit_agency_id');
  var buildingSelect = document.getElementById('attendance_submit_building_id');

  function enabledField(name){
    return form.querySelector('[name="' + name + '"]:not([disabled])');
  }

  function fillBuildingOptions(agencyId){
    if (!buildingSelect) return;

    var options = buildingOptionsByAgency && buildingOptionsByAgency[agencyId]
      ? buildingOptionsByAgency[agencyId]
      : [];
    var previousValue = buildingSelect.value || selectedBuildingId || '';

    buildingSelect.innerHTML = '';
    var placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = '-- select building --';
    buildingSelect.appendChild(placeholder);

    options.forEach(function(option){
      var optionEl = document.createElement('option');
      optionEl.value = String(option.id || '');
      optionEl.textContent = String(option.name || 'Building');
      if (optionEl.value && optionEl.value === String(previousValue)) {
        optionEl.selected = true;
      }
      buildingSelect.appendChild(optionEl);
    });

    if (!buildingSelect.value && options.length === 1) {
      buildingSelect.value = String(options[0].id || '');
    }

    buildingSelect.disabled = options.length === 0;
  }

  if (agencySelect) {
    agencySelect.addEventListener('change', function(){
      selectedBuildingId = '';
      fillBuildingOptions(agencySelect.value || '');
    });
    fillBuildingOptions(agencySelect.value || '');
  }

  viewBtn.addEventListener('click', function(){
    if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
      return;
    }

    var agencyField = enabledField('agency_id');
    var buildingField = enabledField('building_id');
    var fromField = enabledField('from');
    var toField = enabledField('to');
    var params = new URLSearchParams();

    if (agencyField && agencyField.value) params.set('agency_id', agencyField.value);
    if (buildingField && buildingField.value) params.set('building_id', buildingField.value);
    if (fromField && fromField.value) params.set('from', fromField.value);
    if (toField && toField.value) params.set('to', toField.value);
    params.set('view_attendance', '1');

    window.location.href = '<?= e(Response::url('/attendance')) ?>?' + params.toString() + '#attendanceSheetModal';
  });
})();

(function(){
  var page = document.getElementById('attendance-page');
  if (!page || !window.fetch) return;

  var liveUrl = page.getAttribute('data-live-url') || '';
  if (!liveUrl) return;

  var autoSyncUrl = page.getAttribute('data-auto-sync-url') || '';
  var csrfToken = page.getAttribute('data-csrf') || '';
  var interval = parseInt(page.getAttribute('data-live-interval') || '10000', 10);
  if (!Number.isFinite(interval) || interval < 5000) {
    interval = 10000;
  }

  var sectionIds = {
    selectedPeriod: 'attendance-selected-period',
    workflowStatus: 'attendance-workflow-status',
    approvalDashboard: 'attendance-approval-dashboard',
    approvalActions: 'attendance-approval-actions',
    attendanceSheet: 'attendance-sheet',
    recentLogs: 'attendance-recent-logs'
  };
  var timerId = 0;
  var isLoading = false;
  var requestTimeout = Math.max(8000, Math.min(30000, interval + 5000));

  function setLiveStatus(text){
    var status = document.getElementById('attendance-live-status-text');
    if (status) {
      status.textContent = text;
    }
  }

  function schedule(delay){
    window.clearTimeout(timerId);
    timerId = window.setTimeout(runPoll, delay);
  }

  function buildLiveUrl(){
    var params = new URLSearchParams();
    var from = page.getAttribute('data-from') || '';
    var to = page.getAttribute('data-to') || '';
    var agencyId = page.getAttribute('data-agency-id') || '';
    var buildingId = page.getAttribute('data-building-id') || '';
    var employeeId = page.getAttribute('data-employee-id') || '';

    if (from) params.set('from', from);
    if (to) params.set('to', to);
    if (agencyId) params.set('agency_id', agencyId);
    if (buildingId) params.set('building_id', buildingId);
    if (employeeId) params.set('employee_id', employeeId);
    params.set('_ts', String(Date.now()));

    return liveUrl + (liveUrl.indexOf('?') === -1 ? '?' : '&') + params.toString();
  }

  function buildAutoSyncBody(){
    var params = new URLSearchParams();
    var from = page.getAttribute('data-from') || '';
    var to = page.getAttribute('data-to') || '';
    var agencyId = page.getAttribute('data-agency-id') || '';
    var buildingId = page.getAttribute('data-building-id') || '';
    var employeeId = page.getAttribute('data-employee-id') || '';
    var deviceSelect = document.getElementById('attendance_biometric_device_id');

    params.set('_csrf', csrfToken);
    if (from) params.set('from', from);
    if (to) params.set('to', to);
    if (agencyId) params.set('agency_id', agencyId);
    if (buildingId) params.set('building_id', buildingId);
    if (employeeId) params.set('employee_id', employeeId);
    if (deviceSelect && deviceSelect.value) {
      params.set('biometric_device_id', deviceSelect.value);
    }

    return params;
  }

  function replaceSection(name, html){
    var targetId = sectionIds[name];
    var target = targetId ? document.getElementById(targetId) : null;
    if (target && typeof html === 'string') {
      target.innerHTML = html;
    }
  }

  function applyLivePayload(payload){
    if (!payload || typeof payload !== 'object' || !payload.sections) {
      throw new Error('Invalid live refresh payload.');
    }

    replaceSection('selectedPeriod', payload.sections.selectedPeriod);
    replaceSection('workflowStatus', payload.sections.workflowStatus);
    replaceSection('approvalDashboard', payload.sections.approvalDashboard);
    replaceSection('approvalActions', payload.sections.approvalActions);
    replaceSection('attendanceSheet', payload.sections.attendanceSheet);
    replaceSection('recentLogs', payload.sections.recentLogs);

    if (payload.live_status_text) {
      setLiveStatus(String(payload.live_status_text));
    }
  }

  function requestLivePayload(){
    if (autoSyncUrl && csrfToken) {
      setLiveStatus('Realtime sync checking...');
      var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
      var timeoutId = controller ? window.setTimeout(function(){ controller.abort(); }, requestTimeout) : 0;

      return fetch(autoSyncUrl, {
        method: 'POST',
        cache: 'no-store',
        credentials: 'same-origin',
        signal: controller ? controller.signal : undefined,
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: buildAutoSyncBody()
      }).finally(function(){
        if (timeoutId) window.clearTimeout(timeoutId);
      }).catch(function(){
        // The server continues the started import. Refresh from the database
        // so an offline device does not leave the attendance page stale.
        return fetch(buildLiveUrl(), {
          method: 'GET',
          cache: 'no-store',
          credentials: 'same-origin',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          }
        });
      });
    }

    setLiveStatus('Refreshing attendance...');
    return fetch(buildLiveUrl(), {
      method: 'GET',
      cache: 'no-store',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    });
  }

  // Realtime mode auto-syncs saved ZKTeco devices, then refreshes the server-rendered sections.
  function runPoll(){
    if (isLoading) {
      schedule(interval);
      return;
    }

    if (document.hidden) {
      schedule(interval);
      return;
    }

    isLoading = true;

    requestLivePayload()
      .then(function(response){
        if (!response.ok) {
          throw new Error('Live refresh failed with status ' + response.status);
        }
        return response.json();
      })
      .then(function(payload){
        applyLivePayload(payload);
      })
      .catch(function(){
        setLiveStatus(autoSyncUrl ? 'Realtime update unavailable. Retrying...' : 'Live update unavailable. Retrying...');
      })
      .finally(function(){
        isLoading = false;
        schedule(interval);
      });
  }

  document.addEventListener('visibilitychange', function(){
    if (!document.hidden) {
      schedule(1000);
    }
  });

  window.addEventListener('beforeunload', function(){
    window.clearTimeout(timerId);
  });

  schedule(1000);
})();
</script>
