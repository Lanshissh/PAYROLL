<?php
use App\Core\CSRF;
use App\Core\Response;

$canSyncAttendance = is_role('admin', 'operator');
$canGenerateAttendance = is_role('admin', 'operator', 'agency');
$canSubmitAttendance = is_role('agency', 'admin');
$canOperatorApproveAttendance = is_role('operator', 'admin');

$agencies = $agencies ?? [];
$agencyId = $agencyId ?? null;
$attendanceApproval = $attendanceApproval ?? null;
$attendanceWorkflowStage = $attendanceWorkflowStage ?? 'draft';
$attendanceWorkflowLabel = $attendanceWorkflowLabel ?? 'Draft';
$timesheets = $timesheets ?? [];
$attendanceSummary = $attendanceSummary ?? [
  'rows_count' => 0,
  'employees_count' => 0,
  'total_minutes_worked' => 0,
  'total_minutes_late' => 0,
  'total_minutes_ut' => 0,
  'total_minutes_ot' => 0,
  'total_minutes_nd' => 0,
];

$canSubmitNow =
  $canSubmitAttendance &&
  !empty($agencyId) &&
  $attendanceWorkflowStage === 'draft' &&
  (int)($attendanceSummary['rows_count'] ?? 0) > 0;

$canApproveNow =
  $canOperatorApproveAttendance &&
  !empty($agencyId) &&
  $attendanceWorkflowStage === 'agency_submitted';

$workflowSteps = [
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
    'key' => 'operator_approved',
    'label' => 'Approved by Operator / Ready for Payroll',
    'time' => $attendanceApproval['operator_approved_at'] ?? null,
  ],
];

$stageOrder = [
  'draft' => 1,
  'agency_submitted' => 2,
  'operator_approved' => 3,
];

$currentStageRank = $stageOrder[$attendanceWorkflowStage] ?? 1;

$fmtHours = static function (int $minutes): string {
  return number_format($minutes / 60, 2);
};

$fmtDate = static function (?string $date): string {
  if (!$date) {
    return '-';
  }
  $ts = strtotime($date);
  return $ts ? date('M d, Y', $ts) : $date;
};

$fmtDateTime = static function (?string $value): string {
  if (!$value) {
    return '-';
  }
  $ts = strtotime($value);
  return $ts ? date('M d, Y h:i A', $ts) : $value;
};

$fmtTime = static function (?string $value): string {
  if (!$value) {
    return '-';
  }
  $ts = strtotime($value);
  return $ts ? date('h:i A', $ts) : $value;
};

$selectedAgencyName = '-';
foreach ($agencies as $a) {
  if ((string)$agencyId === (string)$a['id']) {
    $selectedAgencyName = $a['name'] . (!empty($a['building_name']) ? ' (' . $a['building_name'] . ')' : '');
    break;
  }
}

$periodLabel = trim((string)$from) !== '' && trim((string)$to) !== ''
  ? date('M d, Y', strtotime($from)) . ' to ' . date('M d, Y', strtotime($to))
  : 'No period selected';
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

  .attendance-section-title{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:14px;
    margin-bottom:10px;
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

  .attendance-step-chip{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:6px 10px;
    border-radius:999px;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#1d4ed8;
    font-size:12px;
    font-weight:800;
    white-space:nowrap;
  }

  .attendance-step-chip.gray{
    border-color:var(--line);
    background:#f8fafc;
    color:var(--muted);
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

  .attendance-tool-grid{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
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
    overflow:hidden;
    background:#fff;
  }

  .timekeeping-table-wrap{
    border:1px solid var(--line);
    border-radius:14px;
    overflow:hidden;
    background:#fff;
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

  @media (max-width: 1100px){
    .attendance-hero{
      grid-template-columns:1fr;
    }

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
    .attendance-process-grid,
    .attendance-metric-grid{
      grid-template-columns:1fr;
    }

    .attendance-section-title,
    .attendance-period-bar{
      flex-direction:column;
      align-items:flex-start;
    }
  }
</style>

<div class="attendance-page">
  <div class="attendance-hero">
    <div class="card">
      <div class="attendance-kicker">Attendance Workflow</div>
      <h2 style="margin-bottom:8px;">Attendance Process</h2>
      <div class="small" style="margin-bottom:12px;">
        Follow this sequence before payroll preparation to keep manpower attendance records complete, reviewed, and approved.
      </div>

      <div class="attendance-process-grid">
        <div class="attendance-process-step">
          <div class="attendance-process-step-num">1</div>
          <div style="font-weight:800; margin-bottom:6px;">Sync Biometrics</div>
          <div class="small">Pull raw logs from the ZKTeco device into attendance logs.</div>
        </div>

        <div class="attendance-process-step">
          <div class="attendance-process-step-num">2</div>
          <div style="font-weight:800; margin-bottom:6px;">Generate Timesheets</div>
          <div class="small">Build daily attendance records for the selected agency and date range.</div>
        </div>

        <div class="attendance-process-step">
          <div class="attendance-process-step-num">3</div>
          <div style="font-weight:800; margin-bottom:6px;">Agency Submission</div>
          <div class="small">Agency reviews manpower attendance and submits it to the Operator.</div>
        </div>

        <div class="attendance-process-step is-final">
          <div class="attendance-process-step-num">4</div>
          <div style="font-weight:800; margin-bottom:6px;">Operator Approval</div>
          <div class="small">Approved attendance becomes ready for payroll preparation.</div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="attendance-section-title">
        <div>
          <h2 style="margin:0 0 6px;">Selected Period</h2>
          <div class="small">Current working context for logs, timesheets, and approval.</div>
        </div>
        <span class="badge"><?= e($attendanceWorkflowLabel) ?></span>
      </div>

      <div class="attendance-summary-grid">
        <div class="attendance-mini-stat">
          <div class="small">Agency</div>
          <div class="attendance-mini-stat-value" style="font-size:16px;"><?= e($selectedAgencyName) ?></div>
        </div>

        <div class="attendance-mini-stat">
          <div class="small">Date Range</div>
          <div class="attendance-mini-stat-value" style="font-size:16px;"><?= e($periodLabel) ?></div>
        </div>

        <div class="attendance-mini-stat">
          <div class="small">Current Stage</div>
          <div class="attendance-mini-stat-value" style="font-size:16px;"><?= e($attendanceWorkflowLabel) ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="grid grid-2">
    <div class="card">
      <h2>Attendance Filter</h2>

      <form method="get" action="<?= e(Response::url('/attendance')) ?>">
        <?php if (is_role('agency')): ?>
          <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
          <div class="small" style="margin-bottom:10px;">
            Agency:
            <b><?= e($selectedAgencyName) ?></b>
          </div>
        <?php else: ?>
          <div class="small" style="margin-bottom:10px; color:#64748b;">
            Use the <strong>Agency</strong> control in the top bar to choose an agency.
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

        <button class="btn primary" type="submit">Apply Filter</button>
      </form>
    </div>

    <div class="card">
      <h2>Attendance Workflow Status</h2>

      <div class="small" style="margin-bottom:10px;">
        Current Stage: <b><?= e($attendanceWorkflowLabel) ?></b>
      </div>

      <div style="display:grid; gap:10px;">
        <?php foreach ($workflowSteps as $step): ?>
          <?php
            $rank = $stageOrder[$step['key']] ?? 1;
            $isDone = !empty($step['time']);
            $isActive = $currentStageRank === $rank;
            $bg = $isDone ? '#ecfdf5' : ($isActive ? '#eff6ff' : '#f8fafc');
            $border = $isDone ? '#86efac' : ($isActive ? '#93c5fd' : '#e5e7eb');
          ?>
          <div style="padding:12px 14px; border:1px solid <?= e($border) ?>; border-radius:14px; background:<?= e($bg) ?>;">
            <div style="font-weight:800;"><?= e($step['label']) ?></div>
            <div class="small" style="margin-top:4px;">
              <?= !empty($step['time']) ? 'Completed: ' . e((string)$step['time']) : ($isActive ? 'Current stage' : 'Waiting') ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="grid grid-2">
    <?php if ($canSyncAttendance): ?>
      <div class="card">
        <div class="attendance-section-title">
          <div>
            <h2 style="margin:0 0 6px;">Sync ZKTeco Device</h2>
            <div class="small">Import biometric logs from your ZKTeco device into the system.</div>
          </div>
          <span class="attendance-step-chip">Step 1 of 4</span>
        </div>

        <div class="attendance-guide">
          <div style="font-weight:800; margin-bottom:8px;">Quick Guide</div>
          <div class="attendance-guide-grid small">
            <div>1. Make sure the device is powered on and connected to the same network.</div>
            <div>2. Enter the correct device IP address and port.</div>
            <div>3. Click <b>Sync Device Logs</b> to import new logs.</div>
            <div>4. After syncing, go to <b>Generate Timesheets</b> for the selected period.</div>
          </div>
        </div>

        <form method="post" action="<?= e(Response::url('/attendance/sync')) ?>">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="from" value="<?= e($from) ?>">
          <input type="hidden" name="to" value="<?= e($to) ?>">
          <?php if (!empty($agencyId)): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
          <?php endif; ?>

          <div class="row">
            <div>
              <label>Device IP Address</label>
              <input
                class="input"
                name="device_ip"
                placeholder="e.g. 192.168.1.201"
                inputmode="decimal"
                required
              >
              <div class="small" style="margin-top:6px;">Example: 192.168.1.201</div>
            </div>

            <div>
              <label>Device Port</label>
              <input
                class="input"
                type="number"
                name="device_port"
                value="4370"
                min="1"
                max="65535"
                required
              >
              <div class="small" style="margin-top:6px;">Default ZKTeco port is usually 4370.</div>
            </div>
          </div>

          <div style="height:12px"></div>

          <div class="actions">
            <button class="btn primary" type="submit">Sync Device Logs</button>
            <span class="small">Only new logs will be inserted. Duplicate logs are ignored automatically.</span>
          </div>

          <div class="attendance-tip-box">
            <div class="small">
              <b>Reminder:</b> Syncing only imports raw logs. You still need to generate timesheets for the selected date range.
            </div>
          </div>
        </form>
      </div>
    <?php else: ?>
      <div class="card">
        <h2>Attendance Summary</h2>
        <div class="small">Use the selected range to submit attendance and monitor approval status.</div>
      </div>
    <?php endif; ?>

    <?php if ($canGenerateAttendance): ?>
      <div class="card">
        <div class="attendance-section-title">
          <div>
            <h2 style="margin:0 0 6px;">Generate Timesheets</h2>
            <div class="small">Create attendance records from synced logs for the selected agency and period.</div>
          </div>
          <span class="attendance-step-chip gray">Step 2 of 4</span>
        </div>

        <form method="post" action="<?= e(Response::url('/attendance/generate-timesheets')) ?>">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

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

          <button class="btn primary" type="submit">Generate Timesheets</button>

          <div class="small" style="margin-top:10px">
            This creates or refreshes attendance records for the selected period before agency submission.
          </div>
        </form>
      </div>
    <?php else: ?>
      <div></div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="attendance-section-title">
      <div>
        <h2 style="margin:0 0 6px;">Attendance Approval Actions</h2>
        <div class="small">Selected period summary for attendance approval workflow.</div>
      </div>
      <div class="actions" style="justify-content:flex-end;">
        <?php if ($canSubmitNow): ?>
          <form method="post" action="<?= e(Response::url('/attendance/submit')) ?>" data-confirm="Submit attendance to Operator?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            <input type="hidden" name="from" value="<?= e($from) ?>">
            <input type="hidden" name="to" value="<?= e($to) ?>">
            <button class="btn primary" type="submit">Submit Attendance</button>
          </form>
        <?php endif; ?>

        <?php if ($canApproveNow): ?>
          <form method="post" action="<?= e(Response::url('/attendance/operator-approve')) ?>" data-confirm="Approve attendance as Operator?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            <input type="hidden" name="from" value="<?= e($from) ?>">
            <input type="hidden" name="to" value="<?= e($to) ?>">
            <button class="btn primary" type="submit">Approve Attendance</button>
          </form>
        <?php endif; ?>

        <?php if (!$canSubmitNow && !$canApproveNow): ?>
          <span class="small" style="opacity:.85;">No attendance workflow action available for your role at this stage.</span>
        <?php endif; ?>
      </div>
    </div>

    <div class="attendance-period-bar" style="margin-bottom:12px;">
      <div>
        <div class="small">Selected Agency</div>
        <div style="font-weight:800; margin-top:2px;"><?= e($selectedAgencyName) ?></div>
      </div>
      <div>
        <div class="small">Selected Period</div>
        <div style="font-weight:800; margin-top:2px;"><?= e($periodLabel) ?></div>
      </div>
      <div>
        <div class="small">Workflow Stage</div>
        <div style="font-weight:800; margin-top:2px;"><?= e($attendanceWorkflowLabel) ?></div>
      </div>
    </div>

    <div class="attendance-metric-grid">
      <div class="attendance-metric-card">
        <div class="small">Timesheets</div>
        <strong><?= e((string)($attendanceSummary['rows_count'] ?? 0)) ?></strong>
      </div>

      <div class="attendance-metric-card">
        <div class="small">Employees</div>
        <strong><?= e((string)($attendanceSummary['employees_count'] ?? 0)) ?></strong>
      </div>

      <div class="attendance-metric-card">
        <div class="small">Worked Hours</div>
        <strong><?= e($fmtHours((int)($attendanceSummary['total_minutes_worked'] ?? 0))) ?></strong>
      </div>

      <div class="attendance-metric-card">
        <div class="small">Late Minutes</div>
        <strong><?= e((string)($attendanceSummary['total_minutes_late'] ?? 0)) ?></strong>
      </div>

      <div class="attendance-metric-card">
        <div class="small">UT Minutes</div>
        <strong><?= e((string)($attendanceSummary['total_minutes_ut'] ?? 0)) ?></strong>
      </div>

      <div class="attendance-metric-card">
        <div class="small">OT Minutes</div>
        <strong><?= e((string)($attendanceSummary['total_minutes_ot'] ?? 0)) ?></strong>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="attendance-section-title">
      <div>
        <h2 style="margin:0 0 6px;">Timekeeping Records</h2>
        <div class="small">Daily employee attendance results generated from synced logs for the selected period.</div>
      </div>

      <div style="text-align:right;">
        <form method="get" action="<?= e(Response::url('/attendance')) ?>">
          <?php if (!empty($agencyId)): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
          <?php endif; ?>
          <input type="hidden" name="from" value="<?= e($from) ?>">
          <input type="hidden" name="to" value="<?= e($to) ?>">
          <button class="btn" type="submit">Refresh</button>
        </form>
      </div>
    </div>

    <?php if (!empty($timesheets)): ?>
      <div class="timekeeping-table-wrap">
        <table class="table responsive-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Employee</th>
              <th>Employee No</th>
              <th>Position</th>
              <th>Time In</th>
              <th>Time Out</th>
              <th>Worked Hours</th>
              <th>Late</th>
              <th>UT</th>
              <th>OT</th>
              <th>ND</th>
              <th>Rest Day</th>
              <th>Holiday</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($timesheets as $t): ?>
              <?php
                $firstName = trim((string)($t['first_name'] ?? ''));
                $lastName = trim((string)($t['last_name'] ?? ''));
                $employeeName = '';

                if ($lastName !== '' && $firstName !== '') {
                  $employeeName = $lastName . ', ' . $firstName;
                } elseif ($lastName !== '') {
                  $employeeName = $lastName;
                } elseif ($firstName !== '') {
                  $employeeName = $firstName;
                }

                $lateMinutes = (int)($t['minutes_late'] ?? 0);
                $utMinutes = (int)($t['minutes_ut'] ?? 0);
                $otMinutes = (int)($t['minutes_ot'] ?? 0);
                $ndMinutes = (int)($t['minutes_nd'] ?? 0);
                $workedMinutes = (int)($t['minutes_worked'] ?? 0);
                $isRestDay = (int)($t['is_rest_day'] ?? 0) === 1;
                $holidayType = trim((string)($t['holiday_type'] ?? ''));
              ?>
              <tr>
                <td data-label="Date"><?= e($fmtDate((string)($t['work_date'] ?? ''))) ?></td>
                <td data-label="Employee"><?= e($employeeName !== '' ? $employeeName : '-') ?></td>
                <td data-label="Employee No"><?= e((string)($t['employee_no'] ?? '-')) ?></td>
                <td data-label="Position"><?= e((string)($t['position'] ?? '-')) ?></td>
                <td data-label="Time In">
                  <span class="time-badge"><?= e($fmtTime($t['time_in'] ?? null)) ?></span>
                </td>
                <td data-label="Time Out">
                  <span class="time-badge"><?= e($fmtTime($t['time_out'] ?? null)) ?></span>
                </td>
                <td data-label="Worked Hours">
                  <span class="metric-badge"><?= e($fmtHours($workedMinutes)) ?></span>
                </td>
                <td data-label="Late">
                  <span class="metric-badge <?= $lateMinutes > 0 ? 'warn' : 'muted' ?>"><?= e((string)$lateMinutes) ?></span>
                </td>
                <td data-label="UT">
                  <span class="metric-badge <?= $utMinutes > 0 ? 'warn' : 'muted' ?>"><?= e((string)$utMinutes) ?></span>
                </td>
                <td data-label="OT">
                  <span class="metric-badge <?= $otMinutes > 0 ? 'success' : 'muted' ?>"><?= e((string)$otMinutes) ?></span>
                </td>
                <td data-label="ND">
                  <span class="metric-badge <?= $ndMinutes > 0 ? 'success' : 'muted' ?>"><?= e((string)$ndMinutes) ?></span>
                </td>
                <td data-label="Rest Day">
                  <?php if ($isRestDay): ?>
                    <span class="restday-badge">Yes</span>
                  <?php else: ?>
                    <span class="metric-badge muted">No</span>
                  <?php endif; ?>
                </td>
                <td data-label="Holiday">
                  <?php if ($holidayType !== ''): ?>
                    <span class="holiday-badge"><?= e($holidayType) ?></span>
                  <?php else: ?>
                    <span class="metric-badge muted">None</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="attendance-empty">
        <div style="font-weight:800; margin-bottom:6px;">No timekeeping records found</div>
        <div class="small">Generate timesheets for the selected agency and date range to view daily timekeeping records here.</div>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="attendance-section-title">
      <div>
        <h2 style="margin:0 0 6px;">Attendance Tools</h2>
        <div class="small">
          Review attendance records, correction requests, and BU Head approval items before payroll.
        </div>
      </div>
    </div>

    <div class="attendance-tool-grid">
      <?php if (is_role('admin','operator','agency')): ?>
        <a class="btn" href="<?= e(Response::url('/attendance/exceptions')) ?>">Attendance Exceptions</a>
      <?php endif; ?>

      <?php if (is_role('admin','operator','agency','bu_head')): ?>
        <a class="btn" href="<?= e(Response::url('/attendance/corrections')) ?>">Correction Requests</a>
      <?php endif; ?>

      <?php if (is_role('admin','operator','agency','bu_head')): ?>
        <a class="btn" href="<?= e(Response::url('/attendance/overtime')) ?>">Overtime Approvals</a>
      <?php endif; ?>

      <?php if (is_role('admin','agency','bu_head')): ?>
        <a class="btn" href="<?= e(Response::url('/attendance/dayoff')) ?>">Change Day-Off</a>
      <?php endif; ?>

      <?php if (is_role('admin','agency','bu_head')): ?>
        <a class="btn" href="<?= e(Response::url('/attendance/reliever')) ?>">Reliever Posting</a>
      <?php endif; ?>
    </div>

    <div class="small muted" style="margin-top:12px;">
      Tip: After syncing logs, generate timesheets first, then let the agency review and submit manpower attendance, and finally let the operator approve it before payroll.
    </div>
  </div>

  <div class="card">
    <div class="attendance-section-title">
      <div>
        <h2 style="margin:0 0 6px;">Recent Logs</h2>
        <div class="small">Showing up to 500 logs within the selected date range.</div>
      </div>

      <div style="text-align:right;">
        <form method="get" action="<?= e(Response::url('/attendance')) ?>">
          <?php if (!empty($agencyId)): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
          <?php endif; ?>
          <input type="hidden" name="from" value="<?= e($from) ?>">
          <input type="hidden" name="to" value="<?= e($to) ?>">
          <button class="btn" type="submit">Refresh</button>
        </form>
      </div>
    </div>

    <?php if (!empty($logs)): ?>
      <div class="attendance-log-wrap">
        <table class="table responsive-table">
          <thead>
            <tr>
              <th>Time</th>
              <th>UID</th>
              <th>Employee</th>
              <th>Employee No</th>
              <th>Device</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $l): ?>
              <?php
                $firstName = trim((string)($l['first_name'] ?? ''));
                $lastName = trim((string)($l['last_name'] ?? ''));
                $employeeName = '';

                if ($lastName !== '' && $firstName !== '') {
                  $employeeName = $lastName . ', ' . $firstName;
                } elseif ($lastName !== '') {
                  $employeeName = $lastName;
                } elseif ($firstName !== '') {
                  $employeeName = $firstName;
                }
              ?>
              <tr>
                <td data-label="Time"><?= e($fmtDateTime($l['log_time'] ?? null)) ?></td>
                <td data-label="UID"><?= e($l['biometrics_uid']) ?></td>
                <td data-label="Employee"><?= e($employeeName !== '' ? $employeeName : 'Unmapped UID') ?></td>
                <td data-label="Employee No"><?= e(($l['employee_no'] ?? '') !== '' ? $l['employee_no'] : '-') ?></td>
                <td data-label="Device"><?= e($l['device_ip'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="attendance-empty">
        <div style="font-weight:800; margin-bottom:6px;">No attendance logs found</div>
        <div class="small">Try syncing the ZKTeco device first or adjust the selected date range.</div>
      </div>
    <?php endif; ?>
  </div>
</div>