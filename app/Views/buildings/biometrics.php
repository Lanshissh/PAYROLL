<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\View;

$buildingOptions = $buildingOptions ?? [];
$biometricsDevices = $biometricsDevices ?? [];
$biometricsHealthDevices = $biometricsHealthDevices ?? $biometricsDevices;
$biometricsWanIps = is_array($biometricsWanIps ?? null) ? array_values($biometricsWanIps) : [];
$employeeOptions = $employeeOptions ?? [];
$deviceSearch = trim((string)($deviceSearch ?? ''));
$deviceStatus = strtolower((string)($deviceStatus ?? 'all'));
if (!in_array($deviceStatus, ['all', 'online', 'offline'], true)) {
  $deviceStatus = 'all';
}
$hasBiometricsFilter = !empty($hasBiometricsFilter) || $deviceSearch !== '' || $deviceStatus !== 'all';
?>
<style>
  .biometrics-filter-modal .modal{
    max-width:620px;
    border-radius:22px;
  }

  .biometrics-filter-form{
    display:grid;
    gap:16px;
  }

  .biometrics-filter-grid{
    display:grid;
    grid-template-columns:1.4fr .8fr;
    gap:14px;
  }

  .biometrics-filter-actions{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
  }

  .biometrics-panel{
    margin-top:14px;
    overflow:hidden;
    padding:22px;
  }

  .biometrics-panel-head{
    display:flex;
    justify-content:space-between;
    align-items:flex-end;
    gap:14px;
    margin-bottom:18px;
  }

  .biometrics-panel-head h2{
    margin:0 0 5px;
    color:#0f172a;
    font-size:24px;
    line-height:1.1;
  }

  .biometrics-panel-head p{
    margin:0;
    max-width:760px;
    color:#64748b;
    font-size:14px;
    line-height:1.5;
  }

  .biometrics-count-pill{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-height:38px;
    padding:0 14px;
    border-radius:999px;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#0f3cc9;
    font-size:13px;
    font-weight:800;
    white-space:nowrap;
  }

  .biometrics-live-stack{
    display:flex;
    flex-direction:column;
    align-items:flex-end;
    gap:6px;
  }

  .biometrics-live-status{
    color:#64748b;
    font-size:12px;
    line-height:1.4;
    white-space:nowrap;
  }

  .biometrics-health-notice{
    display:flex;
    align-items:flex-start;
    gap:14px;
    margin:0 0 18px;
    padding:15px 17px;
    border:1px solid;
    border-radius:18px;
  }

  .biometrics-health-notice.is-healthy{
    border-color:#bbf7d0;
    background:#f0fdf4;
    color:#166534;
  }

  .biometrics-health-notice.is-error{
    border-color:#fecaca;
    background:#fef2f2;
    color:#991b1b;
  }

  .biometrics-health-notice.is-warning{
    border-color:#fde68a;
    background:#fffbeb;
    color:#92400e;
  }

  .biometrics-health-notice.is-empty{
    border-color:#dbe4f0;
    background:#f8fafc;
    color:#475569;
  }

  .biometrics-health-icon{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    flex:0 0 34px;
    width:34px;
    height:34px;
    border-radius:50%;
    background:rgba(255,255,255,.72);
    border:1px solid currentColor;
    font-size:18px;
    font-weight:900;
  }

  .biometrics-health-body{
    min-width:0;
    flex:1;
  }

  .biometrics-health-title{
    color:inherit;
    font-size:15px;
    font-weight:900;
    line-height:1.35;
  }

  .biometrics-health-summary{
    margin-top:3px;
    color:inherit;
    font-size:13px;
    line-height:1.45;
    opacity:.88;
  }

  .biometrics-health-errors{
    display:flex;
    flex-wrap:wrap;
    gap:7px;
    margin-top:10px;
  }

  .biometrics-health-error-chip{
    display:inline-flex;
    align-items:center;
    gap:5px;
    min-height:29px;
    padding:5px 9px;
    border:1px solid rgba(185,28,28,.2);
    border-radius:999px;
    background:rgba(255,255,255,.7);
    color:#991b1b;
    font-size:11px;
    font-weight:750;
  }

  .biometrics-health-refresh-note{
    flex:0 0 auto;
    color:inherit;
    font-size:11px;
    font-weight:700;
    opacity:.72;
    white-space:nowrap;
  }

  .biometrics-health-toast-stack{
    position:fixed;
    top:112px;
    right:24px;
    z-index:1300;
    width:min(390px, calc(100vw - 32px));
  }

  .biometrics-scroll{
    max-height:min(640px, calc(100vh - 280px));
    overflow-y:auto;
    overflow-x:auto;
    border-radius:18px;
    border:1px solid #e2e8f0;
    background:linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    box-shadow:none;
  }

  .biometrics-scroll.table-wrap{
    margin:0;
  }

  .biometrics-table .table{
    min-width:900px;
    width:100%;
  }

  .biometrics-table .table th,
  .biometrics-table .table td{
    padding:16px 12px;
    vertical-align:middle;
  }

  .biometrics-table thead th{
    position:sticky;
    top:0;
    z-index:2;
    background:var(--table-head-bg);
    box-shadow:0 1px 0 #e2e8f0;
  }

  .biometrics-device-name{
    color:#0f172a;
    font-weight:800;
    font-size:16px;
    line-height:1.2;
  }

  .biometrics-device-meta{
    margin-top:8px;
    display:flex;
    flex-wrap:wrap;
    gap:6px;
  }

  .biometrics-meta-chip{
    display:inline-flex;
    align-items:center;
    padding:5px 10px;
    border-radius:999px;
    background:#f8fafc;
    border:1px solid #dbe4f0;
    color:#475569;
    font-size:11px;
    font-weight:700;
    letter-spacing:.02em;
    white-space:nowrap;
  }

  .biometrics-meta-chip.muted{
    background:#ffffff;
    color:#64748b;
  }

  .biometrics-id-badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:42px;
    padding:6px 10px;
    border-radius:999px;
    border:1px solid #dbe4f0;
    background:#f8fafc;
    color:#0f172a;
    font-size:12px;
    font-weight:800;
  }

  .biometrics-building{
    display:flex;
    flex-direction:column;
    gap:4px;
  }

  .biometrics-building-name{
    color:#0f172a;
    font-weight:700;
  }

  .biometrics-building-note,
  .biometrics-network-port{
    color:#64748b;
    font-size:12px;
    line-height:1.4;
  }

  .biometrics-network{
    display:flex;
    flex-direction:column;
    gap:4px;
  }

  .biometrics-network-ip{
    color:#0f172a;
    font-family:'DM Mono', monospace;
    font-size:13px;
    font-weight:500;
    letter-spacing:.01em;
  }

  .biometrics-network form{
    margin:3px 0 0;
  }

  .biometrics-wan-switch{
    min-height:30px;
    padding:0 9px;
    border-radius:10px;
    font-size:11px;
    font-weight:800;
    white-space:nowrap;
  }

  .biometrics-role-badge{
    display:inline-flex;
    align-items:center;
    padding:5px 10px;
    border-radius:999px;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#0f3cc9;
    font-size:11px;
    font-weight:800;
    letter-spacing:.02em;
    text-transform:uppercase;
  }

  .biometrics-status-badge{
    min-width:86px;
    font-weight:800;
  }

  .biometrics-status-badge.is-online{
    color:#15803d;
    background:#f0fdf4;
    border-color:#bbf7d0;
  }

  .biometrics-status-badge.is-offline{
    color:#b91c1c;
    background:#fef2f2;
    border-color:#fecaca;
  }

  .biometrics-status-wrap{
    display:flex;
    align-items:center;
    justify-content:center;
    transform:translateX(-25px);
  }

  .biometrics-table .row-actions{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:8px;
    width:min(100%, 232px);
    margin-left:auto;
  }

  .biometrics-actions-col{
    width:260px;
  }

  .biometrics-actions-title{
    display:flex;
    align-items:center;
    justify-content:center;
    width:min(100%, 232px);
    margin-left:auto;
  }

  .biometrics-table .row-actions form{
    margin:0;
    width:100%;
  }

  .biometrics-table .row-actions > .btn,
  .biometrics-table .row-actions form .btn{
    width:100%;
    min-width:0;
    min-height:36px;
    padding:0 10px;
    border-radius:13px;
    font-size:13px;
    white-space:nowrap;
  }

  .biometrics-empty{
    padding:28px 18px !important;
    text-align:center;
    color:#64748b;
  }

  html[data-theme="dark"] .biometrics-filter-modal .modal,
  html[data-theme="dark"] .biometrics-panel{
    border-color:#2b3546 !important;
    background:#171e2a !important;
    color:#e8edf5 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .biometrics-panel-head h2,
  html[data-theme="dark"] .biometrics-device-name,
  html[data-theme="dark"] .biometrics-building-name,
  html[data-theme="dark"] .biometrics-id-badge,
  html[data-theme="dark"] .biometrics-network-ip{
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .biometrics-panel-head p,
  html[data-theme="dark"] .biometrics-building-note,
  html[data-theme="dark"] .biometrics-network-port,
  html[data-theme="dark"] .biometrics-live-status{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .biometrics-meta-chip{
    border-color:#334155 !important;
    background:#18212f !important;
    color:#dbe6f3 !important;
  }

  html[data-theme="dark"] .biometrics-meta-chip.muted,
  html[data-theme="dark"] .biometrics-id-badge{
    border-color:#334155 !important;
    background:#141b26 !important;
    color:#dbe6f3 !important;
  }

  html[data-theme="dark"] .biometrics-role-badge{
    border-color:rgba(93,183,255,.34) !important;
    background:rgba(93,183,255,.14) !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .biometrics-count-pill{
    border-color:rgba(93,183,255,.34) !important;
    background:rgba(93,183,255,.14) !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .biometrics-scroll{
    border-color:#2b3546 !important;
    background:linear-gradient(180deg, #141b26 0%, #101722 100%) !important;
    scrollbar-color:#55657a #202734;
  }

  html[data-theme="dark"] .biometrics-table thead th{
    background:#121824 !important;
    box-shadow:0 1px 0 #2b3546 !important;
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .biometrics-table .table td{
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .biometrics-status-badge.is-online{
    border-color:rgba(74,222,128,.34) !important;
    background:rgba(74,222,128,.14) !important;
    color:#86efac !important;
  }

  html[data-theme="dark"] .biometrics-status-badge.is-offline{
    border-color:rgba(248,113,113,.34) !important;
    background:rgba(127,29,29,.22) !important;
    color:#fca5a5 !important;
  }

  #biometricUsersModal .modal{
    width:min(1120px, calc(100vw - 32px));
    max-width:1120px;
  }

  .biometrics-users-loading,
  .biometrics-users-error{
    padding:28px 18px;
    border-radius:16px;
    text-align:center;
  }

  .biometrics-users-loading{
    background:#f8fafc;
    color:#475569;
  }

  .biometrics-users-error{
    border:1px solid #fecaca;
    background:#fef2f2;
    color:#991b1b;
  }

  .biometrics-user-audit-head{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:14px;
  }

  .biometrics-user-audit-head h4,
  .biometrics-audit-section-title{
    margin:0;
    color:#0f172a;
  }

  .biometrics-audit-badge-clean{
    border-color:#bbf7d0;
    background:#f0fdf4;
    color:#166534;
  }

  .biometrics-audit-badge-issue{
    border-color:#fecaca;
    background:#fef2f2;
    color:#b91c1c;
  }

  .biometrics-audit-summary{
    display:grid;
    grid-template-columns:repeat(6, minmax(0, 1fr));
    gap:9px;
    margin:16px 0;
  }

  .biometrics-audit-stat{
    display:flex;
    flex-direction:column;
    gap:3px;
    padding:12px;
    border:1px solid #dbe4f0;
    border-radius:14px;
    background:#f8fafc;
  }

  .biometrics-audit-stat strong{font-size:20px; color:#0f172a;}
  .biometrics-audit-stat span{font-size:11px; color:#64748b; font-weight:750;}
  .biometrics-audit-stat.has-issue{border-color:#fecaca; background:#fef2f2;}
  .biometrics-audit-stat.has-issue strong,
  .biometrics-audit-stat.has-issue span{color:#b91c1c;}

  .biometrics-audit-warning{
    padding:10px 12px;
    border:1px solid #fde68a;
    border-radius:12px;
    background:#fffbeb;
    color:#92400e;
    font-size:12px;
    line-height:1.45;
  }

  .biometrics-audit-section-title{margin-top:18px; margin-bottom:9px; font-size:14px;}
  .biometrics-users-table-wrap{max-height:390px; overflow:auto; border:1px solid #e2e8f0; border-radius:14px;}
  .biometrics-users-table{margin:0; min-width:760px;}
  .biometrics-audit-status{display:inline-flex; padding:5px 8px; border-radius:999px; font-size:11px; font-weight:800; background:#eef2f7; color:#475569; white-space:nowrap;}
  .biometrics-audit-status.is-matched{background:#f0fdf4; color:#166534;}
  .biometrics-audit-status.is-name_mismatch,
  .biometrics-audit-status.is-unexpected,
  .biometrics-audit-status.is-duplicate_id{background:#fef2f2; color:#b91c1c;}
  .biometrics-audit-status.is-admin{background:#eff6ff; color:#1d4ed8;}
  .biometrics-missing-list{display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:8px;}
  .biometrics-missing-item{display:flex; flex-direction:column; gap:3px; padding:10px 12px; border:1px solid #fecaca; border-radius:12px; background:#fff7f7; color:#991b1b;}
  .biometrics-missing-item span{font-size:11px; opacity:.8;}

  html[data-theme="dark"] .biometrics-health-notice.is-healthy{
    border-color:rgba(74,222,128,.34) !important;
    background:rgba(20,83,45,.28) !important;
    color:#86efac !important;
  }

  html[data-theme="dark"] .biometrics-health-notice.is-error{
    border-color:rgba(248,113,113,.34) !important;
    background:rgba(127,29,29,.25) !important;
    color:#fca5a5 !important;
  }

  html[data-theme="dark"] .biometrics-health-notice.is-warning{
    border-color:rgba(251,191,36,.35) !important;
    background:rgba(120,53,15,.25) !important;
    color:#fcd34d !important;
  }

  html[data-theme="dark"] .biometrics-health-notice.is-empty{
    border-color:#334155 !important;
    background:#18212f !important;
    color:#cbd5e1 !important;
  }

  html[data-theme="dark"] .biometrics-health-icon,
  html[data-theme="dark"] .biometrics-health-error-chip{
    background:rgba(15,23,42,.55) !important;
  }

  html[data-theme="dark"] .biometrics-user-audit-head h4,
  html[data-theme="dark"] .biometrics-audit-section-title,
  html[data-theme="dark"] .biometrics-audit-stat strong{color:#f4f7fb !important;}
  html[data-theme="dark"] .biometrics-audit-stat,
  html[data-theme="dark"] .biometrics-users-loading{border-color:#334155; background:#18212f; color:#cbd5e1;}
  html[data-theme="dark"] .biometrics-users-table-wrap{border-color:#334155;}

  @media (max-width: 720px){
    .biometrics-filter-grid{
      grid-template-columns:1fr;
    }

    .biometrics-panel-head{
      flex-direction:column;
      align-items:flex-start;
    }

    .biometrics-live-stack{
      align-items:flex-start;
    }

    .biometrics-health-notice{
      flex-wrap:wrap;
    }

    .biometrics-health-refresh-note{
      flex-basis:100%;
      padding-left:48px;
    }

    .biometrics-audit-summary{
      grid-template-columns:repeat(3, minmax(0, 1fr));
    }

    .biometrics-missing-list{
      grid-template-columns:1fr;
    }

    .biometrics-health-toast-stack{
      top:92px;
      right:16px;
    }

    .biometrics-scroll{
      max-height:none;
    }

    .biometrics-table .row-actions{
      grid-template-columns:1fr;
      width:100%;
      margin-left:0;
    }

    .biometrics-actions-title{
      width:100%;
      margin-left:0;
    }

    .biometrics-table .row-actions > .btn,
    .biometrics-table .row-actions form{
      width:100%;
    }
  }
</style>

<div
  id="biometrics-page"
  data-live-url="<?= e(Response::url('/biometrics/live')) ?>"
  data-users-url="<?= e(Response::url('/biometrics/users')) ?>"
  data-live-interval="10000"
  data-q="<?= e($deviceSearch) ?>"
  data-device-status="<?= e($deviceStatus) ?>"
  hidden
></div>

<div class="actions page-top-actions">
  <button class="btn primary" type="button" data-open-modal="biometricCreateModal">+ Add Biometrics</button>
</div>

<div class="modal-overlay biometrics-filter-modal" id="biometricsFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="biometricsFilterTitle" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="biometricsFilterTitle">Filter Biometrics Devices</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Find devices by building, device name, serial number, or IP address.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
    </div>

    <form method="get" action="<?= e(Response::url('/biometrics')) ?>" class="biometrics-filter-form">
      <div class="modal-body">
        <div class="biometrics-filter-grid">
          <div>
            <label>Search</label>
            <input class="input" name="q" value="<?= e($deviceSearch) ?>" placeholder="Device, building, serial, or IP">
          </div>

          <div>
            <label>Status</label>
            <select class="input" name="device_status">
              <option value="all" <?= $deviceStatus === 'all' ? 'selected' : '' ?>>All devices</option>
              <option value="online" <?= $deviceStatus === 'online' ? 'selected' : '' ?>>Online only</option>
              <option value="offline" <?= $deviceStatus === 'offline' ? 'selected' : '' ?>>Offline only</option>
            </select>
          </div>
        </div>
      </div>

      <div class="modal-actions biometrics-filter-actions">
        <button class="btn primary" type="submit">Apply Filter</button>
        <?php if ($hasBiometricsFilter): ?>
          <a class="btn" href="<?= e(Response::url('/biometrics')) ?>">Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div id="biometrics-device-directory">
  <?= View::capture('buildings/partials/biometrics_directory', [
    'biometricsDevices' => $biometricsDevices,
    'biometricsHealthDevices' => $biometricsHealthDevices,
    'biometricsWanIps' => $biometricsWanIps,
    'hasBiometricsFilter' => $hasBiometricsFilter,
    'liveStatusText' => 'Realtime refresh every 10 seconds.',
    'standaloneLayout' => true,
  ]) ?>
</div>

<div class="modal-overlay" id="biometricUsersModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="biometricUsersTitle">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="biometricUsersTitle">Biometric User List</h3>
        <div class="small" id="biometric_users_device_label" style="margin-top:4px;">Select a device to check its enrolled users.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>
    <div class="modal-body">
      <div id="biometric_users_result">
        <div class="biometrics-users-loading">Select User List on a device row.</div>
      </div>
      <div class="modal-actions" style="padding-left:0; padding-right:0; padding-bottom:0;">
        <button class="btn" type="button" id="biometric_users_refresh" disabled>Refresh User List</button>
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="biometricControlModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Control Biometrics</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <div class="modal-body">
      <div class="small" id="control_biometric_device_label" style="margin-bottom:14px;">Select a device row first.</div>

      <div id="control_enrollment_controls">
        <div class="row">
          <form method="post" action="<?= e(Response::url('/buildings/biometrics/sync-employees')) ?>" data-confirm="Run a manual import from this enrollment device now?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" id="control_import_device_id" value="">
            <button class="btn primary" type="submit" style="width:100%;">Import Users Now</button>
          </form>

          <form method="post" action="<?= e(Response::url('/buildings/biometrics/push-enrollments')) ?>" data-confirm="Run a manual push from this enrollment device only to the other active biometric devices in the same building?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" id="control_push_device_id" value="">
            <button class="btn primary" type="submit" style="width:100%;">Push Devices Now</button>
          </form>
        </div>
        <div class="small" style="margin-top:10px;">
          New enrollments now finalize, import, and push automatically in realtime. Use these buttons only if you want to run the sync immediately.
        </div>
      </div>

      <form method="post" action="<?= e(Response::url('/buildings/biometrics/unlock-admin')) ?>" data-confirm="Clear administrator privileges on this device so the local menu unlocks? Fingerprints and users remain, but the device menu will no longer require admin verification until you create a new admin." style="margin-top:10px;">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="control_unlock_device_id" value="">
        <button class="btn" type="submit" style="width:100%;">Unlock Admin</button>
      </form>

      <form method="post" action="<?= e(Response::url('/buildings/biometrics/lock-admin')) ?>" data-confirm="Create or update ADM-001 as device administrator and lock the local menu again?" style="margin-top:10px;">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="control_lock_device_id" value="">

        <div class="row">
          <div>
            <label>Admin ID</label>
            <input class="input" name="admin_user_id" value="ADM-001" maxlength="8" required>
          </div>
          <div>
            <label>Admin PIN</label>
            <input class="input" name="admin_password" value="123456" maxlength="8" required>
          </div>
        </div>

        <button class="btn" type="submit" style="width:100%; margin-top:10px;">Lock Admin</button>
      </form>

      <form method="post" action="<?= e(Response::url('/buildings/biometrics/update-name')) ?>" data-confirm="Update only this employee's displayed name? The internal UID, User ID, password, privilege, and fingerprint templates will remain unchanged." style="margin-top:18px;">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="control_update_name_device_id" value="">

        <h4 style="margin:0 0 10px;">Update Employee Name Only</h4>
        <label>Employee</label>
        <select class="input" name="employee_id" id="update_name_employee_id" required>
          <option value="">Select enrolled employee</option>
          <?php foreach ($employeeOptions as $employee): ?>
            <?php
              $employeeName = trim((string)($employee['last_name'] ?? '') . ', ' . (string)($employee['first_name'] ?? ''));
              $employeeLabel = trim((string)($employee['employee_no'] ?? '') . ' - ' . $employeeName);
              $employeeMeta = trim((string)($employee['agency_name'] ?? '') . ' / ' . (string)($employee['building_name'] ?? ''));
            ?>
            <option value="<?= e((string)($employee['id'] ?? '')) ?>">
              <?= e($employeeLabel !== '-' ? $employeeLabel : 'Employee #' . (string)($employee['id'] ?? '')) ?>
              <?= $employeeMeta !== '/' ? ' - ' . e($employeeMeta) : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="small" style="margin-top:8px;">
          This rewrites the name from the employee record only. It does not enroll, delete, or replace fingerprints and does not change either device ID.
        </div>
        <button class="btn primary" type="submit" style="width:100%; margin-top:10px;">Update Name Only</button>
      </form>

      <div id="control_start_enroll_section" style="margin-top:18px;">
        <h4 style="margin:0 0 10px;">Start Fingerprint Enrollment</h4>
        <form method="post" action="<?= e(Response::url('/buildings/biometrics/start-enrollment')) ?>">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" id="enroll_biometric_id" value="">

          <label>Employee</label>
          <select class="input" name="employee_id" id="enroll_employee_id" required>
            <option value="">Select employee</option>
            <?php foreach ($employeeOptions as $employee): ?>
              <?php
                $employeeName = trim((string)($employee['last_name'] ?? '') . ', ' . (string)($employee['first_name'] ?? ''));
                $employeeLabel = trim((string)($employee['employee_no'] ?? '') . ' - ' . $employeeName);
                $employeeMeta = trim((string)($employee['agency_name'] ?? '') . ' / ' . (string)($employee['building_name'] ?? ''));
              ?>
              <option
                value="<?= e((string)($employee['id'] ?? '')) ?>"
                data-employee_no="<?= e((string)($employee['employee_no'] ?? '')) ?>"
                data-biometrics_uid="<?= e((string)($employee['biometrics_uid'] ?? '')) ?>"
              >
                <?= e($employeeLabel !== '-' ? $employeeLabel : 'Employee #' . (string)($employee['id'] ?? '')) ?>
                <?= $employeeMeta !== '/' ? ' - ' . e($employeeMeta) : '' ?>
              </option>
            <?php endforeach; ?>
          </select>

          <div class="row">
            <div>
              <label>K40 User ID</label>
              <input class="input" id="enroll_user_id" value="" readonly placeholder="1">
            </div>
            <div>
              <label>Internal Device UID</label>
              <input class="input" type="number" name="uid" id="enroll_uid" min="1" max="65535" placeholder="Auto from K40">
            </div>
          </div>

          <div class="row">
            <div>
              <label>Finger</label>
              <select class="input" name="finger" id="enroll_finger">
                <?php for ($finger = 0; $finger <= 9; $finger++): ?>
                  <option value="<?= e((string)$finger) ?>">Finger <?= e((string)($finger + 1)) ?> (slot <?= e((string)$finger) ?>)</option>
                <?php endfor; ?>
              </select>
            </div>
            <div></div>
          </div>

          <div class="small" style="margin-top:8px;">
            The K40 User ID should stay numeric, such as 1. Leave Internal Device UID blank and the system will reuse the device UID when possible.
          </div>

          <div class="small" style="margin-top:8px;">
            <strong>Two-finger setup:</strong> enroll the first finger and finish all 3 scans on the device. Then open this control again for the same employee and UID, choose a different finger slot, and enroll the second finger.
          </div>

          <div class="modal-actions" style="padding-left:0; padding-right:0; padding-bottom:0;">
            <button class="btn primary" type="submit">Enroll Selected Finger</button>
          </div>
        </form>
      </div>

      <div class="small" id="control_regular_device_note" style="margin-top:12px; display:none;">
        This is a regular attendance device. Import, push, and start enrollment are available only on the enrollment device.
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="biometricCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Biometrics Device</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/buildings/biometrics/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Building</label>
        <select class="input" name="building_id" required>
          <option value="">Select building</option>
          <?php foreach ($buildingOptions as $b): ?>
            <option value="<?= e((string)$b['id']) ?>"><?= e((string)$b['name']) ?></option>
          <?php endforeach; ?>
        </select>

        <div class="row">
          <div>
            <label>Device Name</label>
            <input class="input" name="device_name" placeholder="Main Entrance K40" required>
          </div>
          <div>
            <label>Model</label>
            <input class="input" name="device_model" value="K40" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>IP Address</label>
            <input class="input" name="ip_address" placeholder="192.168.1.201" required>
          </div>
          <div>
            <label>Port</label>
            <input class="input" type="number" name="port" value="4370" min="1" max="65535" required>
          </div>
        </div>

        <label>Serial Number</label>
        <input class="input" name="serial_number" placeholder="Optional">

        <label>Status</label>
        <select class="input" name="is_active">
          <option value="1" selected>Active</option>
          <option value="0">Inactive</option>
        </select>

        <label>Device Role</label>
        <select class="input" name="is_enrollment_device">
          <option value="0" selected>Regular attendance device</option>
          <option value="1">Enrollment device</option>
        </select>
        <div class="small" style="margin-top:6px;">
          Only enrollment devices can import employee UIDs into the system. Marking this will replace the current enrollment device for the same building.
        </div>

        <label>Notes</label>
        <textarea class="input" name="notes" rows="3" placeholder="Optional note about the biometrics location or network setup."></textarea>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Save Device</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay" id="biometricEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Biometrics Device</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/buildings/biometrics/update')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="edit_biometric_id" value="">

        <label>Building</label>
        <select class="input" name="building_id" id="edit_biometric_building_id" required>
          <option value="">Select building</option>
          <?php foreach ($buildingOptions as $b): ?>
            <option value="<?= e((string)$b['id']) ?>"><?= e((string)$b['name']) ?></option>
          <?php endforeach; ?>
        </select>

        <div class="row">
          <div>
            <label>Device Name</label>
            <input class="input" name="device_name" id="edit_biometric_device_name" required>
          </div>
          <div>
            <label>Model</label>
            <input class="input" name="device_model" id="edit_biometric_device_model" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>IP Address</label>
            <input class="input" name="ip_address" id="edit_biometric_ip_address" required>
          </div>
          <div>
            <label>Port</label>
            <input class="input" type="number" name="port" id="edit_biometric_port" min="1" max="65535" required>
          </div>
        </div>

        <label>Serial Number</label>
        <input class="input" name="serial_number" id="edit_biometric_serial_number">

        <label>Status</label>
        <select class="input" name="is_active" id="edit_biometric_is_active">
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>

        <label>Device Role</label>
        <select class="input" name="is_enrollment_device" id="edit_biometric_is_enrollment_device">
          <option value="0">Regular attendance device</option>
          <option value="1">Enrollment device</option>
        </select>
        <div class="small" style="margin-top:6px;">
          Only enrollment devices can import employee UIDs into the system. Marking this will replace the current enrollment device for the same building.
        </div>

        <label>Notes</label>
        <textarea class="input" name="notes" id="edit_biometric_notes" rows="3"></textarea>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Update Device</button>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  var livePage = document.getElementById('biometrics-page');
  if (livePage && window.fetch) {
    var liveUrl = livePage.getAttribute('data-live-url') || '';
    var interval = parseInt(livePage.getAttribute('data-live-interval') || '10000', 10);
    var timerId = 0;
    var isLoading = false;

    if (!Number.isFinite(interval) || interval < 5000) {
      interval = 10000;
    }

    function setLiveStatus(text){
      var status = document.getElementById('biometrics-live-status-text');
      if (status) {
        status.textContent = text;
      }
    }

    function schedule(delay){
      window.clearTimeout(timerId);
      timerId = window.setTimeout(runLivePoll, delay);
    }

    function buildLiveUrl(){
      var params = new URLSearchParams();
      var search = livePage.getAttribute('data-q') || '';
      var status = livePage.getAttribute('data-device-status') || 'all';

      if (search) params.set('q', search);
      if (status) params.set('device_status', status);
      params.set('_ts', String(Date.now()));

      return liveUrl + (liveUrl.indexOf('?') === -1 ? '?' : '&') + params.toString();
    }

    function applyLivePayload(payload){
      var target = document.getElementById('biometrics-device-directory');
      if (!payload || typeof payload !== 'object' || !payload.sections || typeof payload.sections.deviceDirectory !== 'string' || !target) {
        throw new Error('Invalid biometrics live payload.');
      }

      var previousHealth = target.querySelector('[data-biometrics-health]');
      var previousSignature = previousHealth ? (previousHealth.getAttribute('data-health-signature') || '') : '';
      target.innerHTML = payload.sections.deviceDirectory;
      var nextHealth = target.querySelector('[data-biometrics-health]');
      var nextSignature = nextHealth ? (nextHealth.getAttribute('data-health-signature') || '') : '';
      if (previousSignature && nextSignature && previousSignature !== nextSignature) {
        showHealthToast(nextHealth);
      }
      if (payload.live_status_text) {
        setLiveStatus(String(payload.live_status_text));
      }
    }

    function showHealthToast(healthNotice){
      if (!healthNotice) return;
      var state = healthNotice.getAttribute('data-health-state') || 'empty';
      var title = healthNotice.getAttribute('data-health-title') || 'Biometric device health updated';
      var message = healthNotice.getAttribute('data-health-message') || '';
      var stack = document.querySelector('.biometrics-health-toast-stack');
      if (!stack) {
        stack = document.createElement('div');
        stack.className = 'biometrics-health-toast-stack';
        stack.setAttribute('aria-live', 'polite');
        document.body.appendChild(stack);
      }

      var card = document.createElement('div');
      card.className = 'app-flash ' + (state === 'healthy' ? 'app-flash-success' : (state === 'error' ? 'app-flash-error' : 'app-flash-info'));
      card.setAttribute('role', state === 'error' ? 'alert' : 'status');

      var content = document.createElement('div');
      var heading = document.createElement('div');
      heading.className = 'app-flash-title';
      heading.textContent = title;
      content.appendChild(heading);
      if (message) {
        var detail = document.createElement('div');
        detail.textContent = message;
        content.appendChild(detail);
      }
      card.appendChild(content);

      var close = document.createElement('button');
      close.type = 'button';
      close.className = 'app-flash-close';
      close.setAttribute('aria-label', 'Close biometric health notification');
      close.innerHTML = '&times;';
      close.addEventListener('click', function(){ card.remove(); });
      card.appendChild(close);
      stack.prepend(card);

      window.setTimeout(function(){
        card.classList.add('is-removing');
        window.setTimeout(function(){ card.remove(); }, 220);
      }, state === 'error' ? 12000 : 7000);
    }

    function runLivePoll(){
      if (!liveUrl) return;
      if (isLoading) {
        schedule(interval);
        return;
      }
      if (document.hidden) {
        schedule(interval);
        return;
      }

      isLoading = true;
      setLiveStatus('Refreshing devices...');

      var request = fetch(buildLiveUrl(), {
        method: 'GET',
        cache: 'no-store',
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      });

      request
        .then(function(response){
          if (!response.ok) {
            throw new Error('Biometrics live refresh failed with status ' + response.status);
          }
          return response.json();
        })
        .then(function(payload){
          applyLivePayload(payload);
        })
        .catch(function(){
          setLiveStatus('Live update unavailable. Retrying...');
        })
        .finally(function(){
          isLoading = false;
          schedule(interval);
        });
    }

    document.addEventListener('visibilitychange', function(){
      if (!document.hidden) {
        schedule(1000);
      }
    });

    window.addEventListener('beforeunload', function(){
      window.clearTimeout(timerId);
    });

    window.refreshBiometricsDirectory = function(){
      schedule(100);
    };

    schedule(1000);
  }

  var usersUrl = livePage ? (livePage.getAttribute('data-users-url') || '') : '';
  var currentUsersDeviceId = '';
  var usersRequestNumber = 0;

  function loadBiometricUsers(deviceId){
    var result = document.getElementById('biometric_users_result');
    var refresh = document.getElementById('biometric_users_refresh');
    if (!result || !usersUrl || !deviceId) return;

    currentUsersDeviceId = deviceId;
    usersRequestNumber += 1;
    var requestNumber = usersRequestNumber;
    result.innerHTML = '<div class="biometrics-users-loading">Reading the user list from the device. No fingerprints or IDs will be changed...</div>';
    if (refresh) refresh.disabled = true;

    var params = new URLSearchParams();
    params.set('id', deviceId);
    params.set('_ts', String(Date.now()));
    fetch(usersUrl + (usersUrl.indexOf('?') === -1 ? '?' : '&') + params.toString(), {
      method: 'GET',
      cache: 'no-store',
      credentials: 'same-origin',
      headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
    })
      .then(function(response){
        return response.json().catch(function(){ return {}; }).then(function(payload){
          if (!response.ok || !payload.ok) {
            throw new Error(payload.error || 'Unable to read the biometric user list.');
          }
          return payload;
        });
      })
      .then(function(payload){
        if (requestNumber !== usersRequestNumber) return;
        result.innerHTML = typeof payload.html === 'string' ? payload.html : '<div class="biometrics-users-error">The device returned an invalid user list.</div>';
        if (typeof window.refreshBiometricsDirectory === 'function') {
          window.refreshBiometricsDirectory();
        }
      })
      .catch(function(error){
        if (requestNumber !== usersRequestNumber) return;
        result.innerHTML = '';
        var message = document.createElement('div');
        message.className = 'biometrics-users-error';
        message.textContent = error && error.message ? error.message : 'Unable to read the biometric user list.';
        result.appendChild(message);
      })
      .finally(function(){
        if (requestNumber === usersRequestNumber && refresh) refresh.disabled = false;
      });
  }

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-biometrics-users]');
    if (!openBtn) return;

    var deviceId = openBtn.getAttribute('data-id') || '';
    var deviceName = openBtn.getAttribute('data-device_name') || 'Selected device';
    var buildingName = openBtn.getAttribute('data-building_name') || '';
    var label = document.getElementById('biometric_users_device_label');
    if (label) label.textContent = buildingName ? deviceName + ' - ' + buildingName : deviceName;
    loadBiometricUsers(deviceId);
  });

  var usersRefresh = document.getElementById('biometric_users_refresh');
  if (usersRefresh) {
    usersRefresh.addEventListener('click', function(){
      loadBiometricUsers(currentUsersDeviceId);
    });
  }

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal="biometricEditModal"]');
    if(!openBtn) return;

    var setVal = function(id, value){
      var el = document.getElementById(id);
      if(el) el.value = value || '';
    };

    setVal('edit_biometric_id', openBtn.getAttribute('data-id'));
    setVal('edit_biometric_building_id', openBtn.getAttribute('data-building_id'));
    setVal('edit_biometric_device_name', openBtn.getAttribute('data-device_name'));
    setVal('edit_biometric_device_model', openBtn.getAttribute('data-device_model'));
    setVal('edit_biometric_ip_address', openBtn.getAttribute('data-ip_address'));
    setVal('edit_biometric_port', openBtn.getAttribute('data-port'));
    setVal('edit_biometric_serial_number', openBtn.getAttribute('data-serial_number'));
    setVal('edit_biometric_notes', openBtn.getAttribute('data-notes'));
    setVal('edit_biometric_is_active', openBtn.getAttribute('data-is_active'));
    setVal('edit_biometric_is_enrollment_device', openBtn.getAttribute('data-is_enrollment_device'));
  });

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal="biometricControlModal"]');
    if(!openBtn) return;

    var deviceId = openBtn.getAttribute('data-id') || '';
    var isEnrollmentDevice = openBtn.getAttribute('data-is_enrollment_device') === '1';
    var label = document.getElementById('control_biometric_device_label');
    var enrollmentControls = document.getElementById('control_enrollment_controls');
    var startEnrollSection = document.getElementById('control_start_enroll_section');
    var regularDeviceNote = document.getElementById('control_regular_device_note');
    var employee = document.getElementById('enroll_employee_id');
    var userId = document.getElementById('enroll_user_id');
    var uid = document.getElementById('enroll_uid');
    var finger = document.getElementById('enroll_finger');
    var updateNameEmployee = document.getElementById('update_name_employee_id');

    ['control_import_device_id', 'control_push_device_id', 'control_unlock_device_id', 'control_lock_device_id', 'control_update_name_device_id', 'enroll_biometric_id'].forEach(function(id){
      var el = document.getElementById(id);
      if(el) el.value = deviceId;
    });

    if(label) {
      var deviceName = openBtn.getAttribute('data-device_name') || 'Selected device';
      var buildingName = openBtn.getAttribute('data-building_name') || '';
      label.textContent = buildingName ? deviceName + ' - ' + buildingName : deviceName;
    }

    if(enrollmentControls) enrollmentControls.style.display = isEnrollmentDevice ? '' : 'none';
    if(startEnrollSection) startEnrollSection.style.display = isEnrollmentDevice ? '' : 'none';
    if(regularDeviceNote) regularDeviceNote.style.display = isEnrollmentDevice ? 'none' : '';

    if(employee) employee.value = '';
    if(userId) userId.value = '';
    if(uid) uid.value = '';
    if(finger) finger.value = '0';
    if(updateNameEmployee) updateNameEmployee.value = '';
  });

  document.addEventListener('change', function(e){
    if(e.target.id !== 'enroll_employee_id') return;

    var selected = e.target.options[e.target.selectedIndex];
    var savedUid = selected ? (selected.getAttribute('data-biometrics_uid') || '') : '';

    var userId = document.getElementById('enroll_user_id');
    var uid = document.getElementById('enroll_uid');

    if(userId && selected) {
      userId.value = /^\d+$/.test(savedUid) ? savedUid : '';
    }

    if(uid) {
      uid.value = /^\d+$/.test(savedUid) ? savedUid : '';
    }
  });
})();
</script>
