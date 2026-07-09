<?php
$rows = $rows ?? [];
$status = $status ?? '';
$from = trim((string)($from ?? ''));
$to = trim((string)($to ?? ''));
$agencyId = $agencyId ?? null;
$rowCount = count($rows);
$statusValue = trim((string)$status);
$hasDateFilter = $from !== '' || $to !== '';
$emptyCopy = $statusValue !== ''
  ? 'No day-off requests match this status filter. Switch Status to All statuses or widen the date or agency scope.'
  : ($hasDateFilter ? 'No day-off requests match this date or agency scope yet.' : 'No day-off requests match this agency scope yet.');

$statusBadgeClass = static function (string $value): string {
  return match ($value) {
    'approved' => 'success',
    'declined' => 'danger',
    default => 'warn',
  };
};

$statusLabel = static function (string $value): string {
  return match ($value) {
    'pending' => 'Pending BU Head',
    default => ucwords(str_replace('_', ' ', $value)),
  };
};
?>

<div class="card approval-table-card">
  <div class="approval-section-title">
    <div>
      <p class="approval-kicker">Live Request Queue</p>
      <h2>Day-off Requests</h2>
      <p id="dayoff-live-status-text"><?= e($liveStatusText ?? 'Day-off request list updates live when requests change.') ?></p>
    </div>
    <span class="approval-badge primary"><?= e((string)$rowCount) ?> Requests</span>
  </div>

  <div class="approval-table-wrap">
    <table class="table responsive-table approval-requests-table">
      <thead>
        <tr>
          <th>Employee</th>
          <th>Employee No</th>
          <th>Rest Day To Move</th>
          <th>New Day-off</th>
          <th>New Day-off Date</th>
          <th>Status</th>
          <th>Reason / Remarks</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <?php
          $st = strtolower((string)($r['status'] ?? 'pending'));
          $displayReason = trim((string)($r['reason'] ?? ''));
          $displayRemarks = trim((string)($r['remarks'] ?? ''));
          $displayNote = $displayReason !== '' ? $displayReason : ($displayRemarks !== '' ? $displayRemarks : '-');
          $reviewerName = trim((string)($r['reviewed_by_name'] ?? ''));
          $canReview = is_role('admin','bu_head','security_head') && $st === 'pending';
          $effectiveDate = trim((string)($r['effective_date'] ?? ''));
          $effectiveDateTs = $effectiveDate !== '' ? strtotime($effectiveDate) : false;
          $effectiveDateLabel = $effectiveDateTs !== false ? date('M d, Y', $effectiveDateTs) : ($effectiveDate !== '' ? $effectiveDate : '-');
        ?>
        <tr>
          <td data-label="Employee">
            <strong><?= e(trim((string)(($r['last_name'] ?? '') . ', ' . ($r['first_name'] ?? '')))) ?></strong>
          </td>
          <td data-label="Employee No"><?= e((string)($r['employee_no'] ?? '-')) ?></td>
          <td data-label="Rest Day To Move"><?= e((string)($r['current_rest_days'] ?? '-')) ?></td>
          <td data-label="New Day-off"><?= e((string)($r['requested_rest_days'] ?? '-')) ?></td>
          <td data-label="New Day-off Date"><?= e($effectiveDateLabel) ?></td>
          <td data-label="Status">
            <span class="approval-badge <?= e($statusBadgeClass($st)) ?>"><?= e($statusLabel($st)) ?></span>
          </td>
          <td data-label="Reason / Remarks" class="approval-note-cell">
            <?php if ($st === 'declined'): ?>
              <?php if ($reviewerName !== ''): ?>
                <div class="small approval-review-note">
                  <strong>Rejected by:</strong> <?= e($reviewerName) ?>
                </div>
              <?php endif; ?>
              <div class="small approval-review-note">
                <strong>Rejection Reason:</strong> <?= e($displayRemarks !== '' ? $displayRemarks : '-') ?>
              </div>
            <?php else: ?>
              <?= e($displayNote) ?>
            <?php endif; ?>
            <?php if ($st !== 'declined' && $displayRemarks !== '' && $displayRemarks !== $displayReason): ?>
              <div class="small approval-review-note">
                <strong>Review Remarks:</strong> <?= e($displayRemarks) ?>
              </div>
            <?php endif; ?>
          </td>
          <td data-label="Action">
            <?php if ($canReview): ?>
              <div class="approval-action-stack">
                <button class="btn primary" type="button" onclick="openDayoffRemarksModal('approve', '<?= e((string)$r['id']) ?>')">Approve</button>
                <button class="btn danger" type="button" onclick="openDayoffRemarksModal('decline', '<?= e((string)$r['id']) ?>')">Decline</button>
              </div>
            <?php else: ?>
              <span class="small muted">
                <?php if ($st === 'pending' && is_role('agency')): ?>
                  Waiting for BU Head.
                <?php else: ?>
                  View only
                <?php endif; ?>
              </span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>

      <?php if (empty($rows)): ?>
        <tr>
          <td colspan="8">
            <div class="approval-empty">
              <strong>No day-off requests found.</strong>
              <?= e($emptyCopy) ?>
            </div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
