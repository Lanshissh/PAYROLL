<?php
use App\Core\CSRF;
use App\Core\Response;

$rows = $rows ?? [];
$from = $from ?? date('Y-m-01');
$to = $to ?? date('Y-m-d');
$status = $status ?? 'pending_bu_head';
$agencyId = $agencyId ?? null;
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
    'approved' => 'ok',
    'declined' => 'danger',
    default => 'warn',
  };
};
$statusLabel = static function (string $value): string {
  return match ($value) {
    'pending_bu_head' => 'Pending BU Head',
    default => ucwords(str_replace('_', ' ', $value)),
  };
};
?>
<div class="card">
  <h2>Overtime Requests</h2>

  <table class="table responsive-table">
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
        <td data-label="Employee"><?= e(trim(($r['last_name'] ?? '').', '.($r['first_name'] ?? ''))) ?></td>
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
          <span class="badge <?= e($statusBadgeClass($st)) ?>"><?= e($statusLabel($st)) ?></span>
        </td>
        <td data-label="Reason / Remarks"><?= e($displayNote) ?></td>

        <td data-label="Action">
          <?php if ($canSubmit): ?>
            <form method="post" action="<?= e(Response::url('/attendance/review-overtime')) ?>">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$r['id']) ?>">
              <input type="hidden" name="action" value="submit">
              <input type="hidden" name="from" value="<?= e($from) ?>">
              <input type="hidden" name="to" value="<?= e($to) ?>">
              <input type="hidden" name="status" value="<?= e($status) ?>">
              <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">
              <button class="btn" type="submit">Submit to BU Head</button>
            </form>
          <?php endif; ?>

          <?php if ($canApprove): ?>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button
                class="btn primary"
                type="button"
                onclick="openOtRemarksModal('approve', '<?= e((string)$r['id']) ?>')"
              >
                Approve
              </button>

              <button
                class="btn"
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

          <?php if ($displayRemarks !== '' && $displayRemarks !== $displayReason): ?>
            <div class="small" style="margin-top:6px;">
              <b>Review Remarks:</b> <?= e($displayRemarks) ?>
            </div>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>

    <?php if (empty($rows)): ?>
      <tr>
        <td colspan="8" class="small muted">No overtime requests found.</td>
      </tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>
