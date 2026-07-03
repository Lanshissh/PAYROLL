<?php
use App\Core\CSRF;
use App\Core\Response;

$companyBuildingMap = [];
$usedBuildingIds = [];

// Prevent undefined variable warnings when controller doesn't pass $companies (e.g. during debugging)
$companies = $companies ?? [];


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
<style>
  .companies-overview-grid{
    display:grid;
    grid-template-columns:1fr;
    gap:16px;
    align-items:start;
  }

  .companies-panel{
    margin:0;
    overflow:hidden;
  }

  .companies-panel-head{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:12px;
    margin-bottom:14px;
  }

  .companies-panel-head h2{
    margin:0 0 5px;
    font-size:22px;
    line-height:1.1;
    color:#0f172a;
  }

  .companies-panel-head p{
    margin:0;
    max-width:640px;
    color:#64748b;
    font-size:13px;
    line-height:1.5;
  }

  .companies-count-pill{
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

  .companies-scroll{
    max-height:min(560px, calc(100vh - 300px));
    overflow-y:auto;
    overflow-x:hidden;
    scrollbar-gutter:stable;
    border-radius:14px;
    border:1px solid #e2e8f0;
  }

  .companies-scroll.table-wrap{
    margin:0;
  }

  .companies-table-compact .table th,
  .companies-table-compact .table td{
    padding:11px 10px;
  }

  .companies-table-compact .table{
    table-layout:fixed;
    width:100%;
  }

  .companies-table-compact thead th{
    position:sticky;
    top:0;
    z-index:2;
    background:#f8fafc;
    box-shadow:0 1px 0 #e2e8f0;
  }

  .companies-table-compact .company-id-col{
    width:108px;
  }

  .companies-table-compact .company-actions-col{
    width:220px;
    text-align:center;
  }

  .companies-table-compact .company-name-cell{
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
  }

  .companies-table-compact .company-id-cell{
    white-space:nowrap;
    min-width:96px;
    font-variant-numeric:tabular-nums;
  }

  .companies-table-compact .company-buildings-cell{
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
  }

  .companies-table-compact .companies-actions-cell{
    vertical-align:middle;
    white-space:nowrap;
  }

  .companies-table-compact .companies-actions-inner{
    display:flex;
    justify-content:center;
    align-items:center;
    gap:6px;
    flex-wrap:nowrap;
    padding-right:0;
  }

  .companies-table-compact .companies-actions-inner form{
    margin:0;
  }

  .companies-table-compact .companies-actions-inner .btn{
    width:78px;
    min-width:0;
    min-height:34px;
    padding:0 8px;
    border-radius:13px;
    font-size:13px;
    white-space:nowrap;
  }

  html[data-theme="dark"] .companies-panel{
    border-color:#2b3546 !important;
    background:#171e2a !important;
    color:#e8edf5 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .companies-panel-head h2{
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .companies-panel-head p{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .companies-count-pill{
    border-color:rgba(93,183,255,.34) !important;
    background:rgba(93,183,255,.14) !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .companies-scroll{
    border-color:#2b3546 !important;
    background:#141b26 !important;
    scrollbar-color:#55657a #202734;
  }

  html[data-theme="dark"] .companies-table-compact thead th{
    background:#121824 !important;
    box-shadow:0 1px 0 #2b3546 !important;
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .companies-table-compact .table td{
    color:#e8edf5 !important;
  }

  @media (max-width: 720px) {
    .companies-scroll{
      max-height:none;
      overflow:visible;
    }

    .companies-table-compact .company-name-cell,
    .companies-table-compact .company-buildings-cell{
      white-space:normal;
    }

    .companies-table-compact .companies-actions-inner{
      padding-right:0;
      flex-wrap:wrap;
    }

    .companies-table-compact .companies-actions-inner .btn,
    .companies-table-compact .companies-actions-inner form{
      width:100%;
    }
  }
</style>
<div class="companies-page">
<div class="actions page-top-actions">
  <button class="btn primary" type="button" data-open-modal="companyCreateModal">+ Add Company</button>
</div>

<div class="companies-overview-grid">
  <div class="card companies-panel">
    <div class="companies-panel-head">
      <div>
        <h2>Company Directory</h2>
        <p>Manage company records and the building assignments used across payroll workflows.</p>
      </div>
      <span class="companies-count-pill"><?= e((string)count($companies)) ?> shown</span>
    </div>

  <div class="table-wrap companies-scroll companies-table-compact">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th class="company-id-col">ID</th>
          <th>Name</th>
          <th>Buildings</th>
          <th class="company-actions-col">Actions</th>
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
          <td class="company-id-cell" data-label="ID"><?= e((string)($c['company_code'] ?? $c['id'])) ?></td>
          <td class="company-name-cell" data-label="Name"><?= e($c['name']) ?></td>
          <td class="company-buildings-cell" data-label="Buildings" title="<?= e($assignedBuildingNamesText) ?>"><?= e($assignedBuildingNamesText) ?></td>
          <td data-label="Actions" class="companies-actions-cell">
            <div class="actions row-actions companies-actions-inner">
              <button
                class="btn"
                type="button"
                data-open-modal="companyEditModal"
                data-id="<?= e((string)$c['id']) ?>"
                data-name="<?= e($c['name']) ?>"
                data-building-ids="<?= e(json_encode($assignedBuildingIds)) ?>"
              >Edit</button>

              <?php $inactiveCompanyMessage = 'Mark this company inactive?'; ?>
              <form method="post" action="<?= e(Response::url('/companies/inactive')) ?>" data-confirm="<?= e($inactiveCompanyMessage) ?>">
                <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                <input type="hidden" name="id" value="<?= e((string)$c['id']) ?>">
                <button class="btn danger" type="submit" title="<?= e($inactiveCompanyMessage) ?>">Inactive</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($companies)): ?>
        <tr>
          <td colspan="4" class="small" style="padding:18px;">No companies added yet.</td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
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
        <button class="btn primary" type="submit">Update</button>
      </div>
    </form>
  </div>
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

  });

  document.addEventListener('submit', function(e){
    var form = e.target;
    if(form && form.hasAttribute('data-confirm')){
      var msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if(!confirm(msg)) e.preventDefault();
    }
  });
})();
</script>
