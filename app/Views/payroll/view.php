<?php
use App\Core\CSRF;
use App\Core\Response;

$u = current_user();
$run = $run ?? [];
$approval = $approval ?? [];
$items = $items ?? [];
$summary = $summary ?? [];
$workflowTimeline = $workflowTimeline ?? [];
$nextActionLabel = $nextActionLabel ?? '';
$sourceAttendanceRows = is_array($sourceAttendanceRows ?? null) ? $sourceAttendanceRows : [];
$sourceScheduleRows = is_array($sourceScheduleRows ?? null) ? $sourceScheduleRows : [];
$sourceHolidays = is_array($sourceHolidays ?? null) ? $sourceHolidays : [];
$sourceOvertimeRows = is_array($sourceOvertimeRows ?? null) ? $sourceOvertimeRows : [];
$sourceRelieverRows = is_array($sourceRelieverRows ?? null) ? $sourceRelieverRows : [];
$sourceDayOffRows = is_array($sourceDayOffRows ?? null) ? $sourceDayOffRows : [];
$sourceConnectionCounts = is_array($sourceConnectionCounts ?? null) ? $sourceConnectionCounts : [];

$status = (string)($run['status'] ?? 'draft');
$workflowStage = (string)($run['workflow_stage'] ?? 'draft');
$workflowLabel = (string)($run['workflow_label'] ?? ucfirst(str_replace('_', ' ', $workflowStage)));
$isReleased = $status === 'treasury_released';

$canSubmit =
  is_role('agency', 'admin') &&
  $status === 'draft';

$canFinanceApprove =
  is_role('finance', 'admin') &&
  in_array($status, ['agency_submitted', 'operation_approved'], true) &&
  !empty($approval['submitted_at']) &&
  empty($approval['finance_ack_at']);

$canBuHeadApprove =
  is_role('bu_head', 'admin') &&
  $status === 'finance_approved' &&
  !empty($approval['finance_ack_at']) &&
  empty($approval['bu_head_received_at']);

$canTreasuryRelease =
  is_role('treasury', 'admin') &&
  $status === 'bu_head_approved' &&
  !empty($approval['bu_head_received_at']) &&
  empty($approval['finalized_at']);

$stageOrder = [
  'draft' => 0,
  'agency_submitted' => 1,
  'finance_approved' => 2,
  'bu_head_approved' => 3,
  'treasury_released' => 4,
  'operation_approved' => 1,
];

$stagePercentMap = [
  'draft' => 10,
  'agency_submitted' => 32,
  'finance_approved' => 58,
  'bu_head_approved' => 80,
  'treasury_released' => 100,
  'operation_approved' => 32,
];

$currentStageRank = $stageOrder[$workflowStage] ?? 0;
$currentStagePercent = $stagePercentMap[$workflowStage] ?? 8;

$fmt = static function ($value): string {
  return number_format((float)$value, 2);
};

$employeeCount = (int)($summary['employees'] ?? count($items));
$totalAmount = (float)($summary['total_amount'] ?? 0);
$totalGross = (float)($summary['gross'] ?? 0);
$totalHours = (float)($summary['hours'] ?? 0);
$totalDays = (int)($summary['days'] ?? 0);
$totalLate = (int)($summary['late_min'] ?? 0);
$totalUT = (int)($summary['ut_min'] ?? 0);
$totalOT = (int)($summary['ot_min'] ?? 0);
$totalND = (int)($summary['nd_min'] ?? 0);

$hasWorkflowAction =
  $canSubmit ||
  $canFinanceApprove ||
  $canBuHeadApprove ||
  $canTreasuryRelease;

$canViewPayslips = false;
if (function_exists('is_role')) {
  $canViewPayslips = is_role('admin', 'finance');
}

$sourceQuery = [
  'from' => (string)($run['cutoff_start'] ?? ''),
  'to' => (string)($run['cutoff_end'] ?? ''),
  'agency_id' => (string)(int)($run['agency_id'] ?? 0),
  'building_id' => (string)(int)($run['building_id'] ?? 0),
];
$sourceQuery = array_filter($sourceQuery, static fn(string $value): bool => $value !== '' && $value !== '0');
$attendanceSourceUrl = Response::url('/attendance') . '?' . http_build_query($sourceQuery);
$scheduleSourceUrl = Response::url('/timekeeping') . '?' . http_build_query($sourceQuery);
$canViewSourceAttendance = is_role('admin', 'operation', 'agency', 'finance', 'bu_head', 'treasury');
$canOpenSourcePages = is_role('admin', 'operation', 'agency', 'bu_head');

$fmtSourceDate = static function (?string $value): string {
  $value = trim((string)$value);
  if ($value === '') {
    return '-';
  }

  $ts = strtotime($value);
  return $ts ? date('M d, Y', $ts) : $value;
};

$fmtSourceTime = static function (?string $value): string {
  $value = trim((string)$value);
  if ($value === '') {
    return '-';
  }

  $ts = strtotime($value);
  return $ts ? date('h:i A', $ts) : $value;
};

$fmtSourceMinutes = static function ($value): string {
  return number_format(max(0, (int)$value));
};

$sourceEmployeeName = static function (array $row): string {
  $lastName = trim((string)($row['last_name'] ?? ''));
  $firstName = trim((string)($row['first_name'] ?? ''));
  $name = trim($lastName . ($lastName !== '' && $firstName !== '' ? ', ' : '') . $firstName);
  return $name !== '' ? $name : 'Employee #' . (string)($row['employee_id'] ?? '-');
};

$sourceText = static function ($value): string {
  $value = trim((string)$value);
  return $value !== '' ? $value : '-';
};

$sourceStatusLabel = static function ($value): string {
  $value = trim((string)$value);
  return $value !== '' ? ucwords(str_replace('_', ' ', $value)) : '-';
};

$sourceTimeRange = static function ($start, $end) use ($fmtSourceTime): string {
  $startLabel = $fmtSourceTime($start);
  $endLabel = $fmtSourceTime($end);
  if ($startLabel === '-' && $endLabel === '-') {
    return '-';
  }

  return $startLabel . ' - ' . $endLabel;
};

$sourceDayType = static function (array $row): string {
  $labels = [];
  $holidayType = trim((string)($row['holiday_type'] ?? ''));
  if ($holidayType === 'regular') {
    $labels[] = 'Regular Holiday';
  } elseif ($holidayType === 'special') {
    $labels[] = 'Special Holiday';
  }

  if ((int)($row['is_rest_day'] ?? 0) === 1) {
    $labels[] = 'Rest Day';
  }

  return !empty($labels) ? implode(' / ', $labels) : 'Regular Day';
};

$relatedSourceCount =
  count($sourceHolidays)
  + count($sourceOvertimeRows)
  + count($sourceRelieverRows)
  + count($sourceDayOffRows);
$connectedSourceCount =
  count($sourceAttendanceRows)
  + count($sourceScheduleRows)
  + $relatedSourceCount;
?>

<style>
  .payroll-source-modal .modal{
    max-width:min(1180px, calc(100vw - 36px));
  }

  .payroll-source-modal .modal-body{
    padding:16px;
    overflow:auto;
  }

  .payroll-source-meta{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    margin:0 0 12px;
  }

  .payroll-source-meta .badge{
    background:#f8fafc;
  }

  .payroll-source-empty{
    padding:18px;
    text-align:center;
    border:1px dashed #cbd5e1;
    border-radius:12px;
    background:#f8fafc;
  }

  .payroll-source-summary{
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(140px, 1fr));
    gap:10px;
    margin:0 0 14px;
  }

  .payroll-source-summary-item{
    border:1px solid #dbe4f0;
    border-radius:8px;
    background:#f8fafc;
    padding:10px 12px;
  }

  .payroll-source-summary-item strong{
    display:block;
    font-size:1.3rem;
    line-height:1.1;
    margin-bottom:4px;
  }

  .payroll-source-section{
    margin-top:18px;
  }

  .payroll-source-section h4{
    margin:0 0 8px;
  }

  .payroll-source-section .payroll-source-empty{
    padding:12px;
    text-align:left;
    border-radius:8px;
  }
</style>

<h1>Payroll Voucher #<?= e((string)$run['id']) ?></h1>

<div class="card" style="margin-bottom:14px;">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <div class="small" style="opacity:.8;">Agency: <b><?= e($run['agency_name'] ?? '-') ?></b></div>
      <div class="small" style="opacity:.8;">Building: <b><?= e($run['building_name'] ?? '-') ?></b></div>
      <div class="small" style="opacity:.8;">Cutoff: <b><?= e($run['cutoff_start'] ?? '-') ?> → <?= e($run['cutoff_end'] ?? '-') ?></b></div>
      <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
        <span class="badge"><?= e($status) ?></span>
        <span class="badge"><?= e($workflowLabel) ?></span>
      </div>
    </div>

    <div style="min-width:260px; flex:1; max-width:420px;">
      <div class="small" style="margin-bottom:6px;">Workflow Progress</div>
      <div style="height:10px; background:#eef2f7; border-radius:999px; overflow:hidden;">
        <div style="height:100%; width:<?= e((string)$currentStagePercent) ?>%; background:#2563eb;"></div>
      </div>
      <div class="small" style="margin-top:8px;">
        <?= e((string)$currentStagePercent) ?>% complete • Next Action:
        <b><?= e($nextActionLabel !== '' ? $nextActionLabel : '—') ?></b>
      </div>
    </div>
  </div>

  <div style="height:12px"></div>

    <?php if ($isReleased): ?>
    <div style="padding:12px; border:1px solid #86efac; background:#ecfdf5; border-radius:10px;">
      <div style="font-weight:700; margin-bottom:4px;">BU Treasury Released</div>
      <div class="small">This payroll voucher has already been released by BU Treasury. Payslips are now available for the covered employees.</div>
    </div>
  <?php else: ?>
    <div style="padding:12px; border:1px solid #bfdbfe; background:#eff6ff; border-radius:10px;">
      <div style="font-weight:700; margin-bottom:4px;">Voucher In Workflow</div>
      <div class="small">This payroll voucher is still moving through the approval chain and payslips will only be available after BU Treasury release.</div>
    </div>
  <?php endif; ?>

  <div style="height:12px"></div>

  <div class="actions">
    <?php if ($canViewSourceAttendance): ?>
      <button class="btn" type="button" data-open-modal="payrollAttendanceSourceModal">View Attendance</button>
      <button class="btn" type="button" data-open-modal="payrollScheduleSourceModal">View Schedule</button>
      <button class="btn" type="button" data-open-modal="payrollRelatedSourceModal">View Connections</button>
    <?php endif; ?>
    <a class="btn" target="_blank" href="<?= e(Response::url('/payroll/export-pdf')) ?>?id=<?= e((string)$run['id']) ?>">Export PDF</a>
    <a class="btn" href="<?= e(Response::url('/payroll/export')) ?>?id=<?= e((string)$run['id']) ?>">Export CSV</a>
    <a class="btn" href="<?= e(Response::url('/payroll')) ?>">Back</a>
  </div>
</div>

<?php if ($canViewSourceAttendance): ?>
  <div class="modal-overlay payroll-source-modal" id="payrollAttendanceSourceModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="payrollAttendanceSourceTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="payrollAttendanceSourceTitle">Source Attendance</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Approved attendance used to create this payroll voucher.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close source attendance">&times;</button>
      </div>

      <div class="modal-body">
        <div class="payroll-source-meta">
          <span class="badge"><?= e($run['agency_name'] ?? '-') ?></span>
          <span class="badge"><?= e($run['building_name'] ?? '-') ?></span>
          <span class="badge"><?= e($fmtSourceDate((string)($run['cutoff_start'] ?? ''))) ?> to <?= e($fmtSourceDate((string)($run['cutoff_end'] ?? ''))) ?></span>
          <span class="badge"><?= e((string)count($sourceAttendanceRows)) ?> Rows</span>
        </div>

        <?php if (empty($sourceAttendanceRows)): ?>
          <div class="payroll-source-empty">
            <div style="font-weight:800; margin-bottom:6px;">No attendance rows found</div>
            <div class="small">The voucher exists, but no matching attendance rows were found for this agency, building, and cutoff.</div>
          </div>
        <?php else: ?>
          <div class="table-wrap">
            <table class="table responsive-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Emp No</th>
                  <th>Employee</th>
                  <th>Time In</th>
                  <th>Time Out</th>
                  <th>Worked</th>
                  <th>Late</th>
                  <th>UT</th>
                  <th>OT</th>
                  <th>ND</th>
                  <th>Day Type</th>
                  <th>Status</th>
                  <th>Reason</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($sourceAttendanceRows as $row): ?>
                  <?php
                    $attendanceStatus = trim((string)($row['validation_status'] ?? 'valid'));
                    $reason = trim((string)($row['validation_reason'] ?? ''));
                  ?>
                  <tr>
                    <td data-label="Date"><?= e($fmtSourceDate((string)($row['work_date'] ?? ''))) ?></td>
                    <td data-label="Emp No"><?= e((string)($row['employee_no'] ?? '-')) ?></td>
                    <td data-label="Employee"><?= e($sourceEmployeeName($row)) ?></td>
                    <td data-label="Time In"><?= e($fmtSourceTime($row['time_in'] ?? null)) ?></td>
                    <td data-label="Time Out"><?= e($fmtSourceTime($row['time_out'] ?? null)) ?></td>
                    <td data-label="Worked"><?= e($fmtSourceMinutes($row['minutes_worked'] ?? 0)) ?></td>
                    <td data-label="Late"><?= e($fmtSourceMinutes($row['minutes_late'] ?? 0)) ?></td>
                    <td data-label="UT"><?= e($fmtSourceMinutes($row['minutes_ut'] ?? 0)) ?></td>
                    <td data-label="OT"><?= e($fmtSourceMinutes($row['minutes_ot'] ?? 0)) ?></td>
                    <td data-label="ND"><?= e($fmtSourceMinutes($row['minutes_nd'] ?? 0)) ?></td>
                    <td data-label="Day Type"><?= e($sourceDayType($row)) ?></td>
                    <td data-label="Status"><span class="badge"><?= e($attendanceStatus !== '' ? ucwords(str_replace('_', ' ', $attendanceStatus)) : 'Valid') ?></span></td>
                    <td data-label="Reason"><?= e($reason !== '' ? $reason : '-') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <div class="actions" style="margin-top:12px;">
          <?php if ($canOpenSourcePages): ?>
            <a class="btn" href="<?= e($attendanceSourceUrl) ?>">Open Full Attendance Page</a>
          <?php endif; ?>
          <button class="btn" type="button" data-close-modal>Close</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal-overlay payroll-source-modal" id="payrollScheduleSourceModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="payrollScheduleSourceTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="payrollScheduleSourceTitle">Source Schedule</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Schedule rows for the same agency, building, and cutoff.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close source schedule">&times;</button>
      </div>

      <div class="modal-body">
        <div class="payroll-source-meta">
          <span class="badge"><?= e($run['agency_name'] ?? '-') ?></span>
          <span class="badge"><?= e($run['building_name'] ?? '-') ?></span>
          <span class="badge"><?= e($fmtSourceDate((string)($run['cutoff_start'] ?? ''))) ?> to <?= e($fmtSourceDate((string)($run['cutoff_end'] ?? ''))) ?></span>
          <span class="badge"><?= e((string)count($sourceScheduleRows)) ?> Rows</span>
        </div>

        <?php if (empty($sourceScheduleRows)): ?>
          <div class="payroll-source-empty">
            <div style="font-weight:800; margin-bottom:6px;">No schedule rows found</div>
            <div class="small">No matching schedule rows were found for this agency, building, and cutoff.</div>
          </div>
        <?php else: ?>
          <div class="table-wrap">
            <table class="table responsive-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Emp No</th>
                  <th>Employee</th>
                  <th>1st Duty</th>
                  <th>2nd Duty</th>
                  <th>Overtime</th>
                  <th>Reliever</th>
                  <th>PC Period</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($sourceScheduleRows as $row): ?>
                  <?php
                    $firstDuty = $fmtSourceTime($row['first_duty_in'] ?? null) . ' - ' . $fmtSourceTime($row['first_duty_out'] ?? null);
                    $secondDuty = $fmtSourceTime($row['second_duty_in'] ?? null) . ' - ' . $fmtSourceTime($row['second_duty_out'] ?? null);
                    $overtimeDuty = $fmtSourceTime($row['overtime_in'] ?? null) . ' - ' . $fmtSourceTime($row['overtime_out'] ?? null);
                    $relieverName = trim((string)($row['reliever_name'] ?? ''));
                    $relieverContact = trim((string)($row['reliever_contact'] ?? ''));
                    $relieverLabel = $relieverName !== ''
                      ? $relieverName . ($relieverContact !== '' ? ' / ' . $relieverContact : '')
                      : '-';
                    $pcPeriod = $fmtSourceDate((string)($row['pc_from'] ?? '')) . ' to ' . $fmtSourceDate((string)($row['pc_to'] ?? ''));
                  ?>
                  <tr>
                    <td data-label="Date"><?= e($fmtSourceDate((string)($row['work_date'] ?? ''))) ?></td>
                    <td data-label="Emp No"><?= e((string)($row['employee_no'] ?? '-')) ?></td>
                    <td data-label="Employee"><?= e($sourceEmployeeName($row)) ?></td>
                    <td data-label="1st Duty"><?= e($firstDuty) ?></td>
                    <td data-label="2nd Duty"><?= e($secondDuty) ?></td>
                    <td data-label="Overtime"><?= e($overtimeDuty) ?></td>
                    <td data-label="Reliever"><?= e($relieverLabel) ?></td>
                    <td data-label="PC Period"><?= e($pcPeriod) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <div class="actions" style="margin-top:12px;">
          <?php if ($canOpenSourcePages): ?>
            <a class="btn" href="<?= e($scheduleSourceUrl) ?>">Open Full Schedule Page</a>
          <?php endif; ?>
          <button class="btn" type="button" data-close-modal>Close</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal-overlay payroll-source-modal" id="payrollRelatedSourceModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="payrollRelatedSourceTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="payrollRelatedSourceTitle">Connected Payroll Sources</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Holiday, OT, reliever, and change day-off records connected to this voucher scope.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close connected payroll sources">&times;</button>
      </div>

      <div class="modal-body">
        <div class="payroll-source-meta">
          <span class="badge"><?= e($run['agency_name'] ?? '-') ?></span>
          <span class="badge"><?= e($run['building_name'] ?? '-') ?></span>
          <span class="badge"><?= e($fmtSourceDate((string)($run['cutoff_start'] ?? ''))) ?> to <?= e($fmtSourceDate((string)($run['cutoff_end'] ?? ''))) ?></span>
          <span class="badge"><?= e((string)$connectedSourceCount) ?> Source Records</span>
        </div>

        <div class="payroll-source-summary">
          <?php
            $connectionCards = [
              'Attendance' => (int)($sourceConnectionCounts['attendance'] ?? count($sourceAttendanceRows)),
              'Schedule' => (int)($sourceConnectionCounts['schedule'] ?? count($sourceScheduleRows)),
              'Holidays' => (int)($sourceConnectionCounts['holidays'] ?? count($sourceHolidays)),
              'OT Requests' => (int)($sourceConnectionCounts['overtime'] ?? count($sourceOvertimeRows)),
              'Relievers' => (int)($sourceConnectionCounts['reliever'] ?? count($sourceRelieverRows)),
              'Day-Off Changes' => (int)($sourceConnectionCounts['dayoff'] ?? count($sourceDayOffRows)),
            ];
          ?>
          <?php foreach ($connectionCards as $label => $count): ?>
            <div class="payroll-source-summary-item">
              <strong><?= e((string)$count) ?></strong>
              <span class="small"><?= e($label) ?></span>
            </div>
          <?php endforeach; ?>
        </div>

        <?php if ($relatedSourceCount <= 0): ?>
          <div class="payroll-source-empty">
            <div style="font-weight:800; margin-bottom:6px;">No related source records found</div>
            <div class="small">Attendance and schedule may still exist, but no holiday, OT, reliever, or change day-off records matched this voucher scope.</div>
          </div>
        <?php endif; ?>

        <div class="payroll-source-section">
          <h4>Holidays</h4>
          <?php if (empty($sourceHolidays)): ?>
            <div class="payroll-source-empty small">No holidays fall inside this cutoff.</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table responsive-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Payroll Use</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($sourceHolidays as $row): ?>
                    <?php
                      $holidayType = trim((string)($row['type'] ?? ''));
                      $holidayUse = $holidayType === 'regular'
                        ? 'Regular holiday pay / OT holiday'
                        : ($holidayType === 'special' ? 'Special holiday pay / OT special holiday' : '-');
                    ?>
                    <tr>
                      <td data-label="Date"><?= e($fmtSourceDate((string)($row['holiday_date'] ?? ''))) ?></td>
                      <td data-label="Code"><?= e($sourceText($row['holiday_code'] ?? '')) ?></td>
                      <td data-label="Name"><?= e($sourceText($row['name'] ?? '')) ?></td>
                      <td data-label="Type"><span class="badge"><?= e($sourceStatusLabel($holidayType)) ?></span></td>
                      <td data-label="Payroll Use"><?= e($holidayUse) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="payroll-source-section">
          <h4>Overtime Requests</h4>
          <?php if (empty($sourceOvertimeRows)): ?>
            <div class="payroll-source-empty small">No OT request records matched the voucher employees and cutoff.</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table responsive-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Emp No</th>
                    <th>Employee</th>
                    <th>Time</th>
                    <th>Requested</th>
                    <th>Approved</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th>Remarks</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($sourceOvertimeRows as $row): ?>
                    <tr>
                      <td data-label="Date"><?= e($fmtSourceDate((string)($row['work_date'] ?? ''))) ?></td>
                      <td data-label="Emp No"><?= e((string)($row['employee_no'] ?? '-')) ?></td>
                      <td data-label="Employee"><?= e($sourceEmployeeName($row)) ?></td>
                      <td data-label="Time"><?= e($sourceTimeRange($row['start_time'] ?? null, $row['end_time'] ?? null)) ?></td>
                      <td data-label="Requested"><?= e($fmtSourceMinutes($row['minutes_ot'] ?? 0)) ?> min</td>
                      <td data-label="Approved"><?= e($fmtSourceMinutes($row['approved_minutes'] ?? 0)) ?> min</td>
                      <td data-label="Status"><span class="badge"><?= e($sourceStatusLabel($row['status'] ?? '')) ?></span></td>
                      <td data-label="Reason"><?= e($sourceText($row['reason'] ?? '')) ?></td>
                      <td data-label="Remarks"><?= e($sourceText($row['remarks'] ?? '')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="payroll-source-section">
          <h4>Reliever Postings</h4>
          <?php if (empty($sourceRelieverRows)): ?>
            <div class="payroll-source-empty small">No reliever posting records matched the voucher employees and cutoff.</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table responsive-table">
                <thead>
                  <tr>
                    <th>Duty Date</th>
                    <th>Emp No</th>
                    <th>Employee</th>
                    <th>Reliever Employee</th>
                    <th>Reliever No</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th>Remarks</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($sourceRelieverRows as $row): ?>
                    <tr>
                      <td data-label="Duty Date"><?= e($fmtSourceDate((string)($row['duty_date'] ?? ''))) ?></td>
                      <td data-label="Emp No"><?= e((string)($row['employee_no'] ?? '-')) ?></td>
                      <td data-label="Employee"><?= e($sourceEmployeeName($row)) ?></td>
                      <td data-label="Reliever Employee"><?= e($sourceText(trim((string)($row['reliever_employee_name'] ?? '')) !== '' ? $row['reliever_employee_name'] : ($row['reliever_name'] ?? ''))) ?></td>
                      <td data-label="Reliever No"><?= e($sourceText(trim((string)($row['reliever_employee_no'] ?? '')) !== '' ? $row['reliever_employee_no'] : ($row['reliever_contact'] ?? ''))) ?></td>
                      <td data-label="Status"><span class="badge"><?= e($sourceStatusLabel($row['status'] ?? '')) ?></span></td>
                      <td data-label="Reason"><?= e($sourceText($row['reason'] ?? '')) ?></td>
                      <td data-label="Remarks"><?= e($sourceText($row['remarks'] ?? '')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="payroll-source-section">
          <h4>Change Day-Off Requests</h4>
          <?php if (empty($sourceDayOffRows)): ?>
            <div class="payroll-source-empty small">No change day-off records matched the voucher employees and cutoff.</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table responsive-table">
                <thead>
                  <tr>
                    <th>Current Rest Date</th>
                    <th>New Day Off</th>
                    <th>Emp No</th>
                    <th>Employee</th>
                    <th>Current Rest Days</th>
                    <th>Requested Rest Days</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th>Remarks</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($sourceDayOffRows as $row): ?>
                    <tr>
                      <td data-label="Current Rest Date"><?= e($fmtSourceDate((string)($row['current_rest_date'] ?? ''))) ?></td>
                      <td data-label="New Day Off"><?= e($fmtSourceDate((string)($row['effective_date'] ?? ''))) ?></td>
                      <td data-label="Emp No"><?= e((string)($row['employee_no'] ?? '-')) ?></td>
                      <td data-label="Employee"><?= e($sourceEmployeeName($row)) ?></td>
                      <td data-label="Current Rest Days"><?= e($sourceText($row['current_rest_days'] ?? '')) ?></td>
                      <td data-label="Requested Rest Days"><?= e($sourceText($row['requested_rest_days'] ?? '')) ?></td>
                      <td data-label="Status"><span class="badge"><?= e($sourceStatusLabel($row['status'] ?? '')) ?></span></td>
                      <td data-label="Reason"><?= e($sourceText($row['reason'] ?? '')) ?></td>
                      <td data-label="Remarks"><?= e($sourceText($row['remarks'] ?? '')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="actions" style="margin-top:12px;">
          <button class="btn" type="button" data-close-modal>Close</button>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="grid grid-2">
  <div class="card">
    <h2>Approval Workflow</h2>

    <div class="small" style="margin-bottom:10px;">
      Current Stage: <b><?= e($workflowLabel) ?></b>
    </div>

    <div style="display:grid; gap:10px;">
      <?php foreach ($workflowTimeline as $index => $step): ?>
        <?php
          $rank = $stageOrder[$step['key']] ?? $index;
          $isDone = !empty($step['done']);
          $isActive = $currentStageRank === $rank;
          $bg = $isDone ? '#ecfdf5' : ($isActive ? '#eff6ff' : '#f9fafb');
          $border = $isDone ? '#86efac' : ($isActive ? '#93c5fd' : '#e5e7eb');
        ?>
        <div style="padding:10px 12px; border:1px solid <?= e($border) ?>; border-radius:10px; background:<?= e($bg) ?>;">
          <div style="font-weight:700;"><?= e($step['label']) ?></div>
          <div class="small">
            <?php if (!empty($step['time'])): ?>
              Completed: <?= e((string)$step['time']) ?>
            <?php elseif ($isActive): ?>
              Current stage
            <?php else: ?>
              Waiting
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h2>Available Action</h2>

    <?php if ($hasWorkflowAction): ?>
      <div class="small" style="margin-bottom:12px; opacity:.85;">
        Only the correct role at the correct workflow stage can continue this payroll voucher.
      </div>

      <div class="actions">
        <?php if ($canSubmit): ?>
          <form method="post" action="<?= e(Response::url('/payroll/submit')) ?>" data-confirm="Submit payroll voucher to BU Finance?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn primary" type="submit">Submit to BU Finance</button>
          </form>
        <?php endif; ?>

        <?php if ($canFinanceApprove): ?>
          <form method="post" action="<?= e(Response::url('/payroll/finance-approve')) ?>" data-confirm="Approve payroll voucher in BU Finance?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn primary" type="submit">Approve (BU Finance)</button>
          </form>
        <?php endif; ?>

        <?php if ($canBuHeadApprove): ?>
          <form method="post" action="<?= e(Response::url('/payroll/bu-head-approve')) ?>" data-confirm="Approve payroll voucher as BU Head?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn primary" type="submit">Approve (BU Head)</button>
          </form>
        <?php endif; ?>

        <?php if ($canTreasuryRelease): ?>
          <form method="post" action="<?= e(Response::url('/payroll/treasury-release')) ?>" data-confirm="Release payroll for payment as BU Treasury?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn danger" type="submit">Release Payment (BU Treasury)</button>
          </form>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div style="padding:12px; border:1px solid #e5e7eb; background:#f9fafb; border-radius:10px;">
        <div style="font-weight:700; margin-bottom:4px;">No Available Action</div>
        <div class="small" style="opacity:.85;">
          No workflow action is available for your role at this stage.
        </div>
      </div>
    <?php endif; ?>

    <div style="height:12px"></div>

    <div class="small" style="opacity:.85;">
      Workflow order: Draft → Agency Submission → BU Finance Approval → BU Head Approval → BU Treasury Release
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <h2>Agency Payroll Summary</h2>

  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:12px;">
    <div>
      <div class="small">Employees</div>
      <div style="font-size:22px; font-weight:700"><?= e((string)$employeeCount) ?></div>
    </div>

    <div>
      <div class="small">Total Amount</div>
      <div style="font-size:22px; font-weight:800"><?= e($fmt($totalAmount)) ?></div>
    </div>

    <div>
      <div class="small">Total Gross</div>
      <div style="font-size:22px; font-weight:800"><?= e($fmt($totalGross)) ?></div>
    </div>

    <div>
      <div class="small">Total Hours</div>
      <div style="font-size:22px; font-weight:700"><?= e($fmt($totalHours)) ?></div>
    </div>
  </div>

  <div style="height:12px"></div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:190px;">Component</th>
          <th style="width:180px;">Amount</th>
          <th style="min-width:220px;">Notes</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td data-label="Component">Regular Pay</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Regular hours computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Pay</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Regular OT minutes: <?= e((string)$totalOT) ?> min total</td>
        </tr>
        <tr>
          <td data-label="Component">Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_holiday_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Regular holiday base computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_holiday_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Holiday OT computation</td>
        </tr>
        <tr>
          <td data-label="Component">Special Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['special_holiday_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Special holiday base computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Special Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['special_holiday_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Special holiday OT computation</td>
        </tr>
        <tr>
          <td data-label="Component">Sunday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['sunday_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Rest day / Sunday base computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Sunday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['sunday_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Rest day / Sunday OT computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Night Differential</td>
          <td data-label="Amount"><b><?= e($fmt($summary['night_diff_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">ND minutes: <?= e((string)$totalND) ?> min</td>
        </tr>
        <tr>
          <td data-label="Component">Subtotal</td>
          <td data-label="Amount"><b><?= e($fmt($summary['subtotal_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Sum of all payroll components before fee and adjustments</td>
        </tr>
        <tr>
          <td data-label="Component">Agency Fee</td>
          <td data-label="Amount"><b><?= e($fmt($summary['admin_fee'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Subtotal multiplied by agency rate</td>
        </tr>
        <tr>
          <td data-label="Component">VAT</td>
          <td data-label="Amount"><b><?= e($fmt($summary['vat_amount'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Agency fee multiplied by VAT rate</td>
        </tr>
        <tr>
          <td data-label="Component">Withholding Tax</td>
          <td data-label="Amount"><b><?= e($fmt($summary['withholding_tax'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Agency fee multiplied by withholding tax rate</td>
        </tr>
        <tr>
          <td data-label="Component">Total Amount</td>
          <td data-label="Amount"><b><?= e($fmt($summary['total_amount'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Subtotal + agency fee + VAT - withholding tax</td>
        </tr>
        <tr>
          <td data-label="Component">Adjustments</td>
          <td data-label="Amount"><b><?= e($fmt($summary['adjustments'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Late and undertime deductions / manual adjustments</td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <th style="text-align:right">Grand Total</th>
          <th><?= e($fmt($summary['gross'] ?? 0)) ?></th>
          <th></th>
        </tr>
      </tfoot>
    </table>
  </div>

  <div class="small" style="margin-top:10px; opacity:.85">
    Quick stats: Days <?= e((string)$totalDays) ?> • Late <?= e((string)$totalLate) ?> min • Undertime <?= e((string)$totalUT) ?> min
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; margin-bottom:12px;">
    <div>
      <h2 style="margin-bottom:6px;">Payroll Items</h2>
      <?php if (!$isReleased): ?>
        <div class="small" style="opacity:.85">
          Payslips become available only after BU Treasury releases this payroll run.
        </div>
      <?php else: ?>
        <div class="small" style="opacity:.85">
          Payslips are available because BU Treasury already released this payroll run.
        </div>
      <?php endif; ?>
    </div>

    <div class="small" style="opacity:.8;">
      Employees: <?= e((string)$employeeCount) ?> • OT <?= e((string)$totalOT) ?> min • ND <?= e((string)$totalND) ?> min
    </div>
  </div>

  <?php if (empty($items)): ?>
    <div style="padding:20px; text-align:center; border:1px dashed #d1d5db; border-radius:12px; background:#f9fafb;">
      <div style="font-weight:700; margin-bottom:6px;">No payroll items found.</div>
      <div class="small" style="opacity:.85;">This voucher currently has no employee payroll rows.</div>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table responsive-table">
        <thead>
          <tr>
            <th style="min-width:110px;">Emp No</th>
            <th style="min-width:180px;">Name</th>
            <th style="width:70px;">Days</th>
            <th style="width:80px;">Hours</th>
            <th style="width:70px;">Late</th>
            <th style="width:70px;">UT</th>
            <th style="width:70px;">OT</th>
            <th style="width:70px;">ND</th>
            <th style="width:110px;">Regular</th>
            <th style="width:110px;">OT</th>
            <th style="width:110px;">Holiday</th>
            <th style="width:110px;">OT Holiday</th>
            <th style="width:120px;">Special Holiday</th>
            <th style="width:130px;">OT Special Holiday</th>
            <th style="width:100px;">Sunday</th>
            <th style="width:110px;">OT Sunday</th>
            <th style="width:100px;">OT ND</th>
            <th style="width:110px;">Subtotal</th>
            <th style="width:100px;">Agency Fee</th>
            <th style="width:90px;">VAT</th>
            <th style="width:120px;">Withholding</th>
            <th style="width:120px;">Total Amount</th>
            <th style="width:90px;">Adj</th>
            <th style="width:120px;">Gross</th>
            <th style="min-width:110px;">Action</th>
          </tr>
        </thead>

        <tbody>
          <?php
            $totSubtotal = 0.0;
            $totAdminFee = 0.0;
            $totAmount = 0.0;
            $totGross = 0.0;
          ?>
          <?php foreach ($items as $it): ?>
            <?php
            $totSubtotal += (float)($it['subtotal_pay'] ?? 0);
            $totAdminFee += (float)($it['admin_fee'] ?? 0);
            $totVat = ($totVat ?? 0) + (float)($it['vat_amount'] ?? 0);
            $totWithholding = ($totWithholding ?? 0) + (float)($it['withholding_tax'] ?? 0);
            $totAmount += (float)($it['total_amount'] ?? 0);
            $totGross += (float)($it['gross_pay'] ?? 0);
            ?>
            <tr>
              <td data-label="Emp No"><?= e($it['employee_no'] ?? '') ?></td>
              <td data-label="Name"><?= e(($it['last_name'] ?? '') . ', ' . ($it['first_name'] ?? '')) ?></td>
              <td data-label="Days"><?= e((string)($it['days_present'] ?? '0')) ?></td>
              <td data-label="Hours"><?= e($fmt($it['hours_worked'] ?? 0)) ?></td>
              <td data-label="Late"><?= e((string)($it['late_minutes'] ?? '0')) ?></td>
              <td data-label="UT"><?= e((string)($it['ut_minutes'] ?? '0')) ?></td>
              <td data-label="OT"><?= e((string)($it['ot_minutes'] ?? '0')) ?></td>
              <td data-label="ND"><?= e((string)($it['nd_minutes'] ?? '0')) ?></td>

              <td data-label="Regular"><?= e($fmt($it['regular_pay'] ?? 0)) ?></td>
              <td data-label="OT"><?= e($fmt($it['regular_ot_pay'] ?? 0)) ?></td>
              <td data-label="Holiday"><?= e($fmt($it['regular_holiday_pay'] ?? 0)) ?></td>
              <td data-label="OT Holiday"><?= e($fmt($it['regular_holiday_ot_pay'] ?? 0)) ?></td>
              <td data-label="Special Holiday"><?= e($fmt($it['special_holiday_pay'] ?? 0)) ?></td>
              <td data-label="OT Special Holiday"><?= e($fmt($it['special_holiday_ot_pay'] ?? 0)) ?></td>
              <td data-label="Sunday"><?= e($fmt($it['sunday_pay'] ?? 0)) ?></td>
              <td data-label="OT Sunday"><?= e($fmt($it['sunday_ot_pay'] ?? 0)) ?></td>
              <td data-label="OT ND"><?= e($fmt($it['night_diff_pay'] ?? 0)) ?></td>
              <td data-label="Subtotal"><?= e($fmt($it['subtotal_pay'] ?? 0)) ?></td>
              <td data-label="Agency Fee"><?= e($fmt($it['admin_fee'] ?? 0)) ?></td>
              <td data-label="VAT"><?= e($fmt($it['vat_amount'] ?? 0)) ?></td>
              <td data-label="Withholding"><?= e($fmt($it['withholding_tax'] ?? 0)) ?></td>
              <td data-label="Total Amount"><?= e($fmt($it['total_amount'] ?? 0)) ?></td>
              <td data-label="Adj"><?= e($fmt($it['adjustments'] ?? 0)) ?></td>
              <td data-label="Gross"><b><?= e($fmt($it['gross_pay'] ?? 0)) ?></b></td>

              <td data-label="Action">
                <?php if ($isReleased && $canViewPayslips): ?>
                  <a class="btn" target="_blank" href="<?= e(Response::url('/payroll/payslip')) ?>?id=<?= e((string)$run['id']) ?>&emp=<?= e((string)($it['employee_id'] ?? 0)) ?>">Payslip</a>
                <?php elseif ($isReleased): ?>
                  <span class="small">Admin/Finance only</span>
                <?php else: ?>
                  <span class="small">Not available yet</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>

        <tfoot>
          <tr>
            <th colspan="17" style="text-align:right">Totals</th>
            <th><?= e($fmt($totSubtotal)) ?></th>
            <th><?= e($fmt($totAdminFee)) ?></th>
            <th><?= e($fmt($totVat ?? 0)) ?></th>
            <th><?= e($fmt($totWithholding ?? 0)) ?></th>
            <th><?= e($fmt($totAmount)) ?></th>
            <th></th>
            <th><?= e($fmt($totGross)) ?></th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>
