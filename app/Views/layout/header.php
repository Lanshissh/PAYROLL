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

$canManageEmployees = in_array($role, ['admin','agency','operator','finance','bu_head'], true);
$canSeeBuildings = $role === 'admin';
$canSeeAgencies = $role === 'admin';
$canSeeHolidays = in_array($role, ['admin','operator'], true);
$canSeeLeaves = in_array($role, ['admin','agency'], true);
$canSeeAttendance = in_array($role, ['admin','operator','agency','bu_head'], true);
$canSeePayroll = in_array($role, ['admin','operator','agency','finance','bu_head','treasury'], true);

$showManpowerForApproval = in_array($role, ['operator','finance','bu_head'], true);
$showAgencyManpowerTools = in_array($role, ['agency','admin'], true);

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
      --top-h: 72px;
      --sb-w: 96px;
      --sb-w-open: 290px;

      --sb-border: rgba(255,255,255,.16);
      --sb-text: rgba(255,255,255,.96);
      --sb-muted: rgba(255,255,255,.72);
      --sb-item-hover: rgba(255,255,255,.10);
      --sb-active-bg: rgba(255,255,255,.96);
      --sb-active-text: #0f172a;

      --accent: var(--international-klein-blue);
      --accent-strong: #0032c9;
      --accent-soft: rgba(0,47,170,.10);

      --shell-bg: #f3f6fb;
      --surface: #ffffff;
      --surface-soft: rgba(255,255,255,.84);
      --surface-border: rgba(15,23,42,.08);
      --surface-shadow: 0 16px 42px rgba(15,23,42,.08);
      --text-main: #0f172a;
      --text-muted: #64748b;
    }

    html, body{
      min-height:100%;
      background: var(--shell-bg);
    }

    body{
      margin:0;
      background:
        radial-gradient(circle at top right, rgba(0,47,170,.08), transparent 24%),
        linear-gradient(180deg, #f7fafe 0%, #eef4fb 100%);
      color: var(--text-main);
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
      background:
        linear-gradient(180deg, rgba(0,47,170,.88) 0%, rgba(0,35,130,.84) 100%);
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      border-right:1px solid rgba(255,255,255,.14);
      border-radius:0 26px 26px 0;
      display:flex;
      flex-direction:column;
      z-index:70;
      overflow:hidden;
      transition: width .22s ease, transform .22s ease, box-shadow .22s ease;
      box-shadow: 0 24px 60px rgba(2,6,23,.18);
    }

    .sb::before{
      content:"";
      position:absolute;
      inset:0;
      background:
        radial-gradient(circle at top left, rgba(255,255,255,.14), transparent 22%),
        linear-gradient(180deg, rgba(255,255,255,.05), rgba(255,255,255,0));
      pointer-events:none;
    }

    .sb.is-open{
      width:var(--sb-w-open);
    }

    .content{
      margin-left: calc(var(--sb-w) + 20px);
      padding: calc(var(--top-h) + 34px) 24px 28px;
      min-width:0;
      transition: margin-left .22s ease, padding .22s ease;
    }

    .layout-shell.sidebar-open .content{
      margin-left: calc(var(--sb-w-open) + 20px);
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
      border-radius:18px;
      border:1px solid;
      padding:14px 16px;
      box-shadow: 0 12px 26px rgba(15,23,42,.05);
      display:flex;
      align-items:flex-start;
      justify-content:space-between;
      gap:12px;
      background:#fff;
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
      position:relative;
      z-index:1;
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:12px;
      padding:18px 16px 12px;
      min-height:82px;
      flex:0 0 auto;
    }

    .brand{
      display:flex;
      align-items:center;
      gap:12px;
      text-decoration:none;
      color:var(--sb-text);
      min-width:0;
      flex:1;
    }

    .brand img{
      width:46px;
      height:46px;
      object-fit:contain;
      border-radius:16px;
      background: linear-gradient(180deg, #1aa1ff 0%, #0b65ff 100%);
      padding:8px;
      border:1px solid rgba(255,255,255,.12);
      flex:0 0 auto;
      box-shadow: 0 10px 22px rgba(0,47,170,.28);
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
      font-size:13px;
      letter-spacing:.04em;
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
      color:#fff;
    }

    .brand .bt span{
      margin-top:4px;
      font-size:11px;
      color:var(--sb-muted);
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
    }

    .collapse-btn{
      width:38px;
      height:38px;
      border-radius:12px;
      border:1px solid rgba(255,255,255,.12);
      background:#fff;
      color:#111827;
      display:grid;
      place-items:center;
      cursor:pointer;
      flex:0 0 auto;
      box-shadow: 0 8px 20px rgba(15,23,42,.16);
      transition: transform .08s ease, box-shadow .15s ease;
    }

    .collapse-btn:hover{
      box-shadow: 0 12px 24px rgba(15,23,42,.20);
    }

    .sb:not(.is-open) .collapse-btn{
      display:none;
    }

    .sb-nav{
      position:relative;
      z-index:1;
      padding: 4px 12px 10px;
      overflow:visible;
      flex:1 1 auto;
      display:flex;
      flex-direction:column;
      gap:2px;
    }

    .navgrp-title{
      font-size:10px;
      letter-spacing:.18em;
      text-transform:uppercase;
      color:var(--sb-muted);
      padding:10px 12px 6px;
      opacity:0;
      transform: translateX(-8px);
      transition: .18s ease;
      font-weight:800;
      flex:0 0 auto;
    }

    .sb.is-open .navgrp-title{
      opacity:1;
      transform:none;
    }

    .navitem{
      display:flex;
      align-items:center;
      gap:14px;
      min-height:44px;
      padding:10px 14px;
      border-radius:16px;
      color:var(--sb-text);
      text-decoration:none;
      border:1px solid transparent;
      background:transparent;
      user-select:none;
      position:relative;
      outline:none;
      transition: background .15s ease, border-color .15s ease, transform .08s ease, color .15s ease, box-shadow .15s ease;
      flex:0 0 auto;
    }

    .navitem:hover{
      background: var(--sb-item-hover);
    }

    .navitem:active{
      transform: translateY(1px);
    }

    .navitem.active{
      background: var(--sb-active-bg);
      color: var(--sb-active-text);
      border-color: rgba(255,255,255,.18);
      box-shadow: 0 10px 24px rgba(15,23,42,.14);
    }

    .navitem .ico{
      width:22px;
      height:22px;
      display:grid;
      place-items:center;
      color: currentColor;
      flex:0 0 auto;
    }

    .navitem .lbl{
      font-weight:700;
      font-size:13px;
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
      letter-spacing:.01em;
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
      display:none !important;
    }

    .navdrop{
      margin-top: 2px;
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
      width:18px;
      height:18px;
      display:grid;
      place-items:center;
      opacity:0;
      transform: translateX(-8px);
      transition: .18s ease;
      pointer-events:none;
      color:var(--sb-muted);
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
      margin: 4px 0 8px 18px;
      padding-left: 10px;
      border-left: 1px solid rgba(255,255,255,.14);
      display:none;
    }

    .navdrop.open .navsub{
      display:block;
    }

    .navsub .navitem{
      min-height:38px;
      border-radius:14px;
      padding:9px 12px;
    }

    .sb-foot{
      position:relative;
      z-index:1;
      padding: 10px 12px 14px;
      margin-top:auto;
      flex:0 0 auto;
    }

    .me{
      display:flex;
      align-items:center;
      gap:12px;
      padding:10px 12px;
      border-radius:18px;
      color:var(--sb-text);
      background: rgba(255,255,255,.06);
      border: 1px solid rgba(255,255,255,.12);
      position:relative;
    }

    .avatar{
      width:40px;
      height:40px;
      border-radius:14px;
      background: linear-gradient(135deg, #19a1ff, #0b65ff);
      display:grid;
      place-items:center;
      font-weight:900;
      color:#fff;
      flex:0 0 auto;
      box-shadow: 0 10px 22px rgba(0,47,170,.30);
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
      color:#fff;
    }

    .me .meta span{
      display:block;
      margin-top:3px;
      font-size:11px;
      color:var(--sb-muted);
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
    }

    .profile-toggle{
      margin-left:auto;
      width:34px;
      height:34px;
      border-radius:12px;
      border:1px solid transparent;
      background:transparent;
      color:inherit;
      display:grid;
      place-items:center;
      cursor:pointer;
      transition: background .15s ease, border-color .15s ease;
    }

    .profile-toggle:hover{
      background: rgba(255,255,255,.08);
      border-color: rgba(255,255,255,.08);
    }

    .memenu{
      position:absolute;
      left: 12px;
      right: 12px;
      bottom: 74px;
      background: #fff;
      border: 1px solid rgba(15,23,42,.10);
      border-radius: 16px;
      padding: 8px;
      box-shadow: 0 22px 50px rgba(15,23,42,.16);
      display:none;
    }

    .memenu.open{
      display:block;
    }

    .memenu button{
      width:100%;
      display:flex;
      align-items:center;
      gap:10px;
      padding:11px 12px;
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
      background:#f8fafc;
    }

    .topbar{
      position:fixed;
      top: 16px;
      left: calc(var(--sb-w) + 20px);
      right: 24px;
      min-height: var(--top-h);
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:14px;
      background: rgba(255,255,255,.78);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border:1px solid rgba(255,255,255,.62);
      border-radius: 22px;
      padding: 12px 14px;
      box-shadow: var(--surface-shadow);
      z-index: 60;
      transition: left .22s ease;
    }

    .layout-shell.sidebar-open .topbar{
      left: calc(var(--sb-w-open) + 20px);
    }

    .topbar-left{
      display:flex;
      align-items:center;
      gap:12px;
      min-width:0;
      flex:1;
    }

    .toggle-btn{
      width:42px;
      height:42px;
      border-radius:14px;
      border:1px solid rgba(15,23,42,.08);
      background:#fff;
      color:#0f172a;
      display:grid;
      place-items:center;
      cursor:pointer;
      box-shadow: 0 8px 18px rgba(15,23,42,.05);
      transition: transform .08s ease, background .15s ease, border-color .15s ease;
      flex:0 0 auto;
    }

    .toggle-btn:hover{
      background:#f8fafc;
      border-color:rgba(0,47,170,.18);
    }

    .toggle-btn:active{
      transform:translateY(1px);
    }

    .ptitle{
      display:flex;
      align-items:center;
      gap:12px;
      min-width:0;
    }

    .ptitle h1{
      font-size:20px;
      margin:0;
      line-height:1.1;
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
      color:#0f172a;
      font-weight:900;
      letter-spacing:-.02em;
    }

    .topbar-right{
      display:flex;
      align-items:center;
      gap:10px;
      flex:0 0 auto;
    }

    .chip{
      padding: 9px 14px;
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
      border-radius: 20px;
      border: 1px solid rgba(15,23,42,.06);
      box-shadow: 0 10px 24px rgba(15,23,42,.04);
    }

    @media (max-height: 820px){
      .navitem{
        min-height:40px;
        padding:8px 12px;
      }

      .navsub .navitem{
        min-height:34px;
        padding:7px 10px;
      }

      .sb-head{
        min-height:74px;
        padding:16px 14px 10px;
      }

      .sb-foot{
        padding:8px 12px 12px;
      }
    }

    @media (max-width: 980px){
      .sb{
        top:0;
        left:0;
        bottom:0;
        border-radius:0 28px 28px 0;
        transform: translateX(-100%);
        width: var(--sb-w-open);
      }

      .sb.is-open{
        transform: translateX(0);
      }

      .collapse-btn{
        display:none;
      }

      .content{
        margin-left: 0;
        padding: calc(var(--top-h) + 30px) 14px 20px;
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
        min-height: var(--top-h);
        padding: 12px;
      }

      .chip{
        font-size:11px;
        padding: 8px 11px;
      }

      .ptitle h1{
        font-size:17px;
      }

      .content{
        padding: calc(var(--top-h) + 26px) 12px 18px;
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

        <button id="sidebarCollapseBtn" class="collapse-btn" type="button" aria-label="Collapse sidebar">
          <?= icon_svg('chevdown') ?>
        </button>
      </div>

      <nav class="sb-nav" aria-label="Navigation">
        <div class="navgrp-title">Main</div>

        <a class="navitem <?= nav_active('/', $path) ?>" href="<?= e(Response::url('/')) ?>">
          <span class="ico"><?= icon_svg('home') ?></span>
          <span class="lbl">Dashboard</span>
          <span class="tip">Dashboard</span>
        </a>

        <?php if ($canManageEmployees || $canSeeBuildings || $canSeeAgencies || $canSeeHolidays || $canSeeLeaves || $canSeeAttendance || $canSeePayroll): ?>
          <div class="navgrp-title">Management</div>

          <?php if ($canManageEmployees): ?>
            <a class="navitem <?= nav_active('/employees', $path) || nav_active('/manpower', $path) ?>" href="<?= e(Response::url('/employees')) ?>">
              <span class="ico"><?= icon_svg('users') ?></span>
              <span class="lbl">
                <?php if ($showAgencyManpowerTools): ?>
                  Manpower & Schedule
                <?php elseif ($role === 'finance'): ?>
                  Manpower Rates
                <?php else: ?>
                  Manpower Approval
                <?php endif; ?>
              </span>
              <span class="tip">
                <?php if ($showAgencyManpowerTools): ?>
                  Manpower & Schedule
                <?php elseif ($role === 'finance'): ?>
                  Manpower Rates
                <?php else: ?>
                  Manpower Approval
                <?php endif; ?>
              </span>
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
                <span class="lbl">Attendance & Approvals</span>
                <span class="tip">Attendance & Approvals</span>
                <span class="navcaret"><?= icon_svg('chevdown') ?></span>
              </button>

              <div class="navsub" id="navsub-attendance">
                <a class="navitem <?= $path === '/attendance' ? 'active' : '' ?>" href="<?= e(Response::url('/attendance')) ?>">
                  <span class="ico"><?= icon_svg('clock') ?></span>
                  <span class="lbl">Attendance Overview</span>
                  <span class="tip">Attendance Overview</span>
                </a>

                <a class="navitem <?= nav_active('/attendance/exceptions', $path) ?>" href="<?= e(Response::url('/attendance/exceptions')) ?>">
                  <span class="ico"><?= icon_svg('shield') ?></span>
                  <span class="lbl">Attendance Exceptions</span>
                  <span class="tip">Attendance Exceptions</span>
                </a>

                <a class="navitem <?= nav_active('/attendance/corrections', $path) ?>" href="<?= e(Response::url('/attendance/corrections')) ?>">
                  <span class="ico"><?= icon_svg('calendar') ?></span>
                  <span class="lbl">Corrections</span>
                  <span class="tip">Corrections</span>
                </a>

                <a class="navitem <?= nav_active('/attendance/overtime', $path) ?>" href="<?= e(Response::url('/attendance/overtime')) ?>">
                  <span class="ico"><?= icon_svg('money') ?></span>
                  <span class="lbl">Overtime Approval</span>
                  <span class="tip">Overtime Approval</span>
                </a>

                <a class="navitem <?= nav_active('/attendance/dayoff', $path) ?>" href="<?= e(Response::url('/attendance/dayoff')) ?>">
                  <span class="ico"><?= icon_svg('calendar') ?></span>
                  <span class="lbl">Change Day-Off Approval</span>
                  <span class="tip">Change Day-Off Approval</span>
                </a>

                <a class="navitem <?= nav_active('/attendance/reliever', $path) ?>" href="<?= e(Response::url('/attendance/reliever')) ?>">
                  <span class="ico"><?= icon_svg('users') ?></span>
                  <span class="lbl">Reliever Posting Approval</span>
                  <span class="tip">Reliever Posting Approval</span>
                </a>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($canSeePayroll): ?>
            <a class="navitem <?= nav_active('/payroll', $path) ?>" href="<?= e(Response::url('/payroll')) ?>">
              <span class="ico"><?= icon_svg('money') ?></span>
              <span class="lbl">
                <?php if ($role === 'treasury'): ?>
                  Payment Release
                <?php elseif ($role === 'finance'): ?>
                  Payroll Review
                <?php elseif ($role === 'operator'): ?>
                  Payroll Approval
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
                <?php elseif ($role === 'operator'): ?>
                  Payroll Approval
                <?php elseif ($role === 'bu_head'): ?>
                  Final Payroll Approval
                <?php else: ?>
                  Payroll
                <?php endif; ?>
              </span>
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

          <button id="meBtn" class="profile-toggle" type="button" aria-expanded="false" aria-controls="meMenu">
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

        <div class="topbar-right">
          <span class="chip"><?= e(role_label($role)) ?></span>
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
  const shell = document.getElementById('layoutShell');
  const sidebar = document.getElementById('appSidebar');
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebarCollapseBtn = document.getElementById('sidebarCollapseBtn');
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

  if (sidebarCollapseBtn) {
    sidebarCollapseBtn.addEventListener('click', function(){
      applySidebarState(false);
      if (desktopMedia.matches) {
        saveDesktopState(false);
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