<?php
use App\Core\CSRF;
use App\Core\Response;

$agencies = $agencies ?? [];
$buildings = $buildings ?? [];
$agencySearch = trim((string)($agencySearch ?? ''));
$selectedBuildingId = (int)($selectedBuildingId ?? 0);
$hasAgencyFilter = !empty($hasAgencyFilter) || $agencySearch !== '' || $selectedBuildingId > 0;
?>
<style>
  .agency-filter-modal .modal{
    max-width:620px;
    border-radius:22px;
  }

  .agency-filter-form{
    display:grid;
    gap:16px;
  }

  .agency-filter-grid{
    display:grid;
    grid-template-columns:1.25fr .9fr;
    gap:14px;
  }

  .agency-filter-actions{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
  }

  @media (max-width: 720px){
    .agency-filter-grid{
      grid-template-columns:1fr;
    }
  }
</style>

<h1>Agencies</h1>

<div class="actions page-top-actions">
  <button class="btn primary" id="tourAddAgencyBtn" type="button" data-open-modal="agencyCreateModal">+ Add Agency</button>
</div>

<div class="modal-overlay agency-filter-modal" id="agencyFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="agencyFilterTitle" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="agencyFilterTitle">Filter Agencies</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Search agencies or narrow the list by assigned building.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
    </div>

    <form method="get" action="<?= e(Response::url('/agencies')) ?>" class="agency-filter-form">
      <div class="modal-body">
        <div class="agency-filter-grid">
          <div>
            <label>Search</label>
            <input class="input" name="q" value="<?= e($agencySearch) ?>" placeholder="Agency, code, contact, or building">
          </div>

          <div>
            <label>Building</label>
            <select class="input" name="building_id">
              <option value="0">All buildings</option>
              <?php foreach ($buildings as $b): ?>
                <option value="<?= e((string)$b['id']) ?>" <?= $selectedBuildingId === (int)$b['id'] ? 'selected' : '' ?>>
                  <?= e($b['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <div class="modal-actions agency-filter-actions">
        <button class="btn primary" type="submit">Apply Filter</button>
        <?php if ($hasAgencyFilter): ?>
          <a class="btn" href="<?= e(Response::url('/agencies')) ?>">Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-wrap" id="tourAgenciesTable">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="width:70px;">ID</th>
          <th style="min-width:180px;">Agency</th>
          <th style="min-width:160px;">Building</th>
          <th style="min-width:160px;">Contact Person</th>
          <th style="min-width:150px;">Contact No.</th>
          <th style="width:220px;">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($agencies as $a): ?>
        <?php $buildingLabel = $a['building_name'] ?? ('#'.((int)($a['building_id'] ?? 0))); ?>
        <tr>
          <td data-label="ID" style="white-space:nowrap; min-width:86px;"><?= e((string)($a['agency_code'] ?? $a['id'])) ?></td>
          <td data-label="Agency"><strong><?= e($a['name'] ?? '') ?></strong></td>
          <td data-label="Building"><?= e($buildingLabel) ?></td>
          <td data-label="Contact Person"><?= e($a['contact_person'] ?? '-') ?></td>
          <td data-label="Contact No."><?= e($a['contact_number'] ?? '-') ?></td>

          <td data-label="Actions" class="actions row-actions">
            <button
              class="btn tour-edit-btn"
              type="button"
              data-open-modal="agencyEditModal"
              data-id="<?= e((string)$a['id']) ?>"
              data-building-id="<?= e((string)($a['building_id'] ?? '')) ?>"
              data-name="<?= e($a['name'] ?? '') ?>"
              data-contact-person="<?= e($a['contact_person'] ?? '') ?>"
              data-contact-number="<?= e($a['contact_number'] ?? '') ?>"
              data-agency-rate="<?= e((string)($a['agency_rate'] ?? '')) ?>"
            >Edit</button>

            <form method="post" action="<?= e(Response::url('/agencies/delete')) ?>" data-confirm="Delete agency?">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$a['id']) ?>">
              <button class="btn danger tour-delete-btn" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($agencies)): ?>
        <tr>
          <td colspan="6" class="small" style="padding:18px;">
            <?= $hasAgencyFilter ? 'No agencies matched the selected filter.' : 'No agencies added yet.' ?>
          </td>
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
  id="agenciesHelpFab"
  aria-label="Agencies help"
  title="How to use Agencies"
>?</button>

<!-- Guided Tour Overlay -->
<div class="tour-overlay" id="agenciesTour" aria-hidden="true"
     style="--hole-x: 0px; --hole-y: 0px; --hole-w: 0px; --hole-h: 0px; --hole-r: 14px;">
  <div class="tour-spotlight" id="agenciesTourSpotlight" aria-hidden="true"></div>

  <div class="tour-tooltip" id="agenciesTourTooltip" role="dialog" aria-modal="true" aria-labelledby="agenciesTourTitle">
    <div class="tour-tooltip__header">
      <h3 class="tour-tooltip__title" id="agenciesTourTitle">How to use Agencies</h3>
      <button type="button" class="tour-x" id="agenciesTourExitTop" aria-label="Exit tour">✕</button>
    </div>

    <div class="tour-tooltip__body">
      <div class="tour-tooltip__stepTitle" id="agenciesTourStepTitle">Step</div>
      <div class="tour-tooltip__text" id="agenciesTourText"></div>
      <div class="tour-tooltip__progress" id="agenciesTourProgress">Step 1 of 5</div>
    </div>

    <div class="tour-tooltip__footer">
      <button class="btn" type="button" id="agenciesTourBack">Back</button>
      <div class="tour-tooltip__footerRight">
        <button class="btn" type="button" id="agenciesTourExit">Exit</button>
        <button class="btn primary" type="button" id="agenciesTourNext">Next</button>
      </div>
    </div>
  </div>
</div>

<!-- CREATE MODAL -->
<div class="modal-overlay" id="agencyCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Agency</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/agencies/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Building</label>
        <select name="building_id" required>
          <option value="" disabled selected>Select building…</option>
          <?php foreach ($buildings as $b): ?>
            <option value="<?= e((string)$b['id']) ?>"><?= e($b['name']) ?></option>
          <?php endforeach; ?>
        </select>

        <label>Agency Name</label>
        <input class="input" name="name" required>

        <div class="row">
          <div>
            <label>Contact Person</label>
            <input class="input" name="contact_person" placeholder="Optional">
          </div>
          <div>
            <label>Contact No.</label>
            <input class="input" name="contact_number" placeholder="Optional">
          </div>
        </div>

        <div class="row">
          <div>
            <label>Agency Rate</label>
            <input class="input" type="number" step="0.0001" name="agency_rate" required>
          </div>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="agencyEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Agency</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/agencies/update')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="edit_agency_id" value="">

        <label>Building</label>
        <select name="building_id" id="edit_agency_building_id" required>
          <option value="" disabled>Select building…</option>
          <?php foreach ($buildings as $b): ?>
            <option value="<?= e((string)$b['id']) ?>"><?= e($b['name']) ?></option>
          <?php endforeach; ?>
        </select>

        <label>Agency Name</label>
        <input class="input" name="name" id="edit_agency_name" required>

        <div class="row">
          <div>
            <label>Contact Person</label>
            <input class="input" name="contact_person" id="edit_agency_contact_person" placeholder="Optional">
          </div>
          <div>
            <label>Contact No.</label>
            <input class="input" name="contact_number" id="edit_agency_contact_number" placeholder="Optional">
          </div>
        </div>

        <div class="row">
          <div>
            <label>Agency Rate</label>
            <input class="input" type="number" step="0.0001" name="agency_rate" id="edit_agency_rate" required>
          </div>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Update</button>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  // -----------------------------
  // Existing modal system (Create/Edit)
  // -----------------------------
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

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'agencyEditModal'){
        var idEl = document.getElementById('edit_agency_id');
        var nameEl = document.getElementById('edit_agency_name');
        var cpEl = document.getElementById('edit_agency_contact_person');
        var cnEl = document.getElementById('edit_agency_contact_number');
        var agencyRateEl = document.getElementById('edit_agency_rate');
        var sel = document.getElementById('edit_agency_building_id');

        if(idEl) idEl.value = openBtn.getAttribute('data-id') || '';
        if(nameEl) nameEl.value = openBtn.getAttribute('data-name') || '';
        if(cpEl) cpEl.value = openBtn.getAttribute('data-contact-person') || '';
        if(cnEl) cnEl.value = openBtn.getAttribute('data-contact-number') || '';
        if(agencyRateEl) agencyRateEl.value = openBtn.getAttribute('data-agency-rate') || '';

        var bId = openBtn.getAttribute('data-building-id') || '';
        if(sel) sel.value = bId;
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

  // -----------------------------
  // Guided Tour (blur + spotlight cut-out)
  // -----------------------------
  var tour = {
    isOpen: false,
    current: 0,
    steps: [],
    overlay: document.getElementById('agenciesTour'),
    spotlight: document.getElementById('agenciesTourSpotlight'),
    tooltip: document.getElementById('agenciesTourTooltip'),
    stepTitleEl: document.getElementById('agenciesTourStepTitle'),
    textEl: document.getElementById('agenciesTourText'),
    progressEl: document.getElementById('agenciesTourProgress'),
    btnBack: document.getElementById('agenciesTourBack'),
    btnNext: document.getElementById('agenciesTourNext'),
    btnExit: document.getElementById('agenciesTourExit'),
    btnExitTop: document.getElementById('agenciesTourExitTop'),
    helpFab: document.getElementById('agenciesHelpFab')
  };

  function findFirst(sel){ return document.querySelector(sel); }
  function clamp(n, min, max){ return Math.max(min, Math.min(max, n)); }

  function buildTourSteps(){
    tour.steps = [
      {
        title: "Step 1: Add an agency",
        text: "Click “+ Add Agency”, choose the Building, fill in Agency Name, contact info, agency rate, then click Save.",
        getTarget: function(){ return document.getElementById('tourAddAgencyBtn'); }
      },
      {
        title: "Step 2: View agency list",
        text: "This table shows all agencies and their assigned building. On mobile, it becomes cards.",
        getTarget: function(){ return document.getElementById('tourAgenciesTable'); }
      },
      {
        title: "Step 3: Edit an agency",
        text: "Click Edit to update the agency info (building, name, contact, agency rate), then click Update.",
        getTarget: function(){ return findFirst('.tour-edit-btn'); }
      },
      {
        title: "Step 4: Delete an agency",
        text: "Click Delete to remove an agency. If it’s used in payroll workflow, confirm first.",
        getTarget: function(){ return findFirst('.tour-delete-btn'); }
      },
      {
        title: "Step 5: Help anytime",
        text: "Click the “?” button anytime to re-open this guide.",
        getTarget: function(){ return document.getElementById('agenciesHelpFab'); }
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
    } else {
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
      if(tour && tour.isOpen) closeTour();
    }

    if(tour && tour.isOpen){
      if(e.key === 'ArrowRight') nextStep();
      if(e.key === 'ArrowLeft') prevStep();
    }
  });
})();
</script>
