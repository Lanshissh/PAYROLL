<?php
use App\Core\Response;

$logs = isset($logs) && is_array($logs) ? $logs : [];
$agencies = isset($agencies) && is_array($agencies) ? $agencies : [];
$buildings = isset($buildings) && is_array($buildings) ? $buildings : [];
$employeeOptions = isset($employeeOptions) && is_array($employeeOptions) ? $employeeOptions : [];
$from = (string)($from ?? '');
$to = (string)($to ?? '');
$selectedAgencyId = isset($agencyId) && $agencyId !== null ? (int)$agencyId : null;
$selectedBuildingId = isset($buildingId) && $buildingId !== null ? (int)$buildingId : null;
$selectedEmployeeId = isset($employeeId) && $employeeId !== null ? (int)$employeeId : null;
$selectedStatus = (string)($status ?? 'all');
$search = (string)($search ?? '');
$isAgencyView = (bool)($isAgencyView ?? false);
$summary = isset($summary) && is_array($summary) ? $summary : [];

if (!function_exists('attendance_log_status_label')) {
  function attendance_log_status_label(string $status): string {
    $status = trim($status) !== '' ? $status : 'pending';
    return ucwords(str_replace(['_', '-'], ' ', $status));
  }
}

if (!function_exists('attendance_log_status_class')) {
  function attendance_log_status_class(string $status): string {
    $status = strtolower(trim($status));
    if ($status === 'valid') {
      return 'attendance-log-status valid';
    }
    if ($status === 'pending' || $status === '') {
      return 'attendance-log-status pending';
    }
    if ($status === 'unmapped_uid' || str_contains($status, 'invalid') || str_contains($status, 'wrong')) {
      return 'attendance-log-status issue';
    }
    return 'attendance-log-status review';
  }
}

if (!function_exists('attendance_log_datetime')) {
  function attendance_log_datetime(?string $value): string {
    $value = trim((string)$value);
    if ($value === '') {
      return '-';
    }

    $ts = strtotime($value);
    return $ts ? date('M d, Y h:i:s A', $ts) : $value;
  }
}
?>

<style>
  .attendance-log-kpis{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:12px;
    margin-bottom:14px;
  }

  .attendance-log-kpi{
    padding:16px;
    border:1px solid #dbe5f2;
    border-radius:16px;
    background:#fff;
    box-shadow:0 12px 30px rgba(15, 23, 42, .05);
  }

  .attendance-log-kpi .label{
    color:#64748b;
    font-size:12px;
    font-weight:800;
    letter-spacing:.04em;
    text-transform:uppercase;
  }

  .attendance-log-kpi .value{
    margin-top:6px;
    color:#0f172a;
    font-size:28px;
    font-weight:900;
    line-height:1;
  }

  .attendance-log-toolbar{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:14px;
    flex-wrap:wrap;
    margin-bottom:14px;
  }

  .attendance-log-toolbar p{
    margin:4px 0 0;
    color:#64748b;
    line-height:1.45;
  }

  .attendance-log-status{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-height:28px;
    padding:0 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:800;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#1d4ed8;
    white-space:nowrap;
  }

  .attendance-log-status.valid{
    border-color:#bbf7d0;
    background:#f0fdf4;
    color:#15803d;
  }

  .attendance-log-status.pending{
    border-color:#fde68a;
    background:#fffbeb;
    color:#b45309;
  }

  .attendance-log-status.issue{
    border-color:#fecaca;
    background:#fff5f5;
    color:#b91c1c;
  }

  .attendance-log-status.review{
    border-color:#bfdbfe;
    background:#eff6ff;
    color:#1d4ed8;
  }

  .attendance-log-employee{
    display:grid;
    gap:3px;
  }

  .attendance-log-employee strong{
    font-size:14px;
  }

  .attendance-log-filter-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:14px;
  }

  .attendance-log-search{
    grid-column:1 / -1;
  }

  html[data-theme="dark"] .attendance-log-kpi{
    border-color:#334155 !important;
    background:#111827 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .attendance-log-kpi .label,
  html[data-theme="dark"] .attendance-log-toolbar p{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .attendance-log-kpi .value{
    color:#f4f7fb !important;
  }

  @media (max-width: 760px){
    .attendance-log-kpis,
    .attendance-log-filter-grid{
      grid-template-columns:1fr;
    }
  }
</style>

<div class="modal-overlay" id="attendanceLogsFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="attendanceLogsFilterTitle" data-modal-static="false">
  <div class="modal" tabindex="-1" style="max-width:680px;">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="attendanceLogsFilterTitle">Filter Attendance Logs</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">View the raw biometric punch records captured from devices.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
    </div>

    <form method="get" action="<?= e(Response::url('/attendance/logs')) ?>">
      <div class="modal-body">
        <div class="attendance-log-filter-grid">
          <div>
            <label>From</label>
            <input class="input" type="date" name="from" value="<?= e($from) ?>">
          </div>
          <div>
            <label>To</label>
            <input class="input" type="date" name="to" value="<?= e($to) ?>">
          </div>

          <?php if (!$isAgencyView): ?>
            <div>
              <label>Agency</label>
              <select class="input" name="agency_id">
                <option value="">All visible agencies</option>
                <?php foreach ($agencies as $agency): ?>
                  <?php $agency = is_array($agency) ? $agency : []; ?>
                  <option value="<?= e((string)($agency['id'] ?? '')) ?>" <?= $selectedAgencyId !== null && (int)$selectedAgencyId === (int)($agency['id'] ?? 0) ? 'selected' : '' ?>>
                    <?= e((string)($agency['name'] ?? '')) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div>
            <label>Building</label>
            <select class="input" name="building_id">
              <option value="">All visible buildings</option>
              <?php foreach ($buildings as $building): ?>
                <?php $building = is_array($building) ? $building : []; ?>
                <option value="<?= e((string)($building['id'] ?? '')) ?>" <?= $selectedBuildingId !== null && $selectedBuildingId === (int)($building['id'] ?? 0) ? 'selected' : '' ?>>
                  <?= e((string)($building['name'] ?? '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label>Status</label>
            <select class="input" name="status">
              <option value="all" <?= $selectedStatus === 'all' ? 'selected' : '' ?>>All statuses</option>
              <option value="valid" <?= $selectedStatus === 'valid' ? 'selected' : '' ?>>Valid</option>
              <option value="pending" <?= $selectedStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
              <option value="unmapped" <?= $selectedStatus === 'unmapped' ? 'selected' : '' ?>>Unmapped UID</option>
              <option value="issue" <?= $selectedStatus === 'issue' ? 'selected' : '' ?>>Issues</option>
              <option value="review" <?= $selectedStatus === 'review' ? 'selected' : '' ?>>For review</option>
            </select>
          </div>

          <div>
            <label>Employee</label>
            <select class="input" name="employee_id">
              <option value="">All visible employees</option>
              <?php foreach ($employeeOptions as $employee): ?>
                <?php $employee = is_array($employee) ? $employee : []; ?>
                <?php $employeeLabel = trim((string)($employee['employee_no'] ?? '') . ' - ' . (string)($employee['last_name'] ?? '') . ', ' . (string)($employee['first_name'] ?? '')); ?>
                <option value="<?= e((string)($employee['id'] ?? '')) ?>" <?= $selectedEmployeeId !== null && (int)$selectedEmployeeId === (int)($employee['id'] ?? 0) ? 'selected' : '' ?>>
                  <?= e($employeeLabel) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="attendance-log-search">
            <label>Search UID / device / IP</label>
            <input class="input" name="q" value="<?= e($search) ?>" placeholder="Example: 5, K40, 192.168.100.66">
          </div>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Apply Filter</button>
        <a class="btn" href="<?= e(Response::url('/attendance/logs')) ?>">Clear</a>
      </div>
    </form>
  </div>
</div>

<div class="attendance-log-kpis">
  <div class="attendance-log-kpi">
    <div class="label">Total Punches</div>
    <div class="value"><?= e((string)($summary['total'] ?? count($logs))) ?></div>
  </div>
  <div class="attendance-log-kpi">
    <div class="label">Mapped</div>
    <div class="value"><?= e((string)($summary['mapped'] ?? 0)) ?></div>
  </div>
  <div class="attendance-log-kpi">
    <div class="label">Valid</div>
    <div class="value"><?= e((string)($summary['valid'] ?? 0)) ?></div>
  </div>
  <div class="attendance-log-kpi">
    <div class="label">Needs Review</div>
    <div class="value"><?= e((string)($summary['needs_review'] ?? 0)) ?></div>
  </div>
</div>

<div class="card">
  <div class="attendance-log-toolbar">
    <div>
      <h2 style="margin-bottom:4px;">Attendance Logs</h2>
      <p>Raw biometric punches captured from the device before they are interpreted into duties and timesheets.</p>
    </div>
    <div class="small" style="opacity:.8;">
      Showing up to <?= e((string)($limit ?? 1000)) ?> latest punches for <?= e($from) ?> to <?= e($to) ?>.
    </div>
  </div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:190px;">Punch Time</th>
          <th style="min-width:210px;">Employee</th>
          <th style="min-width:110px;">UID</th>
          <th style="min-width:170px;">Device</th>
          <th style="min-width:140px;">Device IP</th>
          <th style="min-width:160px;">Building</th>
          <th style="min-width:130px;">Status</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($logs)): ?>
        <?php foreach ($logs as $row): ?>
          <?php
            $row = is_array($row) ? $row : [];
            $employeeName = trim((string)($row['last_name'] ?? '') . ', ' . (string)($row['first_name'] ?? ''));
            $employeeNo = trim((string)($row['employee_no'] ?? ''));
            $statusText = (string)($row['validation_status'] ?? 'pending');
            $buildingName = trim((string)($row['scheduled_building_name'] ?? ''));
            if ($buildingName === '') {
              $buildingName = trim((string)($row['device_building_name'] ?? ''));
            }
          ?>
          <tr>
            <td data-label="Punch Time"><strong><?= e(attendance_log_datetime((string)($row['log_time'] ?? ''))) ?></strong></td>
            <td data-label="Employee">
              <div class="attendance-log-employee">
                <strong><?= e($employeeName !== ',' && $employeeName !== '' ? $employeeName : 'Unmapped employee') ?></strong>
                <span class="small"><?= e($employeeNo !== '' ? $employeeNo : 'No employee match') ?></span>
              </div>
            </td>
            <td data-label="UID"><?= e((string)($row['display_biometrics_uid'] ?? $row['biometrics_uid'] ?? '')) ?></td>
            <td data-label="Device"><?= e((string)($row['device_name'] ?? 'Unregistered device')) ?></td>
            <td data-label="Device IP"><?= e((string)($row['device_ip'] ?? '')) ?></td>
            <td data-label="Building"><?= e($buildingName !== '' ? $buildingName : '-') ?></td>
            <td data-label="Status"><span class="<?= e(attendance_log_status_class($statusText)) ?>"><?= e(attendance_log_status_label($statusText)) ?></span></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7" style="text-align:center; padding:28px;">
            <div style="font-weight:800; margin-bottom:6px;">No biometric punches found.</div>
            <div class="small" style="opacity:.8;">Try a wider date range, a different agency, or clear the employee/status filter.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
