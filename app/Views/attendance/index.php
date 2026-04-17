<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\View;

$canSyncAttendance = is_role('admin', 'operator');
$canGenerateAttendance = is_role('admin', 'operator', 'agency');
$canSubmitAttendance = is_role('agency', 'admin');
$canBuHeadApproveAttendance = is_role('bu_head', 'admin');

$agencies = $agencies ?? [];
$agencyId = $agencyId ?? null;
$attendanceApproval = $attendanceApproval ?? null;
$attendanceWorkflowStage = $attendanceWorkflowStage ?? 'draft';
$attendanceWorkflowLabel = $attendanceWorkflowLabel ?? 'Draft';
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
  $canBuHeadApproveAttendance &&
  !empty($agencyId) &&
  $attendanceWorkflowStage === 'agency_submitted'
);

$canRejectNow = $canRejectNow ??
(
  $canBuHeadApproveAttendance &&
  !empty($agencyId) &&
  $attendanceWorkflowStage === 'agency_submitted'
);

$workflowSteps = $workflowSteps ?? [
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
    'label' => 'Approved by BU Head / Ready for Payroll',
    'time' => $attendanceApproval['bu_head_approved_at'] ?? null,
  ],
];

$stageOrder = $stageOrder ?? [
  'draft' => 1,
  'agency_submitted' => 2,
  'bu_head_approved' => 3,
];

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

$attendancePartialData = [
  'agencyId' => $agencyId,
  'attendanceSummary' => $attendanceSummary,
  'attendanceWorkflowLabel' => $attendanceWorkflowLabel,
  'canApproveNow' => $canApproveNow,
  'canRejectNow' => $canRejectNow,
  'canSubmitNow' => $canSubmitNow,
  'currentStageRank' => $currentStageRank,
  'fmtDateTime' => $fmtDateTime,
  'fmtHours' => $fmtHours,
  'from' => $from,
  'logs' => $logs ?? [],
  'periodLabel' => $periodLabel,
  'scheduleSummary' => $scheduleSummary,
  'selectedAgencyName' => $selectedAgencyName,
  'stageOrder' => $stageOrder,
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

  .attendance-filter-modal .modal{
    max-width:520px;
    border-radius:20px;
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
  html[data-theme="dark"] .attendance-guide,
  html[data-theme="dark"] .attendance-period-bar,
  html[data-theme="dark"] .attendance-mini-stat,
  html[data-theme="dark"] .attendance-metric-card,
  html[data-theme="dark"] .attendance-empty,
  html[data-theme="dark"] .attendance-log-wrap,
  html[data-theme="dark"] .timekeeping-table-wrap{
    border-color:#2b3546 !important;
    background:#141b26 !important;
    color:#e8edf5 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .attendance-section-title h2,
  html[data-theme="dark"] .attendance-guide > div:first-child,
  html[data-theme="dark"] .attendance-period-bar div[style*="font-weight"],
  html[data-theme="dark"] .attendance-empty div[style*="font-weight"],
  html[data-theme="dark"] .attendance-mini-stat-value,
  html[data-theme="dark"] .attendance-metric-card strong{
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .attendance-guide .small,
  html[data-theme="dark"] .attendance-live-meta,
  html[data-theme="dark"] .attendance-period-bar .small,
  html[data-theme="dark"] .attendance-empty .small{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .attendance-kicker,
  html[data-theme="dark"] .attendance-step-chip,
  html[data-theme="dark"] .time-badge{
    border-color:rgba(93,183,255,.34) !important;
    background:rgba(93,183,255,.14) !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .attendance-step-chip.gray,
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

    .attendance-filter-dates{
      grid-template-columns:1fr;
    }
  }
</style>

<div
  class="attendance-page"
  id="attendance-page"
  data-live-url="<?= e(Response::url('/attendance/live')) ?>"
  data-live-interval="10000"
  data-auto-sync-url="<?= e($canSyncAttendance ? Response::url('/attendance/auto-sync') : '') ?>"
  data-csrf="<?= e(CSRF::token()) ?>"
  data-from="<?= e((string)$from) ?>"
  data-to="<?= e((string)$to) ?>"
  data-agency-id="<?= e((string)$agencyId) ?>"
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
              <select class="input" name="agency_id">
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
        </div>

        <div class="modal-actions attendance-filter-actions">
          <button class="btn primary" type="submit">Apply Filter</button>
          <a class="btn" href="<?= e(Response::url('/attendance')) ?>">Clear</a>
        </div>
      </form>
    </div>
  </div>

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
          <div class="small">Agency reviews manpower attendance and submits it to BU Head.</div>
        </div>

        <div class="attendance-process-step is-final">
          <div class="attendance-process-step-num">4</div>
          <div style="font-weight:800; margin-bottom:6px;">BU Head Approval</div>
        <div class="small">BU Head approved attendance becomes ready for payroll preparation.</div>
        </div>
      </div>
    </div>

    <div class="card" id="attendance-selected-period">
      <?= View::capture('attendance/partials/selected_period', array_merge($attendancePartialData, [
        'liveStatusText' => $canSyncAttendance ? 'Realtime sync every 10 seconds.' : 'Auto-refresh every 10 seconds.',
        'standaloneLayout' => true,
      ])) ?>
    </div>
  </div>

  <div class="card" id="attendance-workflow-status">
    <?= View::capture('attendance/partials/workflow_status', array_merge($attendancePartialData, [
      'standaloneLayout' => true,
    ])) ?>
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

        <?php $biometricsDevices = $biometricsDevices ?? []; ?>

        <div class="attendance-guide">
          <div style="font-weight:800; margin-bottom:8px;">Quick Guide</div>
          <div class="attendance-guide-grid small">
            <div>1. Make sure the device is powered on and connected to the same network.</div>
            <div>2. Select the saved biometrics device for the building you want to sync.</div>
            <div>3. Keep this page open for realtime sync, or click <b>Sync Device Logs</b> for an immediate pull.</div>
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

          <label>Saved Biometrics Device</label>
          <select class="input" name="biometric_device_id" id="attendance_biometric_device_id">
            <option value="">-- select device --</option>
            <?php foreach ($biometricsDevices as $device): ?>
              <option
                value="<?= e((string)($device['id'] ?? '')) ?>"
                data-ip="<?= e((string)($device['ip_address'] ?? '')) ?>"
                data-port="<?= e((string)($device['port'] ?? '4370')) ?>"
              >
                <?= e((string)($device['device_name'] ?? '')) ?>
                <?= !empty($device['building_name']) ? ' - ' . e((string)$device['building_name']) : '' ?>
                <?= !empty($device['ip_address']) ? ' (' . e((string)$device['ip_address']) . ')' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="small" style="margin-top:6px;">
            Choose a biometrics device saved under Buildings. The IP address and port below will auto-fill.
          </div>

          <div style="height:12px"></div>

          <div class="row">
            <div>
              <label>Device IP Address</label>
              <input
                class="input"
                id="attendance_device_ip"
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
                id="attendance_device_port"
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
            <span class="small">Realtime sync checks active saved devices every 10 seconds. Duplicate logs are ignored automatically.</span>
          </div>

          <div class="attendance-tip-box">
            <div class="small">
              <b>Reminder:</b> Syncing only imports raw logs. You still need to generate timesheets for the selected date range.
            </div>
          </div>
        </form>

        <script>
        (function(){
          var deviceSelect = document.getElementById('attendance_biometric_device_id');
          var ipInput = document.getElementById('attendance_device_ip');
          var portInput = document.getElementById('attendance_device_port');

          if (!deviceSelect || !ipInput || !portInput) return;

          deviceSelect.addEventListener('change', function(){
            var opt = deviceSelect.options[deviceSelect.selectedIndex];
            if (!opt || !opt.value) return;
            ipInput.value = opt.getAttribute('data-ip') || '';
            portInput.value = opt.getAttribute('data-port') || '4370';
          });
        })();
        </script>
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

  <div class="card" id="attendance-approval-actions">
    <?= View::capture('attendance/partials/approval_actions', array_merge($attendancePartialData, [
      'standaloneLayout' => true,
    ])) ?>
  </div>

  <div class="card" id="attendance-recent-logs">
    <?= View::capture('attendance/partials/recent_logs', array_merge($attendancePartialData, [
      'standaloneLayout' => true,
    ])) ?>
  </div>
</div>

<script>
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
    approvalActions: 'attendance-approval-actions',
    recentLogs: 'attendance-recent-logs'
  };
  var timerId = 0;
  var isLoading = false;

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

    if (from) params.set('from', from);
    if (to) params.set('to', to);
    if (agencyId) params.set('agency_id', agencyId);
    params.set('_ts', String(Date.now()));

    return liveUrl + (liveUrl.indexOf('?') === -1 ? '?' : '&') + params.toString();
  }

  function buildAutoSyncBody(){
    var params = new URLSearchParams();
    var from = page.getAttribute('data-from') || '';
    var to = page.getAttribute('data-to') || '';
    var agencyId = page.getAttribute('data-agency-id') || '';
    var deviceSelect = document.getElementById('attendance_biometric_device_id');

    params.set('_csrf', csrfToken);
    if (from) params.set('from', from);
    if (to) params.set('to', to);
    if (agencyId) params.set('agency_id', agencyId);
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
    replaceSection('approvalActions', payload.sections.approvalActions);
    replaceSection('recentLogs', payload.sections.recentLogs);

    if (payload.live_status_text) {
      setLiveStatus(String(payload.live_status_text));
    }
  }

  function requestLivePayload(){
    if (autoSyncUrl && csrfToken) {
      setLiveStatus('Realtime sync checking...');
      return fetch(autoSyncUrl, {
        method: 'POST',
        cache: 'no-store',
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: buildAutoSyncBody()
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
