<?php
use App\Core\Response;

$logs = $logs ?? [];
$fmtDateTime = $fmtDateTime ?? static function (?string $value): string {
  if (!$value) {
    return '-';
  }
  $ts = strtotime($value);
  return $ts ? date('M d, Y h:i A', $ts) : $value;
};
?>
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
      <input type="hidden" name="from" value="<?= e((string)($from ?? '')) ?>">
      <input type="hidden" name="to" value="<?= e((string)($to ?? '')) ?>">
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
        <?php foreach ($logs as $log): ?>
          <?php
            $firstName = trim((string)($log['first_name'] ?? ''));
            $lastName = trim((string)($log['last_name'] ?? ''));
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
            <td data-label="Time"><?= e($fmtDateTime($log['log_time'] ?? null)) ?></td>
            <td data-label="UID"><?= e((string)($log['biometrics_uid'] ?? '')) ?></td>
            <td data-label="Employee"><?= e($employeeName !== '' ? $employeeName : 'Unmapped UID') ?></td>
            <td data-label="Employee No"><?= e(($log['employee_no'] ?? '') !== '' ? (string)$log['employee_no'] : '-') ?></td>
            <td data-label="Device"><?= e((string)($log['device_ip'] ?? '')) ?></td>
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
