<?php
use App\Core\Response;

$u = current_user();
$stats = $stats ?? [];

$h = (int)date('H');
$greet = ($h < 12) ? 'Good morning' : (($h < 18) ? 'Good afternoon' : 'Good evening');

$displayName = $u['name'] ?? 'User';
$role = $u['role'] ?? '';
$today = date('l, F j, Y');

// Safe stats helper
$S = function(string $k, $default = 0) use ($stats){
  return $stats[$k] ?? $default;
};

// Small inline icons
function dash_icon(string $name): string {
  $common = 'width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
  switch ($name) {
    case 'users': return '<svg '.$common.'><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>';
    case 'clock': return '<svg '.$common.'><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 3"></path></svg>';
    case 'calendar': return '<svg '.$common.'><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4"></path><path d="M8 2v4"></path><path d="M3 10h18"></path></svg>';
    case 'money': return '<svg '.$common.'><rect x="2" y="6" width="20" height="12" rx="2"></rect><circle cx="12" cy="12" r="2"></circle><path d="M6 10h.01"></path><path d="M18 14h.01"></path></svg>';
    case 'file': return '<svg '.$common.'><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6"></path></svg>';
    case 'alert': return '<svg '.$common.'><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><path d="M12 9v4"></path><path d="M12 17h.01"></path></svg>';
    case 'inbox': return '<svg '.$common.'><path d="M22 12h-6l-2 3h-4l-2-3H2"></path><path d="M5 12V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v7"></path><path d="M5 12l-3 6h20l-3-6"></path></svg>';
    default: return '<svg '.$common.'><circle cx="12" cy="12" r="9"></circle></svg>';
  }
}
?>

<style>
/* ===== HERO ===== */
.dash-hero{
  display:flex;
  align-items:flex-start;
  justify-content:space-between;
  gap:16px;
  margin-bottom:18px;
  flex-wrap:wrap;
}
.dash-title{
  margin:0;
  font-size:28px;
  font-weight:900;
  letter-spacing:-.02em;
}
.dash-sub{
  margin-top:6px;
  color:var(--muted);
  font-size:14px;
  line-height:1.55;
}
.hero-meta{
  display:flex;
  gap:10px;
  align-items:center;
  flex-wrap:wrap;
}
.pill{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:8px 12px;
  border-radius:999px;
  border:1px solid var(--line);
  background:#fff;
  font-size:12px;
  font-weight:900;
  color:#0f172a;
}
.pill .dot{
  width:9px;height:9px;border-radius:99px;
  background:var(--accent);
  box-shadow:0 0 0 3px rgba(0,47,170,.12);
}

/* ===== GRID ===== */
.dash-grid{
  display:grid;
  grid-template-columns: 1.3fr .7fr;
  gap:14px;
  align-items:start;
}
@media (max-width: 980px){
  .dash-grid{ grid-template-columns:1fr; }
}

/* ===== STATS CARDS ===== */
.stats{
  display:grid;
  grid-template-columns: repeat(4, minmax(0,1fr));
  gap:12px;
}
@media (max-width: 1100px){
  .stats{ grid-template-columns: repeat(2, minmax(0,1fr)); }
}
@media (max-width: 520px){
  .stats{ grid-template-columns: 1fr; }
}
.stat{
  border:1px solid var(--line);
  background:#fff;
  border-radius:16px;
  padding:14px;
}
.stat-top{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
}
.stat-ico{
  width:38px;height:38px;border-radius:14px;
  display:grid;place-items:center;
  background:var(--accent-soft);
  border:1px solid rgba(0, 47, 170, .22);
  color:var(--accent);
}
.stat-label{
  color:var(--muted);
  font-size:12px;
  font-weight:900;
  text-transform:uppercase;
  letter-spacing:.08em;
}
.stat-val{
  font-size:24px;
  font-weight:900;
  margin-top:6px;
  line-height:1.1;
}
.stat-link{
  display:inline-flex;
  margin-top:10px;
  font-size:12px;
  font-weight:900;
  color:var(--accent);
  text-decoration:none;
}
.stat-link:hover{ text-decoration:underline; }

/* ===== PROCESS STEPS ===== */
.steps{
  display:grid;
  grid-template-columns: 1fr 1fr;
  gap:12px;
  margin-top:14px;
}
@media (max-width: 740px){
  .steps{ grid-template-columns:1fr; }
}
.step{
  border:1px solid var(--line);
  border-radius:16px;
  background:#fff;
  padding:14px;
}
.step-top{
  display:flex;
  align-items:center;
  gap:10px;
}
.step-ico{
  width:36px;height:36px;border-radius:14px;
  display:grid;place-items:center;
  background:#f1f5f9;
  border:1px solid #e2e8f0;
  color:#111827;
  flex:0 0 auto;
  font-weight:900;
  font-size:12px;
}
.step-title{ font-weight:900; font-size:13px; }
.step-desc{
  margin-top:3px;
  font-size:12px;
  color:var(--muted);
  line-height:1.45;
}

/* ===== RIGHT SIDE: Queue + Alerts ===== */
.queue{
  display:flex;
  flex-direction:column;
  gap:10px;
  margin-bottom:14px;
}
.queue-item{
  display:flex;
  align-items:flex-start;
  gap:10px;
  padding:12px;
  border-radius:14px;
  border:1px solid var(--line);
  background:#fff;
}
.queue-item .qico{
  width:34px;height:34px;
  border-radius:12px;
  display:grid;place-items:center;
  background:var(--accent-soft);
  border:1px solid rgba(0, 47, 170, .22);
  color:var(--accent);
  flex:0 0 auto;
}
.queue-item .qtitle{
  font-weight:900;
  font-size:13px;
  line-height:1.2;
}
.queue-item .qdesc{
  margin-top:3px;
  font-size:12px;
  color:var(--muted);
  line-height:1.45;
}
.queue-item a{
  color:var(--accent);
  text-decoration:none;
  font-weight:900;
}
.queue-item a:hover{ text-decoration:underline; }

/* Alerts */
.alerts{
  display:flex;
  flex-direction:column;
  gap:10px;
}
.alert{
  display:flex;
  gap:10px;
  padding:12px;
  border-radius:14px;
  border:1px solid var(--line);
  background:#fff;
}
.alert .aico{
  width:34px;height:34px;
  border-radius:12px;
  display:grid;place-items:center;
  background:#fff7ed;
  border:1px solid rgba(234, 88, 12, .20);
  color:#ea580c;
  flex:0 0 auto;
}
.alert .atitle{
  font-weight:900;
  font-size:13px;
  line-height:1.2;
}
.alert .adesc{
  margin-top:3px;
  font-size:12px;
  color:var(--muted);
  line-height:1.45;
}
.alert a{
  color:var(--accent);
  text-decoration:none;
  font-weight:900;
  margin-left:6px;
}
.alert a:hover{ text-decoration:underline; }
</style>

<div class="dash-hero">
  <div>
    <h1 class="dash-title"><?= e($greet) ?>, <?= e($displayName) ?> 👋</h1>
    <div class="dash-sub">
      Welcome back to the payroll system. Here’s your activity overview for today.
    </div>
  </div>
  <div class="hero-meta">
    <span class="pill"><span class="dot"></span><?= e(ucfirst($role)) ?></span>
    <span class="pill"><?= e($today) ?></span>
  </div>
</div>

<div class="dash-grid">

  <!-- LEFT -->
  <div>
    <div class="stats">
      <div class="stat">
        <div class="stat-top">
          <div>
            <div class="stat-label">Employees</div>
            <div class="stat-val"><?= e((string)$S('employees', 0)) ?></div>
          </div>
          <div class="stat-ico"><?= dash_icon('users') ?></div>
        </div>
        <a class="stat-link" href="<?= e(Response::url('/employees')) ?>">Open Employees →</a>
      </div>

      <div class="stat">
        <div class="stat-top">
          <div>
            <div class="stat-label">Attendance Records</div>
            <div class="stat-val"><?= e((string)$S('attendance_records', 0)) ?></div>
          </div>
          <div class="stat-ico"><?= dash_icon('clock') ?></div>
        </div>
        <a class="stat-link" href="<?= e(Response::url('/attendance')) ?>">Open Attendance →</a>
      </div>

      <div class="stat">
        <div class="stat-top">
          <div>
            <div class="stat-label">Leaves</div>
            <div class="stat-val"><?= e((string)$S('leaves', 0)) ?></div>
          </div>
          <div class="stat-ico"><?= dash_icon('calendar') ?></div>
        </div>
        <a class="stat-link" href="<?= e(Response::url('/leaves')) ?>">Open Leaves →</a>
      </div>

      <div class="stat">
        <div class="stat-top">
          <div>
            <div class="stat-label">Payroll Runs</div>
            <div class="stat-val"><?= e((string)$S('payroll_runs', 0)) ?></div>
          </div>
          <div class="stat-ico"><?= dash_icon('money') ?></div>
        </div>
        <a class="stat-link" href="<?= e(Response::url('/payroll')) ?>">Open Payroll →</a>
      </div>
    </div>

    <div class="steps">
      <div class="step">
        <div class="step-top">
          <div class="step-ico">1</div>
          <div>
            <div class="step-title">Attendance & OT</div>
            <div class="step-desc">Import logs, validate punches, and approve OT when needed.</div>
          </div>
        </div>
      </div>
      <div class="step">
        <div class="step-top">
          <div class="step-ico">2</div>
          <div>
            <div class="step-title">Leaves & Holidays</div>
            <div class="step-desc">Approve leaves and ensure holiday calendar is accurate.</div>
          </div>
        </div>
      </div>
      <div class="step">
        <div class="step-top">
          <div class="step-ico">3</div>
          <div>
            <div class="step-title">Payroll Run</div>
            <div class="step-desc">Generate payroll, review, and submit for approval workflow.</div>
          </div>
        </div>
      </div>
      <div class="step">
        <div class="step-top">
          <div class="step-ico">4</div>
          <div>
            <div class="step-title">Approval Workflow</div>
            <div class="step-desc">Submission → agency receive → finance acknowledge → finalize.</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- RIGHT: Role-based Queue + Alerts -->
  <div>
    <div class="card" style="margin-bottom:14px;">
      <h3 class="card-title">My Queue</h3>

      <div class="queue">

        <?php if (function_exists('is_role') && is_role('admin','operator')): ?>
          <div class="queue-item">
            <div class="qico"><?= dash_icon('inbox') ?></div>
            <div>
              <div class="qtitle">Pending payroll submissions</div>
              <div class="qdesc">
                For review and forwarding. Count: <b><?= e((string)$S('pending_submit', $S('payroll_pending_submit', 0))) ?></b>
                • <a href="<?= e(Response::url('/payroll')) ?>">Open Payroll</a>
              </div>
            </div>
          </div>

        <?php elseif (function_exists('is_role') && is_role('agency')): ?>
          <div class="queue-item">
            <div class="qico"><?= dash_icon('inbox') ?></div>
            <div>
              <div class="qtitle">Payroll runs to receive</div>
              <div class="qdesc">
                Waiting for agency receive. Count: <b><?= e((string)$S('pending_agency_receive', 0)) ?></b>
                • <a href="<?= e(Response::url('/payroll')) ?>">Open Payroll</a>
              </div>
            </div>
          </div>

        <?php elseif (function_exists('is_role') && is_role('finance')): ?>
          <div class="queue-item">
            <div class="qico"><?= dash_icon('inbox') ?></div>
            <div>
              <div class="qtitle">For finance acknowledgement</div>
              <div class="qdesc">
                Count: <b><?= e((string)$S('pending_finance_ack', 0)) ?></b>
                • <a href="<?= e(Response::url('/payroll')) ?>">Review Payroll</a>
              </div>
            </div>
          </div>

          <div class="queue-item">
            <div class="qico"><?= dash_icon('money') ?></div>
            <div>
              <div class="qtitle">Ready to finalize</div>
              <div class="qdesc">
                Count: <b><?= e((string)$S('pending_finalize', 0)) ?></b>
                • <a href="<?= e(Response::url('/payroll')) ?>">Finalize Runs</a>
              </div>
            </div>
          </div>

        <?php else: ?>
          <div class="queue-item">
            <div class="qico"><?= dash_icon('inbox') ?></div>
            <div>
              <div class="qtitle">No queued items</div>
              <div class="qdesc">You have no pending actions right now.</div>
            </div>
          </div>
        <?php endif; ?>

      </div>
    </div>

    <div class="card">
      <h3 class="card-title">Alerts & Reminders</h3>

      <div class="alerts">

        <?php if (function_exists('is_role') && is_role('agency')): ?>
          <div class="alert">
            <div class="aico"><?= dash_icon('alert') ?></div>
            <div>
              <div class="atitle">Validate attendance submissions</div>
              <div class="adesc">
                Check missing logs and late punches for your deployed employees.
                <a href="<?= e(Response::url('/attendance')) ?>">Open Attendance</a>
              </div>
            </div>
          </div>

          <div class="alert">
            <div class="aico"><?= dash_icon('calendar') ?></div>
            <div>
              <div class="atitle">Review leave requests</div>
              <div class="adesc">
                You have <b><?= e((string)$S('pending_leaves', 0)) ?></b> pending leave request(s).
                <a href="<?= e(Response::url('/leaves')) ?>">Open Leaves</a>
              </div>
            </div>
          </div>

          <div class="alert">
            <div class="aico"><?= dash_icon('money') ?></div>
            <div>
              <div class="atitle">Review payroll runs</div>
              <div class="adesc">
                You currently have <b><?= e((string)$S('payroll_runs', 0)) ?></b> payroll run(s) for your agency.
                <a href="<?= e(Response::url('/payroll')) ?>">Go to Payroll</a>
              </div>
            </div>
          </div>

        <?php elseif (function_exists('is_role') && is_role('finance')): ?>
          <div class="alert">
            <div class="aico"><?= dash_icon('alert') ?></div>
            <div>
              <div class="atitle">Validate attendance before releasing payroll</div>
              <div class="adesc">
                Ensure attendance/OT is clean before finance acknowledgement & finalization.
                <a href="<?= e(Response::url('/attendance')) ?>">Open Attendance</a>
              </div>
            </div>
          </div>

          <div class="alert">
            <div class="aico"><?= dash_icon('money') ?></div>
            <div>
              <div class="atitle">Finance processing</div>
              <div class="adesc">
                Pending acknowledgement: <b><?= e((string)$S('pending_finance_ack', 0)) ?></b> •
                Ready to finalize: <b><?= e((string)$S('pending_finalize', 0)) ?></b>.
                <a href="<?= e(Response::url('/payroll')) ?>">Go to Payroll</a>
              </div>
            </div>
          </div>

        <?php else: ?>
          <div class="alert">
            <div class="aico"><?= dash_icon('alert') ?></div>
            <div>
              <div class="atitle">Validate attendance before payroll</div>
              <div class="adesc">
                Check missing logs, late punches, and ensure ZKTeco imports are clean.
                <a href="<?= e(Response::url('/attendance')) ?>">Open Attendance</a>
              </div>
            </div>
          </div>

          <div class="alert">
            <div class="aico"><?= dash_icon('calendar') ?></div>
            <div>
              <div class="atitle">Keep holidays updated</div>
              <div class="adesc">
                Holiday pay depends on accurate calendar entries.
                <a href="<?= e(Response::url('/holidays')) ?>">Manage Holidays</a>
              </div>
            </div>
          </div>

          <div class="alert">
            <div class="aico"><?= dash_icon('money') ?></div>
            <div>
              <div class="atitle">Review payroll runs</div>
              <div class="adesc">
                You currently have <b><?= e((string)$S('payroll_runs', 0)) ?></b> payroll runs in the system.
                <a href="<?= e(Response::url('/payroll')) ?>">Go to Payroll</a>
              </div>
            </div>
          </div>
        <?php endif; ?>

      </div>

    </div>
  </div>

</div>