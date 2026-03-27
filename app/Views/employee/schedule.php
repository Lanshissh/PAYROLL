<?php
use App\Core\Response;

$employee = $employee ?? [];
?>

<h1>My Schedule</h1>

<div class="card">
  <?php if (!$employee): ?>
    <div class="small">No schedule information available.</div>
  <?php else: ?>

    <div class="grid grid-2">
      <div>
        <div class="small">Employee</div>
        <div style="font-weight:600;">
          <?= e(($employee['last_name'] ?? '') . ', ' . ($employee['first_name'] ?? '')) ?>
        </div>
      </div>

      <div>
        <div class="small">Position</div>
        <div style="font-weight:600;">
          <?= e($employee['position'] ?? '-') ?>
        </div>
      </div>

      <div>
        <div class="small">Agency</div>
        <div style="font-weight:600;">
          <?= e($employee['agency_name'] ?? '-') ?>
        </div>
      </div>

      <div>
        <div class="small">Building</div>
        <div style="font-weight:600;">
          <?= e($employee['building_name'] ?? '-') ?>
        </div>
      </div>
    </div>

    <div style="height:14px"></div>

    <div class="grid grid-3">
      <div>
        <div class="small">Shift Start</div>
        <div style="font-size:18px; font-weight:700;">
          <?= e($employee['shift_start'] ?? '-') ?>
        </div>
      </div>

      <div>
        <div class="small">Shift End</div>
        <div style="font-size:18px; font-weight:700;">
          <?= e($employee['shift_end'] ?? '-') ?>
        </div>
      </div>

      <div>
        <div class="small">Rest Days</div>
        <div style="font-size:18px; font-weight:700;">
          <?= e($employee['rest_days'] ?? '-') ?>
        </div>
      </div>
    </div>

    <div style="height:16px"></div>

    <div class="card" style="margin:0; background:#f8fafc; border:1px solid #e2e8f0;">
      <h2 style="margin-top:0;">Reliever Posting</h2>
      <div class="small" style="margin-bottom:10px;">
        If you cannot report on a scheduled work date, you can file a reliever posting request for BU Head review.
      </div>

      <div class="actions">
        <a class="btn primary" href="<?= e(Response::url('/employee/reliever')) ?>">Request Reliever</a>
      </div>
    </div>

  <?php endif; ?>
</div>

<div style="height:12px"></div>

<div class="actions">
  <a class="btn" href="<?= e(Response::url('/employee')) ?>">Back to Dashboard</a>
</div>