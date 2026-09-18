<?php
use App\Core\Response;

$u = $user ?? current_user();
$stats = $stats ?? [];
$role = $role ?? ($u['role'] ?? 'admin');

$h = (int) date('H');
$greet = ($h < 12) ? 'Good morning' : (($h < 18) ? 'Good afternoon' : 'Good evening');

$displayName = $u['name'] ?? 'User';
$today = date('l, F j, Y');

$S = function (string $k, $default = 0) use ($stats) {
    return $stats[$k] ?? $default;
};

$employees = (int) $S('employees', 0);
$attendanceRecords = (int) $S('attendance_records', 0);
$payrollRuns = (int) $S('payroll_runs', 0);
$pendingSubmit = (int) $S('pending_submit', 0);
$pendingFinanceReview = (int) $S('pending_finance_ack', 0);
$forBuApproval = (int) $S('for_bu_approval', 0);
$forTreasuryRelease = (int) $S('for_treasury_release', 0);
$pendingOvertimeApprovals = (int) $S('pending_overtime_requests', 0);
$pendingDayoffApprovals = (int) $S('pending_dayoff_requests', 0);
$pendingRelieverApprovals = (int) $S('pending_reliever_requests', 0);

$pendingRequestApprovals = $pendingOvertimeApprovals + $pendingDayoffApprovals + $pendingRelieverApprovals;
$totalQueue = $pendingSubmit + $pendingFinanceReview + $forBuApproval + $forTreasuryRelease + $pendingRequestApprovals;
$systemLoad = $totalQueue >= 20 ? 'High system activity' : ($totalQueue >= 8 ? 'Moderate system activity' : 'Normal system activity');
$opsHealth = $attendanceRecords > 0 || $payrollRuns > 0 ? 'Operations active' : 'No active operations';

function dash_icon(string $name): string {
    $common = 'width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
    switch ($name) {
        case 'users':
            return '<svg '.$common.'><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>';
        case 'clock':
            return '<svg '.$common.'><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 3"></path></svg>';
        case 'calendar':
            return '<svg '.$common.'><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4"></path><path d="M8 2v4"></path><path d="M3 10h18"></path></svg>';
        case 'money':
            return '<svg '.$common.'><rect x="2" y="6" width="20" height="12" rx="2"></rect><circle cx="12" cy="12" r="2"></circle><path d="M6 10h.01"></path><path d="M18 14h.01"></path></svg>';
        case 'file':
            return '<svg '.$common.'><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6"></path></svg>';
        case 'alert':
            return '<svg '.$common.'><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><path d="M12 9v4"></path><path d="M12 17h.01"></path></svg>';
        case 'inbox':
            return '<svg '.$common.'><path d="M22 12h-6l-2 3h-4l-2-3H2"></path><path d="M5 12V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v7"></path><path d="M5 12l-3 6h20l-3-6"></path></svg>';
        case 'trend':
            return '<svg '.$common.'><path d="M3 17l6-6 4 4 7-8"></path><path d="M14 7h6v6"></path></svg>';
        case 'check':
            return '<svg '.$common.'><path d="M20 6 9 17l-5-5"></path></svg>';
        case 'shield':
            return '<svg '.$common.'><path d="M12 2 20 6v6c0 5-3.5 9.5-8 10-4.5-.5-8-5-8-10V6l8-4Z"></path></svg>';
        case 'spark':
            return '<svg '.$common.'><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3z"></path></svg>';
        case 'arrow':
            return '<svg '.$common.'><path d="M5 12h14"></path><path d="M13 5l7 7-7 7"></path></svg>';
        case 'clipboard':
            return '<svg '.$common.'><rect x="8" y="2" width="8" height="4" rx="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path></svg>';
        case 'layers':
            return '<svg '.$common.'><path d="m12 3 9 4.5-9 4.5-9-4.5L12 3Z"></path><path d="m3 12 9 4.5 9-4.5"></path><path d="m3 16.5 9 4.5 9-4.5"></path></svg>';
        case 'settings':
            return '<svg '.$common.'><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0A1.65 1.65 0 0 0 10 3.09V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0A1.65 1.65 0 0 0 20.91 10H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"></path></svg>';
        default:
            return '<svg '.$common.'><circle cx="12" cy="12" r="9"></circle></svg>';
    }
}
?>

<style>
  .admin-db{
    --accent:#2563eb;
    --accent-2:#60a5fa;
    --accent-3:#93c5fd;
    --accent-soft:#dbeafe;
    --accent-surface:#eff6ff;
    --accent-border:#bfdbfe;
    --hero-from:#020617;
    --hero-mid:#0f172a;
    --hero-to:#1d4ed8;
    --hero-glow:rgba(96,165,250,.22);
    --text:#0f172a;
    --muted:#64748b;
    --panel-bg:#ffffff;
    --panel-border:rgba(15,23,42,.08);
    --page-tint:#f8fbff;
    --shadow:0 18px 40px rgba(15,23,42,.08);
    display:grid;
    gap:20px;
  }

  .admin-db,
  .admin-db *{
    box-sizing:border-box;
  }

  .admin-hero{
    position:relative;
    overflow:hidden;
    border-radius:28px;
    padding:30px;
    color:#fff;
    background:
      linear-gradient(90deg, rgba(255,255,255,.05) 0, rgba(255,255,255,.05) 1px, transparent 1px, transparent 72px),
      radial-gradient(circle at 100% 0%, var(--hero-glow), transparent 34%),
      linear-gradient(135deg, var(--hero-from) 0%, var(--hero-mid) 40%, var(--hero-to) 100%);
    box-shadow:var(--shadow);
    border:1px solid rgba(255,255,255,.06);
    isolation:isolate;
  }

  .admin-hero::before,
  .admin-hero::after{
    content:"";
    position:absolute;
    pointer-events:none;
  }

  .admin-hero::before{
    width:260px;
    height:260px;
    right:-90px;
    top:-100px;
    border-radius:999px;
    background:rgba(255,255,255,.05);
  }

  .admin-hero::after{
    left:0;
    right:0;
    bottom:0;
    height:90px;
    background:linear-gradient(180deg, rgba(255,255,255,0), rgba(255,255,255,.05));
  }

  .admin-hero-inner{
    position:relative;
    z-index:1;
    display:grid;
    grid-template-columns:minmax(0, 1.5fr) minmax(290px, .85fr);
    gap:18px;
    align-items:start;
  }

  @media (max-width: 980px){
    .admin-hero-inner{
      grid-template-columns:1fr;
    }
  }

  .admin-badge{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:8px 13px;
    border-radius:999px;
    background:rgba(255,255,255,.08);
    border:1px solid rgba(255,255,255,.12);
    font-size:11px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:#dbeafe;
    backdrop-filter:blur(8px);
  }

  .admin-title{
    margin:16px 0 8px;
    font-size:34px;
    line-height:1.05;
    letter-spacing:-.045em;
    font-weight:900;
    color:#fff;
  }

  .admin-sub{
    margin:0;
    max-width:760px;
    font-size:14px;
    line-height:1.8;
    color:rgba(255,255,255,.84);
  }

  .hero-pills{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    margin-top:18px;
  }

  .hero-pill{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:10px 14px;
    border-radius:999px;
    background:rgba(255,255,255,.08);
    border:1px solid rgba(255,255,255,.12);
    color:#fff;
    font-size:12px;
    font-weight:800;
  }

  .hero-summary{
    display:grid;
    gap:12px;
  }

  .hero-card{
    border:1px solid rgba(255,255,255,.12);
    border-radius:18px;
    background:rgba(255,255,255,.08);
    padding:15px 16px;
    backdrop-filter:blur(10px);
  }

  .hero-card-label{
    font-size:11px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:rgba(255,255,255,.66);
    margin-bottom:6px;
  }

  .hero-card-value{
    font-size:15px;
    font-weight:900;
    color:#fff;
  }

  .hero-card-sub{
    margin-top:4px;
    font-size:12px;
    line-height:1.55;
    color:rgba(255,255,255,.76);
  }

  .stats-grid{
    display:grid;
    grid-template-columns:repeat(12, minmax(0, 1fr));
    gap:14px;
  }

  .stats-grid > .stat-card{
    grid-column:span 3;
  }

  .stats-grid > .stat-card:nth-child(n+5){
    grid-column:span 6;
  }

  @media (max-width: 1200px){
    .stats-grid{
      grid-template-columns:repeat(2, minmax(0, 1fr));
    }

    .stats-grid > .stat-card,
    .stats-grid > .stat-card:nth-child(n+5){
      grid-column:span 1;
    }
  }

  @media (max-width: 720px){
    .stats-grid{
      grid-template-columns:1fr;
    }
  }

  .stat-card{
    position:relative;
    border:1px solid var(--panel-border);
    border-radius:22px;
    background:linear-gradient(180deg, rgba(255,255,255,.98), rgba(248,251,255,.96));
    padding:18px;
    box-shadow:0 10px 24px rgba(15,23,42,.05);
    transition:transform .16s ease, box-shadow .16s ease, border-color .16s ease;
    display:flex;
    flex-direction:column;
    min-height:100%;
    overflow:hidden;
    text-decoration:none;
    color:inherit;
    cursor:pointer;
  }

  .stat-card:hover{
    transform:translateY(-3px);
    box-shadow:0 18px 30px rgba(15,23,42,.08);
    border-color:color-mix(in srgb, var(--accent) 24%, white);
    text-decoration:none;
  }

  .stat-card:focus-visible{
    outline:3px solid color-mix(in srgb, var(--accent) 30%, white);
    outline-offset:3px;
    text-decoration:none;
  }

  .stat-card::before{
    content:"";
    position:absolute;
    left:0;
    top:0;
    right:0;
    height:4px;
    background:linear-gradient(90deg, var(--accent), var(--accent-2));
  }

  .stat-top{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:12px;
  }

  .stat-label,
  .section-eyebrow,
  .mini-label{
    font-size:11px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:var(--muted);
  }

  .stat-value{
    margin-top:8px;
    font-size:38px;
    line-height:1;
    font-weight:900;
    letter-spacing:-.04em;
    color:var(--text);
  }

  .stat-desc{
    margin-top:10px;
    font-size:13px;
    line-height:1.65;
    color:var(--muted);
    min-height:62px;
  }

  .stat-icon,
  .quick-icon,
  .list-icon{
    width:46px;
    height:46px;
    border-radius:15px;
    display:grid;
    place-items:center;
    background:var(--accent-surface);
    color:var(--accent);
    border:1px solid var(--accent-border);
    flex:0 0 auto;
  }

  .quick-icon{
    width:42px;
    height:42px;
    border-radius:14px;
  }

  .list-icon.alert{
    background:#fff7ed;
    color:#ea580c;
    border-color:#fed7aa;
  }

  .stat-link,
  .text-link{
    display:inline-flex;
    align-items:center;
    gap:8px;
    color:var(--accent);
    font-weight:900;
    text-decoration:none;
  }

  .stat-link{
    margin-top:auto;
    padding-top:14px;
    font-size:12px;
  }

  .stat-link:hover,
  .text-link:hover{
    text-decoration:none;
  }

  .main-grid{
    display:grid;
    grid-template-columns:1.2fr .8fr;
    gap:18px;
    align-items:start;
  }

  .main-grid.admin-single-grid{
    grid-template-columns:1fr;
  }

  @media (max-width: 980px){
    .main-grid{
      grid-template-columns:1fr;
    }
  }

  .panel{
    border:1px solid var(--panel-border);
    border-radius:24px;
    background:linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    box-shadow:0 10px 24px rgba(15,23,42,.05);
    overflow:hidden;
  }

  .panel-head{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:12px;
    padding:21px 21px 0;
    flex-wrap:wrap;
  }

  .panel-title{
    margin:0;
    font-size:20px;
    font-weight:900;
    letter-spacing:-.02em;
    color:var(--text);
  }

  .panel-sub,
  .item-text,
  .mini-text{
    color:var(--muted);
  }

  .panel-sub{
    margin:6px 0 0;
    font-size:13px;
    line-height:1.6;
  }

  .panel-body{
    padding:18px 21px 21px;
  }

  .quick-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:12px;
  }

  @media (max-width: 640px){
    .quick-grid{
      grid-template-columns:1fr;
    }
  }

  .quick-card{
    border:1px solid var(--panel-border);
    border-radius:18px;
    background:linear-gradient(180deg, #fff, #f7fbff);
    padding:16px;
    display:flex;
    gap:12px;
    align-items:flex-start;
    min-height:100%;
    text-decoration:none;
    color:inherit;
    cursor:pointer;
  }

  .quick-card:hover,
  .quick-card:focus-visible{
    transform:translateY(-3px);
    box-shadow:0 18px 30px rgba(15,23,42,.08);
    border-color:color-mix(in srgb, var(--accent) 24%, white);
    text-decoration:none;
  }

  .quick-card:hover,
  .quick-card:focus-visible{
    transform:translateY(-3px);
    box-shadow:0 18px 30px rgba(15,23,42,.08);
    border-color:color-mix(in srgb, var(--accent) 24%, white);
    text-decoration:none;
  }

  .quick-title{
    margin:0;
    font-size:15px;
    font-weight:900;
    color:var(--text);
    line-height:1.35;
  }

  .quick-text{
    margin-top:5px;
    font-size:13px;
    line-height:1.65;
    color:var(--muted);
  }

  .list{
    display:grid;
    gap:12px;
  }

  .list-item{
    display:flex;
    align-items:flex-start;
    gap:12px;
    border:1px solid var(--panel-border);
    border-radius:18px;
    background:linear-gradient(180deg, #fff, var(--page-tint));
    padding:14px;
    text-decoration:none;
    color:inherit;
    cursor:pointer;
    transition:transform .16s ease, box-shadow .16s ease, border-color .16s ease;
  }

  .list-item:hover,
  .list-item:focus-visible{
    transform:translateY(-3px);
    box-shadow:0 18px 30px rgba(15,23,42,.08);
    border-color:color-mix(in srgb, var(--accent) 24%, white);
    text-decoration:none;
  }

  .list-item .text-link{
    display:none;
  }

  .item-title{
    margin:0;
    font-size:15px;
    font-weight:900;
    line-height:1.35;
    color:var(--text);
  }

  .item-text{
    margin-top:5px;
    font-size:13px;
    line-height:1.65;
  }

  .mini-strip{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:12px;
  }

  @media (max-width: 900px){
    .mini-strip{
      grid-template-columns:repeat(2, minmax(0, 1fr));
    }
  }

  @media (max-width: 640px){
    .mini-strip{
      grid-template-columns:1fr;
    }
  }

  .mini-box{
    border:1px solid var(--panel-border);
    border-radius:18px;
    background:linear-gradient(180deg, #fff, var(--page-tint));
    padding:14px;
  }

  .mini-value{
    margin-top:6px;
    font-size:24px;
    line-height:1;
    font-weight:900;
    color:var(--text);
  }

  .mini-text{
    margin-top:6px;
    font-size:12px;
    line-height:1.55;
  }

  .workflow{
    display:grid;
    gap:12px;
  }

  .workflow-step{
    position:relative;
    border:1px solid var(--panel-border);
    border-radius:18px;
    background:#fff;
    padding:14px 14px 14px 52px;
  }

  .workflow-step::before{
    content:"";
    position:absolute;
    left:20px;
    top:18px;
    bottom:-12px;
    width:2px;
    background:linear-gradient(180deg, var(--accent-border), transparent);
  }

  .workflow-step:last-child::before{
    display:none;
  }

  .workflow-bullet{
    position:absolute;
    left:12px;
    top:14px;
    width:18px;
    height:18px;
    border-radius:999px;
    background:var(--accent-soft);
    border:2px solid var(--accent);
  }

  .workflow-title{
    margin:0;
    font-size:14px;
    font-weight:900;
    color:var(--text);
  }

  .workflow-text{
    margin-top:5px;
    font-size:13px;
    line-height:1.65;
    color:var(--muted);
  }

  .admin-help-fab{
    position:fixed;
    right:24px;
    bottom:24px;
    z-index:21000;
    width:52px;
    height:52px;
    border-radius:999px;
    border:1px solid var(--accent-border);
    background:var(--accent);
    color:#fff;
    display:grid;
    place-items:center;
    font-size:24px;
    line-height:1;
    font-weight:900;
    box-shadow:0 18px 34px rgba(37,99,235,.28);
    cursor:pointer;
    transition:transform .16s ease, box-shadow .16s ease, background .16s ease;
  }

  .admin-help-fab:hover,
  .admin-help-fab:focus-visible{
    transform:translateY(-2px);
    box-shadow:0 22px 42px rgba(37,99,235,.34);
    background:#1d4ed8;
    outline:none;
  }

  .admin-workflow-modal .modal{
    max-width:720px;
    border-radius:22px;
  }

  .admin-workflow-modal .modal-header{
    align-items:flex-start;
    padding:20px 22px;
  }

  .admin-workflow-modal .modal-title{
    font-size:22px;
    font-weight:900;
    letter-spacing:-.02em;
    color:var(--text);
  }

  .admin-workflow-modal .modal-body{
    padding:20px 22px 22px;
    background:linear-gradient(180deg, #fff, var(--page-tint));
  }

  .admin-workflow-modal .workflow-step{
    border-radius:16px;
  }

  .admin-modal-section{
    display:grid;
    gap:12px;
  }

  .admin-modal-section + .admin-modal-section{
    margin-top:24px;
    padding-top:22px;
    border-top:1px solid var(--panel-border);
  }

  .admin-modal-section-head{
    margin-bottom:2px;
  }

  .checklist{
    display:grid;
    gap:10px;
  }

  .check-item{
    display:flex;
    align-items:flex-start;
    gap:10px;
    border:1px solid var(--panel-border);
    border-radius:16px;
    background:#fff;
    padding:12px 14px;
  }

  .check-mark{
    width:28px;
    height:28px;
    border-radius:999px;
    display:grid;
    place-items:center;
    background:var(--accent-surface);
    color:var(--accent);
    border:1px solid var(--accent-border);
    flex:0 0 auto;
  }

  .check-copy strong{
    display:block;
    color:var(--text);
    font-size:14px;
    line-height:1.35;
    margin-bottom:4px;
  }

  .check-copy span{
    color:var(--muted);
    font-size:13px;
    line-height:1.55;
  }

  .footer-note{
    padding:14px 16px;
    border:1px dashed var(--accent-border);
    border-radius:18px;
    background:var(--accent-surface);
    color:#1d4ed8;
    font-size:13px;
    line-height:1.65;
  }

  html[data-theme="dark"] .admin-db{
    --text:#e8edf5;
    --muted:#a8b3c4;
    --panel-bg:#151c28;
    --panel-border:#2d384a;
    --page-tint:#111722;
    --accent:#5db7ff;
    --accent-2:#38bdf8;
    --accent-soft:rgba(93,183,255,.14);
    --accent-surface:rgba(93,183,255,.11);
    --accent-border:rgba(93,183,255,.28);
    --shadow:0 18px 42px rgba(0,0,0,.32);
    color:var(--text);
  }

  html[data-theme="dark"] .admin-db :is(.panel,.stat-card,.quick-card,.list-item,.mini-box,.workflow-step,.check-item){
    background:linear-gradient(180deg, #171f2c 0%, #131a25 100%) !important;
    border-color:var(--panel-border) !important;
    color:var(--text) !important;
    box-shadow:0 14px 32px rgba(0,0,0,.26) !important;
  }

  html[data-theme="dark"] .admin-db :is(.panel-title,.quick-title,.item-title,.mini-value,.workflow-title,.check-copy strong,.stat-value){
    color:var(--text) !important;
  }

  html[data-theme="dark"] .admin-db :is(.panel-sub,.quick-text,.item-text,.mini-text,.workflow-text,.check-copy span,.stat-desc,.stat-label,.section-eyebrow,.mini-label){
    color:var(--muted) !important;
  }

  html[data-theme="dark"] .admin-db :is(.stat-icon,.quick-icon,.list-icon,.check-mark){
    background:rgba(93,183,255,.14) !important;
    border-color:rgba(93,183,255,.30) !important;
    color:#7dd3fc !important;
  }

  html[data-theme="dark"] .admin-db .list-icon.alert{
    background:rgba(251,191,36,.14) !important;
    border-color:rgba(251,191,36,.32) !important;
    color:#fde68a !important;
  }

  html[data-theme="dark"] .admin-db .footer-note{
    background:rgba(93,183,255,.12) !important;
    border-color:rgba(93,183,255,.32) !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .admin-db .admin-help-fab{
    background:#38bdf8;
    border-color:rgba(125,211,252,.42);
    color:#06111f;
    box-shadow:0 18px 38px rgba(0,0,0,.36);
  }

  html[data-theme="dark"] .admin-db .admin-workflow-modal .modal{
    background:#151c28 !important;
    border-color:var(--panel-border) !important;
  }

  html[data-theme="dark"] .admin-db .admin-workflow-modal .modal-header,
  html[data-theme="dark"] .admin-db .admin-workflow-modal .modal-body{
    background:#151c28 !important;
    border-color:var(--panel-border) !important;
  }

  html[data-theme="dark"] .admin-db .text-link,
  html[data-theme="dark"] .admin-db .stat-link{
    color:#7dd3fc !important;
  }

  html[data-theme="dark"] .admin-db :is(.stat-card:hover,.quick-card:hover,.quick-card:focus-visible,.list-item:hover,.list-item:focus-visible){
    border-color:rgba(125,211,252,.48) !important;
    box-shadow:0 18px 38px rgba(0,0,0,.34) !important;
  }

  @media (max-width: 720px){
    .admin-hero{ padding:24px; }
    .admin-title{ font-size:30px; }
    .panel-head{ padding:18px 18px 0; }
    .panel-body{ padding:16px 18px 18px; }
  }
</style>

<div class="admin-db">
  <section class="admin-hero">
    <div class="admin-hero-inner">
      <div>
        <div class="admin-badge">
          <?= dash_icon('shield') ?>
          Admin Control Center
        </div>

        <h1 class="admin-title"><?= e($greet) ?>, <?= e($displayName) ?></h1>

        <p class="admin-sub">
          Get a full operational view of the billing system across manpower, attendance,
          billing workflow, finance review, BU Head approval, treasury release, and request queues.
        </p>

        <div class="hero-pills">
          <div class="hero-pill">
            <?= dash_icon('layers') ?>
            Role: Admin
          </div>
          <div class="hero-pill">
            <?= dash_icon('calendar') ?>
            <?= e($today) ?>
          </div>
          <div class="hero-pill">
            <?= dash_icon('trend') ?>
            <?= e($systemLoad) ?>
          </div>
        </div>
      </div>

      <div class="hero-summary">
        <div class="hero-card">
          <div class="hero-card-label">Total active queue</div>
          <div class="hero-card-value"><?= e((string) $totalQueue) ?></div>
          <div class="hero-card-sub">Combined pending billing workflow items plus overtime, day-off, and reliever approvals.</div>
        </div>

        <div class="hero-card">
          <div class="hero-card-label">Operations status</div>
          <div class="hero-card-value"><?= e($opsHealth) ?></div>
          <div class="hero-card-sub">A quick signal of current attendance and billing activity across the system.</div>
        </div>

        <div class="hero-card">
          <div class="hero-card-label">Visible records</div>
          <div class="hero-card-value"><?= e((string) ($employees + $attendanceRecords + $payrollRuns)) ?></div>
          <div class="hero-card-sub">Total admin-visible records across core workforce and billing modules.</div>
        </div>
      </div>
    </div>
  </section>

  <section class="stats-grid">
    <a class="stat-card" href="<?= e(Response::url('/employees')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Employees</div>
          <div class="stat-value"><?= e((string) $employees) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('users') ?></div>
      </div>
      <div class="stat-desc">
        Total employee and manpower records currently tracked across the full billing system.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/attendance')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Attendance Records</div>
          <div class="stat-value"><?= e((string) $attendanceRecords) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('clock') ?></div>
      </div>
      <div class="stat-desc">
        Attendance entries available for validation, monitoring, and billing preparation.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/payroll')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Billing Runs</div>
          <div class="stat-value"><?= e((string) $payrollRuns) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('money') ?></div>
      </div>
      <div class="stat-desc">
        Billing runs that are active, pending, in review, or moving through the workflow.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/attendance/overtime?status=pending_bu_head')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Pending OT Approvals</div>
          <div class="stat-value"><?= e((string) $pendingOvertimeApprovals) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('clock') ?></div>
      </div>
      <div class="stat-desc">
        Overtime requests currently waiting for admin or BU Head approval.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/attendance/dayoff?status=pending')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Pending Day-Off Approvals</div>
          <div class="stat-value"><?= e((string) $pendingDayoffApprovals) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('calendar') ?></div>
      </div>
      <div class="stat-desc">
        Change day-off requests currently waiting for review and decision.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/attendance/reliever?status=pending')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Pending Reliever Approvals</div>
          <div class="stat-value"><?= e((string) $pendingRelieverApprovals) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('users') ?></div>
      </div>
      <div class="stat-desc">
        Reliever posting requests that still need an approval decision.
      </div>
    </a>
  </section>

  <section class="main-grid admin-single-grid">
    <div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Quick access</div>
          <h2 class="panel-title">Admin workbench</h2>
          <p class="panel-sub">Fast access to the most important system-wide modules for admin users.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="quick-grid">
          <a class="quick-card" href="<?= e(Response::url('/employees')) ?>">
            <div class="quick-icon"><?= dash_icon('users') ?></div>
            <div>
              <h3 class="quick-title">Manage employees</h3>
              <div class="quick-text">
                Review manpower records and maintain accurate employee data for billing operations.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/attendance')) ?>">
            <div class="quick-icon"><?= dash_icon('clock') ?></div>
            <div>
              <h3 class="quick-title">Review attendance</h3>
              <div class="quick-text">
                Validate attendance records before billing generation and approval stages.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/payroll')) ?>">
            <div class="quick-icon"><?= dash_icon('money') ?></div>
            <div>
              <h3 class="quick-title">Oversee billing runs</h3>
              <div class="quick-text">
                Monitor draft billing, finance review, BU approval, and treasury release queues.
              </div>
            </div>
          </a>
        </div>

        <div class="mini-strip" style="margin-top:14px;">
          <div class="mini-box">
            <div class="mini-label">Pending Submit</div>
            <div class="mini-value"><?= e((string) $pendingSubmit) ?></div>
            <div class="mini-text">Draft billing runs waiting for formal submission.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">Finance Review</div>
            <div class="mini-value"><?= e((string) $pendingFinanceReview) ?></div>
            <div class="mini-text">Agency-submitted billing runs waiting for finance review.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">BU Approval</div>
            <div class="mini-value"><?= e((string) $forBuApproval) ?></div>
            <div class="mini-text">Finance-approved billing runs waiting for BU Head approval.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">Treasury Release</div>
            <div class="mini-value"><?= e((string) $forTreasuryRelease) ?></div>
            <div class="mini-text">BU Head-approved billing runs waiting for treasury release.</div>
          </div>
        </div>
      </div>
    </div>

  </section>

  <button class="admin-help-fab" type="button" data-open-modal="adminWorkflowHelpModal" aria-label="Show admin workflow guide" title="Admin workflow guide">?</button>

  <div class="modal-overlay admin-workflow-modal" id="adminWorkflowHelpModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="adminWorkflowHelpTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <div class="section-eyebrow">Admin guide</div>
          <h2 class="modal-title" id="adminWorkflowHelpTitle">Admin workflow guide</h2>
          <p class="panel-sub">Billing lifecycle, queue visibility, and reminders in one place.</p>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close admin workflow guide">&times;</button>
      </div>

      <div class="modal-body">
        <div class="admin-modal-section">
          <div class="admin-modal-section-head">
            <div class="section-eyebrow">Lifecycle</div>
            <h3 class="panel-title">Billing workflow overview</h3>
            <p class="panel-sub">A clear view of the admin-side billing flow from preparation to completion.</p>
          </div>

          <div class="workflow">
            <div class="workflow-step">
              <div class="workflow-bullet"></div>
              <h3 class="workflow-title">1. Validate workforce records</h3>
              <div class="workflow-text">
                Review employee records, manpower structure, and attendance data before processing begins.
              </div>
            </div>

            <div class="workflow-step">
              <div class="workflow-bullet"></div>
              <h3 class="workflow-title">2. Submit billing runs</h3>
              <div class="workflow-text">
                Monitor billing batches that are still in draft and move them into the active workflow.
              </div>
            </div>

            <div class="workflow-step">
              <div class="workflow-bullet"></div>
              <h3 class="workflow-title">3. Track finance and BU stages</h3>
              <div class="workflow-text">
                Follow billing runs through finance review and BU Head approval without losing visibility.
              </div>
            </div>

            <div class="workflow-step">
              <div class="workflow-bullet"></div>
              <h3 class="workflow-title">4. Watch treasury release completion</h3>
              <div class="workflow-text">
                Keep visibility on BU Head-approved runs as they move into treasury release and completion.
              </div>
            </div>
          </div>
        </div>

        <div class="admin-modal-section">
          <div class="admin-modal-section-head">
            <div class="section-eyebrow">Queue</div>
            <h3 class="panel-title">Admin workflow queue</h3>
            <p class="panel-sub">System-wide items that usually need monitoring or action from admin.</p>
          </div>

          <div class="list">
            <div class="list-item" role="link" tabindex="0" onclick="window.location.href='<?= e(Response::url('/payroll')) ?>'" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.location.href='<?= e(Response::url('/payroll')) ?>';}">
              <div class="list-icon"><?= dash_icon('inbox') ?></div>
              <div>
                <h3 class="item-title">Pending billing submissions</h3>
                <div class="item-text">
                  Billing runs still in draft and waiting for submission:
                  <b><?= e((string) $pendingSubmit) ?></b>
                  &bull; <a class="text-link" href="<?= e(Response::url('/payroll')) ?>">Open Billing</a>
                </div>
              </div>
            </div>

            <div class="list-item" role="link" tabindex="0" onclick="window.location.href='<?= e(Response::url('/payroll')) ?>'" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.location.href='<?= e(Response::url('/payroll')) ?>';}">
              <div class="list-icon"><?= dash_icon('file') ?></div>
              <div>
                <h3 class="item-title">Pending finance review</h3>
                <div class="item-text">
                  Agency-submitted billing runs waiting for finance review:
                  <b><?= e((string) $pendingFinanceReview) ?></b>
                  &bull; <a class="text-link" href="<?= e(Response::url('/payroll')) ?>">Track Runs</a>
                </div>
              </div>
            </div>

            <div class="list-item" role="link" tabindex="0" onclick="window.location.href='<?= e(Response::url('/payroll')) ?>'" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.location.href='<?= e(Response::url('/payroll')) ?>';}">
              <div class="list-icon"><?= dash_icon('check') ?></div>
              <div>
                <h3 class="item-title">Pending BU and treasury stages</h3>
                <div class="item-text">
                  Waiting for BU Head approval:
                  <b><?= e((string) $forBuApproval) ?></b>
                  &bull; Waiting for treasury release:
                  <b><?= e((string) $forTreasuryRelease) ?></b>
                  &bull; <a class="text-link" href="<?= e(Response::url('/payroll')) ?>">Review Billing</a>
                </div>
              </div>
            </div>
          </div>

          <div class="footer-note">
            This admin dashboard is intended for full operational visibility. It should surface system-wide queues,
            while role-specific execution remains inside agency, finance, operation, BU head, and treasury dashboards.
          </div>
        </div>

        <div class="admin-modal-section">
          <div class="admin-modal-section-head">
            <div class="section-eyebrow">Checklist</div>
            <h3 class="panel-title">Admin reminders</h3>
            <p class="panel-sub">Critical checks to keep billing operations accurate, complete, and on time.</p>
          </div>

          <div class="checklist">
            <div class="check-item">
              <div class="check-mark"><?= dash_icon('check') ?></div>
              <div class="check-copy">
                <strong>Validate attendance before billing generation</strong>
                <span>Review missing logs, invalid punches, and attendance exceptions before creating or forwarding billing.</span>
              </div>
            </div>

            <div class="check-item">
              <div class="check-mark"><?= dash_icon('check') ?></div>
              <div class="check-copy">
                <strong>Confirm validated records before review</strong>
                <span>Make sure attendance totals and workflow updates are reflected before billing figures are reviewed.</span>
              </div>
            </div>

            <div class="check-item">
              <div class="check-mark"><?= dash_icon('check') ?></div>
              <div class="check-copy">
                <strong>Monitor billing flow end to end</strong>
                <span>Keep visibility on submission, finance review, BU approval, and treasury release stages.</span>
              </div>
            </div>

            <div class="check-item">
              <div class="check-mark"><?= dash_icon('check') ?></div>
              <div class="check-copy">
                <strong>Keep manpower records clean</strong>
                <span>Updated employee data helps reduce billing errors and improves downstream review accuracy.</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
