<?php
use App\Core\CSRF;
use App\Core\Response;
?>

<h1>My Leaves</h1>

<?php if (flash_has('error')): ?>
  <div class="alert error"><?= e(flash_get('error')) ?></div>
<?php endif; ?>
<?php if (flash_has('success')): ?>
  <div class="alert success"><?= e(flash_get('success')) ?></div>
<?php endif; ?>

<div class="grid grid-2">
  <div class="card">
    <h2>Request Leave</h2>

    <form method="post" action="<?= e(Response::url('/employee/leaves/store')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

      <label>Type</label>
      <input class="input" name="type" placeholder="e.g. Sick Leave, Vacation Leave" required>

      <div class="row">
        <div>
          <label>From</label>
          <input class="input" type="date" name="from_date" required>
        </div>
        <div>
          <label>To</label>
          <input class="input" type="date" name="to_date" required>
        </div>
      </div>

      <label>Reason</label>
      <textarea class="input" name="reason" rows="3" required></textarea>

      <div style="height:10px"></div>
      <button class="btn primary" type="submit">Submit</button>
    </form>
  </div>

  <div class="card">
    <h2>My Requests</h2>

    <div class="small" style="margin-bottom:10px;">
      Leave requests are tracked here so you can monitor their status.
    </div>

    <div class="table-wrap">
      <table class="table responsive-table">
        <thead>
          <tr>
            <th>Type</th>
            <th>From</th>
            <th>To</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (($rows ?? []) as $r): ?>
            <tr>
              <td data-label="Type"><?= e($r['leave_type'] ?? '-') ?></td>
              <td data-label="From"><?= e($r['start_date'] ?? '-') ?></td>
              <td data-label="To"><?= e($r['end_date'] ?? '-') ?></td>
              <td data-label="Status"><span class="badge"><?= e($r['status'] ?? 'pending') ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($rows)): ?>
            <tr><td colspan="4" class="muted">No leave requests yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
