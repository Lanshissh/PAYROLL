<?php
use App\Core\CSRF;
use App\Core\Response;

$companyBuildingMap = [];
$usedBuildingIds = [];

if (!empty($companies) && is_array($companies)) {
  foreach ($companies as $companyItem) {
    $companyId = (int)($companyItem['id'] ?? 0);
    $companyBuildingMap[$companyId] = [];

    if (isset($companyItem['building_ids']) && is_array($companyItem['building_ids'])) {
      $companyBuildingMap[$companyId] = array_map('strval', $companyItem['building_ids']);
    } elseif (isset($companyItem['company_building_ids']) && is_array($companyItem['company_building_ids'])) {
      $companyBuildingMap[$companyId] = array_map('strval', $companyItem['company_building_ids']);
    }

    foreach ($companyBuildingMap[$companyId] as $usedBuildingId) {
      $usedBuildingIds[(string)$usedBuildingId] = true;
    }
  }
}
?>
<h1>Companies</h1>

<div class="actions page-top-actions">
  <button class="btn primary" id="tourAddCompanyBtn" type="button" data-open-modal="companyCreateModal">+ Add Company</button>
</div>

<div class="card">
  <div class="table-wrap" id="tourCompaniesTable">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="width:90px;">ID</th>
          <th>Name</th>
          <th>Buildings</th>
          <th style="width:220px;">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($companies as $c): ?>
        <?php
          $assignedBuildingIds = [];

          if (isset($c['building_ids']) && is_array($c['building_ids'])) {
              $assignedBuildingIds = array_map('strval', $c['building_ids']);
          } elseif (isset($c['company_building_ids']) && is_array($c['company_building_ids'])) {
              $assignedBuildingIds = array_map('strval', $c['company_building_ids']);
          }

          $assignedBuildingNames = [];
          if (!empty($buildings) && is_array($buildings)) {
              foreach ($buildings as $b) {
                  $buildingId = (string)($b['id'] ?? '');
                  if (in_array($buildingId, $assignedBuildingIds, true)) {
                      $assignedBuildingNames[] = $b['name'] ?? '';
                  }
              }
          }

          $assignedBuildingNamesText = !empty($assignedBuildingNames)
              ? implode(', ', array_filter($assignedBuildingNames))
              : '—';
        ?>
        <tr>
          <td data-label="ID"><?= e((string)($c['company_code'] ?? $c['id'])) ?></td>
          <td data-label="Name"><?= e($c['name']) ?></td>
          <td data-label="Buildings"><?= e($assignedBuildingNamesText) ?></td>
          <td data-label="Actions" class="actions row-actions">
            <button
              class="btn tour-edit-btn"
              type="button"
              data-open-modal="companyEditModal"
              data-id="<?= e((string)$c['id']) ?>"
              data-name="<?= e($c['name']) ?>"
              data-building-ids="<?= e(json_encode($assignedBuildingIds)) ?>"
            >Edit</button>

            <form method="post" action="<?= e(Response::url('/companies/delete')) ?>" data-confirm="Delete this company?">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$c['id']) ?>">
              <button class="btn danger tour-delete-btn" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Help Floating Button -->
<button
  type="button"
  class="help-fab"
  id="companiesHelpFab"
  aria-label="Companies help"
  title="How to use Companies"
>?</button>

<!-- Guided Tour Overlay -->
<div class="tour-overlay" id="companiesTour" aria-hidden="true" style="--hole-x: 0px; --hole-y: 0px; --hole-w: 0px; --hole-h: 0px; --hole-r: 14px;">
  <div class="tour-spotlight" id="companiesTourSpotlight" aria-hidden="true"></div>

  <div class="tour-tooltip" id="companiesTourTooltip" role="dialog" aria-modal="true" aria-labelledby="companiesTourTitle">
    <div class="tour-tooltip__header">
      <h3 class="tour-tooltip__title" id="companiesTourTitle">How to use Companies</h3>
      <button type="button" class="tour-x" id="companiesTourExitTop" aria-label="Exit tour">✕</button>
    </div>

    <div class="tour-tooltip__body">
      <div class="tour-tooltip__stepTitle" id="companiesTourStepTitle">Step</div>
      <div class="tour-tooltip__text" id="companiesTourText"></div>
      <div class="tour-tooltip__progress" id="companiesTourProgress">Step 1 of 5</div>
    </div>

    <div class="tour-tooltip__footer">
      <button class="btn" type="button" id="companiesTourBack">Back</button>
      <div class="tour-tooltip__footerRight">
        <button class="btn" type="button" id="companiesTourExit">Exit</button>
        <button class="btn primary" type="button" id="companiesTourNext">Next</button>
      </div>
    </div>
  </div>
</div>

<!-- CREATE MODAL -->
<div class="modal-overlay" id="companyCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Company</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/companies/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Name</label>
        <input class="input" name="name" required>

        <label style="display:block; margin-top:16px;">Manage Building</label>
        <div class="checkbox-group">
          <?php
            $hasAvailableCreateBuildings = false;
            if (!empty($buildings) && is_array($buildings)):
              foreach ($buildings as $b):
                $buildingId = (string)($b['id'] ?? '');
                if (isset($usedBuildingIds[$buildingId])) {
                  continue;
                }
                $hasAvailableCreateBuildings = true;
          ?>
            <label class="checkbox-item" style="display:flex; align-items:center; gap:8px; margin:8px 0;">
              <input type="checkbox" name="building_ids[]" value="<?= e($buildingId) ?>">
              <span><?= e($b['name'] ?? '') ?></span>
            </label>
          <?php
              endforeach;
            endif;
          ?>

          <?php if (!$hasAvailableCreateBuildings): ?>
            <div class="text-muted">No available buildings.</div>
          <?php endif; ?>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="companyEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Company</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/companies/update')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="edit_company_id" value="">

        <label>Name</label>
        <input class="input" name="name" id="edit_company_name" value="" required>

        <label style="display:block; margin-top:16px;">Manage Building</label>
        <div class="checkbox-group">
          <?php if (!empty($buildings) && is_array($buildings)): ?>
            <?php foreach ($buildings as $b): ?>
              <?php
                $buildingId = (string)($b['id'] ?? '');
                $ownerCompanyId = 0;

                foreach ($companyBuildingMap as $mapCompanyId => $mapBuildingIds) {
                  if (in_array($buildingId, $mapBuildingIds, true)) {
                    $ownerCompanyId = (int)$mapCompanyId;
                    break;
                  }
                }
              ?>
              <label
                class="checkbox-item edit-building-option"
                data-building-id="<?= e($buildingId) ?>"
                data-owner-company-id="<?= e((string)$ownerCompanyId) ?>"
                style="display:none; align-items:center; gap:8px; margin:8px 0;"
              >
                <input
                  type="checkbox"
                  name="building_ids[]"
                  value="<?= e($buildingId) ?>"
                  class="edit-building-checkbox"
                >
                <span><?= e($b['name'] ?? '') ?></span>
              </label>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="text-muted">No buildings available.</div>
          <?php endif; ?>

          <div class="text-muted" id="editNoBuildingsMessage" style="display:none;">No available buildings.</div>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit">Update</button>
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

  function setEditBuildingSelections(buildingIds){
    var checkboxes = document.querySelectorAll('.edit-building-checkbox');
    var normalized = Array.isArray(buildingIds) ? buildingIds.map(function(id){ return String(id); }) : [];

    checkboxes.forEach(function(cb){
      cb.checked = normalized.indexOf(String(cb.value)) !== -1;
    });
  }

  function filterEditBuildings(companyId){
    var options = document.querySelectorAll('.edit-building-option');
    var hasVisible = false;

    options.forEach(function(option){
      var ownerCompanyId = option.getAttribute('data-owner-company-id') || '0';

      if (ownerCompanyId === '0' || ownerCompanyId === String(companyId)) {
        option.style.display = 'flex';
        hasVisible = true;
      } else {
        option.style.display = 'none';
      }
    });

    var emptyMessage = document.getElementById('editNoBuildingsMessage');
    if (emptyMessage) {
      emptyMessage.style.display = hasVisible ? 'none' : 'block';
    }
  }

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'companyEditModal'){
        var id = openBtn.getAttribute('data-id') || '';
        var name = openBtn.getAttribute('data-name') || '';
        var buildingIdsRaw = openBtn.getAttribute('data-building-ids') || '[]';
        var buildingIds = [];

        try {
          buildingIds = JSON.parse(buildingIdsRaw);
        } catch (err) {
          buildingIds = [];
        }

        var idEl = document.getElementById('edit_company_id');
        var nameEl = document.getElementById('edit_company_name');

        if(idEl) idEl.value = id;
        if(nameEl) nameEl.value = name;

        filterEditBuildings(id);
        setEditBuildingSelections(buildingIds);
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

  document.addEventListener('submit', function(e){
    var form = e.target;
    if(form && form.hasAttribute('data-confirm')){
      var msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if(!confirm(msg)) e.preventDefault();
    }
  });

  var tour = {
    isOpen: false,
    current: 0,
    steps: [],
    overlay: document.getElementById('companiesTour'),
    spotlight: document.getElementById('companiesTourSpotlight'),
    tooltip: document.getElementById('companiesTourTooltip'),
    stepTitleEl: document.getElementById('companiesTourStepTitle'),
    textEl: document.getElementById('companiesTourText'),
    progressEl: document.getElementById('companiesTourProgress'),
    btnBack: document.getElementById('companiesTourBack'),
    btnNext: document.getElementById('companiesTourNext'),
    btnExit: document.getElementById('companiesTourExit'),
    btnExitTop: document.getElementById('companiesTourExitTop'),
    helpFab: document.getElementById('companiesHelpFab')
  };

  function findFirst(sel){ return document.querySelector(sel); }

  function buildTourSteps(){
    tour.steps = [
      {
        title: "Step 1: Add a company",
        text: "Click “+ Add Company” to open the form. Enter the company name, then choose from buildings that are not yet assigned.",
        getTarget: function(){ return document.getElementById('tourAddCompanyBtn'); }
      },
      {
        title: "Step 2: View the company list",
        text: "This table shows all companies and their assigned buildings. On mobile, it becomes cards. Scroll if there are many records.",
        getTarget: function(){ return document.getElementById('tourCompaniesTable'); }
      },
      {
        title: "Step 3: Edit a company",
        text: "Click Edit to update the company name or manage only the buildings available to this company.",
        getTarget: function(){ return findFirst('.tour-edit-btn'); }
      },
      {
        title: "Step 4: Delete a company",
        text: "Click Delete to remove a company. Make sure it is not being used by other records before deleting.",
        getTarget: function(){ return findFirst('.tour-delete-btn'); }
      },
      {
        title: "Step 5: Help anytime",
        text: "Click the “?” button anytime to re-open this guide.",
        getTarget: function(){ return document.getElementById('companiesHelpFab'); }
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

  if(tour.overlay){
    tour.overlay.addEventListener('click', function(e){
      e.preventDefault();
      e.stopPropagation();
    });
  }

  document.addEventListener('keydown', function(e){
    if(e.key === 'Escape'){
      document.querySelectorAll('.modal-overlay.is-open').forEach(function(overlay){
        closeModal(overlay);
      });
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
