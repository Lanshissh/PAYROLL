<?php
use App\Core\Response;

$rows = $rows ?? [];
$agencies = $agencies ?? [];
$statusCounts = $statusCounts ?? [];
$from = $from ?? date('Y-m-01');
$to = $to ?? date('Y-m-d');
$status = $status ?? 'pending_bu_head';
$agencyId = $agencyId ?? null;

$statusValue = (string)($status ?? '');
$viewerRequestCount = count($rows);

if (array_key_exists('total', $statusCounts)) {
  $totalRequests = (int)($statusCounts['total'] ?? 0);
  $pendingAgencyCount = (int)($statusCounts['pending'] ?? 0);
  $pendingBuHeadCount = (int)($statusCounts['pending_bu_head'] ?? 0);
  $approvedCount = (int)($statusCounts['approved'] ?? 0);
  $declinedCount = (int)($statusCounts['declined'] ?? 0);
} else {
  $totalRequests = $viewerRequestCount;
  $pendingAgencyCount = 0;
  $pendingBuHeadCount = 0;
  $approvedCount = 0;
  $declinedCount = 0;

  foreach ($rows as $row) {
    $rowStatus = strtolower((string)($row['status'] ?? 'pending_bu_head'));

    if ($rowStatus === 'pending') {
      $pendingAgencyCount++;
    } elseif ($rowStatus === 'approved') {
      $approvedCount++;
    } elseif ($rowStatus === 'declined') {
      $declinedCount++;
    } elseif ($rowStatus === 'pending_bu_head') {
      $pendingBuHeadCount++;
    }
  }
}

$selectedStatusLabel = match ($statusValue) {
  'pending' => 'Pending agency submission',
  'pending_bu_head' => 'Pending BU Head',
  'approved' => 'Approved',
  'declined' => 'Declined',
  default => 'All statuses',
};

$periodLabel = trim((string)$from) !== '' && trim((string)$to) !== ''
  ? date('M d, Y', strtotime((string)$from)) . ' to ' . date('M d, Y', strtotime((string)$to))
  : 'No period selected';

$agencyScopeLabel = !empty($agencyId)
  ? 'Agency #' . (string)$agencyId
  : (is_role('agency') ? 'My agency' : 'All agencies');
$selectedAgencyName = is_role('agency') ? 'My Agency' : $agencyScopeLabel;

$buildOvertimeStatusUrl = static function (string $targetStatus) use ($from, $to, $agencyId): string {
  $query = ['status' => $targetStatus];

  if (trim((string)$from) !== '') {
    $query['from'] = (string)$from;
  }

  if (trim((string)$to) !== '') {
    $query['to'] = (string)$to;
  }

  if (!empty($agencyId)) {
    $query['agency_id'] = (string)$agencyId;
  }

  return Response::url('/attendance/overtime?' . http_build_query($query));
};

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

$otViewerReminder = null;
if ($totalRequests <= 0) {
  $otViewerReminder = [
    'tone' => 'empty',
    'title' => 'No overtime requests in this viewer',
    'body' => 'Open the OT viewer anytime to inspect requests once the agency files them or the system detects overtime in attendance.',
  ];
} elseif ($pendingAgencyCount > 0) {
  $otViewerReminder = [
    'tone' => 'draft',
    'title' => 'Some overtime requests still need agency submission',
    'body' => $pendingAgencyCount . ' request(s) are still waiting for Agency submission before BU Head can review them.',
  ];
} elseif ($pendingBuHeadCount > 0) {
  $otViewerReminder = [
    'tone' => 'review',
    'title' => 'Overtime requests are waiting for BU Head review',
    'body' => $pendingBuHeadCount . ' request(s) are ready for approval or decline.',
  ];
} elseif ($declinedCount > 0) {
  $otViewerReminder = [
    'tone' => 'declined',
    'title' => 'Some overtime requests were declined',
    'body' => $declinedCount . ' request(s) were declined and will stay out of payroll.',
  ];
} else {
  $otViewerReminder = [
    'tone' => 'approved',
    'title' => 'Overtime requests are already approved',
    'body' => $approvedCount . ' request(s) are approved and ready for payroll processing.',
  ];
}
?>

<section class="card ot-browser-card">
  <div class="timekeeping-section-title">
    <div>
      <h2 style="margin:0 0 6px;">Overtime Request Viewer</h2>
      <div class="small">Open one viewer modal to inspect requests, submit them, and review approvals without keeping the list on the dashboard.</div>
    </div>
    <span class="tk-badge primary"><?= e((string)$viewerRequestCount) ?> Shown</span>
  </div>

  <div class="ot-browser-surface">
    <div class="ot-browser-copy">
      <div>
        <div class="small">Current OT Context</div>
        <strong style="font-size:20px; line-height:1.2;"><?= e($selectedAgencyName) ?></strong>
      </div>

      <div class="ot-browser-meta">
        <span class="tk-badge"><?= e('Viewing Dates: ' . $periodLabel) ?></span>
        <span class="tk-badge"><?= e('Status: ' . $selectedStatusLabel) ?></span>
        <span class="tk-badge"><?= e((string)$viewerRequestCount . ' of ' . (string)$totalRequests) ?> Shown</span>
        <span class="tk-badge primary"><?= e((string)$pendingBuHeadCount) ?> For Review</span>
      </div>
    </div>

    <button class="btn primary ot-browser-open" type="button" onclick="openOtViewerModal('', 'Overtime Requests')">Open Overtime Request Viewer</button>
  </div>

  <div class="ot-browser-dashboard">
    <a class="ot-browser-dashboard-card is-draft" href="<?= e($buildOvertimeStatusUrl('pending')) ?>" onclick="return openOtViewerModal('pending', 'New Uploads / Drafts')">
      <div class="small">New Uploads / Drafts</div>
      <div class="ot-browser-dashboard-value"><?= e((string)$pendingAgencyCount) ?></div>
      <div class="small">Requests that still need Agency submission before BU Head can review them.</div>
    </a>

    <a class="ot-browser-dashboard-card is-review<?= is_role('bu_head', 'admin', 'security_head') && $pendingBuHeadCount > 0 ? ' has-alert' : '' ?>" href="<?= e($buildOvertimeStatusUrl('pending_bu_head')) ?>" onclick="return openOtViewerModal('pending_bu_head', 'Waiting for BU Head')">
      <div class="small">Waiting for BU Head</div>
      <div class="ot-browser-dashboard-value"><?= e((string)$pendingBuHeadCount) ?></div>
      <div class="small">Requests already routed and waiting for BU Head approval or decline.</div>
    </a>

    <a class="ot-browser-dashboard-card is-approved" href="<?= e($buildOvertimeStatusUrl('approved')) ?>" onclick="return openOtViewerModal('approved', 'Approved Requests')">
      <div class="small">Approved Requests</div>
      <div class="ot-browser-dashboard-value"><?= e((string)$approvedCount) ?></div>
      <div class="small">Approved overtime that can move forward into payroll processing.</div>
    </a>

    <a class="ot-browser-dashboard-card is-declined" href="<?= e($buildOvertimeStatusUrl('declined')) ?>" onclick="return openOtViewerModal('declined', 'Declined Requests')">
      <div class="small">Declined Requests</div>
      <div class="ot-browser-dashboard-value"><?= e((string)$declinedCount) ?></div>
      <div class="small">Requests that were reviewed and declined, so they stay out of payroll.</div>
    </a>

    <a class="ot-browser-dashboard-card is-total" href="<?= e($buildOvertimeStatusUrl('')) ?>" onclick="return openOtViewerModal('', 'All Overtime Requests')">
      <div class="small">Total Requests</div>
      <div class="ot-browser-dashboard-value"><?= e((string)$totalRequests) ?></div>
      <div class="small">All overtime requests currently visible inside this viewer scope.</div>
    </a>
  </div>

  <?php if ($otViewerReminder !== null): ?>
    <div class="ot-browser-reminder is-<?= e((string)($otViewerReminder['tone'] ?? 'empty')) ?>">
      <div class="small">Reminder Dashboard</div>
      <strong><?= e((string)($otViewerReminder['title'] ?? 'Overtime reminder')) ?></strong>
      <div class="small"><?= e((string)($otViewerReminder['body'] ?? '')) ?></div>
    </div>
  <?php endif; ?>
</section>
