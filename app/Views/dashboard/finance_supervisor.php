<?php
use App\Core\Response;

$u = $user ?? current_user();
$stats = $stats ?? [];
$role = $role ?? ($u['role'] ?? 'finance_supervisor');

$h = (int) date('H');
$greet = ($h < 12) ? 'Good morning' : (($h < 18) ? 'Good afternoon' : 'Good evening');

$displayName = $u['name'] ?? 'User';
$today = date('l, F j, Y');

$S = function (string $k, $default = 0) use ($stats) {
    return $stats[$k] ?? $default;
};

$employees         = (int) $S('employees', 0);
$attendanceRecords = (int) $S('attendance_records', 0);
$payrollRuns       = (int) $S('payroll_runs', 0);
$pendingFinanceAck = (int) $S('pending_finance_ack', 0);
$forwardedToBuHead = (int) $S('for_bu_approval', 0);
$pendingTaxApprovals = (int) $S('pending_tax_approval_requests', 0);
$pendingRateApprovals = (int) $S('pending_rate_approval_requests', 0);
$pendingPositionApprovals = (int) $S('pending_position_approval_requests', 0);
$pendingApprovalTransactions = (int) $S(
    'pending_finance_supervisor_approvals',
    $pendingTaxApprovals + $pendingRateApprovals + $pendingPositionApprovals
);

$supervisionQueue = $pendingFinanceAck + $forwardedToBuHead + $pendingApprovalTransactions;
$supervisionMode  = $supervisionQueue >= 12 ? 'Heavy supervision load' : ($supervisionQueue >= 5 ? 'Finance queue active' : 'Finance queue manageable');
$approvalSignal   = $pendingApprovalTransactions > 0 ? 'Approval transactions pending' : 'No approval transactions pending';
$visibilityTotal  = $employees + $payrollRuns;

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
        case 'arrow':
            return '<svg '.$common.'><path d="M5 12h14"></path><path d="M13 5l7 7-7 7"></path></svg>';
        case 'calculator':
            return '<svg '.$common.'><rect x="4" y="2" width="16" height="20" rx="2"></rect><path d="M8 6h8"></path><path d="M8 10h.01"></path><path d="M12 10h.01"></path><path d="M16 10h.01"></path><path d="M8 14h.01"></path><path d="M12 14h.01"></path><path d="M16 14h.01"></path><path d="M8 18h.01"></path><path d="M12 18h4"></path></svg>';
        case 'wallet':
            return '<svg '.$common.'><path d="M3 7h15a3 3 0 0 1 3 3v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z"></path><path d="M16 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2"></path><circle cx="16" cy="13" r="1"></circle></svg>';
        case 'briefcase':
            return '<svg '.$common.'><rect x="2" y="7" width="20" height="14" rx="2"></rect><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"></path><path d="M2 12h20"></path></svg>';
        case 'star':
            return '<svg '.$common.'><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>';
        default:
            return '<svg '.$common.'><circle cx="12" cy="12" r="9"></circle></svg>';
    }
}
?>

<style>
  .fsup-db{
    --accent:#7c3aed;
    --accent-2:#8b5cf6;
    --accent-3:#a78bfa;
    --accent-soft:#ede9fe;
    --accent-surface:#f5f3ff;
    --accent-border:#c4b5fd;
    --hero-from:#2e1065;
    --hero-mid:#3b0764;
    --hero-to:#4c1d95;
    --hero-glow:rgba(167,139,250,.22);
    --text:#0f172a;
    --muted:#64748b;
    --panel-border:rgba(15,23,42,.08);
    --page-tint:#f7f5ff;
    --shadow:0 18px 40px rgba(15,23,42,.08);
    display:grid;
    gap:20px;
  }

  .fsup-db,
  .fsup-db *{
    box-sizing:border-box;
  }

  .fsup-hero{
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

  .fsup-hero::before,
  .fsup-hero::after{
    content:"";
    position:absolute;
    pointer-events:none;
  }

  .fsup-hero::before{
    width:260px;
    height:260px;
    right:-90px;
    top:-100px;
    border-radius:999px;
    background:rgba(255,255,255,.05);
  }

  .fsup-hero::after{
    left:0;
    right:0;
    bottom:0;
    height:92px;
    background:linear-gradient(180deg, rgba(255,255,255,0), rgba(255,255,255,.05));
  }

  .fsup-hero-inner{
    position:relative;
    z-index:1;
    display:grid;
    grid-template-columns:minmax(0, 1.45fr) minmax(280px, .82fr);
    gap:18px;
    align-items:start;
  }

  @media (max-width: 980px){
    .fsup-hero-inner{ grid-template-columns:1fr; }
  }

  .fsup-badge{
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
    color:#ede9fe;
    backdrop-filter:blur(8px);
  }

  .fsup-title{
    margin:16px 0 8px;
    font-size:34px;
    line-height:1.05;
    letter-spacing:-.045em;
    font-weight:900;
    color:#fff;
  }

  .fsup-sub{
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
    background:linear-gradient(180deg, #ffffff 0%, #f7f5ff 100%);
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
    background:linear-gradient(180deg, #ffffff 0%, #f7f5ff 100%);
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
    background:linear-gradient(180deg, #fff, #f7f5ff);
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
    color:#4c1d95;
    font-size:13px;
    line-height:1.65;
  }

  @media (max-width: 720px){
    .fsup-hero{ padding:24px; }
    .fsup-title{ font-size:30px; }
    .panel-head{ padding:18px 18px 0; }
    .panel-body{ padding:16px 18px 18px; }
  }
</style>

<div class="fsup-db">
  <section class="fsup-hero">
    <div class="fsup-hero-inner">
      <div>
        <div class="fsup-badge">
          <?= dash_icon('star') ?>
          Finance Supervisor Dashboard
        </div>

        <h1 class="fsup-title"><?= e($greet) ?>, <?= e($displayName) ?></h1>

        <p class="fsup-sub">
          Oversee finance operations, monitor payroll queue progress, review analytics and compensation structures,
          and ensure accurate handoff of payroll runs from finance review through to BU Head approval.
        </p>

        <div class="hero-pills">
          <div class="hero-pill">
            <?= dash_icon('briefcase') ?>
            Role: Finance Supervisor
          </div>
          <div class="hero-pill">
            <?= dash_icon('calendar') ?>
            <?= e($today) ?>
          </div>
          <div class="hero-pill">
            <?= dash_icon('trend') ?>
            <?= e($supervisionMode) ?>
          </div>
        </div>
      </div>

      <div class="hero-summary">
        <div class="hero-card">
          <div class="hero-card-label">Supervision queue</div>
          <div class="hero-card-value"><?= e((string) $supervisionQueue) ?></div>
          <div class="hero-card-sub">Payroll handoffs plus tax, rate, and position approval transactions waiting for review.</div>
        </div>

        <div class="hero-card">
          <div class="hero-card-label">Approval signal</div>
          <div class="hero-card-value"><?= e($approvalSignal) ?></div>
          <div class="hero-card-sub">Current status of Finance Supervisor approval queues for master data changes.</div>
        </div>

        <div class="hero-card">
          <div class="hero-card-label">Visible records</div>
          <div class="hero-card-value"><?= e((string) $visibilityTotal) ?></div>
          <div class="hero-card-sub">Combined manpower and payroll records under finance supervisor oversight.</div>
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
        Total manpower records visible for validation and finance scope review.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/payroll/analytics')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">For Acknowledgement</div>
          <div class="stat-value"><?= e((string) $pendingFinanceAck) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('file') ?></div>
      </div>
      <div class="stat-desc">
        Payroll runs currently awaiting finance review and acknowledgement before forwarding.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/payroll/analytics')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Forwarded to BU Head</div>
          <div class="stat-value"><?= e((string) $forwardedToBuHead) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('check') ?></div>
      </div>
      <div class="stat-desc">
        Runs that have passed finance review and are now waiting for BU Head approval.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/taxes')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Tax Approvals</div>
          <div class="stat-value"><?= e((string) $pendingTaxApprovals) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('calculator') ?></div>
      </div>
      <div class="stat-desc">
        Tax setting changes submitted by finance and waiting for supervisor approval.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/rates')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Rate Approvals</div>
          <div class="stat-value"><?= e((string) $pendingRateApprovals) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('money') ?></div>
      </div>
      <div class="stat-desc">
        Payroll multiplier changes pending review before they become active rates.
      </div>
    </a>

    <a class="stat-card" href="<?= e(Response::url('/position')) ?>">
      <div class="stat-top">
        <div>
          <div class="stat-label">Position Approvals</div>
          <div class="stat-value"><?= e((string) $pendingPositionApprovals) ?></div>
        </div>
        <div class="stat-icon"><?= dash_icon('briefcase') ?></div>
      </div>
      <div class="stat-desc">
        Position and designation requests waiting for finance supervisor action.
      </div>
    </a>
  </section>

  <section class="main-grid dashboard-workbench-grid">
    <div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Quick access</div>
          <h2 class="panel-title">Finance supervisor workbench</h2>
          <p class="panel-sub">Fast access to the main modules under finance supervisor oversight.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="quick-grid">
          <a class="quick-card" href="<?= e(Response::url('/payroll/analytics')) ?>">
            <div class="quick-icon"><?= dash_icon('file') ?></div>
            <div>
              <h3 class="quick-title">Review payroll progress</h3>
              <div class="quick-text">
                Monitor payroll movement through analytics without opening voucher records.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/payroll/analytics')) ?>">
            <div class="quick-icon"><?= dash_icon('trend') ?></div>
            <div>
              <h3 class="quick-title">Payroll analytics</h3>
              <div class="quick-text">
                Review payroll analytics and reports for finance supervisory oversight.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/rates')) ?>">
            <div class="quick-icon"><?= dash_icon('money') ?></div>
            <div>
              <h3 class="quick-title">Compensation rates</h3>
              <div class="quick-text">
                Review and oversee compensation rate structures applied across payroll runs.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/taxes')) ?>">
            <div class="quick-icon"><?= dash_icon('calculator') ?></div>
            <div>
              <h3 class="quick-title">Tax configurations</h3>
              <div class="quick-text">
                Monitor tax settings and ensure deductions are correctly applied in payroll.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/position')) ?>">
            <div class="quick-icon"><?= dash_icon('briefcase') ?></div>
            <div>
              <h3 class="quick-title">Positions</h3>
              <div class="quick-text">
                Review position records and ensure accurate role-based pay alignment.
              </div>
            </div>
          </a>

          <a class="quick-card" href="<?= e(Response::url('/employees')) ?>">
            <div class="quick-icon"><?= dash_icon('users') ?></div>
            <div>
              <h3 class="quick-title">Employee records</h3>
              <div class="quick-text">
                Verify manpower data that informs payroll scope and finance validation checks.
              </div>
            </div>
          </a>
        </div>

        <div class="mini-strip" style="margin-top:14px;">
          <div class="mini-box">
            <div class="mini-label">For Finance Review</div>
            <div class="mini-value"><?= e((string) $pendingFinanceAck) ?></div>
            <div class="mini-text">Payroll runs awaiting finance acknowledgement.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">To BU Head</div>
            <div class="mini-value"><?= e((string) $forwardedToBuHead) ?></div>
            <div class="mini-text">Finance-approved runs forwarded for BU Head approval.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">Total Payroll Runs</div>
            <div class="mini-value"><?= e((string) $payrollRuns) ?></div>
            <div class="mini-text">Overall payroll activity visible to finance supervisors.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">Approval Transactions</div>
            <div class="mini-value"><?= e((string) $pendingApprovalTransactions) ?></div>
            <div class="mini-text">Tax, rate, and position requests waiting for action.</div>
          </div>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Approvals</div>
          <h2 class="panel-title">Approval transaction queue</h2>
          <p class="panel-sub">Direct links to Finance Supervisor approval work for taxes, payroll rates, and positions.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="list">
          <a class="list-item" href="<?= e(Response::url('/taxes')) ?>" style="text-decoration:none; color:inherit;">
            <div class="list-icon"><?= dash_icon('calculator') ?></div>
            <div>
              <h3 class="item-title">Tax setting approvals</h3>
              <div class="item-text">
                Pending tax changes:
                <b><?= e((string) $pendingTaxApprovals) ?></b>
              </div>
            </div>
          </a>

          <a class="list-item" href="<?= e(Response::url('/rates')) ?>" style="text-decoration:none; color:inherit;">
            <div class="list-icon"><?= dash_icon('money') ?></div>
            <div>
              <h3 class="item-title">Payroll rate approvals</h3>
              <div class="item-text">
                Pending multiplier changes:
                <b><?= e((string) $pendingRateApprovals) ?></b>
              </div>
            </div>
          </a>

          <a class="list-item" href="<?= e(Response::url('/position')) ?>" style="text-decoration:none; color:inherit;">
            <div class="list-icon"><?= dash_icon('briefcase') ?></div>
            <div>
              <h3 class="item-title">Position approvals</h3>
              <div class="item-text">
                Pending position/designation requests:
                <b><?= e((string) $pendingPositionApprovals) ?></b>
              </div>
            </div>
          </a>
        </div>

        <div class="footer-note" style="margin-top:14px;">
          Total pending Finance Supervisor approval transactions:
          <b><?= e((string) $pendingApprovalTransactions) ?></b>.
        </div>
      </div>
    </div>

  </section>


<button type="button" class="dashboard-help-fab" data-open-modal="financeSupervisorDashboardHelpModal" aria-label="Open dashboard guide">?</button>
<div class="modal-overlay" id="financeSupervisorDashboardHelpModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal dashboard-help-modal" aria-labelledby="financeSupervisorDashboardHelpModalTitle">
    <div class="modal-header">
      <div>
        <h2 class="modal-title" id="financeSupervisorDashboardHelpModalTitle">Finance supervisor guide</h2>
        <p>Supervisor queue, oversight workflow, and reminders in one place.</p>
      </div>
      <button type="button" class="modal-close" data-close-modal aria-label="Close dashboard guide">&times;</button>
    </div>
    <div class="modal-body">
      <div class="dashboard-help-grid">
<div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Queue</div>
          <h2 class="panel-title">Finance action queue</h2>
          <p class="panel-sub">Payroll items under finance supervisor monitoring and oversight.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="list">
          <div class="list-item">
            <div class="list-icon"><?= dash_icon('file') ?></div>
            <div>
              <h3 class="item-title">Runs pending finance acknowledgement</h3>
              <div class="item-text">
                Awaiting finance review:
                <b><?= e((string) $pendingFinanceAck) ?></b>
                &bull; <a class="text-link" href="<?= e(Response::url('/payroll/analytics')) ?>">Open Analytics</a>
              </div>
            </div>
          </div>

          <div class="list-item">
            <div class="list-icon"><?= dash_icon('check') ?></div>
            <div>
              <h3 class="item-title">Runs forwarded to BU Head</h3>
              <div class="item-text">
                Finance-approved and pending BU Head sign-off:
                <b><?= e((string) $forwardedToBuHead) ?></b>
                &bull; <a class="text-link" href="<?= e(Response::url('/payroll/analytics')) ?>">Track Progress</a>
              </div>
            </div>
          </div>

          <div class="list-item">
            <div class="list-icon"><?= dash_icon('money') ?></div>
            <div>
              <h3 class="item-title">Total payroll activity</h3>
              <div class="item-text">
                All payroll runs in the system:
                <b><?= e((string) $payrollRuns) ?></b>
                &bull; <a class="text-link" href="<?= e(Response::url('/payroll/analytics')) ?>">View Analytics</a>
              </div>
            </div>
          </div>

          <div class="list-item">
            <div class="list-icon"><?= dash_icon('calculator') ?></div>
            <div>
              <h3 class="item-title">Tax approvals</h3>
              <div class="item-text">
                Tax setting requests waiting for Finance Supervisor action:
                <b><?= e((string) $pendingTaxApprovals) ?></b>
                &bull; <a class="text-link" href="<?= e(Response::url('/taxes')) ?>">Open Taxes</a>
              </div>
            </div>
          </div>

          <div class="list-item">
            <div class="list-icon"><?= dash_icon('money') ?></div>
            <div>
              <h3 class="item-title">Payroll rate approvals</h3>
              <div class="item-text">
                Payroll multiplier requests waiting for Finance Supervisor action:
                <b><?= e((string) $pendingRateApprovals) ?></b>
                &bull; <a class="text-link" href="<?= e(Response::url('/rates')) ?>">Open Rates</a>
              </div>
            </div>
          </div>

          <div class="list-item">
            <div class="list-icon"><?= dash_icon('briefcase') ?></div>
            <div>
              <h3 class="item-title">Position approvals</h3>
              <div class="item-text">
                Position/designation requests waiting for Finance Supervisor action:
                <b><?= e((string) $pendingPositionApprovals) ?></b>
                &bull; <a class="text-link" href="<?= e(Response::url('/position')) ?>">Open Positions</a>
              </div>
            </div>
          </div>
        </div>

        <div class="footer-note" style="margin-top:14px;">
          Finance supervisors oversee the full finance review pipeline — from acknowledgement through BU Head
          handoff — and hold visibility across payroll analytics, rates, taxes, and position structures.
        </div>
      </div>
    </div>
      </div>
<section class="main-grid">
    <div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Finance supervisor flow</div>
          <h2 class="panel-title">Supervisory oversight workflow</h2>
          <p class="panel-sub">Key steps in the finance supervisor's payroll and compensation oversight role.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="workflow">
          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">1. Monitor finance acknowledgement queue</h3>
            <div class="workflow-text">
              Track payroll runs awaiting finance review and ensure timely acknowledgement by the finance team.
            </div>
          </div>

          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">2. Validate payroll analytics and reports</h3>
            <div class="workflow-text">
              Review payroll analytics to verify accuracy of totals, deductions, and compensation figures.
            </div>
          </div>

          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">3. Oversee rates, taxes, and positions</h3>
            <div class="workflow-text">
              Confirm that compensation rates, tax configurations, and position pay structures are correctly maintained.
            </div>
          </div>

          <div class="workflow-step">
            <div class="workflow-bullet"></div>
            <h3 class="workflow-title">4. Track BU Head handoff progress</h3>
            <div class="workflow-text">
              Monitor runs forwarded from finance to BU Head and ensure the approval pipeline stays unblocked.
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div>
          <div class="section-eyebrow">Checklist</div>
          <h2 class="panel-title">Supervisor reminders</h2>
          <p class="panel-sub">Oversight checks to keep payroll accurate under finance supervisor review.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="checklist">
          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Monitor finance acknowledgement queue</strong>
              <span>Ensure payroll runs in the finance queue are being processed without delay.</span>
            </div>
          </div>

          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Verify rates and tax configurations</strong>
              <span>Confirm compensation rates and tax deduction settings match current standards.</span>
            </div>
          </div>

          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Cross-check analytics against payroll runs</strong>
              <span>Use payroll analytics to validate that run totals align with expected figures.</span>
            </div>
          </div>

          <div class="check-item">
            <div class="check-mark"><?= dash_icon('check') ?></div>
            <div class="check-copy">
              <strong>Confirm BU Head pipeline is moving</strong>
              <span>Verify forwarded runs are progressing through BU Head approval without stalling.</span>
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
