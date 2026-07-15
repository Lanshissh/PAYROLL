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
$employeeFilesByEmployee = $employeeFilesByEmployee ?? [];
$positionProfiles = $positionProfiles ?? [];
if (!isset($biometricsUidAvailability) || !is_array($biometricsUidAvailability)) {
  $biometricsUidAvailability = [];
}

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

$employeeFilesForClient = static function (array $files): string {
  $rows = [];
  foreach ($files as $file) {
    if (!is_array($file)) {
      continue;
    }

    $path = trim((string)($file['file_path'] ?? ''));
    if ($path === '') {
      continue;
    }

    $name = trim((string)($file['original_name'] ?? ''));
    if ($name === '') {
      $name = basename(str_replace('\\', '/', $path));
    }

    $rows[] = [
      'name' => $name !== '' ? $name : 'Employee file',
      'url' => Response::url($path),
      'type' => strtoupper((string)($file['file_type'] ?? '')),
      'date' => (string)($file['created_at'] ?? ''),
    ];
  }

  return (string)json_encode($rows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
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

$canPostManpower = $isAgency;
$canUploadEmployeeFiles = $isAgency;
$canBulkUploadEmployeePhotos = $isAgency;
$canEditLiveManpower = $isAdmin;
$hasEmployeeFilter = $selectedAgencyId !== null || $selectedStatus !== 'all';
$lockedAgencyName = '';
foreach ($agencies as $agencyRow) {
  if ((int)($agencyRow['id'] ?? 0) === (int)$lockedAgencyId) {
    $lockedAgencyName = (string)($agencyRow['name'] ?? '');
    break;
  }
}

$calHref = Response::url('/employees/schedule');
if ($selectedAgencyId) {
  $calHref .= '?agency_id=' . (int)$selectedAgencyId;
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
  .employee-photo-button{
    display:inline-flex;
    width:40px;
    height:40px;
    flex:0 0 auto;
    padding:0;
    border:0;
    border-radius:14px;
    background:transparent;
    cursor:pointer;
  }
  .employee-photo-button:focus-visible{
    outline:3px solid rgba(37, 99, 235, .28);
    outline-offset:3px;
  }
  .employee-photo-button .employee-photo{
    width:100%;
    height:100%;
  }
  .employee-photo.preview{
    width:68px;
    height:68px;
    border-radius:18px;
  }
  .employee-photo-full{
    display:block;
    width:100%;
    max-height:70vh;
    object-fit:contain;
    border:1px solid #dbe5f2;
    border-radius:18px;
    background:#f8fafc;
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
  .biometric-availability-widget{
    display:grid;
    grid-template-columns:minmax(0, 1fr) auto auto;
    align-items:center;
    gap:18px;
    margin:0 0 14px;
    padding:16px 18px;
    border:1px solid #bfdbfe;
    border-radius:18px;
    background:linear-gradient(135deg, #eff6ff 0%, #f8fbff 58%, #ecfeff 100%);
    box-shadow:0 14px 30px rgba(37, 99, 235, .08);
  }
  .biometric-availability-copy{
    min-width:0;
  }
  .biometric-availability-eyebrow{
    margin-bottom:4px;
    color:#2563eb;
    font-size:11px;
    font-weight:900;
    letter-spacing:.08em;
    text-transform:uppercase;
  }
  .biometric-availability-title{
    margin:0;
    color:#10213d;
    font-size:17px;
    line-height:1.25;
  }
  .biometric-availability-meta{
    margin-top:5px;
    color:#64748b;
    font-size:12px;
    line-height:1.45;
  }
  .biometric-availability-value{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:86px;
    min-height:58px;
    padding:8px 18px;
    border:1px solid #93c5fd;
    border-radius:16px;
    background:#fff;
    color:#1d4ed8;
    font:inherit;
    font-size:28px;
    font-weight:900;
    cursor:pointer;
    box-shadow:0 10px 22px rgba(37, 99, 235, .12);
  }
  .biometric-availability-value:hover,
  .biometric-availability-value:focus-visible{
    border-color:#2563eb;
    background:#f8fbff;
    outline:3px solid rgba(37, 99, 235, .18);
    outline-offset:2px;
  }
  .biometric-availability-value:disabled{
    cursor:not-allowed;
    opacity:.55;
  }
  .biometric-availability-actions{
    display:flex;
    align-items:center;
    justify-content:flex-end;
    gap:8px;
    flex-wrap:wrap;
  }
  .biometric-availability-status{
    min-height:18px;
    margin-top:4px;
    color:#2563eb;
    font-size:11px;
    font-weight:700;
  }
  .biometric-availability-status[data-error="true"]{
    color:#b91c1c;
  }
  .biometric-field-row{
    display:flex;
    align-items:center;
    gap:8px;
  }
  .biometric-field-row .input{
    min-width:0;
    flex:1 1 auto;
  }
  .biometric-field-row .btn{
    flex:0 0 auto;
    white-space:nowrap;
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
  .employee-file-empty{
    padding:16px;
    border:1px dashed #cbd5e1;
    border-radius:12px;
    color:#64748b;
    font-size:13px;
    background:#f8fafc;
  }
  .employee-file-list{
    display:grid;
    gap:10px;
    max-height:320px;
    overflow:auto;
    padding-right:4px;
  }
  .employee-file-item{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    padding:10px 12px;
    border:1px solid #dbe5f2;
    border-radius:12px;
    background:#fff;
  }
  .employee-file-name{
    border:0;
    padding:0;
    background:transparent;
    color:#1d4ed8;
    font:inherit;
    font-size:13px;
    font-weight:800;
    text-align:left;
    cursor:pointer;
  }
  .employee-file-name:hover{
    text-decoration:underline;
  }
  .employee-file-item .small{
    font-size:11px;
  }
  .employee-file-upload-box{
    display:grid;
    gap:10px;
    margin-top:14px;
    padding-top:14px;
    border-top:1px solid #e5e7eb;
  }
  .employee-file-preview-frame{
    width:100%;
    min-height:420px;
    border:1px solid #dbe5f2;
    border-radius:12px;
    background:#f8fafc;
  }
  .employee-file-preview-image{
    display:block;
    width:100%;
    max-height:520px;
    object-fit:contain;
    border:1px solid #dbe5f2;
    border-radius:12px;
    background:#f8fafc;
  }
  .employee-file-preview-fallback{
    padding:18px;
    border:1px dashed #cbd5e1;
    border-radius:12px;
    background:#f8fafc;
    color:#64748b;
  }
  .employee-actions-col,
  .employee-actions-cell{
    text-align:center;
  }
  .employee-actions-inner{
    width:100%;
    margin:0 auto;
    justify-content:center !important;
    align-items:center;
  }
  .employee-filter-modal .modal{
    max-width:560px;
    border-radius:22px;
  }
  .employee-bulk-modal .modal,
  .employee-entry-choice-modal .modal{
    max-width:650px;
    border-radius:22px;
  }
  .employee-entry-choice-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:14px;
  }
  .employee-entry-choice-btn{
    width:100%;
    display:grid;
    gap:8px;
    padding:18px;
    border-radius:18px;
    border:1px solid #dbe5f2;
    background:linear-gradient(135deg, #f8fbff 0%, #eef6ff 100%);
    color:#10213d;
    text-align:left;
    cursor:pointer;
    transition:transform .15s ease, box-shadow .15s ease, border-color .15s ease;
  }
  .employee-entry-choice-btn:hover{
    transform:translateY(-1px);
    border-color:#93c5fd;
    box-shadow:0 18px 32px rgba(59, 130, 246, 0.12);
  }
  .employee-entry-choice-btn strong{
    font-size:16px;
    line-height:1.25;
  }
  .employee-entry-choice-btn .small{
    color:#475569;
  }
    .employee-import-box{
    padding:16px 18px;
    border:1px solid #dbe5f2;
    border-radius:18px;
    background:linear-gradient(135deg, #f8fbff 0%, #f1f7ff 100%);
  }
  .employee-import-box label{
    display:block;
    margin-bottom:8px;
    font-size:12px;
    font-weight:800;
    letter-spacing:.04em;
    text-transform:uppercase;
    color:#52647f;
  }
  .employee-import-actions{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    align-items:center;
    margin-top:14px;
  }.employee-page-actions{
    justify-content:flex-end;
  }
  .employee-summary-fab{
    position:fixed;
    right:24px;
    bottom:24px;
    z-index:80;
    width:52px;
    height:52px;
    border-radius:50%;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    border:1px solid #bfdbfe;
    background:#2563eb;
    color:#fff;
    font-size:26px;
    font-weight:900;
    line-height:1;
    box-shadow:0 18px 34px rgba(37,99,235,.28);
    cursor:pointer;
    transition:transform .16s ease, box-shadow .16s ease, background .16s ease;
  }
  .employee-summary-fab:hover,
  .employee-summary-fab:focus-visible{
    transform:translateY(-2px);
    background:#1d4ed8;
    box-shadow:0 22px 42px rgba(37,99,235,.34);
    outline:none;
  }
  .employee-summary-modal .modal{
    max-width:860px;
    border-radius:24px;
  }
  .employee-summary-modal .modal-body{
    display:grid;
    gap:16px;
  }
  .employee-summary-calendar{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:14px;
    padding:16px;
    border:1px solid #dbe5f2;
    border-radius:18px;
    background:linear-gradient(135deg, #f8fbff 0%, #eef6ff 100%);
  }
  .employee-summary-calendar h4{
    margin:0 0 4px;
    font-size:16px;
  }
  .employee-summary-calendar p{
    margin:0;
    color:#64748b;
    font-size:14px;
  }
  .employee-summary-grid{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:12px;
  }
  .employee-summary-grid .mini-kpi{
    min-width:0;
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
    justify-content:center !important;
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
  html[data-theme="dark"] .biometric-availability-widget{
    border-color:#334155 !important;
    background:linear-gradient(135deg, #182230 0%, #111827 100%) !important;
    box-shadow:none !important;
  }
  html[data-theme="dark"] .biometric-availability-eyebrow,
  html[data-theme="dark"] .biometric-availability-status{
    color:#93c5fd !important;
  }
  html[data-theme="dark"] .biometric-availability-status[data-error="true"]{
    color:#fca5a5 !important;
  }
  html[data-theme="dark"] .biometric-availability-title{
    color:#f4f7fb !important;
  }
  html[data-theme="dark"] .biometric-availability-meta{
    color:#9aa7b8 !important;
  }
  html[data-theme="dark"] .biometric-availability-value{
    border-color:#3b82f6 !important;
    background:#0f172a !important;
    color:#bfdbfe !important;
    box-shadow:none !important;
  }
  html[data-theme="dark"] .rate-badge{
    border-color:rgba(74,222,128,.34) !important;
    background:rgba(74,222,128,.14) !important;
    color:#86efac !important;
  }
  html[data-theme="dark"] .employee-file-empty{
    border-color:#334155 !important;
    background:#111827 !important;
    color:#9aa7b8 !important;
  }
  html[data-theme="dark"] .employee-file-item{
    border-color:#334155 !important;
    background:#111827 !important;
  }
  html[data-theme="dark"] .employee-file-name{
    color:#bfdbfe !important;
  }
  html[data-theme="dark"] .employee-file-upload-box{
    border-color:#334155 !important;
  }
  html[data-theme="dark"] .employee-file-preview-frame,
  html[data-theme="dark"] .employee-file-preview-image,
  html[data-theme="dark"] .employee-file-preview-fallback{
    border-color:#334155 !important;
    background:#111827 !important;
    color:#9aa7b8 !important;
  }
  html[data-theme="dark"] .employee-photo{
    border-color:#334155 !important;
    box-shadow:none !important;
  }
  html[data-theme="dark"] .employee-photo-full{
    border-color:#334155 !important;
    background:#111827 !important;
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
  html[data-theme="dark"] .employee-bulk-modal .modal,
  html[data-theme="dark"] .employee-entry-choice-modal .modal{
    border-color:#2b3546 !important;
    background:#171e2a !important;
    color:#e8edf5 !important;
  }
  html[data-theme="dark"] .employee-entry-choice-btn{
    border-color:#334155 !important;
    background:linear-gradient(135deg, #182230 0%, #111827 100%) !important;
    color:#f4f7fb !important;
  }
  html[data-theme="dark"] .employee-entry-choice-btn .small{
    color:#9aa7b8 !important;
  }
  html[data-theme="dark"] .employee-import-box{
    border-color:#334155 !important;
    background:linear-gradient(135deg, #182230 0%, #111827 100%) !important;
  }
  html[data-theme="dark"] .employee-import-box label{
    color:#9aa7b8 !important;
  }
  html[data-theme="dark"] .employee-summary-modal .modal{
    border-color:#2b3546 !important;
    background:#171e2a !important;
    color:#e8edf5 !important;
  }
  html[data-theme="dark"] .employee-summary-calendar{
    border-color:#334155 !important;
    background:linear-gradient(135deg, #182230 0%, #111827 100%) !important;
  }
  html[data-theme="dark"] .employee-summary-calendar p{
    color:#9aa7b8 !important;
  }
  @media (max-width: 720px){
    .biometric-availability-widget{
      grid-template-columns:1fr;
      gap:12px;
      padding:14px;
    }
    .biometric-availability-value{
      width:100%;
    }
    .biometric-availability-actions{
      display:grid;
      grid-template-columns:1fr 1fr;
    }
    .biometric-availability-actions .btn{
      width:100%;
      justify-content:center;
    }
    .biometric-field-row{
      align-items:stretch;
      flex-direction:column;
    }
    .biometric-field-row .btn{
      width:100%;
      justify-content:center;
    }
    .employee-page-actions{
      justify-content:stretch;
    }
    .employee-page-actions .btn{
      width:100%;
      justify-content:center;
    }
    .employee-summary-fab{
      right:16px;
      bottom:16px;
      width:48px;
      height:48px;
      font-size:24px;
    }
    .employee-summary-calendar{
      align-items:stretch;
      flex-direction:column;
    }
    .employee-summary-calendar .btn{
      width:100%;
      justify-content:center;
    }
    .employee-summary-grid{
      grid-template-columns:1fr;
    }
    .employee-filter-grid,
    .employee-entry-choice-grid{
      grid-template-columns:1fr;
    }
    .employee-actions-cell{
      white-space:normal;
    }
    .employee-actions-inner{
      justify-content:center !important;
    }
  }
</style>

<div class="modal-overlay employee-summary-modal" id="employeeSummaryModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="employeeSummaryTitle" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="employeeSummaryTitle">Employee summary</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Quick manpower totals and schedule calendar access.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close employee summary">&times;</button>
    </div>

    <div class="modal-body">
      <div class="employee-summary-calendar">
        <div>
          <h4>Schedule calendar</h4>
          <p>Open the calendar view for the current manpower schedule context.</p>
        </div>
        <a class="btn primary" href="<?= e($calHref) ?>">Open Calendar</a>
      </div>

      <div class="employee-summary-grid">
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
    </div>
  </div>
</div>

<button class="employee-summary-fab" type="button" data-open-modal="employeeSummaryModal" aria-label="Open employee summary" title="Employee summary">?</button>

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
<div class="modal-overlay employee-entry-choice-modal" id="employeeEntryChoiceModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="employeeEntryChoiceTitle" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="employeeEntryChoiceTitle">Add Manpower</h3>
        <div class="small">Choose how you want to create manpower records.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close add manpower">&times;</button>
    </div>

    <div class="modal-body">
      <div class="employee-entry-choice-grid">
        <button class="employee-entry-choice-btn" type="button" data-open-modal="empCreateModal" data-close-current-modal="true">
          <strong>Single Manpower</strong>
          <div class="small">Open the manual entry form to create one manpower record at a time.</div>
        </button>

        <button class="employee-entry-choice-btn" type="button" data-open-modal="employeeBulkModal" data-close-current-modal="true">
          <strong>Bulk Import</strong>
          <div class="small">Upload the completed template to import multiple manpower rows in one go.</div>
        </button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php if ($canPostManpower): ?>
<div class="modal-overlay employee-bulk-modal" id="employeeBulkModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="employeeBulkTitle" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="employeeBulkTitle">Bulk Import Manpower</h3>
        <div class="small">Upload your manpower template in CSV, XLSX, or XLS format.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close bulk manpower">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/employees/bulk-import')) ?>" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <div class="employee-import-box">
          <label>Import File</label>
          <input class="input" type="file" name="manpower_import_file" accept=".csv,.xlsx,.xls" required>

          <div class="field-hint">
            Expected columns:
            <strong>Agency ID, Employee ID, First Name, Last Name, Position / Designation</strong>
          </div>

          <div class="field-hint">
            <strong>Employee ID</strong> is the ID from the agency. The system creates the Employee Number automatically, such as EMP-005.
          </div>

          <div class="field-hint">
            Agency users may leave <strong>Agency ID</strong> blank; the system will use their assigned agency.
          </div>

          <div class="field-hint">
            Daily and hourly rates are applied automatically from <strong>Position / Designation</strong>.
          </div>

          <div class="field-hint">
            <strong>Biometrics UID</strong> is assigned later by the system admin.
          </div>

          <div class="field-hint">
            You may upload a completed XLSX, XLS, or CSV file created from the manpower template.
          </div>

          <div class="employee-import-actions">
            <button class="btn primary" type="submit">Import Manpower File</button>
            <a class="btn" href="<?= e(Response::url('/employees/bulk-template')) ?>">Download Template</a>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($canBulkUploadEmployeePhotos): ?>
<div class="modal-overlay employee-bulk-modal" id="employeeBulkPhotoModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="employeeBulkPhotoTitle" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="employeeBulkPhotoTitle">Bulk Upload Profile Photos</h3>
        <div class="small">Select photos named by Employee Number.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close bulk profile photos">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/employees/photos/bulk-upload')) ?>" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <div class="employee-import-box">
          <?php if ($lockedAgencyId !== null && $lockedAgencyId !== ''): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$lockedAgencyId) ?>">
            <label>Agency</label>
            <input class="input" value="<?= e($lockedAgencyName !== '' ? $lockedAgencyName : 'Assigned agency') ?>" disabled>
          <?php else: ?>
            <label>Agency</label>
            <select class="input" name="agency_id" required>
              <option value="" disabled <?= $selectedAgencyId === null ? 'selected' : '' ?>>-- Select agency --</option>
              <?php foreach ($agencies as $a): ?>
                <option value="<?= e((string)$a['id']) ?>" <?= ((string)$selectedAgencyId === (string)$a['id']) ? 'selected' : '' ?>>
                  <?= e($a['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>

          <label style="margin-top:14px;">Profile Photos</label>
          <input class="input" type="file" name="employee_photos[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple required>

          <div class="field-hint">
            Name each photo using the <strong>Employee Number</strong> shown in the manpower list, for example
            <strong>EMP-005.jpg</strong>. Do not use the internal database ID.
          </div>

          <div class="field-hint">
            Select multiple <strong>JPG, PNG, GIF, or WEBP</strong> files at once. Each photo can be up to 5 MB.
          </div>

          <div class="employee-import-actions">
            <button class="btn primary" type="submit">Upload Profile Photos</button>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="actions page-top-actions employee-page-actions">
  <?php if ($canPostManpower): ?>
    <button class="btn primary" type="button" data-open-modal="employeeEntryChoiceModal">
      + Add Manpower
    </button>
  <?php endif; ?>
  <?php if ($canBulkUploadEmployeePhotos): ?>
    <button class="btn" type="button" data-open-modal="employeeBulkPhotoModal">
      Bulk Photos
    </button>
  <?php endif; ?>
</div>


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
            : ($isAgency ? 'View existing manpower records and add new manpower directly.' : 'Manage manpower profile.')) ?>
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

  <?php if ($isAdmin): ?>
    <?php
      $nextBiometricsUid = $biometricsUidAvailability['next_uid'] ?? null;
      $highestBiometricsUid = $biometricsUidAvailability['highest_uid'] ?? null;
      $usedBiometricsUidCount = (int)($biometricsUidAvailability['used_count'] ?? 0);
    ?>
    <section
      class="biometric-availability-widget"
      data-biometric-availability
      data-refresh-url="<?= e(Response::url('/employees/biometrics/next-available')) ?>"
      data-next-uid="<?= e($nextBiometricsUid !== null ? (string)$nextBiometricsUid : '') ?>"
      aria-labelledby="biometricAvailabilityTitle"
    >
      <div class="biometric-availability-copy">
        <div class="biometric-availability-eyebrow">Admin biometrics helper</div>
        <h3 class="biometric-availability-title" id="biometricAvailabilityTitle">Next available biometrics UID</h3>
        <div class="biometric-availability-meta">
          Lowest unused UID across employee records and device mappings.
          Highest assigned: <strong data-highest-uid><?= e($highestBiometricsUid !== null ? (string)$highestBiometricsUid : 'None') ?></strong>
          &middot; Used: <strong data-used-uid-count><?= e((string)$usedBiometricsUidCount) ?></strong>
        </div>
        <div class="biometric-availability-status" data-biometric-status role="status" aria-live="polite"></div>
      </div>

      <button
        class="biometric-availability-value"
        type="button"
        data-biometric-copy
        title="Copy the next available UID"
        aria-label="Copy next available biometrics UID <?= e($nextBiometricsUid !== null ? (string)$nextBiometricsUid : '') ?>"
        <?= $nextBiometricsUid === null ? 'disabled' : '' ?>
      >
        <span data-next-uid-value><?= e($nextBiometricsUid !== null ? (string)$nextBiometricsUid : '—') ?></span>
      </button>

      <div class="biometric-availability-actions">
        <button class="btn" type="button" data-biometric-refresh>Refresh</button>
        <button class="btn primary" type="button" data-biometric-copy <?= $nextBiometricsUid === null ? 'disabled' : '' ?>>Copy UID</button>
      </div>
    </section>
  <?php endif; ?>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th>Employee Number</th>
          <th>Employee ID</th>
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
        <?php $displayName = trim((string)($e['first_name'] ?? '') . ' ' . (string)($e['last_name'] ?? '')); ?>
        <?php $photoUrl = $employeePhotoUrl($e); ?>
        <?php $employeeFiles = $employeeFilesByEmployee[(int)($e['id'] ?? 0)] ?? []; ?>
        <?php $employeeFileCount = count($employeeFiles); ?>
        <tr>
          <td data-label="Employee Number"><?= e($e['employee_no'] ?? ('EMP-'.$e['id'])) ?></td>
          <td data-label="Employee ID"><?= e(trim((string)($e['agency_employee_id'] ?? '')) !== '' ? (string)$e['agency_employee_id'] : '-') ?></td>
          <td data-label="Name">
            <div class="employee-identity">
              <button
                class="employee-photo-button"
                type="button"
                data-employee-photo-preview="<?= e($photoUrl) ?>"
                data-employee-photo-name="<?= e($displayName !== '' ? $displayName : 'Employee') ?>"
                aria-label="View <?= e($displayName !== '' ? $displayName : 'employee') ?> photo"
              >
                <img class="employee-photo" src="<?= e($photoUrl) ?>" alt="<?= e($displayName !== '' ? $displayName : 'Employee') ?> photo">
              </button>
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
                  data-employee_no="<?= e((string)($e['employee_no'] ?? '')) ?>"
                  data-agency_employee_id="<?= e((string)($e['agency_employee_id'] ?? '')) ?>"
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
                <button
                  class="btn"
                  type="button"
                  data-open-modal="employeeFilesModal"
                  data-file-employee-id="<?= e((string)$e['id']) ?>"
                  data-file-employee-name="<?= e($displayName !== '' ? $displayName : (string)($e['employee_no'] ?? 'Employee')) ?>"
                  data-file-employee-no="<?= e((string)($e['employee_no'] ?? '')) ?>"
                  data-files="<?= e($employeeFilesForClient($employeeFiles)) ?>"
                >Files<?= $employeeFileCount > 0 ? ' (' . e((string)$employeeFileCount) . ')' : '' ?></button>

                <form method="post" action="<?= e(Response::url('/employees/deactivate')) ?>" data-confirm="Mark this manpower record inactive?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)$e['id']) ?>">
                  <button class="btn danger" type="submit">Inactive</button>
                </form>
              <?php else: ?>
                <button
                  class="btn"
                  type="button"
                  data-open-modal="employeeFilesModal"
                  data-file-employee-id="<?= e((string)$e['id']) ?>"
                  data-file-employee-name="<?= e($displayName !== '' ? $displayName : (string)($e['employee_no'] ?? 'Employee')) ?>"
                  data-file-employee-no="<?= e((string)($e['employee_no'] ?? '')) ?>"
                  data-files="<?= e($employeeFilesForClient($employeeFiles)) ?>"
                >Files<?= $employeeFileCount > 0 ? ' (' . e((string)$employeeFileCount) . ')' : '' ?></button>
                <span class="small"><?= $isAgency ? 'View only' : 'Review only' ?></span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>

      <?php if (empty($employees)): ?>
        <tr>
          <td colspan="10" style="text-align:center; padding:24px;">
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


<div class="modal-overlay" id="employeeFilesModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="employeeFilesTitle">Employee Files</h3>
        <div class="small" id="employeeFilesSubtitle" style="margin-top:4px; opacity:.8;">201 files and employee documents.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close employee files">&times;</button>
    </div>

    <div class="modal-body">
      <div class="employee-file-list" id="employeeFilesList">
        <div class="employee-file-empty">No files uploaded yet.</div>
      </div>

      <?php if ($canUploadEmployeeFiles): ?>
        <form class="employee-file-upload-box" method="post" action="<?= e(Response::url('/employees/files/store')) ?>" enctype="multipart/form-data">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="employee_id" id="employee_files_employee_id" value="">

          <div>
            <label>Add Files</label>
            <input class="input" type="file" name="employee_file[]" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,image/jpeg,image/png,image/webp" multiple required>
            <div class="field-hint">
              Select one or more 201 files, PDFs, documents, spreadsheets, CSV, or images. Each file can be up to 10 MB.
            </div>
          </div>

          <div class="modal-actions">
            <button class="btn primary" type="submit">Upload Files</button>
          </div>
        </form>
      <?php else: ?>
        <div class="employee-file-empty">Read-only access.</div>
      <?php endif; ?>
    </div>
  </div>
</div>


<div class="modal-overlay" id="employeePhotoPreviewModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1" style="max-width:720px;">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="employeePhotoPreviewTitle">Employee Photo</h3>
        <div class="small" id="employeePhotoPreviewSubtitle" style="margin-top:4px; opacity:.8;"></div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close employee photo">&times;</button>
    </div>
    <div class="modal-body">
      <img class="employee-photo-full" id="employeePhotoPreviewImage" src="" alt="Employee photo preview">
    </div>
  </div>
</div>


<div class="modal-overlay" id="employeeFilePreviewModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="true">
  <div class="modal" tabindex="-1" style="max-width:820px;">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="employeeFilePreviewTitle">Employee File</h3>
        <div class="small" id="employeeFilePreviewMeta" style="margin-top:4px; opacity:.8;"></div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close file preview">&times;</button>
    </div>
    <div class="modal-body">
      <div id="employeeFilePreviewBody" class="employee-file-preview-fallback">Select a file to preview.</div>
    </div>
    <div class="modal-actions">
      <a class="btn primary" id="employeeFilePreviewOpen" target="_blank" rel="noopener" href="#">Open File</a>
    </div>
  </div>
</div>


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
          <option value="" disabled selected>Select agency�</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ($lockedAgencyId && (int)$lockedAgencyId === (int)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if ($lockedAgencyId): ?>
          <input type="hidden" name="agency_id" value="<?= e((string)$lockedAgencyId) ?>">
        <?php endif; ?>

        <?php if ($isAgency): ?>
          <div>
            <label>Employee Number</label>
            <input class="input" value="Auto-generated on save" disabled>
            <div class="field-hint">
              The system will assign the next Employee Number automatically, such as EMP-005.
            </div>
          </div>
        <?php else: ?>
          <div>
            <label>Employee Number</label>
            <input class="input" name="employee_no" required placeholder="Example: EMP-005">
            <div class="field-hint">
              Use the system manpower number, such as EMP-005.
            </div>
          </div>
        <?php endif; ?>

        <div>
          <label>Employee ID</label>
          <input class="input" name="agency_employee_id" <?= $isAgency ? 'required' : '' ?> placeholder="ID from agency">
          <div class="field-hint">
            Use the employee ID assigned by the agency/company.
          </div>
        </div>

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
              <option value="" selected disabled>Select position/designationfinance</option>
              <?php foreach ($positionProfiles as $profile): ?>
                <option
                  value="<?= e((string)($profile['position_name'] ?? '')) ?>"
                  data-agency-id="<?= e((string)($profile['agency_id'] ?? '')) ?>"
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
                Keep this as the K40 numeric internal UID for attendance logs. The device User ID can be the Employee Number.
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
<?php endif; ?>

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
          <option value="" disabled>Select agency</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>"><?= e($a['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($lockedAgencyId): ?>
          <input type="hidden" name="agency_id" value="<?= e((string)$lockedAgencyId) ?>">
        <?php endif; ?>

        <div>
          <label>Employee Number</label>
          <input class="input" name="employee_no" id="emp_edit_employee_no" required placeholder="Example: EMP-005">
          <div class="field-hint">
            Use the system manpower number, such as EMP-005.
          </div>
        </div>

        <div>
          <label>Employee ID</label>
          <input class="input" name="agency_employee_id" id="emp_edit_agency_employee_id" placeholder="ID from agency">
          <div class="field-hint">
            Use the employee ID assigned by the agency/company.
          </div>
        </div>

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
              <option value="" disabled>Select position/designation</option>
              <?php foreach ($positionProfiles as $profile): ?>
                <option
                  value="<?= e((string)($profile['position_name'] ?? '')) ?>"
                  data-agency-id="<?= e((string)($profile['agency_id'] ?? '')) ?>"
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
            <div class="biometric-field-row">
              <input class="input" name="biometrics_uid" id="emp_edit_biometrics_uid" inputmode="numeric" placeholder="Example: 1 or 4">
              <?php if ($isAdmin): ?>
                <button class="btn" type="button" data-biometric-use-next>Use next available</button>
              <?php endif; ?>
            </div>
            <div class="field-hint">
              This must match the K40 numeric internal UID in Recent Logs. The device User ID can be the Employee Number.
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

  var biometricAvailabilityWidget = document.querySelector('[data-biometric-availability]');

  function setBiometricStatus(message, isError){
    if(!biometricAvailabilityWidget) return;
    var status = biometricAvailabilityWidget.querySelector('[data-biometric-status]');
    if(!status) return;
    status.textContent = message || '';
    status.setAttribute('data-error', isError ? 'true' : 'false');
  }

  function currentNextBiometricsUid(){
    return biometricAvailabilityWidget
      ? String(biometricAvailabilityWidget.getAttribute('data-next-uid') || '')
      : '';
  }

  function renderBiometricAvailability(availability){
    if(!biometricAvailabilityWidget || !availability) return;

    var nextUid = availability.next_uid === null || typeof availability.next_uid === 'undefined'
      ? ''
      : String(availability.next_uid);
    var highestUid = availability.highest_uid === null || typeof availability.highest_uid === 'undefined'
      ? 'None'
      : String(availability.highest_uid);
    var usedCount = String(availability.used_count || 0);
    var nextValue = biometricAvailabilityWidget.querySelector('[data-next-uid-value]');
    var highestValue = biometricAvailabilityWidget.querySelector('[data-highest-uid]');
    var countValue = biometricAvailabilityWidget.querySelector('[data-used-uid-count]');

    biometricAvailabilityWidget.setAttribute('data-next-uid', nextUid);
    if(nextValue) nextValue.textContent = nextUid || '—';
    if(highestValue) highestValue.textContent = highestUid;
    if(countValue) countValue.textContent = usedCount;

    biometricAvailabilityWidget.querySelectorAll('[data-biometric-copy]').forEach(function(button){
      button.disabled = nextUid === '';
      button.setAttribute('aria-label', nextUid !== ''
        ? 'Copy next available biometrics UID ' + nextUid
        : 'No biometrics UID is currently available');
    });
  }

  async function refreshBiometricAvailability(){
    if(!biometricAvailabilityWidget) return '';
    var url = biometricAvailabilityWidget.getAttribute('data-refresh-url') || '';
    var refreshButton = biometricAvailabilityWidget.querySelector('[data-biometric-refresh]');
    if(url === '') return currentNextBiometricsUid();

    if(refreshButton){
      refreshButton.disabled = true;
      refreshButton.textContent = 'Refreshing…';
    }
    setBiometricStatus('Checking current UID assignments…', false);

    try {
      var response = await fetch(url, {
        method:'GET',
        credentials:'same-origin',
        cache:'no-store',
        headers:{'Accept':'application/json'}
      });
      if(!response.ok) throw new Error('Request failed');
      var payload = await response.json();
      if(!payload || payload.ok !== true || !payload.availability) throw new Error('Invalid response');
      renderBiometricAvailability(payload.availability);
      setBiometricStatus('Availability refreshed just now.', false);
      return currentNextBiometricsUid();
    } catch(error) {
      setBiometricStatus('Could not refresh the UID. Please try again.', true);
      return currentNextBiometricsUid();
    } finally {
      if(refreshButton){
        refreshButton.disabled = false;
        refreshButton.textContent = 'Refresh';
      }
    }
  }

  function copyText(value){
    if(navigator.clipboard && window.isSecureContext){
      return navigator.clipboard.writeText(value);
    }

    return new Promise(function(resolve, reject){
      var helper = document.createElement('textarea');
      helper.value = value;
      helper.setAttribute('readonly', '');
      helper.style.position = 'fixed';
      helper.style.opacity = '0';
      document.body.appendChild(helper);
      helper.select();
      try {
        document.execCommand('copy') ? resolve() : reject(new Error('Copy failed'));
      } catch(error) {
        reject(error);
      } finally {
        document.body.removeChild(helper);
      }
    });
  }

  function copyNextBiometricsUid(){
    var uid = currentNextBiometricsUid();
    if(uid === ''){
      setBiometricStatus('No available UID to copy.', true);
      return;
    }

    copyText(uid).then(function(){
      setBiometricStatus('UID ' + uid + ' copied.', false);
    }).catch(function(){
      setBiometricStatus('Copy failed. Select the UID and copy it manually.', true);
    });
  }

  async function useNextBiometricsUid(){
    var uid = currentNextBiometricsUid();
    if(uid === '') uid = await refreshBiometricAvailability();

    var input = document.getElementById('emp_edit_biometrics_uid');
    if(!input || uid === ''){
      setBiometricStatus('No available UID could be filled.', true);
      return;
    }

    input.value = uid;
    input.dispatchEvent(new Event('input', {bubbles:true}));
    input.focus();
    setBiometricStatus('UID ' + uid + ' filled in the edit form. Save to assign it.', false);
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

  function agencyIdForForm(form){
    if(!form) return '';

    var enabledAgency = form.querySelector('select[name="agency_id"]:not(:disabled), input[name="agency_id"]:not(:disabled)');
    if(enabledAgency && enabledAgency.value) return String(enabledAgency.value);

    var anyAgency = form.querySelector('[name="agency_id"]');
    return anyAgency ? String(anyAgency.value || '') : '';
  }

  function filterPositionOptions(form){
    if(!form) return;

    var agencyId = agencyIdForForm(form);
    var positionSelect = form.querySelector('.js-position-select');
    if(!positionSelect) return;

    Array.prototype.forEach.call(positionSelect.options, function(option){
      if(!option.value){
        option.hidden = false;
        option.disabled = option.hasAttribute('data-placeholder-disabled') || option.disabled;
        option.style.display = '';
        return;
      }

      var optionAgencyId = option.getAttribute('data-agency-id') || '';
      var visible = agencyId === '' || optionAgencyId === agencyId;
      option.hidden = !visible;
      option.disabled = !visible;
      option.style.display = visible ? '' : 'none';
    });

    var selected = positionSelect.options[positionSelect.selectedIndex];
    if(selected && selected.disabled && positionSelect.value !== ''){
      positionSelect.value = '';
      applyPositionProfile(positionSelect);
    }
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

    filterPositionOptions(form);
    resetPhotoPreview('emp_create_photo_preview');
  }

  function escapeHtml(value){
    return String(value || '').replace(/[&<>"']/g, function(ch){
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch] || ch;
    });
  }

  function populateEmployeeFilesModal(openBtn){
    var employeeId = openBtn.getAttribute('data-file-employee-id') || '';
    var employeeName = openBtn.getAttribute('data-file-employee-name') || 'Employee';
    var employeeNo = openBtn.getAttribute('data-file-employee-no') || '';
    var files = [];

    try {
      files = JSON.parse(openBtn.getAttribute('data-files') || '[]');
    } catch(err) {
      files = [];
    }

    var title = document.getElementById('employeeFilesTitle');
    var subtitle = document.getElementById('employeeFilesSubtitle');
    var employeeInput = document.getElementById('employee_files_employee_id');
    var list = document.getElementById('employeeFilesList');

    if(title) title.textContent = 'Files - ' + employeeName;
    if(subtitle) subtitle.textContent = (employeeNo !== '' ? employeeNo + ' | ' : '') + '201 files and employee documents.';
    if(employeeInput) employeeInput.value = employeeId;
    if(!list) return;

    if(!Array.isArray(files) || files.length === 0){
      list.innerHTML = '<div class="employee-file-empty">No files uploaded yet.</div>';
      return;
    }

    list.innerHTML = files.map(function(file){
      var name = escapeHtml(file.name || 'Employee file');
      var type = escapeHtml(file.type || '');
      var date = escapeHtml(file.date || '');
      var url = String(file.url || '#').replace(/"/g, '&quot;');
      var meta = [type, date].filter(Boolean).join(' | ');
      return '<div class="employee-file-item"><div><button class="employee-file-name" type="button" data-file-preview-url="' + url + '" data-file-preview-name="' + name + '" data-file-preview-type="' + type + '" data-file-preview-date="' + escapeHtml(date) + '">' + name + '</button><div class="small">' + escapeHtml(meta) + '</div></div><a class="btn" target="_blank" rel="noopener" href="' + url + '">Open</a></div>';
    }).join('');
  }

  function populateEmployeeFilePreview(btn){
    var url = btn.getAttribute('data-file-preview-url') || '#';
    var name = btn.getAttribute('data-file-preview-name') || 'Employee file';
    var type = (btn.getAttribute('data-file-preview-type') || '').toLowerCase();
    var date = btn.getAttribute('data-file-preview-date') || '';
    var title = document.getElementById('employeeFilePreviewTitle');
    var meta = document.getElementById('employeeFilePreviewMeta');
    var body = document.getElementById('employeeFilePreviewBody');
    var open = document.getElementById('employeeFilePreviewOpen');

    if(title) title.textContent = name;
    if(meta) meta.textContent = [type ? type.toUpperCase() : '', date].filter(Boolean).join(' | ');
    if(open) open.href = url;
    if(!body) return;

    var cleanUrl = url.replace(/"/g, '&quot;');
    if(['jpg','jpeg','png','webp','gif'].indexOf(type) !== -1){
      body.className = '';
      body.innerHTML = '<img class="employee-file-preview-image" src="' + cleanUrl + '" alt="' + escapeHtml(name) + '">';
      return;
    }

    if(type === 'pdf'){
      body.className = '';
      body.innerHTML = '<iframe class="employee-file-preview-frame" src="' + cleanUrl + '" title="' + escapeHtml(name) + '"></iframe>';
      return;
    }

    body.className = 'employee-file-preview-fallback';
    body.innerHTML = '<strong>' + escapeHtml(name) + '</strong><div class="small" style="margin-top:6px;">Preview is not available for this file type. Open the file to view or download it.</div>';
  }

  function populateEmployeePhotoPreview(btn){
    var url = btn.getAttribute('data-employee-photo-preview') || '';
    var name = btn.getAttribute('data-employee-photo-name') || 'Employee';
    var title = document.getElementById('employeePhotoPreviewTitle');
    var subtitle = document.getElementById('employeePhotoPreviewSubtitle');
    var image = document.getElementById('employeePhotoPreviewImage');

    if(title) title.textContent = name;
    if(subtitle) subtitle.textContent = 'Profile photo';
    if(image){
      image.src = url;
      image.alt = name + ' photo';
    }
  }

  document.addEventListener('change', function(e){
    if(e.target.matches('select[name="agency_id"]')){
      filterPositionOptions(e.target.closest('form'));
      return;
    }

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
    var biometricRefreshBtn = e.target.closest('[data-biometric-refresh]');
    if(biometricRefreshBtn){
      refreshBiometricAvailability();
      return;
    }

    var biometricCopyBtn = e.target.closest('[data-biometric-copy]');
    if(biometricCopyBtn){
      copyNextBiometricsUid();
      return;
    }

    var biometricUseBtn = e.target.closest('[data-biometric-use-next]');
    if(biometricUseBtn){
      useNextBiometricsUid();
      return;
    }

    var photoPreviewBtn = e.target.closest('[data-employee-photo-preview]');
    if(photoPreviewBtn){
      populateEmployeePhotoPreview(photoPreviewBtn);
      openModal('employeePhotoPreviewModal');
      return;
    }

    var filePreviewBtn = e.target.closest('[data-file-preview-url]');
    if(filePreviewBtn){
      populateEmployeeFilePreview(filePreviewBtn);
      openModal('employeeFilePreviewModal');
      return;
    }

    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'empCreateModal'){
        resetCreateEmployeeModal();
      }

      if(modalId === 'employeeFilesModal'){
        populateEmployeeFilesModal(openBtn);
      }

      if(modalId === 'empEditModal'){
        document.getElementById('emp_edit_id').value = openBtn.getAttribute('data-id') || '';
        document.getElementById('emp_edit_employee_no').value = openBtn.getAttribute('data-employee_no') || '';
        var editAgencyEmployeeId = document.getElementById('emp_edit_agency_employee_id');
        if(editAgencyEmployeeId) editAgencyEmployeeId.value = openBtn.getAttribute('data-agency_employee_id') || '';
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

        filterPositionOptions(sel ? sel.closest('form') : null);
        if(editPosition) {
          editPosition.value = openBtn.getAttribute('data-position') || '';
          applyPositionProfile(editPosition);
        }
      }

      if(openBtn.getAttribute('data-close-current-modal') === 'true'){
        var currentOverlay = openBtn.closest('.modal-overlay');
        if(currentOverlay && currentOverlay.id !== modalId){
          closeModal(currentOverlay);
        }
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

</script>
