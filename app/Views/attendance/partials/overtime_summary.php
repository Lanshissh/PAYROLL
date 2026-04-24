<?php
$rows = $rows ?? [];
$statusCounts = is_array($statusCounts ?? null) ? $statusCounts : [];
$viewerRequestCount = count($rows);

if (array_key_exists('total', $statusCounts)) {
  $totalRequests = (int)($statusCounts['total'] ?? 0);
  $pendingBuHeadCount = (int)($statusCounts['pending_bu_head'] ?? 0);
  $approvedCount = (int)($statusCounts['approved'] ?? 0);
  $declinedCount = (int)($statusCounts['declined'] ?? 0);
} else {
  $totalRequests = $viewerRequestCount;
  $pendingBuHeadCount = 0;
  $approvedCount = 0;
  $declinedCount = 0;

  foreach ($rows as $row) {
    $rowStatus = strtolower((string)($row['status'] ?? 'pending_bu_head'));

    if ($rowStatus === 'approved') {
      $approvedCount++;
    } elseif ($rowStatus === 'declined') {
      $declinedCount++;
    } elseif ($rowStatus === 'pending_bu_head') {
      $pendingBuHeadCount++;
    }
  }
}
?>

<div class="ot-summary-grid">
  <div class="ot-mini-stat">
    <b><?= e((string)$totalRequests) ?></b>
    <span>Total</span>
  </div>
  <div class="ot-mini-stat">
    <b><?= e((string)$pendingBuHeadCount) ?></b>
    <span>For Review</span>
  </div>
  <div class="ot-mini-stat">
    <b><?= e((string)$approvedCount) ?></b>
    <span>Approved</span>
  </div>
  <div class="ot-mini-stat">
    <b><?= e((string)$declinedCount) ?></b>
    <span>Declined</span>
  </div>
</div>
