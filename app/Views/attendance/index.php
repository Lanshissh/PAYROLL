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
?>
<h1>Attendance</h1>

<div class="card" style="margin-bottom:14px;">
  <h2 style="margin-bottom:8px;">Attendance Process</h2>
  <div class="small" style="margin-bottom:12px;">
    This module now follows the attendance workflow before payroll:
  </div>

  <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px;">
    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#f9fafb;">
      <div style="font-weight:700;">1. Sync Biometrics</div>
      <div class="small">Pull raw logs from the ZKTeco device into attendance logs.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#f9fafb;">
      <div style="font-weight:700;">2. Generate Timesheets</div>
      <div class="small">Build daily attendance records for the agency and date range.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#f9fafb;">
      <div style="font-weight:700;">3. Agency Submits Attendance</div>
      <div class="small">Agency sends attendance to Operator for checking.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#ecfdf5; border-color:#86efac;">
      <div style="font-weight:700;">4. Operator Approves</div>
      <div class="small">Approved attendance becomes ready for payroll preparation.</div>
    </div>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2>Attendance Filter</h2>
    <form method="get" action="<?= e(Response::url('/attendance')) ?>">
      <?php if (!is_role('agency')): ?>
        <label>Agency</label>
        <select class="input" name="agency_id">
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
          <b>
            <?php
              $agencyName = '-';
              foreach ($agencies as $a) {
                if ((string)$a['id'] === (string)$agencyId) {
                  $agencyName = $a['name'];
                  break;
                }
              }
              echo e($agencyName);
            ?>
          </b>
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

      <button class="btn primary" type="submit">Apply</button>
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
          $bg = $isDone ? '#ecfdf5' : ($isActive ? '#eff6ff' : '#f9fafb');
          $border = $isDone ? '#86efac' : ($isActive ? '#93c5fd' : '#e5e7eb');
        ?>
        <div style="padding:10px 12px; border:1px solid <?= e($border) ?>; border-radius:10px; background:<?= e($bg) ?>;">
          <div style="font-weight:700;"><?= e($step['label']) ?></div>
          <div class="small">
            <?= !empty($step['time']) ? 'Completed: ' . e((string)$step['time']) : ($isActive ? 'Current stage' : 'Waiting') ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="grid grid-2">
  <?php if ($canSyncAttendance): ?>
    <div class="card">
      <h2>Sync ZKTeco Device</h2>
      <form method="post" action="<?= e(Response::url('/attendance/sync')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <div class="row">
          <div>
            <label>Device IP</label>
            <input class="input" name="device_ip" placeholder="e.g. 192.168.1.201" required>
          </div>
          <div>
            <label>Port</label>
            <input class="input" type="number" name="device_port" value="4370">
          </div>
        </div>

        <div style="height:10px"></div>

        <button class="btn primary" type="submit">Sync Logs</button>

        <div class="small" style="margin-top:10px">
          This pulls raw logs and stores them in <code>attendance_logs</code>. Duplicate logs are ignored automatically.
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
      <h2>Generate Timesheets</h2>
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
            <b>
              <?php
                $agencyName = '-';
                foreach ($agencies as $a) {
                  if ((string)$a['id'] === (string)$agencyId) {
                    $agencyName = $a['name'];
                    break;
                  }
                }
                echo e($agencyName);
              ?>
            </b>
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

<div style="height:14px"></div>

<div class="card">
  <div class="row" style="align-items:flex-start;">
    <div>
      <h2 style="margin:0;">Attendance Approval Actions</h2>
      <div class="small" style="margin-top:6px;">
        Selected period summary for attendance approval workflow.
      </div>
    </div>

    <div style="text-align:right;">
      <div class="actions" style="justify-content:flex-end; gap:10px; flex-wrap:wrap;">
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
  </div>

  <div style="height:12px"></div>

  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:12px;">
    <div>
      <div class="small">Timesheets</div>
      <div style="font-size:22px; font-weight:700"><?= e((string)($attendanceSummary['rows_count'] ?? 0)) ?></div>
    </div>
    <div>
      <div class="small">Employees</div>
      <div style="font-size:22px; font-weight:700"><?= e((string)($attendanceSummary['employees_count'] ?? 0)) ?></div>
    </div>
    <div>
      <div class="small">Worked Hours</div>
      <div style="font-size:22px; font-weight:700"><?= e($fmtHours((int)($attendanceSummary['total_minutes_worked'] ?? 0))) ?></div>
    </div>
    <div>
      <div class="small">Late Minutes</div>
      <div style="font-size:22px; font-weight:700"><?= e((string)($attendanceSummary['total_minutes_late'] ?? 0)) ?></div>
    </div>
    <div>
      <div class="small">UT Minutes</div>
      <div style="font-size:22px; font-weight:700"><?= e((string)($attendanceSummary['total_minutes_ut'] ?? 0)) ?></div>
    </div>
    <div>
      <div class="small">OT Minutes</div>
      <div style="font-size:22px; font-weight:700"><?= e((string)($attendanceSummary['total_minutes_ot'] ?? 0)) ?></div>
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="row" style="align-items:center;">
    <div>
      <h2 style="margin:0;">Attendance Tools</h2>
      <div class="small">
        Review attendance records, correction requests, and BU Head approval requests before payroll.
      </div>
    </div>

    <div style="text-align:right;">
      <div class="actions" style="justify-content:flex-end; gap:10px; flex-wrap:wrap;">
        <?php if (is_role('admin','operator')): ?>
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
    </div>
  </div>

  <div class="small muted" style="margin-top:10px;">
    Tip: After syncing logs, generate timesheets first, then let the agency submit attendance, and finally let the operator approve it before payroll.
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="row">
    <div>
      <h2>Recent Logs</h2>
      <div class="small">Showing up to 500 logs within the selected date range.</div>
    </div>
    <div style="text-align:right">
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
      <?php if (!empty($logs)): ?>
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
            <td data-label="Time"><?= e($l['log_time']) ?></td>
            <td data-label="UID"><?= e($l['biometrics_uid']) ?></td>
            <td data-label="Employee"><?= e($employeeName !== '' ? $employeeName : 'Unmapped UID') ?></td>
            <td data-label="Employee No"><?= e(($l['employee_no'] ?? '') !== '' ? $l['employee_no'] : '-') ?></td>
            <td data-label="Device"><?= e($l['device_ip'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="5" class="small" style="text-align:center; opacity:.8;">No attendance logs found for this date range.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>