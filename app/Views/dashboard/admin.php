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
        default:
            return '<svg '.$common.'><circle cx="12" cy="12" r="9"></circle></svg>';
    }
}
?>

<style>
  .db{
    display:grid;
    gap:18px;
  }

  .db-hero{
    position:relative;
    overflow:hidden;
    border:1px solid rgba(15,23,42,.08);
    border-radius:24px;
    background:
      radial-gradient(circle at top right, rgba(59,130,246,.20), transparent 28%),
      linear-gradient(135deg, #0f172a 0%, #111827 55%, #1e293b 100%);
    color:#fff;
    padding:28px;
    box-shadow:0 18px 40px rgba(15,23,42,.10);
  }

  .db-hero::after{
    content:"";
    position:absolute;
    right:-40px;
    top:-40px;
    width:180px;
    height:180px;
    border-radius:999px;
    background:rgba(255,255,255,.05);
  }

  .db-hero-inner{
    position:relative;
    z-index:1;
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:20px;
    flex-wrap:wrap;
  }

  .db-hero-copy{
    max-width:760px;
  }

  .db-badge{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:8px 12px;
    border-radius:999px;
    background:rgba(255,255,255,.08);
    border:1px solid rgba(255,255,255,.10);
    font-size:11px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:#dbeafe;
  }

  .db-title{
    margin:14px 0 8px;
    font-size:34px;
    line-height:1.05;
    letter-spacing:-.04em;
    font-weight:900;
    color:#fff;
  }

  .db-sub{
    margin:0;
    max-width:700px;
    font-size:14px;
    line-height:1.7;
    color:rgba(255,255,255,.78);
  }

  .db-meta{
    display:grid;
    gap:10px;
    min-width:250px;
  }

  .db-meta-card{
    border:1px solid rgba(255,255,255,.12);
    border-radius:18px;
    background:rgba(255,255,255,.06);
    padding:14px 16px;
  }

  .db-meta-label{
    font-size:11px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:rgba(255,255,255,.62);
    margin-bottom:6px;
  }

  .db-meta-value{
    font-size:14px;
    font-weight:800;
    color:#fff;
  }

  .kpi-grid{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:14px;
    align-items:stretch;
  }

  @media (max-width: 1200px){
    .kpi-grid{
      grid-template-columns:repeat(2, minmax(0, 1fr));
    }
  }

  @media (max-width: 720px){
    .kpi-grid{
      grid-template-columns:1fr;
    }
  }

  .kpi{
    border:1px solid rgba(15,23,42,.08);
    border-radius:20px;
    background:#fff;
    padding:18px;
    box-shadow:0 8px 20px rgba(15,23,42,.04);
    transition:transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    display:flex;
    flex-direction:column;
    min-height:100%;
  }

  .kpi:hover{
    transform:translateY(-2px);
    box-shadow:0 16px 30px rgba(15,23,42,.07);
    border-color:rgba(37,99,235,.20);
  }

  .kpi-top{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:12px;
  }

  .kpi-label{
    font-size:11px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:#64748b;
  }

  .kpi-value{
    margin-top:8px;
    font-size:38px;
    line-height:1;
    font-weight:900;
    letter-spacing:-.04em;
    color:#0f172a;
  }

  .kpi-desc{
    margin-top:10px;
    font-size:13px;
    line-height:1.6;
    color:#64748b;
    min-height:62px;
  }

  .kpi-icon{
    width:46px;
    height:46px;
    border-radius:14px;
    display:grid;
    place-items:center;
    background:#eff6ff;
    color:#2563eb;
    border:1px solid #bfdbfe;
    flex:0 0 auto;
  }

  .kpi-link{
    display:inline-flex;
    align-items:center;
    gap:8px;
    margin-top:auto;
    padding-top:14px;
    text-decoration:none;
    font-size:12px;
    font-weight:900;
    color:#2563eb;
  }

  .kpi-link:hover{
    text-decoration:underline;
  }

  .layout-grid{
    display:grid;
    grid-template-columns:1.25fr .95fr;
    gap:18px;
    align-items:start;
  }

  @media (max-width: 980px){
    .layout-grid{
      grid-template-columns:1fr;
    }
  }

  .panel{
    border:1px solid rgba(15,23,42,.08);
    border-radius:22px;
    background:#fff;
    box-shadow:0 8px 20px rgba(15,23,42,.04);
    overflow:hidden;
  }

  .panel-head{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:12px;
    padding:20px 20px 0;
    flex-wrap:wrap;
  }

  .panel-title{
    margin:0;
    font-size:20px;
    font-weight:900;
    letter-spacing:-.02em;
    color:#0f172a;
  }

  .panel-sub{
    margin:6px 0 0;
    font-size:13px;
    line-height:1.6;
    color:#64748b;
  }

  .panel-body{
    padding:18px 20px 20px;
  }

  .action-list{
    display:grid;
    gap:12px;
  }

  .action{
    display:flex;
    align-items:flex-start;
    gap:12px;
    border:1px solid rgba(15,23,42,.08);
    border-radius:18px;
    background:#fff;
    padding:14px;
  }

  .action-icon{
    width:42px;
    height:42px;
    border-radius:14px;
    display:grid;
    place-items:center;
    flex:0 0 auto;
  }

  .action-icon.queue{
    background:#eff6ff;
    color:#2563eb;
    border:1px solid #bfdbfe;
  }

  .action-icon.alert{
    background:#fff7ed;
    color:#ea580c;
    border:1px solid #fed7aa;
  }

  .action-title{
    margin:0;
    font-size:15px;
    font-weight:900;
    line-height:1.35;
    color:#0f172a;
  }

  .action-text{
    margin-top:5px;
    font-size:13px;
    line-height:1.65;
    color:#64748b;
  }

  .action-text a{
    color:#2563eb;
    font-weight:900;
    text-decoration:none;
  }

  .action-text a:hover{
    text-decoration:underline;
  }

  .mini-strip{
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:12px;
  }

  @media (max-width: 760px){
    .mini-strip{
      grid-template-columns:1fr;
    }
  }

  .mini-box{
    border:1px solid rgba(15,23,42,.08);
    border-radius:16px;
    background:#f8fafc;
    padding:14px;
  }

  .mini-label{
    font-size:11px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:#64748b;
  }

  .mini-value{
    margin-top:6px;
    font-size:24px;
    line-height:1;
    font-weight:900;
    color:#0f172a;
  }

  .mini-text{
    margin-top:6px;
    font-size:12px;
    line-height:1.55;
    color:#64748b;
  }
</style>

<div class="db">
  <section class="db-hero">
    <div class="db-hero-inner">
      <div class="db-hero-copy">
        <div class="db-badge">
          <?= dash_icon('spark') ?>
          Admin Dashboard
        </div>

        <h1 class="db-title"><?= e($greet) ?>, <?= e($displayName) ?></h1>
        <p class="db-sub">
          This dashboard gives you a full system-wide operational view across manpower, attendance,
          leaves, payroll workflow, submissions, review stages, and final processing queues.
        </p>
      </div>

      <div class="db-meta">
        <div class="db-meta-card">
          <div class="db-meta-label">Role</div>
          <div class="db-meta-value">Admin</div>
        </div>
        <div class="db-meta-card">
          <div class="db-meta-label">Date</div>
          <div class="db-meta-value"><?= e($today) ?></div>
        </div>
      </div>
    </div>
  </section>

  <section class="kpi-grid">
    <article class="kpi">
      <div class="kpi-top">
        <div>
          <div class="kpi-label">Employees</div>
          <div class="kpi-value"><?= e((string) $S('employees', 0)) ?></div>
          <div class="kpi-desc">Total employee and manpower records currently tracked across the system.</div>
        </div>
        <div class="kpi-icon"><?= dash_icon('users') ?></div>
      </div>
      <a class="kpi-link" href="<?= e(Response::url('/employees')) ?>">
        Open Employees
        <?= dash_icon('arrow') ?>
      </a>
    </article>

    <article class="kpi">
      <div class="kpi-top">
        <div>
          <div class="kpi-label">Attendance Records</div>
          <div class="kpi-value"><?= e((string) $S('attendance_records', 0)) ?></div>
          <div class="kpi-desc">Attendance entries available for operational review and payroll preparation.</div>
        </div>
        <div class="kpi-icon"><?= dash_icon('clock') ?></div>
      </div>
      <a class="kpi-link" href="<?= e(Response::url('/attendance')) ?>">
        Open Attendance
        <?= dash_icon('arrow') ?>
      </a>
    </article>

    <article class="kpi">
      <div class="kpi-top">
        <div>
          <div class="kpi-label">Leaves</div>
          <div class="kpi-value"><?= e((string) $S('leaves', 0)) ?></div>
          <div class="kpi-desc">Leave records affecting scheduling, manpower allocation, and payroll impact.</div>
        </div>
        <div class="kpi-icon"><?= dash_icon('calendar') ?></div>
      </div>
      <a class="kpi-link" href="<?= e(Response::url('/leaves')) ?>">
        Open Leaves
        <?= dash_icon('arrow') ?>
      </a>
    </article>

    <article class="kpi">
      <div class="kpi-top">
        <div>
          <div class="kpi-label">Payroll Runs</div>
          <div class="kpi-value"><?= e((string) $S('payroll_runs', 0)) ?></div>
          <div class="kpi-desc">All payroll runs currently active, pending, finalized, or moving through workflow.</div>
        </div>
        <div class="kpi-icon"><?= dash_icon('money') ?></div>
      </div>
      <a class="kpi-link" href="<?= e(Response::url('/payroll')) ?>">
        Open Payroll
        <?= dash_icon('arrow') ?>
      </a>
    </article>
  </section>

  <section class="layout-grid">
    <div class="panel">
      <div class="panel-head">
        <div>
          <h2 class="panel-title">Admin Workflow Queue</h2>
          <p class="panel-sub">System-wide items that usually need monitoring or action from the admin side.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="action-list">
          <div class="action">
            <div class="action-icon queue"><?= dash_icon('inbox') ?></div>
            <div>
              <h3 class="action-title">Pending payroll submissions</h3>
              <div class="action-text">
                Payroll runs still in draft and waiting for submission:
                <b><?= e((string) $S('pending_submit', 0)) ?></b>
                • <a href="<?= e(Response::url('/payroll')) ?>">Open Payroll</a>
              </div>
            </div>
          </div>

          <div class="action">
            <div class="action-icon queue"><?= dash_icon('file') ?></div>
            <div>
              <h3 class="action-title">Pending agency receive</h3>
              <div class="action-text">
                Submitted payroll runs waiting for agency receiving:
                <b><?= e((string) $S('pending_agency_receive', 0)) ?></b>
                • <a href="<?= e(Response::url('/payroll')) ?>">Track Runs</a>
              </div>
            </div>
          </div>

          <div class="action">
            <div class="action-icon queue"><?= dash_icon('check') ?></div>
            <div>
              <h3 class="action-title">Pending finance and finalization</h3>
              <div class="action-text">
                For finance acknowledgement:
                <b><?= e((string) $S('pending_finance_ack', 0)) ?></b>
                • Ready to finalize:
                <b><?= e((string) $S('pending_finalize', 0)) ?></b>
                • <a href="<?= e(Response::url('/payroll')) ?>">Review Payroll</a>
              </div>
            </div>
          </div>
        </div>

        <div class="mini-strip" style="margin-top:14px;">
          <div class="mini-box">
            <div class="mini-label">Pending Submit</div>
            <div class="mini-value"><?= e((string) $S('pending_submit', 0)) ?></div>
            <div class="mini-text">Draft payroll runs waiting for submission.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">Agency Receive</div>
            <div class="mini-value"><?= e((string) $S('pending_agency_receive', 0)) ?></div>
            <div class="mini-text">Submitted runs waiting for agency-side receipt.</div>
          </div>

          <div class="mini-box">
            <div class="mini-label">Finance / Finalize</div>
            <div class="mini-value"><?= e((string) ($S('pending_finance_ack', 0) + $S('pending_finalize', 0))) ?></div>
            <div class="mini-text">Combined downstream finance and finalization queue.</div>
          </div>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <div>
          <h2 class="panel-title">Admin Reminders</h2>
          <p class="panel-sub">System checks to keep payroll operations accurate, timely, and complete.</p>
        </div>
      </div>

      <div class="panel-body">
        <div class="action-list">
          <div class="action">
            <div class="action-icon alert"><?= dash_icon('alert') ?></div>
            <div>
              <h3 class="action-title">Validate attendance before payroll generation</h3>
              <div class="action-text">
                Review missing logs, invalid punches, and exceptions before generating or forwarding payroll.
                <a href="<?= e(Response::url('/attendance')) ?>">Open Attendance</a>
              </div>
            </div>
          </div>

          <div class="action">
            <div class="action-icon alert"><?= dash_icon('calendar') ?></div>
            <div>
              <h3 class="action-title">Track leave movements and schedule impact</h3>
              <div class="action-text">
                Make sure leave records are updated before payroll computation and approval.
                <a href="<?= e(Response::url('/leaves')) ?>">Open Leaves</a>
              </div>
            </div>
          </div>

          <div class="action">
            <div class="action-icon alert"><?= dash_icon('money') ?></div>
            <div>
              <h3 class="action-title">Monitor payroll flow end to end</h3>
              <div class="action-text">
                Keep visibility on submissions, agency receiving, finance review, and finalization.
                <a href="<?= e(Response::url('/payroll')) ?>">Open Payroll</a>
              </div>
            </div>
          </div>

          <div class="action">
            <div class="action-icon alert"><?= dash_icon('users') ?></div>
            <div>
              <h3 class="action-title">Keep manpower records clean</h3>
              <div class="action-text">
                Updated employee and manpower records help prevent payroll errors downstream.
                <a href="<?= e(Response::url('/employees')) ?>">Open Employees</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>