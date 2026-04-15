<?php
?>
<div class="attendance-section-title">
  <div>
    <h2 style="margin:0 0 6px;">Selected Period</h2>
    <div class="small">Current working context for logs, timesheets, and approval.</div>
  </div>
  <span class="badge"><?= e($attendanceWorkflowLabel ?? 'Draft') ?></span>
</div>

<div class="attendance-summary-grid">
  <div class="attendance-mini-stat">
    <div class="small">Agency</div>
    <div class="attendance-mini-stat-value" style="font-size:16px;"><?= e($selectedAgencyName ?? '-') ?></div>
  </div>

  <div class="attendance-mini-stat">
    <div class="small">Date Range</div>
    <div class="attendance-mini-stat-value" style="font-size:16px;"><?= e($periodLabel ?? 'No period selected') ?></div>
  </div>

  <div class="attendance-mini-stat">
    <div class="small">Current Stage</div>
    <div class="attendance-mini-stat-value" style="font-size:16px;"><?= e($attendanceWorkflowLabel ?? 'Draft') ?></div>
  </div>
</div>

<div class="small attendance-live-meta" id="attendance-live-status-text">
  <?= e($liveStatusText ?? 'Auto-refresh every 10 seconds.') ?>
</div>
