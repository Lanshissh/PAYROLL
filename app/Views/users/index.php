<?php
use App\Core\CSRF;
use App\Core\Response;

// Admin-only view (controller already enforces it)
$agencies   = $agencies ?? [];
$buildings  = $buildings ?? [];
$users      = $users ?? [];

$pageTitle = 'Users';
?>

<div class="users-page">
  <h1><?= e($pageTitle) ?></h1>

  <div class="actions page-top-actions">
    <button class="btn primary" id="tourAddUserBtn" type="button" data-open-modal="userCreateModal">
      + Add User
    </button>
  </div>

  <div class="card">
    <div class="table-wrap" id="tourUsersTable">
      <table class="table responsive-table">
        <thead>
          <tr>
            <th style="width:70px;">ID</th>
            <th style="min-width:180px;">Name</th>
            <th style="min-width:160px;">Username</th>
            <th style="min-width:120px;">Role</th>
            <th style="min-width:180px;">Agency</th>
            <th style="min-width:180px;">Building</th>
            <th style="min-width:120px;">Status</th>
            <th style="width:240px;">Actions</th>
          </tr>
        </thead>

        <tbody>
        <?php foreach ($users as $u): ?>
          <?php
            $role = $u['role'] ?? '';
            // Employee accounts are managed in Employees page now; if any exists, just display normally here.
            $agencyLabel = ($role === 'agency') ? ($u['agency_name'] ?? '-') : '-';
            $buildingLabel = ($role === 'finance') ? ($u['building_name'] ?? '-') : '-';
          ?>
          <tr>
            <td data-label="ID"><?= e((string)$u['id']) ?></td>
            <td data-label="Name"><?= e($u['name'] ?? '') ?></td>
            <td data-label="Username"><?= e($u['username'] ?? '') ?></td>

            <td data-label="Role">
              <span class="badge"><?= e($role) ?></span>
            </td>

            <td data-label="Agency"><?= e($agencyLabel) ?></td>
            <td data-label="Building"><?= e($buildingLabel) ?></td>

            <td data-label="Status">
              <?php if ((int)($u['is_active'] ?? 1) === 1): ?>
                <span class="badge ok">active</span>
              <?php else: ?>
                <span class="badge danger">inactive</span>
              <?php endif; ?>
            </td>

            <td data-label="Actions" class="actions row-actions">
              <button
                class="btn tour-edit-btn"
                type="button"
                data-open-modal="userEditModal"
                data-id="<?= e((string)$u['id']) ?>"
                data-name="<?= e($u['name'] ?? '') ?>"
                data-username="<?= e($u['username'] ?? '') ?>"
                data-role="<?= e($role) ?>"
                data-agency_id="<?= e((string)($u['agency_id'] ?? '')) ?>"
                data-building_id="<?= e((string)($u['building_id'] ?? '')) ?>"
              >Edit</button>

              <form
                method="post"
                action="<?= e(Response::url('/users/delete')) ?>"
                data-confirm="<?= (int)($u['is_active'] ?? 1)===1 ? 'Deactivate this user?' : 'Activate this user?' ?>"
              >
                <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                <input type="hidden" name="id" value="<?= e((string)$u['id']) ?>">

                <button class="btn tour-toggle-btn <?= (int)($u['is_active'] ?? 1)===1 ? 'danger' : '' ?>" type="submit">
                  <?= (int)($u['is_active'] ?? 1)===1 ? 'Deactivate' : 'Activate' ?>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Help Floating Button ( ? ) -->
  <button type="button" class="help-fab" id="usersHelpFab" aria-label="Users help" title="How to use Users">?</button>

  <!-- Guided Tour Overlay -->
  <div class="tour-overlay" id="usersTour" aria-hidden="true"
       style="--hole-x: 0px; --hole-y: 0px; --hole-w: 0px; --hole-h: 0px; --hole-r: 14px;">
    <div class="tour-spotlight" id="usersTourSpotlight" aria-hidden="true"></div>

    <div class="tour-tooltip" id="usersTourTooltip" role="dialog" aria-modal="true" aria-labelledby="usersTourTitle">
      <div class="tour-tooltip__header">
        <h3 class="tour-tooltip__title" id="usersTourTitle">How to use Users</h3>
        <button type="button" class="tour-x" id="usersTourExitTop" aria-label="Exit tour">✕</button>
      </div>

      <div class="tour-tooltip__body">
        <div class="tour-tooltip__stepTitle" id="usersTourStepTitle">Step</div>
        <div class="tour-tooltip__text" id="usersTourText"></div>
        <div class="tour-tooltip__progress" id="usersTourProgress">Step 1 of 4</div>
      </div>

      <div class="tour-tooltip__footer">
        <button class="btn" type="button" id="usersTourBack">Back</button>
        <div class="tour-tooltip__footerRight">
          <button class="btn" type="button" id="usersTourExit">Exit</button>
          <button class="btn primary" type="button" id="usersTourNext">Next</button>
        </div>
      </div>
    </div>
  </div>

  <!-- CREATE MODAL -->
  <div class="modal-overlay" id="userCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <h3 class="modal-title">Create User</h3>
        <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
      </div>

      <form method="post" action="<?= e(Response::url('/users/store')) ?>">
        <div class="modal-body">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

          <div class="grid-2">
            <div>
              <label>Name</label>
              <input class="input" name="name" id="create_user_name" required>
            </div>
            <div>
              <label>Username</label>
              <input class="input" name="username" id="create_user_username" required>
            </div>
          </div>

          <div class="grid-2">
            <div>
              <label>Password</label>
              <input class="input" type="password" name="password" required>
            </div>

            <div>
              <label>Role</label>
              <select name="role" id="create_user_role" required>
                <option value="" disabled selected>Select role…</option>
                <option value="admin">admin</option>
                <option value="operator">operator</option>
                <option value="agency">agency</option>
                <option value="finance">finance</option>
              </select>
              <div class="small">Employee accounts are created in <b>Employees</b> page.</div>
            </div>
          </div>

          <div class="grid-2">
            <div id="create_agency_wrap" style="display:none;">
              <label>Agency</label>
              <select name="agency_id" id="create_user_agency_id">
                <option value="" disabled selected>Select agency…</option>
                <?php foreach ($agencies as $a): ?>
                  <option value="<?= e((string)$a['id']) ?>"><?= e($a['name'] ?? '') ?></option>
                <?php endforeach; ?>
              </select>
              <div class="small">Required when role is <b>agency</b>.</div>
            </div>

            <div id="create_building_wrap" style="display:none;">
              <label>Building</label>
              <select name="building_id" id="create_user_building_id">
                <option value="" disabled selected>Select building…</option>
                <?php foreach ($buildings as $b): ?>
                  <option value="<?= e((string)$b['id']) ?>"><?= e($b['name'] ?? '') ?></option>
                <?php endforeach; ?>
              </select>
              <div class="small">Required when role is <b>finance</b>.</div>
            </div>
          </div>

          <label style="margin-top:10px;">Status</label>
          <select class="input" name="is_active">
            <option value="1" selected>active</option>
            <option value="0">inactive</option>
          </select>
        </div>

        <div class="modal-actions">
          <button class="btn" type="button" data-close-modal>Cancel</button>
          <button class="btn primary" type="submit">Save</button>
        </div>
      </form>
    </div>
  </div>

  <!-- EDIT MODAL -->
  <div class="modal-overlay" id="userEditModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <h3 class="modal-title">Edit User</h3>
        <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
      </div>

      <form method="post" action="<?= e(Response::url('/users/update')) ?>">
        <div class="modal-body">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" id="edit_user_id" value="">

          <div class="grid-2">
            <div>
              <label>Name</label>
              <input class="input" name="name" id="edit_user_name" required>
            </div>
            <div>
              <label>Username</label>
              <input class="input" name="username" id="edit_user_username" required>
            </div>
          </div>

          <div class="grid-2">
            <div>
              <label>Role</label>
              <select name="role" id="edit_user_role" required>
                <option value="admin">admin</option>
                <option value="operator">operator</option>
                <option value="agency">agency</option>
                <option value="finance">finance</option>
              </select>
              <div class="small">Employee accounts are managed in <b>Employees</b> page.</div>
            </div>

            <div>
              <label>New Password (optional)</label>
              <input class="input" type="password" name="password" placeholder="Leave blank to keep current">
            </div>
          </div>

          <div class="grid-2">
            <div id="edit_agency_wrap" style="display:none;">
              <label>Agency</label>
              <select name="agency_id" id="edit_user_agency_id">
                <option value="" disabled>Select agency…</option>
                <?php foreach ($agencies as $a): ?>
                  <option value="<?= e((string)$a['id']) ?>"><?= e($a['name'] ?? '') ?></option>
                <?php endforeach; ?>
              </select>
              <div class="small">Required when role is <b>agency</b>.</div>
            </div>

            <div id="edit_building_wrap" style="display:none;">
              <label>Building</label>
              <select name="building_id" id="edit_user_building_id">
                <option value="" disabled>Select building…</option>
                <?php foreach ($buildings as $b): ?>
                  <option value="<?= e((string)$b['id']) ?>"><?= e($b['name'] ?? '') ?></option>
                <?php endforeach; ?>
              </select>
              <div class="small">Required when role is <b>finance</b>.</div>
            </div>
          </div>

          <label style="margin-top:10px;">Status</label>
          <select class="input" name="is_active" id="edit_user_is_active">
            <option value="1">active</option>
            <option value="0">inactive</option>
          </select>
        </div>

        <div class="modal-actions">
          <button class="btn" type="button" data-close-modal>Cancel</button>
          <button class="btn primary" type="submit">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
(function(){
  // Modal system
  function openModal(id){
    var overlay = document.getElementById(id);
    if(!overlay) return;
    overlay.classList.add('is-open');
    overlay.setAttribute('aria-hidden', 'false');
    var first = overlay.querySelector('input, select, textarea, button');
    if(first) setTimeout(function(){ first.focus(); }, 0);
  }

  function closeModal(overlay){
    if(!overlay) return;
    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
  }

  // Confirm activate/deactivate
  document.addEventListener('submit', function(e){
    var form = e.target;
    if(form && form.hasAttribute('data-confirm')){
      var msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if(!confirm(msg)) e.preventDefault();
    }
  });

  function applyRoleUI(role, agencyWrap, buildingWrap, agencySelect, buildingSelect){
    if(!agencyWrap || !buildingWrap) return;

    if(role === 'agency'){
      agencyWrap.style.display = '';
      buildingWrap.style.display = 'none';
      if(buildingSelect) buildingSelect.value = '';
    } else if(role === 'finance'){
      buildingWrap.style.display = '';
      agencyWrap.style.display = 'none';
      if(agencySelect) agencySelect.value = '';
    } else {
      agencyWrap.style.display = 'none';
      buildingWrap.style.display = 'none';
      if(agencySelect) agencySelect.value = '';
      if(buildingSelect) buildingSelect.value = '';
    }
  }

  // CREATE wires
  var createRoleEl = document.getElementById('create_user_role');
  var createAgencyWrap = document.getElementById('create_agency_wrap');
  var createBuildingWrap = document.getElementById('create_building_wrap');
  var createAgencySel = document.getElementById('create_user_agency_id');
  var createBuildingSel = document.getElementById('create_user_building_id');

  if(createRoleEl){
    createRoleEl.addEventListener('change', function(){
      applyRoleUI(createRoleEl.value, createAgencyWrap, createBuildingWrap, createAgencySel, createBuildingSel);
    });
  }

  // EDIT wires
  var editRole = document.getElementById('edit_user_role');
  var editAgencyWrap = document.getElementById('edit_agency_wrap');
  var editBuildingWrap = document.getElementById('edit_building_wrap');
  var editAgencySel = document.getElementById('edit_user_agency_id');
  var editBuildingSel = document.getElementById('edit_user_building_id');

  if(editRole){
    editRole.addEventListener('change', function(){
      applyRoleUI(editRole.value, editAgencyWrap, editBuildingWrap, editAgencySel, editBuildingSel);
    });
  }

  // open/close modal actions + fill edit form
  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'userEditModal'){
        document.getElementById('edit_user_id').value = openBtn.getAttribute('data-id') || '';
        document.getElementById('edit_user_name').value = openBtn.getAttribute('data-name') || '';
        document.getElementById('edit_user_username').value = openBtn.getAttribute('data-username') || '';

        var roleVal = openBtn.getAttribute('data-role') || 'operator';
        if(editRole) editRole.value = roleVal;

        if(editAgencySel) editAgencySel.value = openBtn.getAttribute('data-agency_id') || '';
        if(editBuildingSel) editBuildingSel.value = openBtn.getAttribute('data-building_id') || '';

        // infer active status from button label (fallback). Prefer not to rely on it; controller will handle anyway.
        var row = openBtn.closest('tr');
        var isActive = 1;
        if(row){
          var badge = row.querySelector('.badge.ok, .badge.danger');
          if(badge && badge.textContent.trim().toLowerCase() === 'inactive') isActive = 0;
        }
        var activeSel = document.getElementById('edit_user_is_active');
        if(activeSel) activeSel.value = String(isActive);

        applyRoleUI(roleVal, editAgencyWrap, editBuildingWrap, editAgencySel, editBuildingSel);
      }

      if(modalId === 'userCreateModal'){
        // reset create form state
        if(createRoleEl){
          createRoleEl.value = '';
          if(createAgencySel) createAgencySel.value = '';
          if(createBuildingSel) createBuildingSel.value = '';
          applyRoleUI('', createAgencyWrap, createBuildingWrap, createAgencySel, createBuildingSel);
        }
      }

      openModal(modalId);
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }

    if(e.target.classList.contains('modal-overlay')){
      closeModal(e.target);
      return;
    }
  });

  // Guided Tour (simple)
  var tour = {
    isOpen: false,
    current: 0,
    steps: [],
    overlay: document.getElementById('usersTour'),
    spotlight: document.getElementById('usersTourSpotlight'),
    tooltip: document.getElementById('usersTourTooltip'),
    stepTitleEl: document.getElementById('usersTourStepTitle'),
    textEl: document.getElementById('usersTourText'),
    progressEl: document.getElementById('usersTourProgress'),
    btnBack: document.getElementById('usersTourBack'),
    btnNext: document.getElementById('usersTourNext'),
    btnExit: document.getElementById('usersTourExit'),
    btnExitTop: document.getElementById('usersTourExitTop'),
    helpFab: document.getElementById('usersHelpFab')
  };

  function findFirst(sel){ return document.querySelector(sel); }
  function clamp(n, min, max){ return Math.max(min, Math.min(max, n)); }

  function buildTourSteps(){
    tour.steps = [
      {
        title: "Step 1: Add a user",
        text: "Click “+ Add User”, set the role (admin/operator/agency/finance), then Save.",
        getTarget: function(){ return document.getElementById('tourAddUserBtn'); }
      },
      {
        title: "Step 2: View the list",
        text: "This table shows users and their status. On mobile it becomes cards.",
        getTarget: function(){ return document.getElementById('tourUsersTable'); }
      },
      {
        title: "Step 3: Edit",
        text: "Click Edit to update details. For agency role, you must select an agency. For finance role, select a building.",
        getTarget: function(){ return findFirst('.tour-edit-btn'); }
      },
      {
        title: "Step 4: Activate / Deactivate",
        text: "Use Activate/Deactivate to control access.",
        getTarget: function(){ return findFirst('.tour-toggle-btn'); }
      }
    ];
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

  document.addEventListener('keydown', function(e){
    if(e.key === 'Escape'){
      document.querySelectorAll('.modal-overlay.is-open').forEach(function(overlay){
        closeModal(overlay);
      });
      if(tour && tour.isOpen) closeTour();
    }
    if(tour && tour.isOpen){
      if(e.key === 'ArrowRight') nextStep();
      if(e.key === 'ArrowLeft') prevStep();
    }
  });
})();
</script>