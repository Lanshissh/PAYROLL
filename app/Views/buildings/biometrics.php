<?php
use App\Core\CSRF;
use App\Core\Response;

$buildingOptions = $buildingOptions ?? [];
$biometricsDevices = $biometricsDevices ?? [];
$deviceSearch = trim((string)($deviceSearch ?? ''));
$deviceStatus = strtolower((string)($deviceStatus ?? 'all'));
if (!in_array($deviceStatus, ['all', 'active', 'inactive'], true)) {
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

  .biometrics-status-badge.is-active{
    color:#15803d;
    background:#f0fdf4;
    border-color:#bbf7d0;
  }

  .biometrics-status-badge.is-inactive{
    color:#475569;
    background:#f8fafc;
    border-color:#dbe4f0;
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
  html[data-theme="dark"] .biometrics-network-port{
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

  html[data-theme="dark"] .biometrics-status-badge.is-active{
    border-color:rgba(74,222,128,.34) !important;
    background:rgba(74,222,128,.14) !important;
    color:#86efac !important;
  }

  html[data-theme="dark"] .biometrics-status-badge.is-inactive{
    border-color:#334155 !important;
    background:#18212f !important;
    color:#cbd5e1 !important;
  }

  @media (max-width: 720px){
    .biometrics-filter-grid{
      grid-template-columns:1fr;
    }

    .biometrics-panel-head{
      flex-direction:column;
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
              <option value="active" <?= $deviceStatus === 'active' ? 'selected' : '' ?>>Active only</option>
              <option value="inactive" <?= $deviceStatus === 'inactive' ? 'selected' : '' ?>>Inactive only</option>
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

<div class="card biometrics-panel">
  <div class="biometrics-panel-head">
    <div>
      <h2>Device Directory</h2>
      <p>Track ZKTeco devices by assigned building, network address, port, active status, and which device acts as the enrollment source for importing and pushing employee templates.</p>
    </div>
    <span class="biometrics-count-pill"><?= e((string)count($biometricsDevices)) ?> devices</span>
  </div>

  <div class="table-wrap biometrics-scroll biometrics-table">
    <table class="table">
      <thead>
        <tr>
          <th style="width:90px;">ID</th>
          <th style="width:290px;">Device</th>
          <th style="width:190px;">Building</th>
          <th style="width:220px;">Network</th>
          <th style="width:110px;">Status</th>
          <th class="biometrics-actions-col"><span class="biometrics-actions-title">Actions</span></th>
        </tr>
      </thead>
      <tbody>
      <?php if ($biometricsDevices !== []): ?>
        <?php foreach ($biometricsDevices as $device): ?>
          <?php $isActive = (int)($device['is_active'] ?? 0) === 1; ?>
          <?php $isEnrollmentDevice = (int)($device['is_enrollment_device'] ?? 0) === 1; ?>
          <tr>
            <td data-label="ID">
              <span class="biometrics-id-badge">#<?= e((string)($device['id'] ?? '')) ?></span>
            </td>
            <td data-label="Device">
              <div class="biometrics-device-name"><?= e((string)($device['device_name'] ?? '')) ?></div>
              <div class="biometrics-device-meta">
                <span class="biometrics-meta-chip"><?= e((string)($device['device_model'] ?? 'K40')) ?></span>
                <?php if (!empty($device['serial_number'])): ?>
                  <span class="biometrics-meta-chip muted">SN <?= e((string)$device['serial_number']) ?></span>
                <?php endif; ?>
                <?php if ($isEnrollmentDevice): ?>
                  <span class="biometrics-role-badge">Enrollment Device</span>
                <?php endif; ?>
              </div>
            </td>
            <td data-label="Building">
              <div class="biometrics-building">
                <div class="biometrics-building-name"><?= e((string)($device['building_name'] ?? '')) ?></div>
                <div class="biometrics-building-note">Assigned building</div>
              </div>
            </td>
            <td data-label="Network">
              <div class="biometrics-network">
                <div class="biometrics-network-ip"><?= e((string)($device['ip_address'] ?? '')) ?></div>
                <div class="biometrics-network-port">Port <?= e((string)($device['port'] ?? '4370')) ?></div>
              </div>
            </td>
            <td data-label="Status">
              <div class="biometrics-status-wrap">
                <span class="badge biometrics-status-badge <?= $isActive ? 'is-active' : 'is-inactive' ?>">
                  <?= $isActive ? 'Active' : 'Inactive' ?>
                </span>
              </div>
            </td>
            <td data-label="Actions" class="table-actions-cell">
              <div class="actions row-actions">
                <button
                  class="btn"
                  type="button"
                  data-open-modal="biometricEditModal"
                  data-id="<?= e((string)($device['id'] ?? '')) ?>"
                  data-building_id="<?= e((string)($device['building_id'] ?? '')) ?>"
                  data-device_name="<?= e((string)($device['device_name'] ?? '')) ?>"
                  data-device_model="<?= e((string)($device['device_model'] ?? 'K40')) ?>"
                  data-ip_address="<?= e((string)($device['ip_address'] ?? '')) ?>"
                  data-port="<?= e((string)($device['port'] ?? '4370')) ?>"
                  data-serial_number="<?= e((string)($device['serial_number'] ?? '')) ?>"
                  data-notes="<?= e((string)($device['notes'] ?? '')) ?>"
                  data-is_active="<?= e((string)($device['is_active'] ?? '1')) ?>"
                  data-is_enrollment_device="<?= e((string)($device['is_enrollment_device'] ?? '0')) ?>"
                >Edit</button>

                <?php if ($isEnrollmentDevice): ?>
                  <form method="post" action="<?= e(Response::url('/buildings/biometrics/sync-employees')) ?>" data-confirm="Import enrolled employee UIDs from this enrollment device?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)($device['id'] ?? '')) ?>">
                    <button class="btn primary" type="submit">Import Users</button>
                  </form>

                  <form method="post" action="<?= e(Response::url('/buildings/biometrics/push-enrollments')) ?>" data-confirm="Push matched employee users and fingerprint templates from this enrollment device to the other active devices in the same building?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)($device['id'] ?? '')) ?>">
                    <button class="btn primary" type="submit">Push Devices</button>
                  </form>
                <?php endif; ?>

                <form method="post" action="<?= e(Response::url('/buildings/biometrics/delete')) ?>" data-confirm="Delete biometrics device?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)($device['id'] ?? '')) ?>">
                  <button class="btn danger" type="submit">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="6" class="small biometrics-empty">
            <?= $hasBiometricsFilter ? 'No biometrics devices matched the selected filter.' : 'No biometrics devices added yet.' ?>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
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
})();
</script>
