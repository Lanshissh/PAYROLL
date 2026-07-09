<?php
use App\Core\CSRF;
use App\Core\Response;

$agencies = $agencies ?? [];
$buildings = $buildings ?? [];
$taxSettings = isset($taxSettings) && is_array($taxSettings) ? $taxSettings : [];
$contractFilesByAgency = isset($contractFilesByAgency) && is_array($contractFilesByAgency) ? $contractFilesByAgency : [];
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
      'id' => 0,
      'path' => $path,
      'url' => Response::url($path),
      'name' => $name !== '' ? $name : (count($paths) > 1 ? 'Contract image ' . ($index + 1) : 'View contract'),
    ];
  }

  return $files;
};

$agencyContractFilesJson = static function (array $files): string {
  return json_encode(array_values($files), JSON_UNESCAPED_SLASHES) ?: '[]';
};

$agencyStoredContractFile = static function (array $file): ?array {
  $path = trim((string)($file['file_path'] ?? ''));
  if ($path === '') {
    return null;
  }

  $name = trim((string)($file['original_name'] ?? ''));
  $extension = strtolower((string)pathinfo($name !== '' ? $name : $path, PATHINFO_EXTENSION));

  return [
    'id' => (int)($file['id'] ?? 0),
    'path' => $path,
    'url' => Response::url($path),
    'name' => $name !== '' ? $name : basename(str_replace('\\', '/', $path)),
    'type' => $extension,
    'endDate' => trim((string)($file['contract_end_date'] ?? '')),
    'uploadedAt' => trim((string)($file['created_at'] ?? '')),
  ];
};

$agencyMergeContractFiles = static function (array $historyFiles, array $currentFiles, string $contractEndDate) use ($agencyStoredContractFile): array {
  $files = [];
  $seen = [];

  foreach ($historyFiles as $historyFile) {
    if (!is_array($historyFile)) {
      continue;
    }

    $mapped = $agencyStoredContractFile($historyFile);
    if ($mapped === null) {
      continue;
    }

    $key = (string)$mapped['url'];
    $seen[$key] = true;
    $files[] = $mapped;
  }

  foreach ($currentFiles as $currentFile) {
    $url = trim((string)($currentFile['url'] ?? ''));
    if ($url === '' || isset($seen[$url])) {
      continue;
    }

    $name = trim((string)($currentFile['name'] ?? ''));
    $extension = strtolower((string)pathinfo($name !== '' ? $name : $url, PATHINFO_EXTENSION));
    $files[] = [
      'id' => (int)($currentFile['id'] ?? 0),
      'path' => trim((string)($currentFile['path'] ?? '')),
      'url' => $url,
      'name' => $name !== '' ? $name : basename(str_replace('\\', '/', $url)),
      'type' => $extension,
      'endDate' => $contractEndDate,
      'uploadedAt' => '',
    ];
  }

  return $files;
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
    width:320px;
    text-align:center;
  }

  .agency-actions-cell{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    flex-wrap:wrap;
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

  .agency-contract-files-modal .modal{
    max-width:720px;
    border-radius:18px;
  }

  .agency-contract-file-list{
    display:grid;
    gap:10px;
    margin:12px 0 18px;
  }

  .agency-contract-file-row{
    display:grid;
    grid-template-columns:1fr auto;
    gap:12px;
    align-items:center;
    padding:12px 14px;
    border:1px solid #dbe3ef;
    border-radius:10px;
    background:#f8fafc;
  }

  .agency-contract-file-actions{
    display:flex;
    align-items:center;
    justify-content:flex-end;
    gap:8px;
    flex-wrap:wrap;
  }

  .agency-contract-file-actions form{
    margin:0;
  }

  .agency-contract-file-name{
    border:0;
    padding:0;
    background:transparent;
    color:#1d4ed8;
    font-weight:800;
    text-align:left;
    cursor:pointer;
  }

  .agency-contract-file-name:hover{
    text-decoration:underline;
  }

  .agency-contract-upload-box{
    display:grid;
    gap:10px;
    padding-top:14px;
    border-top:1px solid #e2e8f0;
  }

  .agency-contract-upload-grid{
    display:grid;
    grid-template-columns:180px 1fr;
    gap:12px;
  }

  .agency-contract-preview-modal .modal{
    width:min(920px, calc(100vw - 32px));
    max-width:920px;
  }

  .agency-contract-preview-frame,
  .agency-contract-preview-image{
    width:100%;
    min-height:62vh;
    border:1px solid #dbe3ef;
    border-radius:10px;
    background:#f8fafc;
  }

  .agency-contract-preview-image{
    display:block;
    object-fit:contain;
    max-height:70vh;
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

  html[data-theme="dark"] .agency-contract-file-row,
  html[data-theme="dark"] .agency-contract-preview-frame,
  html[data-theme="dark"] .agency-contract-preview-image{
    border-color:#334155;
    background:#111827;
  }

  html[data-theme="dark"] .agency-contract-upload-box{
    border-color:#334155;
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

    .agency-contract-upload-grid,
    .agency-contract-file-row{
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
          $contractUrl = $contractFiles[0]['url'] ?? '';
          $contractPrimaryName = $contractFiles[0]['name'] ?? '';
          $contractEndDate = trim((string)($a['contract_end_date'] ?? ''));
          $currentContractFilesData = $agencyContractFilesJson($contractFiles);
          $allContractFiles = $agencyMergeContractFiles($contractFilesByAgency[(int)($a['id'] ?? 0)] ?? [], $contractFiles, $contractEndDate);
          $contractFilesData = $agencyContractFilesJson($allContractFiles);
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
                data-contract-files="<?= e($currentContractFilesData) ?>"
              >Edit</button>

              <button
                class="btn"
                type="button"
                data-open-modal="agencyContractsModal"
                data-contracts-agency-id="<?= e((string)$a['id']) ?>"
                data-contracts-agency-name="<?= e($a['name'] ?? '') ?>"
                data-contracts-end-date="<?= e($contractEndDate) ?>"
                data-contract-files="<?= e($contractFilesData) ?>"
              >Update Contract</button>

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
        <p class="small" style="margin-top:6px; opacity:.75;">Upload a new contract only if you want to set a new current file. Previous contracts stay in history.</p>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Update</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay agency-contract-files-modal" id="agencyContractsModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="agencyContractsTitle">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="agencyContractsTitle">Agency Contracts</h3>
        <div class="small" id="agency_contracts_subtitle">Current and past contract files.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close contracts">&times;</button>
    </div>

    <div class="modal-body">
      <div class="agency-contract-file-list" id="agency_contract_file_list"></div>
      <div class="small" id="agency_contract_file_empty" hidden>No contract files uploaded yet.</div>

      <form class="agency-contract-upload-box" method="post" action="<?= e(Response::url('/agencies/contracts/store')) ?>" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="agency_id" id="agency_contracts_agency_id" value="">

        <div class="agency-contract-upload-grid">
          <div>
            <label>End Date</label>
            <input class="input" type="date" name="contract_end_date" id="agency_contracts_end_date">
          </div>
          <div>
            <label>Update Contract</label>
            <input class="input" type="file" name="contract_file[]" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" multiple required>
          </div>
        </div>

        <p class="small" style="opacity:.75;">Uploading a new contract sets it as current. Previous contracts stay in history.</p>
        <div class="modal-actions" style="padding:0;">
          <button class="btn primary" type="submit">Upload Contract</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal-overlay agency-contract-preview-modal" id="agencyContractPreviewModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="agencyContractPreviewTitle">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="agencyContractPreviewTitle">Contract File</h3>
        <div class="small" id="agency_contract_preview_meta"></div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close preview">&times;</button>
    </div>

    <div class="modal-body" id="agency_contract_preview_body"></div>
    <div class="modal-actions">
      <a class="btn" id="agency_contract_preview_open" href="#" target="_blank" rel="noopener">Open File</a>
    </div>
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

  function escapeHtml(value) {
    return String(value || '').replace(/[&<>"']/g, function(ch) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch] || ch;
    });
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

  function contractFilesFromButton(button) {
    var files = [];
    var rawFiles = button.getAttribute('data-contract-files') || '[]';
    try {
      files = JSON.parse(rawFiles);
    } catch (err) {
      files = [];
    }

    return Array.isArray(files) ? files.filter(function(file) {
      return file && (file.url || file.name);
    }) : [];
  }

  function contractFileMeta(file) {
    var parts = [];
    if (file.endDate) parts.push('End date: ' + file.endDate);
    if (file.uploadedAt) parts.push('Uploaded: ' + file.uploadedAt);
    return parts.join(' | ');
  }

  function populateAgencyContracts(button) {
    setValue('agency_contracts_agency_id', button.dataset.contractsAgencyId);
    setValue('agency_contracts_end_date', button.dataset.contractsEndDate);

    var subtitle = document.getElementById('agency_contracts_subtitle');
    if (subtitle) {
      subtitle.textContent = (button.dataset.contractsAgencyName || 'Agency') + ' contract files.';
    }

    var list = document.getElementById('agency_contract_file_list');
    var empty = document.getElementById('agency_contract_file_empty');
    if (!list || !empty) return;

    list.innerHTML = '';
    var files = contractFilesFromButton(button);
    empty.hidden = files.length > 0;

    files.forEach(function(file) {
      var row = document.createElement('div');
      row.className = 'agency-contract-file-row';

      var main = document.createElement('div');
      var nameButton = document.createElement('button');
      nameButton.className = 'agency-contract-file-name';
      nameButton.type = 'button';
      nameButton.textContent = file.name || 'Contract file';
      nameButton.setAttribute('data-open-modal', 'agencyContractPreviewModal');
      nameButton.setAttribute('data-preview-url', file.url || '');
      nameButton.setAttribute('data-preview-name', file.name || 'Contract file');
      nameButton.setAttribute('data-preview-type', file.type || '');
      nameButton.setAttribute('data-preview-meta', contractFileMeta(file));
      main.appendChild(nameButton);

      var meta = document.createElement('div');
      meta.className = 'small';
      meta.textContent = contractFileMeta(file) || 'Stored contract file';
      main.appendChild(meta);

      var open = document.createElement('a');
      open.className = 'btn';
      open.href = file.url || '#';
      open.target = '_blank';
      open.rel = 'noopener';
      open.textContent = 'Open';

      var actions = document.createElement('div');
      actions.className = 'agency-contract-file-actions';
      actions.appendChild(open);

      var removeForm = document.createElement('form');
      removeForm.method = 'post';
      removeForm.action = '<?= e(Response::url('/agencies/contracts/delete')) ?>';
      removeForm.setAttribute('data-confirm', 'Remove this contract file from the list?');
      removeForm.innerHTML =
        '<input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">' +
        '<input type="hidden" name="agency_id" value="' + escapeHtml(button.dataset.contractsAgencyId || '') + '">' +
        '<input type="hidden" name="contract_file_id" value="' + escapeHtml(file.id || '0') + '">' +
        '<input type="hidden" name="contract_path" value="' + escapeHtml(file.path || '') + '">' +
        '<button class="btn danger" type="submit">Remove</button>';
      actions.appendChild(removeForm);

      row.appendChild(main);
      row.appendChild(actions);
      list.appendChild(row);
    });
  }

  function populateContractPreview(button) {
    var url = button.getAttribute('data-preview-url') || '';
    var name = button.getAttribute('data-preview-name') || 'Contract file';
    var type = (button.getAttribute('data-preview-type') || '').toLowerCase();
    var meta = button.getAttribute('data-preview-meta') || '';
    var title = document.getElementById('agencyContractPreviewTitle');
    var metaEl = document.getElementById('agency_contract_preview_meta');
    var body = document.getElementById('agency_contract_preview_body');
    var open = document.getElementById('agency_contract_preview_open');

    if (title) title.textContent = name;
    if (metaEl) metaEl.textContent = meta;
    if (open) open.href = url || '#';
    if (!body) return;

    body.innerHTML = '';
    if (!url) {
      var missing = document.createElement('div');
      missing.className = 'small';
      missing.textContent = 'This file does not have a preview URL.';
      body.appendChild(missing);
      return;
    }

    if (['jpg', 'jpeg', 'png', 'webp', 'gif'].indexOf(type) !== -1) {
      var image = document.createElement('img');
      image.className = 'agency-contract-preview-image';
      image.src = url;
      image.alt = name;
      body.appendChild(image);
      return;
    }

    if (type === 'pdf') {
      var frame = document.createElement('iframe');
      frame.className = 'agency-contract-preview-frame';
      frame.src = url;
      frame.title = name;
      body.appendChild(frame);
      return;
    }

    var fallback = document.createElement('div');
    fallback.className = 'small';
    fallback.textContent = 'Preview is not available for this file type. Use Open File to view or download it.';
    body.appendChild(fallback);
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

      if (modalId === 'agencyContractsModal') {
        populateAgencyContracts(openButton);
      }

      if (modalId === 'agencyContractPreviewModal') {
        populateContractPreview(openButton);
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
    if (e.target && e.target.hasAttribute('data-confirm')) {
      var message = e.target.getAttribute('data-confirm') || 'Are you sure?';
      if (!confirm(message)) {
        e.preventDefault();
        return;
      }
    }

    if (e.target && e.target.id === 'agency_create_form') {
      syncBuildingSource('create');
    }

    if (e.target && e.target.id === 'agency_edit_form') {
      syncBuildingSource('edit');
    }
  });
})();
</script>

  
