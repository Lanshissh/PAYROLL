<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\Auth;
use App\Models\ManpowerScheduleProposal;
use App\Models\ManpowerPostingRequest;

$u = Auth::user();
$lockedAgencyId = $lockedAgencyId ?? null;
$selectedAgencyId = $selectedAgencyId ?? null;
$selectedStatus = isset($selectedStatus) ? strtolower((string)$selectedStatus) : 'all';
$agencies = $agencies ?? [];
$employees = $employees ?? [];
$positionProfiles = $positionProfiles ?? [];
$scheduleProposals = $scheduleProposals ?? [];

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
  $isFinance = is_role('finance', 'finance_supervisor');
} else {
  $isFinance = in_array(strtolower((string)($u['role'] ?? '')), ['finance', 'finance_supervisor'], true);
}

$isBuHead = false;
if (function_exists('is_role')) {
  $isBuHead = is_role('bu_head', 'security_head');
} else {
  $isBuHead = in_array(strtolower((string)($u['role'] ?? '')), ['bu_head', 'security_head'], true);
}

$userRole = strtolower((string)($u['role'] ?? ''));
$isSecurityHead = $userRole === 'security_head';
$isBuHeadOnly = $userRole === 'bu_head';
$canCreateProposal = $isAgency && $selectedAgencyId;
$canFirstApprove = $isOperation || $isSecurityHead;
$canFinalApprove = $isBuHeadOnly;
$showProposalsSection = $canCreateProposal || !empty($scheduleProposals) || $canFirstApprove || $canFinalApprove;

$canPostManpower = $isAdmin || $isAgency;
$canEditLiveManpower = $isAdmin;
$canViewEmployeePayslips = $isAdmin || $isFinance;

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
  .propose-table th{
    font-size:11px;
    text-transform:uppercase;
    letter-spacing:.04em;
    color:#64748b;
  }
  .propose-table td{
    vertical-align:middle;
  }
  .propose-table-wrap{
    margin-top:8px;
  }
  .propose-change-arrow{
    color:#2563eb;
    font-weight:600;
  }
  html[data-theme="dark"] .propose-table th{
    color:#94a3b8;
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
  html[data-theme="dark"] #reviewProposalDesc{
    background:#1e293b !important;
    color:#cbd5e1 !important;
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
</div>


<?php
$pendingPostingRequests = $pendingPostingRequests ?? [];
$canSeePostingQueue = $isAdmin || $isOperation || $isAgency || $isBuHeadOnly || $isSecurityHead;
$showPostingSection   = $canSeePostingQueue && !empty($pendingPostingRequests);
?>

<?php if ($showPostingSection): ?>
<div class="card" style="margin-bottom:14px;">
  <div style="margin-bottom:12px;">
    <h2 style="margin-bottom:6px;">Manpower Posting Requests</h2>
    <div class="small" style="opacity:.85;">
      Personnel posting requests awaiting approval.
    </div>
  </div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Position</th>
          <th>Agency</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($pendingPostingRequests as $pr):
        $prStatus  = (string)($pr['status'] ?? '');
        $prCat     = strtolower(trim((string)($pr['agency_category'] ?? 'housekeeping')));
        $prIsSec   = $prCat === 'security';
        $prIsHk    = !$prIsSec;
        $prName    = trim((string)($pr['first_name'] ?? '') . ' ' . (string)($pr['last_name'] ?? ''));
        $prBadge   = match($prStatus) {
          'pending_operation'     => 'badge info',
          'pending_bu_head'       => 'badge warning',
          'pending_security_head' => 'badge warning',
          default                 => 'badge',
        };
      ?>
        <tr>
          <td data-label="Name"><strong><?= e($prName) ?></strong></td>
          <td data-label="Position"><?= e($pr['position'] ?? '—') ?></td>
          <td data-label="Agency">
            <?= e($pr['agency_name'] ?? '—') ?>
            <div class="small"><?= e(ucfirst($prCat)) ?></div>
          </td>
          <td data-label="Status">
            <span class="<?= $prBadge ?>">
              <?= e(ManpowerPostingRequest::stageLabel($prStatus)) ?>
            </span>
          </td>
          <td data-label="Actions">
            <div class="actions" style="gap:6px; flex-wrap:wrap;">
              <?php if ($isOperation && $prStatus === 'pending_operation' && $prIsHk): ?>
                <form method="post" action="<?= e(Response::url('/employees/postings/operation-approve')) ?>" data-confirm="Approve this manpower posting?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id"   value="<?= e((string)$pr['id']) ?>">
                  <button class="btn" type="submit">Approve</button>
                </form>
                <form method="post" action="<?= e(Response::url('/employees/postings/reject')) ?>" data-confirm="Reject this manpower posting?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id"   value="<?= e((string)$pr['id']) ?>">
                  <button class="btn danger" type="submit">Reject</button>
                </form>
              <?php elseif ($isSecurityHead && $prStatus === 'pending_security_head' && $prIsSec): ?>
                <form method="post" action="<?= e(Response::url('/employees/postings/security-head-approve')) ?>" data-confirm="Approve this manpower posting?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id"   value="<?= e((string)$pr['id']) ?>">
                  <button class="btn" type="submit">Approve</button>
                </form>
                <form method="post" action="<?= e(Response::url('/employees/postings/reject')) ?>" data-confirm="Reject this manpower posting?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id"   value="<?= e((string)$pr['id']) ?>">
                  <button class="btn danger" type="submit">Reject</button>
                </form>
              <?php elseif ($isBuHeadOnly && $prStatus === 'pending_bu_head' && $prIsHk): ?>
                <form method="post" action="<?= e(Response::url('/employees/postings/bu-head-approve')) ?>" data-confirm="Final approve this manpower posting?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id"   value="<?= e((string)$pr['id']) ?>">
                  <button class="btn primary" type="submit">Final Approve</button>
                </form>
                <form method="post" action="<?= e(Response::url('/employees/postings/reject')) ?>" data-confirm="Reject this manpower posting?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id"   value="<?= e((string)$pr['id']) ?>">
                  <button class="btn danger" type="submit">Reject</button>
                </form>
              <?php elseif ($isAdmin): ?>
                <?php if ($prStatus === 'pending_operation'): ?>
                  <form method="post" action="<?= e(Response::url('/employees/postings/operation-approve')) ?>" data-confirm="Approve as Operation?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id"   value="<?= e((string)$pr['id']) ?>">
                    <button class="btn" type="submit">Op. Approve</button>
                  </form>
                <?php elseif ($prStatus === 'pending_security_head'): ?>
                  <form method="post" action="<?= e(Response::url('/employees/postings/security-head-approve')) ?>" data-confirm="Approve as Security Head?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id"   value="<?= e((string)$pr['id']) ?>">
                    <button class="btn" type="submit">Sec. Approve</button>
                  </form>
                <?php elseif ($prStatus === 'pending_bu_head'): ?>
                  <form method="post" action="<?= e(Response::url('/employees/postings/bu-head-approve')) ?>" data-confirm="Final approve as BU Head?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id"   value="<?= e((string)$pr['id']) ?>">
                    <button class="btn primary" type="submit">BU Approve</button>
                  </form>
                <?php endif; ?>
                <form method="post" action="<?= e(Response::url('/employees/postings/reject')) ?>" data-confirm="Reject this posting?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id"   value="<?= e((string)$pr['id']) ?>">
                  <button class="btn danger" type="submit">Reject</button>
                </form>
              <?php else: ?>
                <span class="small">—</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>


<?php if ($showProposalsSection): ?>
<div class="card" style="margin-bottom:14px;">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; margin-bottom:12px;">
    <div>
      <h2 style="margin-bottom:6px;">Manpower Schedule Proposals</h2>
      <div class="small" style="opacity:.85;">
        Propose schedule changes for existing manpower records.
      </div>
    </div>
    <?php if ($canCreateProposal): ?>
      <button class="btn primary" type="button" data-open-modal="createProposalModal">+ New Proposal</button>
    <?php endif; ?>
  </div>

  <?php $hasProposals = !empty($scheduleProposals); if ($hasProposals): ?>
  <div class="table-wrap propose-table-wrap">
    <table class="table responsive-table propose-table">
      <thead>
        <tr>
          <th>Employee</th>
          <th>Position</th>
          <th>Schedule Changes</th>
          <th>Effective</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($scheduleProposals as $p):
        $ps = strtolower((string)($p['status'] ?? 'draft'));
        $pname = trim((string)($p['first_name'] ?? '') . ' ' . (string)($p['last_name'] ?? ''));
        $pno = (string)($p['employee_no'] ?? '');
        $pcat = $agencyCategoryMap[(int)($p['agency_id'] ?? 0)] ?? 'housekeeping';
        $phk = $pcat === 'housekeeping';
        $psec = $pcat === 'security';
        $badgeCls = match($ps) {
          'draft' => 'badge',
          'submitted' => 'badge info',
          'operation_approved' => 'badge warning',
          'approved' => 'badge success',
          'rejected' => 'badge danger',
          default => 'badge',
        };
      ?>
        <tr>
          <td data-label="Employee">
            <strong><?= e($pname) ?></strong>
            <div class="small"><?= e($pno) ?></div>
          </td>
          <td data-label="Position">
            <div><?= e($p['current_position'] ?? '—') ?></div>
            <?php if (!empty($p['proposed_position']) && $p['proposed_position'] !== $p['current_position']): ?>
              <div class="small propose-change-arrow">→ <?= e($p['proposed_position']) ?></div>
            <?php endif; ?>
          </td>
          <td data-label="Schedule Changes">
            <?php
            $sch = [];
            if (!empty($p['proposed_shift_start'])) $sch[] = 'Start: ' . e($p['proposed_shift_start']);
            if (!empty($p['proposed_shift_end'])) $sch[] = 'End: ' . e($p['proposed_shift_end']);
            if (!empty($p['proposed_rest_days']) && $p['proposed_rest_days'] !== '0') $sch[] = 'Rest: ' . e($p['proposed_rest_days']) . 'd';
            echo !empty($sch) ? implode('<br>', $sch) : '<span class="small">—</span>';
            ?>
          </td>
          <td data-label="Effective"><?= e($p['effective_date'] ?? '—') ?></td>
          <td data-label="Status"><span class="<?= $badgeCls ?>"><?= e(ManpowerScheduleProposal::stageLabel($ps)) ?></span></td>
          <td data-label="Actions">
            <div class="actions" style="gap:6px; flex-wrap:wrap;">
              <?php if ($isAgency && $ps === 'draft'): ?>
                <form method="post" action="<?= e(Response::url('/employees/proposals/submit')) ?>" data-confirm="Submit this proposal for review?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)$p['id']) ?>">
                  <button class="btn" type="submit">Submit</button>
                </form>
              <?php elseif ($isAgency && $ps === 'rejected'): ?>
                <form method="post" action="<?= e(Response::url('/employees/proposals/submit')) ?>" data-confirm="Resubmit this proposal for review?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)$p['id']) ?>">
                  <button class="btn" type="submit">Resubmit</button>
                </form>
              <?php elseif ($isOperation && $ps === 'submitted' && $phk): ?>
                <button class="btn" type="button" data-action="approve" data-pid="<?= e((string)$p['id']) ?>" data-open-modal="reviewProposalModal">Approve</button>
                <button class="btn danger" type="button" data-action="reject" data-pid="<?= e((string)$p['id']) ?>" data-open-modal="reviewProposalModal">Reject</button>
              <?php elseif ($isSecurityHead && $ps === 'submitted' && $psec): ?>
                <button class="btn" type="button" data-action="approve" data-pid="<?= e((string)$p['id']) ?>" data-open-modal="reviewProposalModal">Approve</button>
                <button class="btn danger" type="button" data-action="reject" data-pid="<?= e((string)$p['id']) ?>" data-open-modal="reviewProposalModal">Reject</button>
              <?php elseif ($isBuHeadOnly && $ps === 'operation_approved' && $phk): ?>
                <button class="btn" type="button" data-action="final-approve" data-pid="<?= e((string)$p['id']) ?>" data-open-modal="reviewProposalModal">Final Approve</button>
                <button class="btn danger" type="button" data-action="reject" data-pid="<?= e((string)$p['id']) ?>" data-open-modal="reviewProposalModal">Reject</button>
              <?php else: ?>
                <span class="small">—</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div style="text-align:center; padding:24px;">
      <div style="font-weight:700; margin-bottom:6px;">No schedule proposals yet</div>
      <div class="small" style="opacity:.8;">
        Create a new proposal to suggest changes to an employee's schedule.
      </div>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>


<?php if ($canPostManpower): ?>
<!-- CREATE MODAL -->
<div class="modal-overlay" id="empCreateModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title"><?= $isAgency ? 'Add Manpower' : 'Add Manpower / Employee' ?></h3>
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
          <?php if ($isAdmin): ?>
            <div>
              <label>Biometrics UID</label>
              <input class="input" name="biometrics_uid" placeholder="Example: 1 or 4">
              <div class="field-hint">
                Keep this as the K40 numeric internal UID for attendance logs. The device User ID can be the Employee No, such as <strong>EMP-001</strong>.
              </div>
            </div>
          <?php endif; ?>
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
        <button class="btn primary" type="submit">Save Manpower</button>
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


<!-- CREATE PROPOSAL MODAL -->
<div class="modal-overlay" id="createProposalModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal" tabindex="-1" style="max-width:560px;">
    <div class="modal-header">
      <h3 class="modal-title">New Schedule Proposal</h3>
      <div class="small" style="margin-top:4px; opacity:.8;">Propose schedule changes for an existing employee.</div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/employees/proposals/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Employee</label>
        <select class="input proposal-employee-select" name="employee_id" required>
          <option value="" disabled selected>Select employee…</option>
          <?php foreach ($employees as $emp):
            $empName = trim((string)($emp['first_name'] ?? '') . ' ' . (string)($emp['last_name'] ?? ''));
          ?>
            <option value="<?= e((string)$emp['id']) ?>" data-position="<?= e($emp['position'] ?? '') ?>">
              <?= e($empName) ?> (<?= e($emp['employee_no'] ?? '') ?>)
            </option>
          <?php endforeach; ?>
        </select>

        <div class="row">
          <div>
            <label>Current Position</label>
            <input class="input proposal-current-position" type="text" readonly placeholder="Select an employee first">
          </div>
          <div>
            <label>Proposed Position</label>
            <select class="input" name="proposed_position">
              <option value="">No change</option>
              <?php foreach ($positionProfiles as $profile): ?>
                <option value="<?= e((string)($profile['position_name'] ?? '')) ?>">
                  <?= e((string)($profile['position_name'] ?? '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Proposed Shift Start</label>
            <input class="input" type="time" name="proposed_shift_start">
          </div>
          <div>
            <label>Proposed Shift End</label>
            <input class="input" type="time" name="proposed_shift_end">
          </div>
        </div>

        <div class="row">
          <div>
            <label>Proposed Rest Days</label>
            <select class="input" name="proposed_rest_days">
              <option value="0">0 days</option>
              <option value="1">1 day</option>
              <option value="2" selected>2 days</option>
              <option value="3">3 days</option>
              <option value="4">4 days</option>
              <option value="5">5 days</option>
              <option value="6">6 days</option>
            </select>
          </div>
          <div>
            <label>Effective Date</label>
            <input class="input" type="date" name="effective_date">
          </div>
        </div>

        <label>Reason for Change</label>
        <textarea class="input" name="reason" rows="3" placeholder="Explain the reason for this schedule change…"></textarea>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit">Save as Draft</button>
      </div>
    </form>
  </div>
</div>

<!-- REVIEW PROPOSAL MODAL -->
<div class="modal-overlay" id="reviewProposalModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal" tabindex="-1" style="max-width:480px;">
    <div class="modal-header">
      <h3 class="modal-title" id="reviewModalTitle">Review Proposal</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="" id="reviewProposalForm">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="reviewProposalId" value="">

        <div id="reviewProposalDesc" class="small" style="margin-bottom:14px; padding:12px; border-radius:10px; background:#f8fafc;"></div>

        <label>
          Remarks
          <span id="reviewRemarksRequiredLabel" style="color:#dc2626; font-weight:700; display:none;">(required)</span>
        </label>
        <textarea class="input" name="remarks" id="reviewRemarks" rows="3" placeholder="Enter remarks…"></textarea>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit" id="reviewSubmitBtn">Submit</button>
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

      if(modalId === 'createProposalModal'){
        var proposalForm = document.getElementById('createProposalModal').querySelector('form');
        if(proposalForm) proposalForm.reset();
        var posField = document.querySelector('.proposal-current-position');
        if(posField) posField.value = '';
      }

      openModal(modalId);
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }
  });

  /* proposal: auto-fill current position on employee select */
  document.addEventListener('change', function(e){
    if(e.target.matches('.proposal-employee-select')){
      var opt = e.target.options[e.target.selectedIndex];
      var pos = opt ? opt.getAttribute('data-position') || '' : '';
      var posInput = document.querySelector('.proposal-current-position');
      if(posInput) posInput.value = pos;
    }
  });

  /* proposal: review modal setup */
  document.addEventListener('click', function(e){
    var btn = e.target.closest('[data-open-modal="reviewProposalModal"]');
    if(!btn) return;

    var action = btn.getAttribute('data-action');
    var pid = btn.getAttribute('data-pid');
    var titleEl = document.getElementById('reviewModalTitle');
    var formEl = document.getElementById('reviewProposalForm');
    var idEl = document.getElementById('reviewProposalId');
    var descEl = document.getElementById('reviewProposalDesc');
    var remarksLabel = document.getElementById('reviewRemarksRequiredLabel');
    var submitBtn = document.getElementById('reviewSubmitBtn');

    if(titleEl) titleEl.textContent = action === 'approve'
      ? 'Approve Proposal'
      : action === 'final-approve'
        ? 'Final Approve Proposal'
        : 'Reject Proposal';

    if(formEl) formEl.action = action === 'approve'
      ? '<?= e(Response::url('/employees/proposals/approve')) ?>'
      : action === 'final-approve'
        ? '<?= e(Response::url('/employees/proposals/final-approve')) ?>'
        : '<?= e(Response::url('/employees/proposals/reject')) ?>';

    if(idEl) idEl.value = pid || '';

    if(descEl) descEl.textContent = action === 'approve'
      ? 'You are about to approve this schedule proposal. After approval, the BU Head will be notified for final confirmation.'
      : action === 'final-approve'
        ? 'You are about to give final approval to this schedule proposal. This will apply the proposed changes to the employee record.'
        : 'You are about to reject this schedule proposal. The agency can resubmit it after making changes.';

    if(remarksLabel) remarksLabel.style.display = action === 'reject' ? 'inline' : 'none';

    if(submitBtn){
      submitBtn.textContent = action === 'reject' ? 'Reject Proposal' : 'Approve Proposal';
      submitBtn.className = action === 'reject' ? 'btn danger' : 'btn primary';
    }
  });

  /* proposal: require remarks when rejecting */
  document.addEventListener('submit', function(e){
    var form = e.target;
    if(form && form.id === 'reviewProposalForm'){
      var action = form.action || '';
      if(action.indexOf('reject') !== -1){
        var remarks = (form.querySelector('[name="remarks"]') || {}).value || '';
        if(!remarks.trim()){
          e.preventDefault();
          alert('Remarks are required when rejecting a proposal.');
        }
      }
    }
  });
})();

</script>
