<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\View;

$rows = $rows ?? [];
$agencies = $agencies ?? [];
$employees = $employees ?? [];
$from = $from ?? date('Y-m-01');
$to = $to ?? date('Y-m-d');
$status = $status ?? 'pending_bu_head';
$agencyId = $agencyId ?? null;
$liveStatusText = $liveStatusText ?? 'Overtime request list refreshes every 10 seconds.';

$statusValue = (string)($status ?? '');
$totalRequests = count($rows);
$pendingOperatorCount = 0;
$approvedCount = 0;
$declinedCount = 0;

foreach ($rows as $row) {
  $rowStatus = strtolower((string)($row['status'] ?? 'pending_bu_head'));

  if ($rowStatus === 'approved') {
    $approvedCount++;
  } elseif ($rowStatus === 'declined') {
    $declinedCount++;
  } elseif ($rowStatus === 'pending_bu_head') {
    $pendingOperatorCount++;
  }
}

$selectedStatusLabel = match ($statusValue) {
  'pending' => 'Pending agency submission',
  'pending_bu_head' => 'Pending Operator',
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

.ot-approvals-page .card {
  border: 1px solid rgba(11, 31, 63, .08);
  box-shadow: 0 18px 45px rgba(15, 23, 42, .06);
}

.ot-hero-card,
.ot-filter-card,
.ot-request-card,
.ot-sync-card,
.ot-table-card {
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

.ot-process-step span {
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
.ot-sync-card h2 {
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

.ot-sync-card {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: center;
  padding: 20px;
  background:
    radial-gradient(circle at top right, rgba(234, 179, 8, .18), transparent 30%),
    #fff;
}

.ot-request-card,
.ot-table-card {
  padding: 22px;
}

.ot-request-card {
  background:
    radial-gradient(circle at bottom right, rgba(15, 118, 110, .14), transparent 34%),
    #fff;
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
html[data-theme="dark"] .ot-sync-card h2,
html[data-theme="dark"] .ot-remarks-modal .modal-header h2,
html[data-theme="dark"] .timekeeping-empty strong {
  color: #f8fafc;
}

html[data-theme="dark"] .ot-hero-lead,
html[data-theme="dark"] .ot-process-step span,
html[data-theme="dark"] .ot-mini-stat span,
html[data-theme="dark"] .timekeeping-section-title p,
html[data-theme="dark"] .ot-note-cell,
html[data-theme="dark"] .timekeeping-empty {
  color: #cbd5e1;
}

html[data-theme="dark"] .ot-filter-card,
html[data-theme="dark"] .ot-request-card,
html[data-theme="dark"] .ot-sync-card,
html[data-theme="dark"] .ot-table-card,
html[data-theme="dark"] .ot-remarks-modal .modal {
  background: #111827;
}

html[data-theme="dark"] .ot-process-step,
html[data-theme="dark"] .ot-mini-stat,
html[data-theme="dark"] .timekeeping-table-wrap {
  border-color: rgba(148, 163, 184, .18);
  background: rgba(15, 23, 42, .82);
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
  .ot-summary-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 760px) {
  .ot-hero-card,
  .ot-filter-card,
  .ot-request-card,
  .ot-sync-card,
  .ot-table-card {
    border-radius: 18px;
    padding: 18px;
  }

  .ot-process-grid,
  .ot-form-grid {
    grid-template-columns: 1fr;
  }

  .ot-sync-card,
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
  <section class="ot-hero" aria-labelledby="ot-page-title">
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
            <span>Requests can come from schedule sync or a manual agency submission.</span>
          </div>
          <div class="ot-process-step">
            <span class="ot-process-step-num">2</span>
            <strong>Operator reviews</strong>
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
            <b><?= e((string)$pendingOperatorCount) ?></b>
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

        <?php if (is_role('admin','operator')): ?>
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
            <option value="pending_bu_head" <?= ($statusValue === 'pending_bu_head') ? 'selected' : '' ?>>Pending Operator</option>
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
  </section>

  <?php if (is_role('admin','operator') && !empty($agencyId)): ?>
    <section class="card ot-sync-card">
      <div>
        <p class="ot-kicker">Schedule Sync</p>
        <h2>Pull overtime from approved schedules</h2>
        <p class="small muted">
          Use this when schedule rows already contain OT windows and the agency needs them queued for review.
        </p>
      </div>
      <form method="post" action="<?= e(Response::url('/attendance/sync-overtime')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
        <input type="hidden" name="from" value="<?= e($from) ?>">
        <input type="hidden" name="to" value="<?= e($to) ?>">
        <button class="btn primary" type="submit">Sync OT Requests</button>
      </form>
    </section>
  <?php endif; ?>

  <?php if (is_role('agency')): ?>
    <section class="card ot-request-card">
      <div class="timekeeping-section-title">
        <div>
          <p class="ot-kicker">Manual Filing</p>
          <h2>New OT Request</h2>
          <p>
            File an overtime request for employees when the OT did not come from synced attendance or the schedule import.
          </p>
        </div>
        <span class="tk-badge primary">Agency Request</span>
      </div>

      <form class="ot-request-form" method="post" action="<?= e(Response::url('/attendance/submit-overtime')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="from" value="<?= e($from) ?>">
        <input type="hidden" name="to" value="<?= e($to) ?>">
        <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">

        <div class="ot-form-grid">
          <div>
            <label>Employee</label>
            <select class="input" name="employee_id" required <?= empty($employees) ? 'disabled' : '' ?>>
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
            <label>Work Date</label>
            <input class="input" type="date" name="work_date" value="<?= e($to) ?>" required>
          </div>
        </div>

        <div class="ot-form-grid">
          <div>
            <label>Start Time</label>
            <input class="input" type="time" name="start_time" required>
          </div>

          <div>
            <label>End Time</label>
            <input class="input" type="time" name="end_time" required>
          </div>
        </div>

        <div>
          <label>Reason</label>
          <textarea
            class="input"
            name="reason"
            rows="3"
            placeholder="Explain why overtime was needed..."
            required
          ></textarea>
        </div>

        <div class="ot-actions-row">
          <button class="btn primary" type="submit" <?= empty($employees) ? 'disabled' : '' ?>>Submit OT Request</button>
        </div>
      </form>
    </section>
  <?php endif; ?>

  <section id="overtime-table-section">
    <?= View::capture('attendance/partials/overtime_table', [
      'rows' => $rows,
      'from' => $from,
      'to' => $to,
      'status' => $statusValue,
      'agencyId' => $agencyId,
      'liveStatusText' => $liveStatusText,
      'standaloneLayout' => true,
    ]) ?>
  </section>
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
    closeOtRemarksModal();
  }
});

document.getElementById('otRemarksModal').addEventListener('click', function (event) {
  if (event.target === this) {
    closeOtRemarksModal();
  }
});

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
    var modal = document.getElementById('otRemarksModal');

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
