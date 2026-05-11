<?php
use App\Core\CSRF;
use App\Core\Response;

$buildingSearch = trim((string)($buildingSearch ?? ''));
$hasBuildingFilter = !empty($hasBuildingFilter) || $buildingSearch !== '';
$holidayGroups = isset($holidayGroups) && is_array($holidayGroups) ? $holidayGroups : [];
?>
<style>
  .building-filter-modal .modal{
    max-width:560px;
    border-radius:22px;
  }

  .building-filter-form{
    display:grid;
    gap:16px;
  }

  .building-filter-grid{
    display:grid;
    grid-template-columns:1fr;
    gap:14px;
  }

  .building-filter-actions{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
  }

  .buildings-overview-grid{
    display:grid;
    grid-template-columns:1fr;
    gap:16px;
    align-items:start;
  }

  .buildings-panel{
    margin:0;
    overflow:hidden;
  }

  .buildings-panel-head{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:12px;
    margin-bottom:14px;
  }

  .buildings-panel-head h2{
    margin:0 0 5px;
    font-size:22px;
    line-height:1.1;
    color:#0f172a;
  }

  .buildings-panel-head p{
    margin:0;
    max-width:640px;
    color:#64748b;
    font-size:13px;
    line-height:1.5;
  }

  .buildings-count-pill{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-height:34px;
    padding:0 12px;
    border-radius:999px;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#0f3cc9;
    font-size:12px;
    font-weight:800;
    white-space:nowrap;
  }

  .buildings-scroll{
    max-height:min(560px, calc(100vh - 300px));
    overflow-y:auto;
    overflow-x:hidden;
    scrollbar-gutter:stable;
    border-radius:14px;
    border:1px solid #e2e8f0;
  }

  .buildings-scroll.table-wrap{
    margin:0;
  }

  .buildings-table-compact .table th,
  .buildings-table-compact .table td{
    padding:11px 10px;
  }

  .buildings-table-compact .table{
    table-layout:fixed;
    width:100%;
  }

  .buildings-table-compact thead th{
    position:sticky;
    top:0;
    z-index:2;
    background:#f8fafc;
    box-shadow:0 1px 0 #e2e8f0;
  }

  .buildings-table-compact .building-id-col{
    width:84px;
  }

  .buildings-table-compact .building-actions-col{
    width:220px;
    text-align:center;
  }

  .buildings-table-compact .building-name-cell{
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
  }

  .buildings-table-compact .building-holiday-cell{
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
  }

  .buildings-table-compact .row-actions{
    justify-content:center;
    gap:6px;
    flex-wrap:nowrap;
    padding-right:0;
  }

  .buildings-table-compact .row-actions form{
    margin:0;
  }

  .buildings-table-compact .row-actions .btn{
    width:78px;
    min-width:0;
    min-height:34px;
    padding:0 8px;
    border-radius:13px;
    font-size:13px;
    white-space:nowrap;
  }

  .buildings-empty{
    padding:18px;
    border-radius:16px;
    border:1px dashed #cbd5e1;
    background:#f8fafc;
    color:#64748b;
    font-size:13px;
    line-height:1.6;
  }

  html[data-theme="dark"] .building-filter-modal .modal,
  html[data-theme="dark"] .buildings-panel{
    border-color:#2b3546 !important;
    background:#171e2a !important;
    color:#e8edf5 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .buildings-panel-head h2{
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .buildings-panel-head p{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .buildings-count-pill{
    border-color:rgba(93,183,255,.34) !important;
    background:rgba(93,183,255,.14) !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .buildings-scroll{
    border-color:#2b3546 !important;
    background:#141b26 !important;
    scrollbar-color:#55657a #202734;
  }

  html[data-theme="dark"] .buildings-table-compact thead th{
    background:#121824 !important;
    box-shadow:0 1px 0 #2b3546 !important;
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .buildings-table-compact .table td{
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .buildings-empty{
    border-color:#2b3546 !important;
    background:#141b26 !important;
    color:#9aa7b8 !important;
  }

  @media (max-width: 720px){
    .building-filter-grid{
      grid-template-columns:1fr;
    }

    .buildings-overview-grid{
      grid-template-columns:1fr;
    }

    .buildings-scroll{
      max-height:none;
      overflow:visible;
    }

    .buildings-table-compact .building-name-cell{
      white-space:normal;
    }

    .buildings-table-compact .building-holiday-cell{
      white-space:normal;
    }

    .buildings-table-compact .row-actions{
      padding-right:0;
      flex-wrap:wrap;
      justify-content:flex-start;
    }

    .buildings-table-compact .row-actions .btn,
    .buildings-table-compact .row-actions form{
      width:100%;
    }
  }

  @media (max-width: 1180px){
    .buildings-overview-grid{
      grid-template-columns:1fr;
    }
  }
</style>

<div class="actions page-top-actions">
  <button class="btn primary" id="tourAddBuildingBtn" type="button" data-open-modal="buildingCreateModal">+ Add Building</button>
</div>

<div class="modal-overlay building-filter-modal" id="buildingFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="buildingFilterTitle" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="buildingFilterTitle">Filter Buildings</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Search building records by code or name.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
    </div>

    <form method="get" action="<?= e(Response::url('/buildings')) ?>" class="building-filter-form">
      <div class="modal-body">
        <div class="building-filter-grid">
          <div>
            <label>Search</label>
            <input class="input" name="q" value="<?= e($buildingSearch) ?>" placeholder="Building name or code">
          </div>
        </div>
      </div>

      <div class="modal-actions building-filter-actions">
        <button class="btn primary" type="submit">Apply Filter</button>
        <?php if ($hasBuildingFilter): ?>
          <a class="btn" href="<?= e(Response::url('/buildings')) ?>">Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="buildings-overview-grid">
  <div class="card buildings-panel">
    <div class="buildings-panel-head">
      <div>
        <h2>Building Directory</h2>
        <p>Manage branch and site records used by agencies, devices, and attendance workflows.</p>
      </div>
      <span class="buildings-count-pill"><?= e((string)count($buildings)) ?> shown</span>
    </div>
  <!-- ✅ Wrap table for scroll fallback on small screens -->
  <div class="table-wrap buildings-scroll buildings-table-compact" id="tourBuildingsTable">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th class="building-id-col">ID</th>
          <th>Name</th>
          <th>Holiday Set</th>
          <th class="building-actions-col">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($buildings as $b): ?>
        <tr>
          <td data-label="ID"><?= e((string)($b['building_code'] ?? $b['id'])) ?></td>
          <td class="building-name-cell" data-label="Name"><?= e($b['name']) ?></td>
          <td class="building-holiday-cell" data-label="Holiday Set"><?= e((string)($b['holiday_group_name'] ?? 'Holiday 1')) ?></td>
          <td data-label="Actions" class="actions row-actions">
            <button
              class="btn tour-edit-btn"
              type="button"
              data-open-modal="buildingEditModal"
              data-id="<?= e((string)$b['id']) ?>"
              data-name="<?= e($b['name']) ?>"
              data-holiday-group-id="<?= e((string)($b['holiday_group_id'] ?? '')) ?>"
            >Edit</button>

            <form method="post" action="<?= e(Response::url('/buildings/inactive')) ?>" data-confirm="Mark this building inactive?">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$b['id']) ?>">
              <button class="btn danger tour-delete-btn" type="submit">Inactive</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($buildings)): ?>
        <tr>
          <td colspan="4" class="small" style="padding:18px;">
            <?= $hasBuildingFilter ? 'No buildings matched the selected filter.' : 'No buildings added yet.' ?>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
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

        <label>Holiday Set</label>
        <select class="input" name="holiday_group_id" required>
          <?php foreach ($holidayGroups as $group): ?>
            <option value="<?= e((string)($group['id'] ?? '')) ?>"><?= e((string)($group['name'] ?? 'Holiday Set')) ?></option>
          <?php endforeach; ?>
        </select>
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

        <label>Holiday Set</label>
        <select class="input" name="holiday_group_id" id="edit_building_holiday_group_id" required>
          <?php foreach ($holidayGroups as $group): ?>
            <option value="<?= e((string)($group['id'] ?? '')) ?>"><?= e((string)($group['name'] ?? 'Holiday Set')) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="modal-actions">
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

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'buildingEditModal'){
        var id = openBtn.getAttribute('data-id') || '';
        var name = openBtn.getAttribute('data-name') || '';
        var holidayGroupId = openBtn.getAttribute('data-holiday-group-id') || '';

        var idEl = document.getElementById('edit_building_id');
        var nameEl = document.getElementById('edit_building_name');
        var holidayGroupEl = document.getElementById('edit_building_holiday_group_id');
        if(idEl) idEl.value = id;
        if(nameEl) nameEl.value = name;
        if(holidayGroupEl && holidayGroupId) holidayGroupEl.value = holidayGroupId;
      }

      openModal(modalId);
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }

  });

  // confirm inactive action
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
        title: "Step 4: Mark a building inactive",
        text: "Click Inactive to remove a building from active selections without deleting its history.",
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
