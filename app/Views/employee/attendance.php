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
    <table class="table">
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
            <td><?= e($r['work_date'] ?? '') ?></td>
            <td><?= e($r['time_in'] ?? '-') ?></td>
            <td><?= e($r['time_out'] ?? '-') ?></td>
            <td><?= e((string)($r['late_minutes'] ?? 0)) ?></td>
            <td><?= e((string)($r['ut_minutes'] ?? 0)) ?></td>
            <td><?= e((string)($r['ot_minutes'] ?? 0)) ?></td>
            <td><?= e((string)($r['nd_minutes'] ?? 0)) ?></td>
            <td><?= e((string)($r['minutes_worked'] ?? 0)) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
          <tr><td colspan="8" class="muted">No records for selected date range.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>