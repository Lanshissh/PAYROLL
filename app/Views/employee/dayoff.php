<?php
use App\Core\CSRF;
use App\Core\Response;

$rows = $rows ?? [];
$employee = $employee ?? [];

function dayoff_status_badge_class(string $status): string {
  return match ($status) {
    'approved' => 'ok',
    'declined' => 'danger',
    default => 'warn',
  };
}

$currentRestDays = trim((string)($employee['rest_days'] ?? ''));
?>

<div class="page-head">
  <div>
    <h1>Change Day-Off Request</h1>
    <div class="small">Request a rest-day change and track its approval status.</div>
  </div>
</div>

<?php if (!empty($_SESSION['flash']['error'])): ?>
  <div class="alert error">
    <?= e($_SESSION['flash']['error']) ?>
  </div>
  <?php unset($_SESSION['flash']['error']); ?>
<?php endif; ?>

<?php if (!empty($_SESSION['flash']['success'])): ?>
  <div class="alert success">
    <?= e($_SESSION['flash']['success']) ?>
  </div>
  <?php unset($_SESSION['flash']['success']); ?>
<?php endif; ?>

<div class="grid grid-2" style="align-items:start;">
  <div class="card">
    <h2 style="margin-top:0;">Request Change</h2>

    <div class="small" style="margin-bottom:10px;">
      Current Rest Days: <b><?= e($currentRestDays !== '' ? $currentRestDays : '-') ?></b>
    </div>

    <form method="post" action="<?= e(Response::url('/employee/dayoff/store')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

      <label>Requested Rest Days</label>
      <input
        class="input"
        name="requested_rest_days"
        placeholder="e.g. Saturday,Sunday"
        required
      >

      <label>Effective Date</label>
      <input
        class="input"
        type="date"
        name="effective_date"
        min="<?= e(date('Y-m-d')) ?>"
        required
      >

      <label>Reason</label>
      <textarea
        class="input"
        name="reason"
        rows="4"
        placeholder="Explain why you need a day-off change..."
        required
      ></textarea>

      <div class="small" style="margin-top:8px;">
        Example format for rest days: <b>Saturday</b> or <b>Saturday,Sunday</b>
      </div>

      <div class="actions" style="margin-top:14px;">
        <button class="btn primary" type="submit">Submit Request</button>
      </div>
    </form>
  </div>

  <div class="card">
    <h2 style="margin-top:0;">Approval Flow</h2>
    <div class="small">Your request follows this flow:</div>

    <ul style="margin-top:8px; padding-left:18px;">
      <li>You submit the requested day-off change.</li>
      <li>BU Head reviews the request.</li>
      <li>If approved, your employee rest days are updated.</li>
      <li>If declined, your current schedule stays unchanged.</li>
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
          <th style="min-width:160px;">Current Rest Days</th>
          <th style="min-width:160px;">Requested Rest Days</th>
          <th style="min-width:130px;">Effective Date</th>
          <th style="min-width:120px;">Status</th>
          <th style="min-width:220px;">Reason</th>
          <th style="min-width:220px;">Remarks</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr>
            <td colspan="6" class="small" style="text-align:center;">No day-off change requests yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <?php $status = strtolower((string)($r['status'] ?? 'pending')); ?>
            <tr>
              <td data-label="Current Rest Days"><?= e($r['current_rest_days'] ?? '-') ?></td>
              <td data-label="Requested Rest Days"><?= e($r['requested_rest_days'] ?? '-') ?></td>
              <td data-label="Effective Date"><?= e($r['effective_date'] ?? '-') ?></td>
              <td data-label="Status">
                <span class="badge <?= e(dayoff_status_badge_class($status)) ?>"><?= e($status) ?></span>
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