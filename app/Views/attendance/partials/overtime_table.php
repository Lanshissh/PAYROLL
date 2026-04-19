<?php
use App\Core\CSRF;
use App\Core\Response;

$rows = $rows ?? [];
$from = $from ?? date('Y-m-01');
$to = $to ?? date('Y-m-d');
$status = $status ?? 'pending_bu_head';
$agencyId = $agencyId ?? null;
?>
<div class="card">
  <h2>Overtime Requests</h2>

  <table class="table responsive-table">
    <thead>
      <tr>
        <th>Date</th>
        <th>Employee</th>
        <th>OT (min)</th>
        <th>Approved</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>

    <tbody>
    <?php foreach ($rows as $r): ?>
      <?php
        $st = (string)($r['status'] ?? 'pending_bu_head');

        $isPending = $st === 'pending_bu_head';
        $canSubmit = is_role('agency','admin') && $isPending;
        $canApprove = is_role('bu_head','admin') && $isPending;
      ?>
      <tr>
        <td data-label="Date"><?= e($r['work_date'] ?? '') ?></td>
        <td data-label="Employee"><?= e(trim(($r['last_name'] ?? '').', '.($r['first_name'] ?? ''))) ?></td>
        <td data-label="OT (min)"><?= e((string)($r['minutes_ot'] ?? 0)) ?></td>
        <td data-label="Approved"><?= e((string)($r['approved_minutes'] ?? 0)) ?></td>
        <td data-label="Status"><?= e($st) ?></td>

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
            <span class="small muted">View only</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>

    <?php if (empty($rows)): ?>
      <tr>
        <td colspan="6" class="small muted">No overtime requests found.</td>
      </tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>
