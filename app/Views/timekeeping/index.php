<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\Auth;

$u = Auth::user();
$agencies = $agencies ?? [];
$agencyId = $agencyId ?? null;
$employeeId = $employeeId ?? null;
$selectedEmployeeName = $selectedEmployeeName ?? 'All employees';
$from = $from ?? date('Y-m-01');
$to = $to ?? date('Y-m-d');
$employees = $employees ?? [];
$schedules = $schedules ?? [];
$pendingScheduleApprovals = $pendingScheduleApprovals ?? [];
$autoSelectedPendingApproval = (bool)($autoSelectedPendingApproval ?? false);
$scheduleSummary = $scheduleSummary ?? [
  'total_rows' => 0,
  'total_employees' => 0,
];
$attendanceApproval = $attendanceApproval ?? null;
$attendanceWorkflowStage = $attendanceWorkflowStage ?? 'draft';
$attendanceWorkflowLabel = $attendanceWorkflowLabel ?? 'Draft';
$attendanceSummary = $attendanceSummary ?? [
  'rows_count' => 0,
  'employees_count' => 0,
  'total_minutes_worked' => 0,
  'total_minutes_late' => 0,
  'total_minutes_ut' => 0,
  'total_minutes_ot' => 0,
  'total_minutes_nd' => 0,
];

$isAgency = false;
if (function_exists('is_role')) {
  $isAgency = is_role('agency');
} else {
  $isAgency = (strtolower((string)($u['role'] ?? '')) === 'agency');
}

$isBuHead = false;
if (function_exists('is_role')) {
  $isBuHead = is_role('bu_head');
} else {
  $isBuHead = (strtolower((string)($u['role'] ?? '')) === 'bu_head');
}

$canManageSchedules = false;
if (function_exists('is_role')) {
  $canManageSchedules = is_role('admin', 'agency');
} else {
  $canManageSchedules = in_array(strtolower((string)($u['role'] ?? '')), ['admin', 'agency'], true);
}

$selectedAgencyName = '-';
foreach ($agencies as $a) {
  if ((string)$agencyId === (string)($a['id'] ?? '')) {
    $selectedAgencyName = (string)($a['name'] ?? '-');
    if (!empty($a['building_name'])) {
      $selectedAgencyName .= ' (' . (string)($a['building_name'] ?? '') . ')';
    }
    break;
  }
}

$periodLabel = trim((string)$from) !== '' && trim((string)$to) !== ''
  ? date('M d, Y', strtotime($from)) . ' to ' . date('M d, Y', strtotime($to))
  : 'No period selected';

$fmtTime = static function (?string $value): string {
  if (!$value) {
    return '-';
  }
  $ts = strtotime($value);
  return $ts ? date('h:i A', $ts) : $value;
};

$fmtDate = static function (?string $value): string {
  if (!$value) {
    return '-';
  }
  $ts = strtotime($value);
  return $ts ? date('M d, Y', $ts) : $value;
};

$schedulePcFromValues = [];
$schedulePcToValues = [];
$displayedScheduleEmployeeIds = [];
foreach ($schedules as $scheduleRow) {
  $pcFromValue = trim((string)($scheduleRow['pc_from'] ?? ''));
  $pcToValue = trim((string)($scheduleRow['pc_to'] ?? ''));
  $scheduleEmployeeId = trim((string)($scheduleRow['employee_id'] ?? ''));
  $schedulePcFromValues[$pcFromValue] = true;
  $schedulePcToValues[$pcToValue] = true;
  if ($scheduleEmployeeId !== '') {
    $displayedScheduleEmployeeIds[$scheduleEmployeeId] = true;
  }
}
$schedulePcFromKeys = array_keys($schedulePcFromValues);
$schedulePcToKeys = array_keys($schedulePcToValues);
$hasMixedSchedulePcPeriod = count($schedulePcFromKeys) > 1 || count($schedulePcToKeys) > 1;
$schedulePcFromLabel = count($schedulePcFromKeys) === 1 ? $fmtDate($schedulePcFromKeys[0]) : 'Multiple values';
$schedulePcToLabel = count($schedulePcToKeys) === 1 ? $fmtDate($schedulePcToKeys[0]) : 'Multiple values';
$displayedScheduleSummary = [
  'total_rows' => count($schedules),
  'total_employees' => count($displayedScheduleEmployeeIds),
];

$needsAgencySelection = !$isAgency && (empty($agencyId) || (int)$agencyId <= 0);
$canSubmitApprovalRole = function_exists('is_role')
  ? is_role('agency', 'admin')
  : in_array(strtolower((string)($u['role'] ?? '')), ['agency', 'admin'], true);
$canBuHeadApprovalRole = function_exists('is_role')
  ? is_role('bu_head', 'admin')
  : in_array(strtolower((string)($u['role'] ?? '')), ['bu_head', 'admin'], true);
$canSubmitApproval = $canSubmitApprovalRole
  && !empty($agencyId)
  && $attendanceWorkflowStage === 'draft'
  && (((int)($attendanceSummary['rows_count'] ?? 0) > 0) || ((int)($scheduleSummary['total_rows'] ?? 0) > 0));
$canApproveApproval = $canBuHeadApprovalRole
  && !empty($agencyId)
  && $attendanceWorkflowStage === 'agency_submitted';
$canRejectApproval = $canBuHeadApprovalRole
  && !empty($agencyId)
  && $attendanceWorkflowStage === 'agency_submitted';
$approvalUnavailableMessage = 'No approval action is available for your role at this stage.';

if (!$canSubmitApproval && !$canApproveApproval && !$canRejectApproval) {
  $hasWorkflowRows =
    ((int)($attendanceSummary['rows_count'] ?? 0) > 0)
    || ((int)($scheduleSummary['total_rows'] ?? 0) > 0);

  if ($canBuHeadApprovalRole && !empty($agencyId)) {
    if ($attendanceWorkflowStage === 'draft') {
      $approvalUnavailableMessage = $hasWorkflowRows
        ? 'Waiting for Agency submission before BU Head can review this period.'
        : 'Nothing has been submitted for BU Head review for this agency and period yet.';
    } elseif ($attendanceWorkflowStage === 'bu_head_approved') {
      $approvalUnavailableMessage = 'This period was already approved by BU Head.';
    }
  } elseif ($canSubmitApprovalRole && !empty($agencyId) && $attendanceWorkflowStage === 'agency_submitted') {
    $approvalUnavailableMessage = 'This period is already waiting for BU Head review.';
  }
}

$scheduleFilterPath = Response::requestPath();
$scheduleFilterPath = in_array($scheduleFilterPath, ['/timekeeping', '/scheduling'], true) ? $scheduleFilterPath : '/scheduling';
?>

<style>
  .timekeeping-page{
    display:grid;
    gap:14px;
  }

  .timekeeping-hero{
    display:grid;
    grid-template-columns:1.35fr .95fr;
    gap:14px;
  }

  .timekeeping-kicker{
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

  .timekeeping-process-grid{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:10px;
  }

  .timekeeping-process-step{
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
  }

  .timekeeping-process-step-num{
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

  .timekeeping-summary-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:10px;
  }

  .timekeeping-mini-stat{
    padding:12px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
  }

  .timekeeping-mini-stat-value{
    font-size:20px;
    font-weight:800;
    color:#0f172a;
    margin-top:4px;
  }

  .timekeeping-metric-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:12px;
  }

  .timekeeping-metric-card{
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#fff;
  }

  .timekeeping-metric-card strong{
    display:block;
    font-size:24px;
    line-height:1.1;
    margin-top:6px;
    color:#0f172a;
  }

  .timekeeping-section-title{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:14px;
    margin-bottom:10px;
  }

  .timekeeping-guide{
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
    margin-bottom:12px;
  }

  .timekeeping-guide-grid{
    display:grid;
    gap:8px;
  }

  .timekeeping-empty{
    padding:22px 16px;
    text-align:center;
    border:1px dashed var(--line);
    border-radius:14px;
    background:#fafafa;
  }

  .timekeeping-table-wrap{
    border:1px solid var(--line);
    border-radius:14px;
    overflow:auto;
    background:#ffffff;
    box-shadow:none;
  }

  .timekeeping-period-summary{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:10px;
    margin-bottom:12px;
  }

  .timekeeping-period-card{
    padding:12px 14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
  }

  .timekeeping-period-card strong{
    display:block;
    margin-top:4px;
    font-size:16px;
    color:#0f172a;
  }

  .timekeeping-action-col{
    width:190px;
    min-width:190px;
  }

  .timekeeping-table-wrap .table thead th.timekeeping-action-col{
    padding-left:85px !important;
  }

  .timekeeping-actions{
    display:flex;
    align-items:center;
    gap:8px;
    flex-wrap:nowrap;
    white-space:nowrap;
  }

  .timekeeping-actions form{
    margin:0;
  }

  .tk-badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:800;
    border:1px solid #e5e7eb;
    background:#f8fafc;
    color:#0f172a;
    white-space:nowrap;
  }

  .tk-badge.primary{
    border-color:#dbeafe;
    background:#eff6ff;
    color:#1d4ed8;
  }

  .tk-badge.success{
    border-color:#bbf7d0;
    background:#ecfdf5;
    color:#166534;
  }

  .tk-badge.muted{
    color:#64748b;
  }

  .tk-note{
    margin:0 0 14px 0;
    padding:12px 14px;
    border:1px solid #dbeafe;
    background:#f8fbff;
    border-radius:12px;
    color:#334155;
    font-size:13px;
    line-height:1.55;
  }

  .tk-warning{
    margin:0 0 14px 0;
    padding:12px 14px;
    border:1px solid #fde68a;
    background:#fffbeb;
    border-radius:12px;
    color:#92400e;
    font-size:13px;
    line-height:1.55;
  }

  .field-hint{
    margin-top:6px;
    font-size:12px;
    line-height:1.45;
    color:#64748b;
  }

  .import-box{
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#f8fafc;
  }

  .import-actions{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    align-items:center;
  }

  .timekeeping-toolbar{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    flex-wrap:wrap;
  }

  .modal-overlay{
    position:fixed;
    inset:0;
    background:rgba(15, 23, 42, 0.55);
    display:none;
    align-items:center;
    justify-content:center;
    padding:20px;
    z-index:1000;
  }

  .modal-overlay.is-open{
    display:flex;
  }

  .modal{
    width:min(1100px, 100%);
    max-height:90vh;
    overflow:auto;
    background:#fff;
    border-radius:22px;
    box-shadow:0 24px 80px rgba(15, 23, 42, 0.25);
    border:1px solid #e5e7eb;
  }

  .modal-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    padding:22px 24px 14px;
    border-bottom:1px solid #e5e7eb;
  }

  .modal-title{
    margin:0;
    font-size:18px;
    font-weight:800;
    color:#0f172a;
  }

  .modal-close{
    border:none;
    background:transparent;
    font-size:28px;
    line-height:1;
    cursor:pointer;
    color:#475569;
  }

  .modal-body{
    padding:20px 24px;
  }

  .modal-actions{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    padding:0 24px 22px;
  }

  .scheduling-filter-modal .modal{
    max-width:520px;
    border-radius:20px;
  }

  .scheduling-filter-form{
    display:grid;
    gap:14px;
  }

  .scheduling-filter-dates{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
  }

  .scheduling-filter-actions{
    align-items:center;
    flex-wrap:wrap;
  }

  html[data-theme="dark"] .timekeeping-page{
    color:#e8edf5;
  }

  html[data-theme="dark"] .timekeeping-page .card,
  html[data-theme="dark"] .timekeeping-process-step,
  html[data-theme="dark"] .timekeeping-mini-stat,
  html[data-theme="dark"] .timekeeping-metric-card,
  html[data-theme="dark"] .timekeeping-guide,
  html[data-theme="dark"] .timekeeping-empty,
  html[data-theme="dark"] .timekeeping-table-wrap,
  html[data-theme="dark"] .import-box{
    background:#141b26 !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
    box-shadow:none;
  }

  html[data-theme="dark"] .timekeeping-process-step{
    background:#182230 !important;
    border-color:#354155 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .timekeeping-process-step h3,
  html[data-theme="dark"] .timekeeping-process-step .small{
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .timekeeping-process-step .small{
    color:#aeb8c7 !important;
  }

  html[data-theme="dark"] .timekeeping-process-step-num{
    background:#263244 !important;
    border-color:#3d4b60 !important;
    color:#f8fbff !important;
  }

  html[data-theme="dark"] .timekeeping-kicker,
  html[data-theme="dark"] .tk-badge.primary{
    background:rgba(93,183,255,.14) !important;
    border-color:rgba(93,183,255,.32) !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .timekeeping-mini-stat-value,
  html[data-theme="dark"] .timekeeping-metric-card strong,
  html[data-theme="dark"] .modal-title{
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .timekeeping-page .small,
  html[data-theme="dark"] .timekeeping-page .field-hint{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .tk-note{
    background:rgba(93,183,255,.12) !important;
    border-color:rgba(93,183,255,.32) !important;
    color:#dbeafe !important;
  }

  html[data-theme="dark"] .tk-note strong{
    color:#f8fbff !important;
  }

  html[data-theme="dark"] .tk-warning{
    background:rgba(251,191,36,.14) !important;
    border-color:rgba(251,191,36,.36) !important;
    color:#fde68a !important;
  }

  html[data-theme="dark"] .tk-warning strong{
    color:#fef3c7 !important;
  }

  html[data-theme="dark"] .tk-badge{
    background:#111827 !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .tk-badge.success{
    background:rgba(74,222,128,.14) !important;
    border-color:rgba(74,222,128,.32) !important;
    color:#86efac !important;
  }

  html[data-theme="dark"] .tk-badge.muted{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .timekeeping-table-wrap .table,
  html[data-theme="dark"] .timekeeping-table-wrap .table td{
    background:transparent !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .timekeeping-table-wrap .table th{
    background:var(--table-head-bg) !important;
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .timekeeping-table-wrap .table tbody tr:nth-child(even) td{
    background:var(--table-row-alt) !important;
  }

  html[data-theme="dark"] .timekeeping-table-wrap .table tbody tr:hover td{
    background:var(--table-row-hover) !important;
  }

  html[data-theme="dark"] .timekeeping-page .modal{
    background:#171e2a !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .timekeeping-page .modal-header,
  html[data-theme="dark"] .timekeeping-page .modal-actions{
    border-color:#2b3546 !important;
  }

  html[data-theme="dark"] .timekeeping-page .modal-close{
    color:#cbd5e1 !important;
  }

  @media (max-width: 1100px){
    .timekeeping-hero{
      grid-template-columns:1fr;
    }

    .timekeeping-process-grid{
      grid-template-columns:repeat(2, minmax(0, 1fr));
    }
  }

  @media (max-width: 760px){
    .timekeeping-process-grid,
    .timekeeping-summary-grid,
    .timekeeping-metric-grid,
    .timekeeping-period-summary{
      grid-template-columns:1fr;
    }

    .timekeeping-section-title{
      flex-direction:column;
      align-items:flex-start;
    }

    .modal{
      width:100%;
      border-radius:16px;
    }

    .modal-header,
    .modal-body,
    .modal-actions{
      padding-left:16px;
      padding-right:16px;
    }

    .scheduling-filter-dates{
      grid-template-columns:1fr;
    }
  }
</style>

<div class="timekeeping-page">
  <div class="modal-overlay scheduling-filter-modal" id="schedulingFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="schedulingFilterTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="schedulingFilterTitle">Filter Scheduling</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Choose the agency, employee, and date range for schedule records.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
      </div>

      <form method="get" action="<?= e(Response::url($scheduleFilterPath)) ?>" class="scheduling-filter-form">
        <div class="modal-body">
          <?php if ($isAgency): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            <div class="small" style="margin-bottom:12px;">
              Agency:
              <b><?= e($selectedAgencyName) ?></b>
            </div>
          <?php else: ?>
            <div style="margin-bottom:12px;">
              <label>Agency</label>
              <select class="input" name="agency_id">
                <option value="">-- select agency --</option>
                <?php foreach ($agencies as $a): ?>
                  <option value="<?= e((string)($a['id'] ?? '')) ?>" <?= ((string)$agencyId === (string)($a['id'] ?? '')) ? 'selected' : '' ?>>
                    <?= e((string)($a['name'] ?? '')) ?>
                    <?= !empty($a['building_name']) ? ' (' . e((string)$a['building_name']) . ')' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div style="margin-bottom:12px;">
            <label>Employee</label>
            <select class="input" name="employee_id" <?= empty($agencyId) ? 'disabled' : '' ?>>
              <?php if (empty($agencyId)): ?>
                <option value="">-- select agency first --</option>
              <?php else: ?>
                <option value="">-- all employees --</option>
                <?php foreach ($employees as $employee): ?>
                  <?php
                    $filterEmployeeName = trim((string)($employee['last_name'] ?? '') . ', ' . (string)($employee['first_name'] ?? ''));
                    if ($filterEmployeeName === ', ') {
                      $filterEmployeeName = (string)($employee['employee_no'] ?? 'Employee');
                    }
                    $filterEmployeeLabel = $filterEmployeeName;
                    if ($filterEmployeeName !== (string)($employee['employee_no'] ?? '') && !empty($employee['employee_no'])) {
                      $filterEmployeeLabel .= ' (' . (string)$employee['employee_no'] . ')';
                    }
                  ?>
                  <option value="<?= e((string)($employee['id'] ?? '')) ?>" <?= ((string)$employeeId === (string)($employee['id'] ?? '')) ? 'selected' : '' ?>>
                    <?= e($filterEmployeeLabel) ?>
                  </option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
            <?php if (empty($agencyId)): ?>
              <div class="field-hint">Select an agency first to load employee choices.</div>
            <?php elseif (!$isAgency): ?>
              <div class="field-hint">If you switch agencies here, apply the filter once to refresh the employee list for that agency.</div>
            <?php endif; ?>
          </div>

          <div class="scheduling-filter-dates">
            <div>
              <label>From</label>
              <input class="input" type="date" name="from" value="<?= e((string)$from) ?>">
            </div>
            <div>
              <label>To</label>
              <input class="input" type="date" name="to" value="<?= e((string)$to) ?>">
            </div>
          </div>
        </div>

        <div class="modal-actions scheduling-filter-actions">
          <button class="btn primary" type="submit">Apply Filter</button>
          <a class="btn" href="<?= e(Response::url($scheduleFilterPath)) ?>">Clear</a>
        </div>
      </form>
    </div>
  </div>

  <div class="timekeeping-hero">
    <div class="card">
      <div class="timekeeping-kicker">Scheduling Module</div>
      <h2 style="margin-bottom:8px;">Employee Scheduling</h2>
      <div class="small" style="margin-bottom:12px;">
        This page is for <strong>agency scheduling</strong>. Use this to assign employee daily duties, second duty schedules, and overtime schedules separately from attendance.
      </div>

      <div class="timekeeping-process-grid">
        <div class="timekeeping-process-step">
          <div class="timekeeping-process-step-num">1</div>
          <div style="font-weight:800; margin-bottom:6px;">Select Employee</div>
          <div class="small">Choose the employee name. Agency and building are automatically derived from the assigned employee record.</div>
        </div>

        <div class="timekeeping-process-step">
          <div class="timekeeping-process-step-num">2</div>
          <div style="font-weight:800; margin-bottom:6px;">Set Work Date</div>
          <div class="small">Choose the date for the schedule entry you want to assign.</div>
        </div>

        <div class="timekeeping-process-step">
          <div class="timekeeping-process-step-num">3</div>
          <div style="font-weight:800; margin-bottom:6px;">Assign Duties</div>
          <div class="small">Input 1st duty, 2nd duty, and overtime in/out times as needed.</div>
        </div>

        <div class="timekeeping-process-step">
          <div class="timekeeping-process-step-num">4</div>
          <div style="font-weight:800; margin-bottom:6px;">Save Schedule</div>
          <div class="small">The saved schedule becomes the agency’s daily manpower schedule reference.</div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="timekeeping-section-title">
        <div>
          <h2 style="margin:0 0 6px;">Selected Period</h2>
          <div class="small">Current scheduling view context.</div>
        </div>
        <span class="tk-badge primary">Separate from Attendance</span>
      </div>

      <div class="timekeeping-summary-grid">
        <div class="timekeeping-mini-stat">
          <div class="small">Agency</div>
          <div class="timekeeping-mini-stat-value" style="font-size:16px;"><?= e($selectedAgencyName) ?></div>
        </div>

        <div class="timekeeping-mini-stat">
          <div class="small">Employee</div>
          <div class="timekeeping-mini-stat-value" style="font-size:16px;"><?= e($selectedEmployeeName) ?></div>
        </div>

        <div class="timekeeping-mini-stat">
          <div class="small">Date Range</div>
          <div class="timekeeping-mini-stat-value" style="font-size:16px;"><?= e($periodLabel) ?></div>
        </div>
      </div>

      <div style="height:12px;"></div>

      <div class="timekeeping-metric-grid">
        <div class="timekeeping-metric-card">
          <div class="small"><?= $employeeId ? 'Filtered Rows' : 'Schedule Rows' ?></div>
          <strong><?= e((string)($displayedScheduleSummary['total_rows'] ?? 0)) ?></strong>
        </div>

        <div class="timekeeping-metric-card">
          <div class="small"><?= $employeeId ? 'Filtered Employees' : 'Scheduled Employees' ?></div>
          <strong><?= e((string)($displayedScheduleSummary['total_employees'] ?? 0)) ?></strong>
        </div>
      </div>

      <div style="height:12px;"></div>

      <div class="timekeeping-metric-grid">
        <div class="timekeeping-metric-card">
          <div class="small">Overtime Approval</div>
          <strong style="font-size:18px;">Moved under Timekeeping</strong>
          <div class="field-hint">Review and approve overtime requests from the scheduling and timesheet workflow.</div>
          <div style="height:10px;"></div>
        </div>

        <div class="timekeeping-metric-card">
          <div class="small">Workflow Link</div>
          <strong style="font-size:18px;">Scheduling → OT Approval</strong>
          <div class="field-hint">Imported or scheduled overtime can now be managed from the Timekeeping area.</div>
        </div>
      </div>
    </div>
  </div>

  <div class="tk-note">
    <strong>Important:</strong> Scheduling is the <strong>agency’s daily manpower plan</strong>.
    This is different from attendance logs and timesheets. Attendance comes from biometrics and actual rendered work, while scheduling is the planned duty assignment.
  </div>

  <?php if ($needsAgencySelection): ?>
    <div class="tk-warning">
      <strong>Action needed:</strong> Please select an <strong>agency</strong> first, then click <strong>Apply Filter</strong>.
      Bulk import and schedule listing depend on the selected agency.
    </div>
  <?php endif; ?>

  <div class="card">
    <h2>Scheduling Guide</h2>
    <div class="timekeeping-guide">
      <div style="font-weight:800; margin-bottom:8px;">How to use this page</div>
      <div class="timekeeping-guide-grid small">
        <div>1. Open <strong>Filter</strong> in the header and choose an agency/date range.</div>
        <div>2. Click <strong>Add Schedule</strong>.</div>
        <div>3. Agency and building are automatically linked to that employee.</div>
        <div>4. PC From and PC To are the schedule control dates for the schedule line.</div>
        <div>5. Save duty schedules for 1st duty, 2nd duty, and overtime.</div>
        <div>6. Use <strong>Overtime Approval</strong> from this Timekeeping area for OT review.</div>
      </div>
    </div>
  </div>

  <?php if (!$needsAgencySelection && !empty($agencyId)): ?>
    <?php if ($isBuHead): ?>
      <div class="card">
        <div class="timekeeping-section-title">
          <div>
            <h2 style="margin:0 0 6px;">Pending Schedule Reviews</h2>
            <div class="small">Submitted schedule periods waiting for BU Head review.</div>
          </div>
          <span class="tk-badge primary"><?= e((string)count($pendingScheduleApprovals)) ?> Pending</span>
        </div>

        <?php if (!empty($pendingScheduleApprovals)): ?>
          <div class="actions" style="flex-wrap:wrap; gap:10px;">
            <?php foreach ($pendingScheduleApprovals as $pendingApproval): ?>
              <?php
                $pendingAgencyId = (int)($pendingApproval['agency_id'] ?? 0);
                $pendingFrom = (string)($pendingApproval['period_start'] ?? '');
                $pendingTo = (string)($pendingApproval['period_end'] ?? '');
                $pendingLabel = trim((string)($pendingApproval['agency_name'] ?? 'Agency'));
                if (!empty($pendingApproval['building_name'])) {
                  $pendingLabel .= ' (' . (string)$pendingApproval['building_name'] . ')';
                }
                $pendingLabel .= ' - ' . $fmtDate($pendingFrom) . ' to ' . $fmtDate($pendingTo);
                $pendingLabel .= ' [' . (string)($pendingApproval['schedule_rows'] ?? 0) . ' rows]';
                $isSelectedPendingApproval =
                  $pendingAgencyId === (int)$agencyId
                  && $pendingFrom === (string)$from
                  && $pendingTo === (string)$to;
              ?>
              <a
                class="btn<?= $isSelectedPendingApproval ? ' primary' : '' ?>"
                href="<?= e(Response::url($scheduleFilterPath) . '?' . http_build_query([
                  'agency_id' => $pendingAgencyId,
                  'from' => $pendingFrom,
                  'to' => $pendingTo,
                ])) ?>"
              ><?= e($pendingLabel) ?></a>
            <?php endforeach; ?>
          </div>

          <?php if ($autoSelectedPendingApproval): ?>
            <div class="field-hint" style="margin-top:10px;">
              Showing the latest submitted schedule period automatically so BU Head can review it right away.
            </div>
          <?php endif; ?>
        <?php else: ?>
          <div class="timekeeping-empty">
            <div class="small">No submitted schedule periods are waiting for BU Head review.</div>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="card">
      <div class="timekeeping-section-title">
        <div>
          <h2 style="margin:0 0 6px;">Approval Workflow</h2>
          <div class="small">Imported schedules refresh this period's approval draft. Agency can submit, and BU Head can approve or reject from this page.</div>
        </div>
        <span class="tk-badge primary"><?= e((string)$attendanceWorkflowLabel) ?></span>
      </div>

      <div class="timekeeping-summary-grid" style="margin-bottom:12px;">
        <div class="timekeeping-mini-stat">
          <div class="small">Workflow Stage</div>
          <div class="timekeeping-mini-stat-value" style="font-size:16px;"><?= e((string)$attendanceWorkflowLabel) ?></div>
        </div>

        <div class="timekeeping-mini-stat">
          <div class="small">Schedule Rows</div>
          <div class="timekeeping-mini-stat-value" style="font-size:16px;"><?= e((string)($scheduleSummary['total_rows'] ?? 0)) ?></div>
        </div>

        <div class="timekeeping-mini-stat">
          <div class="small">Generated Timesheets</div>
          <div class="timekeeping-mini-stat-value" style="font-size:16px;"><?= e((string)($attendanceSummary['rows_count'] ?? 0)) ?></div>
        </div>

        <div class="timekeeping-mini-stat">
          <div class="small">Selected Period</div>
          <div class="timekeeping-mini-stat-value" style="font-size:16px;"><?= e($periodLabel) ?></div>
        </div>
      </div>

      <div class="actions" style="justify-content:flex-end; flex-wrap:wrap;">
        <?php if ($canSubmitApproval): ?>
          <form method="post" action="<?= e(Response::url('/attendance/submit')) ?>" data-confirm="Submit this imported period to BU Head?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            <input type="hidden" name="from" value="<?= e((string)$from) ?>">
            <input type="hidden" name="to" value="<?= e((string)$to) ?>">
            <input type="hidden" name="return_to" value="timekeeping">
            <button class="btn primary" type="submit">Submit for Approval</button>
          </form>
        <?php endif; ?>

        <?php if ($canApproveApproval): ?>
          <form method="post" action="<?= e(Response::url('/attendance/bu-head-approve')) ?>" data-confirm="Approve this imported period as BU Head?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            <input type="hidden" name="from" value="<?= e((string)$from) ?>">
            <input type="hidden" name="to" value="<?= e((string)$to) ?>">
            <input type="hidden" name="return_to" value="timekeeping">
            <button class="btn primary" type="submit">Approve as BU Head</button>
          </form>
        <?php endif; ?>

        <?php if ($canRejectApproval): ?>
          <form method="post" action="<?= e(Response::url('/attendance/bu-head-reject')) ?>" data-confirm="Reject this imported period and return it to draft?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            <input type="hidden" name="from" value="<?= e((string)$from) ?>">
            <input type="hidden" name="to" value="<?= e((string)$to) ?>">
            <input type="hidden" name="return_to" value="timekeeping">
            <button class="btn danger" type="submit">Reject / Return to Draft</button>
          </form>
        <?php endif; ?>

        <?php if (!$canSubmitApproval && !$canApproveApproval && !$canRejectApproval): ?>
          <span class="small" style="opacity:.85;"><?= e($approvalUnavailableMessage) ?></span>
        <?php endif; ?>
      </div>

      <?php if ((int)($attendanceSummary['rows_count'] ?? 0) <= 0 && (int)($scheduleSummary['total_rows'] ?? 0) > 0): ?>
        <div class="field-hint" style="margin-top:10px;">
          Imported schedule rows can already be submitted from this page. Generating timesheets later is still required before payroll can proceed.
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($canManageSchedules): ?>
    <div class="card">
      <div class="timekeeping-section-title">
        <div>
          <h2 style="margin:0 0 6px;">Bulk Import Schedule</h2>
          <div class="small">Upload your scheduling template in CSV, XLSX, or XLS format.</div>
          <div class="field-hint">
            Select an <strong>agency</strong> first before importing so the uploaded schedules will appear in the correct schedule list.
          </div>
        </div>
      </div>

        <div class="import-box">
        <form method="post" action="<?= e(Response::url('/timekeeping/import')) ?>" enctype="multipart/form-data">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <?php if (!empty($agencyId)): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
          <?php endif; ?>

          <label>Import File</label>
          <input class="input" type="file" name="schedule_import_file" accept=".csv,.xlsx,.xls" required>

          <div class="field-hint">
            Expected columns:
            <strong>Employee, Agency, Building, PC From, PC To, Date, In, Out, In, Out, In, Out</strong>
          </div>

          <div class="field-hint">
            PC From and PC To are treated as <strong>date range fields</strong>, and Date must fall within that range.
          </div>

          <div class="field-hint">
            Imported overtime from this template will flow into <strong>Overtime Approval</strong> under the Timekeeping workflow.
          </div>

          <div class="field-hint">
            Successful imports will also refresh the related <strong>attendance approval draft</strong> for the imported date range so the agency can submit it to <strong>BU Head</strong> after review.
          </div>

          <?php if ($needsAgencySelection): ?>
            <div class="field-hint" style="color:#b45309; font-weight:700;">
              You must choose an agency in the filter first before using bulk import.
            </div>
          <?php endif; ?>

          <div style="height:10px"></div>

          <div class="import-actions">
            <button class="btn primary" type="submit" <?= $needsAgencySelection ? 'disabled' : '' ?>>Import Schedule File</button>
            <a class="btn" href="<?= e(Response::url('/assets/templates/timekeeping_schedule_template.xlsx')) ?>" download>
              Download Template
            </a>
          </div>
        </form>
        <div class="field-hint" style="margin-top:10px;">
          Import note: if the spreadsheet <strong>Building</strong> column contains a valid building name or code, the schedule row will use that location even when it differs from the employee's home building.
        </div>
      </div>
    </div>

    <div class="timekeeping-toolbar">
      <button class="btn primary" type="button" data-open-modal="addScheduleModal" <?= $needsAgencySelection ? 'disabled' : '' ?>>Add Schedule</button>
    </div>
  <?php endif; ?>

  <div class="card">
    <div class="timekeeping-section-title">
      <div>
        <h2 style="margin:0 0 6px;">Schedule List</h2>
        <div class="small">Daily agency manpower schedule records.</div>
      </div>
    </div>

    <?php if (!empty($schedules)): ?>
      <div class="timekeeping-period-summary">
        <div class="timekeeping-period-card">
          <div class="small">PC From</div>
          <strong><?= e($schedulePcFromLabel) ?></strong>
        </div>
        <div class="timekeeping-period-card">
          <div class="small">PC To</div>
          <strong><?= e($schedulePcToLabel) ?></strong>
        </div>
      </div>

      <?php if ($hasMixedSchedulePcPeriod): ?>
        <div class="field-hint" style="margin:0 0 12px;">
          Some schedule rows use different PC dates, so the summary above shows mixed values for this list.
        </div>
      <?php endif; ?>

      <div class="timekeeping-table-wrap">
        <table class="table responsive-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Employee</th>
              <th>Employee No</th>
              <th>Agency</th>
              <th>Building</th>
              <th>1st Duty</th>
              <th>2nd Duty</th>
              <th>Overtime</th>
              <?php if ($canManageSchedules): ?>
                <th class="timekeeping-action-col">Actions</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($schedules as $row): ?>
              <?php
                $empName = trim((string)($row['last_name'] ?? '') . ', ' . (string)($row['first_name'] ?? ''));
                $firstDuty = $fmtTime($row['first_duty_in'] ?? null) . ' - ' . $fmtTime($row['first_duty_out'] ?? null);
                $secondDuty = $fmtTime($row['second_duty_in'] ?? null) . ' - ' . $fmtTime($row['second_duty_out'] ?? null);
                $otDuty = $fmtTime($row['overtime_in'] ?? null) . ' - ' . $fmtTime($row['overtime_out'] ?? null);
              ?>
              <tr>
                <td data-label="Date"><?= e($fmtDate((string)($row['work_date'] ?? ''))) ?></td>
                <td data-label="Employee"><?= e($empName !== ', ' ? $empName : '-') ?></td>
                <td data-label="Employee No"><?= e((string)($row['employee_no'] ?? '-')) ?></td>
                <td data-label="Agency"><span class="tk-badge primary"><?= e((string)($row['agency_name'] ?? '-')) ?></span></td>
                <td data-label="Building"><span class="tk-badge"><?= e((string)($row['building_name'] ?? '-')) ?></span></td>
                <td data-label="1st Duty"><span class="tk-badge"><?= e($firstDuty) ?></span></td>
                <td data-label="2nd Duty"><span class="tk-badge"><?= e($secondDuty) ?></span></td>
                <td data-label="Overtime"><span class="tk-badge success"><?= e($otDuty) ?></span></td>

                <?php if ($canManageSchedules): ?>
                  <td data-label="Actions" class="actions row-actions timekeeping-actions">
                    <button
                      class="btn"
                      type="button"
                      data-open-modal="editScheduleModal"
                      data-id="<?= e((string)($row['id'] ?? '')) ?>"
                      data-employee_id="<?= e((string)($row['employee_id'] ?? '')) ?>"
                      data-work_date="<?= e((string)($row['work_date'] ?? '')) ?>"
                      data-pc_from="<?= e((string)($row['pc_from'] ?? '')) ?>"
                      data-pc_to="<?= e((string)($row['pc_to'] ?? '')) ?>"
                      data-first_duty_in="<?= e((string)($row['first_duty_in'] ?? '')) ?>"
                      data-first_duty_out="<?= e((string)($row['first_duty_out'] ?? '')) ?>"
                      data-second_duty_in="<?= e((string)($row['second_duty_in'] ?? '')) ?>"
                      data-second_duty_out="<?= e((string)($row['second_duty_out'] ?? '')) ?>"
                      data-overtime_in="<?= e((string)($row['overtime_in'] ?? '')) ?>"
                      data-overtime_out="<?= e((string)($row['overtime_out'] ?? '')) ?>"
                      data-agency_name="<?= e((string)($row['agency_name'] ?? '')) ?>"
                      data-building_name="<?= e((string)($row['building_name'] ?? '')) ?>"
                    >Edit</button>

                    <form method="post" action="<?= e(Response::url('/timekeeping/delete')) ?>" data-confirm="Delete this schedule?">
                      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                      <input type="hidden" name="id" value="<?= e((string)($row['id'] ?? '')) ?>">
                      <button class="btn danger" type="submit">Delete</button>
                    </form>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="timekeeping-empty">
        <div style="font-weight:800; margin-bottom:6px;">No schedules found</div>
        <?php if ($needsAgencySelection): ?>
          <div class="small">Select an agency and apply the filter first to view or import schedule records.</div>
        <?php elseif ($employeeId): ?>
          <div class="small">No schedule records were found for <?= e($selectedEmployeeName) ?> within the selected date range.</div>
        <?php else: ?>
          <div class="small">No schedule records were found for the selected agency and date range.</div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if ($canManageSchedules): ?>
<div class="modal-overlay" id="addScheduleModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Schedule</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/timekeeping/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <div class="row">
          <div>
            <label>Employee Name</label>
            <select class="input" name="employee_id" id="tk_employee_id" required>
              <option value="">-- select employee --</option>
              <?php foreach ($employees as $emp): ?>
                <?php
                  $empName = trim((string)($emp['last_name'] ?? '') . ', ' . (string)($emp['first_name'] ?? ''));
                  $agencyName = (string)($emp['agency_name'] ?? '');
                  $buildingName = (string)($emp['building_name'] ?? '');
                ?>
                <option
                  value="<?= e((string)($emp['id'] ?? '')) ?>"
                  data-agency-id="<?= e((string)($emp['agency_id'] ?? '')) ?>"
                  data-agency-name="<?= e($agencyName) ?>"
                  data-building-id="<?= e((string)($emp['building_id'] ?? '')) ?>"
                  data-building-name="<?= e($buildingName) ?>"
                  data-employee-no="<?= e((string)($emp['employee_no'] ?? '')) ?>"
                  data-position="<?= e((string)($emp['position'] ?? '')) ?>"
                >
                  <?= e($empName) ?><?= ($emp['employee_no'] ?? '') !== '' ? ' - ' . e((string)$emp['employee_no']) : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label>Date</label>
            <input class="input" type="date" name="work_date" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Agency</label>
            <input class="input" type="text" id="tk_agency_name" readonly placeholder="Auto-filled from employee">
          </div>
          <div>
            <label>Building</label>
            <input class="input" type="text" id="tk_building_name" readonly placeholder="Auto-filled from employee">
          </div>
        </div>

        <div class="row">
          <div>
            <label>PC From</label>
            <input class="input" type="date" name="pc_from">
          </div>
          <div>
            <label>PC To</label>
            <input class="input" type="date" name="pc_to">
          </div>
        </div>

        <div class="row">
          <div>
            <label>1st Duty In</label>
            <input class="input" type="time" name="first_duty_in">
          </div>
          <div>
            <label>1st Duty Out</label>
            <input class="input" type="time" name="first_duty_out">
          </div>
        </div>

        <div class="row">
          <div>
            <label>2nd Duty In</label>
            <input class="input" type="time" name="second_duty_in">
          </div>
          <div>
            <label>2nd Duty Out</label>
            <input class="input" type="time" name="second_duty_out">
          </div>
        </div>

        <div class="row">
          <div>
            <label>Overtime In</label>
            <input class="input" type="time" name="overtime_in">
          </div>
          <div>
            <label>Overtime Out</label>
            <input class="input" type="time" name="overtime_out">
          </div>
        </div>

        <div class="field-hint">
          Agency and building are based on the employee record. Duty schedules are saved per selected date. PC From and PC To are date controls for the schedule line.
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Save Schedule</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay" id="editScheduleModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Schedule</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/timekeeping/update')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="edit_schedule_id">

        <div class="row">
          <div>
            <label>Employee Name</label>
            <select class="input" name="employee_id" id="edit_schedule_employee_id" required>
              <option value="">-- select employee --</option>
              <?php foreach ($employees as $emp): ?>
                <?php $empName = trim((string)($emp['last_name'] ?? '') . ', ' . (string)($emp['first_name'] ?? '')); ?>
                <option
                  value="<?= e((string)($emp['id'] ?? '')) ?>"
                  data-agency-name="<?= e((string)($emp['agency_name'] ?? '')) ?>"
                  data-building-name="<?= e((string)($emp['building_name'] ?? '')) ?>"
                >
                  <?= e($empName) ?><?= ($emp['employee_no'] ?? '') !== '' ? ' - ' . e((string)$emp['employee_no']) : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label>Date</label>
            <input class="input" type="date" name="work_date" id="edit_schedule_work_date" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Agency</label>
            <input class="input" type="text" id="edit_schedule_agency_name" readonly>
          </div>
          <div>
            <label>Building</label>
            <input class="input" type="text" id="edit_schedule_building_name" readonly>
          </div>
        </div>

        <div class="row">
          <div>
            <label>PC From</label>
            <input class="input" type="date" name="pc_from" id="edit_schedule_pc_from">
          </div>
          <div>
            <label>PC To</label>
            <input class="input" type="date" name="pc_to" id="edit_schedule_pc_to">
          </div>
        </div>

        <div class="row">
          <div>
            <label>1st Duty In</label>
            <input class="input" type="time" name="first_duty_in" id="edit_schedule_first_duty_in">
          </div>
          <div>
            <label>1st Duty Out</label>
            <input class="input" type="time" name="first_duty_out" id="edit_schedule_first_duty_out">
          </div>
        </div>

        <div class="row">
          <div>
            <label>2nd Duty In</label>
            <input class="input" type="time" name="second_duty_in" id="edit_schedule_second_duty_in">
          </div>
          <div>
            <label>2nd Duty Out</label>
            <input class="input" type="time" name="second_duty_out" id="edit_schedule_second_duty_out">
          </div>
        </div>

        <div class="row">
          <div>
            <label>Overtime In</label>
            <input class="input" type="time" name="overtime_in" id="edit_schedule_overtime_in">
          </div>
          <div>
            <label>Overtime Out</label>
            <input class="input" type="time" name="overtime_out" id="edit_schedule_overtime_out">
          </div>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Save Changes</button>
      </div>
    </form>
  </div>
</div>
  <?php endif; ?>

<script>
(function(){
  function openModal(id){
    var overlay = document.getElementById(id);
    if(!overlay) return;
    overlay.classList.add('is-open');
    overlay.setAttribute('aria-hidden', 'false');
    var first = overlay.querySelector('input, select, textarea, button');
    if(first) setTimeout(function(){ first.focus(); }, 0);
  }

  function closeModal(overlay){
    if(!overlay) return;
    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
  }

  function syncEmployeeContext(selectEl, agencyTargetId, buildingTargetId){
    if(!selectEl) return;
    var opt = selectEl.options[selectEl.selectedIndex];
    if(!opt) return;

    var agencyName = opt.getAttribute('data-agency-name') || '';
    var buildingName = opt.getAttribute('data-building-name') || '';

    var agencyTarget = document.getElementById(agencyTargetId);
    var buildingTarget = document.getElementById(buildingTargetId);

    if(agencyTarget) agencyTarget.value = agencyName;
    if(buildingTarget) buildingTarget.value = buildingName;
  }

  function resetAddScheduleModal(){
    var overlay = document.getElementById('addScheduleModal');
    if(!overlay) return;

    var form = overlay.querySelector('form');
    if(form) form.reset();

    var agency = document.getElementById('tk_agency_name');
    var building = document.getElementById('tk_building_name');

    if(agency) agency.value = '';
    if(building) building.value = '';
  }

  var createEmployeeSelect = document.getElementById('tk_employee_id');
  if(createEmployeeSelect){
    createEmployeeSelect.addEventListener('change', function(){
      syncEmployeeContext(createEmployeeSelect, 'tk_agency_name', 'tk_building_name');
    });
  }

  var editEmployeeSelect = document.getElementById('edit_schedule_employee_id');
  if(editEmployeeSelect){
    editEmployeeSelect.addEventListener('change', function(){
      syncEmployeeContext(editEmployeeSelect, 'edit_schedule_agency_name', 'edit_schedule_building_name');
    });
  }

  document.addEventListener('submit', function(e){
    var form = e.target;
    if(form && form.hasAttribute('data-confirm')){
      var msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if(!confirm(msg)) e.preventDefault();
    }
  });

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      if(openBtn.hasAttribute('disabled')) return;

      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'addScheduleModal'){
        resetAddScheduleModal();
      }

      if(modalId === 'editScheduleModal'){
        var setVal = function(id, value){
          var el = document.getElementById(id);
          if(el) el.value = value || '';
        };

        setVal('edit_schedule_id', openBtn.getAttribute('data-id'));
        setVal('edit_schedule_employee_id', openBtn.getAttribute('data-employee_id'));
        setVal('edit_schedule_work_date', openBtn.getAttribute('data-work_date'));
        setVal('edit_schedule_pc_from', openBtn.getAttribute('data-pc_from'));
        setVal('edit_schedule_pc_to', openBtn.getAttribute('data-pc_to'));
        setVal('edit_schedule_first_duty_in', openBtn.getAttribute('data-first_duty_in'));
        setVal('edit_schedule_first_duty_out', openBtn.getAttribute('data-first_duty_out'));
        setVal('edit_schedule_second_duty_in', openBtn.getAttribute('data-second_duty_in'));
        setVal('edit_schedule_second_duty_out', openBtn.getAttribute('data-second_duty_out'));
        setVal('edit_schedule_overtime_in', openBtn.getAttribute('data-overtime_in'));
        setVal('edit_schedule_overtime_out', openBtn.getAttribute('data-overtime_out'));
        setVal('edit_schedule_agency_name', openBtn.getAttribute('data-agency_name'));
        setVal('edit_schedule_building_name', openBtn.getAttribute('data-building_name'));
      }

      openModal(modalId);
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }

  });

})();
</script>
