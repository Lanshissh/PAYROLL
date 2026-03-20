<?php
use App\Core\CSRF;
use App\Core\Response;
?>
<h1>Attendance</h1>

<div class="grid grid-2">
  <?php if (is_role('admin','operator')): ?>
  <div class="card">
    <h2>Sync ZKTeco Device</h2>
    <form method="post" action="<?= e(Response::url('/attendance/sync')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
      <div class="row">
        <div>
          <label>Device IP</label>
          <input class="input" name="device_ip" placeholder="e.g. 192.168.1.201" required>
        </div>
        <div>
          <label>Port</label>
          <input class="input" type="number" name="device_port" value="4370">
        </div>
      </div>
      <div style="height:10px"></div>
      <button class="btn primary" type="submit">Sync Logs</button>
      <div class="small" style="margin-top:10px">This pulls raw logs and stores to <code>attendance_logs</code> (INSERT IGNORE to avoid duplicates).</div>
    </form>
  </div>

  <div class="card">
    <h2>Generate Timesheets</h2>
    <form method="post" action="<?= e(Response::url('/attendance/generate-timesheets')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

      <label>Agency</label>
      <select class="input" name="agency_id" required>
        <option value="">-- select --</option>
        <?php foreach (App\Models\Agency::all() as $a): ?>
          <option value="<?= e((string)$a['id']) ?>"><?= e($a['name']) ?> (<?= e($a['building_name'] ?? '') ?>)</option>
        <?php endforeach; ?>
      </select>

      <div class="row">
        <div>
          <label>From</label>
          <input class="input" type="date" name="from" value="<?= e($from) ?>">
        </div>
        <div>
          <label>To</label>
          <input class="input" type="date" name="to" value="<?= e($to) ?>">
        </div>
      </div>

      <div style="height:10px"></div>
      <button class="btn primary" type="submit">Generate</button>
    </form>
  </div>

  <?php else: ?>

  <div class="card">
    <h2>Filter</h2>
    <form method="get" action="<?= e(Response::url('/attendance')) ?>">
      <div class="row">
        <div>
          <label>From</label>
          <input class="input" type="date" name="from" value="<?= e($from) ?>">
        </div>
        <div>
          <label>To</label>
          <input class="input" type="date" name="to" value="<?= e($to) ?>">
        </div>
      </div>
      <div style="height:10px"></div>
      <button class="btn primary" type="submit">Apply</button>
    </form>
  </div>
  <div></div>

  <?php endif; ?>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="row" style="align-items:center;">
    <div>
      <h2 style="margin:0;">Attendance Tools</h2>
      <div class="small">
        Resolve missing IN/OUT and manage manual correction requests (Operator submits, Admin approves).
      </div>
    </div>
    <div style="text-align:right;">
      <div class="actions" style="justify-content:flex-end; gap:10px;">
        <?php if (is_role('admin','operator','finance')): ?>
          <a class="btn" href="<?= e(Response::url('/attendance/exceptions')) ?>">Attendance Exceptions</a>
        <?php endif; ?>
        <a class="btn" href="<?= e(Response::url('/attendance/corrections')) ?>">Correction Requests</a>
        <a class="btn" href="<?= e(Response::url('/attendance/overtime')) ?>">Overtime Approvals</a>
      </div>
    </div>
  </div>

  <div class="small muted" style="margin-top:10px;">
    Tip: After syncing logs, run <b>Generate Timesheets</b> so exceptions show up.
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="row">
    <div>
      <h2>Recent Logs</h2>
      <div class="small">Showing up to 500 logs within date range.</div>
    </div>
    <div style="text-align:right">
      <form method="get" action="<?= e(Response::url('/attendance')) ?>">
        <input type="hidden" name="from" value="<?= e($from) ?>">
        <input type="hidden" name="to" value="<?= e($to) ?>">
        <button class="btn" type="submit">Refresh</button>
      </form>
    </div>
  </div>

  <table class="table">
    <thead><tr><th>Time</th><th>UID</th><th>Employee</th><th>Employee No</th><th>Device</th></tr></thead>
    <tbody>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td><?= e($l['log_time']) ?></td>
          <td><?= e($l['biometrics_uid']) ?></td>
          <td><?= e(trim(($l['last_name'] ?? '').', '.($l['first_name'] ?? ''))) ?: '-' ?></td>
          <td><?= e($l['employee_no'] ?? '-') ?></td>
          <td><?= e($l['device_ip'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>