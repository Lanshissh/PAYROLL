<?php
use App\Core\Auth;
use App\Core\CSRF;
use App\Core\Response;
use App\Models\Notification;

$u = Auth::user();

$path = Response::requestPath();

$isAuthPage = strpos($path, '/login') !== false || strpos($path, '/auth') !== false || $path === '/change-password';
$faviconVersionPath = __DIR__ . '/../../../public/favicon/site.webmanifest';
$faviconVersion = is_file($faviconVersionPath) ? (string)filemtime($faviconVersionPath) : '1';
$faviconUrl = static fn(string $file): string => e(Response::url('/favicon/' . $file) . '?v=' . $faviconVersion);
$brandLogoPath = __DIR__ . '/../../../public/favicon.png';
$brandLogoVersion = is_file($brandLogoPath) ? (string)filemtime($brandLogoPath) : '1';
$brandLogoUrl = Response::url('/favicon.png') . '?v=' . $brandLogoVersion;

if ($isAuthPage) {
  $authTitle = $title ?? 'Timekeeping Management System';
  ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= $faviconUrl('apple-touch-icon.png') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= $faviconUrl('favicon-32x32.png') ?>">
  <link rel="icon" type="image/png" sizes="16x16" href="<?= $faviconUrl('favicon-16x16.png') ?>">
  <link rel="manifest" href="<?= $faviconUrl('site.webmanifest') ?>">
  <title><?= e($authTitle) ?></title>
</head>
<body>
  <?php
  return;
}

if (!function_exists('nav_active')) {
  function nav_active(string $p, string $path): string {
    if ($p === '/') return $path === '/' ? 'active' : '';
    return str_starts_with($path, $p) ? 'active' : '';
  }
}

if (!function_exists('icon_svg')) {
  function icon_svg(string $name): string {
    $common = 'width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
    switch ($name) {
      case 'home': return "<svg $common><path d='M3 10.5 12 3l9 7.5V21a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1V10.5Z'/></svg>";
      case 'users': return "<svg $common><path d='M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2'/><circle cx='9' cy='7' r='4'/><path d='M23 21v-2a4 4 0 0 0-3-3.87'/><path d='M16 3.13a4 4 0 0 1 0 7.75'/></svg>";
      case 'building': return "<svg $common><path d='M3 21h18'/><path d='M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16'/><path d='M10 7h4'/><path d='M10 11h4'/><path d='M10 15h4'/></svg>";
      case 'briefcase': return "<svg $common><path d='M10 6V5a2 2 0 0 1 2-2h0a2 2 0 0 1 2 2v1'/><path d='M3 8h18v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8Z'/><path d='M3 13h18'/></svg>";
      case 'inbox': return "<svg $common><path d='M4 5h16v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5Z'/><path d='M4 13h4l2 3h4l2-3h4'/></svg>";
      case 'calendar': return "<svg $common><path d='M8 2v4'/><path d='M16 2v4'/><path d='M3 9h18'/><path d='M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z'/></svg>";
      case 'clock': return "<svg $common><circle cx='12' cy='12' r='10'/><path d='M12 6v6l4 2'/></svg>";
      case 'money': return "<svg $common><path d='M3 7h18v10H3V7Z'/><path d='M7 7V5h10v2'/><circle cx='12' cy='12' r='2'/></svg>";
      case 'chart': return "<svg $common><path d='M4 20h16'/><path d='M7 16V9'/><path d='M12 16V5'/><path d='M17 16v-3'/></svg>";
      case 'filter': return "<svg $common><path d='M4 5h16'/><path d='M7 12h10'/><path d='M10 19h4'/></svg>";
      case 'fingerprint': return "<svg $common><path d='M12 11a2 2 0 0 1 2 2c0 2.5-.7 4.8-2 7'/><path d='M8 14c.2 2.3-.2 4.1-1 6'/><path d='M16 17c.5-1.4.8-2.8.8-4a4.8 4.8 0 0 0-9.6 0'/><path d='M6.4 10.2a7 7 0 0 1 11.2 0'/><path d='M4 15v-2a8 8 0 0 1 16 0v1'/></svg>";
      case 'shield': return "<svg $common><path d='M12 2 20 6v6c0 5-3.5 9.5-8 10-4.5-.5-8-5-8-10V6l8-4Z'/></svg>";
      case 'key': return "<svg $common><path d='M21 2l-2 2'/><path d='M7.5 11.5a5 5 0 1 0 5 5 5 5 0 0 0-5-5Z'/><path d='M12 12 22 2'/><path d='M17 7l2 2'/></svg>";
      case 'moon': return "<svg $common><path d='M21 12.8A8.5 8.5 0 1 1 11.2 3 6.5 6.5 0 0 0 21 12.8Z'/></svg>";
      case 'settings': return "<svg $common><path d='M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z'/><path d='M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 0 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 0 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1A2 2 0 0 1 4.2 17l.1-.1A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-1.5-1H3a2 2 0 0 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1A2 2 0 0 1 7 4.2l.1.1A1.7 1.7 0 0 0 9 4.6a1.7 1.7 0 0 0 1-1.5V3a2 2 0 0 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1A2 2 0 0 1 19.8 7l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.5 1h.1a2 2 0 0 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z'/></svg>";
      case 'logout': return "<svg $common><path d='M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4'/><path d='M16 17l5-5-5-5'/><path d='M21 12H9'/></svg>";
      case 'chevdown': return "<svg $common><path d='M6 9l6 6 6-6'/></svg>";
      case 'menu': return "<svg $common><path d='M4 7h16'/><path d='M4 12h16'/><path d='M4 17h16'/></svg>";
      case 'chevright': return "<svg $common><path d='M9 6l6 6-6 6'/></svg>";
      case 'chevleft': return "<svg $common><path d='M15 6l-6 6 6 6'/></svg>";
      default: return '';
    }
  }
}

if (!function_exists('role_label')) {
  function role_label(string $role): string {
    return match ($role) {
      'admin' => 'Admin',
      'operation' => 'Operation',
      'finance' => 'Finance',
      'agency' => 'Agency',
      'bu_head' => 'BU Head',
      'treasury' => 'Treasury',
      default => ucfirst(str_replace('_', ' ', $role)),
    };
  }
}

if (!function_exists('dashboard_label')) {
  function dashboard_label(string $role): string {
    return match ($role) {
      'admin' => 'Admin Dashboard',
      'operation' => 'Operation Dashboard',
      'finance' => 'Finance Dashboard',
      'agency' => 'Agency Dashboard',
      'bu_head' => 'BU Head Dashboard',
      'treasury' => 'Treasury Dashboard',
      default => 'Dashboard',
    };
  }
}

$role  = $u['role'] ?? 'user';
$title = $title ?? dashboard_label($role);
$agencies = $agencies ?? [];
$headerFilter = $headerFilter ?? [];
$headerFilterModal = trim((string)($headerFilter['modal'] ?? ''));
$headerFilterLabel = trim((string)($headerFilter['label'] ?? 'Filter'));
$headerFilterLabel = $headerFilterLabel !== '' ? $headerFilterLabel : 'Filter';
$headerFilterActive = !empty($headerFilter['active']);
$headerFilterCount = max(0, (int)($headerFilter['count'] ?? 0));
if (!$headerFilterActive && $headerFilterCount > 0) {
  $headerFilterActive = true;
}
if ($headerFilterActive && $headerFilterCount < 1) {
  $headerFilterCount = 1;
}
$headerFilterAriaLabel = $headerFilterLabel . ($headerFilterActive ? ' (' . $headerFilterCount . ' active)' : '');
$showHeaderFilter = $headerFilterModal !== '';
$hideHeaderAgencyPicker = !empty($hideHeaderAgencyPicker);
$inboxUnreadCount = $u ? Notification::unreadCountForUser((int)($u['id'] ?? 0)) : 0;

$att_open = str_starts_with($path, '/attendance');
$timekeeping_open = str_starts_with($path, '/timekeeping') || str_starts_with($path, '/scheduling');
$overtime_open = str_starts_with($path, '/attendance/overtime') || str_starts_with($path, '/timekeeping/overtime');
$workforce_open = $att_open || $timekeeping_open || $overtime_open;

$canManageEmployees = in_array($role, ['admin','agency','operation','finance','bu_head','finance_supervisor','security_head'], true);
$canSeeBuildings = $role === 'admin';
$canSeeBiometrics = $role === 'admin';
$canSeeCompanies = $role === 'admin';
$canSeeAgencies = $role === 'admin';
$canSeeHolidays = $role === 'admin';
$canSeeCalendar = in_array($role, ['admin','operation','agency','bu_head','finance','finance_supervisor','security_head'], true);
$canSeeAttendance = in_array($role, ['admin','operation','agency','bu_head','security_head'], true);
$canSeeTimekeeping = in_array($role, ['admin','operation','agency','bu_head','security_head'], true);
$canSeeOvertime = in_array($role, ['admin','agency','bu_head','security_head'], true);
$canSeeDayoff = in_array($role, ['admin','agency','bu_head','security_head'], true);
$canSeeReliever = in_array($role, ['admin','agency','bu_head','security_head'], true);
$canSeePayroll = in_array($role, ['admin','operation','agency','finance','bu_head','treasury','security_head'], true);
$canSeePayrollAnalytics = in_array($role, ['admin','finance','bu_head','finance_supervisor'], true);
$canSeeRates = in_array($role, ['admin','finance','bu_head','finance_supervisor','security_head','agency'], true);
$canSeeTaxes = in_array($role, ['admin','finance','bu_head','finance_supervisor','security_head','agency'], true);
$canSeePosition = in_array($role, ['finance', 'finance_supervisor', 'admin', 'agency'], true);
$payroll_open = str_starts_with($path, '/payroll') && !str_starts_with($path, '/payroll/analytics');
$payroll_analytics_open = $path === '/payroll/analytics';

$showAttendanceHeaderNav = ($canSeeAttendance || $canSeeTimekeeping || $canSeeOvertime) && $workforce_open;
$workforceMenuLabel = match ($role) {
  'agency' => 'Requests',
  'admin', 'bu_head', 'security_head' => 'Approvals',
  default => 'Workforce',
};
$workforceMenuAriaLabel = $workforceMenuLabel . ' sections menu';
$workforcePanelAriaLabel = $workforceMenuLabel . ' sections';
$overtimeNavLabel = $role === 'agency' ? 'Overtime Request' : 'Overtime Approval';
$dayoffNavLabel = $role === 'agency' ? 'Change Day-Off Request' : 'Change Day-Off Approval';
$relieverNavLabel = $role === 'agency' ? 'Reliever Posting Request' : 'Reliever Posting Approval';

$hdrShowAgencyPick = $showAttendanceHeaderNav
  && !$hideHeaderAgencyPicker
  && isset($agencies)
  && is_array($agencies)
  && $agencies !== []
  && function_exists('is_role')
  && !is_role('agency');

$showAgencyManpowerTools = in_array($role, ['agency','admin'], true);

$flashSuccess = function_exists('flash_get') ? flash_get('success') : null;
$flashError = function_exists('flash_get') ? flash_get('error') : null;

$stylePath = __DIR__ . '/../../../public/assets/style.css';
$styleVersion = is_file($stylePath) ? (string)filemtime($stylePath) : '1';

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <script>
    (function(){
      try {
        var theme = localStorage.getItem('jdn_theme');
        if (theme !== 'dark' && theme !== 'light') {
          theme = 'light';
        }
        document.documentElement.setAttribute('data-theme', theme);
      } catch (e) {
        document.documentElement.setAttribute('data-theme', 'light');
      }
    })();
  </script>
  <link rel="apple-touch-icon" sizes="180x180" href="<?= $faviconUrl('apple-touch-icon.png') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= $faviconUrl('favicon-32x32.png') ?>">
  <link rel="icon" type="image/png" sizes="16x16" href="<?= $faviconUrl('favicon-16x16.png') ?>">
  <link rel="manifest" href="<?= $faviconUrl('site.webmanifest') ?>">
  <link rel="stylesheet" href="<?= e(Response::url('/assets/style.css') . '?v=' . $styleVersion) ?>">
  <title><?= e($title) ?></title>

  <style>
    @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=DM+Mono:wght@500&display=swap');

    :root{
      --top-h: 76px;
      --sb-w: 80px;
      --sb-w-open: 292px;
      --rail-item: 48px;
      --sb-pad-x: 14px;
      --sb-head-gap: 10px;
      --sb-nav-gap: 6px;
      --sb-foot-pad-y: 10px;

      --sb-border: rgba(255,255,255,.14);
      --sb-text: rgba(255,255,255,.92);
      --sb-muted: rgba(255,255,255,.52);
      --sb-item-hover: rgba(255,255,255,.09);
      --sb-active-bg: rgba(255,255,255,.97);
      --sb-active-text: #002fa8;

      --accent: #002faa;
      --accent-light: rgba(0,47,170,.10);
      --shell-bg: #eef3fb;
      --surface-shadow: 0 8px 32px rgba(15,23,42,.09);
      --text-main: #0f172a;
      --text-muted: #64748b;

      --sb-bg-top: #1649db;
      --sb-bg-mid: #0e34b8;
      --sb-bg-bot: #071f79;
      --chrome-surface-bg:
        linear-gradient(180deg, rgba(255,255,255,.13) 0px, rgba(255,255,255,0) 220px),
        radial-gradient(circle 180px at top left, rgba(255,255,255,.18), transparent 72%),
        radial-gradient(circle 140px at bottom right, rgba(96,165,250,.18), transparent 68%),
        linear-gradient(180deg, var(--sb-bg-top) 0%, var(--sb-bg-mid) 52%, var(--sb-bg-bot) 100%);
    }

    *, *::before, *::after { box-sizing: border-box; }

    html, body{
      min-height:100%;
      font-family: 'DM Sans', system-ui, sans-serif;
    }

    body{
      margin:0;
      background: var(--shell-bg);
      background-image:
        radial-gradient(ellipse 60% 40% at 80% 0%, rgba(0,47,170,.07) 0%, transparent 70%),
        radial-gradient(ellipse 40% 30% at 10% 100%, rgba(0,47,170,.05) 0%, transparent 60%);
      color: var(--text-main);
    }

    html[data-theme="dark"]{
      --bg:#10131b;
      --bg-soft:#151a24;
      --card:#171c26;
      --text:#e8edf5;
      --muted:#9aa7b8;
      --border:#2b3546;
      --line:#2b3546;
      --shell-bg:#10131b;
      --text-main:#e8edf5;
      --text-muted:#9aa7b8;
      --accent:#5db7ff;
      --accent-light:rgba(93,183,255,.14);
      --surface-shadow:0 8px 32px rgba(0,0,0,.28);
      --shadow-card:0 10px 28px rgba(0,0,0,.24);
      --chrome-surface-bg-dark:
        linear-gradient(180deg, rgba(255,255,255,.06) 0px, rgba(255,255,255,0) 200px),
        radial-gradient(circle 180px at top left, rgba(148,163,184,.10), transparent 72%),
        radial-gradient(circle 160px at bottom right, rgba(93,183,255,.08), transparent 70%),
        linear-gradient(180deg, #1b2230 0%, #141b26 52%, #0e141e 100%);
      color-scheme:dark;
    }

    html[data-theme="dark"] body{
      background:var(--shell-bg);
      background-image:
        radial-gradient(ellipse 60% 40% at 80% 0%, rgba(93,183,255,.10) 0%, transparent 70%),
        radial-gradient(ellipse 40% 30% at 10% 100%, rgba(24,169,153,.08) 0%, transparent 60%);
      color:var(--text-main);
    }

    html[data-theme="dark"] .topbar,
    html[data-theme="dark"] .card,
    html[data-theme="dark"] .modal,
    html[data-theme="dark"] .table-wrap,
    html[data-theme="dark"] .page-card,
    html[data-theme="dark"] .content-card{
      background:#171c26;
      border-color:#2b3546;
      color:var(--text-main);
      box-shadow:var(--surface-shadow);
    }

    html[data-theme="dark"] .topbar{
      background:var(--chrome-surface-bg-dark);
      background-size:100vw 100vh;
      background-position:0 0;
      background-repeat:no-repeat;
      box-shadow:
        0 10px 24px rgba(0,0,0,.22),
        inset 0 1px 0 rgba(255,255,255,.08);
    }

    html[data-theme="dark"] .topbar::before{
      background:linear-gradient(180deg, rgba(255,255,255,.13) 0%, transparent 100%);
    }

    html[data-theme="dark"] .toggle-btn{
      background:linear-gradient(180deg, rgba(255,255,255,.16), rgba(255,255,255,.08));
      border-color:rgba(255,255,255,.20);
      color:#f8fbff;
      box-shadow:inset 0 1px 0 rgba(255,255,255,.12);
    }

    html[data-theme="dark"] .table-wrap{
      box-shadow:none;
    }

    html[data-theme="dark"] .app-flash{
      background:#171c26;
      border-color:#2b3546;
    }

    html[data-theme="dark"] .input,
    html[data-theme="dark"] .form-input,
    html[data-theme="dark"] .form-select,
    html[data-theme="dark"] .form-textarea,
    html[data-theme="dark"] input,
    html[data-theme="dark"] select,
    html[data-theme="dark"] textarea{
      background:#10131b;
      border-color:#2b3546;
      color:var(--text-main);
    }

    html[data-theme="dark"] .table th,
    html[data-theme="dark"] .table td{
      border-color:#2b3546;
      color:var(--text-main);
    }

    html[data-theme="dark"] .table th,
    html[data-theme="dark"] .muted,
    html[data-theme="dark"] .small,
    html[data-theme="dark"] .form-help{
      color:var(--text-muted);
    }

    .layout-shell{
      position:relative;
      min-height:100vh;
      background: transparent;
    }

    .sb{
      position:fixed;
      top:0;
      left:0;
      bottom:0;
      width:var(--sb-w);
      padding-top:var(--top-h);
      background:var(--chrome-surface-bg);
      background-size:100vw 100vh;
      background-position:0 0;
      background-repeat:no-repeat;
      border-radius:0 28px 28px 0;
      display:flex;
      flex-direction:column;
      z-index:70;
      overflow:hidden;
      isolation:isolate;
      transition: width .26s cubic-bezier(.4,0,.2,1), box-shadow .26s ease;
      box-shadow:
        0 2px 4px rgba(0,0,0,.04),
        0 8px 24px rgba(0,34,138,.22),
        0 24px 56px rgba(0,34,138,.18);
    }

    .sb::before{
      display:none;
    }

    .sb::after{
      content:"";
      position:absolute;
      top:calc(var(--top-h) + 20px); bottom:20px; right:0;
      width:1px;
      background: linear-gradient(180deg, transparent, rgba(255,255,255,.14) 30%, rgba(255,255,255,.14) 70%, transparent);
      pointer-events:none;
    }

    .sb.is-open{
      width:var(--sb-w-open);
      box-shadow:
        0 2px 4px rgba(0,0,0,.06),
        0 8px 24px rgba(0,34,138,.26),
        0 32px 64px rgba(0,34,138,.22);
    }

    .content{
      margin-left: calc(var(--sb-w) + 12px);
      padding: calc(var(--top-h) + 18px) 24px 32px;
      min-width:0;
      transition: margin-left .26s cubic-bezier(.4,0,.2,1);
    }

    .content-inner{
      max-width: 1480px;
      margin: 0 auto;
    }

    .app-flash-stack{
      position:fixed;
      top:calc(var(--top-h) + 18px);
      right:24px;
      z-index:1300;
      display:grid;
      gap:10px;
      width:min(420px, calc(100vw - 32px));
      pointer-events:none;
    }

    .app-flash{
      border-radius:14px;
      border:1px solid;
      padding:14px 18px;
      box-shadow: 0 4px 16px rgba(15,23,42,.06);
      display:flex;
      align-items:flex-start;
      justify-content:space-between;
      gap:12px;
      background:#fff;
      pointer-events:auto;
      transition:opacity .22s ease, transform .22s ease;
    }

    .app-flash.is-removing{
      opacity:0;
      transform:translateY(-8px);
    }

    .app-flash-success{
      background:#f0fdf4;
      border-color:#bbf7d0;
      color:#15803d;
    }

    .app-flash-error{
      background:#fff5f5;
      border-color:#fecaca;
      color:#b91c1c;
    }

    .app-flash-info{
      background:#eff6ff;
      border-color:#bfdbfe;
      color:#1d4ed8;
    }

    .app-flash-title{
      font-weight:700;
      font-size:13px;
      margin-bottom:3px;
      letter-spacing:.01em;
    }

    .live-notice-stack{
      position:fixed;
      top:calc(var(--top-h) + 18px);
      right:24px;
      z-index:1200;
      display:grid;
      gap:10px;
      width:min(380px, calc(100vw - 32px));
      pointer-events:none;
    }

    .live-notice-stack .app-flash{
      pointer-events:auto;
    }

    .app-flash-close{
      border:0;
      background:transparent;
      color:inherit;
      font-size:18px;
      line-height:1;
      cursor:pointer;
      padding:0;
      opacity:.6;
      flex:0 0 auto;
    }

    .app-flash-close:hover{ opacity:1; }
    .app-flash[data-flash]{
      animation:flash-in .3s ease-out;
    }
    @keyframes flash-in{
      from{ opacity:0; transform:translateY(-8px); }
      to{ opacity:1; transform:translateY(0); }
    }

    @media (max-width: 768px){
      .app-flash-stack{
        top:calc(var(--top-h) + 12px);
        right:16px;
        left:16px;
        width:auto;
      }

      .live-notice-stack{
        top:calc(var(--top-h) + 12px);
        right:16px;
        width:calc(100vw - 32px);
      }
    }

    .sb-head{
      position:relative;
      z-index:1;
      display:flex;
      align-items:center;
      justify-content:center;
      gap:var(--sb-head-gap);
      padding:14px var(--sb-pad-x) 10px;
      min-height:78px;
      flex:0 0 auto;
    }

    .brand{
      display:flex;
      align-items:center;
      justify-content:flex-start;
      gap:10px;
      text-decoration:none;
      color:var(--sb-text);
      min-width:0;
      flex:1;
      padding:10px 12px;
      border-radius:18px;
      border:1px solid rgba(255,255,255,.18);
      background:
        linear-gradient(180deg, rgba(255,255,255,.18), rgba(255,255,255,.06)),
        radial-gradient(circle at top left, rgba(125, 211, 252, .22), transparent 55%);
      box-shadow:
        inset 0 1px 0 rgba(255,255,255,.18),
        0 10px 24px rgba(2, 6, 23, .18);
    }

    .brand:hover,
    .brand:focus-visible{
      text-decoration:none;
    }

    .brand-mark{
      width:38px;
      height:38px;
      border-radius:14px;
      display:grid;
      place-items:center;
      color:#f8fbff;
      background:
        linear-gradient(135deg, rgba(255,255,255,.28), rgba(255,255,255,.08)),
        linear-gradient(160deg, rgba(56,189,248,.36), rgba(59,130,246,.14));
      border:1px solid rgba(255,255,255,.24);
      box-shadow:
        inset 0 1px 0 rgba(255,255,255,.16),
        0 8px 18px rgba(15, 23, 42, .18);
      flex:0 0 auto;
    }

    .brand-mark svg{
      width:17px;
      height:17px;
    }

    .brand .bt{
      display:flex;
      flex-direction:column;
      justify-content:center;
      line-height:1.1;
      min-width:0;
      width:100%;
      opacity:0;
      transform: translateX(-6px);
      transition: opacity .2s ease, transform .2s ease;
      pointer-events:none;
    }

    .sb.is-open .brand .bt{
      opacity:1;
      transform:none;
      pointer-events:auto;
    }

    .brand .bt strong{
      font-size:12.5px;
      font-weight:800;
      letter-spacing:.05em;
      text-transform:uppercase;
      white-space:normal;
      overflow:visible;
      text-overflow:clip;
      text-align:left;
      line-height:1.1;
      color:#fff;
      text-wrap:balance;
    }

    .brand .bt span{
      margin-top:2px;
      font-size:10px;
      font-weight:500;
      color:var(--sb-muted);
      white-space:normal;
      overflow:visible;
      text-overflow:clip;
      text-align:left;
      letter-spacing:.04em;
      text-transform:uppercase;
    }

    .brand .bt .brand-role{
      margin-top:4px;
      font-size:11px;
      font-weight:700;
      letter-spacing:0;
      text-transform:none;
      color:rgba(255,255,255,.88);
    }

    .collapse-btn{
      width:38px;
      height:38px;
      border-radius:12px;
      border:1px solid rgba(255,255,255,.16);
      background:rgba(255,255,255,.10);
      color:rgba(255,255,255,.80);
      display:grid;
      place-items:center;
      cursor:pointer;
      flex:0 0 auto;
      transition: background .15s ease, color .15s ease;
    }

    .collapse-btn:hover{
      background:rgba(255,255,255,.18);
      color:#fff;
    }

    .collapse-btn .icon-expand{ display:none; }
    .sb.is-open .collapse-btn .icon-collapse{ display:block; }
    .sb.is-open .collapse-btn .icon-expand{ display:none; }
    .sb:not(.is-open) .collapse-btn .icon-collapse{ display:none; }
    .sb:not(.is-open) .collapse-btn .icon-expand{ display:block; }

    .sb-nav{
      position:relative;
      z-index:1;
      padding: 16px var(--sb-pad-x) 8px;
      overflow-y: auto;
      overflow-x: hidden;
      flex:1 1 auto;
      display:flex;
      flex-direction:column;
      gap:2px;
      scrollbar-width:none;
    }

    .sb-nav::-webkit-scrollbar{ display:none; }

    .navgrp-title{
      font-size:10px;
      letter-spacing:.18em;
      text-transform:uppercase;
      color:rgba(255,255,255,.6);
      padding:10px 10px 5px;
      opacity:0;
      transform: translateX(-6px);
      transition: opacity .2s ease, transform .2s ease;
      font-weight:700;
      flex:0 0 auto;
      display:flex;
      align-items:center;
      gap:8px;
    }
    .navgrp-title::after{
      content:'';
      flex:1;
      height:1px;
      background:rgba(255,255,255,.12);
      border-radius:1px;
    }

    .sb.is-open .navgrp-title{
      opacity:1;
      transform:none;
    }

    .navgrp-title:not(:first-child){
      margin-top:4px;
    }

    .navitem{
      display:flex;
      align-items:center;
      gap:10px;
      min-height:40px;
      padding:8px 10px;
      border-radius:12px;
      color:var(--sb-text);
      text-decoration:none;
      border:1px solid transparent;
      background:rgba(255,255,255,.02);
      user-select:none;
      position:relative;
      outline:none;
      transition: background .14s ease, color .14s ease, transform .14s ease;
      flex:0 0 auto;
      cursor:pointer;
    }

    .navitem:hover{
      background: var(--sb-item-hover);
      border-color:rgba(255,255,255,.10);
      transform:translateX(2px);
    }
    .navitem.active:hover{
      transform:none;
    }

    .navitem:active{
      opacity:.85;
    }

    .navitem.active{
      background: var(--sb-active-bg);
      color: var(--sb-active-text);
      border-color:rgba(255,255,255,.42);
      box-shadow:
        inset 3px 0 0 #0f3cc9,
        0 10px 22px rgba(0,0,0,.16),
        0 1px 3px rgba(0,0,0,.08);
    }

    .navitem.active .ico{
      color: var(--sb-active-text);
    }

    .navitem .ico{
      width:18px;
      height:18px;
      display:grid;
      place-items:center;
      flex:0 0 auto;
      color: rgba(255,255,255,.80);
      transition: color .14s ease;
    }

    .navitem:hover .ico{
      color:#fff;
    }

    .navitem .lbl{
      font-weight:600;
      font-size:12.5px;
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
      letter-spacing:.005em;
      opacity:0;
      transform: translateX(-6px);
      transition: opacity .2s ease, transform .2s ease;
      pointer-events:none;
      flex:1;
    }

    .sb.is-open .navitem .lbl{
      opacity:1;
      transform:none;
      pointer-events:auto;
    }

    .navitem-badge{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      min-width:22px;
      height:22px;
      padding:0 7px;
      border-radius:999px;
      background:rgba(255,255,255,.18);
      color:#fff;
      font-size:11px;
      font-weight:800;
      line-height:1;
      flex:0 0 auto;
    }

    .navitem.active .navitem-badge{
      background:rgba(255,255,255,.22);
      color:var(--sb-active-text);
    }

    .tip{ display:none; }

    .navdrop{
      flex:0 0 auto;
    }

    .navdrop-toggle{
      width:100%;
      border:0;
      cursor:pointer;
      text-align:left;
      background:transparent;
      font:inherit;
    }

    .navcaret{
      margin-left:auto;
      width:16px;
      height:16px;
      display:grid;
      place-items:center;
      opacity:0;
      transform: translateX(-6px);
      transition: opacity .2s ease, transform .2s ease, rotate .2s ease;
      pointer-events:none;
      color:var(--sb-muted);
      flex:0 0 auto;
    }

    .sb.is-open .navcaret{
      opacity:1;
      transform:none;
      pointer-events:auto;
    }

    .navdrop.open .navcaret{
      rotate: 180deg;
    }

    .navsub{
      margin: 2px 0 6px 14px;
      padding-left: 10px;
      border-left: 1px solid rgba(255,255,255,.12);
      display:none;
    }

    .navdrop.open .navsub{
      display:block;
    }

    .navsub .navitem{
      min-height:32px;
      border-radius:10px;
      padding:6px 8px;
      font-size:12px;
    }

    .sb-foot{
      position:relative;
      z-index:1;
      padding: 12px var(--sb-pad-x) var(--sb-foot-pad-y);
      margin-top:auto;
      flex:0 0 auto;
      border-top: 1px solid rgba(255,255,255,.10);
      display:flex;
      flex-direction:column;
      gap:8px;
      background:linear-gradient(180deg, rgba(255,255,255,0), rgba(4,18,73,.18));
    }
    .sb-user-card{
      display:flex;
      align-items:center;
      gap:10px;
      padding:8px 10px;
      border-radius:12px;
      border:1px solid rgba(255,255,255,.10);
      background:rgba(255,255,255,.06);
      overflow:hidden;
    }
    .sb-user-av{
      width:32px;
      height:32px;
      border-radius:10px;
      display:grid;
      place-items:center;
      background:linear-gradient(180deg,rgba(255,255,255,.24),rgba(147,197,253,.18));
      color:#f8fbff;
      font-weight:800;
      font-size:13px;
      flex:0 0 32px;
      font-family:'DM Mono',monospace;
    }
    .sb-user-copy{
      min-width:0;
      opacity:0;
      transform:translateX(-6px);
      transition:opacity .2s ease,transform .2s ease;
      pointer-events:none;
    }
    .sb.is-open .sb-user-copy{
      opacity:1;
      transform:none;
      pointer-events:auto;
    }
    .sb-user-name{
      display:block;
      font-size:12px;
      font-weight:700;
      color:#fff;
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
    }
    .sb-user-role{
      display:block;
      font-size:10px;
      font-weight:600;
      color:rgba(255,255,255,.6);
      letter-spacing:.04em;
      white-space:nowrap;
    }
    .sb:not(.is-open) .sb-user-card{
      justify-content:center;
      padding:8px;
    }

    .sidebar-inbox{
      display:flex;
      width:100%;
    }

    .sidebar-inbox .navitem{
      width:100%;
    }

    .sidebar-action{
      display:flex;
      justify-content:center;
    }

    .sidebar-action .collapse-btn{
      width:100%;
      height:48px;
      border-radius:15px;
    }

    html[data-theme="dark"] .sb{
      background:var(--chrome-surface-bg-dark);
      background-size:100vw 100vh;
      background-position:0 0;
      background-repeat:no-repeat;
      box-shadow:
        0 10px 28px rgba(0,0,0,.30),
        0 24px 56px rgba(0,0,0,.22);
    }

    html[data-theme="dark"] .sb::after{
      background:linear-gradient(180deg, transparent, rgba(255,255,255,.08) 30%, rgba(255,255,255,.08) 70%, transparent);
    }

    html[data-theme="dark"] .navgrp-title{
      color:rgba(219,234,254,.60);
    }

    html[data-theme="dark"] .navitem{
      background:transparent;
      border-color:transparent;
      box-shadow:none;
      color:#dbe5f4;
    }

    html[data-theme="dark"] .navitem:hover{
      background:rgba(255,255,255,.04);
      border-color:rgba(255,255,255,.06);
      color:#ffffff;
    }

    html[data-theme="dark"] .navitem .ico{
      color:rgba(219,234,254,.78);
    }

    html[data-theme="dark"] .navitem:hover .ico{
      color:#ffffff;
    }

    html[data-theme="dark"] .navitem.active{
      background:rgba(93,183,255,.12);
      color:#f8fbff;
      border-color:rgba(93,183,255,.22);
      box-shadow:none;
    }

    html[data-theme="dark"] .navitem.active .ico{
      color:#f8fbff;
    }

    html[data-theme="dark"] .navitem-badge{
      background:rgba(255,255,255,.08);
      color:#f8fbff;
    }

    html[data-theme="dark"] .navitem.active .navitem-badge{
      background:rgba(93,183,255,.14);
      color:#f8fbff;
    }

    html[data-theme="dark"] .navsub{
      border-left-color:rgba(255,255,255,.10);
    }

    html[data-theme="dark"] .navcaret{
      color:#94a3b8;
    }

    html[data-theme="dark"] .sb-foot{
      border-top-color:rgba(255,255,255,.08);
      background:transparent;
    }

    html[data-theme="dark"] .collapse-btn{
      background:transparent;
      border-color:transparent;
      box-shadow:none;
      color:#dbe5f4;
    }

    html[data-theme="dark"] .collapse-btn:hover{
      background:rgba(255,255,255,.04);
      border-color:rgba(255,255,255,.06);
      color:#ffffff;
    }

    @media (min-width: 981px) and (hover: hover){
      .sidebar-action{
        display:none;
      }
    }

    .chip-menu{
      position:relative;
      flex:0 0 auto;
      z-index:2;
    }

    .memenu{
      position:absolute;
      left: 10px;
      right: 10px;
      bottom: calc(100% + 8px);
      background: #ffffff;
      border: 1px solid #cfe0f5;
      border-radius: 14px;
      padding: 6px;
      box-shadow: 0 16px 48px rgba(15,23,42,.18), 0 4px 12px rgba(15,23,42,.08);
      display:none;
    }

    .memenu.open{ display:block; }

    .memenu-title{
      display:flex;
      align-items:center;
      gap:8px;
      padding:9px 10px;
      border:1px solid #dbeafe;
      border-radius:10px;
      background:#f8fbff;
      color:#0f172a;
      font-size:12px;
      font-weight:800;
      letter-spacing:.02em;
      margin-bottom:6px;
    }

    .memenu-title-copy{
      display:grid;
      gap:2px;
      min-width:0;
    }

    .memenu-title-copy strong{
      color:#0f172a !important;
      -webkit-text-fill-color:#0f172a !important;
      font-size:12.5px;
      line-height:1.1;
    }

    .memenu-title-copy small{
      color:#64748b !important;
      -webkit-text-fill-color:#64748b !important;
      font-size:10px;
      font-weight:800;
      letter-spacing:.08em;
      text-transform:uppercase;
      line-height:1.1;
    }

    .memenu-title svg,
    .memenu-title svg *{
      width:16px;
      height:16px;
      color:#0f3cc9 !important;
      stroke:#0f3cc9 !important;
      fill:none !important;
    }

    .memenu-separator{
      height:1px;
      background:#e2e8f0;
      margin:6px 4px;
    }

    .memenu form{
      margin:0;
    }

    .memenu .menu-action,
    .memenu button{
      width:100%;
      display:flex;
      align-items:center;
      gap:10px;
      padding:10px 12px;
      border-radius: 10px;
      color:#0f172a;
      font-weight:600;
      font-size:13px;
      background:#ffffff;
      border:1px solid #cfe0f5;
      cursor:pointer;
      font-family: inherit;
      text-decoration:none;
      -webkit-text-fill-color:#0f172a;
      transition: background .12s ease, border-color .12s ease, color .12s ease;
    }

    .memenu .menu-action,
    .memenu .menu-action span,
    .memenu button,
    .memenu button span{
      color:#0f172a !important;
      -webkit-text-fill-color:#0f172a;
    }

    .memenu .menu-action svg,
    .memenu button svg{
      color:#0f3cc9 !important;
    }

    .memenu .menu-action svg,
    .memenu .menu-action svg *,
    .memenu button svg,
    .memenu button svg *{
      stroke:#0f3cc9 !important;
      fill:none !important;
    }

    .memenu .menu-action:hover,
    .memenu button:hover{
      background:#f8fbff;
      border-color:#93c5fd;
      color:#0f3cc9 !important;
      -webkit-text-fill-color:#0f3cc9;
      text-decoration:none;
    }

    .memenu .menu-action:hover svg,
    .memenu .menu-action:hover svg *,
    .memenu button:hover svg,
    .memenu button:hover svg *{
      stroke:#0f3cc9 !important;
    }

    .memenu .menu-action + .menu-action,
    .memenu .menu-action + form,
    .memenu button + .menu-action{
      margin-top:6px;
    }

    .theme-toggle{
      justify-content:space-between;
    }

    .theme-toggle .theme-toggle-text{
      display:flex;
      align-items:center;
      gap:10px;
      min-width:0;
    }

    .theme-state{
      margin-left:auto;
      font-size:11px;
      color:#475569 !important;
      -webkit-text-fill-color:#475569 !important;
    }

    html[data-theme="dark"] .memenu{
      background:linear-gradient(180deg, #1b2130, #131823);
      border-color:#2b3546;
      box-shadow:0 16px 48px rgba(0,0,0,.34), 0 4px 12px rgba(0,0,0,.18);
    }

    html[data-theme="dark"] .memenu-title{
      color:#e8edf5;
      border-color:#2b3546;
      background:#111827;
    }

    html[data-theme="dark"] .memenu-title-copy strong{
      color:#e8edf5 !important;
      -webkit-text-fill-color:#e8edf5 !important;
    }

    html[data-theme="dark"] .memenu-title-copy small{
      color:#9aa7b8 !important;
      -webkit-text-fill-color:#9aa7b8 !important;
    }

    html[data-theme="dark"] .memenu-title svg,
    html[data-theme="dark"] .memenu-title svg *{
      color:#dbeafe !important;
      stroke:#dbeafe !important;
    }

    html[data-theme="dark"] .memenu-separator{
      background:#2b3546;
    }

    html[data-theme="dark"] .memenu .menu-action,
    html[data-theme="dark"] .memenu button{
      background:#111827;
      border-color:#2b3546;
      color:#dbeafe !important;
      -webkit-text-fill-color:#dbeafe;
    }

    html[data-theme="dark"] .memenu .menu-action span,
    html[data-theme="dark"] .memenu .menu-action svg,
    html[data-theme="dark"] .memenu button span,
    html[data-theme="dark"] .memenu button svg{
      color:#dbeafe !important;
    }

    html[data-theme="dark"] .memenu .menu-action span,
    html[data-theme="dark"] .memenu button span{
      -webkit-text-fill-color:#dbeafe !important;
    }

    html[data-theme="dark"] .memenu .menu-action svg,
    html[data-theme="dark"] .memenu .menu-action svg *,
    html[data-theme="dark"] .memenu button svg,
    html[data-theme="dark"] .memenu button svg *{
      stroke:#dbeafe !important;
    }

    html[data-theme="dark"] .memenu .menu-action:hover,
    html[data-theme="dark"] .memenu button:hover{
      background:#1b2432;
      border-color:rgba(93,183,255,.38);
      color:#ffffff !important;
      -webkit-text-fill-color:#ffffff;
    }

    html[data-theme="dark"] .memenu .menu-action:hover span,
    html[data-theme="dark"] .memenu button:hover span{
      color:#ffffff !important;
      -webkit-text-fill-color:#ffffff !important;
    }

    html[data-theme="dark"] .memenu .menu-action:hover svg,
    html[data-theme="dark"] .memenu .menu-action:hover svg *,
    html[data-theme="dark"] .memenu button:hover svg,
    html[data-theme="dark"] .memenu button:hover svg *{
      stroke:#ffffff !important;
    }

    html[data-theme="dark"] .theme-state{
      color:#9aa7b8 !important;
      -webkit-text-fill-color:#9aa7b8;
    }

    .memenu .menu-action svg,
    .memenu button svg{
      flex:0 0 auto;
      opacity:.9;
    }

    .topbar{
      position:fixed;
      top:0;
      left:0;
      right:0;
      min-height:var(--top-h);
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:16px;
      overflow:visible;
      background:var(--chrome-surface-bg);
      background-size:100vw 100vh;
      background-position:0 0;
      background-repeat:no-repeat;
      backdrop-filter:none;
      -webkit-backdrop-filter:none;
      border:0;
      border-radius:0 0 20px 20px;
      padding:10px 20px;
      box-shadow:
        inset 0 1px 0 rgba(255,255,255,.12),
        inset 0 -1px 0 rgba(255,255,255,.06),
        0 4px 20px rgba(0,34,138,.18),
        0 1px 4px rgba(0,0,0,.10);
      z-index:80;
    }

    .topbar::before{
      display:none;
    }

    .topbar::after{
      display:none;
    }

    .sidebar-backdrop{
      display:none;
    }

    .topbar-left{
      display:flex;
      align-items:center;
      gap:14px;
      min-width:0;
      flex:1;
      position:relative;
      z-index:1;
    }

    .toggle-btn{
      display:none;
      width:40px;
      height:40px;
      border-radius:10px;
      border:1px solid rgba(255,255,255,.16);
      background:linear-gradient(180deg, rgba(255,255,255,.12), rgba(255,255,255,.05));
      color:#f8fbff;
      place-items:center;
      cursor:pointer;
      box-shadow:inset 0 1px 0 rgba(255,255,255,.10);
      transition: background .14s ease, color .14s ease, border-color .14s ease, transform .14s ease;
      flex:0 0 auto;
    }

    .toggle-btn:hover{
      background:rgba(255,255,255,.16);
      color:#ffffff;
      border-color:rgba(255,255,255,.22);
      transform:translateY(-1px);
    }

    .toggle-btn:active{
      background:#f1f5f9;
    }

    .toggle-btn svg{
      width:18px;
      height:18px;
    }

    .ptitle{
      display:flex;
      align-items:center;
      gap:14px;
      min-width:0;
      flex:1 1 auto;
    }

    .ptitle::before{
      display:none;
    }

    .topbar-brand-chip{
      display:inline-flex;
      align-items:center;
      gap:9px;
      width:fit-content;
      max-width:min(100%, 308px);
      padding:7px 12px 7px 7px;
      border-radius:14px;
      border:1px solid rgba(255,255,255,.14);
      background:
        linear-gradient(180deg, rgba(255,255,255,.13), rgba(255,255,255,.05)),
        radial-gradient(circle at top left, rgba(125,211,252,.10), transparent 48%);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.10);
      color:#ffffff;
      text-decoration:none;
      min-width:0;
      position:relative;
      overflow:hidden;
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
    }

    .topbar-brand-chip:hover,
    .topbar-brand-chip:focus-visible{
      text-decoration:none;
    }

    .topbar-brand-chip::after{
      display:none;
    }

    .topbar-brand-mark{
      width:32px;
      height:32px;
      border-radius:10px;
      display:grid;
      place-items:center;
      color:#f8fbff;
      background:
        linear-gradient(180deg, rgba(255,255,255,.24), rgba(255,255,255,.08)),
        linear-gradient(160deg, rgba(147,197,253,.18), rgba(255,255,255,.06));
      border:1px solid rgba(255,255,255,.18);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.16);
      flex:0 0 auto;
      position:relative;
      z-index:1;
    }

    .topbar-brand-mark svg{
      width:16px;
      height:16px;
    }

    .topbar-brand-mark img{
      display:block;
      position:absolute;
      inset:0;
      width:26px;
      height:26px;
      margin:auto;
      border-radius:8px;
      object-fit:contain;
      object-position:center;
      background:#ffffff;
    }

    .topbar-brand-copy{
      display:grid;
      gap:2px;
      min-width:0;
      position:relative;
      z-index:1;
    }

    .topbar-brand-copy strong{
      font-size:9.5px;
      line-height:1.1;
      font-weight:700;
      letter-spacing:.06em;
      text-transform:uppercase;
      white-space:normal;
      text-wrap:balance;
    }

    .topbar-brand-copy span{
      font-size:10px;
      line-height:1;
      font-weight:700;
      color:rgba(255,255,255,.78);
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
    }

    .topbar-title-panel{
      display:grid;
      gap:4px;
      min-width:0;
      flex:1 1 auto;
      align-content:center;
      padding:7px 12px;
      border-radius:14px;
      border:1px solid rgba(255,255,255,.10);
      background:linear-gradient(180deg, rgba(255,255,255,.08), rgba(255,255,255,.03));
      box-shadow:inset 0 1px 0 rgba(255,255,255,.07);
    }

    .topbar-title-kicker{
      display:inline-flex;
      align-items:center;
      width:fit-content;
      font-size:9px;
      line-height:1;
      font-weight:800;
      letter-spacing:.14em;
      text-transform:uppercase;
      color:rgba(255,255,255,.55);
    }

    .ptitle h1{
      font-size:clamp(22px, 1.7vw, 27px);
      margin:0;
      line-height:.98;
      white-space:normal;
      overflow:visible;
      text-overflow:clip;
      color:#ffffff;
      font-weight:800;
      letter-spacing:-.035em;
      text-wrap:balance;
      text-shadow:0 1px 0 rgba(0,0,0,.08);
    }

    .topbar-right{
      display:flex;
      align-items:center;
      gap:8px;
      flex:0 0 auto;
      min-width:0;
      flex-wrap:wrap;
      justify-content:flex-end;
      padding:4px 6px;
      border-radius:16px;
      border:1px solid rgba(255,255,255,.12);
      background:linear-gradient(180deg, rgba(255,255,255,.09), rgba(255,255,255,.03));
      box-shadow:inset 0 1px 0 rgba(255,255,255,.08);
      position:relative;
      z-index:1;
      overflow:visible;
    }

    .topbar-filter-btn{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      gap:8px;
      min-height:42px;
      padding:0 13px;
      border:1px solid rgba(255,255,255,.14);
      border-radius:10px;
      background:linear-gradient(180deg, rgba(255,255,255,.12), rgba(255,255,255,.05));
      color:#ffffff;
      box-shadow:none;
      cursor:pointer;
      font-size:11.5px;
      font-weight:700;
      letter-spacing:.02em;
      white-space:nowrap;
      transition:background .16s ease, box-shadow .16s ease, transform .16s ease;
    }

    .topbar-filter-btn.is-active{
      background:#ffffff;
      color:#0f3cc9;
      border-color:#ffffff;
      box-shadow:none;
    }

    .topbar-filter-btn:hover{
      background:rgba(255,255,255,.22);
      box-shadow:none;
      transform:translateY(-1px);
    }

    .topbar-filter-btn.is-active:hover{
      background:#eef4ff;
      box-shadow:none;
    }

    .topbar-filter-btn:focus-visible{
      outline:3px solid rgba(37,99,235,.24);
      outline-offset:3px;
    }

    .topbar-filter-btn svg{
      width:16px;
      height:16px;
      flex:0 0 auto;
    }

    .topbar-filter-label{
      display:inline-flex;
      align-items:center;
    }

    .topbar-filter-count{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      min-width:20px;
      height:20px;
      padding:0 6px;
      border-radius:999px;
      background:rgba(255,255,255,.18);
      color:inherit;
      font-size:11px;
      font-weight:800;
      line-height:1;
    }

    .topbar-filter-btn.is-active .topbar-filter-count{
      background:#0f3cc9;
      color:#ffffff;
    }

    .att-header-agency{
      display:flex;
      align-items:center;
      gap:8px;
      flex:0 1 auto;
      min-width:0;
    }

    .att-header-agency label{
      font-size:10px;
      font-weight:700;
      text-transform:uppercase;
      letter-spacing:.10em;
      color:rgba(255,255,255,.60);
    }

    .att-header-agency .input{
      min-width:140px;
      max-width:min(240px, 36vw);
      padding:8px 10px;
      min-height:42px;
      font-size:13px;
      border-radius:10px;
    }

    .att-header-agency .btn{
      flex:0 0 auto;
      width:auto;
      min-height:42px;
      padding:8px 12px;
      border-radius:10px;
      font-size:12px;
      box-shadow:none;
      white-space:nowrap;
    }

    @media (max-width: 720px){
      .att-header-agency label{ display:none; }
      .topbar-filter-label{ display:none; }
      .topbar-filter-btn{ min-width:38px; padding:0 10px; }
    }

    .chip-menu-btn{
      display:inline-flex;
      align-items:center;
      gap:10px;
      min-height:44px;
      padding:5px 12px 5px 6px;
      border:1px solid rgba(255,255,255,.18);
      border-radius:14px;
      background:
        linear-gradient(180deg, rgba(255,255,255,.18), rgba(255,255,255,.06)),
        linear-gradient(135deg, rgba(15,60,201,.34), rgba(7,35,132,.30));
      color:#f8fbff;
      font-family:inherit;
      cursor:pointer;
      text-align:left;
      box-shadow:
        inset 0 1px 0 rgba(255,255,255,.14),
        0 8px 18px rgba(7,35,132,.16);
      transition:border-color .15s ease, background .15s ease, color .15s ease, box-shadow .15s ease, transform .15s ease;
    }

    .chip-menu-avatar{
      width:32px;
      height:32px;
      border-radius:10px;
      display:grid;
      place-items:center;
      background:linear-gradient(180deg, rgba(255,255,255,.24), rgba(147,197,253,.18));
      color:#f8fbff;
      font-weight:800;
      font-size:13px;
      font-family:'DM Mono', monospace;
      flex:0 0 auto;
      box-shadow:inset 0 1px 0 rgba(255,255,255,.14);
    }

    .chip-menu-copy{
      min-width:0;
      display:grid;
      gap:2px;
      flex:1 1 auto;
    }

    .chip-menu-role{
      color:#f8fbff;
      font-size:14px;
      font-weight:800;
      line-height:1.08;
      white-space:nowrap;
    }

    .chip-menu-hint{
      color:rgba(255,255,255,.78);
      font-size:9.5px;
      font-weight:800;
      letter-spacing:.10em;
      line-height:1.1;
      text-transform:uppercase;
      white-space:nowrap;
    }

    .chip-menu-caret{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      color:rgba(255,255,255,.78);
      opacity:.82;
      flex:0 0 auto;
      transition:transform .15s ease, color .15s ease, opacity .15s ease;
    }

    .chip-menu-caret svg{
      width:16px;
      height:16px;
    }

    .chip-menu-btn:hover,
    .chip-menu-btn[aria-expanded="true"]{
      background:
        linear-gradient(180deg, rgba(255,255,255,.22), rgba(255,255,255,.08)),
        linear-gradient(135deg, rgba(20,78,220,.40), rgba(7,35,132,.34));
      border-color:rgba(255,255,255,.24);
      box-shadow:
        inset 0 1px 0 rgba(255,255,255,.18),
        0 10px 22px rgba(15,60,201,.18);
      transform:translateY(-1px);
    }

    .chip-menu-btn:hover .chip-menu-hint,
    .chip-menu-btn[aria-expanded="true"] .chip-menu-hint,
    .chip-menu-btn:hover .chip-menu-caret,
    .chip-menu-btn[aria-expanded="true"] .chip-menu-caret{
      color:#ffffff;
      opacity:1;
    }

    .chip-menu-btn[aria-expanded="true"] .chip-menu-caret{
      transform:rotate(180deg);
    }

    .chip-menu-btn:focus-visible{
      outline:3px solid rgba(37,99,235,.24);
      outline-offset:3px;
    }

    .chip-menu .memenu{
      top:calc(100% + 8px);
      right:0;
      left:auto;
      bottom:auto;
      width:min(260px, calc(100vw - 32px));
      z-index:95;
    }

    html[data-theme="dark"] .chip-menu-btn{
      background:linear-gradient(180deg, #1b2230, #141a25);
      border-color:#2b3546;
      color:#e8edf5;
      box-shadow:inset 0 1px 0 rgba(255,255,255,.04), 0 10px 24px rgba(0,0,0,.22);
    }

    html[data-theme="dark"] .chip-menu-avatar{
      background:linear-gradient(180deg, rgba(93,183,255,.18), rgba(93,183,255,.10));
      color:#dbeafe;
    }

    html[data-theme="dark"] .chip-menu-role{
      color:#dbeafe;
    }

    html[data-theme="dark"] .chip-menu-hint,
    html[data-theme="dark"] .chip-menu-caret{
      color:#9aa7b8;
    }

    html[data-theme="dark"] .chip-menu-btn:hover,
    html[data-theme="dark"] .chip-menu-btn[aria-expanded="true"]{
      background:linear-gradient(180deg, #1a2740, #13213b);
      border-color:#3b82f6;
      color:#dbeafe;
    }

    .att-topdrop{
      position:relative;
      flex:0 0 auto;
    }

    .att-topdrop > summary{
      list-style:none;
      cursor:pointer;
      display:inline-flex;
      align-items:center;
      gap:8px;
      padding:7px 12px;
      border-radius:12px;
      border:1px solid rgba(15,23,42,.10);
      background:rgba(255,255,255,.95);
      font-weight:700;
      font-size:12.5px;
      color:#0f172a;
      font-family:inherit;
      transition: border-color .15s ease, background .15s ease;
    }

    .att-topdrop > summary::-webkit-details-marker{ display:none; }

    .att-topdrop > summary:hover{
      border-color:rgba(0,47,170,.22);
      background:#fff;
    }

    .att-topdrop[open] > summary{
      border-color:rgba(0,47,170,.28);
      background:#fff;
    }

    .att-topdrop-panel{
      position:absolute;
      top: calc(100% + 8px);
      right:0;
      min-width:min(320px, calc(100vw - 48px));
      background:#fff;
      border:1px solid rgba(15,23,42,.10);
      border-radius:14px;
      padding:6px;
      box-shadow:
        0 16px 48px rgba(15,23,42,.14),
        0 4px 12px rgba(15,23,42,.08);
      z-index:80;
    }

    .att-topdrop-panel a{
      display:flex;
      align-items:center;
      gap:10px;
      padding:10px 12px;
      border-radius:10px;
      text-decoration:none;
      color:#0f172a;
      font-weight:600;
      font-size:13px;
      transition: background .12s ease;
    }

    .att-topdrop-panel a:hover{
      background:#f1f5f9;
    }

    .att-topdrop-panel a.active{
      background:rgba(0,47,170,.08);
      color:var(--accent);
    }

    html[data-theme="dark"] .ptitle h1{
      color:#f4f7fb !important;
      text-shadow:none;
    }

    html[data-theme="dark"] .topbar-title-kicker{
      color:rgba(255,255,255,.78);
    }

    html[data-theme="dark"] .topbar-title-panel{
      background:linear-gradient(180deg, rgba(255,255,255,.10), rgba(255,255,255,.05));
      border-color:rgba(255,255,255,.14);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.07);
    }

    html[data-theme="dark"] .topbar::after{
      background:linear-gradient(90deg, transparent, rgba(255,255,255,.26), transparent);
    }

    html[data-theme="dark"] .topbar-right{
      background:linear-gradient(180deg, rgba(255,255,255,.12), rgba(255,255,255,.06));
      border-color:rgba(255,255,255,.16);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.08);
    }

    html[data-theme="dark"] .att-header-agency label{
      color:rgba(255,255,255,.78);
    }

    html[data-theme="dark"] .att-topdrop > summary{
      border-color:#2b3546 !important;
      background:#141b26 !important;
      color:#e8edf5 !important;
      box-shadow:none !important;
    }

    html[data-theme="dark"] .att-topdrop > summary:hover,
    html[data-theme="dark"] .att-topdrop[open] > summary{
      border-color:rgba(93,183,255,.38) !important;
      background:#1b2432 !important;
      color:#ffffff !important;
    }

    html[data-theme="dark"] .att-topdrop > summary svg,
    html[data-theme="dark"] .att-topdrop > summary svg *{
      stroke:currentColor !important;
    }

    html[data-theme="dark"] .att-topdrop-panel{
      border-color:#2b3546 !important;
      background:linear-gradient(180deg, #1b2130, #131823) !important;
      box-shadow:0 16px 48px rgba(0,0,0,.34), 0 4px 12px rgba(0,0,0,.18) !important;
    }

    html[data-theme="dark"] .att-topdrop-panel a{
      color:#dbeafe !important;
    }

    html[data-theme="dark"] .att-topdrop-panel a svg,
    html[data-theme="dark"] .att-topdrop-panel a svg *{
      stroke:currentColor !important;
    }

    html[data-theme="dark"] .att-topdrop-panel a:hover{
      background:#1b2432 !important;
      color:#ffffff !important;
    }

    html[data-theme="dark"] .att-topdrop-panel a.active{
      background:rgba(93,183,255,.14) !important;
      color:#8ecbff !important;
    }

    html[data-theme="dark"] .chip{
      border-color:#2b3546 !important;
      background:#141b26 !important;
      color:#dbeafe !important;
    }

    .page-section{
      display:grid;
      gap:14px;
    }

    .content .card{
      border-radius: 16px;
      border: 1px solid rgba(15,23,42,.06);
      box-shadow: 0 2px 8px rgba(15,23,42,.04), 0 8px 24px rgba(15,23,42,.04);
    }

    .sb:not(.is-open) .sb-head{
      padding:16px var(--sb-pad-x) 8px;
      min-height:auto;
      display:grid;
      justify-items:center;
      align-content:start;
      gap:0;
    }

    .sb:not(.is-open) .brand{
      width:var(--rail-item);
      height:var(--rail-item);
      flex:none;
      display:grid;
      place-items:center;
      margin:0 auto;
      padding:0;
      border-radius:16px;
    }

    .sb:not(.is-open) .brand-mark{
      width:42px;
      height:42px;
      border-radius:14px;
    }

    .sb:not(.is-open) .navgrp-title{ display:none; }

    .sb:not(.is-open) .sb-nav{
      padding:4px var(--sb-pad-x) 8px;
      display:grid;
      justify-items:center;
      align-content:start;
      gap:2px;
    }

    .sb:not(.is-open) .navdrop{ margin-top:0; }

    .sb:not(.is-open) .navitem,
    .sb:not(.is-open) .navdrop-toggle{
      width:var(--rail-item);
      height:42px;
      min-height:42px;
      padding:0;
      display:grid;
      place-items:center;
      gap:0;
      margin:0 auto;
      border-radius:12px;
      text-align:center;
    }

    .sb:not(.is-open) .navitem .ico{
      width:20px;
      height:20px;
      margin:0;
      color: rgba(255,255,255,.80);
    }

    .sb:not(.is-open) .navitem.active .ico{
      color: var(--sb-active-text);
    }

    .sb:not(.is-open) .navsub,
    .sb:not(.is-open) .navcaret,
    .sb:not(.is-open) .navitem .lbl,
    .sb:not(.is-open) .tip{
      display:none !important;
    }

    .sb:not(.is-open) .sb-foot{
      padding:8px var(--sb-pad-x) var(--sb-foot-pad-y);
      border-top: 1px solid rgba(255,255,255,.08);
      display:grid;
      justify-items:center;
      gap:10px;
    }

    .sb:not(.is-open) .sidebar-action{
      width:100%;
    }

    .sb:not(.is-open) .sidebar-inbox{
      width:100%;
      justify-content:center;
    }

    .sb:not(.is-open) .sidebar-inbox .navitem-badge{
      position:absolute;
      top:4px;
      right:3px;
      min-width:18px;
      height:18px;
      padding:0 5px;
      font-size:10px;
      box-shadow:0 4px 10px rgba(0,0,0,.24);
    }

    .sb:not(.is-open) .sidebar-action .collapse-btn{
      width:var(--rail-item);
      height:var(--rail-item);
      margin:0 auto;
      border-radius:12px;
    }

    @media (max-height: 820px){
      .navitem{
        min-height:38px;
        padding:7px 10px;
      }

      .navsub .navitem{
        min-height:33px;
        padding:6px 10px;
      }

      .sb-head{
        min-height:68px;
        padding:13px 14px 8px;
      }

      .sb:not(.is-open) .navitem,
      .sb:not(.is-open) .navdrop-toggle{
        height:38px;
        min-height:38px;
      }
    }

    @media (max-width: 980px){
      .sb{
        top:0; left:0; bottom:0;
        padding-top:var(--mobile-sidebar-offset, var(--top-h));
        border-radius:0 20px 20px 0;
        transform: translateX(-100%);
        width: var(--sb-w-open);
      }

      .sb.is-open{
        transform: translateX(0);
      }

      .sidebar-backdrop{
        display:block;
        position:fixed;
        inset:0;
        background:rgba(15,23,42,.38);
        opacity:0;
        pointer-events:none;
        transition:opacity .22s ease;
        z-index:65;
      }

      .layout-shell.sidebar-open .sidebar-backdrop{
        opacity:1;
        pointer-events:auto;
      }

      .sidebar-action{
        display:none;
      }

      .content{
        margin-left: 0;
        padding: 10px 14px 20px;
      }

      .layout-shell.sidebar-open .content{
        margin-left: 0;
      }

      .topbar{
        position:sticky;
        top:0;
        left: auto;
        right: auto;
        height:auto;
        min-height: var(--top-h);
        padding:10px 12px;
        align-items:flex-start;
        flex-wrap:wrap;
        margin-bottom:12px;
        border-radius:0 0 18px 18px;
      }

      .topbar::after{
        left:72px;
        right:40px;
      }

      .topbar-left{
        flex:1 1 auto;
        min-width:0;
      }

      .ptitle{
        align-items:flex-start;
        flex-wrap:wrap;
        gap:10px;
      }

      .topbar-brand-chip{
        max-width:100%;
      }

      .topbar-right{
        flex:1 1 100%;
        justify-content:flex-start;
        flex-wrap:wrap;
        width:100%;
      }

      .ptitle h1{
        white-space:normal;
        overflow:visible;
        text-overflow:clip;
      }

      .toggle-btn{
        display:grid;
      }

      .att-header-agency{
        flex:1 1 260px;
      }

      .att-header-agency .input{
        min-width:0;
        max-width:none;
      }
    }

    @media (max-width: 640px){
      .topbar{
        top:0;
        padding:8px 10px;
        border-radius:0 0 16px 16px;
        gap:8px;
      }

      .topbar::before{
        left:0;
        top:0;
      }

      .topbar::after{
        left:48px;
        right:24px;
        bottom:0;
      }

      .ptitle h1{
        font-size:18px;
      }

      .topbar-brand-chip{
        max-width:100%;
        border-radius:14px;
        width:auto;
      }

      .topbar-brand-copy strong{
        font-size:9px;
      }

      .topbar-brand-copy span{
        font-size:10px;
      }

      .topbar-title-kicker{
        font-size:9px;
      }

      .topbar-right{
        padding:0;
        background:transparent;
        border:0;
        box-shadow:none;
        border-radius:0;
      }

      .content{
        padding: 8px 12px 16px;
      }

      .topbar-right{
        gap:8px;
      }

      .att-header-agency{
        flex-basis:100%;
      }

      .att-topdrop{
        flex:1 1 100%;
      }

      .att-topdrop > summary{
        width:100%;
        justify-content:space-between;
      }

      .chip-menu{
        width:100%;
      }

      .chip-menu-btn{
        width:100%;
        justify-content:flex-start;
      }

      .chip-menu .memenu{
        width:100%;
      }
    }
    /* Cleaner shared header */
    .topbar{
      min-height:68px;
      gap:18px;
      padding:10px 24px;
      border-radius:0;
      background:var(--chrome-surface-bg);
      background-size:100vw 100vh;
      background-position:0 0;
      background-repeat:no-repeat;
      border-bottom:1px solid rgba(255,255,255,.14);
      box-shadow:
        inset 0 1px 0 rgba(255,255,255,.12),
        0 8px 24px rgba(0,34,138,.18);
    }

    .topbar-left{
      gap:12px;
    }

    .ptitle{
      gap:12px;
      align-items:center;
    }

    .topbar-brand-chip{
      width:42px;
      height:42px;
      padding:0;
      justify-content:center;
      border-radius:14px;
      max-width:42px;
      background:rgba(255,255,255,.12);
      border:1px solid rgba(255,255,255,.18);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.12);
      color:#ffffff;
    }

    .topbar-brand-mark{
      width:34px;
      height:34px;
      border-radius:12px;
      background:rgba(255,255,255,.16);
      border:1px solid rgba(255,255,255,.22);
      color:#ffffff;
      box-shadow:inset 0 1px 0 rgba(255,255,255,.14);
    }

    .topbar-brand-copy{
      display:none;
    }

    .topbar-title-panel{
      padding:0;
      border:0;
      border-radius:0;
      background:transparent;
      box-shadow:none;
      gap:3px;
    }

    .topbar-title-kicker{
      color:rgba(255,255,255,.68);
      font-size:10px;
      letter-spacing:.12em;
    }

    .ptitle h1{
      color:#ffffff;
      font-size:clamp(22px, 1.7vw, 28px);
      line-height:1.08;
      letter-spacing:-.025em;
      text-shadow:0 1px 2px rgba(0,0,0,.16);
    }

    .topbar-right{
      padding:0;
      gap:10px;
      border:0;
      border-radius:0;
      background:transparent;
      box-shadow:none;
      flex-wrap:nowrap;
    }

    .topbar-filter-btn,
    .att-topdrop > summary,
    .chip-menu-btn{
      min-height:42px;
      border-radius:12px;
      border:1px solid rgba(255,255,255,.18);
      background:rgba(255,255,255,.12);
      color:#ffffff;
      box-shadow:inset 0 1px 0 rgba(255,255,255,.12);
    }

    .topbar-filter-btn{
      padding:0 14px;
      font-size:13px;
    }

    .topbar-filter-btn svg,
    .att-topdrop > summary svg,
    .chip-menu-btn svg{
      color:#ffffff;
    }

    .topbar-filter-btn:hover,
    .att-topdrop > summary:hover,
    .att-topdrop[open] > summary,
    .chip-menu-btn:hover,
    .chip-menu-btn[aria-expanded="true"]{
      background:rgba(255,255,255,.18);
      border-color:rgba(255,255,255,.26);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.14);
      transform:none;
    }

    .topbar-filter-btn.is-active{
      background:rgba(255,255,255,.22);
      color:#ffffff;
      border-color:rgba(255,255,255,.32);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.16);
    }

    .chip-menu-avatar{
      width:30px;
      height:30px;
      border-radius:10px;
      background:rgba(255,255,255,.16);
      color:#ffffff;
      box-shadow:inset 0 1px 0 rgba(255,255,255,.14);
    }

    .chip-menu-role{
      color:#ffffff;
      font-size:14px;
    }

    .chip-menu-hint{
      color:rgba(255,255,255,.72);
      font-size:9px;
      letter-spacing:.08em;
    }

    .chip-menu-caret{
      color:rgba(255,255,255,.72);
    }

    .att-header-agency label{
      color:rgba(255,255,255,.72);
    }

    .toggle-btn{
      border-color:rgba(255,255,255,.18);
      background:rgba(255,255,255,.12);
      color:#ffffff;
      box-shadow:inset 0 1px 0 rgba(255,255,255,.12);
    }

    html[data-theme="dark"] .topbar{
      background:var(--chrome-surface-bg-dark);
      background-size:100vw 100vh;
      background-position:0 0;
      background-repeat:no-repeat;
      border-bottom-color:rgba(255,255,255,.08);
      box-shadow:0 8px 24px rgba(0,0,0,.28);
    }

    html[data-theme="dark"] .topbar-brand-chip,
    html[data-theme="dark"] .topbar-filter-btn,
    html[data-theme="dark"] .att-topdrop > summary,
    html[data-theme="dark"] .chip-menu-btn,
    html[data-theme="dark"] .toggle-btn{
      background:#171f2c !important;
      border-color:#2b3546 !important;
      color:#e8edf5 !important;
      box-shadow:none !important;
    }

    html[data-theme="dark"] .topbar-brand-mark,
    html[data-theme="dark"] .chip-menu-avatar{
      background:#1d2b43 !important;
      border-color:#334155 !important;
      color:#8ecbff !important;
    }

    html[data-theme="dark"] .topbar-title-panel{
      background:transparent !important;
      border:0 !important;
      box-shadow:none !important;
    }

    html[data-theme="dark"] .topbar-title-kicker,
    html[data-theme="dark"] .chip-menu-hint,
    html[data-theme="dark"] .chip-menu-caret,
    html[data-theme="dark"] .att-header-agency label{
      color:#9aa7b8 !important;
    }

    html[data-theme="dark"] .ptitle h1,
    html[data-theme="dark"] .chip-menu-role{
      color:#f4f7fb !important;
    }

    @media (max-width:980px){
      .topbar{
        border-radius:0;
        padding:10px 14px;
      }

      .topbar-right{
        flex-wrap:wrap;
      }
    }

    @media (max-width:640px){
      .topbar{
        display:grid;
        grid-template-columns:1fr;
        align-items:stretch;
        gap:12px;
        padding:12px;
        min-height:0;
      }

      .topbar-left{
        display:grid;
        grid-template-columns:48px minmax(0, 1fr);
        align-items:center;
        gap:10px;
        width:100%;
      }

      .toggle-btn{
        display:grid;
        width:48px;
        height:48px;
        border-radius:14px;
      }

      .ptitle{
        display:grid;
        grid-template-columns:44px minmax(0, 1fr);
        align-items:center;
        gap:10px;
        width:100%;
        min-width:0;
      }

      .topbar-brand-chip{
        width:44px;
        height:44px;
        max-width:44px;
        border-radius:14px;
      }

      .topbar-brand-mark{
        width:34px;
        height:34px;
      }

      .topbar-title-panel{
        min-width:0;
      }

      .topbar-title-kicker{
        display:block;
        max-width:100%;
        overflow:hidden;
        text-overflow:ellipsis;
        white-space:nowrap;
        font-size:9px;
        letter-spacing:.11em;
      }

      .ptitle h1{
        max-width:100%;
        font-size:22px;
        line-height:1.06;
        white-space:normal;
        overflow-wrap:anywhere;
        text-wrap:balance;
      }

      .topbar-right{
        display:grid;
        grid-template-columns:1fr;
        gap:10px;
        width:100%;
        min-width:0;
      }

      .topbar-filter-btn,
      .att-topdrop,
      .chip-menu{
        width:100%;
        min-width:0;
      }

      .topbar-filter-btn,
      .att-topdrop > summary,
      .chip-menu-btn{
        width:100%;
        min-height:48px;
        justify-content:space-between;
        border-radius:14px;
        padding:0 14px;
      }

      .topbar-filter-btn{
        justify-content:flex-start;
      }

      .topbar-filter-label{
        display:inline-flex;
      }

      .chip-menu-btn{
        display:grid;
        grid-template-columns:34px minmax(0, 1fr) 18px;
        gap:10px;
        text-align:left;
      }

      .chip-menu-copy{
        min-width:0;
      }

      .chip-menu-role,
      .chip-menu-hint{
        overflow:hidden;
        text-overflow:ellipsis;
        white-space:nowrap;
      }

      .att-topdrop-panel,
      .chip-menu .memenu{
        left:0;
        right:0;
        width:100%;
      }
    }

    /* Refined header and sidebar chrome */
    :root{
      --sb-w:86px;
      --sb-w-open:300px;
    }

    .topbar{
      min-height:72px;
      padding:10px 22px 10px 18px;
      border-radius:0 0 26px 26px;
      background:
        linear-gradient(135deg, rgba(37,99,235,.96), rgba(30,64,175,.96)),
        radial-gradient(circle 320px at 0% 0%, rgba(255,255,255,.22), transparent 62%);
      box-shadow:
        0 16px 38px rgba(30,64,175,.22),
        inset 0 1px 0 rgba(255,255,255,.18);
    }

    .topbar-left{
      gap:12px;
    }

    .toggle-btn,
    .topbar-brand-chip,
    .topbar-filter-btn,
    .chip-menu-btn,
    .att-topdrop > summary{
      border-radius:16px;
      border-color:rgba(255,255,255,.20);
      background:rgba(255,255,255,.12);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.16);
      backdrop-filter:blur(14px);
      -webkit-backdrop-filter:blur(14px);
    }

    .toggle-btn{
      width:46px;
      height:46px;
      border-radius:15px;
    }

    .topbar-brand-chip{
      width:50px;
      height:50px;
      flex:0 0 50px;
      padding:0;
      max-width:50px;
      justify-content:center;
    }

    .topbar-brand-mark{
      width:38px;
      height:38px;
      border-radius:13px;
      background:linear-gradient(135deg, rgba(255,255,255,.28), rgba(255,255,255,.09));
    }

    .topbar-brand-copy strong{
      font-size:10px;
      letter-spacing:.11em;
      line-height:1.18;
    }

    .topbar-brand-copy span{
      font-size:11px;
      color:rgba(255,255,255,.80);
    }

    .topbar-title-panel{
      padding:0;
      border:0;
      background:transparent;
      box-shadow:none;
      gap:3px;
    }

    .topbar-title-kicker{
      color:rgba(255,255,255,.70);
      letter-spacing:.18em;
      font-size:9px;
    }

    .ptitle h1{
      font-size:clamp(23px, 2vw, 32px);
      line-height:1.04;
      letter-spacing:-.04em;
      text-shadow:0 1px 0 rgba(15,23,42,.14);
    }

    .topbar-right{
      gap:10px;
      padding:0;
      border:0;
      background:transparent;
      box-shadow:none;
    }

    .topbar-filter-btn,
    .att-topdrop > summary{
      min-height:46px;
      padding:0 15px;
      font-size:13px;
      font-weight:900;
    }

    .topbar-filter-btn:hover,
    .att-topdrop > summary:hover,
    .att-topdrop[open] > summary,
    .chip-menu-btn:hover,
    .chip-menu-btn[aria-expanded="true"]{
      background:rgba(255,255,255,.20);
      border-color:rgba(255,255,255,.32);
      transform:translateY(-1px);
    }

    .topbar-filter-btn.is-active{
      background:#fff;
      color:#0f3bb8;
      border-color:#fff;
    }

    .chip-menu-btn{
      min-height:50px;
      padding:6px 10px 6px 7px;
      gap:10px;
      border-radius:16px;
    }

    .chip-menu-avatar{
      width:38px;
      height:38px;
      border-radius:13px;
      background:linear-gradient(135deg, rgba(255,255,255,.28), rgba(255,255,255,.08));
      color:#fff;
      border:1px solid rgba(255,255,255,.18);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.14);
    }

    .chip-menu-role{
      font-size:15px;
      letter-spacing:-.01em;
    }

    .chip-menu-hint{
      font-size:10px;
      letter-spacing:.10em;
    }

    .sb{
      width:86px;
      border-radius:0 30px 30px 0;
      background:
        linear-gradient(180deg, rgba(255,255,255,.12), rgba(255,255,255,0) 28%),
        radial-gradient(circle 210px at -40px 0, rgba(125,211,252,.28), transparent 68%),
        linear-gradient(180deg, #1d4ed8 0%, #1237b8 50%, #061b73 100%);
      box-shadow:
        0 20px 48px rgba(15,23,42,.20),
        inset -1px 0 0 rgba(255,255,255,.10);
    }

    .sb.is-open{
      width:300px;
    }

    .sb-nav{
      padding:14px 16px 10px;
      gap:7px;
    }

    .navgrp-title{
      margin:8px 8px 5px;
      color:rgba(255,255,255,.70);
      letter-spacing:.16em;
      font-size:11px;
    }

    .navitem,
    .navdrop-toggle{
      min-height:46px;
      border-radius:15px;
      color:rgba(255,255,255,.92);
      background:transparent;
      border:1px solid transparent;
    }

    .navitem:hover,
    .navdrop-toggle:hover{
      background:rgba(255,255,255,.13);
      border-color:rgba(255,255,255,.14);
      transform:translateY(-1px);
    }

    .navitem.active{
      background:#fff;
      color:#0f3bb8;
      border-color:rgba(255,255,255,.82);
      box-shadow:0 14px 30px rgba(15,23,42,.18);
    }

    .navitem .ico{
      width:34px;
      height:34px;
      border-radius:12px;
      display:grid;
      place-items:center;
      background:rgba(255,255,255,.10);
      border:1px solid rgba(255,255,255,.10);
      color:currentColor;
      flex:0 0 auto;
    }

    .navitem.active .ico{
      color:#0f3bb8;
      background:#eff6ff;
      border-color:#bfdbfe;
    }

    .navitem .lbl{
      font-weight:900;
      letter-spacing:-.01em;
    }

    .navsub{
      margin:4px 0 4px 12px;
      padding:5px;
      border-left:1px solid rgba(255,255,255,.16);
      background:rgba(15,23,42,.10);
      border-radius:14px;
    }

    .sb-foot{
      padding:10px 16px 14px;
      border-top:1px solid rgba(255,255,255,.12);
      background:linear-gradient(180deg, rgba(255,255,255,0), rgba(15,23,42,.10));
    }

    .collapse-btn{
      border-radius:15px;
      background:rgba(255,255,255,.12);
      border:1px solid rgba(255,255,255,.16);
      color:#fff;
    }

    .memenu{
      border-radius:20px;
      border:1px solid rgba(226,232,240,.9);
      box-shadow:0 24px 58px rgba(15,23,42,.18);
      overflow:hidden;
    }

    html[data-theme="dark"] .topbar{
      background:
        linear-gradient(135deg, rgba(30,41,59,.96), rgba(15,23,42,.98)),
        radial-gradient(circle 300px at 0% 0%, rgba(93,183,255,.16), transparent 62%) !important;
      box-shadow:0 16px 38px rgba(0,0,0,.28), inset 0 1px 0 rgba(255,255,255,.09) !important;
    }

    html[data-theme="dark"] .topbar-title-panel{
      background:transparent !important;
      border:0 !important;
      box-shadow:none !important;
    }

    html[data-theme="dark"] .sb{
      background:
        linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,0) 28%),
        radial-gradient(circle 210px at -40px 0, rgba(93,183,255,.16), transparent 68%),
        linear-gradient(180deg, #1e293b 0%, #111827 54%, #070b12 100%) !important;
      box-shadow:0 20px 48px rgba(0,0,0,.30), inset -1px 0 0 rgba(255,255,255,.08) !important;
    }

    html[data-theme="dark"] .navitem.active{
      background:#eaf2ff !important;
      color:#1d4ed8 !important;
    }

    @media (max-width: 980px){
      .topbar{
        position:sticky;
        padding:12px;
        border-radius:0 0 24px 24px;
        gap:10px;
      }

      .topbar-left{
        width:100%;
      }

      .ptitle{
        gap:10px;
        width:100%;
      }

      .topbar-brand-chip{
        flex:0 1 auto;
        max-width:100%;
      }

      .topbar-title-panel{
        min-width:180px;
      }

      .topbar-right{
        width:100%;
        justify-content:flex-start;
        gap:8px;
      }

      .sb{
        width:min(300px, calc(100vw - 34px));
      }
    }

    @media (max-width: 640px){
      .topbar{
        padding:10px;
      }

      .toggle-btn{
        width:54px;
        height:54px;
        border-radius:18px;
      }

      .topbar-brand-chip{
        width:54px;
        height:54px;
        flex-basis:54px;
        max-width:54px;
        padding:0;
      }

      .topbar-brand-copy{
        display:none;
      }

      .topbar-brand-mark{
        width:40px;
        height:40px;
        border-radius:15px;
      }

      .topbar-title-panel{
        flex:1 1 180px;
        min-width:0;
      }

      .topbar-title-kicker{
        font-size:8px;
        letter-spacing:.14em;
      }

      .ptitle h1{
        font-size:clamp(22px, 8vw, 34px);
        line-height:1;
      }

      .topbar-filter-btn,
      .att-topdrop > summary,
      .chip-menu-btn{
        min-height:48px;
        border-radius:16px;
      }

      .chip-menu{
        flex:1 1 100%;
      }

      .chip-menu-btn{
        width:100%;
        justify-content:flex-start;
      }
    }
  </style>
</head>

<body>
  <div class="layout-shell" id="layoutShell">
    <button class="sidebar-backdrop" id="sidebarBackdrop" type="button" aria-label="Close sidebar"></button>
    <aside class="sb" id="appSidebar" aria-label="Sidebar">
      <nav class="sb-nav" aria-label="Navigation">
        <?php if ($role === 'admin'): ?>
          <div class="navgrp-title">Main</div>
        <?php endif; ?>

        <a class="navitem <?= nav_active('/', $path) ?>" href="<?= e(Response::url('/')) ?>">
          <span class="ico"><?= icon_svg('home') ?></span>
          <span class="lbl"><?= e(dashboard_label($role)) ?></span>
          <span class="tip"><?= e(dashboard_label($role)) ?></span>
        </a>

        <?php if ($canManageEmployees || $canSeeCalendar || $canSeeAttendance || $canSeeTimekeeping || $canSeePayroll || $canSeePayrollAnalytics || $canSeeRates || $canSeeTaxes || $canSeePosition): ?>
          <?php if ($role === 'admin'): ?>
            <div class="navgrp-title">Management</div>
          <?php endif; ?>

          <?php if ($canManageEmployees): ?>
            <a class="navitem <?= (nav_active('/employees', $path) !== '' || nav_active('/manpower', $path) !== '') ? 'active' : '' ?>" href="<?= e(Response::url('/employees')) ?>">
              <span class="ico"><?= icon_svg('users') ?></span>
              <span class="lbl">Manpower Posting</span>
              <span class="tip">Manpower Posting</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeeCalendar): ?>
            <a class="navitem <?= nav_active('/calendar', $path) ?>" href="<?= e(Response::url('/calendar')) ?>">
              <span class="ico"><?= icon_svg('calendar') ?></span>
              <span class="lbl">Calendar</span>
              <span class="tip">Calendar</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeeAttendance): ?>
            <a class="navitem <?= $att_open ? 'active' : '' ?>" href="<?= e(Response::url('/attendance')) ?>">
              <span class="ico"><?= icon_svg('clock') ?></span>
              <span class="lbl">Attendance</span>
              <span class="tip">Attendance</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeeTimekeeping): ?>
            <a class="navitem <?= ($timekeeping_open || $overtime_open) ? 'active' : '' ?>" href="<?= e(Response::url('/timekeeping')) ?>">
              <span class="ico"><?= icon_svg('calendar') ?></span>
              <span class="lbl">Manpower Posting Schedule</span>
              <span class="tip">Manpower Posting Schedule</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeePayroll): ?>
            <a class="navitem <?= $payroll_open ? 'active' : '' ?>" href="<?= e(Response::url('/payroll')) ?>">
              <span class="ico"><?= icon_svg('money') ?></span>
              <span class="lbl">
                <?php if ($role === 'treasury'): ?>
                  Payment Release
                <?php elseif ($role === 'finance'): ?>
                  Payroll Review
                <?php elseif ($role === 'operation'): ?>
                  Payroll Monitoring
                <?php elseif ($role === 'bu_head'): ?>
                  Final Payroll Approval
                <?php else: ?>
                  Payroll
                <?php endif; ?>
              </span>
              <span class="tip">
                <?php if ($role === 'treasury'): ?>
                  Payment Release
                <?php elseif ($role === 'finance'): ?>
                  Payroll Review
                <?php elseif ($role === 'operation'): ?>
                  Payroll Monitoring
                <?php elseif ($role === 'bu_head'): ?>
                  Final Payroll Approval
                <?php else: ?>
                  Payroll
                <?php endif; ?>
              </span>
            </a>

          <?php endif; ?>

          <?php if ($canSeePayrollAnalytics): ?>
            <a class="navitem <?= $payroll_analytics_open ? 'active' : '' ?>" href="<?= e(Response::url('/payroll/analytics')) ?>">
              <span class="ico"><?= icon_svg('chart') ?></span>
              <span class="lbl">Analytics &amp; Reports</span>
              <span class="tip">Analytics &amp; Reports</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeePosition): ?>
            <a class="navitem <?= nav_active('/position', $path) ?>" href="<?= e(Response::url('/position')) ?>">
              <span class="ico"><?= icon_svg('briefcase') ?></span>
              <span class="lbl">Position / Designation</span>
              <span class="tip">Position / Designation</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeeRates): ?>
            <a class="navitem <?= nav_active('/rates', $path) ?>" href="<?= e(Response::url('/rates')) ?>">
              <span class="ico"><?= icon_svg('money') ?></span>
              <span class="lbl">Payroll Rates</span>
              <span class="tip">Payroll Rates</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeeTaxes): ?>
            <a class="navitem <?= nav_active('/taxes', $path) ?>" href="<?= e(Response::url('/taxes')) ?>">
              <span class="ico"><?= icon_svg('money') ?></span>
              <span class="lbl">Taxes</span>
              <span class="tip">Taxes</span>
            </a>
          <?php endif; ?>
        <?php endif; ?>

        <?php if (function_exists('is_role') && is_role('admin')): ?>
          <div class="navgrp-title">Admin</div>
          <?php if ($canSeeBuildings): ?>
            <a class="navitem <?= nav_active('/buildings', $path) ?>" href="<?= e(Response::url('/buildings')) ?>">
              <span class="ico"><?= icon_svg('building') ?></span>
              <span class="lbl">Buildings</span>
              <span class="tip">Buildings</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeeCompanies): ?>
            <a class="navitem <?= nav_active('/companies', $path) ?>" href="<?= e(Response::url('/companies')) ?>">
              <span class="ico"><?= icon_svg('briefcase') ?></span>
              <span class="lbl">Companies</span>
              <span class="tip">Companies</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeeAgencies): ?>
            <a class="navitem <?= nav_active('/agencies', $path) ?>" href="<?= e(Response::url('/agencies')) ?>">
              <span class="ico"><?= icon_svg('briefcase') ?></span>
              <span class="lbl">Agencies</span>
              <span class="tip">Agencies</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeeHolidays): ?>
            <a class="navitem <?= nav_active('/holidays', $path) ?>" href="<?= e(Response::url('/holidays')) ?>">
              <span class="ico"><?= icon_svg('calendar') ?></span>
              <span class="lbl">Holidays</span>
              <span class="tip">Holidays</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeeBiometrics): ?>
            <a class="navitem <?= nav_active('/biometrics', $path) ?>" href="<?= e(Response::url('/biometrics')) ?>">
              <span class="ico"><?= icon_svg('fingerprint') ?></span>
              <span class="lbl">Biometrics Devices</span>
              <span class="tip">Biometrics Devices</span>
            </a>
          <?php endif; ?>
          <a class="navitem <?= nav_active('/users', $path) ?>" href="<?= e(Response::url('/users')) ?>">
            <span class="ico"><?= icon_svg('users') ?></span>
            <span class="lbl">Users</span>
            <span class="tip">Users</span>
          </a>
          <a class="navitem <?= nav_active('/audit-logs', $path) ?>" href="<?= e(Response::url('/audit-logs')) ?>">
            <span class="ico"><?= icon_svg('shield') ?></span>
            <span class="lbl">Audit Logs</span>
            <span class="tip">Audit Logs</span>
          </a>
        <?php endif; ?>
      </nav>

      <div class="sb-foot">
        <div class="sidebar-inbox">
          <a class="navitem <?= nav_active('/inbox', $path) ?>" href="<?= e(Response::url('/inbox')) ?>" data-inbox-link>
            <span class="ico"><?= icon_svg('inbox') ?></span>
            <span class="lbl">Inbox</span>
            <span class="navitem-badge" data-inbox-badge <?= $inboxUnreadCount > 0 ? '' : 'hidden' ?>><?= e((string)$inboxUnreadCount) ?></span>
            <span class="tip">Inbox</span>
          </a>
        </div>

        <div class="sidebar-action">
          <button id="sidebarCollapseBtn" class="collapse-btn" type="button" aria-label="Expand sidebar">
            <span class="icon-collapse"><?= icon_svg('chevleft') ?></span>
            <span class="icon-expand"><?= icon_svg('chevright') ?></span>
          </button>
        </div>
      </div>
    </aside>

    <main class="content">
      <header class="topbar">
        <div class="topbar-left">
          <button id="sidebarToggleBtn" class="toggle-btn" type="button" aria-label="Open sidebar" aria-expanded="false" aria-controls="appSidebar">
            <?= icon_svg('menu') ?>
          </button>
          <div class="ptitle">
            <a class="topbar-brand-chip" href="<?= e(Response::url('/')) ?>" title="<?= e(dashboard_label($role)) ?>">
              <span class="topbar-brand-mark" aria-hidden="true">
                <img src="<?= e($brandLogoUrl) ?>" alt="">
              </span>
              <span class="topbar-brand-copy">
                <strong>TIMEKEEPING MANAGEMENT SYSTEM</strong>
                <span><?= e(role_label($role)) ?></span>
              </span>
            </a>
            <div class="topbar-title-panel">
              <span class="topbar-title-kicker">Timekeeping Management System</span>
              <h1><?= e($title) ?></h1>
            </div>
          </div>
        </div>

        <div class="topbar-right">
          <?php if ($showHeaderFilter): ?>
            <button class="topbar-filter-btn<?= $headerFilterActive ? ' is-active' : '' ?>" type="button" data-open-modal="<?= e($headerFilterModal) ?>" aria-haspopup="dialog" aria-controls="<?= e($headerFilterModal) ?>" aria-label="<?= e($headerFilterAriaLabel) ?>">
              <?= icon_svg('filter') ?>
              <span class="topbar-filter-label"><?= e($headerFilterLabel) ?></span>
              <?php if ($headerFilterActive): ?>
                <span class="topbar-filter-count"><?= e((string)$headerFilterCount) ?></span>
              <?php endif; ?>
            </button>
          <?php endif; ?>

          <?php if ($hdrShowAgencyPick): ?>
            <form method="get" action="<?= e(Response::url($path)) ?>" class="att-header-agency">
              <label for="hdr_agency_id">Agency</label>
              <select class="input" name="agency_id" id="hdr_agency_id" autocomplete="organization">
                <option value="">-- select --</option>
                <?php foreach ($agencies as $a): ?>
                  <option value="<?= e((string)$a['id']) ?>" <?= isset($agencyId) && (string)$agencyId === (string)$a['id'] ? 'selected' : '' ?>>
                    <?= e($a['name']) ?><?= !empty($a['building_name']) ? ' (' . e($a['building_name']) . ')' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <button class="btn primary" type="submit">Apply</button>
              <?php if (isset($from)): ?><input type="hidden" name="from" value="<?= e((string)$from) ?>"><?php endif; ?>
              <?php if (isset($to)): ?><input type="hidden" name="to" value="<?= e((string)$to) ?>"><?php endif; ?>
              <?php if (isset($status)): ?><input type="hidden" name="status" value="<?= e((string)$status) ?>"><?php endif; ?>
            </form>
          <?php endif; ?>

          <?php if ($showAttendanceHeaderNav): ?>
            <details class="att-topdrop" id="attTopNavDrop">
              <summary aria-label="<?= e($workforceMenuAriaLabel) ?>">
                <span style="display:inline-flex;opacity:.85;"><?= icon_svg('clock') ?></span>
                <span><?= e($workforceMenuLabel) ?></span>
                <span style="display:inline-flex;opacity:.65;"><?= icon_svg('chevdown') ?></span>
              </summary>
              <nav class="att-topdrop-panel" aria-label="<?= e($workforcePanelAriaLabel) ?>">
                <?php if ($canSeeAttendance): ?>
                  <a class="<?= $path === '/attendance' ? 'active' : '' ?>" href="<?= e(Response::url('/attendance')) ?>">
                    <?= icon_svg('clock') ?> Attendance Overview
                  </a>
                  <?php if ($role === 'admin'): ?>
                  <a class="<?= $path === '/attendance/logs' ? 'active' : '' ?>" href="<?= e(Response::url('/attendance/logs')) ?>">
                    <?= icon_svg('inbox') ?> Attendance Logs
                  </a>
                  <?php endif; ?>
                <?php endif; ?>

                <?php if ($canSeeOvertime): ?>
                  <a class="<?= e(nav_active('/attendance/overtime', $path)) ?>" href="<?= e(Response::url('/attendance/overtime')) ?>">
                    <?= icon_svg('clock') ?> <?= e($overtimeNavLabel) ?>
                  </a>
                <?php endif; ?>

                <?php if ($canSeeDayoff): ?>
                  <a class="<?= e(nav_active('/attendance/dayoff', $path)) ?>" href="<?= e(Response::url('/attendance/dayoff')) ?>">
                    <?= icon_svg('calendar') ?> <?= e($dayoffNavLabel) ?>
                  </a>
                <?php endif; ?>
                <?php if ($canSeeReliever): ?>
                  <a class="<?= e(nav_active('/attendance/reliever', $path)) ?>" href="<?= e(Response::url('/attendance/reliever')) ?>">
                    <?= icon_svg('users') ?> <?= e($relieverNavLabel) ?>
                  </a>
                <?php endif; ?>
              </nav>
            </details>
          <?php endif; ?>

          <div class="chip-menu">
            <button id="meBtn" class="chip-menu-btn" type="button" aria-expanded="false" aria-controls="meMenu" aria-haspopup="menu" aria-label="Open account menu" title="Open account menu">
              <span class="chip-menu-avatar"><?= e(strtoupper(substr($u['name'] ?? role_label($role), 0, 1))) ?></span>
              <span class="chip-menu-copy">
                <span class="chip-menu-role"><?= e(trim((string)($u['name'] ?? '')) !== '' ? (string)$u['name'] : role_label($role)) ?></span>
                <span class="chip-menu-hint">Settings &amp; Logout</span>
              </span>
              <span class="chip-menu-caret" aria-hidden="true"><?= icon_svg('chevdown') ?></span>
            </button>
            <div class="memenu" id="meMenu" role="menu" aria-label="User menu">
              <div class="memenu-title">
                <?= icon_svg('settings') ?>
                <span class="memenu-title-copy">
                  <strong><?= e($u['name'] ?? 'User') ?></strong>
                  <small>Account Preferences</small>
                </span>
              </div>

              <a class="menu-action" role="menuitem" href="<?= e(Response::url('/change-password')) ?>">
                <?= icon_svg('key') ?>
                <span>Change password</span>
              </a>

              <button class="theme-toggle" type="button" role="menuitem" data-theme-toggle>
                <span class="theme-toggle-text">
                  <?= icon_svg('moon') ?>
                  <span data-theme-label>Dark mode</span>
                </span>
                <span class="theme-state" data-theme-state>Off</span>
              </button>

              <div class="memenu-separator" aria-hidden="true"></div>

              <form method="post" action="<?= e(Response::url('/logout')) ?>" style="margin:0;">
                <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                <button type="submit" role="menuitem">
                  <?= icon_svg('logout') ?>
                  Logout
                </button>
              </form>
            </div>
          </div>
        </div>
      </header>

      <div class="content-inner">
        <?php if ($flashSuccess || $flashError): ?>
          <div class="app-flash-stack">
            <?php if ($flashSuccess): ?>
              <div class="app-flash app-flash-success" data-flash>
                <div>
                  <div class="app-flash-title">Success</div>
                  <div><?= e((string)$flashSuccess) ?></div>
                </div>
                <button type="button" class="app-flash-close" aria-label="Close">&times;</button>
              </div>
            <?php endif; ?>

            <?php if ($flashError): ?>
              <div class="app-flash app-flash-error" data-flash>
                <div>
                  <div class="app-flash-title">Error</div>
                  <div><?= e((string)$flashError) ?></div>
                </div>
                <button type="button" class="app-flash-close" aria-label="Close">&times;</button>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
<script>
(function(){
  const root = document.documentElement;
  const toggle = document.querySelector('[data-theme-toggle]');
  const label = document.querySelector('[data-theme-label]');
  const state = document.querySelector('[data-theme-state]');

  function currentTheme(){
    return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
  }

  function setTheme(theme){
    theme = theme === 'dark' ? 'dark' : 'light';
    root.setAttribute('data-theme', theme);

    try {
      localStorage.setItem('jdn_theme', theme);
    } catch (e) {}

    if (label) {
      label.textContent = theme === 'dark' ? 'Light mode' : 'Dark mode';
    }

    if (state) {
      state.textContent = theme === 'dark' ? 'On' : 'Off';
    }

    if (toggle) {
      toggle.setAttribute('aria-label', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
    }
  }

  setTheme(currentTheme());

  if (toggle) {
    toggle.addEventListener('click', function(e){
      e.preventDefault();
      e.stopPropagation();
      setTheme(currentTheme() === 'dark' ? 'light' : 'dark');
    });
  }
})();

(function(){
  const shell = document.getElementById('layoutShell');
  const sidebar = document.getElementById('appSidebar');
  const sidebarNav = sidebar ? sidebar.querySelector('.sb-nav') : null;
  const sidebarCollapseBtn = document.getElementById('sidebarCollapseBtn');
  const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
  const sidebarBackdrop = document.getElementById('sidebarBackdrop');
  const topbar = document.querySelector('.topbar');
  const desktopMedia = window.matchMedia('(min-width: 981px)');
  const desktopHoverMedia = window.matchMedia('(min-width: 981px) and (hover: hover)');
  const sidebarScrollKey = 'jdn_sidebar_scroll_top';
  let desktopHovering = false;
  let desktopFocusWithin = false;

  function usesDesktopHoverSidebar(){
    return desktopHoverMedia.matches;
  }

  function syncMobileSidebarOffset(){
    if (!sidebar) return;

    if (desktopMedia.matches || !topbar) {
      sidebar.style.removeProperty('--mobile-sidebar-offset');
      return;
    }

    const topbarHeight = Math.max(0, Math.ceil(topbar.getBoundingClientRect().height));
    if (topbarHeight > 0) {
      sidebar.style.setProperty('--mobile-sidebar-offset', topbarHeight + 'px');
    }
  }

  function applySidebarState(open){
    if(!shell || !sidebar) return;

    shell.classList.toggle('sidebar-open', open);
    sidebar.classList.toggle('is-open', open);

    if(sidebarCollapseBtn){
      sidebarCollapseBtn.setAttribute('aria-label', open ? 'Collapse sidebar' : 'Expand sidebar');
      sidebarCollapseBtn.setAttribute('aria-pressed', open ? 'true' : 'false');
    }

    if(sidebarToggleBtn){
      sidebarToggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      sidebarToggleBtn.setAttribute('aria-label', open ? 'Close sidebar' : 'Open sidebar');
    }
  }

  function syncDesktopHoverSidebar(){
    if (!desktopMedia.matches || !usesDesktopHoverSidebar()) {
      return;
    }

    applySidebarState(desktopHovering || desktopFocusWithin);
  }

  function getSavedDesktopState(){
    try {
      const saved = localStorage.getItem('jdn_sidebar_open');
      if (saved === null) return false;
      return saved === '1';
    } catch (e) {
      return false;
    }
  }

  function saveDesktopState(open){
    try {
      localStorage.setItem('jdn_sidebar_open', open ? '1' : '0');
    } catch (e) {}
  }

  function getSavedSidebarScroll(){
    if (!sidebarNav) return 0;

    try {
      const saved = sessionStorage.getItem(sidebarScrollKey);
      const parsed = Number(saved);
      return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
    } catch (e) {
      return 0;
    }
  }

  function saveSidebarScroll(){
    if (!sidebarNav) return;

    try {
      sessionStorage.setItem(sidebarScrollKey, String(Math.max(0, sidebarNav.scrollTop)));
    } catch (e) {}
  }

  function restoreSidebarScroll(){
    if (!sidebarNav) return;

    if (!desktopMedia.matches) {
      sidebarNav.scrollTop = 0;
      return;
    }

    const savedScroll = getSavedSidebarScroll();
    if (savedScroll <= 0) return;

    window.requestAnimationFrame(function(){
      sidebarNav.scrollTop = savedScroll;
    });
  }

  function initSidebar(){
    desktopHovering = false;
    desktopFocusWithin = false;
    syncMobileSidebarOffset();

    if (usesDesktopHoverSidebar()) {
      syncDesktopHoverSidebar();
    } else if (desktopMedia.matches) {
      applySidebarState(getSavedDesktopState());
    } else {
      applySidebarState(false);
    }

    restoreSidebarScroll();
    window.requestAnimationFrame(syncMobileSidebarOffset);
  }

  function toggleSidebar(forceOpen = null){
    if (!sidebar) return;

    if (usesDesktopHoverSidebar()) {
      desktopHovering = false;
      desktopFocusWithin = false;
      applySidebarState(typeof forceOpen === 'boolean' ? forceOpen : false);
      return;
    }

    const open = typeof forceOpen === 'boolean'
      ? forceOpen
      : !sidebar.classList.contains('is-open');

    applySidebarState(open);

    if (!desktopMedia.matches && open && sidebarNav) {
      sidebarNav.scrollTop = 0;
    }

    if (desktopMedia.matches) {
      saveDesktopState(open);
    }
  }

  if (sidebarCollapseBtn) {
    sidebarCollapseBtn.addEventListener('click', function(){
      toggleSidebar();
    });
  }

  if (sidebarToggleBtn) {
    sidebarToggleBtn.addEventListener('click', function(){
      toggleSidebar();
    });
  }

  if (sidebarBackdrop) {
    sidebarBackdrop.addEventListener('click', function(){
      toggleSidebar(false);
    });
  }

  if (sidebarNav) {
    sidebarNav.addEventListener('scroll', saveSidebarScroll, { passive: true });
  }

  if (sidebar) {
    sidebar.addEventListener('mouseenter', function(){
      if (!usesDesktopHoverSidebar()) {
        return;
      }

      desktopHovering = true;
      syncDesktopHoverSidebar();
    });

    sidebar.addEventListener('mouseleave', function(){
      if (!usesDesktopHoverSidebar()) {
        return;
      }

      desktopHovering = false;
      syncDesktopHoverSidebar();
    });

    sidebar.addEventListener('focusin', function(){
      if (!usesDesktopHoverSidebar()) {
        return;
      }

      desktopFocusWithin = true;
      syncDesktopHoverSidebar();
    });

    sidebar.addEventListener('focusout', function(){
      if (!usesDesktopHoverSidebar()) {
        return;
      }

      window.requestAnimationFrame(function(){
        desktopFocusWithin = !!(sidebar && sidebar.contains(document.activeElement));
        syncDesktopHoverSidebar();
      });
    });

    sidebar.addEventListener('click', function(e){
      if (e.target.closest('a.navitem')) {
        saveSidebarScroll();
      }

      if (!desktopMedia.matches && e.target.closest('a.navitem')) {
        toggleSidebar(false);
      }
    });
  }

  window.addEventListener('beforeunload', saveSidebarScroll);

  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && sidebar.classList.contains('is-open')) {
      if (usesDesktopHoverSidebar()) {
        desktopHovering = false;
        desktopFocusWithin = false;
      }

      toggleSidebar(false);
    }
  });

  if (desktopMedia.addEventListener) {
    desktopMedia.addEventListener('change', initSidebar);
  } else if (desktopMedia.addListener) {
    desktopMedia.addListener(initSidebar);
  }

  if (desktopHoverMedia.addEventListener) {
    desktopHoverMedia.addEventListener('change', initSidebar);
  } else if (desktopHoverMedia.addListener) {
    desktopHoverMedia.addListener(initSidebar);
  }

  window.addEventListener('resize', syncMobileSidebarOffset, { passive: true });
  window.addEventListener('orientationchange', syncMobileSidebarOffset, { passive: true });

  if (topbar && typeof ResizeObserver === 'function') {
    const topbarResizeObserver = new ResizeObserver(syncMobileSidebarOffset);
    topbarResizeObserver.observe(topbar);
  }

  initSidebar();
})();

(function(){
  const meBtn = document.getElementById('meBtn');
  const meMenu = document.getElementById('meMenu');

  function closeMenu(){
    if(!meMenu) return;
    meMenu.classList.remove('open');
    meBtn && meBtn.setAttribute('aria-expanded','false');
  }

  if(meBtn && meMenu){
    meBtn.addEventListener('click', function(e){
      e.stopPropagation();
      const open = meMenu.classList.toggle('open');
      meBtn.setAttribute('aria-expanded', open ? 'true':'false');
    });

    document.addEventListener('click', function(e){
      if(!meMenu.contains(e.target) && !meBtn.contains(e.target)) closeMenu();
    });
  }
})();

(function(){
  const attDrop = document.getElementById('attTopNavDrop');
  if(!attDrop) return;
  document.addEventListener('click', function(e){
    if(!attDrop.contains(e.target)) attDrop.removeAttribute('open');
  });
  attDrop.querySelectorAll('a').forEach(function(a){
    a.addEventListener('click', function(){ attDrop.removeAttribute('open'); });
  });
})();

(function(){
  function dismissFlash(box){
    if (!box || !box.isConnected) return;
    box.classList.add('is-removing');
    window.setTimeout(function(){
      if (box.isConnected) box.remove();
    }, 240);
  }

  document.querySelectorAll('[data-flash]').forEach(function(box){
    let remaining = 3000;
    let startedAt = 0;
    let timer = null;

    function clearTimer(){
      if (timer) {
        window.clearTimeout(timer);
        timer = null;
      }
    }

    function startTimer(){
      clearTimer();
      startedAt = Date.now();
      timer = window.setTimeout(function(){
        dismissFlash(box);
      }, remaining);
    }

    box.addEventListener('mouseenter', function(){
      clearTimer();
      remaining = Math.max(0, remaining - (Date.now() - startedAt));
    });

    box.addEventListener('mouseleave', function(){
      if (remaining <= 0) {
        dismissFlash(box);
        return;
      }
      startTimer();
    });

    const close = box.querySelector('.app-flash-close');
    if (close) {
      close.addEventListener('click', function(){
        clearTimer();
        dismissFlash(box);
      });
    }

    startTimer();
  });
})();

(function(){
  function initInboxLive(){
    const badge = document.querySelector('[data-inbox-badge]');
    const inboxPage = document.getElementById('inbox-page');
    if (!badge && !inboxPage) return;

    const requestPath = <?= json_encode(Response::requestPath()) ?>;
    const currentView = inboxPage ? (inboxPage.getAttribute('data-current-view') || 'active') : 'active';
    const includeList = inboxPage ? '1' : '0';
    const liveUrl = <?= json_encode(Response::url('/inbox/live')) ?>;
    const streamUrl = <?= json_encode(Response::url('/inbox/stream')) ?>;

    let lastPayload = null;
    let hasFirstPayload = false;
    let lastLatestActiveId = 0;
    let pollTimerId = 0;
    let pollLoading = false;
    let fallbackTimerId = 0;

    function setBadge(unread){
      if (!badge) return;
      badge.textContent = String(unread);
      badge.hidden = unread <= 0;
    }

    function noticeStack(){
      let stack = document.getElementById('liveNoticeStack');
      if (!stack) {
        stack = document.createElement('div');
        stack.id = 'liveNoticeStack';
        stack.className = 'live-notice-stack';
        document.body.appendChild(stack);
      }

      return stack;
    }

    function showLiveNotice(notification){
      if (!notification || requestPath === '/inbox') return;

      const stack = noticeStack();
      const card = document.createElement('div');
      card.className = 'app-flash app-flash-info';
      card.setAttribute('data-live-notice', '1');

      const body = document.createElement('div');
      const kicker = document.createElement('div');
      kicker.className = 'app-flash-title';
      kicker.textContent = 'New Notification';

      const title = document.createElement('div');
      title.textContent = notification.title || 'You have a new inbox update.';
      body.appendChild(kicker);
      body.appendChild(title);

      if (notification.message) {
        const message = document.createElement('div');
        message.style.marginTop = '4px';
        message.style.fontSize = '13px';
        message.style.lineHeight = '1.45';
        message.textContent = notification.message;
        body.appendChild(message);
      }

      if (notification.link_url) {
        const link = document.createElement('a');
        link.href = notification.link_url;
        link.textContent = 'Open';
        link.style.display = 'inline-flex';
        link.style.marginTop = '10px';
        link.style.fontWeight = '700';
        link.style.color = 'inherit';
        body.appendChild(link);
      }

      const close = document.createElement('button');
      close.type = 'button';
      close.className = 'app-flash-close';
      close.setAttribute('aria-label', 'Close');
      close.innerHTML = '&times;';
      close.addEventListener('click', function(){
        card.remove();
      });

      card.appendChild(body);
      card.appendChild(close);
      stack.appendChild(card);

      window.setTimeout(function(){
        if (card.isConnected) {
          card.remove();
        }
      }, 7000);
    }

    function maybeAnnounce(payload){
      const meta = payload && payload.meta ? payload.meta : {};
      const latest = meta.latest_active || null;
      const latestId = Number(meta.latest_active_id || (latest && latest.id) || 0);

      if (!hasFirstPayload) {
        hasFirstPayload = true;
        lastLatestActiveId = latestId;
        return;
      }

      if (latestId <= 0) {
        return;
      }

      if (latestId > lastLatestActiveId) {
        lastLatestActiveId = latestId;
        showLiveNotice(latest);
        return;
      }

      if (latestId < lastLatestActiveId) {
        lastLatestActiveId = latestId;
      }
    }

    function applyPayload(payload){
      if (!payload || typeof payload !== 'object') return;

      lastPayload = payload;

      const unread = Number((payload.counts && payload.counts.unread) || 0);
      setBadge(unread);
      maybeAnnounce(payload);

      window.dispatchEvent(new CustomEvent('jdn:inbox-live', {
        detail: payload
      }));
    }

    function buildQuery(){
      return '?view=' + encodeURIComponent(currentView) + '&include_list=' + encodeURIComponent(includeList);
    }

    function schedulePoll(delay){
      window.clearTimeout(pollTimerId);
      pollTimerId = window.setTimeout(runPoll, delay);
    }

    function runPoll(){
      if (!window.fetch) return;

      if (pollLoading || document.hidden) {
        schedulePoll(15000);
        return;
      }

      pollLoading = true;

      fetch(liveUrl + buildQuery(), {
        method: 'GET',
        cache: 'no-store',
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
        .then(function(response){
          if (!response.ok) {
            throw new Error('Inbox poll failed');
          }

          return response.json();
        })
        .then(function(payload){
          applyPayload(payload);
        })
        .catch(function(){})
        .finally(function(){
          pollLoading = false;
          schedulePoll(15000);
        });
    }

    function startPolling(immediate){
      window.clearTimeout(fallbackTimerId);
      schedulePoll(immediate ? 0 : 15000);
    }

    function connectStream(){
      startPolling(true);
    }

    document.addEventListener('visibilitychange', function(){
      if (!document.hidden && pollTimerId) {
        schedulePoll(0);
      }
    });

    window.JDNInboxLive = {
      getLastPayload: function(){
        return lastPayload;
      }
    };

    connectStream();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initInboxLive, { once: true });
    return;
  }

  initInboxLive();
})();
</script>
