<?php
use App\Core\Auth;
use App\Core\CSRF;
use App\Core\Response;

$u = Auth::user();

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$isAuthPage = strpos($path, '/login') !== false || strpos($path, '/auth') !== false;

if ($isAuthPage) {
  return;
}

function nav_active(string $p, string $path): string {
  if ($p === '/') return $path === '/' ? 'active' : '';
  return str_starts_with($path, $p) ? 'active' : '';
}

function icon_svg(string $name): string {
  $common = 'width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
  switch ($name) {
    case 'home': return "<svg $common><path d='M3 10.5 12 3l9 7.5V21a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1V10.5Z'/></svg>";
    case 'users': return "<svg $common><path d='M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2'/><circle cx='9' cy='7' r='4'/><path d='M23 21v-2a4 4 0 0 0-3-3.87'/><path d='M16 3.13a4 4 0 0 1 0 7.75'/></svg>";
    case 'building': return "<svg $common><path d='M3 21h18'/><path d='M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16'/><path d='M10 7h4'/><path d='M10 11h4'/><path d='M10 15h4'/></svg>";
    case 'briefcase': return "<svg $common><path d='M10 6V5a2 2 0 0 1 2-2h0a2 2 0 0 1 2 2v1'/><path d='M3 8h18v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8Z'/><path d='M3 13h18'/></svg>";
    case 'calendar': return "<svg $common><path d='M8 2v4'/><path d='M16 2v4'/><path d='M3 9h18'/><path d='M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z'/></svg>";
    case 'clock': return "<svg $common><circle cx='12' cy='12' r='10'/><path d='M12 6v6l4 2'/></svg>";
    case 'money': return "<svg $common><path d='M3 7h18v10H3V7Z'/><path d='M7 7V5h10v2'/><circle cx='12' cy='12' r='2'/></svg>";
    case 'shield': return "<svg $common><path d='M12 2 20 6v6c0 5-3.5 9.5-8 10-4.5-.5-8-5-8-10V6l8-4Z'/></svg>";
    case 'logout': return "<svg $common><path d='M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4'/><path d='M16 17l5-5-5-5'/><path d='M21 12H9'/></svg>";
    case 'chevdown': return "<svg $common><path d='M6 9l6 6 6-6'/></svg>";
    case 'menu': return "<svg $common><path d='M4 7h16'/><path d='M4 12h16'/><path d='M4 17h16'/></svg>";
    default: return '';
  }
}

function role_label(string $role): string {
  return match ($role) {
    'admin' => 'Admin',
    'operator' => 'Operator',
    'employee' => 'Employee',
    'finance' => 'Finance',
    'agency' => 'Agency',
    'bu_head' => 'BU Head',
    'treasury' => 'Treasury',
    default => ucfirst(str_replace('_', ' ', $role)),
  };
}

$role  = $u['role'] ?? 'user';
$title = $title ?? 'Dashboard';

$att_open = str_starts_with($path, '/attendance');
$emp_open = str_starts_with($path, '/employee');

$canManageEmployees = in_array($role, ['admin','agency'], true);
$canSeeBuildings = $role === 'admin';
$canSeeAgencies = $role === 'admin';
$canSeeHolidays = in_array($role, ['admin','operator'], true);
$canSeeLeaves = in_array($role, ['admin','agency'], true);
$canSeeAttendance = in_array($role, ['admin','operator','agency','bu_head'], true);
$canSeePayroll = in_array($role, ['admin','operator','agency','finance','bu_head','treasury'], true);

$flashSuccess = function_exists('flash_get') ? flash_get('success') : null;
$flashError = function_exists('flash_get') ? flash_get('error') : null;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="<?= e(Response::url('/assets/style.css')) ?>">
  <title><?= e($title) ?></title>

  <style>
    :root{
      --top-h: 68px;
      --sb-w: 78px;
      --sb-w-open: 246px;
      --sb-bg: var(--international-klein-blue);
      --sb-border: rgba(255,255,255,.14);
      --sb-text: rgba(255,255,255,.94);
      --sb-muted: rgba(255,255,255,.72);
      --accent: var(--international-klein-blue);
      --shell-bg: #f3f4f6;
      --surface: #ffffff;
      --surface-soft: rgba(255,255,255,.88);
      --surface-border: rgba(15,23,42,.08);
      --surface-shadow: 0 12px 28px rgba(15,23,42,.06);
    }

    html, body{
      min-height:100%;
      background: var(--shell-bg);
    }

    body{
      margin:0;
      background:
        radial-gradient(circle at top right, rgba(59,130,246,.06), transparent 28%),
        linear-gradient(180deg, #f6f7fb 0%, #f3f4f6 100%);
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
      height:100vh;
      width:var(--sb-w);
      background:var(--sb-bg);
      border-right:1px solid var(--sb-border);
      display:flex;
      flex-direction:column;
      z-index:70;
      overflow:hidden;
      transition: width .18s ease, transform .18s ease, box-shadow .18s ease;
      box-shadow: 0 16px 40px rgba(15,23,42,.10);
    }

    .sb.is-open{
      width:var(--sb-w-open);
      box-shadow: 0 20px 60px rgba(15,23,42,.16);
    }

    .content{
      margin-left: var(--sb-w);
      padding: calc(var(--top-h) + 34px) 22px 28px;
      min-width:0;
      transition: margin-left .18s ease, padding .18s ease;
    }

    .layout-shell.sidebar-open .content{
      margin-left: var(--sb-w-open);
    }

    .content-inner{
      max-width: 1480px;
      margin: 0 auto;
    }

    .app-flash-stack{
      display:grid;
      gap:10px;
      margin-bottom:14px;
    }

    .app-flash{
      border-radius:16px;
      border:1px solid;
      padding:14px 16px;
      box-shadow: 0 10px 24px rgba(15,23,42,.05);
      display:flex;
      align-items:flex-start;
      justify-content:space-between;
      gap:12px;
    }

    .app-flash-success{
      background:#ecfdf5;
      border-color:#86efac;
      color:#166534;
    }

    .app-flash-error{
      background:#fef2f2;
      border-color:#fca5a5;
      color:#991b1b;
    }

    .app-flash-title{
      font-weight:800;
      margin-bottom:4px;
    }

    .app-flash-close{
      border:0;
      background:transparent;
      color:inherit;
      font-size:18px;
      line-height:1;
      cursor:pointer;
      padding:0;
      opacity:.8;
    }

    .app-flash-close:hover{
      opacity:1;
    }

    .sb-head{
      display:flex;
      align-items:center;
      gap:10px;
      padding:14px 14px 12px;
      border-bottom:1px solid var(--sb-border);
      min-height:var(--top-h);
    }

    .brand{
      display:flex;
      align-items:center;
      gap:10px;
      text-decoration:none;
      color:var(--sb-text);
      min-width:0;
      flex:1;
    }

    .brand img{
      width:38px;
      height:38px;
      object-fit:contain;
      border-radius:12px;
      background: rgba(255,255,255,.10);
      padding:6px;
      flex:0 0 auto;
    }

    .brand .bt{
      display:flex;
      flex-direction:column;
      line-height:1.05;
      min-width:0;
      opacity:0;
      transform: translateX(-8px);
      transition: .18s ease;
      pointer-events:none;
    }

    .sb.is-open .brand .bt{
      opacity:1;
      transform:none;
      pointer-events:auto;
    }

    .brand .bt strong{
      font-size:12px;
      letter-spacing:.4px;
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
    }

    .brand .bt span{
      font-size:11px;
      color:var(--sb-muted);
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
    }

    .sb-nav{
      padding: 10px 10px 14px;
      overflow:auto;
    }

    .navgrp-title{
      font-size:11px;
      letter-spacing:.14em;
      text-transform:uppercase;
      color:var(--sb-muted);
      padding:12px 10px 6px;
      opacity:0;
      transform: translateX(-8px);
      transition: .18s ease;
    }

    .sb.is-open .navgrp-title{
      opacity:1;
      transform:none;
    }

    .navitem{
      display:flex;
      align-items:center;
      gap:10px;
      height: 40px;
      padding: 0 10px;
      border-radius: 12px;
      color:var(--sb-text);
      text-decoration:none;
      border:1px solid transparent;
      background:transparent;
      user-select:none;
      position:relative;
      outline:none;
      transition: background .15s ease, border-color .15s ease, transform .08s ease;
    }

    .navitem:hover{
      background: rgba(255,255,255,.10);
      border-color: rgba(255,255,255,.16);
    }

    .navitem:active{
      transform: translateY(1px);
    }

    .navitem.active{
      background: rgba(255,255,255,.16);
      border-color: rgba(255,255,255,.22);
    }

    .navitem .ico{
      width:20px;
      height:20px;
      display:grid;
      place-items:center;
      color: currentColor;
      flex:0 0 auto;
    }

    .navitem .lbl{
      font-weight:800;
      font-size:13px;
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
      letter-spacing:.2px;
      opacity:0;
      transform: translateX(-8px);
      transition: .18s ease;
      pointer-events:none;
    }

    .sb.is-open .navitem .lbl{
      opacity:1;
      transform:none;
      pointer-events:auto;
    }

    .tip{
      position:absolute;
      left: calc(100% + 10px);
      top:50%;
      transform: translateY(-50%);
      background:#0f172a;
      color:#fff;
      font-size:12px;
      padding:8px 10px;
      border-radius:10px;
      white-space:nowrap;
      opacity:0;
      pointer-events:none;
      transition: .14s ease;
      box-shadow: 0 14px 30px rgba(0,0,0,.18);
      z-index:999;
    }

    .sb:not(.is-open) .navitem:hover .tip{
      opacity:1;
    }

    .navdrop{
      margin-top: 2px;
    }

    .navdrop-toggle{
      width:100%;
      border:0;
      cursor:pointer;
      text-align:left;
      background:transparent;
    }

    .navcaret{
      margin-left:auto;
      width:18px;
      height:18px;
      display:grid;
      place-items:center;
      opacity:0;
      transform: translateX(-8px);
      transition: .18s ease;
      pointer-events:none;
    }

    .sb.is-open .navcaret{
      opacity:1;
      transform:none;
      pointer-events:auto;
    }

    .navdrop.open .navcaret{
      transform: rotate(180deg);
    }

    .navsub{
      margin: 6px 0 10px 12px;
      padding-left: 12px;
      border-left: 1px solid rgba(255,255,255,.14);
      display:none;
    }

    .navdrop.open .navsub{
      display:block;
    }

    .navsub .navitem{
      height: 36px;
      border-radius: 12px;
      padding-left: 10px;
    }

    .sb-foot{
      padding: 12px 12px 14px;
      border-top:1px solid var(--sb-border);
      margin-top:auto;
    }

    .me{
      display:flex;
      align-items:center;
      gap:10px;
      padding:8px 8px;
      border-radius:12px;
      color:var(--sb-text);
      background: rgba(255,255,255,.08);
      border: 1px solid rgba(255,255,255,.12);
      position:relative;
    }

    .avatar{
      width:36px;
      height:36px;
      border-radius:12px;
      background: rgba(255,255,255,.16);
      display:grid;
      place-items:center;
      font-weight:900;
      flex:0 0 auto;
    }

    .me .meta{
      min-width:0;
      opacity:0;
      transform: translateX(-8px);
      transition: .18s ease;
      pointer-events:none;
    }

    .sb.is-open .me .meta{
      opacity:1;
      transform:none;
      pointer-events:auto;
    }

    .me .meta strong{
      display:block;
      font-size:12px;
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
    }

    .me .meta span{
      display:block;
      font-size:11px;
      color:var(--sb-muted);
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
    }

    .memenu{
      position:absolute;
      left: 12px;
      right: 12px;
      bottom: 68px;
      background: rgba(255,255,255,.98);
      border: 1px solid rgba(15,23,42,.10);
      border-radius: 14px;
      padding: 8px;
      box-shadow: 0 18px 50px rgba(15,23,42,.14);
      display:none;
    }

    .memenu.open{
      display:block;
    }

    .memenu a{
      display:flex;
      align-items:center;
      gap:10px;
      padding:10px 10px;
      border-radius: 12px;
      text-decoration:none;
      color:#0f172a;
      font-weight:700;
      font-size:13px;
    }

    .memenu a:hover{
      background:#f1f5f9;
    }

    .memenu button{
      width:100%;
      display:flex;
      align-items:center;
      gap:10px;
      padding:10px 10px;
      border-radius: 12px;
      text-decoration:none;
      color:#0f172a;
      font-weight:700;
      font-size:13px;
      background:transparent;
      border:0;
      cursor:pointer;
    }

    .memenu button:hover{
      background:#f1f5f9;
    }

    .topbar{
      position:fixed;
      top: 14px;
      left: calc(var(--sb-w) + 18px);
      right: 22px;
      height: var(--top-h);
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:12px;
      background: var(--surface-soft);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      border:1px solid var(--surface-border);
      border-radius: 20px;
      padding: 10px 14px;
      box-shadow: var(--surface-shadow);
      z-index: 60;
      transition: left .18s ease;
    }

    .layout-shell.sidebar-open .topbar{
      left: calc(var(--sb-w-open) + 18px);
    }

    .topbar-left{
      display:flex;
      align-items:center;
      gap:10px;
      min-width:0;
      flex:1;
    }

    .toggle-btn{
      width:40px;
      height:40px;
      border-radius:12px;
      border:1px solid rgba(15,23,42,.08);
      background:#fff;
      color:#0f172a;
      display:grid;
      place-items:center;
      cursor:pointer;
      box-shadow: 0 6px 16px rgba(15,23,42,.05);
      transition: transform .08s ease, background .15s ease;
    }

    .toggle-btn:hover{
      background:#f8fafc;
    }

    .toggle-btn:active{
      transform:translateY(1px);
    }

    .ptitle{
      display:flex;
      align-items:center;
      gap:10px;
      min-width:0;
    }

    .ptitle h1{
      font-size:18px;
      margin:0;
      line-height:1.1;
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
      color:#0f172a;
    }

    .chip{
      padding: 8px 12px;
      border-radius: 999px;
      border: 1px solid rgba(0,47,170,.14);
      background: rgba(0,47,170,.08);
      color: var(--accent);
      font-weight:900;
      font-size:12px;
      white-space:nowrap;
      box-shadow: inset 0 1px 0 rgba(255,255,255,.7);
    }

    .page-section{
      display:grid;
      gap:14px;
    }

    .content .card{
      border-radius: 18px;
      border: 1px solid rgba(15,23,42,.06);
      box-shadow: 0 8px 22px rgba(15,23,42,.04);
    }

    @media (max-width: 980px){
      .sb{
        transform: translateX(-100%);
        width: var(--sb-w-open);
      }

      .sb.is-open{
        transform: translateX(0);
      }

      .content{
        margin-left: 0;
        padding: calc(var(--top-h) + 28px) 14px 20px;
      }

      .layout-shell.sidebar-open .content{
        margin-left: 0;
      }

      .topbar{
        left: 14px;
        right: 14px;
      }

      .layout-shell.sidebar-open .topbar{
        left: 14px;
      }
    }

    @media (max-width: 640px){
      .topbar{
        height:auto;
        min-height: var(--top-h);
        padding: 12px;
      }

      .chip{
        font-size:11px;
        padding: 7px 10px;
      }

      .ptitle h1{
        font-size:16px;
      }

      .content{
        padding: calc(var(--top-h) + 24px) 12px 18px;
      }
    }
  </style>
</head>

<body>
  <div class="layout-shell" id="layoutShell">
    <aside class="sb" id="appSidebar" aria-label="Sidebar">
      <div class="sb-head">
        <a class="brand" href="<?= e(Response::url('/')) ?>" title="Dashboard">
          <img src="<?= e(Response::url('/assets/images/logo.png')) ?>" alt="JDN">
          <span class="bt">
            <strong>JDN PAYROLL</strong>
            <span><?= e(role_label($role)) ?></span>
          </span>
        </a>
      </div>

      <nav class="sb-nav" aria-label="Navigation">
        <div class="navgrp-title">Main</div>
        <a class="navitem <?= nav_active('/', $path) ?>" href="<?= e(Response::url('/')) ?>">
          <span class="ico"><?= icon_svg('home') ?></span>
          <span class="lbl">Dashboard</span>
          <span class="tip">Dashboard</span>
        </a>

        <?php if ($role === 'employee'): ?>
          <div class="navdrop <?= $emp_open ? 'open' : '' ?>" data-navdrop="employee">
            <button type="button" class="navitem navdrop-toggle <?= $emp_open ? 'active' : '' ?>"
                    aria-expanded="<?= $emp_open ? 'true' : 'false' ?>" aria-controls="navsub-employee">
              <span class="ico"><?= icon_svg('users') ?></span>
              <span class="lbl">Employee Portal</span>
              <span class="tip">Employee Portal</span>
              <span class="navcaret"><?= icon_svg('chevdown') ?></span>
            </button>

            <div class="navsub" id="navsub-employee">
              <a class="navitem <?= $path === '/employee' ? 'active' : '' ?>" href="<?= e(Response::url('/employee')) ?>">
                <span class="ico"><?= icon_svg('home') ?></span>
                <span class="lbl">Dashboard</span>
                <span class="tip">Employee Dashboard</span>
              </a>
              <a class="navitem <?= nav_active('/employee/schedule', $path) ?>" href="<?= e(Response::url('/employee/schedule')) ?>">
                <span class="ico"><?= icon_svg('calendar') ?></span>
                <span class="lbl">My Schedule</span>
                <span class="tip">My Schedule</span>
              </a>
              <a class="navitem <?= nav_active('/employee/attendance', $path) ?>" href="<?= e(Response::url('/employee/attendance')) ?>">
                <span class="ico"><?= icon_svg('clock') ?></span>
                <span class="lbl">My Attendance</span>
                <span class="tip">My Attendance</span>
              </a>
              <a class="navitem <?= nav_active('/employee/leaves', $path) ?>" href="<?= e(Response::url('/employee/leaves')) ?>">
                <span class="ico"><?= icon_svg('calendar') ?></span>
                <span class="lbl">My Leaves</span>
                <span class="tip">My Leaves</span>
              </a>
              <a class="navitem <?= nav_active('/employee/overtime', $path) ?>" href="<?= e(Response::url('/employee/overtime')) ?>">
                <span class="ico"><?= icon_svg('money') ?></span>
                <span class="lbl">My Overtime</span>
                <span class="tip">My Overtime</span>
              </a>
              <a class="navitem <?= nav_active('/employee/dayoff', $path) ?>" href="<?= e(Response::url('/employee/dayoff')) ?>">
                <span class="ico"><?= icon_svg('calendar') ?></span>
                <span class="lbl">Change Day-Off</span>
                <span class="tip">Change Day-Off</span>
              </a>
              <a class="navitem <?= nav_active('/employee/reliever', $path) ?>" href="<?= e(Response::url('/employee/reliever')) ?>">
                <span class="ico"><?= icon_svg('users') ?></span>
                <span class="lbl">Reliever Posting</span>
                <span class="tip">Reliever Posting</span>
              </a>
              <a class="navitem <?= nav_active('/employee/payslips', $path) ?>" href="<?= e(Response::url('/employee/payslips')) ?>">
                <span class="ico"><?= icon_svg('money') ?></span>
                <span class="lbl">My Payslips</span>
                <span class="tip">My Payslips</span>
              </a>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($canManageEmployees || $canSeeBuildings || $canSeeAgencies || $canSeeHolidays || $canSeeLeaves || $canSeeAttendance || $canSeePayroll): ?>
          <div class="navgrp-title">Management</div>

          <?php if ($canManageEmployees): ?>
            <a class="navitem <?= nav_active('/employees', $path) ?>" href="<?= e(Response::url('/employees')) ?>">
              <span class="ico"><?= icon_svg('users') ?></span>
              <span class="lbl">Employees</span>
              <span class="tip">Employees</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeeBuildings): ?>
            <a class="navitem <?= nav_active('/buildings', $path) ?>" href="<?= e(Response::url('/buildings')) ?>">
              <span class="ico"><?= icon_svg('building') ?></span>
              <span class="lbl">Buildings</span>
              <span class="tip">Buildings</span>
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

          <?php if ($canSeeLeaves): ?>
            <a class="navitem <?= nav_active('/leaves', $path) ?>" href="<?= e(Response::url('/leaves')) ?>">
              <span class="ico"><?= icon_svg('calendar') ?></span>
              <span class="lbl">Leaves</span>
              <span class="tip">Leaves</span>
            </a>
          <?php endif; ?>

          <?php if ($canSeeAttendance): ?>
            <div class="navdrop <?= $att_open ? 'open' : '' ?>" data-navdrop="attendance">
              <button type="button" class="navitem navdrop-toggle <?= $att_open ? 'active' : '' ?>"
                      aria-expanded="<?= $att_open ? 'true' : 'false' ?>" aria-controls="navsub-attendance">
                <span class="ico"><?= icon_svg('clock') ?></span>
                <span class="lbl">Attendance</span>
                <span class="tip">Attendance</span>
                <span class="navcaret"><?= icon_svg('chevdown') ?></span>
              </button>

              <div class="navsub" id="navsub-attendance">
                <a class="navitem <?= $path === '/attendance' ? 'active' : '' ?>" href="<?= e(Response::url('/attendance')) ?>">
                  <span class="ico"><?= icon_svg('clock') ?></span>
                  <span class="lbl">Overview</span>
                  <span class="tip">Attendance Overview</span>
                </a>
                <a class="navitem <?= nav_active('/attendance/exceptions', $path) ?>" href="<?= e(Response::url('/attendance/exceptions')) ?>">
                  <span class="ico"><?= icon_svg('shield') ?></span>
                  <span class="lbl">Exceptions</span>
                  <span class="tip">Attendance Exceptions</span>
                </a>
                <a class="navitem <?= nav_active('/attendance/corrections', $path) ?>" href="<?= e(Response::url('/attendance/corrections')) ?>">
                  <span class="ico"><?= icon_svg('calendar') ?></span>
                  <span class="lbl">Corrections</span>
                  <span class="tip">Attendance Corrections</span>
                </a>
                <a class="navitem <?= nav_active('/attendance/overtime', $path) ?>" href="<?= e(Response::url('/attendance/overtime')) ?>">
                  <span class="ico"><?= icon_svg('money') ?></span>
                  <span class="lbl">OT Approval</span>
                  <span class="tip">Overtime Approval</span>
                </a>
                <a class="navitem <?= nav_active('/attendance/dayoff', $path) ?>" href="<?= e(Response::url('/attendance/dayoff')) ?>">
                  <span class="ico"><?= icon_svg('calendar') ?></span>
                  <span class="lbl">Day-Off Approval</span>
                  <span class="tip">Change Day-Off Approval</span>
                </a>
                <a class="navitem <?= nav_active('/attendance/reliever', $path) ?>" href="<?= e(Response::url('/attendance/reliever')) ?>">
                  <span class="ico"><?= icon_svg('users') ?></span>
                  <span class="lbl">Reliever Approval</span>
                  <span class="tip">Reliever Posting Approval</span>
                </a>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($canSeePayroll): ?>
            <a class="navitem <?= nav_active('/payroll', $path) ?>" href="<?= e(Response::url('/payroll')) ?>">
              <span class="ico"><?= icon_svg('money') ?></span>
              <span class="lbl">Payroll</span>
              <span class="tip">Payroll</span>
            </a>
          <?php endif; ?>
        <?php endif; ?>

        <?php if (function_exists('is_role') && is_role('admin')): ?>
          <div class="navgrp-title">Admin</div>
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
        <div class="me">
          <div class="avatar"><?= e(strtoupper(substr($u['name'] ?? 'U', 0, 1))) ?></div>
          <div class="meta">
            <strong><?= e($u['name'] ?? 'User') ?></strong>
            <span><?= e(role_label($role)) ?></span>
          </div>

          <button id="meBtn" type="button" aria-expanded="false" aria-controls="meMenu"
                  style="margin-left:auto;background:transparent;border:0;color:inherit;display:grid;place-items:center;width:34px;height:34px;border-radius:10px;cursor:pointer;">
            <?= icon_svg('chevdown') ?>
          </button>

          <div class="memenu" id="meMenu" role="menu" aria-label="User menu">
            <form method="post" action="<?= e(Response::url('/logout')) ?>" style="margin:0;">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <button type="submit">
                <?= icon_svg('logout') ?>
                Logout
              </button>
            </form>
          </div>
        </div>
      </div>
    </aside>

    <main class="content">
      <header class="topbar">
        <div class="topbar-left">
          <button id="sidebarToggle" class="toggle-btn" type="button" aria-label="Toggle sidebar" aria-expanded="false">
            <?= icon_svg('menu') ?>
          </button>

          <div class="ptitle">
            <h1><?= e($title) ?></h1>
          </div>
        </div>

        <span class="chip"><?= e(role_label($role)) ?></span>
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
  const shell = document.getElementById('layoutShell');
  const sidebar = document.getElementById('appSidebar');
  const sidebarToggle = document.getElementById('sidebarToggle');
  const desktopMedia = window.matchMedia('(min-width: 981px)');

  function applySidebarState(open){
    if(!shell || !sidebar) return;
    shell.classList.toggle('sidebar-open', open);
    sidebar.classList.toggle('is-open', open);
    if(sidebarToggle){
      sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
  }

  function getSavedDesktopState(){
    try {
      return localStorage.getItem('jdn_sidebar_open') === '1';
    } catch (e) {
      return false;
    }
  }

  function saveDesktopState(open){
    try {
      localStorage.setItem('jdn_sidebar_open', open ? '1' : '0');
    } catch (e) {}
  }

  function initSidebar(){
    if (desktopMedia.matches) {
      applySidebarState(getSavedDesktopState());
    } else {
      applySidebarState(false);
    }
  }

  if (sidebarToggle) {
    sidebarToggle.addEventListener('click', function(){
      const open = !sidebar.classList.contains('is-open');
      applySidebarState(open);
      if (desktopMedia.matches) {
        saveDesktopState(open);
      }
    });
  }

  if (desktopMedia.addEventListener) {
    desktopMedia.addEventListener('change', initSidebar);
  } else if (desktopMedia.addListener) {
    desktopMedia.addListener(initSidebar);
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
  const btns = document.querySelectorAll('.navdrop[data-navdrop] .navdrop-toggle');
  btns.forEach(btn => {
    btn.addEventListener('click', () => {
      const wrap = btn.closest('.navdrop');
      if(!wrap) return;
      const open = wrap.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });
})();

(function(){
  const closeButtons = document.querySelectorAll('.app-flash-close');
  closeButtons.forEach(btn => {
    btn.addEventListener('click', function(){
      const box = btn.closest('[data-flash]');
      if (box) {
        box.remove();
      }
    });
  });
})();
</script>