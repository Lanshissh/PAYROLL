<?php
use App\Core\CSRF;
use App\Core\Response;
?>
<h1>Overtime Approvals</h1>

<div class="grid grid-2">
  <div class="card">
    <h2>Filter</h2>
    <form method="get" action="<?= e(Response::url('/attendance/overtime')) ?>">

      <?php if (is_role('admin','operator','finance','bu_head')): ?>
        <label>Agency</label>
        <select class="input" name="agency_id">
          <option value="">-- all agencies --</option>
          <?php foreach (($agencies ?? []) as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ((string)($agencyId ?? '') === (string)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?> (<?= e($a['building_name'] ?? '') ?>)
            </option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>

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

      <label>Status</label>
      <select class="input" name="status">
        <option value="pending"  <?= ($status==='pending')  ? 'selected' : '' ?>>Pending BU Head</option>
        <option value="approved" <?= ($status==='approved') ? 'selected' : '' ?>>Approved</option>
        <option value="declined" <?= ($status==='declined') ? 'selected' : '' ?>>Declined</option>
        <option value=""         <?= ($status==='' || $status===null) ? 'selected' : '' ?>>All</option>
      </select>

      <div style="height:10px"></div>
      <button class="btn primary" type="submit">Apply</button>
      <a class="btn" href="<?= e(Response::url('/attendance')) ?>">Back</a>
    </form>
  </div>

  <div class="card">
    <h2>How it works (NEW FLOW)</h2>
    <div class="small">
      <b>Agency → BU Head → Payroll</b><br><br>
      1. OT comes from timesheets<br>
      2. Agency submits OT<br>
      3. BU Head approves/declines<br>
      4. Payroll uses <b>approved OT only</b>
    </div>

    <div style="height:10px"></div>

    <?php if (is_role('admin','operator')): ?>
      <h2 style="margin-top:0;">Sync OT From Timesheets</h2>

      <form method="post" action="<?= e(Response::url('/attendance/sync-overtime')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Agency</label>
        <select class="input" name="agency_id" required>
          <option value="">-- select --</option>
          <?php foreach (App\Models\Agency::all() as $a): ?>
            <option value="<?= e((string)$a['id']) ?>">
              <?= e($a['name']) ?>
            </option>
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
        <button class="btn primary" type="submit">Sync OT</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <h2>Overtime Requests</h2>

  <table class="table">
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
    <?php foreach (($rows ?? []) as $r): ?>
      <?php
        $st = $r['status'] ?? 'pending_bu_head';

        $isPending = $st === 'pending_bu_head';
        $isApproved = $st === 'approved';

        $canSubmit = is_role('agency','admin') && $isPending;
        $canApprove = is_role('bu_head','admin') && $isPending;
      ?>
      <tr>
        <td><?= e($r['work_date']) ?></td>
        <td><?= e($r['last_name'].', '.$r['first_name']) ?></td>
        <td><?= e((string)$r['minutes_ot']) ?></td>
        <td><?= e((string)$r['approved_minutes']) ?></td>
        <td><?= e($st) ?></td>

        <td>
          <?php if ($canSubmit): ?>
            <form method="post" action="<?= e(Response::url('/attendance/review-overtime')) ?>">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$r['id']) ?>">
              <button class="btn">Submit to BU Head</button>
            </form>
          <?php endif; ?>

          <?php if ($canApprove): ?>
            <form method="post" action="<?= e(Response::url('/attendance/review-overtime')) ?>">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$r['id']) ?>">

              <button class="btn primary" name="action" value="approve">Approve</button>
              <button class="btn" name="action" value="decline">Decline</button>
            </form>
          <?php endif; ?>

          <?php if (!$canSubmit && !$canApprove): ?>
            <span class="small muted">View only</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>