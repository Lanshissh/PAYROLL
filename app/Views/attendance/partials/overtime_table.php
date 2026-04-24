<?php
use App\Core\CSRF;
use App\Core\Response;

$rows = $rows ?? [];
$from = $from ?? '';
$to = $to ?? '';
$status = $status ?? '';
$agencyId = $agencyId ?? null;
$rowCount = count($rows);
$statusValue = trim((string)$status);
$emptyCopy = $statusValue !== ''
  ? 'No overtime requests match this status filter. Switch Status to All statuses or widen the date/agency scope.'
  : 'No overtime requests match this date range or agency scope yet.';

$fmtTime = static function (?string $value): string {
  $value = trim((string)$value);
  if ($value === '') {
    return '-';
  }

  $ts = strtotime($value);
  return $ts ? date('h:i A', $ts) : $value;
};

$statusBadgeClass = static function (string $value): string {
  return match ($value) {
    'approved' => 'success',
    'declined' => 'danger',
    'pending' => 'muted',
    default => 'warn',
  };
};

$statusLabel = static function (string $value): string {
  return match ($value) {
    'pending' => 'Pending Agency',
    'pending_bu_head' => 'Pending BU Head',
    default => ucwords(str_replace('_', ' ', $value)),
  };
};
?>

<div class="card ot-table-card">
  <div class="timekeeping-section-title">
    <div>
      <p class="ot-kicker">Live Request Queue</p>
      <h2>Overtime Requests</h2>
      <p id="overtime-live-status-text"><?= e($liveStatusText ?? 'Overtime request list updates live when requests change.') ?></p>
    </div>
    <span class="tk-badge primary"><?= e((string)$rowCount) ?> Requests</span>
  </div>

  <div class="timekeeping-table-wrap">
    <table class="table responsive-table ot-requests-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Employee</th>
          <th>OT Time</th>
          <th>OT (min)</th>
          <th>Approved</th>
          <th>Status</th>
          <th>Reason / Remarks</th>
          <th>Action</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($rows as $r): ?>
        <?php
          $st = strtolower((string)($r['status'] ?? 'pending_bu_head'));
          $displayReason = trim((string)($r['reason'] ?? ''));
          $displayRemarks = trim((string)($r['remarks'] ?? ''));
          $displayNote = $displayReason !== '' ? $displayReason : ($displayRemarks !== '' ? $displayRemarks : '-');
          $canSubmit = is_role('agency','admin') && $st === 'pending';
          $canApprove = is_role('bu_head','admin') && $st === 'pending_bu_head';
        ?>
        <tr>
          <td data-label="Date"><?= e($r['work_date'] ?? '') ?></td>
          <td data-label="Employee">
            <strong><?= e(trim(($r['last_name'] ?? '').', '.($r['first_name'] ?? ''))) ?></strong>
          </td>
          <td data-label="OT Time">
            <?php if (!empty($r['start_time']) || !empty($r['end_time'])): ?>
              <?= e($fmtTime($r['start_time'] ?? null)) ?> - <?= e($fmtTime($r['end_time'] ?? null)) ?>
            <?php else: ?>
              -
            <?php endif; ?>
          </td>
          <td data-label="OT (min)"><?= e((string)($r['minutes_ot'] ?? 0)) ?></td>
          <td data-label="Approved"><?= e((string)($r['approved_minutes'] ?? 0)) ?></td>
          <td data-label="Status">
            <span class="tk-badge <?= e($statusBadgeClass($st)) ?>"><?= e($statusLabel($st)) ?></span>
          </td>
          <td data-label="Reason / Remarks" class="ot-note-cell">
            <?= e($displayNote) ?>

            <?php if ($displayRemarks !== '' && $displayRemarks !== $displayReason): ?>
              <div class="small ot-review-note">
                <strong>Review Remarks:</strong> <?= e($displayRemarks) ?>
              </div>
            <?php endif; ?>
          </td>

          <td data-label="Action" class="ot-actions-cell">
            <?php if ($canSubmit): ?>
              <form method="post" action="<?= e(Response::url('/attendance/review-overtime')) ?>">
                <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                <input type="hidden" name="id" value="<?= e((string)$r['id']) ?>">
                <input type="hidden" name="action" value="submit">
                <input type="hidden" name="from" value="<?= e($from) ?>">
                <input type="hidden" name="to" value="<?= e($to) ?>">
                <input type="hidden" name="status" value="<?= e((string)$status) ?>">
                <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">
                <button class="btn primary" type="submit">Submit to BU Head</button>
              </form>
            <?php endif; ?>

            <?php if ($canApprove): ?>
              <div class="ot-action-stack">
                <button
                  class="btn primary"
                  type="button"
                  onclick="openOtRemarksModal('approve', '<?= e((string)$r['id']) ?>')"
                >
                  Approve
                </button>

                <button
                  class="btn danger"
                  type="button"
                  onclick="openOtRemarksModal('decline', '<?= e((string)$r['id']) ?>')"
                >
                  Decline
                </button>
              </div>
            <?php endif; ?>

            <?php if (!$canSubmit && !$canApprove): ?>
              <span class="small muted">
                <?php if ($st === 'pending_bu_head' && is_role('agency')): ?>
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
            <div class="timekeeping-empty">
              <strong>No overtime requests found.</strong>
              <?= e($emptyCopy) ?>
            </div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
