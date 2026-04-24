<?php
$rows = $rows ?? [];
$statusCounts = is_array($statusCounts ?? null) ? $statusCounts : [];
$viewerRequestCount = count($rows);

if (array_key_exists('total', $statusCounts)) {
  $totalRequests = (int)($statusCounts['total'] ?? 0);
  $pendingCount = (int)($statusCounts['pending'] ?? 0);
  $approvedCount = (int)($statusCounts['approved'] ?? 0);
  $declinedCount = (int)($statusCounts['declined'] ?? 0);
} else {
  $totalRequests = $viewerRequestCount;
  $pendingCount = 0;
  $approvedCount = 0;
  $declinedCount = 0;

  foreach ($rows as $row) {
    $rowStatus = strtolower((string)($row['status'] ?? 'pending'));

    if ($rowStatus === 'approved') {
      $approvedCount++;
    } elseif ($rowStatus === 'declined') {
      $declinedCount++;
    } else {
      $pendingCount++;
    }
  }
}
?>

<div class="approval-summary-grid">
  <div class="approval-mini-stat">
    <b><?= e((string)$totalRequests) ?></b>
    <span>Total</span>
  </div>
  <div class="approval-mini-stat">
    <b><?= e((string)$pendingCount) ?></b>
    <span>For Review</span>
  </div>
  <div class="approval-mini-stat">
    <b><?= e((string)$approvedCount) ?></b>
    <span>Approved</span>
  </div>
  <div class="approval-mini-stat">
    <b><?= e((string)$declinedCount) ?></b>
    <span>Declined</span>
  </div>
</div>
