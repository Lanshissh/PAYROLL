<?php
use App\Core\CSRF;
use App\Core\Response;

$biometricsDevices = $biometricsDevices ?? [];
?>
<h1>Buildings</h1>

<div class="actions page-top-actions">
  <button class="btn primary" id="tourAddBuildingBtn" type="button" data-open-modal="buildingCreateModal">+ Add Building</button>
  <button class="btn" type="button" data-open-modal="biometricCreateModal">+ Add Biometrics</button>
</div>

<div class="card">
  <!-- ✅ Wrap table for scroll fallback on small screens -->
  <div class="table-wrap" id="tourBuildingsTable">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="width:90px;">ID</th>
          <th>Name</th>
          <th style="width:220px;">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($buildings as $b): ?>
        <tr>
          <td data-label="ID"><?= e((string)($b['building_code'] ?? $b['id'])) ?></td>
          <td data-label="Name"><?= e($b['name']) ?></td>
          <td data-label="Actions" class="actions row-actions">
            <button
              class="btn tour-edit-btn"
              type="button"
              data-open-modal="buildingEditModal"
              data-id="<?= e((string)$b['id']) ?>"
              data-name="<?= e($b['name']) ?>"
            >Edit</button>

            <form method="post" action="<?= e(Response::url('/buildings/delete')) ?>" data-confirm="Delete building?">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$b['id']) ?>">
              <button class="btn danger tour-delete-btn" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card" style="margin-top:20px;">
  <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:14px;">
    <div>
      <h2 style="margin:0 0 6px;">Biometrics Devices</h2>
      <div class="small" style="max-width:720px;">
        Manage ZKTeco devices per building. Save the device name, assigned building, IP address, port, and status so each building's K40 can be tracked from one place.
      </div>
    </div>
  </div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="width:90px;">ID</th>
          <th>Device</th>
          <th>Building</th>
          <th>IP Address</th>
          <th style="width:90px;">Port</th>
          <th style="width:100px;">Status</th>
          <th style="width:220px;">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($biometricsDevices !== []): ?>
        <?php foreach ($biometricsDevices as $device): ?>
          <?php $isActive = (int)($device['is_active'] ?? 0) === 1; ?>
          <tr>
            <td data-label="ID"><?= e((string)($device['id'] ?? '')) ?></td>
            <td data-label="Device">
              <div style="font-weight:700;"><?= e((string)($device['device_name'] ?? '')) ?></div>
              <div class="small"><?= e((string)($device['device_model'] ?? 'K40')) ?><?= !empty($device['serial_number']) ? ' • SN: ' . e((string)$device['serial_number']) : '' ?></div>
            </td>
            <td data-label="Building"><?= e((string)($device['building_name'] ?? '')) ?></td>
            <td data-label="IP Address"><?= e((string)($device['ip_address'] ?? '')) ?></td>
            <td data-label="Port"><?= e((string)($device['port'] ?? '4370')) ?></td>
            <td data-label="Status">
              <span class="badge <?= $isActive ? 'success' : '' ?>" style="<?= $isActive ? '' : 'background:#e5e7eb;color:#374151;border-color:#d1d5db;' ?>">
                <?= $isActive ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td data-label="Actions" class="actions row-actions">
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
              >Edit</button>

              <form method="post" action="<?= e(Response::url('/buildings/biometrics/delete')) ?>" data-confirm="Delete biometrics device?">
                <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                <input type="hidden" name="id" value="<?= e((string)($device['id'] ?? '')) ?>">
                <button class="btn danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7" class="small" style="padding:18px;">No biometrics devices added yet.</td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Help Floating Button ( ? ) -->
<button
  type="button"
  class="help-fab"
  id="buildingsHelpFab"
  aria-label="Buildings help"
  title="How to use Buildings"
>?</button>

<!-- ✅ Guided Tour Overlay (blur background with spotlight cut-out) -->
<div class="tour-overlay" id="buildingsTour" aria-hidden="true" style="--hole-x: 0px; --hole-y: 0px; --hole-w: 0px; --hole-h: 0px; --hole-r: 14px;">
  <div class="tour-spotlight" id="buildingsTourSpotlight" aria-hidden="true"></div>

  <div class="tour-tooltip" id="buildingsTourTooltip" role="dialog" aria-modal="true" aria-labelledby="buildingsTourTitle">
    <div class="tour-tooltip__header">
      <h3 class="tour-tooltip__title" id="buildingsTourTitle">How to use Buildings</h3>
      <button type="button" class="tour-x" id="buildingsTourExitTop" aria-label="Exit tour">✕</button>
    </div>

    <div class="tour-tooltip__body">
      <div class="tour-tooltip__stepTitle" id="buildingsTourStepTitle">Step</div>
      <div class="tour-tooltip__text" id="buildingsTourText"></div>
      <div class="tour-tooltip__progress" id="buildingsTourProgress">Step 1 of 5</div>
    </div>

    <div class="tour-tooltip__footer">
      <button class="btn" type="button" id="buildingsTourBack">Back</button>
      <div class="tour-tooltip__footerRight">
        <button class="btn" type="button" id="buildingsTourExit">Exit</button>
        <button class="btn primary" type="button" id="buildingsTourNext">Next</button>
      </div>
    </div>
  </div>
</div>

<!-- CREATE MODAL -->
<div class="modal-overlay" id="buildingCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Building</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/buildings/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Building Name</label>
        <input class="input" name="name" required>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="buildingEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Building</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/buildings/update')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="edit_building_id" value="">

        <label>Building Name</label>
        <input class="input" name="name" id="edit_building_name" value="" required>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Update</button>
      </div>
    </form>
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
          <?php foreach ($buildings as $b): ?>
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
          <?php foreach ($buildings as $b): ?>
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
  function openModal(id){
    var overlay = document.getElementById(id);
    if(!overlay) return;
    overlay.classList.add('is-open');
    overlay.setAttribute('aria-hidden', 'false');

    var firstInput = overlay.querySelector('input, select, textarea, button');
    if(firstInput) setTimeout(function(){ firstInput.focus(); }, 0);
  }

  function closeModal(overlay){
    if(!overlay) return;
    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
  }

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'buildingEditModal'){
        var id = openBtn.getAttribute('data-id') || '';
        var name = openBtn.getAttribute('data-name') || '';

        var idEl = document.getElementById('edit_building_id');
        var nameEl = document.getElementById('edit_building_name');
        if(idEl) idEl.value = id;
        if(nameEl) nameEl.value = name;
      }

      if(modalId === 'biometricEditModal'){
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
      }

      openModal(modalId);
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }

  });

  // confirm delete
  document.addEventListener('submit', function(e){
    var form = e.target;
    if(form && form.hasAttribute('data-confirm')){
      var msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if(!confirm(msg)) e.preventDefault();
    }
  });

  // ---------------------------------------
  // ✅ Buildings Guided Tour (blur + spotlight cut-out)
  // ---------------------------------------
  var tour = {
    isOpen: false,
    current: 0,
    steps: [],
    overlay: document.getElementById('buildingsTour'),
    spotlight: document.getElementById('buildingsTourSpotlight'),
    tooltip: document.getElementById('buildingsTourTooltip'),
    stepTitleEl: document.getElementById('buildingsTourStepTitle'),
    textEl: document.getElementById('buildingsTourText'),
    progressEl: document.getElementById('buildingsTourProgress'),
    btnBack: document.getElementById('buildingsTourBack'),
    btnNext: document.getElementById('buildingsTourNext'),
    btnExit: document.getElementById('buildingsTourExit'),
    btnExitTop: document.getElementById('buildingsTourExitTop'),
    helpFab: document.getElementById('buildingsHelpFab')
  };

  function findFirst(sel){ return document.querySelector(sel); }

  function buildTourSteps(){
    tour.steps = [
      {
        title: "Step 1: Add a building",
        text: "Click “+ Add Building” to open the form. Enter the building name, then click Save.",
        getTarget: function(){ return document.getElementById('tourAddBuildingBtn'); }
      },
      {
        title: "Step 2: View the building list",
        text: "This table shows all buildings. On mobile, it becomes cards. Scroll if there are many records.",
        getTarget: function(){ return document.getElementById('tourBuildingsTable'); }
      },
      {
        title: "Step 3: Edit a building",
        text: "Click Edit to rename a building, then click Update.",
        getTarget: function(){ return findFirst('.tour-edit-btn'); }
      },
      {
        title: "Step 4: Delete a building",
        text: "Click Delete to remove a building. If it’s linked to employees/records, reassign those first.",
        getTarget: function(){ return findFirst('.tour-delete-btn'); }
      },
      {
        title: "Step 5: Help anytime",
        text: "Click the “?” button anytime to re-open this guide.",
        getTarget: function(){ return document.getElementById('buildingsHelpFab'); }
      }
    ];
  }

  function clamp(n, min, max){ return Math.max(min, Math.min(max, n)); }

  function openTour(){
    if(!tour.overlay || !tour.tooltip || !tour.spotlight) return;

    buildTourSteps();
    tour.current = 0;
    tour.isOpen = true;

    tour.overlay.classList.add('is-open');
    tour.overlay.setAttribute('aria-hidden', 'false');

    renderTour();

    window.addEventListener('resize', renderTour, {passive:true});
    window.addEventListener('scroll', renderTour, {passive:true});

    setTimeout(function(){ if(tour.btnNext) tour.btnNext.focus(); }, 0);
  }

  function closeTour(){
    tour.isOpen = false;
    if(!tour.overlay) return;

    tour.overlay.classList.remove('is-open');
    tour.overlay.setAttribute('aria-hidden', 'true');

    // reset hole + spotlight
    tour.overlay.style.setProperty('--hole-x', '0px');
    tour.overlay.style.setProperty('--hole-y', '0px');
    tour.overlay.style.setProperty('--hole-w', '0px');
    tour.overlay.style.setProperty('--hole-h', '0px');

    tour.spotlight.style.top = '0px';
    tour.spotlight.style.left = '0px';
    tour.spotlight.style.width = '0px';
    tour.spotlight.style.height = '0px';

    window.removeEventListener('resize', renderTour);
    window.removeEventListener('scroll', renderTour);
  }

  function placeTooltip(rect){
    var tip = tour.tooltip;
    if(!tip) return;

    tip.style.visibility = 'hidden';
    tip.style.display = 'block';

    var tipRect = tip.getBoundingClientRect();
    var vw = window.innerWidth;
    var vh = window.innerHeight;
    var gap = 12;

    var top = rect.bottom + gap;
    if(top + tipRect.height > vh - 10){
      top = rect.top - tipRect.height - gap;
    }
    top = clamp(top, 10, vh - tipRect.height - 10);

    var left = rect.left;
    if(left + tipRect.width > vw - 10){
      left = vw - tipRect.width - 10;
    }
    left = clamp(left, 10, vw - tipRect.width - 10);

    tip.style.top = top + 'px';
    tip.style.left = left + 'px';

    tip.style.visibility = 'visible';
  }

  function renderCutout(targetEl){
    var pad = 10;
    if(!tour.overlay || !tour.spotlight) return;

    if(!targetEl){
      var vw = window.innerWidth, vh = window.innerHeight;
      var w = Math.min(520, vw - 40), h = 90;
      var left = (vw - w)/2, top = (vh - h)/2;

      tour.overlay.style.setProperty('--hole-x', left + 'px');
      tour.overlay.style.setProperty('--hole-y', top + 'px');
      tour.overlay.style.setProperty('--hole-w', w + 'px');
      tour.overlay.style.setProperty('--hole-h', h + 'px');
      tour.overlay.style.setProperty('--hole-r', '14px');

      tour.spotlight.style.top = top + 'px';
      tour.spotlight.style.left = left + 'px';
      tour.spotlight.style.width = w + 'px';
      tour.spotlight.style.height = h + 'px';

      placeTooltip({top: top, left: left, bottom: top+h, right: left+w});
      return;
    }

    try{ targetEl.scrollIntoView({behavior:'smooth', block:'center', inline:'center'}); }catch(_){}

    var r = targetEl.getBoundingClientRect();
    var x = Math.max(8, r.left - pad);
    var y = Math.max(8, r.top - pad);
    var w2 = Math.min(window.innerWidth - x - 8, r.width + pad*2);
    var h2 = Math.min(window.innerHeight - y - 8, r.height + pad*2);

    tour.overlay.style.setProperty('--hole-x', x + 'px');
    tour.overlay.style.setProperty('--hole-y', y + 'px');
    tour.overlay.style.setProperty('--hole-w', w2 + 'px');
    tour.overlay.style.setProperty('--hole-h', h2 + 'px');
    tour.overlay.style.setProperty('--hole-r', '14px');

    tour.spotlight.style.top = y + 'px';
    tour.spotlight.style.left = x + 'px';
    tour.spotlight.style.width = w2 + 'px';
    tour.spotlight.style.height = h2 + 'px';

    placeTooltip({top: y, left: x, bottom: y+h2, right: x+w2});
  }

  function renderTour(){
    if(!tour.isOpen) return;
    var step = tour.steps[tour.current];
    if(!step) return;

    var target = step.getTarget ? step.getTarget() : null;

    if(tour.stepTitleEl) tour.stepTitleEl.textContent = step.title || ('Step ' + (tour.current+1));
    if(tour.textEl) tour.textEl.textContent = step.text || '';
    if(tour.progressEl) tour.progressEl.textContent = 'Step ' + (tour.current+1) + ' of ' + tour.steps.length;

    if(tour.btnBack) tour.btnBack.disabled = tour.current === 0;
    if(tour.btnNext) tour.btnNext.textContent = (tour.current === tour.steps.length - 1) ? 'Finish' : 'Next';

    renderCutout(target);
  }

  function nextStep(){
    if(tour.current < tour.steps.length - 1){
      tour.current++;
      renderTour();
    }else{
      closeTour();
    }
  }

  function prevStep(){
    if(tour.current > 0){
      tour.current--;
      renderTour();
    }
  }

  if(tour.helpFab){
    tour.helpFab.addEventListener('click', function(){
      if(tour.isOpen) return;
      openTour();
    });
  }

  if(tour.btnNext) tour.btnNext.addEventListener('click', nextStep);
  if(tour.btnBack) tour.btnBack.addEventListener('click', prevStep);
  if(tour.btnExit) tour.btnExit.addEventListener('click', closeTour);
  if(tour.btnExitTop) tour.btnExitTop.addEventListener('click', closeTour);

  // block clicks passing through
  if(tour.overlay){
    tour.overlay.addEventListener('click', function(e){
      e.preventDefault();
      e.stopPropagation();
    });
  }

  document.addEventListener('keydown', function(e){
    if(e.key === 'Escape'){
      if(tour && tour.isOpen){
        closeTour();
      }
    }
    if(tour && tour.isOpen){
      if(e.key === 'ArrowRight'){ nextStep(); }
      if(e.key === 'ArrowLeft'){ prevStep(); }
    }
  });
})();
</script>
