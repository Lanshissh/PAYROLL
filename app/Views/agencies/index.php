<?php
use App\Core\CSRF;
use App\Core\Response;

$agencies = $agencies ?? [];
$buildings = $buildings ?? [];
$agencySearch = trim((string)($agencySearch ?? ''));
$selectedBuildingId = (int)($selectedBuildingId ?? 0);
$hasAgencyFilter = !empty($hasAgencyFilter) || $agencySearch !== '' || $selectedBuildingId > 0;

$agencyContractFiles = static function ($pathValue, $nameValue): array {
  $pathRaw = trim((string)$pathValue);
  if ($pathRaw === '') {
    return [];
  }

  $paths = json_decode($pathRaw, true);
  if (!is_array($paths)) {
    $paths = [$pathRaw];
  }

  $nameRaw = trim((string)$nameValue);
  $names = json_decode($nameRaw, true);
  if (!is_array($names)) {
    $names = [$nameRaw];
  }

  $files = [];
  foreach ($paths as $index => $path) {
    $path = trim((string)$path);
    if ($path === '') {
      continue;
    }

    $name = trim((string)($names[$index] ?? ''));
    $files[] = [
      'url' => Response::url($path),
      'name' => $name !== '' ? $name : (count($paths) > 1 ? 'Contract image ' . ($index + 1) : 'View contract'),
    ];
  }

  return $files;
};

$agencyContractFilesJson = static function (array $files): string {
  return json_encode(array_values($files), JSON_UNESCAPED_SLASHES) ?: '[]';
};
?>
<style>
  .agency-filter-modal .modal{
    max-width:620px;
    border-radius:22px;
  }

  /* Make agency create/edit modals scrollable */
  #agencyCreateModal .modal,
  #agencyEditModal .modal{
    max-height: calc(100vh - 40px);
    overflow: hidden;
  }

  #agencyCreateModal .modal-body,
  #agencyEditModal .modal-body{
    max-height: calc(100vh - 200px);
    overflow-y: auto;
    padding-right: 6px;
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

  .agency-actions-col{
    width:220px;
    text-align:center;
  }

  .agency-actions-cell{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    flex-wrap:nowrap;
  }

  .agency-actions-cell form{
    margin:0;
  }

  .agency-contract-cell{
    display:grid;
    gap:4px;
    min-width:170px;
  }

  .agency-contract-link{
    font-weight:800;
    color:#1d4ed8;
    text-decoration:none;
  }

  .agency-contract-link:hover{
    text-decoration:underline;
  }

  .agency-contract-current{
    padding:10px 12px;
    border:1px solid #dbe3ef;
    border-radius:10px;
    background:#f8fafc;
  }

  .agency-contract-links{
    display:inline-grid;
    gap:4px;
  }

  .agency-building-picker{
    display:grid;
    gap:10px;
  }

  .agency-building-source{
    position:absolute;
    left:-9999px;
    width:1px;
    height:1px;
    padding:0;
    margin:-1px;
    overflow:hidden;
    clip:rect(0, 0, 0, 0);
    white-space:nowrap;
    border:0;
  }

  .agency-building-picker .building-picker-toggle{
    width:100%;
    justify-content:center;
    min-height:48px;
    padding:0 14px;
    font-size:13px;
    font-weight:700;
    letter-spacing:0.04em;
  }

  .agency-building-picker .building-picker-summary{
    font-size:13px;
    line-height:1.5;
    color:#475569;
  }

  .agency-building-picker .building-picker-panel{
    display:grid;
    gap:10px;
    padding:12px;
    border:1px solid #dbe3ef;
    border-radius:10px;
    background:#f8fafc;
  }

  .agency-building-picker .building-picker-panel[hidden]{
    display:none !important;
  }

  .agency-building-picker .building-picker-toolbar{
    display:flex;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
  }

  .agency-building-picker .building-picker-link{
    padding:0;
    border:0;
    background:transparent;
    color:#1d4ed8;
    font-size:12px;
    font-weight:600;
    cursor:pointer;
  }

  .agency-building-picker .building-picker-link:hover{
    text-decoration:underline;
  }

  .agency-building-picker .building-picker-list{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:10px;
    max-height:220px;
    overflow-y:auto;
    padding-right:4px;
  }

  .agency-building-picker .building-checkbox-item{
    display:flex;
    align-items:flex-start;
    gap:10px;
    padding:10px 12px;
    border:1px solid #dbe3ef;
    border-radius:10px;
    background:#ffffff;
    color:#0f172a;
    font-size:13px;
    line-height:1.4;
    cursor:pointer;
  }

  .agency-building-picker .building-checkbox-item input{
    margin-top:2px;
    flex:0 0 auto;
  }

  .agency-building-picker .building-checkbox-empty{
    padding:10px 12px;
    border:1px dashed #cbd5e1;
    border-radius:10px;
    color:#64748b;
    font-size:13px;
  }

  html[data-theme="dark"] .agency-building-picker .building-picker-summary{
    color:#9aa7b8;
  }

  html[data-theme="dark"] .agency-building-picker .building-picker-panel{
    border-color:#334155;
    background:#111827;
  }

  html[data-theme="dark"] .agency-building-picker .building-checkbox-item{
    border-color:#334155;
    background:#17202d;
    color:#e8edf5;
  }

  html[data-theme="dark"] .agency-building-picker .building-checkbox-empty{
    border-color:#334155;
    color:#9aa7b8;
    background:#111827;
  }

  html[data-theme="dark"] .agency-contract-current{
    border-color:#334155;
    background:#111827;
  }

  @media (max-width: 720px){
    .agency-filter-grid{
      grid-template-columns:1fr;
    }

    .agency-actions-cell{
      justify-content:flex-start;
      flex-wrap:wrap;
    }

    .agency-building-picker .building-picker-list{
      grid-template-columns:1fr;
    }
  }
</style>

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
          <th style="min-width:100px;">Category</th>
          <th style="min-width:160px;">Buildings</th>
          <th style="min-width:160px;">Contact Person</th>
          <th style="min-width:150px;">Contact No.</th>
          <th style="min-width:190px;">Contract</th>
          <th class="agency-actions-col" style="text-align:center;">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($agencies as $a): ?>
        <?php
          $buildingLabel = $a['building_names'] ?? $a['building_name'] ?? ('#'.((int)($a['building_id'] ?? 0)));
          $buildingIds = isset($a['building_ids']) && is_array($a['building_ids']) ? $a['building_ids'] : [];
          $contractPath = trim((string)($a['contract_path'] ?? ''));
          $contractName = trim((string)($a['contract_original_name'] ?? ''));
          $contractFiles = $agencyContractFiles($contractPath, $contractName);
          $contractFilesData = $agencyContractFilesJson($contractFiles);
          $contractUrl = $contractFiles[0]['url'] ?? '';
          $contractPrimaryName = $contractFiles[0]['name'] ?? '';
          $contractEndDate = trim((string)($a['contract_end_date'] ?? ''));
        ?>
        <tr>
          <td data-label="ID" style="white-space:nowrap; min-width:86px;"><?= e((string)($a['agency_code'] ?? $a['id'])) ?></td>
          <td data-label="Agency"><strong><?= e($a['name'] ?? '') ?></strong></td>
          <td data-label="Category"><?= e(ucfirst($a['category'] ?? '-')) ?></td>
          <td data-label="Buildings"><?= e($buildingLabel) ?></td>
          <td data-label="Contact Person"><?= e($a['contact_person'] ?? '-') ?></td>
          <td data-label="Contact No."><?= e($a['contact_number'] ?? '-') ?></td>
          <td data-label="Contract">
            <div class="agency-contract-cell">
              <?php if (!empty($contractFiles)): ?>
                <?php foreach ($contractFiles as $contractFile): ?>
                  <a class="agency-contract-link" href="<?= e((string)$contractFile['url']) ?>" target="_blank" rel="noopener">
                    <?= e((string)$contractFile['name']) ?>
                  </a>
                <?php endforeach; ?>
              <?php else: ?>
                <span class="small">No contract uploaded</span>
              <?php endif; ?>
              <span class="small">End date: <?= e($contractEndDate !== '' ? $contractEndDate : '-') ?></span>
            </div>
          </td>

          <td data-label="Actions" class="actions row-actions agency-actions-cell">
              <button
                class="btn tour-edit-btn"
                type="button"
                data-open-modal="agencyEditModal"
                data-id="<?= e((string)$a['id']) ?>"
                data-building-ids="<?= e(json_encode($buildingIds)) ?>"
                data-name="<?= e($a['name'] ?? '') ?>"
                data-category="<?= e($a['category'] ?? '') ?>"
                data-contact-person="<?= e($a['contact_person'] ?? '') ?>"
                data-contact-number="<?= e($a['contact_number'] ?? '') ?>"
                data-agency-rate="<?= e((string)($a['agency_rate'] ?? '')) ?>"
                data-contract-end-date="<?= e($contractEndDate) ?>"
                data-contract-url="<?= e($contractUrl) ?>"
                data-contract-name="<?= e($contractPrimaryName) ?>"
                data-contract-files="<?= e($contractFilesData) ?>"
              >Edit</button>

            <form method="post" action="<?= e(Response::url('/agencies/inactive')) ?>" data-confirm="Mark this agency inactive?">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$a['id']) ?>">
              <button class="btn danger tour-delete-btn" type="submit">Inactive</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($agencies)): ?>
        <tr>
          <td colspan="8" class="small" style="padding:18px;">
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

    <form method="post" action="<?= e(Response::url('/agencies/store')) ?>" id="agency_create_form" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Buildings</label>
        <select class="agency-building-source" name="building_ids[]" id="create_agency_building_ids" multiple size="6">
          <option value="" disabled selected>Select building…</option>
          <?php foreach ($buildings as $b): ?>
            <option value="<?= e((string)$b['id']) ?>"><?= e($b['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="agency-building-picker">
          <button
            class="btn btn-secondary building-picker-toggle"
            type="button"
            data-building-picker-toggle="create"
            aria-expanded="false"
            aria-controls="create_building_panel"
          >CHOOSE BUILDING</button>

          <div class="building-picker-summary" id="create_building_summary">No buildings selected.</div>

          <div class="building-picker-panel" id="create_building_panel" hidden>
            <div class="building-picker-toolbar">
              <button type="button" class="building-picker-link" data-building-picker-select-all="create">Select all</button>
              <button type="button" class="building-picker-link" data-building-picker-clear="create">Clear</button>
            </div>

            <div class="building-picker-list">
              <?php if (!empty($buildings)): ?>
                <?php foreach ($buildings as $b): ?>
                  <label class="building-checkbox-item" for="create_agency_building_<?= e((string)$b['id']) ?>">
                    <input
                      type="checkbox"
                      id="create_agency_building_<?= e((string)$b['id']) ?>"
                      value="<?= e((string)$b['id']) ?>"
                      data-building-checkbox="create"
                      data-building-label="<?= e($b['name']) ?>"
                    >
                    <span><?= e($b['name']) ?></span>
                  </label>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="building-checkbox-empty">No buildings available.</div>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <p class="small" style="margin-top:6px; opacity:.75;">Select one or more buildings.</p>

        <label>Agency Name</label>
        <input class="input" name="name" required>

        <label>Category</label>
        <select class="input" name="category" required>
          <option value="">Select category…</option>
          <option value="housekeeping">Housekeeping</option>
          <option value="security">Security</option>
        </select>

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

        <div class="row">
          <div>
            <label>Contract End Date</label>
            <input class="input" type="date" name="contract_end_date">
          </div>
          <div>
            <label>Upload Contract</label>
            <input class="input" type="file" name="contract_file[]" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" multiple data-contract-file-input>
          </div>
        </div>
        <p class="small" style="margin-top:6px; opacity:.75;">Optional. Upload one PDF/DOC/DOCX file, or up to 2 JPG/PNG images. Images are compressed automatically.</p>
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

    <form method="post" action="<?= e(Response::url('/agencies/update')) ?>" id="agency_edit_form" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="edit_agency_id" value="">

        <label>Buildings</label>
        <select class="agency-building-source" name="building_ids[]" id="edit_agency_building_ids" multiple size="6">
          <option value="" disabled>Select building…</option>
          <?php foreach ($buildings as $b): ?>
            <option value="<?= e((string)$b['id']) ?>"><?= e($b['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="agency-building-picker">
          <button
            class="btn btn-secondary building-picker-toggle"
            type="button"
            data-building-picker-toggle="edit"
            aria-expanded="false"
            aria-controls="edit_building_panel"
          >CHOOSE BUILDING</button>

          <div class="building-picker-summary" id="edit_building_summary">No buildings selected.</div>

          <div class="building-picker-panel" id="edit_building_panel" hidden>
            <div class="building-picker-toolbar">
              <button type="button" class="building-picker-link" data-building-picker-select-all="edit">Select all</button>
              <button type="button" class="building-picker-link" data-building-picker-clear="edit">Clear</button>
            </div>

            <div class="building-picker-list">
              <?php if (!empty($buildings)): ?>
                <?php foreach ($buildings as $b): ?>
                  <label class="building-checkbox-item" for="edit_agency_building_<?= e((string)$b['id']) ?>">
                    <input
                      type="checkbox"
                      id="edit_agency_building_<?= e((string)$b['id']) ?>"
                      value="<?= e((string)$b['id']) ?>"
                      data-building-checkbox="edit"
                      data-building-label="<?= e($b['name']) ?>"
                    >
                    <span><?= e($b['name']) ?></span>
                  </label>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="building-checkbox-empty">No buildings available.</div>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <p class="small" style="margin-top:6px; opacity:.75;">Select one or more buildings.</p>

        <label>Agency Name</label>
        <input class="input" name="name" id="edit_agency_name" required>

        <label>Category</label>
        <select class="input" name="category" id="edit_agency_category" required>
          <option value="">Select category…</option>
          <option value="housekeeping">Housekeeping</option>
          <option value="security">Security</option>
        </select>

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

        <div class="row">
          <div>
            <label>Contract End Date</label>
            <input class="input" type="date" name="contract_end_date" id="edit_agency_contract_end_date">
          </div>
          <div>
            <label>Upload Contract</label>
            <input class="input" type="file" name="contract_file[]" id="edit_agency_contract_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" multiple data-contract-file-input>
          </div>
        </div>
        <div class="agency-contract-current small" id="edit_agency_contract_current">
          Current contract:
          <span class="agency-contract-links" id="edit_agency_contract_links"></span>
          <span id="edit_agency_contract_empty" hidden>No contract uploaded.</span>
        </div>
        <p class="small" style="margin-top:6px; opacity:.75;">Upload a new contract only if you want to replace the current file. Image uploads are compressed and limited to 2 images.</p>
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

  function getPickerElements(key) {
    return {
      toggle: document.querySelector('[data-building-picker-toggle="' + key + '"]'),
      panel: document.getElementById(key + '_building_panel'),
      summary: document.getElementById(key + '_building_summary'),
      source: document.getElementById(key === 'create' ? 'create_agency_building_ids' : 'edit_agency_building_ids'),
      checkboxes: Array.from(document.querySelectorAll('[data-building-checkbox="' + key + '"]'))
    };
  }

  function setSelectValues(selectEl, values){
    if(!selectEl) return;

    var normalized = Array.isArray(values) ? values.map(function(value){
      return String(value);
    }) : [];

    Array.prototype.forEach.call(selectEl.options, function(option){
      if(option.disabled){
        option.selected = false;
        return;
      }
      option.selected = normalized.indexOf(String(option.value)) !== -1;
    });
  }

  function setBuildingPanelOpen(key, open) {
    var picker = getPickerElements(key);
    if (!picker.panel || !picker.toggle) return;

    picker.panel.hidden = !open;
    picker.toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  function clearBuildingChoices(key) {
    getPickerElements(key).checkboxes.forEach(function(checkbox) {
      checkbox.checked = false;
    });
    syncPickerToSelect(key);
  }

  function setBuildingChoices(key, values) {
    var wanted = new Set((Array.isArray(values) ? values : []).map(String));

    getPickerElements(key).checkboxes.forEach(function(checkbox) {
      checkbox.checked = wanted.has(String(checkbox.value));
    });
    syncPickerToSelect(key);
  }

  function syncPickerToSelect(key) {
    var picker = getPickerElements(key);
    var selectedValues = picker.checkboxes
      .filter(function(checkbox) { return checkbox.checked; })
      .map(function(checkbox) { return checkbox.value; });

    setSelectValues(picker.source, selectedValues);
    return selectedValues;
  }

  function updateBuildingSummary(key) {
    var picker = getPickerElements(key);
    if (!picker.summary) return;

    var labels = picker.checkboxes
      .filter(function(checkbox) { return checkbox.checked; })
      .map(function(checkbox) { return checkbox.getAttribute('data-building-label') || checkbox.value; });

    if (labels.length === 0) {
      picker.summary.textContent = 'No buildings selected.';
      return;
    }

    if (labels.length <= 2) {
      picker.summary.textContent = labels.join(', ');
      return;
    }

    picker.summary.textContent = labels.slice(0, 2).join(', ') + ' +' + (labels.length - 2) + ' more';
  }

  function syncBuildingValidation(key) {
    var picker = getPickerElements(key);
    if (!picker.checkboxes.length) return false;

    var hasSelection = picker.checkboxes.some(function(checkbox) {
      return checkbox.checked;
    });

    picker.checkboxes.forEach(function(checkbox) {
      checkbox.setCustomValidity('');
    });

    picker.checkboxes[0].setCustomValidity(hasSelection ? '' : 'Please select at least one building.');
    return hasSelection;
  }

  function renderContractLinks(container, emptyEl, files) {
    if (!container || !emptyEl) return;

    container.textContent = '';
    var normalized = Array.isArray(files) ? files : [];

    if (!normalized.length) {
      container.hidden = true;
      emptyEl.hidden = false;
      return;
    }

    normalized.forEach(function(file) {
      if (!file || !file.url) return;

      var link = document.createElement('a');
      link.className = 'agency-contract-link';
      link.href = file.url;
      link.target = '_blank';
      link.rel = 'noopener';
      link.textContent = file.name || 'View contract';
      container.appendChild(link);
    });

    container.hidden = container.children.length === 0;
    emptyEl.hidden = container.children.length > 0;
  }

  function validateContractFileInput(input, showReport) {
    if (!input || !input.matches('[data-contract-file-input]')) return true;

    var files = Array.prototype.slice.call(input.files || []);
    var message = '';
    var imageCount = 0;
    var documentCount = 0;

    files.forEach(function(file) {
      var name = (file.name || '').toLowerCase();
      if (/\.(jpe?g|png)$/.test(name)) imageCount++;
      else if (/\.(pdf|docx?)$/.test(name)) documentCount++;
      else message = 'Supported contract formats are PDF, DOC, DOCX, JPG, and PNG.';
    });

    if (!message && files.length > 2) {
      message = 'Upload only one document file, or up to 2 contract images.';
    }

    if (!message && documentCount > 0 && files.length > 1) {
      message = 'Upload only one PDF, DOC, or DOCX contract file. Multiple uploads are allowed only for images.';
    }

    if (!message && imageCount > 2) {
      message = 'Upload only up to 2 contract images.';
    }

    if (!message && documentCount > 0 && imageCount > 0) {
      message = 'Upload either one document file or up to 2 images, not both.';
    }

    input.setCustomValidity(message);
    if (message && showReport && typeof input.reportValidity === 'function') {
      input.reportValidity();
    }

    return message === '';
  }

  document.addEventListener('DOMContentLoaded', function() {
    updateBuildingSummary('create');
    updateBuildingSummary('edit');
    setBuildingPanelOpen('create', false);
    setBuildingPanelOpen('edit', false);
    syncBuildingValidation('create');
    syncBuildingValidation('edit');
  });

  document.addEventListener('change', function(e) {
    var pickerKey = e.target.getAttribute('data-building-checkbox');
    if (!pickerKey) {
      validateContractFileInput(e.target, true);
      return;
    }

    syncPickerToSelect(pickerKey);
    updateBuildingSummary(pickerKey);
    syncBuildingValidation(pickerKey);
  });

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'agencyCreateModal'){
        var createForm = document.getElementById('agency_create_form');
        if(createForm) createForm.reset();

        clearBuildingChoices('create');
        updateBuildingSummary('create');
        setBuildingPanelOpen('create', false);
        syncBuildingValidation('create');
      }

      if(modalId === 'agencyEditModal'){
        var idEl = document.getElementById('edit_agency_id');
        var nameEl = document.getElementById('edit_agency_name');
        var categoryEl = document.getElementById('edit_agency_category');
        var cpEl = document.getElementById('edit_agency_contact_person');
        var cnEl = document.getElementById('edit_agency_contact_number');
        var agencyRateEl = document.getElementById('edit_agency_rate');
        var contractEndDateEl = document.getElementById('edit_agency_contract_end_date');
        var contractFileEl = document.getElementById('edit_agency_contract_file');
        var contractLinksEl = document.getElementById('edit_agency_contract_links');
        var contractEmptyEl = document.getElementById('edit_agency_contract_empty');

        if(idEl) idEl.value = openBtn.getAttribute('data-id') || '';
        if(nameEl) nameEl.value = openBtn.getAttribute('data-name') || '';
        if(categoryEl) categoryEl.value = openBtn.getAttribute('data-category') || '';
        if(cpEl) cpEl.value = openBtn.getAttribute('data-contact-person') || '';
        if(cnEl) cnEl.value = openBtn.getAttribute('data-contact-number') || '';
        if(agencyRateEl) agencyRateEl.value = openBtn.getAttribute('data-agency-rate') || '';
        if(contractEndDateEl) contractEndDateEl.value = openBtn.getAttribute('data-contract-end-date') || '';
        if(contractFileEl) contractFileEl.value = '';

        var contractUrl = openBtn.getAttribute('data-contract-url') || '';
        var contractName = openBtn.getAttribute('data-contract-name') || 'View contract';
        var contractFilesRaw = openBtn.getAttribute('data-contract-files') || '[]';
        var contractFiles = [];

        try {
          contractFiles = JSON.parse(contractFilesRaw);
        } catch (err) {
          contractFiles = [];
        }

        if (!contractFiles.length && contractUrl !== '') {
          contractFiles = [{ url: contractUrl, name: contractName || 'View contract' }];
        }

        renderContractLinks(contractLinksEl, contractEmptyEl, contractFiles);

        var buildingIdsRaw = openBtn.getAttribute('data-building-ids') || '[]';
        var buildingIds = [];

        try {
          buildingIds = JSON.parse(buildingIdsRaw);
        } catch (err) {
          buildingIds = [];
        }

        setBuildingChoices('edit', buildingIds);
        updateBuildingSummary('edit');
        setBuildingPanelOpen('edit', false);
        syncBuildingValidation('edit');
      }

      openModal(modalId);
      return;
    }

    var closeBtn = e.target.closest('[data-close-modal]');
    if(closeBtn){
      closeModal(closeBtn.closest('.modal-overlay'));
      return;
    }

    var toggleBtn = e.target.closest('[data-building-picker-toggle]');
    if(toggleBtn){
      var toggleKey = toggleBtn.getAttribute('data-building-picker-toggle');
      var panel = document.getElementById(toggleKey + '_building_panel');
      if(!panel) return;

      setBuildingPanelOpen(toggleKey, panel.hidden);
      return;
    }

    var selectAllBtn = e.target.closest('[data-building-picker-select-all]');
    if(selectAllBtn){
      var selectAllKey = selectAllBtn.getAttribute('data-building-picker-select-all');
      getPickerElements(selectAllKey).checkboxes.forEach(function(checkbox) {
        checkbox.checked = true;
      });
      syncPickerToSelect(selectAllKey);
      updateBuildingSummary(selectAllKey);
      syncBuildingValidation(selectAllKey);
      return;
    }

    var clearBtn = e.target.closest('[data-building-picker-clear]');
    if(clearBtn){
      var clearKey = clearBtn.getAttribute('data-building-picker-clear');
      clearBuildingChoices(clearKey);
      updateBuildingSummary(clearKey);
      syncBuildingValidation(clearKey);
      return;
    }
  });

  document.addEventListener('submit', function(e){
    var form = e.target;
    if(form && form.id === 'agency_create_form'){
      var createContractInput = form.querySelector('[data-contract-file-input]');
      if(createContractInput && !validateContractFileInput(createContractInput, true)){
        e.preventDefault();
        return;
      }

      if(!syncBuildingValidation('create')){
        e.preventDefault();
        var createPicker = getPickerElements('create');
        if(createPicker.checkboxes[0]) createPicker.checkboxes[0].reportValidity();
      }
      return;
    }

    if(form && form.id === 'agency_edit_form'){
      var editContractInput = form.querySelector('[data-contract-file-input]');
      if(editContractInput && !validateContractFileInput(editContractInput, true)){
        e.preventDefault();
        return;
      }

      if(!syncBuildingValidation('edit')){
        e.preventDefault();
        var editPicker = getPickerElements('edit');
        if(editPicker.checkboxes[0]) editPicker.checkboxes[0].reportValidity();
      }
      return;
    }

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
        text: "Click Add Agency, choose one or more buildings, fill in Agency Name, contact info, agency rate, contract end date or file if needed, then click Save.",
        getTarget: function(){ return document.getElementById('tourAddAgencyBtn'); }
      },
      {
        title: "Step 2: View agency list",
        text: "This table shows all agencies and their assigned buildings. On mobile, it becomes cards.",
        getTarget: function(){ return document.getElementById('tourAgenciesTable'); }
      },
      {
        title: "Step 3: Edit an agency",
        text: "Click Edit to update the agency info, buildings, contract end date, or replace the contract file, then click Update.",
        getTarget: function(){ return findFirst('.tour-edit-btn'); }
      },
      {
        title: "Step 4: Mark an agency inactive",
        text: "Click Inactive to remove an agency from active selections without deleting its history.",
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
