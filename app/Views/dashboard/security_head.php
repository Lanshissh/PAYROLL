<?php
use App\Core\Response;

$u = $user ?? current_user();
$stats = $stats ?? [];
$role = $role ?? ($u['role'] ?? 'security_head');

$h = (int) date('H');
$greet = ($h < 12) ? 'Good morning' : (($h < 18) ? 'Good afternoon' : 'Good evening');

$displayName = $u['name'] ?? 'User';
$today = date('l, F j, Y');

$S = function (string $k, $default = 0) use ($stats) {
    return $stats[$k] ?? $default;
};

$employees              = (int) $S('employees', 0);
$attendanceRecords      = (int) $S('attendance_records', 0);
$payrollRuns            = (int) $S('payroll_runs', 0);
$pendingOvertime        = (int) $S('pending_overtime_requests', 0);
$pendingDayoff          = (int) $S('pending_dayoff_requests', 0);
$pendingReliever        = (int) $S('pending_reliever_requests', 0);

$totalPendingApprovals = $pendingOvertime + $pendingDayoff + $pendingReliever;
$approvalMode = $totalPendingApprovals >= 10 ? 'Heavy approval load' : ($totalPendingApprovals >= 4 ? 'Approvals queue active' : 'Approvals queue manageable');
$attendanceSignal = $attendanceRecords > 0 ? 'Records ready for review' : 'No attendance records yet';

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
        case 'trend':
            return '<svg '.$common.'><path d="M3 17l6-6 4 4 7-8"></path><path d="M14 7h6v6"></path></svg>';
        case 'check':
            return '<svg '.$common.'><path d="M20 6 9 17l-5-5"></path></svg>';
        case 'shield':
            return '<svg '.$common.'><path d="M12 2 20 6v6c0 5-3.5 9.5-8 10-4.5-.5-8-5-8-10V6l8-4Z"></path></svg>';
        case 'arrow':
            return '<svg '.$common.'><path d="M5 12h14"></path><path d="M13 5l7 7-7 7"></path></svg>';
        case 'inbox':
            return '<svg '.$common.'><path d="M22 12h-6l-2 3h-4l-2-3H2"></path><path d="M5 12V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v7"></path><path d="M5 12l-3 6h20l-3-6"></path></svg>';
        case 'clipboard':
            return '<svg '.$common.'><rect x="8" y="2" width="8" height="4" rx="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path></svg>';
        default:
            return '<svg '.$common.'><circle cx="12" cy="12" r="9"></circle></svg>';
    }
}
?>

<style>
  .sec-db{
    --accent:#dc2626;
    --accent-2:#ef4444;
    --accent-3:#f87171;
    --accent-soft:#fee2e2;
    --accent-surface:#fef2f2;
    --accent-border:#fca5a5;
    --hero-from:#1c0a0a;
    --hero-mid:#450a0a;
    --hero-to:#7f1d1d;
    --hero-glow:rgba(248,113,113,.22);
    --text:#0f172a;
    --muted:#64748b;
    --panel-border:rgba(15,23,42,.08);
    --page-tint:#fff5f5;
    --shadow:0 18px 40px rgba(15,23,42,.08);
    display:grid;
    gap:20px;
  }

  .sec-db,
  .sec-db *{
    box-sizing:border-box;
  }

  .sec-hero{
    position:relative;
    overflow:hidden;
    border-radius:28px;
    padding:30px;
    color:#fff;
    background:
      linear-gradient(0deg, rgba(255,255,255,.04) 0, rgba(255,255,255,.04) 1px, transparent 1px),
      linear-gradient(90deg, rgba(255,255,255,.04) 0, rgba(255,255,255,.04) 1px, transparent 1px),
      radial-gradient(circle at 100% 0%, var(--hero-glow), transparent 34%),
      linear-gradient(135deg, var(--hero-from) 0%, var(--hero-mid) 42%, var(--hero-to) 100%);
    background-size:auto, 76px 76px, auto, auto;
    box-shadow:var(--shadow);
    border:1px solid rgba(255,255,255,.06);
    isolation:isolate;
  }

  .sec-hero::before,
  .sec-hero::after{
    content:"";
    position:absolute;
    pointer-events:none;
  }

  .sec-hero::before{
    width:260px;
    height:260px;
    right:-90px;
    top:-100px;
    border-radius:999px;
    background:rgba(255,255,255,.05);
  }

  .sec-hero::after{
    left:0;
    right:0;
    bottom:0;
    height:92px;
    background:linear-gradient(180deg, rgba(255,255,255,0), rgba(255,255,255,.05));
  }

  .sec-hero-inner{
    position:relative;
    z-index:1;
    display:grid;
    grid-template-columns:minmax(0, 1.45fr) minmax(280px, .82fr);
    gap:18px;
    align-items:start;
  }

  @media (max-width: 980px){
    .sec-hero-inner{ grid-template-columns:1fr; }
  }

  .sec-badge{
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
    color:#fee2e2;
    backdrop-filter:blur(8px);
  }

  .sec-title{
    margin:16px 0 8px;
    font-size:34px;
    line-height:1.05;
    letter-spacing:-.045em;
    font-weight:900;
    color:#fff;
  }

  .sec-sub{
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
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:14px;
  }

  @media (max-width: 1200px){
    .stats-grid{ grid-template-columns:repeat(2, minmax(0, 1fr)); }
  }

  @media (max-width: 720px){
    .stats-grid{ grid-template-columns:1fr; }
  }

  .stat-card{
    position:relative;
    border:1px solid var(--panel-border);
    border-radius:22px;
    background:linear-gradient(180deg, #ffffff 0%, #fff5f5 100%);
    padding:18px;
    box-shadow:inset 0 1px 0 rgba(255,255,255,.7), 0 10px 24px rgba(15,23,42,.05);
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
    box-shadow:inset 0 1px 0 rgba(255,255,255,.7), 0 18px 30px rgba(15,23,42,.08);
    border-color:color-mix(in srgb, var(--accent) 24%, white);
    text-decoration:none;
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

  .main-grid{
    display:grid;
    grid-template-columns:1.18fr .82fr;
    gap:18px;
    align-items:start;
  }

  @media (max-width: 980px){
    .main-grid{ grid-template-columns:1fr; }
  }

  .panel{
    border:1px solid var(--panel-border);
    border-radius:24px;
    background:linear-gradient(180deg, #ffffff 0%, #fff5f5 100%);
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

  .panel-sub{
    margin:6px 0 0;
    font-size:13px;
    line-height:1.6;
    color:var(--muted);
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
    .quick-grid{ grid-template-columns:1fr; }
  }

  .quick-card{
    border:1px solid var(--panel-border);
    border-radius:18px;
    background:linear-gradient(180deg, #fff, #fff5f5);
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

  .mini-strip{
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:12px;
  }

  @media (max-width: 760px){
    .mini-strip{ grid-template-columns:1fr; }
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
  }

  .list-icon.alert-icon{
    background:#fff7ed;
    color:#ea580c;
    border-color:#fed7aa;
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
    color:var(--muted);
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

  .workflow-step:last-child::before{ display:none; }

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
  .text-link:hover{ text-decoration:none; }

  .footer-note{
    padding:14px 16px;
    border:1px dashed var(--accent-border);
    border-radius:18px;
    background:var(--accent-surface);
    color:#7f1d1d;
    font-size:13px;
    line-height:1.65;
  }

  @media (max-width: 720px){
    .sec-hero{ padding:24px; }
    .sec-title{ font-size:30px; }
    .panel-head{ padding:18px 18px 0; }
    .panel-body{ padding:16px 18px 18px; }
  }
</style>

<div class="sec-db">
  <section class="sec-hero">
    <div class="sec-hero-inner">
      <div>
        <div class="sec-badge">
          <?= dash_icon('shield') ?>
          Security Head Dashboard
        </div>

        <h1 class="sec-title"><?= e($greet) ?>, <?= e($displayName) ?></h1>

        <p class="sec-sub">
          Oversee workforce attendance, review timekeeping records, and process approval requests for
          overtime, day-off changes, and reliever postings. Monitor payroll and analytics for full visibility
          across the workforce pipeline.
        </p>

        <div class="hero-pills">
          <div class="hero-pill">
            <?= dash_icon('shield') ?>
            Role: Security Head
          </div>
          <div class="hero-pill">
            <?= dash_icon('calendar') ?>
            <?= e($today) ?>
          </div>
          <div class="hero-pill">
            <?= dash_icon('alert') ?>
            <?= e($approvalMode) ?>
          </div>
        </div>
      </div>

      <div class="hero-summary">
        <div class="hero-card">
          <div class="hero-card-label">Pending approvals</div>
          <div class="hero-card-value"><?= e((string) $totalPendingApprovals) ?></div>
          <div class="hero-card-sub">Combined overtime, day-off, and reliever requests waiting for approval.</div>
        </div>

        <div class="hero-card">
          <div class="hero-card-label">Attendance signal</div>
          <div class="hero-card-value"><?= e($attendanceSignal) ?></div>
          <div class="hero-card-sub">Current state of attendance records available for review and timekeeping.</div>
        </div>

        <div class="hero-card">
          <div class="hero-card-label">Total manpower</div>
          <div class="hero-card-value"><?= e((string) $employees) ?></div>
          <div class="hero-card-sub">Total employees under security head oversight and workforce monitoring.</div>
        </div>
      </div>
    </div>
  </section>

  <section class="stats-grid">
    <a class="stat-card" href="<?= e(Response::url('/attendance/overtime?status=pending_bu_head')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Pending Overtime</div>
          <div class="stat-value"><?= e((string) $pendingOvertime) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('clock') ?></div>
      </div>
      <div class="stat-desc">
        Overtime requests awaiting security head review and approval.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/attendance/dayoff?status=pending')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Pending Day-Off</div>
          <div class="stat-value"><?= e((string) $pendingDayoff) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('calendar') ?></div>
      </div>
      <div class="stat-desc">
        Day-off change requests pending review and approval.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/attendance/reliever?status=pending')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Pending Reliever</div>
          <div class="stat-value"><?= e((string) $pendingReliever) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('users') ?></div>
      </div>
      <div class="stat-desc">
        Reliever posting requests waiting for security head approval.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/attendance')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Attendance Records</div>
          <div class="stat-value"><?= e((string) $attendanceRecords) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('file') ?></div>
      </div>
      <div class="stat-desc">
        Total attendance entries available for timekeeping review and oversight.
      </div>
    </a>
  </section>

  <section class="main-grid dashboard-workbench-grid">
    <div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Quick access</div>
          <h2 class="panel-title">Security head workbench</h2>
          <p class="panel-sub">Fast access to approval queues and attendance modules under security oversight.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="quick-grid">
          <a class="quick-card" href="<?= e(Response::url('/timekeeping')) ?>">
            <div class="quick-icon"><?= dash_icon('clock') ?></div>
            <div>
              <h3 class="quick-title">Timekeeping</h3>
              <div class="quick-text">
                Review timekeeping records and monitor daily attendance entries across the workforce.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/attendance/overtime?status=pending_bu_head')) ?>">
            <div class="quick-icon"><?= dash_icon('alert') ?></div>
            <div>
              <h3 class="quick-title">Overtime approvals</h3>
              <div class="quick-text">
                Review and process overtime requests pending security head approval.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/attendance/dayoff?status=pending')) ?>">
            <div class="quick-icon"><?= dash_icon('calendar') ?></div>
            <div>
              <h3 class="quick-title">Day-off approvals</h3>
              <div class="quick-text">
                Process day-off change requests and ensure scheduling accuracy.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/attendance/reliever?status=pending')) ?>">
            <div class="quick-icon"><?= dash_icon('users') ?></div>
            <div>
              <h3 class="quick-title">Reliever approvals</h3>
              <div class="quick-text">
                Approve or review reliever posting requests across assigned sites.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/payroll')) ?>">
            <div class="quick-icon"><?= dash_icon('money') ?></div>
            <div>
              <h3 class="quick-title">Payroll overview</h3>
              <div class="quick-text">
                Monitor payroll runs and track workforce compensation pipeline progress.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/employees')) ?>">
            <div class="quick-icon"><?= dash_icon('clipboard') ?></div>
            <div>
              <h3 class="quick-title">Employee records</h3>
              <div class="quick-text">
                Review employee information for accurate attendance and approval context.
              </div>
            </div>
          </a>
        </div>

        <div class="mini-strip" style="margin-top:14px;">
          <div class="mini-box">
            <div class="mini-label">Overtime Pending</div>
            <div class="mini-value"><?= e((string) $pendingOvertime) ?></div>
            <div class="mini-text">Overtime requests needing security head review.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">Day-off + Reliever</div>
            <div class="mini-value"><?= e((string) ($pendingDayoff + $pendingReliever)) ?></div>
            <div class="mini-text">Combined day-off and reliever requests pending.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">Payroll Runs</div>
            <div class="mini-value"><?= e((string) $payrollRuns) ?></div>
            <div class="mini-text">Total payroll runs visible for workforce oversight.</div>
          </div>
        </div>
      </div>
    </div>


  </section>


<button type="button" class="dashboard-help-fab" data-open-modal="securityHeadDashboardHelpModal" aria-label="Open dashboard guide">?</button>
<div class="modal-overlay" id="securityHeadDashboardHelpModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal dashboard-help-modal" aria-labelledby="securityHeadDashboardHelpModalTitle">
    <div class="modal-header">
      <div>
        <h2 class="modal-title" id="securityHeadDashboardHelpModalTitle">Security head dashboard guide</h2>
        <p>Attendance queue, oversight workflow, and reminders in one place.</p>
      </div>
      <button type="button" class="modal-close" data-close-modal aria-label="Close dashboard guide">&times;</button>
    </div>
    <div class="modal-body">
      <div class="dashboard-help-grid">
<div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Approvals</div>
          <h2 class="panel-title">Pending approval queue</h2>
          <p class="panel-sub">Workforce requests currently waiting for security head action.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="list">
          <div class="list-item">
            <div class="list-icon"><?= dash_icon('clock') ?></div>
            <div>
              <h3 class="item-title">Overtime requests</h3>
              <div class="item-text">
                Pending overtime approvals:
                <b><?= e((string) $pendingOvertime) ?></b>
                &bull; <a class="text-link" href="<?= e(Response::url('/attendance/overtime?status=pending_bu_head')) ?>">Review</a>
              </div>
            </div>
          </div>

          <div class="list-item">
            <div class="list-icon"><?= dash_icon('calendar') ?></div>
            <div>
              <h3 class="item-title">Day-off change requests</h3>
              <div class="item-text">
                Pending day-off approvals:
                <b><?= e((string) $pendingDayoff) ?></b>
                &bull; <a class="text-link" href="<?= e(Response::url('/attendance/dayoff?status=pending')) ?>">Review</a>
              </div>
            </div>
          </div>

          <div class="list-item">
            <div class="list-icon"><?= dash_icon('users') ?></div>
            <div>
              <h3 class="item-title">Reliever posting requests</h3>
              <div class="item-text">
                Pending reliever approvals:
                <b><?= e((string) $pendingReliever) ?></b>
                &bull; <a class="text-link" href="<?= e(Response::url('/attendance/reliever?status=pending')) ?>">Review</a>
              </div>
            </div>
          </div>
        </div>

        <div class="footer-note" style="margin-top:14px;">
          Security heads are responsible for approving workforce change requests and maintaining
          accurate timekeeping and attendance records across all assigned sites.
        </div>
      </div>
    </div>
      </div>
<section class="main-grid">
    <div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Security head flow</div>
          <h2 class="panel-title">Attendance oversight workflow</h2>
          <p class="panel-sub">Key steps in the security head's daily attendance and approval responsibilities.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="workflow">
          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">1. Review timekeeping records</h3>
            <div class="workflow-text">
              Start with daily timekeeping to verify attendance entries and identify any discrepancies.
            </div>
          </div>

          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">2. Process overtime requests</h3>
            <div class="workflow-text">
              Review submitted overtime requests and approve or reject based on operational needs.
            </div>
          </div>

          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">3. Handle day-off and reliever requests</h3>
            <div class="workflow-text">
              Approve day-off schedule changes and reliever postings to maintain site coverage.
            </div>
          </div>

          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">4. Monitor payroll and attendance alignment</h3>
            <div class="workflow-text">
              Cross-check attendance records and payroll runs to ensure workforce data accuracy.
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Checklist</div>
          <h2 class="panel-title">Security head reminders</h2>
          <p class="panel-sub">Daily checks to keep workforce attendance and approvals on track.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="checklist">
          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Clear pending approval queue daily</strong>
              <span>Process overtime, day-off, and reliever requests without letting them queue up.</span>
            </div>
          </div>

          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Verify timekeeping entries</strong>
              <span>Check that daily attendance entries are accurate and complete for all assigned personnel.</span>
            </div>
          </div>

          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Confirm reliever site coverage</strong>
              <span>Ensure reliever postings are correctly assigned and site coverage is maintained.</span>
            </div>
          </div>

          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Monitor workforce and payroll alignment</strong>
              <span>Review payroll and analytics to ensure workforce data matches attendance records.</span>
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
