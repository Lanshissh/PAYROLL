<?php
use App\Core\Response;

$viewVars = get_defined_vars();
$pendingAttendanceApprovals = is_array($viewVars['pendingAttendanceApprovals'] ?? null) ? $viewVars['pendingAttendanceApprovals'] : [];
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
?>

<div class="attendance-section-title">
  <div>
    <h2 style="margin:0 0 6px;">Attendance Approval Dashboard</h2>
    <div class="small">Submitted agency attendance waiting for review.</div>
  </div>
  <span class="badge"><?= e((string)count($pendingAttendanceApprovals)) ?> pending</span>
</div>

<?php if ($pendingAttendanceApprovals === []): ?>
  <div class="attendance-approval-empty">
    No submitted attendance is waiting for your approval.
  </div>
<?php else: ?>
  <div class="attendance-approval-dashboard-grid">
    <?php foreach ($pendingAttendanceApprovals as $approval): ?>
      <?php
        $agencyId = (int)($approval['agency_id'] ?? 0);
        $buildingId = (int)($approval['building_id'] ?? 0);
        $periodStart = (string)($approval['period_start'] ?? '');
        $periodEnd = (string)($approval['period_end'] ?? '');
        $timesheetRows = (int)($approval['timesheet_rows'] ?? 0);
        $scheduleRows = (int)($approval['schedule_rows'] ?? 0);
        $rowCount = $timesheetRows > 0 ? $timesheetRows : $scheduleRows;
        $rowLabel = $timesheetRows > 0 ? 'attendance rows' : 'schedule rows';
        $query = [
          'agency_id' => $agencyId,
          'from' => $periodStart,
          'to' => $periodEnd,
        ];
        if ($buildingId > 0) {
          $query['building_id'] = $buildingId;
        }
        $reviewUrl = Response::url('/attendance') . '?' . http_build_query($query);
      ?>
      <a class="attendance-approval-dashboard-card" href="<?= e($reviewUrl) ?>">
        <div>
          <div class="attendance-approval-dashboard-kicker">Submitted Attendance</div>
          <h3><?= e((string)($approval['agency_name'] ?? 'Agency')) ?></h3>
          <div class="small">
            <?= e((string)($approval['building_name'] ?? 'Assigned building')) ?>
          </div>
        </div>
        <div class="attendance-approval-dashboard-meta">
          <span><?= e($fmtDate($periodStart)) ?> to <?= e($fmtDate($periodEnd)) ?></span>
          <span><?= e((string)$rowCount) ?> <?= e($rowLabel) ?></span>
          <span>Submitted <?= e($fmtDateTime((string)($approval['submitted_at'] ?? ''))) ?></span>
        </div>
        <span class="btn primary attendance-approval-dashboard-open">Open Review</span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
