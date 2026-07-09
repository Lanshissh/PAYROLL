<?php
$workflowSteps = $workflowSteps ?? [];
$stageOrder = $stageOrder ?? [];
$currentStageRank = $currentStageRank ?? 1;
$attendanceApproval = $attendanceApproval ?? null;
$rejectionRemarks = trim((string)($attendanceApproval['remarks'] ?? ''));
$rejectedBy = trim((string)($attendanceApproval['reviewed_by_name'] ?? ''));
$rejectedAt = trim((string)($attendanceApproval['reviewed_at'] ?? ''));
$showRejectionNotice =
  strtolower(trim((string)($attendanceApproval['status'] ?? ''))) === 'draft' &&
  $rejectionRemarks !== '' &&
  $rejectedAt !== '';
?>
<h2>Attendance Workflow Status</h2>

<div class="small" style="margin-bottom:10px;">
  Current Stage: <b><?= e($attendanceWorkflowLabel ?? 'Draft') ?></b>
</div>

<?php if ($showRejectionNotice): ?>
  <div class="small" style="margin-bottom:10px; padding:10px 12px; border:1px solid #fecaca; border-radius:12px; background:#fef2f2; color:#7f1d1d;">
    <?php if ($rejectedBy !== ''): ?>
      <div><strong>Rejected by:</strong> <?= e($rejectedBy) ?></div>
    <?php endif; ?>
    <div><strong>Rejection Reason:</strong> <?= e($rejectionRemarks) ?></div>
  </div>
<?php endif; ?>

<div style="display:grid; gap:10px;">
  <?php foreach ($workflowSteps as $step): ?>
    <?php
      $rank = $stageOrder[$step['key']] ?? 1;
      $isDone = !empty($step['time']);
      $isActive = $currentStageRank === $rank;
      $bg = $isDone ? '#ecfdf5' : ($isActive ? '#eff6ff' : '#f8fafc');
      $border = $isDone ? '#86efac' : ($isActive ? '#93c5fd' : '#e5e7eb');
    ?>
    <div style="padding:12px 14px; border:1px solid <?= e($border) ?>; border-radius:14px; background:<?= e($bg) ?>;">
      <div style="font-weight:800;"><?= e((string)($step['label'] ?? '')) ?></div>
      <div class="small" style="margin-top:4px;">
        <?=
          !empty($step['time'])
            ? 'Completed: ' . e((string)$step['time'])
            : ($isActive ? 'Current stage' : 'Waiting')
        ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
