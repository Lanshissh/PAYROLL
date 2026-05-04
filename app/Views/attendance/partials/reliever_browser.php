<?php
use App\Core\Response;

$rows = $rows ?? [];
$status = $status ?? '';
$from = trim((string)($from ?? ''));
$to = trim((string)($to ?? ''));
$agencies = $agencies ?? [];
$agencyId = $agencyId ?? null;
$employees = $employees ?? [];
$statusCounts = is_array($statusCounts ?? null) ? $statusCounts : [];

$statusValue = (string)$status;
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

$selectedStatusLabel = match ($statusValue) {
  'approved' => 'Approved',
  'declined' => 'Declined',
  'pending' => 'Pending BU Head',
  default => 'All statuses',
};

$fromTime = strtotime((string)$from);
$toTime = strtotime((string)$to);
if ($fromTime !== false && $toTime !== false) {
  $periodLabel = date('M d, Y', $fromTime) . ' to ' . date('M d, Y', $toTime);
} elseif ($fromTime !== false) {
  $periodLabel = 'From ' . date('M d, Y', $fromTime);
} elseif ($toTime !== false) {
  $periodLabel = 'Until ' . date('M d, Y', $toTime);
} else {
  $periodLabel = 'All dates';
}

$selectedAgencyName = is_role('agency') ? 'My Agency' : 'All accessible agencies';
foreach ($agencies as $agencyRow) {
  if ((int)($agencyRow['id'] ?? 0) !== (int)($agencyId ?? 0)) {
    continue;
  }

  $selectedAgencyName = trim((string)($agencyRow['name'] ?? ''));
  if (!empty($agencyRow['building_name'])) {
    $selectedAgencyName .= ' (' . (string)$agencyRow['building_name'] . ')';
  }
  break;
}

$employeeCount = count($employees);
$buildRelieverStatusUrl = static function (string $targetStatus) use ($from, $to, $agencyId): string {
  $query = [];

  if ($targetStatus !== '') {
    $query['status'] = $targetStatus;
  }

  if (trim((string)$from) !== '') {
    $query['from'] = (string)$from;
  }

  if (trim((string)$to) !== '') {
    $query['to'] = (string)$to;
  }

  if (!empty($agencyId)) {
    $query['agency_id'] = (string)$agencyId;
  }

  return Response::url('/attendance/reliever' . (!empty($query) ? '?' . http_build_query($query) : ''));
};

$viewerReminder = null;
if ($totalRequests <= 0) {
  $viewerReminder = [
    'tone' => 'empty',
    'title' => 'No reliever requests in this viewer',
    'body' => 'Open the reliever viewer anytime to inspect requests once the agency files them.',
  ];
} elseif ($pendingCount > 0) {
  $viewerReminder = [
    'tone' => 'pending',
    'title' => 'Reliever requests are waiting for BU Head review',
    'body' => $pendingCount . ' request(s) are queued for approval or decline.',
  ];
} elseif ($declinedCount > 0) {
  $viewerReminder = [
    'tone' => 'declined',
    'title' => 'Some reliever requests were declined',
    'body' => $declinedCount . ' request(s) were declined and need a new reliever arrangement.',
  ];
} else {
  $viewerReminder = [
    'tone' => 'approved',
    'title' => 'Reliever requests are already approved',
    'body' => $approvedCount . ' request(s) already confirm duty coverage.',
  ];
}
?>

<section class="card approval-browser-card">
  <div class="approval-section-title">
    <div>
      <h2 style="margin:0 0 6px;">Reliever Request Viewer</h2>
      <div class="small">Open one viewer modal to inspect reliever requests and review decisions without keeping the list on the dashboard.</div>
    </div>
    <span class="approval-badge primary"><?= e((string)$viewerRequestCount) ?> Shown</span>
  </div>

  <div class="approval-browser-surface">
    <div class="approval-browser-copy">
      <div>
        <div class="small">Current Request Context</div>
        <strong style="font-size:20px; line-height:1.2;"><?= e($selectedAgencyName) ?></strong>
      </div>

      <div class="approval-browser-meta">
        <span class="approval-badge"><?= e('Viewer Status: ' . $selectedStatusLabel) ?></span>
        <span class="approval-badge"><?= e('Viewing Dates: ' . $periodLabel) ?></span>
        <span class="approval-badge"><?= e((string)$viewerRequestCount . ' of ' . (string)$totalRequests . ' shown') ?></span>
        <span class="approval-badge primary"><?= e((string)$pendingCount) ?> Pending Review</span>
        <span class="approval-badge muted"><?= e((string)$employeeCount) ?> Employees Loaded</span>
      </div>
    </div>

    <button class="btn primary approval-browser-open" type="button" onclick="openRelieverViewerModal('', 'Reliever Requests')">Open Reliever Request Viewer</button>
  </div>

  <div class="approval-browser-dashboard">
    <a class="approval-browser-dashboard-card is-pending<?= is_role('bu_head', 'admin') && $pendingCount > 0 ? ' has-alert' : '' ?>" href="<?= e($buildRelieverStatusUrl('pending')) ?>" onclick="return openRelieverViewerModal('pending', 'Pending Requests')">
      <div class="small">Pending Requests</div>
      <div class="approval-browser-dashboard-value"><?= e((string)$pendingCount) ?></div>
      <div class="small">Requests already filed and waiting for BU Head review.</div>
    </a>

    <a class="approval-browser-dashboard-card is-approved" href="<?= e($buildRelieverStatusUrl('approved')) ?>" onclick="return openRelieverViewerModal('approved', 'Approved Requests')">
      <div class="small">Approved Requests</div>
      <div class="approval-browser-dashboard-value"><?= e((string)$approvedCount) ?></div>
      <div class="small">Approved requests that already confirm reliever duty coverage.</div>
    </a>

    <a class="approval-browser-dashboard-card is-declined" href="<?= e($buildRelieverStatusUrl('declined')) ?>" onclick="return openRelieverViewerModal('declined', 'Declined Requests')">
      <div class="small">Declined Requests</div>
      <div class="approval-browser-dashboard-value"><?= e((string)$declinedCount) ?></div>
      <div class="small">Declined requests that need a new reliever arrangement from the agency.</div>
    </a>

    <a class="approval-browser-dashboard-card is-total" href="<?= e($buildRelieverStatusUrl('')) ?>" onclick="return openRelieverViewerModal('', 'All Reliever Requests')">
      <div class="small">Total Requests</div>
      <div class="approval-browser-dashboard-value"><?= e((string)$totalRequests) ?></div>
      <div class="small">All reliever posting requests currently visible inside this viewer scope.</div>
    </a>
  </div>

  <?php if ($viewerReminder !== null): ?>
    <div class="approval-browser-reminder is-<?= e((string)($viewerReminder['tone'] ?? 'empty')) ?>">
      <div class="small">Reminder Dashboard</div>
      <strong><?= e((string)($viewerReminder['title'] ?? 'Reliever reminder')) ?></strong>
      <div class="small"><?= e((string)($viewerReminder['body'] ?? '')) ?></div>
    </div>
  <?php endif; ?>
</section>
