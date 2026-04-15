<h1>Employee Portal</h1>

<?php if (flash_has('error')): ?>
  <div class="alert error"><?= e(flash_get('error')) ?></div>
<?php endif; ?>
<?php if (flash_has('success')): ?>
  <div class="alert success"><?= e(flash_get('success')) ?></div>
<?php endif; ?>

<div class="card">
  <h2>Recent Attendance (Last 14 days)</h2>
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Time In</th>
          <th>Time Out</th>
          <th>Minutes Worked</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($recent ?? []) as $r): ?>
          <tr>
            <td data-label="Date"><?= e($r['work_date'] ?? '') ?></td>
            <td data-label="Time In"><?= e($r['time_in'] ?? '-') ?></td>
            <td data-label="Time Out"><?= e($r['time_out'] ?? '-') ?></td>
            <td data-label="Minutes Worked"><?= e((string)($r['minutes_worked'] ?? 0)) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($recent)): ?>
          <tr><td colspan="4" class="muted">No recent timesheets found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
