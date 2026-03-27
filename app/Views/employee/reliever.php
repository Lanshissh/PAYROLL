<?php
use App\Core\CSRF;
use App\Core\Response;

$rows = $rows ?? [];
$employee = $employee ?? [];

function reliever_status_badge_class(string $status): string {
  return match ($status) {
    'approved' => 'ok',
    'declined' => 'danger',
    default => 'warn',
  };
}
?>

<div class="page-head">
  <div>
    <h1>Reliever Posting Request</h1>
    <div class="small">Submit a reliever request when you need someone to cover your scheduled duty.</div>
  </div>
</div>

<?php if (flash_has('error')): ?>
  <div class="alert error"><?= e(flash_get('error')) ?></div>
<?php endif; ?>
<?php if (flash_has('success')): ?>
  <div class="alert success"><?= e(flash_get('success')) ?></div>
<?php endif; ?>

<div class="grid grid-2" style="align-items:start;">
  <div class="card">
    <h2 style="margin-top:0;">Request Reliever</h2>

    <div class="small" style="margin-bottom:10px;">
      Current Schedule:
      <b>
        <?= e(($employee['shift_start'] ?? '-') . ' - ' . ($employee['shift_end'] ?? '-')) ?>
      </b>
      | Rest Days:
      <b><?= e($employee['rest_days'] ?? '-') ?></b>
    </div>

    <form method="post" action="<?= e(Response::url('/employee/reliever/store')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

      <label>Duty Date</label>
      <input
        class="input"
        type="date"
        name="duty_date"
        min="<?= e(date('Y-m-d')) ?>"
        required
      >

      <label>Reliever Name</label>
      <input
        class="input"
        name="reliever_name"
        placeholder="Enter reliever full name"
        required
      >

      <label>Reliever Contact</label>
      <input
        class="input"
        name="reliever_contact"
        placeholder="Enter reliever contact number"
        required
      >

      <label>Reason</label>
      <textarea
        class="input"
        name="reason"
        rows="4"
        placeholder="Explain why you need a reliever..."
        required
      ></textarea>

      <div class="actions" style="margin-top:14px;">
        <button class="btn primary" type="submit">Submit Request</button>
      </div>
    </form>
  </div>

  <div class="card">
    <h2 style="margin-top:0;">Approval Flow</h2>
    <div class="small">Your reliever posting request follows this flow:</div>

    <ul style="margin-top:8px; padding-left:18px;">
      <li>You submit the reliever details and duty date.</li>
      <li>BU Head reviews the reliever request.</li>
      <li>Approved requests are recognized as cleared coverage.</li>
      <li>Declined requests mean you need a different arrangement.</li>
    </ul>
  </div>
</div>

<div style="height:14px;"></div>

<div class="card">
  <h2 style="margin-top:0;">Request History</h2>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:130px;">Duty Date</th>
          <th style="min-width:180px;">Reliever Name</th>
          <th style="min-width:150px;">Contact</th>
          <th style="min-width:120px;">Status</th>
          <th style="min-width:220px;">Reason</th>
          <th style="min-width:220px;">Remarks</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr>
            <td colspan="6" class="small" style="text-align:center;">No reliever requests yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <?php $status = strtolower((string)($r['status'] ?? 'pending')); ?>
            <tr>
              <td data-label="Duty Date"><?= e($r['duty_date'] ?? '-') ?></td>
              <td data-label="Reliever Name"><?= e($r['reliever_name'] ?? '-') ?></td>
              <td data-label="Contact"><?= e($r['reliever_contact'] ?? '-') ?></td>
              <td data-label="Status">
                <span class="badge <?= e(reliever_status_badge_class($status)) ?>"><?= e($status) ?></span>
              </td>
              <td data-label="Reason"><?= e($r['reason'] ?? '-') ?></td>
              <td data-label="Remarks"><?= e($r['remarks'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>