<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\View;

$rows = $rows ?? [];
$agencies = $agencies ?? [];
$employees = $employees ?? [];
$statusCounts = is_array($statusCounts ?? null) ? $statusCounts : [];
$from = $from ?? date('Y-m-01');
$to = $to ?? date('Y-m-d');
$status = $status ?? 'pending_bu_head';
$agencyId = $agencyId ?? null;
$liveStatusText = $liveStatusText ?? 'Overtime request list refreshes every 10 seconds.';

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
$showFilterCard = is_role('admin');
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

<style>
.ot-approvals-page {
  display: grid;
  gap: 16px;
}

.ot-hero {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(320px, .85fr);
  gap: 16px;
  align-items: stretch;
}

.ot-hero--single {
  grid-template-columns: minmax(0, 1fr);
}

.ot-approvals-page .card {
  border: 1px solid rgba(11, 31, 63, .08);
  box-shadow: 0 18px 45px rgba(15, 23, 42, .06);
}

.ot-hero-card,
.ot-filter-card,
.ot-request-card,
.ot-table-card,
.ot-browser-card {
  border-radius: 22px;
  overflow: hidden;
}

.ot-hero-card {
  position: relative;
  padding: 26px;
  color: #0b1324;
  background:
    radial-gradient(circle at top right, rgba(34, 197, 94, .22), transparent 32%),
    linear-gradient(135deg, #f7fbff 0%, #eef7f1 44%, #fff8ed 100%);
}

.ot-hero-card::after {
  content: "";
  position: absolute;
  right: -72px;
  bottom: -86px;
  width: 230px;
  height: 230px;
  border-radius: 999px;
  background: rgba(7, 89, 133, .12);
}

.ot-hero-content {
  position: relative;
  z-index: 1;
}

.ot-kicker {
  margin: 0 0 8px;
  color: #0f766e;
  font-size: .72rem;
  font-weight: 900;
  letter-spacing: .16em;
  text-transform: uppercase;
}

.ot-hero h1 {
  margin: 0;
  max-width: 720px;
  color: #0f172a;
  font-size: clamp(2rem, 4vw, 3.6rem);
  line-height: .98;
  letter-spacing: -.06em;
}

.ot-hero-lead {
  max-width: 760px;
  margin: 14px 0 0;
  color: #475569;
  font-size: 1rem;
  line-height: 1.7;
}

.ot-process-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  margin-top: 22px;
}

.ot-process-step {
  min-height: 136px;
  padding: 16px;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 18px;
  background: rgba(255, 255, 255, .72);
  backdrop-filter: blur(10px);
}

.ot-process-step-num {
  display: inline-flex;
  width: 32px;
  height: 32px;
  align-items: center;
  justify-content: center;
  margin-bottom: 12px;
  border-radius: 999px;
  color: #fff;
  background: #0f766e;
  font-weight: 900;
}

.ot-process-step strong {
  display: block;
  color: #0f172a;
}

.ot-process-step > span:not(.ot-process-step-num) {
  display: block;
  margin-top: 6px;
  color: #64748b;
  font-size: .88rem;
  line-height: 1.45;
}

.ot-summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 10px;
  margin-top: 18px;
}

.ot-mini-stat {
  padding: 14px;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 18px;
  background: rgba(255, 255, 255, .78);
}

.ot-mini-stat b {
  display: block;
  color: #0f172a;
  font-size: 1.55rem;
  line-height: 1;
}

.ot-mini-stat span {
  display: block;
  margin-top: 7px;
  color: #64748b;
  font-size: .78rem;
  font-weight: 800;
  letter-spacing: .08em;
  text-transform: uppercase;
}

.ot-filter-card {
  padding: 22px;
  background:
    linear-gradient(180deg, rgba(255,255,255,.96), rgba(248,250,252,.98)),
    radial-gradient(circle at top left, rgba(14, 165, 233, .16), transparent 35%);
}

.ot-filter-card h2,
.ot-request-card h2,
.ot-table-card h2,
.ot-browser-card h2 {
  margin: 0;
  color: #0f172a;
  letter-spacing: -.03em;
}

.ot-filter-form {
  display: grid;
  gap: 12px;
  margin-top: 16px;
}

.ot-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.ot-actions-row,
.ot-action-stack {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  align-items: center;
}

.ot-actions-row {
  margin-top: 4px;
}

.ot-filter-note,
.ot-note {
  padding: 12px 14px;
  border: 1px solid rgba(15, 118, 110, .14);
  border-radius: 16px;
  color: #475569;
  background: rgba(240, 253, 250, .82);
  font-size: .9rem;
  line-height: 1.55;
}

.ot-status-strip {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 14px;
}

.tk-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 28px;
  padding: 6px 10px;
  border-radius: 999px;
  border: 1px solid rgba(15, 23, 42, .08);
  color: #334155;
  background: #f8fafc;
  font-size: .76rem;
  font-weight: 900;
  letter-spacing: .04em;
  text-transform: uppercase;
  white-space: nowrap;
}

.tk-badge.primary {
  color: #0f766e;
  border-color: rgba(15, 118, 110, .2);
  background: #ccfbf1;
}

.tk-badge.success {
  color: #166534;
  border-color: rgba(22, 101, 52, .18);
  background: #dcfce7;
}

.tk-badge.warn {
  color: #92400e;
  border-color: rgba(146, 64, 14, .2);
  background: #fef3c7;
}

.tk-badge.danger {
  color: #991b1b;
  border-color: rgba(153, 27, 27, .18);
  background: #fee2e2;
}

.tk-badge.muted {
  color: #475569;
  background: #f1f5f9;
}

.ot-request-card,
.ot-table-card,
.ot-browser-card {
  padding: 22px;
}

.ot-request-card {
  background:
    radial-gradient(circle at bottom right, rgba(15, 118, 110, .14), transparent 34%),
    #fff;
}

.ot-browser-card {
  background: #fff;
}

.timekeeping-section-title {
  display: flex;
  gap: 16px;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 16px;
}

.timekeeping-section-title p {
  margin: 6px 0 0;
  color: #64748b;
  line-height: 1.55;
}

.ot-request-cta {
  display: flex;
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
}

.ot-request-launch {
  min-width: 138px;
}

.ot-browser-surface {
  display: flex;
  gap: 18px;
  justify-content: space-between;
  align-items: center;
  padding: 22px 20px;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 24px;
  background:
    radial-gradient(circle at top right, rgba(34, 197, 94, .18), transparent 30%),
    linear-gradient(135deg, #f7fbff 0%, #f4fbf7 48%, #fffdf5 100%);
}

.ot-browser-copy {
  display: grid;
  gap: 14px;
}

.ot-browser-meta {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.ot-browser-open {
  min-width: 300px;
  min-height: 68px;
  border-radius: 22px;
  font-size: 1rem;
  font-weight: 800;
}

.ot-browser-dashboard {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 10px;
  margin-top: 18px;
}

.ot-browser-dashboard-card {
  display: block;
  padding: 18px;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 20px;
  background: #fff;
  color: inherit;
  text-decoration: none;
  transition: transform .16s ease, box-shadow .16s ease, border-color .16s ease;
}

.ot-browser-dashboard-card:hover,
.ot-browser-dashboard-card:focus-visible {
  transform: translateY(-2px);
  box-shadow: 0 16px 30px rgba(15, 23, 42, .08);
  text-decoration: none;
}

.ot-browser-dashboard-card.is-draft {
  border-color: rgba(245, 158, 11, .35);
  background: rgba(255, 251, 235, .85);
}

.ot-browser-dashboard-card.is-review {
  border-color: rgba(59, 130, 246, .28);
  background: rgba(239, 246, 255, .88);
}

.ot-browser-dashboard-card.is-approved {
  border-color: rgba(34, 197, 94, .28);
  background: rgba(240, 253, 244, .88);
}

.ot-browser-dashboard-card.is-declined {
  border-color: rgba(244, 114, 182, .28);
  background: rgba(253, 242, 248, .88);
}

.ot-browser-dashboard-value {
  margin-top: 6px;
  color: #0f172a;
  font-size: 2rem;
  font-weight: 900;
  line-height: 1;
}

.ot-browser-reminder {
  margin-top: 18px;
  padding: 18px 20px;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 22px;
  background: #f8fafc;
}

.ot-browser-reminder strong {
  display: block;
  margin-top: 6px;
  color: #0f172a;
  font-size: 1.05rem;
}

.ot-browser-reminder.is-draft {
  border-color: rgba(245, 158, 11, .35);
  background: rgba(255, 251, 235, .82);
}

.ot-browser-reminder.is-review {
  border-color: rgba(59, 130, 246, .28);
  background: rgba(239, 246, 255, .86);
}

.ot-browser-reminder.is-approved {
  border-color: rgba(34, 197, 94, .28);
  background: rgba(240, 253, 244, .88);
}

.ot-browser-reminder.is-declined {
  border-color: rgba(244, 114, 182, .28);
  background: rgba(253, 242, 248, .86);
}

.ot-browser-reminder.is-empty {
  border-color: rgba(148, 163, 184, .28);
  background: rgba(248, 250, 252, .92);
}

.timekeeping-table-wrap {
  overflow: auto;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 18px;
  background: #fff;
}

.ot-requests-table {
  margin: 0;
}

.ot-requests-table td {
  vertical-align: top;
}

.ot-note-cell {
  max-width: 360px;
  color: #475569;
  line-height: 1.5;
}

.ot-review-note {
  margin-top: 8px;
  padding: 8px 10px;
  border-radius: 12px;
  background: #f8fafc;
}

.timekeeping-empty {
  padding: 28px;
  text-align: center;
  color: #64748b;
}

.timekeeping-empty strong {
  display: block;
  margin-bottom: 6px;
  color: #0f172a;
  font-size: 1rem;
}

.ot-request-form {
  display: grid;
  gap: 12px;
}

.ot-remarks-modal {
  position: fixed;
  inset: 0;
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 18px;
  background: rgba(15, 23, 42, .62);
  opacity: 0;
  pointer-events: none;
  transition: opacity .18s ease;
}

.ot-remarks-modal.is-open {
  opacity: 1;
  pointer-events: auto;
}

.ot-remarks-modal .modal {
  width: min(560px, 100%);
  overflow: hidden;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 24px;
  background: #fff;
  box-shadow: 0 30px 90px rgba(15, 23, 42, .28);
  transform: translateY(10px) scale(.98);
  transition: transform .18s ease;
}

.ot-remarks-modal.is-open .modal {
  transform: translateY(0) scale(1);
}

.ot-remarks-modal .modal-header,
.ot-remarks-modal .modal-actions {
  display: flex;
  gap: 12px;
  justify-content: space-between;
  align-items: center;
  padding: 18px 22px;
  border-bottom: 1px solid rgba(15, 23, 42, .08);
}

.ot-remarks-modal .modal-header h2 {
  margin: 0;
  color: #0f172a;
}

.ot-remarks-modal .modal-close {
  width: 38px;
  height: 38px;
  border: 0;
  border-radius: 999px;
  color: #0f172a;
  background: #f1f5f9;
  cursor: pointer;
  font-size: 1.4rem;
  line-height: 1;
}

.ot-remarks-modal .modal-body {
  padding: 22px;
}

.ot-remarks-modal .modal-actions {
  justify-content: flex-end;
  border-top: 1px solid rgba(15, 23, 42, .08);
  border-bottom: 0;
  background: #f8fafc;
}

.ot-remarks-modal .modal form {
  margin: 0;
}

.ot-remarks-modal.ot-request-modal .modal {
  width: min(920px, calc(100vw - 40px));
  max-width: none;
}

.ot-remarks-modal.ot-viewer-modal {
  padding: 12px;
}

.ot-remarks-modal.ot-viewer-modal .modal {
  width: min(1600px, calc(100vw - 24px));
  max-width: none;
}

.ot-remarks-modal.ot-viewer-modal .modal-body {
  padding: 16px;
}

html[data-theme="dark"] .ot-hero-card {
  color: #e5eef9;
  background:
    radial-gradient(circle at top right, rgba(20, 184, 166, .18), transparent 34%),
    linear-gradient(135deg, #0f172a 0%, #111827 48%, #1f2937 100%);
}

html[data-theme="dark"] .ot-hero h1,
html[data-theme="dark"] .ot-process-step strong,
html[data-theme="dark"] .ot-mini-stat b,
html[data-theme="dark"] .ot-filter-card h2,
html[data-theme="dark"] .ot-request-card h2,
html[data-theme="dark"] .ot-table-card h2,
html[data-theme="dark"] .ot-browser-card h2,
html[data-theme="dark"] .ot-browser-copy strong,
html[data-theme="dark"] .ot-browser-dashboard-value,
html[data-theme="dark"] .ot-browser-reminder strong,
html[data-theme="dark"] .ot-remarks-modal .modal-header h2,
html[data-theme="dark"] .timekeeping-empty strong {
  color: #f8fafc;
}

html[data-theme="dark"] .ot-hero-lead,
html[data-theme="dark"] .ot-process-step > span:not(.ot-process-step-num),
html[data-theme="dark"] .ot-mini-stat span,
html[data-theme="dark"] .timekeeping-section-title p,
html[data-theme="dark"] .ot-note-cell,
html[data-theme="dark"] .ot-browser-copy .small,
html[data-theme="dark"] .ot-browser-dashboard-card .small,
html[data-theme="dark"] .ot-browser-reminder .small,
html[data-theme="dark"] .timekeeping-empty {
  color: #cbd5e1;
}

html[data-theme="dark"] .ot-filter-card,
html[data-theme="dark"] .ot-request-card,
html[data-theme="dark"] .ot-table-card,
html[data-theme="dark"] .ot-browser-card,
html[data-theme="dark"] .ot-remarks-modal .modal {
  background: #111827;
}

html[data-theme="dark"] .ot-process-step,
html[data-theme="dark"] .ot-mini-stat,
html[data-theme="dark"] .ot-browser-dashboard-card,
html[data-theme="dark"] .ot-browser-reminder,
html[data-theme="dark"] .timekeeping-table-wrap {
  border-color: rgba(148, 163, 184, .18);
  background: rgba(15, 23, 42, .82);
}

html[data-theme="dark"] .ot-browser-surface {
  border-color: rgba(148, 163, 184, .18);
  background:
    radial-gradient(circle at top right, rgba(20, 184, 166, .16), transparent 34%),
    linear-gradient(135deg, #0f172a 0%, #111827 48%, #1f2937 100%);
}

html[data-theme="dark"] .ot-filter-note,
html[data-theme="dark"] .ot-note,
html[data-theme="dark"] .ot-review-note,
html[data-theme="dark"] .ot-remarks-modal .modal-actions,
html[data-theme="dark"] .ot-remarks-modal .modal-close {
  border-color: rgba(148, 163, 184, .18);
  color: #dbeafe;
  background: #0f172a;
}

@media (max-width: 1040px) {
  .ot-hero,
  .ot-summary-grid,
  .ot-browser-dashboard {
    grid-template-columns: 1fr;
  }

  .ot-browser-surface {
    display: grid;
  }

  .ot-browser-open {
    min-width: 0;
    width: 100%;
  }
}

@media (max-width: 760px) {
  .ot-hero-card,
  .ot-filter-card,
  .ot-request-card,
  .ot-table-card,
  .ot-browser-card {
    border-radius: 18px;
    padding: 18px;
  }

  .ot-process-grid,
  .ot-form-grid,
  .ot-browser-dashboard {
    grid-template-columns: 1fr;
  }

  .timekeeping-section-title {
    display: grid;
  }
}
</style>

<div
  id="overtime-page"
  class="ot-approvals-page"
  data-live-url="<?= e(Response::url('/attendance/overtime-live')) ?>"
  data-live-interval="10000"
  data-csrf="<?= e(CSRF::token()) ?>"
  data-from="<?= e($from) ?>"
  data-to="<?= e($to) ?>"
  data-status="<?= e($statusValue) ?>"
  data-agency-id="<?= e((string)($agencyId ?? '')) ?>"
>
  <div
    id="overtimeFilterModal"
    class="modal-overlay ot-remarks-modal"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="overtimeFilterModalTitle"
    data-modal-static="false"
  >
    <div class="modal">
      <div class="modal-header">
        <div>
          <p class="ot-kicker">Request Scope</p>
          <h2 id="overtimeFilterModalTitle">Filter Overtime Requests</h2>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close overtime filters">&times;</button>
      </div>

      <form class="ot-filter-form" method="get" action="<?= e(Response::url('/attendance/overtime')) ?>">
        <div class="modal-body">
          <div class="ot-status-strip" aria-label="Current filter summary">
            <span class="tk-badge primary"><?= e($selectedStatusLabel) ?></span>
            <span class="tk-badge muted"><?= e($periodLabel) ?></span>
            <span class="tk-badge muted"><?= e($selectedAgencyName) ?></span>
          </div>

          <?php if (is_role('agency')): ?>
            <div class="ot-filter-note">
              This board is locked to your agency. Use the date and status fields below to narrow the overtime request list.
            </div>
          <?php else: ?>
            <div class="ot-filter-note">
              Use the top-bar <strong>Agency</strong> control to switch agency scope, then apply the overtime filters below.
            </div>
            <?php if (!empty($agencyId)): ?>
              <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
            <?php endif; ?>
          <?php endif; ?>

          <div class="ot-form-grid">
            <div>
              <label>From</label>
              <input class="input" type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div>
              <label>To</label>
              <input class="input" type="date" name="to" value="<?= e($to) ?>">
            </div>
          </div>

          <div>
            <label>Status</label>
            <select class="input" name="status">
              <option value="pending" <?= ($statusValue === 'pending') ? 'selected' : '' ?>>Pending agency submission</option>
              <option value="pending_bu_head" <?= ($statusValue === 'pending_bu_head') ? 'selected' : '' ?>>Pending BU Head</option>
              <option value="approved" <?= ($statusValue === 'approved') ? 'selected' : '' ?>>Approved</option>
              <option value="declined" <?= ($statusValue === 'declined') ? 'selected' : '' ?>>Declined</option>
              <option value="" <?= ($statusValue === '') ? 'selected' : '' ?>>All statuses</option>
            </select>
          </div>
        </div>

        <div class="modal-actions">
          <a class="btn" href="<?= e(Response::url('/attendance/overtime')) ?>">Clear</a>
          <button class="btn primary" type="submit">Apply Filter</button>
        </div>
      </form>
    </div>
  </div>

  <section class="ot-hero<?= $showFilterCard ? '' : ' ot-hero--single' ?>" aria-labelledby="ot-page-title">
    <div class="card ot-hero-card">
      <div class="ot-hero-content">
        <p class="ot-kicker">Timekeeping Workflow</p>
        <h1 id="ot-page-title">Overtime Approvals</h1>
        <p class="ot-hero-lead">
          Review, approve, and track overtime requests with the same control-room flow used in Timekeeping.
          Approved OT is the only overtime that moves into payroll.
        </p>

        <div class="ot-process-grid" aria-label="Overtime approval flow">
          <div class="ot-process-step">
            <span class="ot-process-step-num">1</span>
            <strong>Agency files OT</strong>
            <span>Requests can come from detected attendance OT or a manual agency submission.</span>
          </div>
          <div class="ot-process-step">
            <span class="ot-process-step-num">2</span>
            <strong>BU Head reviews</strong>
            <span>Approval or decline requires remarks for a clean audit trail.</span>
          </div>
          <div class="ot-process-step">
            <span class="ot-process-step-num">3</span>
            <strong>Payroll reads approved</strong>
            <span>Pending or declined requests stay out of payroll computation.</span>
          </div>
        </div>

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
      </div>
    </div>

    <?php if ($showFilterCard): ?>
      <aside class="card ot-filter-card">
        <p class="ot-kicker">Request Scope</p>
        <h2>Filter Requests</h2>

        <div class="ot-status-strip" aria-label="Current filter summary">
          <span class="tk-badge primary"><?= e($selectedStatusLabel) ?></span>
          <span class="tk-badge muted"><?= e($periodLabel) ?></span>
          <span class="tk-badge muted"><?= e($agencyScopeLabel) ?></span>
        </div>

        <form class="ot-filter-form" method="get" action="<?= e(Response::url('/attendance/overtime')) ?>">
          <?php if (!is_role('agency') && !empty($agencyId)): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
          <?php endif; ?>

          <?php if (is_role('admin','bu_head')): ?>
            <div class="ot-filter-note">
              Use the <strong>Agency</strong> control in the top bar to focus this board on one agency.
            </div>
          <?php endif; ?>

          <div class="ot-form-grid">
            <div>
              <label>From</label>
              <input class="input" type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div>
              <label>To</label>
              <input class="input" type="date" name="to" value="<?= e($to) ?>">
            </div>
          </div>

          <div>
            <label>Status</label>
            <select class="input" name="status">
              <option value="pending_bu_head" <?= ($statusValue === 'pending_bu_head') ? 'selected' : '' ?>>Pending BU Head</option>
              <option value="approved" <?= ($statusValue === 'approved') ? 'selected' : '' ?>>Approved</option>
              <option value="declined" <?= ($statusValue === 'declined') ? 'selected' : '' ?>>Declined</option>
              <option value="" <?= ($statusValue === '') ? 'selected' : '' ?>>All</option>
            </select>
          </div>

          <div class="ot-actions-row">
            <button class="btn primary" type="submit">Apply Filter</button>
            <a class="btn" href="<?= e(Response::url('/attendance/overtime')) ?>">Clear</a>
            <a class="btn" href="<?= e(Response::url('/attendance')) ?>">Back</a>
          </div>
        </form>
      </aside>
    <?php endif; ?>
  </section>

  <?php if (is_role('agency')): ?>
    <section class="card ot-request-card">
      <div class="timekeeping-section-title">
        <div>
          <p class="ot-kicker">Manual Filing</p>
          <h2>New OT Request</h2>
          <p>
            File an overtime request for employees when the OT did not come from detected attendance or the schedule import.
          </p>
        </div>
        <div class="ot-request-cta">
          <span class="tk-badge primary">Agency Request</span>
          <button
            class="btn primary ot-request-launch"
            type="button"
            onclick="openOtRequestModal()"
            <?= empty($employees) ? 'disabled' : '' ?>
          >
            Request OT
          </button>
        </div>
      </div>

      <div class="ot-note">
        Use the <strong>Request OT</strong> button to open the overtime filing form in a modal.
        <?php if (empty($employees)): ?>
          No employees are available for filing right now.
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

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

      <a class="ot-browser-dashboard-card is-review" href="<?= e($buildOvertimeStatusUrl('pending_bu_head')) ?>" onclick="return openOtViewerModal('pending_bu_head', 'Waiting for BU Head')">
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
    </div>

    <?php if ($otViewerReminder !== null): ?>
      <div class="ot-browser-reminder is-<?= e((string)($otViewerReminder['tone'] ?? 'empty')) ?>">
        <div class="small">Reminder Dashboard</div>
        <strong><?= e((string)($otViewerReminder['title'] ?? 'Overtime reminder')) ?></strong>
        <div class="small"><?= e((string)($otViewerReminder['body'] ?? '')) ?></div>
      </div>
    <?php endif; ?>

    <div class="field-hint">
      Open the OT viewer first, then use the actions inside it to submit, approve, or decline overtime requests.
    </div>
  </section>
</div>

<?php if (is_role('agency')): ?>
  <div
    id="otRequestModal"
    class="modal-overlay ot-remarks-modal ot-request-modal"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="otRequestModalTitle"
  >
    <div class="modal">
      <div class="modal-header">
        <div>
          <p class="ot-kicker">Manual Filing</p>
          <h2 id="otRequestModalTitle">Request OT</h2>
        </div>
        <button class="modal-close" type="button" aria-label="Close request OT modal" onclick="closeOtRequestModal()">&times;</button>
      </div>

      <form class="ot-request-form" method="post" action="<?= e(Response::url('/attendance/submit-overtime')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="from" value="<?= e($from) ?>">
        <input type="hidden" name="to" value="<?= e($to) ?>">
        <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">

        <div class="modal-body">
          <div class="ot-form-grid">
            <div>
              <label for="otRequestEmployee">Employee</label>
              <select class="input" id="otRequestEmployee" name="employee_id" required <?= empty($employees) ? 'disabled' : '' ?>>
                <option value="">-- select employee --</option>
                <?php foreach ($employees as $emp): ?>
                  <option value="<?= e((string)$emp['id']) ?>">
                    <?= e(trim((string)($emp['employee_name'] ?? ''))) ?>
                    <?php if (!empty($emp['employee_no'])): ?>
                      - <?= e((string)$emp['employee_no']) ?>
                    <?php endif; ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php if (empty($employees)): ?>
                <div class="small muted" style="margin-top:6px;">
                  No employees available. Select or filter an agency first.
                </div>
              <?php endif; ?>
            </div>

            <div>
              <label for="otRequestWorkDate">Work Date</label>
              <input class="input" id="otRequestWorkDate" type="date" name="work_date" value="<?= e($to) ?>" required>
            </div>
          </div>

          <div class="ot-form-grid">
            <div>
              <label for="otRequestStartTime">Start Time</label>
              <input class="input" id="otRequestStartTime" type="time" name="start_time" required>
            </div>

            <div>
              <label for="otRequestEndTime">End Time</label>
              <input class="input" id="otRequestEndTime" type="time" name="end_time" required>
            </div>
          </div>

          <div>
            <label for="otRequestReason">Reason</label>
            <textarea
              class="input"
              id="otRequestReason"
              name="reason"
              rows="4"
              placeholder="Explain why overtime was needed..."
              required
            ></textarea>
          </div>
        </div>

        <div class="modal-actions">
          <button class="btn" type="button" onclick="closeOtRequestModal()">Cancel</button>
          <button class="btn primary" type="submit" <?= empty($employees) ? 'disabled' : '' ?>>Submit OT Request</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<div
  id="otViewerModal"
  class="modal-overlay ot-remarks-modal ot-viewer-modal"
  role="dialog"
  aria-modal="true"
  aria-hidden="true"
  aria-labelledby="otViewerModalTitle"
>
  <div class="modal">
    <div class="modal-header">
      <div>
        <p class="ot-kicker">Request Viewer</p>
        <h2 id="otViewerModalTitle">Overtime Requests</h2>
        <div class="small" id="otViewerModalStatusText">Open a status card to inspect a focused overtime request list.</div>
      </div>
      <button class="modal-close" type="button" aria-label="Close OT viewer modal" onclick="closeOtViewerModal()">&times;</button>
    </div>

    <div class="modal-body">
      <div id="overtime-table-section">
        <?= View::capture('attendance/partials/overtime_table', [
          'rows' => $rows,
          'from' => $from,
          'to' => $to,
          'status' => $statusValue,
          'agencyId' => $agencyId,
          'liveStatusText' => $liveStatusText,
          'standaloneLayout' => true,
        ]) ?>
      </div>
    </div>
  </div>
</div>

<div
  id="otRemarksModal"
  class="modal-overlay ot-remarks-modal"
  role="dialog"
  aria-modal="true"
  aria-hidden="true"
  aria-labelledby="otRemarksModalTitle"
>
  <div class="modal">
    <div class="modal-header">
      <div>
        <p class="ot-kicker">Review Decision</p>
        <h2 id="otRemarksModalTitle">OT Remarks</h2>
      </div>
      <button class="modal-close" type="button" aria-label="Close remarks modal" onclick="closeOtRemarksModal()">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/attendance/review-overtime')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
      <input type="hidden" name="id" id="otRemarksId" value="">
      <input type="hidden" name="action" id="otRemarksAction" value="">
      <input type="hidden" name="from" value="<?= e($from) ?>">
      <input type="hidden" name="to" value="<?= e($to) ?>">
      <input type="hidden" name="status" value="<?= e($statusValue) ?>">
      <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">

      <div class="modal-body">
        <label for="otRemarksText">Remarks</label>
        <textarea
          class="input"
          id="otRemarksText"
          name="remarks"
          rows="4"
          placeholder="Enter remarks, minimum 5 words."
          required
        ></textarea>
        <div class="small muted" style="margin-top:8px;">
          Approval and decline remarks must contain at least 5 words.
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" onclick="closeOtRemarksModal()">Cancel</button>
        <button class="btn primary" type="submit" id="otRemarksSubmitBtn">Submit</button>
      </div>
    </form>
  </div>
</div>

<script>
function openOtViewerModal(targetStatus, titleText) {
  var modal = document.getElementById('otViewerModal');
  var modalTitle = document.getElementById('otViewerModalTitle');
  var modalStatusText = document.getElementById('otViewerModalStatusText');
  var page = document.getElementById('overtime-page');
  var liveUrl = page ? (page.getAttribute('data-live-url') || '') : '';
  var csrfToken = page ? (page.getAttribute('data-csrf') || '') : '';
  var tableSection = document.getElementById('overtime-table-section');
  if (!modal) return;

  if (modalTitle && titleText) {
    modalTitle.textContent = titleText;
  } else if (modalTitle) {
    modalTitle.textContent = 'Overtime Requests';
  }

  if (modalStatusText) {
    modalStatusText.textContent = targetStatus
      ? 'Loading the selected overtime request list...'
      : 'Loading the full overtime request list...';
  }

  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');

  if (liveUrl && csrfToken && tableSection) {
    var params = new URLSearchParams();
    params.set('_csrf', csrfToken);

    if (page) {
      var from = page.getAttribute('data-from') || '';
      var to = page.getAttribute('data-to') || '';
      var agencyId = page.getAttribute('data-agency-id') || '';

      if (from) params.set('from', from);
      if (to) params.set('to', to);
      if (agencyId) params.set('agency_id', agencyId);
    }

    params.set('status', targetStatus || '');

    fetch(liveUrl, {
      method: 'POST',
      cache: 'no-store',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: params
    })
      .then(function(response) {
        if (!response.ok) {
          throw new Error('Failed to load overtime viewer list.');
        }

        return response.json();
      })
      .then(function(payload) {
        if (!payload || !payload.sections || typeof payload.sections.table !== 'string') {
          throw new Error('Invalid overtime viewer payload.');
        }

        tableSection.innerHTML = payload.sections.table;

        if (modalStatusText) {
          modalStatusText.textContent = targetStatus
            ? 'Showing the selected overtime request list.'
            : 'Showing the full overtime request list.';
        }
      })
      .catch(function() {
        if (modalStatusText) {
          modalStatusText.textContent = 'Unable to load this overtime request list right now.';
        }
      });
  }

  return false;
}

function closeOtViewerModal() {
  var modal = document.getElementById('otViewerModal');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
}

function openOtRequestModal() {
  var modal = document.getElementById('otRequestModal');
  if (!modal) return;

  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');

  window.setTimeout(function () {
    var firstField = document.getElementById('otRequestEmployee')
      || document.getElementById('otRequestWorkDate')
      || modal.querySelector('input, select, textarea, button');

    if (firstField && !firstField.disabled) {
      firstField.focus();
    }
  }, 50);
}

function closeOtRequestModal() {
  var modal = document.getElementById('otRequestModal');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
}

function openOtRemarksModal(action, id) {
  var modal = document.getElementById('otRemarksModal');
  var actionInput = document.getElementById('otRemarksAction');
  var idInput = document.getElementById('otRemarksId');
  var title = document.getElementById('otRemarksModalTitle');
  var submitBtn = document.getElementById('otRemarksSubmitBtn');
  var remarks = document.getElementById('otRemarksText');

  actionInput.value = action;
  idInput.value = id;
  remarks.value = '';
  submitBtn.classList.remove('primary', 'danger');

  if (action === 'approve') {
    title.textContent = 'Approve Overtime';
    submitBtn.textContent = 'Approve';
    submitBtn.classList.add('primary');
    remarks.placeholder = 'Enter approval remarks, minimum 5 words.';
  } else {
    title.textContent = 'Decline Overtime';
    submitBtn.textContent = 'Decline';
    submitBtn.classList.add('danger');
    remarks.placeholder = 'Enter decline remarks, minimum 5 words.';
  }

  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');

  setTimeout(function () {
    remarks.focus();
  }, 50);
}

function closeOtRemarksModal() {
  var modal = document.getElementById('otRemarksModal');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
}

document.addEventListener('keydown', function (event) {
  if (event.key === 'Escape') {
    closeOtViewerModal();
    closeOtRequestModal();
    closeOtRemarksModal();
  }
});

var otViewerModal = document.getElementById('otViewerModal');
if (otViewerModal) {
  otViewerModal.addEventListener('click', function (event) {
    if (event.target === this) {
      closeOtViewerModal();
    }
  });
}

var otRequestModal = document.getElementById('otRequestModal');
if (otRequestModal) {
  otRequestModal.addEventListener('click', function (event) {
    if (event.target === this) {
      closeOtRequestModal();
    }
  });
}

var otRemarksModal = document.getElementById('otRemarksModal');
if (otRemarksModal) {
  otRemarksModal.addEventListener('click', function (event) {
    if (event.target === this) {
      closeOtRemarksModal();
    }
  });
}

(function(){
  var page = document.getElementById('overtime-page');
  if (!page || !window.fetch || !window.URLSearchParams) return;

  var liveUrl = page.getAttribute('data-live-url') || '';
  var csrfToken = page.getAttribute('data-csrf') || '';
  var tableSection = document.getElementById('overtime-table-section');
  if (!liveUrl || !csrfToken || !tableSection) return;

  var interval = parseInt(page.getAttribute('data-live-interval') || '10000', 10);
  if (!Number.isFinite(interval) || interval < 5000) {
    interval = 10000;
  }

  var timerId = 0;
  var isLoading = false;

  function setLiveStatus(text) {
    var status = document.getElementById('overtime-live-status-text');
    if (status) {
      status.textContent = text;
    }
  }

  function schedule(delay) {
    window.clearTimeout(timerId);
    timerId = window.setTimeout(runPoll, delay);
  }

  function buildBody() {
    var params = new URLSearchParams();
    var from = page.getAttribute('data-from') || '';
    var to = page.getAttribute('data-to') || '';
    var status = page.getAttribute('data-status') || '';
    var agencyId = page.getAttribute('data-agency-id') || '';

    params.set('_csrf', csrfToken);
    if (from) params.set('from', from);
    if (to) params.set('to', to);
    params.set('status', status);
    if (agencyId) params.set('agency_id', agencyId);

    return params;
  }

  function applyPayload(payload) {
    if (!payload || typeof payload !== 'object' || !payload.sections || typeof payload.sections.table !== 'string') {
      throw new Error('Invalid OT live refresh payload.');
    }

    tableSection.innerHTML = payload.sections.table;

    if (payload.live_status_text) {
      setLiveStatus(String(payload.live_status_text));
    }
  }

  function runPoll() {
    var modal = document.querySelector('.modal-overlay.is-open');

    if (isLoading) {
      schedule(interval);
      return;
    }

    if (document.hidden) {
      schedule(interval);
      return;
    }

    if (modal && modal.classList.contains('is-open')) {
      schedule(interval);
      return;
    }

    isLoading = true;
    setLiveStatus('Refreshing OT request list...');

    fetch(liveUrl, {
      method: 'POST',
      cache: 'no-store',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: buildBody()
    })
      .then(function(response) {
        if (!response.ok) {
          throw new Error('Live OT refresh failed with status ' + response.status);
        }
        return response.json();
      })
      .then(function(payload) {
        applyPayload(payload);
      })
      .catch(function() {
        setLiveStatus('OT request list unavailable. Retrying...');
      })
      .finally(function() {
        isLoading = false;
        schedule(interval);
      });
  }

  document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
      schedule(1000);
    }
  });

  window.addEventListener('beforeunload', function() {
    window.clearTimeout(timerId);
  });

  schedule(1000);
})();
</script>
