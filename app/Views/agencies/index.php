<?php
use App\Core\CSRF;
use App\Core\Response;

$agencies = $agencies ?? [];
$buildings = $buildings ?? [];
$taxSettings = isset($taxSettings) && is_array($taxSettings) ? $taxSettings : [];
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

  .agency-tax-base{
    display:grid;
    gap:8px;
    padding:10px 12px;
    border:1px solid #dbe3ef;
    border-radius:10px;
    background:#f8fafc;
  }

  .agency-tax-base label{
    display:flex;
    align-items:center;
    gap:10px;
    margin:0;
    font-weight:700;
    color:#334155;
    text-transform:none;
    letter-spacing:0;
  }

  .agency-tax-base input{
    width:16px;
    height:16px;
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

  html[data-theme="dark"] .agency-tax-base{
    border-color:#334155;
    background:#111827;
  }

  html[data-theme="dark"] .agency-tax-base label{
    color:#e8edf5;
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
  <button class="btn primary" type="button" data-open-modal="agencyCreateModal">+ Add Agency</button>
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
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="width:70px;">ID</th>
          <th style="min-width:180px;">Agency</th>
          <th style="min-width:100px;">Category</th>
          <th style="min-width:150px;">Tax</th>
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
          <td data-label="Tax"><?= e((string)($a['tax_setting_name'] ?? '-')) ?></td>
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
                class="btn"
                type="button"
                data-open-modal="agencyEditModal"
                data-id="<?= e((string)$a['id']) ?>"
                data-building-ids="<?= e(json_encode($buildingIds)) ?>"
                data-name="<?= e($a['name'] ?? '') ?>"
                data-category="<?= e($a['category'] ?? '') ?>"
                data-tax-setting-id="<?= e((string)($a['tax_setting_id'] ?? '')) ?>"
                data-tax-include-subtotal="<?= (int)($a['tax_include_subtotal'] ?? 0) === 1 ? '1' : '0' ?>"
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
              <button class="btn danger" type="submit">Inactive</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($agencies)): ?>
        <tr>
          <td colspan="9" class="small" style="padding:18px;">
            <?= $hasAgencyFilter ? 'No agencies matched the selected filter.' : 'No agencies added yet.' ?>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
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

        <label>Tax</label>
        <select class="input" name="tax_setting_id" required>
          <option value="">Select tax...</option>
          <?php foreach ($taxSettings as $tax): ?>
            <?php $tax = is_array($tax) ? $tax : []; ?>
            <option value="<?= e((string)($tax['id'] ?? '')) ?>">
              <?= e((string)($tax['name'] ?? 'Tax Setting')) ?>
              (VAT <?= e(number_format((float)($tax['vat_rate'] ?? 0), 2)) ?>, WH <?= e(number_format((float)($tax['withholding_rate'] ?? 0), 2)) ?>)
            </option>
          <?php endforeach; ?>
        </select>

        <label>Tax Computation Base</label>
        <div class="agency-tax-base">
          <label><input type="checkbox" checked disabled> Agency Fee</label>
          <label><input type="checkbox" name="tax_include_subtotal" value="1"> Subtotal</label>
        </div>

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

        <label>Tax</label>
        <select class="input" name="tax_setting_id" id="edit_agency_tax_setting_id" required>
          <option value="">Select tax...</option>
          <?php foreach ($taxSettings as $tax): ?>
            <?php $tax = is_array($tax) ? $tax : []; ?>
            <option value="<?= e((string)($tax['id'] ?? '')) ?>">
              <?= e((string)($tax['name'] ?? 'Tax Setting')) ?>
              (VAT <?= e(number_format((float)($tax['vat_rate'] ?? 0), 2)) ?>, WH <?= e(number_format((float)($tax['withholding_rate'] ?? 0), 2)) ?>)
            </option>
          <?php endforeach; ?>
        </select>

        <label>Tax Computation Base</label>
        <div class="agency-tax-base">
          <label><input type="checkbox" checked disabled> Agency Fee</label>
          <label><input type="checkbox" name="tax_include_subtotal" id="edit_agency_tax_include_subtotal" value="1"> Subtotal</label>
        </div>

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
  function picker(key) {
    return {
      source: document.getElementById(key + '_agency_building_ids'),
      panel: document.getElementById(key + '_building_panel'),
      toggle: document.querySelector('[data-building-picker-toggle="' + key + '"]'),
      summary: document.getElementById(key + '_building_summary'),
      checkboxes: Array.from(document.querySelectorAll('[data-building-checkbox="' + key + '"]'))
    };
  }

  function selectedBuildingIds(key) {
    return picker(key).checkboxes
      .filter(function(checkbox) { return checkbox.checked; })
      .map(function(checkbox) { return String(checkbox.value); });
  }

  function syncBuildingSource(key) {
    var items = picker(key);
    var selected = new Set(selectedBuildingIds(key));

    if (!items.source) return;

    Array.from(items.source.options).forEach(function(option) {
      option.selected = selected.has(String(option.value));
    });
  }

  function updateBuildingSummary(key) {
    var items = picker(key);
    if (!items.summary) return;

    var labels = items.checkboxes
      .filter(function(checkbox) { return checkbox.checked; })
      .map(function(checkbox) { return checkbox.getAttribute('data-building-label') || checkbox.value; });

    if (labels.length === 0) {
      items.summary.textContent = 'No buildings selected.';
    } else if (labels.length <= 2) {
      items.summary.textContent = labels.join(', ');
    } else {
      items.summary.textContent = labels.slice(0, 2).join(', ') + ' +' + (labels.length - 2) + ' more';
    }

    syncBuildingSource(key);
  }

  function setBuildingPanelOpen(key, isOpen) {
    var items = picker(key);
    if (!items.panel || !items.toggle) return;

    items.panel.hidden = !isOpen;
    items.toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  }

  function setBuildingChoices(key, ids) {
    var wanted = new Set((Array.isArray(ids) ? ids : []).map(String));

    picker(key).checkboxes.forEach(function(checkbox) {
      checkbox.checked = wanted.has(String(checkbox.value));
    });

    updateBuildingSummary(key);
  }

  function clearBuildingChoices(key) {
    setBuildingChoices(key, []);
  }

  function parseBuildingIds(raw) {
    if (!raw) return [];

    try {
      var parsed = JSON.parse(raw);
      if (Array.isArray(parsed)) {
        return parsed.map(String).filter(Boolean);
      }
    } catch (err) {
      // Fall back to the older comma-separated format.
    }

    return String(raw).split(',').map(function(value) {
      return value.trim();
    }).filter(Boolean);
  }

  function setValue(id, value) {
    var field = document.getElementById(id);
    if (field) field.value = value || '';
  }

  function populateContractLinks(button) {
    var linksWrap = document.getElementById('edit_agency_contract_links');
    var empty = document.getElementById('edit_agency_contract_empty');
    if (!linksWrap || !empty) return;

    linksWrap.innerHTML = '';

    var files = [];
    var rawFiles = button.getAttribute('data-contract-files') || '[]';
    try {
      files = JSON.parse(rawFiles);
    } catch (err) {
      files = [];
    }

    if ((!Array.isArray(files) || files.length === 0) && (button.dataset.contractUrl || button.dataset.contractName)) {
      files = [{
        url: button.dataset.contractUrl || '',
        name: button.dataset.contractName || 'View contract'
      }];
    }

    files = Array.isArray(files) ? files.filter(function(file) {
      return file && (file.url || file.name);
    }) : [];

    empty.hidden = files.length > 0;

    files.forEach(function(file, index) {
      if (index > 0) {
        linksWrap.appendChild(document.createTextNode(' '));
      }

      if (file.url) {
        var link = document.createElement('a');
        link.href = file.url;
        link.target = '_blank';
        link.rel = 'noopener';
        link.textContent = file.name || 'View contract';
        linksWrap.appendChild(link);
      } else {
        linksWrap.appendChild(document.createTextNode(file.name || 'View contract'));
      }
    });
  }

  function populateEditForm(button) {
    setValue('edit_agency_id', button.dataset.id);
    setValue('edit_agency_name', button.dataset.name);
    setValue('edit_agency_category', button.dataset.category);
    setValue('edit_agency_tax_setting_id', button.dataset.taxSettingId);
    var taxIncludeSubtotal = document.getElementById('edit_agency_tax_include_subtotal');
    if (taxIncludeSubtotal) taxIncludeSubtotal.checked = button.dataset.taxIncludeSubtotal === '1';
    setValue('edit_agency_contact_person', button.dataset.contactPerson);
    setValue('edit_agency_contact_number', button.dataset.contactNumber);
    setValue('edit_agency_rate', button.dataset.agencyRate);
    setValue('edit_agency_contract_end_date', button.dataset.contractEndDate);

    var fileInput = document.getElementById('edit_agency_contract_file');
    if (fileInput) fileInput.value = '';

    setBuildingChoices('edit', parseBuildingIds(button.getAttribute('data-building-ids') || ''));
    setBuildingPanelOpen('edit', false);
    populateContractLinks(button);
  }

  document.addEventListener('DOMContentLoaded', function() {
    updateBuildingSummary('create');
    updateBuildingSummary('edit');
    setBuildingPanelOpen('create', false);
    setBuildingPanelOpen('edit', false);
  });

  document.addEventListener('change', function(e) {
    var key = e.target.getAttribute('data-building-checkbox');
    if (!key) return;

    updateBuildingSummary(key);
  });

  document.addEventListener('click', function(e) {
    var openButton = e.target.closest('[data-open-modal]');
    if (openButton) {
      var modalId = openButton.getAttribute('data-open-modal') || '';

      if (modalId === 'agencyCreateModal') {
        var createForm = document.getElementById('agency_create_form');
        if (createForm) createForm.reset();
        clearBuildingChoices('create');
        setBuildingPanelOpen('create', false);
      }

      if (modalId === 'agencyEditModal') {
        populateEditForm(openButton);
      }
    }

    var toggle = e.target.closest('[data-building-picker-toggle]');
    if (toggle) {
      var toggleKey = toggle.getAttribute('data-building-picker-toggle');
      var toggleItems = picker(toggleKey);
      if (toggleItems.panel) {
        setBuildingPanelOpen(toggleKey, toggleItems.panel.hidden);
      }
      return;
    }

    var selectAll = e.target.closest('[data-building-picker-select-all]');
    if (selectAll) {
      var selectAllKey = selectAll.getAttribute('data-building-picker-select-all');
      picker(selectAllKey).checkboxes.forEach(function(checkbox) {
        checkbox.checked = true;
      });
      updateBuildingSummary(selectAllKey);
      return;
    }

    var clear = e.target.closest('[data-building-picker-clear]');
    if (clear) {
      clearBuildingChoices(clear.getAttribute('data-building-picker-clear'));
    }
  });

  document.addEventListener('submit', function(e) {
    if (e.target && e.target.id === 'agency_create_form') {
      syncBuildingSource('create');
    }

    if (e.target && e.target.id === 'agency_edit_form') {
      syncBuildingSource('edit');
    }
  });
})();
</script>

  
