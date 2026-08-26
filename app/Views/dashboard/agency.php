<?php
use App\Core\Response;

$u = $user ?? current_user();
$stats = $stats ?? [];
$role = $role ?? ($u['role'] ?? 'agency');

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
$submittedPayrollRuns = (int) $S('submitted_payroll_runs', 0);
$pendingOvertimeRequests = (int) $S('pending_overtime_requests', 0);
$pendingDayoffRequests = (int) $S('pending_dayoff_requests', 0);
$pendingRelieverRequests = (int) $S('pending_reliever_requests', 0);

$pendingRequestQueue = $pendingOvertimeRequests + $pendingDayoffRequests + $pendingRelieverRequests;
$activeItems = $submittedPayrollRuns + $pendingRequestQueue;
$workloadLabel = $activeItems >= 15 ? 'High activity' : ($activeItems >= 6 ? 'Moderate activity' : 'Normal activity');
$attendanceHealth = $attendanceRecords > 0 ? 'Ready for review' : 'No records yet';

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
        case 'spark':
            return '<svg '.$common.'><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3z"></path></svg>';
        case 'arrow':
            return '<svg '.$common.'><path d="M5 12h14"></path><path d="M13 5l7 7-7 7"></path></svg>';
        case 'shield':
            return '<svg '.$common.'><path d="M12 3l7 4v5c0 5-3.5 8-7 9-3.5-1-7-4-7-9V7l7-4z"></path></svg>';
        case 'building':
            return '<svg '.$common.'><path d="M3 21h18"></path><path d="M5 21V7l7-4 7 4v14"></path><path d="M9 10h.01"></path><path d="M9 14h.01"></path><path d="M15 10h.01"></path><path d="M15 14h.01"></path></svg>';
        case 'clipboard':
            return '<svg '.$common.'><rect x="8" y="2" width="8" height="4" rx="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path></svg>';
        default:
            return '<svg '.$common.'><circle cx="12" cy="12" r="9"></circle></svg>';
    }
}
?>

<style>
  .agency-db{
    --accent:#059669;
    --accent-2:#10b981;
    --accent-3:#34d399;
    --accent-soft:#d1fae5;
    --accent-surface:#ecfdf5;
    --accent-border:#a7f3d0;
    --hero-from:#052e2b;
    --hero-mid:#065f46;
    --hero-to:#064e3b;
    --hero-glow:rgba(52,211,153,.24);
    --text:#0f172a;
    --muted:#64748b;
    --panel-bg:#ffffff;
    --panel-border:rgba(15,23,42,.08);
    --page-tint:#f4fbf8;
    --danger:#dc2626;
    --warning:#d97706;
    --info:#0f766e;
    --shadow:0 18px 40px rgba(15,23,42,.08);
    display:grid;
    gap:20px;
  }

  .agency-db,
  .agency-db *{
    box-sizing:border-box;
  }

  .agency-hero{
    position:relative;
    overflow:hidden;
    border-radius:28px;
    padding:30px;
    color:#fff;
    background:
      radial-gradient(circle at 100% 0%, var(--hero-glow), transparent 34%),
      linear-gradient(135deg, var(--hero-from) 0%, var(--hero-mid) 45%, var(--hero-to) 100%);
    box-shadow:var(--shadow);
    border:1px solid rgba(255,255,255,.06);
    isolation:isolate;
  }

  .agency-hero::before,
  .agency-hero::after{
    content:"";
    position:absolute;
    pointer-events:none;
  }

  .agency-hero::before{
    width:280px;
    height:280px;
    right:-110px;
    top:-120px;
    border-radius:999px;
    background:rgba(255,255,255,.05);
  }

  .agency-hero::after{
    left:0;
    right:0;
    bottom:0;
    height:92px;
    background:linear-gradient(180deg, rgba(255,255,255,0), rgba(255,255,255,.07));
  }

  .agency-hero-inner{
    position:relative;
    z-index:1;
    display:grid;
    grid-template-columns:minmax(0, 1.4fr) minmax(280px, .8fr);
    gap:18px;
    align-items:start;
  }

  @media (max-width: 980px){
    .agency-hero-inner{
      grid-template-columns:1fr;
    }
  }

  .agency-badge{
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
    color:#d1fae5;
    backdrop-filter:blur(8px);
  }

  .agency-title{
    margin:16px 0 8px;
    font-size:34px;
    line-height:1.05;
    letter-spacing:-.045em;
    font-weight:900;
    color:#fff;
  }

  .agency-sub{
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
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:14px;
  }

  @media (max-width: 1200px){
    .stats-grid{
      grid-template-columns:repeat(2, minmax(0, 1fr));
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
    background:linear-gradient(180deg, #ffffff 0%, #f4fbf8 100%);
    padding:18px;
    box-shadow:0 10px 24px rgba(15,23,42,.05);
    transition:transform .16s ease, box-shadow .16s ease, border-color .16s ease;
    display:flex;
    flex-direction:column;
    min-height:100%;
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
    top:16px;
    bottom:16px;
    width:5px;
    border-radius:0 999px 999px 0;
    background:linear-gradient(180deg, var(--accent), var(--accent-3));
  }

  .stat-top{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:12px;
    padding-left:8px;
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
    padding-left:8px;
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
    padding-left:8px;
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

  @media (max-width: 980px){
    .main-grid{
      grid-template-columns:1fr;
    }
  }

  .panel{
    border:1px solid var(--panel-border);
    border-radius:24px;
    background:linear-gradient(180deg, #ffffff 0%, #f7fffb 100%);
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
    background:linear-gradient(180deg, #fff, #f6fbf9);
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

  @media (max-width: 1100px){
    .mini-strip{
      grid-template-columns:repeat(2, minmax(0, 1fr));
    }
  }

  @media (max-width: 760px){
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

  .main-grid.dashboard-workbench-grid {
    grid-template-columns: 1fr;
  }

  .dashboard-help-fab {
    position: fixed;
    right: clamp(18px, 3vw, 32px);
    bottom: clamp(18px, 3vw, 32px);
    width: 56px;
    height: 56px;
    border-radius: 999px;
    border: 0;
    background: var(--primary, #2563eb);
    color: #fff;
    font-size: 28px;
    font-weight: 900;
    line-height: 1;
    box-shadow: 0 18px 36px rgba(37, 99, 235, 0.32);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 9000;
    transition: transform .2s ease, box-shadow .2s ease;
  }

  .dashboard-help-fab:hover {
    transform: translateY(-2px);
    box-shadow: 0 22px 42px rgba(37, 99, 235, 0.38);
  }

  .dashboard-help-modal {
    max-width: min(1120px, calc(100vw - 32px));
    width: 100%;
  }

  .dashboard-help-modal .modal-body {
    display: grid;
    gap: 18px;
    max-height: min(72vh, 760px);
    overflow: auto;
  }

  .dashboard-help-modal .dashboard-help-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 18px;
  }

  .dashboard-help-modal .main-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
  }

  .dashboard-help-modal .panel,
  .dashboard-help-modal .main-grid > .panel {
    margin: 0;
    min-width: 0;
  }

  .dark-mode .dashboard-help-fab {
    background: var(--primary, #4f8cff);
    box-shadow: 0 18px 36px rgba(79, 140, 255, 0.28);
  }

  .dark-mode .dashboard-help-modal .panel,
  .dark-mode .dashboard-help-modal .main-grid > .panel {
    background: #151c28;
    border-color: #273449;
  }

  @media (max-width: 900px) {
    .dashboard-help-modal .dashboard-help-grid,
    .dashboard-help-modal .main-grid {
      grid-template-columns: 1fr;
    }
  }

  @media (max-width: 640px) {
    .dashboard-help-fab {
      right: 16px;
      bottom: 16px;
      width: 50px;
      height: 50px;
      font-size: 25px;
    }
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
    color:var(--info);
    font-size:13px;
    line-height:1.65;
  }

  @media (max-width: 720px){
    .agency-hero{ padding:24px; }
    .agency-title{ font-size:30px; }
    .panel-head{ padding:18px 18px 0; }
    .panel-body{ padding:16px 18px 18px; }
  }
</style>

<div class="agency-db">
  <section class="agency-hero">
    <div class="agency-hero-inner">
      <div>
        <div class="agency-badge">
          <?= dash_icon('building') ?>
          Agency Operations Dashboard
        </div>

        <h1 class="agency-title"><?= e($greet) ?>, <?= e($displayName) ?></h1>

        <p class="agency-sub">
          Manage your agency-side billing operations from one place. Review manpower, validate attendance,
          monitor request queues, and track billing runs that have already been submitted into the approval flow.
        </p>

        <div class="hero-pills">
          <div class="hero-pill">
            <?= dash_icon('shield') ?>
            Role: Agency
          </div>
          <div class="hero-pill">
            <?= dash_icon('calendar') ?>
            <?= e($today) ?>
          </div>
          <div class="hero-pill">
            <?= dash_icon('trend') ?>
            <?= e($workloadLabel) ?>
          </div>
        </div>
      </div>

      <div class="hero-summary">
        <div class="hero-card">
          <div class="hero-card-label">Active agency items</div>
          <div class="hero-card-value"><?= e((string) $activeItems) ?></div>
          <div class="hero-card-sub">Submitted billing runs and request queues that still need agency attention.</div>
        </div>

        <div class="hero-card">
          <div class="hero-card-label">Attendance status</div>
          <div class="hero-card-value"><?= e($attendanceHealth) ?></div>
          <div class="hero-card-sub">Use attendance review before billing cutoff to avoid issues.</div>
        </div>

        <div class="hero-card">
          <div class="hero-card-label">Visible records</div>
          <div class="hero-card-value"><?= e((string) ($employees + $attendanceRecords + $payrollRuns)) ?></div>
          <div class="hero-card-sub">Agency-visible manpower, attendance, and billing records in this view.</div>
        </div>
      </div>
    </div>
  </section>

  <section class="stats-grid">
    <a class="stat-card" href="<?= e(Response::url('/employees')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Agency Manpower</div>
          <div class="stat-value"><?= e((string) $employees) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('users') ?></div>
      </div>
      <div class="stat-desc">
        Employees currently assigned under your agency and tracked for billing-related monitoring.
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
        Attendance entries available for checking before final billing processing and submission.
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
        Billing runs currently visible to the agency for submission tracking, monitoring, or coordination.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/attendance/overtime?status=pending_bu_head')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Pending OT Requests</div>
          <div class="stat-value"><?= e((string) $pendingOvertimeRequests) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('clock') ?></div>
      </div>
      <div class="stat-desc">
        Overtime requests from your agency that are still waiting for BU Head review.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/attendance/dayoff?status=pending')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Pending Day-Off Requests</div>
          <div class="stat-value"><?= e((string) $pendingDayoffRequests) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('calendar') ?></div>
      </div>
      <div class="stat-desc">
        Change day-off requests from your agency that are still waiting for approval.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/attendance/reliever?status=pending')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Pending Reliever Requests</div>
          <div class="stat-value"><?= e((string) $pendingRelieverRequests) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('users') ?></div>
      </div>
      <div class="stat-desc">
        Reliever posting requests from your agency that are still under review.
      </div>
    </a>
  </section>

  <section class="main-grid dashboard-workbench-grid">
    <div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Quick actions</div>
          <h2 class="panel-title">Agency workbench</h2>
          <p class="panel-sub">Fast access to the main areas usually handled by agency users.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="quick-grid">
          <a class="quick-card" href="<?= e(Response::url('/employees')) ?>">
            <div class="quick-icon"><?= dash_icon('users') ?></div>
            <div>
              <h3 class="quick-title">Manage manpower</h3>
              <div class="quick-text">
                Review employee assignments and manpower visibility for your agency.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/attendance')) ?>">
            <div class="quick-icon"><?= dash_icon('clock') ?></div>
            <div>
              <h3 class="quick-title">Validate attendance</h3>
              <div class="quick-text">
                Check logs, punches, and billing-related attendance records.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/payroll')) ?>">
            <div class="quick-icon"><?= dash_icon('money') ?></div>
            <div>
              <h3 class="quick-title">Track billing runs</h3>
              <div class="quick-text">
                Follow billing runs that have already been submitted and are moving through approval stages.
              </div>
            </div>
          </a>
        </div>

        <div class="mini-strip" style="margin-top:14px;">
          <div class="mini-box">
            <div class="mini-label">Submitted Billing</div>
            <div class="mini-value"><?= e((string) $submittedPayrollRuns) ?></div>
            <div class="mini-text">Billing runs already submitted by your agency and still moving through approvals.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">Request Queue</div>
            <div class="mini-value"><?= e((string) $pendingRequestQueue) ?></div>
            <div class="mini-text">Pending OT, day-off, and reliever requests still being tracked.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">Attendance Records</div>
            <div class="mini-value"><?= e((string) $attendanceRecords) ?></div>
            <div class="mini-text">Attendance items available for agency-side checking.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">Workload</div>
            <div class="mini-value"><?= e((string) $activeItems) ?></div>
            <div class="mini-text">Current action queue requiring agency attention.</div>
          </div>
        </div>
      </div>
    </div>


  </section>


<button type="button" class="dashboard-help-fab" data-open-modal="agencyDashboardHelpModal" aria-label="Open dashboard guide">?</button>
<div class="modal-overlay" id="agencyDashboardHelpModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal dashboard-help-modal" aria-labelledby="agencyDashboardHelpModalTitle">
    <div class="modal-header">
      <div>
        <h2 class="modal-title" id="agencyDashboardHelpModalTitle">Agency dashboard guide</h2>
        <p>Agency queue, billing cycle, and reminders in one place.</p>
      </div>
      <button type="button" class="modal-close" data-close-modal aria-label="Close dashboard guide">&times;</button>
    </div>
    <div class="modal-body">
      <div class="dashboard-help-grid">
<div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Status</div>
          <h2 class="panel-title">Agency action queue</h2>
          <p class="panel-sub">Priority items that usually require agency-side checking.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="list">
          <a class="list-item" href="<?= e(Response::url('/payroll')) ?>">
            <div class="list-icon"><?= dash_icon('inbox') ?></div>
            <div>
              <h3 class="item-title">Submitted billing runs</h3>
              <div class="item-text">
                Submitted billing runs currently in the approval workflow:
                <b><?= e((string) $submittedPayrollRuns) ?></b>
              </div>
            </div>
          </a>

          <a class="list-item" href="<?= e(Response::url('/employees')) ?>">
            <div class="list-icon"><?= dash_icon('users') ?></div>
            <div>
              <h3 class="item-title">Agency manpower records</h3>
              <div class="item-text">
                Employee records currently visible under your agency:
                <b><?= e((string) $employees) ?></b>
              </div>
            </div>
          </a>

          <a class="list-item" href="<?= e(Response::url('/attendance')) ?>">
            <div class="list-icon"><?= dash_icon('clock') ?></div>
            <div>
              <h3 class="item-title">Attendance review</h3>
              <div class="item-text">
                Attendance records ready for review before billing processing:
                <b><?= e((string) $attendanceRecords) ?></b>
              </div>
            </div>
          </a>
        </div>

        <div class="footer-note" style="margin-top:14px;">
          This dashboard should only surface agency-relevant work. Administrative approval, finance processing,
          and treasury-only actions should remain outside this role view.
        </div>
      </div>
    </div>
      </div>
<section class="main-grid">
    <div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Workflow</div>
          <h2 class="panel-title">Agency billing cycle</h2>
          <p class="panel-sub">A simple view of the common agency-side flow during billing operations.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="workflow">
          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">1. Review manpower coverage</h3>
            <div class="workflow-text">
              Confirm manpower assignments and employee visibility before validating daily records.
            </div>
          </div>

          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">2. Validate attendance records</h3>
            <div class="workflow-text">
              Check incomplete logs, missing punches, and exceptions that may impact billing computation.
            </div>
          </div>

          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">3. Review request queues</h3>
            <div class="workflow-text">
              Track overtime, day-off, and reliever requests that may affect staffing and billing output.
            </div>
          </div>

          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">4. Track submitted billing runs</h3>
            <div class="workflow-text">
              Watch submitted billing runs and follow their progress through finance, BU Head, and treasury handling.
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Checklist</div>
          <h2 class="panel-title">Agency reminders</h2>
          <p class="panel-sub">Checks that help keep billing submissions accurate and on time.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="checklist">
          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Validate attendance submissions</strong>
              <span>Review missing logs, incomplete punches, and daily exceptions before billing cutoff.</span>
            </div>
          </div>

          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Review staffing request changes</strong>
              <span>Monitor overtime, day-off, and reliever activity that affects manpower under your agency.</span>
            </div>
          </div>

          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Monitor billing runs</strong>
              <span>Keep track of billing items that are already submitted and moving through the next approval steps.</span>
            </div>
          </div>

          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Keep manpower records updated</strong>
              <span>Make sure employee assignments and agency records stay clean and accurate.</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
    </div>
  </div>
</div>
</div>
