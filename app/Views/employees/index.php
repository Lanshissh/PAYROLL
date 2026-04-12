<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\Auth;

$u = Auth::user();
$lockedAgencyId = $lockedAgencyId ?? null;
$agencies = $agencies ?? [];
$employees = $employees ?? [];
$scheduleProposals = $scheduleProposals ?? [];
$pendingScheduleProposals = $pendingScheduleProposals ?? [];
$positionProfiles = isset($positionProfiles) && is_array($positionProfiles) ? $positionProfiles : [];

$positionProfileMap = [];
foreach ($positionProfiles as $profile) {
  if (!is_array($profile)) {
    continue;
  }

  $positionName = trim((string)($profile['position_name'] ?? ''));
  if ($positionName === '') {
    continue;
  }

  $positionProfileMap[$positionName] = [
    'position_name' => $positionName,
    'rates_description' => (string)($profile['rates_description'] ?? ''),
    'monthly_salary' => (float)($profile['monthly_salary'] ?? 0),
    'daily_rate' => (float)($profile['daily_rate'] ?? 0),
    'hourly_rate' => (float)($profile['hourly_rate'] ?? 0),
  ];
}

// role checks
$isAdmin = false;
if (function_exists('is_role')) {
  $isAdmin = is_role('admin');
} else {
  $isAdmin = (strtolower((string)($u['role'] ?? '')) === 'admin');
}

$isOperator = false;
if (function_exists('is_role')) {
  $isOperator = is_role('operator');
} else {
  $isOperator = (strtolower((string)($u['role'] ?? '')) === 'operator');
}

$isAgency = false;
if (function_exists('is_role')) {
  $isAgency = is_role('agency');
} else {
  $isAgency = (strtolower((string)($u['role'] ?? '')) === 'agency');
}

$isFinance = false;
if (function_exists('is_role')) {
  $isFinance = is_role('finance');
} else {
  $isFinance = (strtolower((string)($u['role'] ?? '')) === 'finance');
}

$isBuHead = false;
if (function_exists('is_role')) {
  $isBuHead = is_role('bu_head');
} else {
  $isBuHead = (strtolower((string)($u['role'] ?? '')) === 'bu_head');
}

$canManageLiveManpower = $isAdmin || $isAgency;
$canManageRates = $isAdmin || $isFinance;
$showScheduleWorkflow = $isAdmin || $isOperator || $isAgency || $isBuHead;
$canCreateProposal = $isAdmin || $isAgency;
$canSubmitProposal = $isAdmin || $isAgency;
$canReviewProposal = $isAdmin || $isOperator || $isBuHead;

$selectedAgencyId = null;
if ($lockedAgencyId !== null && $lockedAgencyId !== '') {
  $selectedAgencyId = (int)$lockedAgencyId;
} else {
  $selectedAgencyId = (int)($_GET['agency_id'] ?? 0);
  if ($selectedAgencyId <= 0) {
    $selectedAgencyId = null;
  }
}

$totalEmployees = count($employees);
$activeEmployees = 0;
$inactiveEmployees = 0;
$withBiometrics = 0;
$totalDailyRate = 0.0;
$totalHourlyRate = 0.0;

foreach ($employees as $emp) {
  $status = strtolower((string)($emp['status'] ?? ''));
  $bioUid = trim((string)($emp['biometrics_uid'] ?? ''));

  if ($status === 'active') {
    $activeEmployees++;
  } else {
    $inactiveEmployees++;
  }

  if ($bioUid !== '') {
    $withBiometrics++;
  }

  $totalDailyRate += (float)($emp['daily_rate'] ?? 0);
  $totalHourlyRate += (float)($emp['hourly_rate'] ?? 0);
}

$totalProposals = count($scheduleProposals);
$pendingProposalCount = 0;
$approvedProposalCount = 0;
$rejectedProposalCount = 0;

foreach ($scheduleProposals as $proposal) {
  $status = strtolower((string)($proposal['status'] ?? 'draft'));
  if (in_array($status, ['draft', 'submitted'], true)) {
    $pendingProposalCount++;
  } elseif ($status === 'approved') {
    $approvedProposalCount++;
  } elseif ($status === 'rejected') {
    $rejectedProposalCount++;
  }
}

function employee_status_badge_class(string $status): string {
  return strtolower($status) === 'active' ? 'badge success' : 'badge';
}

function proposal_status_badge_class(string $status): string {
  return match (strtolower($status)) {
    'approved' => 'badge success',
    'rejected' => 'badge danger',
    'submitted' => 'badge',
    'draft' => 'badge',
    default => 'badge',
  };
}

function proposal_status_label(string $status): string {
  return match (strtolower($status)) {
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'submitted' => 'Submitted',
    'draft' => 'Draft',
    default => ucfirst($status),
  };
}
?>
<style>
  .uid-badge{
    display:inline-flex;
    align-items:center;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:700;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#1d4ed8;
  }
  .uid-badge.missing{
    border-color:#fed7aa;
    background:#fff7ed;
    color:#c2410c;
  }
  .field-hint{
    margin-top:6px;
    font-size:12px;
    line-height:1.45;
    color:#64748b;
  }
  .field-hint strong{
    color:#0f172a;
  }
  .section-note{
    margin:0 0 14px 0;
    padding:12px 14px;
    border:1px solid #dbeafe;
    background:#f8fbff;
    border-radius:12px;
    color:#334155;
    font-size:13px;
    line-height:1.55;
  }
  .mini-kpi{
    padding:16px;
    border:1px solid #e5e7eb;
    border-radius:14px;
    background:#fff;
  }
  .mini-kpi .kpi-label{
    font-size:12px;
    color:#64748b;
    margin-bottom:6px;
  }
  .mini-kpi .kpi-value{
    font-size:28px;
    font-weight:800;
    line-height:1.1;
    color:#0f172a;
  }
  .schedule-chip{
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:5px 10px;
    border-radius:999px;
    background:#f8fafc;
    border:1px solid #e2e8f0;
    font-size:12px;
    font-weight:700;
    color:#334155;
  }
  .proposal-summary-card{
    padding:14px;
    border:1px solid #e5e7eb;
    border-radius:14px;
    background:#fff;
  }
  .proposal-box{
    padding:12px;
    border:1px solid #e5e7eb;
    border-radius:12px;
    background:#fff;
  }
  .rate-badge{
    display:inline-flex;
    align-items:center;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:700;
    border:1px solid #dcfce7;
    background:#f0fdf4;
    color:#166534;
  }
</style>

<h1>
  <?php if ($isFinance): ?>
    Manpower Rate Entry
  <?php elseif ($isBuHead): ?>
    Manpower Schedule Approval
  <?php elseif ($isOperator): ?>
    Manpower Schedule Review
  <?php else: ?>
    Manpower & Schedule Management
  <?php endif; ?>
</h1>

<?php
$calHref = Response::url('/employees/schedule');
if ($selectedAgencyId) {
  $calHref .= '?agency_id=' . (int)$selectedAgencyId;
}
?>
<div class="actions" style="margin-bottom:14px;">
  <a class="btn" href="<?= e($calHref) ?>">Schedule calendar</a>
</div>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:14px; margin-bottom:14px;">
  <div class="mini-kpi">
    <div class="kpi-label">Total Employees</div>
    <div class="kpi-value"><?= e((string)$totalEmployees) ?></div>
  </div>

  <div class="mini-kpi">
    <div class="kpi-label">Active Employees</div>
    <div class="kpi-value"><?= e((string)$activeEmployees) ?></div>
  </div>

  <div class="mini-kpi">
    <div class="kpi-label">Inactive Employees</div>
    <div class="kpi-value"><?= e((string)$inactiveEmployees) ?></div>
  </div>

  <div class="mini-kpi">
    <div class="kpi-label">With Biometrics UID</div>
    <div class="kpi-value"><?= e((string)$withBiometrics) ?></div>
  </div>
</div>

<?php if ($isFinance): ?>
  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:14px; margin-bottom:14px;">
    <div class="proposal-summary-card">
      <div class="kpi-label">Total Daily Rate</div>
      <div class="kpi-value"><?= e(number_format($totalDailyRate, 2)) ?></div>
    </div>
    <div class="proposal-summary-card">
      <div class="kpi-label">Total Hourly Rate</div>
      <div class="kpi-value"><?= e(number_format($totalHourlyRate, 2)) ?></div>
    </div>
  </div>
<?php elseif ($showScheduleWorkflow): ?>
  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:14px; margin-bottom:14px;">
    <div class="proposal-summary-card">
      <div class="kpi-label">Total Schedule Proposals</div>
      <div class="kpi-value"><?= e((string)$totalProposals) ?></div>
    </div>
    <div class="proposal-summary-card">
      <div class="kpi-label">Pending / Draft</div>
      <div class="kpi-value"><?= e((string)$pendingProposalCount) ?></div>
    </div>
    <div class="proposal-summary-card">
      <div class="kpi-label">Approved</div>
      <div class="kpi-value"><?= e((string)$approvedProposalCount) ?></div>
    </div>
    <div class="proposal-summary-card">
      <div class="kpi-label">Rejected</div>
      <div class="kpi-value"><?= e((string)$rejectedProposalCount) ?></div>
    </div>
  </div>
<?php endif; ?>

<?php if ($isFinance): ?>
  <div class="section-note">
    <strong>Business Unit Finance responsibility:</strong> Use this page to manage <strong>manpower rate entries</strong> per employee.
    Finance can review manpower records and update <strong>daily rate</strong> and <strong>hourly rate</strong> for accessible agencies.
  </div>
<?php elseif ($isBuHead): ?>
  <div class="section-note">
    <strong>BU Head responsibility:</strong> Review manpower schedule proposals and give the final approval or rejection for proposed changes before they become the active schedule.
  </div>
<?php elseif ($isOperator): ?>
  <div class="section-note">
    <strong>Operator responsibility:</strong> Review submitted manpower schedule proposals before final approval. Operator can review proposal details but should not directly manage live manpower records.
  </div>
<?php else: ?>
  <div class="section-note">
    <strong>Agency responsibility:</strong> Use this page to manage employee manpower records and building deployment readiness.
  </div>

  <div class="section-note">
    <strong>Schedule proposal workflow:</strong> Agency can prepare schedule changes as proposals, submit them for review, and operator / BU Head can review them. Approved proposals should become the live schedule.
  </div>
<?php endif; ?>

<div class="section-note">
  <strong>Biometrics UID Mapping:</strong> The <strong>Biometrics UID</strong> must match the exact UID from the ZKTeco device logs
  (example: <strong>1</strong>, <strong>4</strong>). This is how attendance logs are linked to the correct employee.
</div>

<?php if ($isFinance): ?>
  <div class="card" style="margin-bottom:14px;">
    <form method="get" action="<?= e(Response::url('/employees')) ?>" style="display:flex; gap:12px; align-items:end; flex-wrap:wrap;">
      <div style="min-width:260px;">
        <label>Agency</label>
        <select class="input" name="agency_id">
          <option value="">-- Select agency --</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ((string)$selectedAgencyId === (string)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <button class="btn primary" type="submit">Load Agency</button>
      </div>
    </form>
  </div>
<?php endif; ?>

<?php if ($canManageLiveManpower): ?>
  <div class="actions page-top-actions">
    <button class="btn primary" type="button" data-open-modal="empCreateModal">+ Add Manpower</button>
  </div>
<?php endif; ?>

<div class="card" style="margin-bottom:14px;">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; margin-bottom:12px;">
    <div>
      <h2 style="margin-bottom:6px;">
        <?= $isFinance
          ? 'Manpower Rate List'
          : ($isBuHead || $isOperator ? 'Manpower Schedule Review List' : 'Employee Deployment List') ?>
      </h2>
      <div class="small" style="opacity:.85;">
        <?= $isFinance
          ? 'Review manpower records and update employee daily/hourly rates.'
          : (($isBuHead || $isOperator)
            ? 'Review employee schedule details and related proposal records.'
            : 'Manage manpower profile and biometrics mapping.') ?>
      </div>
    </div>
    <div class="small" style="opacity:.8;">
      <?= $isFinance
        ? 'Rate entries here affect payroll voucher amounts.'
        : (($isBuHead || $isOperator)
          ? 'Schedule approvals here affect attendance generation and payroll interpretation.'
          : 'This data affects attendance review and payroll results.') ?>
    </div>
  </div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th>Employee No</th>
          <th>Name</th>
          <th>Agency</th>
          <th>Position</th>
          <th>Daily Rate</th>
          <th>Hourly Rate</th>
          <th>Biometrics UID</th>
          <th>Status</th>
          <th style="width:340px">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($employees as $e): ?>
        <?php $bioUid = trim((string)($e['biometrics_uid'] ?? '')); ?>
        <?php $matchedProfile = $positionProfileMap[(string)($e['position'] ?? '')] ?? null; ?>
        <tr>
          <td data-label="Employee No"><?= e($e['employee_no'] ?? ('EMP-'.$e['id'])) ?></td>
          <td data-label="Name"><?= e(trim(($e['first_name'] ?? '').' '.($e['last_name'] ?? ''))) ?></td>
          <td data-label="Agency"><?= e($e['agency_name'] ?? ($e['agency'] ?? '')) ?></td>
          <td data-label="Position"><?= e($e['position'] ?? '') ?></td>

          <td data-label="Daily Rate">
            <span class="rate-badge"><?= e(number_format((float)($e['daily_rate'] ?? 0), 2)) ?></span>
          </td>

          <td data-label="Hourly Rate">
            <span class="rate-badge"><?= e(number_format((float)($e['hourly_rate'] ?? 0), 2)) ?></span>
          </td>

          <td data-label="Biometrics UID">
            <span class="uid-badge <?= $bioUid === '' ? 'missing' : '' ?>">
              <?= e($bioUid !== '' ? $bioUid : 'Not Mapped') ?>
            </span>
          </td>

          <td data-label="Status">
            <span class="<?= e(employee_status_badge_class((string)($e['status'] ?? ''))) ?>">
              <?= e($e['status'] ?? '') ?>
            </span>
          </td>

          <td data-label="Actions" class="actions row-actions" style="gap:8px; flex-wrap:wrap;">
            <?php if ($canManageRates): ?>
              <button
                class="btn primary"
                type="button"
                data-open-modal="rateEditModal"
                data-id="<?= e((string)$e['id']) ?>"
                data-employee_no="<?= e($e['employee_no'] ?? '') ?>"
                data-employee_name="<?= e(trim(($e['first_name'] ?? '').' '.($e['last_name'] ?? ''))) ?>"
                data-agency="<?= e($e['agency_name'] ?? ($e['agency'] ?? '')) ?>"
                data-daily_rate="<?= e((string)($e['daily_rate'] ?? '0')) ?>"
                data-hourly_rate="<?= e((string)($e['hourly_rate'] ?? '0')) ?>"
              >Update Rates</button>
            <?php endif; ?>

            <?php if ($canManageLiveManpower): ?>
              <button
                class="btn"
                type="button"
                data-open-modal="empEditModal"
                data-id="<?= e((string)$e['id']) ?>"
                data-agency_id="<?= e((string)($e['agency_id'] ?? '')) ?>"
                data-first_name="<?= e($e['first_name'] ?? '') ?>"
                data-last_name="<?= e($e['last_name'] ?? '') ?>"
                data-position="<?= e($e['position'] ?? '') ?>"
                data-monthly_salary="<?= e((string)($matchedProfile['monthly_salary'] ?? '0')) ?>"
                data-daily_rate="<?= e((string)($e['daily_rate'] ?? '0')) ?>"
                data-hourly_rate="<?= e((string)($e['hourly_rate'] ?? '0')) ?>"
                data-biometrics_uid="<?= e($e['biometrics_uid'] ?? '') ?>"
                data-status="<?= e($e['status'] ?? 'active') ?>"
              >Edit Manpower</button>

              <?php if ($canCreateProposal): ?>
                <button
                  class="btn"
                  type="button"
                  data-open-modal="proposalCreateModal"
                  data-employee_id="<?= e((string)$e['id']) ?>"
                  data-employee_name="<?= e(trim(($e['first_name'] ?? '').' '.($e['last_name'] ?? ''))) ?>"
                  data-position="<?= e($e['position'] ?? '') ?>"
                  data-shift_start="<?= e($e['shift_start'] ?? '08:00') ?>"
                  data-shift_end="<?= e($e['shift_end'] ?? '17:00') ?>"
                  data-rest_days="<?= e((string)($e['rest_days'] ?? '0')) ?>"
                >Propose Schedule Change</button>
              <?php endif; ?>

              <?php if ($isAdmin): ?>
                <form method="post" action="<?= e(Response::url('/employees/deactivate')) ?>" data-confirm="Delete this employee/manpower record?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)$e['id']) ?>">
                  <button class="btn danger" type="submit">Delete</button>
                </form>
              <?php endif; ?>
            <?php elseif (!$canManageRates): ?>
              <span class="small">Review only</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>

      <?php if (empty($employees)): ?>
        <tr>
          <td colspan="9" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;"><?= $isFinance ? 'No manpower records loaded.' : 'No manpower records found.' ?></div>
            <div class="small" style="opacity:.8;">
              <?= $isFinance
                ? 'Select an agency first to load employee rates.'
                : 'Add an employee to start manpower setup.' ?>
            </div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($showScheduleWorkflow): ?>
<div class="card" style="margin-bottom:14px;">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; margin-bottom:12px;">
    <div>
      <h2 style="margin-bottom:6px;">Schedule Proposal Workflow</h2>
      <div class="small" style="opacity:.85;">
        Draft, submit, review, approve, or reject manpower schedule changes.
      </div>
    </div>
    <div class="small" style="opacity:.8;">
      Pending proposals: <?= e((string)count($pendingScheduleProposals)) ?>
    </div>
  </div>

  <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px;">
    <div class="proposal-box">
      <div style="font-weight:700;">1. Draft Proposal</div>
      <div class="small">Agency or admin prepares proposed position, shift, and rest day changes.</div>
    </div>
    <div class="proposal-box">
      <div style="font-weight:700;">2. Submit Proposal</div>
      <div class="small">Proposal is submitted into the manpower schedule review flow.</div>
    </div>
    <div class="proposal-box">
      <div style="font-weight:700;">3. Review</div>
      <div class="small">Operator and BU Head review the submitted manpower change request.</div>
    </div>
    <div class="proposal-box">
      <div style="font-weight:700;">4. Approval / Rejection</div>
      <div class="small">Approved proposals should become the live employee schedule.</div>
    </div>
  </div>
</div>

<div class="card">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; margin-bottom:12px;">
    <div>
      <h2 style="margin-bottom:6px;">Proposal History</h2>
      <div class="small" style="opacity:.85;">
        Review manpower schedule proposal records and their status.
      </div>
    </div>
  </div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Employee</th>
          <th>Agency</th>
          <th>Current</th>
          <th>Proposed</th>
          <th>Effective Date</th>
          <th>Status</th>
          <th>Requested By</th>
          <th>Reviewed By</th>
          <th style="width:280px;">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($scheduleProposals)): ?>
        <?php foreach ($scheduleProposals as $p): ?>
          <?php
            $proposalStatus = strtolower((string)($p['status'] ?? 'draft'));
            $canSubmit = in_array($proposalStatus, ['draft', 'rejected'], true) && $canSubmitProposal;
            $canReview = $proposalStatus === 'submitted' && $canReviewProposal;
          ?>
          <tr>
            <td data-label="ID">#<?= e((string)$p['id']) ?></td>
            <td data-label="Employee">
              <div style="font-weight:700;"><?= e(trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''))) ?></div>
              <div class="small"><?= e($p['employee_no'] ?? '') ?></div>
            </td>
            <td data-label="Agency"><?= e($p['agency_name'] ?? '') ?></td>
            <td data-label="Current">
              <div class="small">Position: <?= e($p['current_position'] ?? '-') ?></div>
              <div class="small">Shift: <?= e(($p['current_shift_start'] ?? '-') . ' → ' . ($p['current_shift_end'] ?? '-')) ?></div>
              <div class="small">Rest: <?= e($p['current_rest_days'] ?? '-') ?></div>
            </td>
            <td data-label="Proposed">
              <div class="small">Position: <?= e($p['proposed_position'] ?? '-') ?></div>
              <div class="small">Shift: <?= e(($p['proposed_shift_start'] ?? '-') . ' → ' . ($p['proposed_shift_end'] ?? '-')) ?></div>
              <div class="small">Rest: <?= e($p['proposed_rest_days'] ?? '-') ?></div>
            </td>
            <td data-label="Effective Date"><?= e($p['effective_date'] ?? '-') ?></td>
            <td data-label="Status">
              <span class="<?= e(proposal_status_badge_class((string)($p['status'] ?? 'draft'))) ?>">
                <?= e(proposal_status_label((string)($p['status'] ?? 'draft'))) ?>
              </span>
            </td>
            <td data-label="Requested By">
              <div class="small"><?= e($p['requested_by_name'] ?? '-') ?></div>
              <div class="small"><?= e($p['requested_at'] ?? '-') ?></div>
            </td>
            <td data-label="Reviewed By">
              <div class="small"><?= e($p['reviewed_by_name'] ?? '-') ?></div>
              <div class="small"><?= e($p['reviewed_at'] ?? '-') ?></div>
            </td>
            <td data-label="Actions" class="actions row-actions" style="gap:8px; flex-wrap:wrap;">
              <?php if ($canSubmit): ?>
                <form method="post" action="<?= e(Response::url('/employees/proposals/submit')) ?>" data-confirm="Submit this schedule proposal?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)$p['id']) ?>">
                  <button class="btn primary" type="submit">Submit</button>
                </form>
              <?php endif; ?>

              <?php if ($canReview): ?>
                <form method="post" action="<?= e(Response::url('/employees/proposals/approve')) ?>" data-confirm="Approve this schedule proposal?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)$p['id']) ?>">
                  <button class="btn primary" type="submit">Approve</button>
                </form>

                <form method="post" action="<?= e(Response::url('/employees/proposals/reject')) ?>" data-confirm="Reject this schedule proposal?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)$p['id']) ?>">
                  <button class="btn danger" type="submit">Reject</button>
                </form>
              <?php endif; ?>

              <?php if (!$canSubmit && !$canReview): ?>
                <span class="small">No action available</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="10" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No schedule proposals found.</div>
            <div class="small" style="opacity:.8;">Create a schedule proposal from the employee list.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($canManageLiveManpower): ?>
<!-- CREATE MODAL -->
<div class="modal-overlay" id="empCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Manpower / Employee</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/employees/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Agency</label>
        <select name="agency_id" id="emp_create_agency" <?= $lockedAgencyId ? 'disabled' : '' ?> required>
          <option value="" disabled selected>Select agency…</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ($lockedAgencyId && (int)$lockedAgencyId === (int)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if ($lockedAgencyId): ?>
          <input type="hidden" name="agency_id" value="<?= e((string)$lockedAgencyId) ?>">
        <?php endif; ?>

        <div class="row">
          <div>
            <label>First Name</label>
            <input class="input" name="first_name" required>
          </div>
          <div>
            <label>Last Name</label>
            <input class="input" name="last_name" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Position / Designation</label>
            <select class="input js-position-select" name="position" id="emp_create_position" required>
              <option value="" selected disabled>Select position/designation…</option>
              <?php foreach ($positionProfiles as $profile): ?>
                <option
                  value="<?= e((string)($profile['position_name'] ?? '')) ?>"
                  data-monthly-salary="<?= e((string)($profile['monthly_salary'] ?? '0')) ?>"
                  data-daily-rate="<?= e((string)($profile['daily_rate'] ?? '0')) ?>"
                  data-hourly-rate="<?= e((string)($profile['hourly_rate'] ?? '0')) ?>"
                >
                  <?= e((string)($profile['position_name'] ?? '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Biometrics UID</label>
            <input class="input" name="biometrics_uid" placeholder="Example: 1 or 4">
            <div class="field-hint">
              Use the exact UID shown by the ZKTeco device logs. This is <strong>not</strong> the Employee No.
            </div>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Monthly Rate</label>
            <input class="input js-monthly-rate" type="number" step="0.01" value="0" readonly>
          </div>
          <div>
            <label>Daily Rate</label>
            <input class="input js-daily-rate" type="number" step="0.01" name="daily_rate" value="0" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Hourly Rate</label>
            <input class="input js-hourly-rate" type="number" step="0.01" name="hourly_rate" value="0" required>
          </div>
          <div></div>
        </div>

        <label>Status</label>
        <select class="input" name="status">
          <option value="active" selected>active</option>
          <option value="inactive">inactive</option>
        </select>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit">Save Manpower</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="empEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Manpower</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/employees/update')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="emp_edit_id" value="">

        <label>Agency</label>
        <select name="agency_id" id="emp_edit_agency" <?= $lockedAgencyId ? 'disabled' : '' ?> required>
          <option value="" disabled>Select agency…</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>"><?= e($a['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($lockedAgencyId): ?>
          <input type="hidden" name="agency_id" value="<?= e((string)$lockedAgencyId) ?>">
        <?php endif; ?>

        <div class="row">
          <div>
            <label>First Name</label>
            <input class="input" name="first_name" id="emp_edit_first_name" required>
          </div>
          <div>
            <label>Last Name</label>
            <input class="input" name="last_name" id="emp_edit_last_name" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Position / Designation</label>
            <select class="input js-position-select" name="position" id="emp_edit_position" required>
              <option value="" disabled>Select position/designation…</option>
              <?php foreach ($positionProfiles as $profile): ?>
                <option
                  value="<?= e((string)($profile['position_name'] ?? '')) ?>"
                  data-monthly-salary="<?= e((string)($profile['monthly_salary'] ?? '0')) ?>"
                  data-daily-rate="<?= e((string)($profile['daily_rate'] ?? '0')) ?>"
                  data-hourly-rate="<?= e((string)($profile['hourly_rate'] ?? '0')) ?>"
                >
                  <?= e((string)($profile['position_name'] ?? '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Biometrics UID</label>
            <input class="input" name="biometrics_uid" id="emp_edit_biometrics_uid" placeholder="Example: 1 or 4">
            <div class="field-hint">
              This must match the exact ZKTeco UID in Recent Logs, such as <strong>1</strong> or <strong>4</strong>.
            </div>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Monthly Rate</label>
            <input class="input js-monthly-rate" type="number" step="0.01" id="emp_edit_monthly_salary" value="0" readonly>
          </div>
          <div>
            <label>Daily Rate</label>
            <input class="input js-daily-rate" type="number" step="0.01" name="daily_rate" id="emp_edit_daily_rate" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Hourly Rate</label>
            <input class="input js-hourly-rate" type="number" step="0.01" name="hourly_rate" id="emp_edit_hourly_rate" required>
          </div>
          <div></div>
        </div>

        <label>Status</label>
        <select class="input" name="status" id="emp_edit_status">
          <option value="active">active</option>
          <option value="inactive">inactive</option>
        </select>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<?php if ($canCreateProposal): ?>
<!-- PROPOSAL CREATE MODAL -->
<div class="modal-overlay" id="proposalCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Create Schedule Proposal</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/employees/proposals/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="employee_id" id="proposal_employee_id" value="">

        <div class="section-note" style="margin-bottom:12px;">
          <strong>Employee:</strong> <span id="proposal_employee_name">-</span>
        </div>

        <div class="row">
          <div>
            <label>Proposed Position / Designation</label>
            <input class="input" name="proposed_position" id="proposal_position">
          </div>
          <div>
            <label>Effective Date</label>
            <input class="input" type="date" name="effective_date">
          </div>
        </div>

        <div class="row">
          <div>
            <label>Proposed Shift Start</label>
            <input class="input" type="time" name="proposed_shift_start" id="proposal_shift_start">
          </div>
          <div>
            <label>Proposed Shift End</label>
            <input class="input" type="time" name="proposed_shift_end" id="proposal_shift_end">
          </div>
        </div>

        <label>Proposed Rest Days (0–6)</label>
        <input class="input" type="number" min="0" max="6" name="proposed_rest_days" id="proposal_rest_days">

        <label>Reason</label>
        <textarea class="input" name="reason" rows="4" placeholder="Why is this manpower schedule change needed?"></textarea>

        <div class="field-hint">
          This will create a draft manpower schedule proposal. You can submit it after saving.
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit">Save Proposal</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if ($canManageRates): ?>
<!-- RATE EDIT MODAL -->
<div class="modal-overlay" id="rateEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Update Manpower Rates</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/employees/update-rates')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="rate_edit_id" value="">

        <div class="section-note" style="margin-bottom:12px;">
          <div><strong>Employee No:</strong> <span id="rate_edit_employee_no">-</span></div>
          <div><strong>Employee:</strong> <span id="rate_edit_employee_name">-</span></div>
          <div><strong>Agency:</strong> <span id="rate_edit_agency">-</span></div>
        </div>

        <div class="row">
          <div>
            <label>Daily Rate</label>
            <input class="input" type="number" step="0.01" min="0" name="daily_rate" id="rate_edit_daily_rate" required>
          </div>
          <div>
            <label>Hourly Rate</label>
            <input class="input" type="number" step="0.01" min="0" name="hourly_rate" id="rate_edit_hourly_rate" required>
          </div>
        </div>

        <div class="field-hint">
          Finance can update only the manpower rates here. These values directly affect payroll voucher computation.
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit">Save Rates</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
(function(){
  function openModal(id){
    var overlay = document.getElementById(id);
    if(!overlay) return;
    overlay.classList.add('is-open');
    overlay.setAttribute('aria-hidden', 'false');
    var first = overlay.querySelector('input, select, textarea, button');
    if(first) setTimeout(function(){ first.focus(); }, 0);
  }

  function closeModal(overlay){
    if(!overlay) return;
    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
  }

  function applyPositionProfile(selectEl){
    if(!selectEl) return;
    var form = selectEl.closest('form');
    if(!form) return;

    var option = selectEl.options[selectEl.selectedIndex];
    if(!option) return;

    var monthlySalary = option.getAttribute('data-monthly-salary');
    var dailyRate = option.getAttribute('data-daily-rate');
    var hourlyRate = option.getAttribute('data-hourly-rate');

    var monthlyEl = form.querySelector('.js-monthly-rate');
    var dailyEl = form.querySelector('.js-daily-rate');
    var hourlyEl = form.querySelector('.js-hourly-rate');

    if(monthlyEl && monthlySalary !== null) monthlyEl.value = monthlySalary || '0';
    if(dailyEl && dailyRate !== null) dailyEl.value = dailyRate || '0';
    if(hourlyEl && hourlyRate !== null) hourlyEl.value = hourlyRate || '0';
  }

  function resetCreateEmployeeModal(){
    var form = document.querySelector('#empCreateModal form');
    if(!form) return;
    form.reset();

    var monthlyEl = form.querySelector('.js-monthly-rate');
    var dailyEl = form.querySelector('.js-daily-rate');
    var hourlyEl = form.querySelector('.js-hourly-rate');

    if(monthlyEl) monthlyEl.value = '0';
    if(dailyEl) dailyEl.value = '0';
    if(hourlyEl) hourlyEl.value = '0';
  }

  document.addEventListener('change', function(e){
    if(e.target.matches('.js-position-select')){
      applyPositionProfile(e.target);
    }
  });

  document.addEventListener('submit', function(e){
    var form = e.target;
    if(form && form.hasAttribute('data-confirm')){
      var msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if(!confirm(msg)) e.preventDefault();
    }
  });

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'empCreateModal'){
        resetCreateEmployeeModal();
      }

      if(modalId === 'empEditModal'){
        document.getElementById('emp_edit_id').value = openBtn.getAttribute('data-id') || '';
        document.getElementById('emp_edit_first_name').value = openBtn.getAttribute('data-first_name') || '';
        document.getElementById('emp_edit_last_name').value = openBtn.getAttribute('data-last_name') || '';

        var editPosition = document.getElementById('emp_edit_position');
        if(editPosition) {
          editPosition.value = openBtn.getAttribute('data-position') || '';
          applyPositionProfile(editPosition);
        }

        document.getElementById('emp_edit_monthly_salary').value = openBtn.getAttribute('data-monthly_salary') || '0';
        document.getElementById('emp_edit_daily_rate').value = openBtn.getAttribute('data-daily_rate') || '0';
        document.getElementById('emp_edit_hourly_rate').value = openBtn.getAttribute('data-hourly_rate') || '0';
        document.getElementById('emp_edit_biometrics_uid').value = openBtn.getAttribute('data-biometrics_uid') || '';
        document.getElementById('emp_edit_status').value = openBtn.getAttribute('data-status') || 'active';

        var agencyId = openBtn.getAttribute('data-agency_id') || '';
        var sel = document.getElementById('emp_edit_agency');
        if(sel) sel.value = agencyId;
      }

      if(modalId === 'proposalCreateModal'){
        document.getElementById('proposal_employee_id').value = openBtn.getAttribute('data-employee_id') || '';
        document.getElementById('proposal_employee_name').textContent = openBtn.getAttribute('data-employee_name') || '-';
        document.getElementById('proposal_position').value = openBtn.getAttribute('data-position') || '';
        document.getElementById('proposal_shift_start').value = openBtn.getAttribute('data-shift_start') || '08:00';
        document.getElementById('proposal_shift_end').value = openBtn.getAttribute('data-shift_end') || '17:00';
        document.getElementById('proposal_rest_days').value = openBtn.getAttribute('data-rest_days') || '0';
      }

      if(modalId === 'rateEditModal'){
        var rateId = document.getElementById('rate_edit_id');
        var rateEmpNo = document.getElementById('rate_edit_employee_no');
        var rateEmpName = document.getElementById('rate_edit_employee_name');
        var rateAgency = document.getElementById('rate_edit_agency');
        var rateDaily = document.getElementById('rate_edit_daily_rate');
        var rateHourly = document.getElementById('rate_edit_hourly_rate');

        if(rateId) rateId.value = openBtn.getAttribute('data-id') || '';
        if(rateEmpNo) rateEmpNo.textContent = openBtn.getAttribute('data-employee_no') || '-';
        if(rateEmpName) rateEmpName.textContent = openBtn.getAttribute('data-employee_name') || '-';
        if(rateAgency) rateAgency.textContent = openBtn.getAttribute('data-agency') || '-';
        if(rateDaily) rateDaily.value = openBtn.getAttribute('data-daily_rate') || '0';
        if(rateHourly) rateHourly.value = openBtn.getAttribute('data-hourly_rate') || '0';
      }

      openModal(modalId);
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }

    if(e.target.classList.contains('modal-overlay')){
      closeModal(e.target);
      return;
    }
  });

  document.addEventListener('keydown', function(e){
    if(e.key === 'Escape'){
      document.querySelectorAll('.modal-overlay.is-open').forEach(function(overlay){
        closeModal(overlay);
      });
    }
  });
})();
</script>