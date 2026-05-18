<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\Auth;

$u = Auth::user();
$lockedAgencyId = $lockedAgencyId ?? null;
$selectedAgencyId = $selectedAgencyId ?? null;
$selectedStatus = isset($selectedStatus) ? strtolower((string)$selectedStatus) : 'all';
$agencies = $agencies ?? [];
$employees = $employees ?? [];
$postingRequests = $postingRequests ?? [];
$positionProfiles = isset($positionProfiles) && is_array($positionProfiles) ? $positionProfiles : [];

if ($selectedAgencyId !== null && $selectedAgencyId !== '') {
  $selectedAgencyId = (int)$selectedAgencyId;
  if ($selectedAgencyId <= 0) {
    $selectedAgencyId = null;
  }
} else {
  $selectedAgencyId = null;
}

if (!in_array($selectedStatus, ['all', 'active', 'inactive'], true)) {
  $selectedStatus = 'all';
}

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

$employeeInitials = static function (?string $label): string {
  $label = trim((string)$label);
  if ($label === '') {
    return 'NA';
  }

  $parts = preg_split('/[\s,]+/', $label) ?: [];
  $initials = '';
  foreach ($parts as $part) {
    $part = trim((string)$part);
    if ($part === '') {
      continue;
    }

    $initials .= strtoupper(substr($part, 0, 1));
    if (strlen($initials) >= 2) {
      break;
    }
  }

  return $initials !== '' ? $initials : 'NA';
};

$employeeAvatarDataUri = static function (?string $label, ?string $seed = null) use ($employeeInitials): string {
  $seedValue = trim((string)$seed) !== '' ? (string)$seed : (string)$label;
  $palette = [
    ['#0f766e', '#14b8a6'],
    ['#1d4ed8', '#60a5fa'],
    ['#b45309', '#f59e0b'],
    ['#be123c', '#fb7185'],
    ['#4338ca', '#818cf8'],
    ['#15803d', '#4ade80'],
  ];

  $colorPair = $palette[abs((int)crc32($seedValue)) % count($palette)];
  $svg = sprintf(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96" role="img" aria-label="%1$s"><defs><linearGradient id="g" x1="0%%" y1="0%%" x2="100%%" y2="100%%"><stop offset="0%%" stop-color="%2$s"/><stop offset="100%%" stop-color="%3$s"/></linearGradient></defs><rect width="96" height="96" rx="28" fill="url(#g)"/><circle cx="48" cy="36" r="18" fill="rgba(255,255,255,.2)"/><path d="M22 80c6-12 16-18 26-18s20 6 26 18" fill="rgba(255,255,255,.16)"/><text x="48" y="56" text-anchor="middle" font-size="28" font-family="Arial, sans-serif" font-weight="700" fill="#fff">%4$s</text></svg>',
    htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8'),
    $colorPair[0],
    $colorPair[1],
    htmlspecialchars($employeeInitials($label), ENT_QUOTES, 'UTF-8')
  );

  return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
};

$employeePhotoUrl = static function (array $employee) use ($employeeAvatarDataUri): string {
  $displayName = trim((string)($employee['first_name'] ?? '') . ' ' . (string)($employee['last_name'] ?? ''));
  $photoPath = trim((string)($employee['photo_path'] ?? ''));

  if ($photoPath !== '') {
    return Response::url($photoPath);
  }

  return $employeeAvatarDataUri($displayName !== '' ? $displayName : 'Employee', (string)($employee['id'] ?? ''));
};

// role checks
$isAdmin = false;
if (function_exists('is_role')) {
  $isAdmin = is_role('admin');
} else {
  $isAdmin = (strtolower((string)($u['role'] ?? '')) === 'admin');
}

$isOperation = false;
if (function_exists('is_role')) {
  $isOperation = is_role('operation');
} else {
  $isOperation = (strtolower((string)($u['role'] ?? '')) === 'operation');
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

$canPostManpower = $isAdmin || $isAgency;
$canEditLiveManpower = $isAdmin;
$canViewEmployeePayslips = $isAdmin || $isFinance;
$canReviewPostingAsOperation = $isAdmin || $isOperation;
$canReviewPostingAsBuHead = $isAdmin || $isBuHead;
$hasEmployeeFilter = $selectedAgencyId !== null || $selectedStatus !== 'all';
$lockedAgencyName = '';
foreach ($agencies as $agencyRow) {
  if ((int)($agencyRow['id'] ?? 0) === (int)$lockedAgencyId) {
    $lockedAgencyName = (string)($agencyRow['name'] ?? '');
    break;
  }
}

$totalEmployees = count($employees);
$activeEmployees = 0;
$inactiveEmployees = 0;
$withBiometrics = 0;
$totalDailyRate = 0.0;
$totalHourlyRate = 0.0;
$pendingOperationPostingCount = 0;
$pendingBuHeadPostingCount = 0;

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

foreach ($postingRequests as $request) {
  $status = (string)($request['status'] ?? '');
  if ($status === 'pending_operation') {
    $pendingOperationPostingCount++;
  } elseif ($status === 'pending_bu_head') {
    $pendingBuHeadPostingCount++;
  }
}

function employee_status_badge_class(string $status): string {
  return strtolower($status) === 'active' ? 'badge success' : 'badge';
}
?>
<style>
  .employee-identity{
    display:flex;
    align-items:center;
    gap:10px;
  }
  .employee-photo{
    width:40px;
    height:40px;
    flex:0 0 auto;
    border-radius:14px;
    border:1px solid #dbe5f2;
    object-fit:cover;
    background:#e2e8f0;
    box-shadow:0 10px 24px rgba(15, 23, 42, 0.08);
  }
  .employee-photo.preview{
    width:68px;
    height:68px;
    border-radius:18px;
  }
  .employee-photo-preview-card{
    display:flex;
    align-items:center;
    gap:14px;
    margin-top:12px;
    padding:12px 14px;
    border:1px solid #dbe5f2;
    border-radius:16px;
    background:linear-gradient(135deg, #f8fbff 0%, #eff6ff 100%);
  }
  .employee-photo-preview-copy{
    display:grid;
    gap:4px;
  }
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
  .proposal-summary-card{
    padding:14px;
    border:1px solid #e5e7eb;
    border-radius:14px;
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
  .employee-filter-modal .modal{
    max-width:560px;
    border-radius:22px;
  }
  .employee-filter-form{
    display:grid;
    gap:16px;
  }
  .employee-filter-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:14px;
  }
  .employee-filter-actions{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
  }
  .employee-actions-col{
    width:340px;
    text-align:center;
  }
  .employee-actions-cell{
    width:340px;
    text-align:center;
    vertical-align:middle;
    white-space:nowrap;
  }
  .employee-actions-inner{
    justify-content:center;
    gap:8px;
    flex-wrap:wrap;
  }
  html[data-theme="dark"] .mini-kpi,
  html[data-theme="dark"] .proposal-summary-card{
    border-color:#2b3546 !important;
    background:#141b26 !important;
    color:#e8edf5 !important;
    box-shadow:none !important;
  }
  html[data-theme="dark"] .mini-kpi .kpi-label,
  html[data-theme="dark"] .field-hint{
    color:#9aa7b8 !important;
  }
  html[data-theme="dark"] .mini-kpi .kpi-value,
  html[data-theme="dark"] .field-hint strong{
    color:#f4f7fb !important;
  }
  html[data-theme="dark"] .uid-badge{
    border-color:rgba(93,183,255,.34) !important;
    background:rgba(93,183,255,.14) !important;
    color:#bfdbfe !important;
  }
  html[data-theme="dark"] .uid-badge.missing{
    border-color:rgba(251,191,36,.38) !important;
    background:rgba(251,191,36,.14) !important;
    color:#fde68a !important;
  }
  html[data-theme="dark"] .rate-badge{
    border-color:rgba(74,222,128,.34) !important;
    background:rgba(74,222,128,.14) !important;
    color:#86efac !important;
  }
  html[data-theme="dark"] .employee-photo{
    border-color:#334155 !important;
    box-shadow:none !important;
  }
  html[data-theme="dark"] .employee-photo-preview-card{
    border-color:#334155 !important;
    background:linear-gradient(135deg, #182230 0%, #111827 100%) !important;
  }
  html[data-theme="dark"] .employee-filter-modal .modal{
    border-color:#2b3546 !important;
    background:#171e2a !important;
    color:#e8edf5 !important;
  }
  @media (max-width: 720px){
    .employee-filter-grid{
      grid-template-columns:1fr;
    }
    .employee-actions-cell{
      white-space:normal;
    }
    .employee-actions-inner{
      justify-content:flex-start;
    }
  }
</style>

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
<?php endif; ?>

<div class="modal-overlay employee-filter-modal" id="employeeFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="employeeFilterTitle" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="employeeFilterTitle">Filter Manpower</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Filter the deployment list by agency and manpower status.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
    </div>

    <form method="get" action="<?= e(Response::url('/employees')) ?>" class="employee-filter-form">
      <div class="modal-body">
        <div class="employee-filter-grid">
          <?php if ($lockedAgencyId !== null && $lockedAgencyId !== ''): ?>
            <div>
              <input type="hidden" name="agency_id" value="<?= e((string)$lockedAgencyId) ?>">
              <label>Agency</label>
              <input class="input" value="<?= e($lockedAgencyName !== '' ? $lockedAgencyName : 'Assigned agency') ?>" disabled>
            </div>
          <?php else: ?>
            <div>
              <label>Agency</label>
              <select class="input" name="agency_id">
                <option value="">All visible agencies</option>
                <?php foreach ($agencies as $a): ?>
                  <option value="<?= e((string)$a['id']) ?>" <?= ((string)$selectedAgencyId === (string)$a['id']) ? 'selected' : '' ?>>
                    <?= e($a['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div>
            <label>Status</label>
            <select class="input" name="status">
              <option value="all" <?= $selectedStatus === 'all' ? 'selected' : '' ?>>All statuses</option>
              <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>>Active only</option>
              <option value="inactive" <?= $selectedStatus === 'inactive' ? 'selected' : '' ?>>Inactive only</option>
            </select>
          </div>
        </div>
      </div>

      <div class="modal-actions employee-filter-actions">
        <button class="btn primary" type="submit">Apply Filter</button>
        <?php if ($hasEmployeeFilter): ?>
          <a class="btn" href="<?= e(Response::url('/employees')) ?>">Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php if ($canPostManpower): ?>
  <div class="actions page-top-actions">
    <button class="btn primary" type="button" data-open-modal="empCreateModal">
      <?= $isAgency ? '+ Post Manpower' : '+ Add Manpower' ?>
    </button>
  </div>
<?php endif; ?>

<div class="card" style="margin-bottom:14px;">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; margin-bottom:12px;">
    <div>
      <h2 style="margin-bottom:6px;">
        <?= $isFinance
          ? 'Manpower Rate List'
          : ($isBuHead || $isOperation ? 'Manpower Schedule Review List' : 'Employee Deployment List') ?>
      </h2>
      <div class="small" style="opacity:.85;">
        <?= $isFinance
          ? 'Review manpower records and update employee daily/hourly rates.'
          : (($isBuHead || $isOperation)
            ? 'Review employee schedule details.'
            : ($isAgency ? 'View existing manpower records and submit new manpower posts.' : 'Manage manpower profile.')) ?>
      </div>
    </div>
    <div class="small" style="opacity:.8;">
      <?= $isFinance
        ? 'Rate entries here affect payroll voucher amounts.'
        : (($isBuHead || $isOperation)
          ? 'Schedule approvals affect attendance generation and payroll interpretation.'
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
          <th class="employee-actions-col" style="text-align:center;">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($employees as $e): ?>
        <?php $bioUid = trim((string)($e['biometrics_uid'] ?? '')); ?>
        <?php $matchedProfile = $positionProfileMap[(string)($e['position'] ?? '')] ?? null; ?>
        <?php $latestPayslipRunId = (int)($e['latest_payslip_run_id'] ?? 0); ?>
        <?php $displayName = trim((string)($e['first_name'] ?? '') . ' ' . (string)($e['last_name'] ?? '')); ?>
        <?php $photoUrl = $employeePhotoUrl($e); ?>
        <tr>
          <td data-label="Employee No"><?= e($e['employee_no'] ?? ('EMP-'.$e['id'])) ?></td>
          <td data-label="Name">
            <div class="employee-identity">
              <img class="employee-photo" src="<?= e($photoUrl) ?>" alt="<?= e($displayName !== '' ? $displayName : 'Employee') ?> photo">
              <div><?= e($displayName) ?></div>
            </div>
          </td>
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

          <td data-label="Actions" class="employee-actions-cell">
            <div class="actions row-actions employee-actions-inner">
              <?php if ($canEditLiveManpower): ?>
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
                  data-photo-url="<?= e($photoUrl) ?>"
                >Edit Manpower</button>

                <?php if ($canViewEmployeePayslips && $latestPayslipRunId > 0): ?>
                  <a class="btn" target="_blank" href="<?= e(Response::url('/payroll/payslip')) ?>?id=<?= e((string)$latestPayslipRunId) ?>&emp=<?= e((string)$e['id']) ?>">Payslip</a>
                <?php elseif ($canViewEmployeePayslips): ?>
                  <span class="small">No payslip yet</span>
                <?php endif; ?>

                <?php if ($isAdmin): ?>
                  <form method="post" action="<?= e(Response::url('/employees/deactivate')) ?>" data-confirm="Mark this employee/manpower record inactive?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)$e['id']) ?>">
                    <button class="btn danger" type="submit">Inactive</button>
                  </form>
                <?php endif; ?>
              <?php elseif ($canViewEmployeePayslips): ?>
                <?php if ($latestPayslipRunId > 0): ?>
                  <a class="btn" target="_blank" href="<?= e(Response::url('/payroll/payslip')) ?>?id=<?= e((string)$latestPayslipRunId) ?>&emp=<?= e((string)$e['id']) ?>">Payslip</a>
                <?php else: ?>
                  <span class="small">No payslip yet</span>
                <?php endif; ?>
              <?php else: ?>
                <span class="small"><?= $isAgency ? 'View only' : 'Review only' ?></span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>

      <?php if (empty($employees)): ?>
        <tr>
          <td colspan="9" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;"><?= $hasEmployeeFilter ? 'No manpower records matched the selected filter.' : ($isFinance ? 'No manpower records loaded.' : 'No manpower records found.') ?></div>
            <div class="small" style="opacity:.8;">
              <?= $hasEmployeeFilter
                ? 'Try a different agency or status filter.'
                : ($isFinance
                ? 'No manpower records are available for the agencies visible to you.'
                : 'Add an employee to start manpower setup.') ?>
            </div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($isAgency || $isOperation || $isBuHead || $isAdmin): ?>
  <div class="card" style="margin-bottom:14px;">
    <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; margin-bottom:12px;">
      <div>
        <h2 style="margin-bottom:6px;">Manpower Posting Approval Queue</h2>
        <div class="small" style="opacity:.85;">
          Agency posts manpower requests first, Operation reviews next, and BU Head gives the final approval before the employee record is created.
        </div>
      </div>
      <div class="small" style="opacity:.8;">
        Pending Operation: <b><?= e((string)$pendingOperationPostingCount) ?></b> |
        Pending BU Head: <b><?= e((string)$pendingBuHeadPostingCount) ?></b>
      </div>
    </div>

    <div class="table-wrap">
      <table class="table responsive-table">
        <thead>
          <tr>
            <th>Request ID</th>
            <th>Name</th>
            <th>Agency</th>
            <th>Position</th>
            <th>Daily Rate</th>
            <th>Hourly Rate</th>
            <th>Biometrics UID</th>
            <th>Status</th>
            <th>Submitted By</th>
            <th style="width:260px; text-align:center;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($postingRequests as $request): ?>
            <?php
              $requestStatus = (string)($request['status'] ?? 'pending_operation');
              $canOperationApproveThis = $canReviewPostingAsOperation && $requestStatus === 'pending_operation';
              $canBuHeadApproveThis = $canReviewPostingAsBuHead && $requestStatus === 'pending_bu_head';
              $canRejectThis =
                ($canReviewPostingAsOperation && $requestStatus === 'pending_operation')
                || ($canReviewPostingAsBuHead && $requestStatus === 'pending_bu_head');
            ?>
            <tr>
              <td data-label="Request ID">REQ-<?= e((string)$request['id']) ?></td>
              <td data-label="Name"><?= e(trim((string)($request['first_name'] ?? '') . ' ' . (string)($request['last_name'] ?? ''))) ?></td>
              <td data-label="Agency"><?= e((string)($request['agency_name'] ?? '')) ?></td>
              <td data-label="Position"><?= e((string)($request['position'] ?? '')) ?></td>
              <td data-label="Daily Rate"><span class="rate-badge"><?= e(number_format((float)($request['daily_rate'] ?? 0), 2)) ?></span></td>
              <td data-label="Hourly Rate"><span class="rate-badge"><?= e(number_format((float)($request['hourly_rate'] ?? 0), 2)) ?></span></td>
              <td data-label="Biometrics UID">
                <?php $postingUid = trim((string)($request['biometrics_uid'] ?? '')); ?>
                <span class="uid-badge <?= $postingUid === '' ? 'missing' : '' ?>">
                  <?= e($postingUid !== '' ? $postingUid : 'Not Mapped') ?>
                </span>
              </td>
              <td data-label="Status">
                <span class="badge <?= $requestStatus === 'approved' ? 'ok' : ($requestStatus === 'rejected' ? 'danger' : '') ?>">
                  <?= e(\App\Models\ManpowerPostingRequest::stageLabel($requestStatus)) ?>
                </span>
              </td>
              <td data-label="Submitted By"><?= e((string)($request['submitted_by_name'] ?? '')) ?></td>
              <td data-label="Actions" class="actions row-actions" style="gap:8px; flex-wrap:wrap;">
                <?php if ($canOperationApproveThis): ?>
                  <button
                    class="btn primary"
                    type="button"
                    onclick="openManpowerPostingModal('operation_approve','<?= e((string)$request['id']) ?>')"
                  >
                    Operation Approve
                  </button>
                <?php endif; ?>

                <?php if ($canBuHeadApproveThis): ?>
                  <button
                    class="btn primary"
                    type="button"
                    onclick="openManpowerPostingModal('bu_head_approve','<?= e((string)$request['id']) ?>')"
                  >
                    BU Head Final Approve
                  </button>
                <?php endif; ?>

                <?php if ($canRejectThis): ?>
                  <button
                    class="btn danger"
                    type="button"
                    onclick="openManpowerPostingModal('reject','<?= e((string)$request['id']) ?>')"
                  >
                    Reject
                  </button>
                <?php endif; ?>

                <?php if (!$canOperationApproveThis && !$canBuHeadApproveThis && !$canRejectThis): ?>
                  <span class="small">
                    <?= $requestStatus === 'approved' && !empty($request['approved_employee_no'])
                      ? 'Created as ' . e((string)$request['approved_employee_no'])
                      : 'Tracking only' ?>
                  </span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if (empty($postingRequests)): ?>
            <tr>
              <td colspan="10" style="text-align:center; padding:24px;">
                <div style="font-weight:700; margin-bottom:6px;">No manpower posting requests yet.</div>
                <div class="small" style="opacity:.8;">Agency-submitted manpower postings will appear here for Operation and BU Head review.</div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php if ($canPostManpower): ?>
<!-- CREATE MODAL -->
<div class="modal-overlay" id="empCreateModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title"><?= $isAgency ? 'Post Manpower Request' : 'Add Manpower / Employee' ?></h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/employees/store')) ?>" enctype="multipart/form-data">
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
              Keep this as the K40 numeric internal UID for attendance logs. The device User ID can be the Employee No, such as <strong>EMP-001</strong>.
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
            <input class="input js-daily-rate" type="number" step="any" min="0" name="daily_rate" value="0" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Hourly Rate</label>
            <input class="input js-hourly-rate" type="number" step="any" min="0" name="hourly_rate" value="0" required>
          </div>
          <div></div>
        </div>

        <?php if ($isAdmin): ?>
          <div>
            <label>Employee Photo</label>
            <input class="input" type="file" name="photo" id="emp_create_photo" accept="image/jpeg,image/png,image/gif,image/webp">
            <div class="employee-photo-preview-card">
              <img
                class="employee-photo preview"
                id="emp_create_photo_preview"
                src="<?= e($employeeAvatarDataUri('New Employee', 'new-employee')) ?>"
                data-default-src="<?= e($employeeAvatarDataUri('New Employee', 'new-employee')) ?>"
                alt="New employee photo preview"
              >
              <div class="employee-photo-preview-copy">
                <strong>Photo Preview</strong>
                <div class="small">Upload a JPG, PNG, GIF, or WEBP image up to 5 MB.</div>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <label>Status</label>
        <select class="input" name="status">
          <option value="active" selected>active</option>
          <option value="inactive">inactive</option>
        </select>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit"><?= $isAgency ? 'Submit Posting Request' : 'Save Manpower' ?></button>
      </div>
    </form>
  </div>
</div>

<?php if ($canEditLiveManpower): ?>
<!-- EDIT MODAL -->
<div class="modal-overlay" id="empEditModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Manpower</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/employees/update')) ?>" enctype="multipart/form-data">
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
              This must match the K40 numeric internal UID in Recent Logs. The device User ID can be the Employee No, such as <strong>EMP-001</strong>.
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
            <input class="input js-daily-rate" type="number" step="any" min="0" name="daily_rate" id="emp_edit_daily_rate" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Hourly Rate</label>
            <input class="input js-hourly-rate" type="number" step="any" min="0" name="hourly_rate" id="emp_edit_hourly_rate" required>
          </div>
          <div></div>
        </div>

        <div>
          <label>Employee Photo</label>
          <input class="input" type="file" name="photo" id="emp_edit_photo" accept="image/jpeg,image/png,image/gif,image/webp">
          <div class="employee-photo-preview-card">
            <img
              class="employee-photo preview"
              id="emp_edit_photo_preview"
              src="<?= e($employeeAvatarDataUri('Employee', 'edit-employee')) ?>"
              data-default-src="<?= e($employeeAvatarDataUri('Employee', 'edit-employee')) ?>"
              alt="Employee photo preview"
            >
            <div class="employee-photo-preview-copy">
              <strong>Current Photo</strong>
              <div class="small">Choose a new image to replace the current employee photo.</div>
            </div>
          </div>
        </div>

        <label>Status</label>
        <select class="input" name="status" id="emp_edit_status">
          <option value="active">active</option>
          <option value="inactive">inactive</option>
        </select>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Save Changes</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>

<div id="manpowerPostingModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; align-items:center; justify-content:center; padding:16px;">
  <div class="card" style="width:100%; max-width:520px; margin:0;">
    <h2 id="manpowerPostingModalTitle" style="margin-top:0;">Manpower Posting Remarks</h2>

    <form method="post" id="manpowerPostingModalForm">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
      <input type="hidden" name="id" id="manpowerPostingId" value="">

      <label for="manpowerPostingRemarks">Remarks</label>
      <textarea
        class="input"
        id="manpowerPostingRemarks"
        name="remarks"
        rows="4"
        placeholder="Enter remarks..."
        required
      ></textarea>

      <div style="height:12px"></div>

      <div style="display:flex; gap:8px; justify-content:flex-end; flex-wrap:wrap;">
        <button class="btn" type="button" onclick="closeManpowerPostingModal()">Cancel</button>
        <button class="btn primary" type="submit" id="manpowerPostingSubmitBtn">Submit</button>
      </div>
    </form>
  </div>
</div>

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

  function resetPhotoPreview(imageId){
    var image = document.getElementById(imageId);
    if(!image) return;

    image.src = image.getAttribute('data-default-src') || '';
  }

  function previewSelectedPhoto(inputEl, imageId){
    var image = document.getElementById(imageId);
    if(!image) return;

    var file = inputEl && inputEl.files && inputEl.files[0] ? inputEl.files[0] : null;
    if(!file){
      resetPhotoPreview(imageId);
      return;
    }

    if(typeof FileReader === 'undefined'){
      return;
    }

    var reader = new FileReader();
    reader.onload = function(event){
      image.src = (event.target && event.target.result) ? String(event.target.result) : (image.getAttribute('data-default-src') || '');
    };
    reader.readAsDataURL(file);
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

    resetPhotoPreview('emp_create_photo_preview');
  }

  document.addEventListener('change', function(e){
    if(e.target.matches('.js-position-select')){
      applyPositionProfile(e.target);
      return;
    }

    if(e.target.matches('#emp_create_photo')){
      previewSelectedPhoto(e.target, 'emp_create_photo_preview');
      return;
    }

    if(e.target.matches('#emp_edit_photo')){
      previewSelectedPhoto(e.target, 'emp_edit_photo_preview');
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

        var editPhotoInput = document.getElementById('emp_edit_photo');
        if(editPhotoInput) editPhotoInput.value = '';

        var editPhotoPreview = document.getElementById('emp_edit_photo_preview');
        if(editPhotoPreview){
          var photoUrl = openBtn.getAttribute('data-photo-url') || editPhotoPreview.getAttribute('data-default-src') || '';
          editPhotoPreview.setAttribute('data-default-src', photoUrl);
          editPhotoPreview.src = photoUrl;
        }

        var agencyId = openBtn.getAttribute('data-agency_id') || '';
        var sel = document.getElementById('emp_edit_agency');
        if(sel) sel.value = agencyId;
      }

      openModal(modalId);
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }
  });

})();

function openManpowerPostingModal(action, id) {
  var modal = document.getElementById('manpowerPostingModal');
  var form = document.getElementById('manpowerPostingModalForm');
  var title = document.getElementById('manpowerPostingModalTitle');
  var submitBtn = document.getElementById('manpowerPostingSubmitBtn');
  var remarks = document.getElementById('manpowerPostingRemarks');
  var idInput = document.getElementById('manpowerPostingId');

  idInput.value = id;
  remarks.value = '';

  if (action === 'operation_approve') {
    form.action = '<?= e(Response::url('/employees/postings/operation-approve')) ?>';
    title.textContent = 'Operation Approval Remarks';
    submitBtn.textContent = 'Approve';
    submitBtn.className = 'btn primary';
    remarks.placeholder = 'Enter operation approval remarks...';
  } else if (action === 'bu_head_approve') {
    form.action = '<?= e(Response::url('/employees/postings/bu-head-approve')) ?>';
    title.textContent = 'BU Head Approval Remarks';
    submitBtn.textContent = 'Approve';
    submitBtn.className = 'btn primary';
    remarks.placeholder = 'Enter BU Head approval remarks...';
  } else {
    form.action = '<?= e(Response::url('/employees/postings/reject')) ?>';
    title.textContent = 'Reject Manpower Posting';
    submitBtn.textContent = 'Reject';
    submitBtn.className = 'btn danger';
    remarks.placeholder = 'Enter rejection remarks...';
  }

  modal.style.display = 'flex';
  setTimeout(function () {
    remarks.focus();
  }, 50);
}

function closeManpowerPostingModal() {
  var modal = document.getElementById('manpowerPostingModal');
  if (modal) {
    modal.style.display = 'none';
  }
}

document.addEventListener('keydown', function (event) {
  if (event.key === 'Escape') {
    closeManpowerPostingModal();
  }
});

document.getElementById('manpowerPostingModal').addEventListener('click', function (event) {
  if (event.target === this) {
    closeManpowerPostingModal();
  }
});
</script>
