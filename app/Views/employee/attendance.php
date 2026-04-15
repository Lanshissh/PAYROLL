<?php use App\Core\Response; ?>

<h1>My Attendance</h1>

<div class="card">
  <form method="get" action="<?= e(Response::url('/employee/attendance')) ?>">
    <div class="row">
      <div>
        <label>From</label>
        <input class="input" type="date" name="from" value="<?= e($from ?? '') ?>">
      </div>
      <div>
        <label>To</label>
        <input class="input" type="date" name="to" value="<?= e($to ?? '') ?>">
      </div>
    </div>
    <div style="height:10px"></div>
    <button class="btn primary" type="submit">Apply</button>
  </form>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Time In</th>
          <th>Time Out</th>
          <th>Late</th>
          <th>UT</th>
          <th>OT</th>
          <th>ND</th>
          <th>Minutes</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($rows ?? []) as $r): ?>
          <tr>
            <td data-label="Date"><?= e($r['work_date'] ?? '') ?></td>
            <td data-label="Time In"><?= e($r['time_in'] ?? '-') ?></td>
            <td data-label="Time Out"><?= e($r['time_out'] ?? '-') ?></td>
            <td data-label="Late"><?= e((string)($r['late_minutes'] ?? 0)) ?></td>
            <td data-label="UT"><?= e((string)($r['ut_minutes'] ?? 0)) ?></td>
            <td data-label="OT"><?= e((string)($r['ot_minutes'] ?? 0)) ?></td>
            <td data-label="ND"><?= e((string)($r['nd_minutes'] ?? 0)) ?></td>
            <td data-label="Minutes"><?= e((string)($r['minutes_worked'] ?? 0)) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
          <tr><td colspan="8" class="muted">No records for selected date range.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
