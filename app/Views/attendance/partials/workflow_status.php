<?php
$workflowSteps = $workflowSteps ?? [];
$stageOrder = $stageOrder ?? [];
$currentStageRank = $currentStageRank ?? 1;
?>
<h2>Attendance Workflow Status</h2>

<div class="small" style="margin-bottom:10px;">
  Current Stage: <b><?= e($attendanceWorkflowLabel ?? 'Draft') ?></b>
</div>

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
