<?php
use App\Core\CSRF;
use App\Core\Response;

$taxSettings = isset($taxSettings) && is_array($taxSettings) ? $taxSettings : [];
$inactiveTaxSettings = isset($inactiveTaxSettings) && is_array($inactiveTaxSettings) ? $inactiveTaxSettings : [];
$taxRequests = isset($taxRequests) && is_array($taxRequests) ? $taxRequests : [];
$isAgencyView = (isset($isAgencyView) && $isAgencyView) || (function_exists('is_role') && is_role('agency'));
$canInputTaxes = function_exists('is_role') && is_role('finance');
$canApproveTaxes = function_exists('is_role') && is_role('finance_supervisor');
$taxStatusFilter = strtolower(trim((string)($taxStatusFilter ?? 'all')));
if (!in_array($taxStatusFilter, ['all', 'active', 'pending', 'rejected', 'inactive'], true)) {
  $taxStatusFilter = 'all';
}
$showTaxActive = in_array($taxStatusFilter, ['all', 'active'], true);
$showTaxInactive = !$isAgencyView && in_array($taxStatusFilter, ['all', 'inactive'], true);
$showTaxRequests = !$isAgencyView && in_array($taxStatusFilter, ['all', 'pending', 'rejected'], true);

if (!function_exists('tax_value')) {
  function tax_value(?array $taxSettings, string $field, string $default = ''): string {
    if (!is_array($taxSettings) || !array_key_exists($field, $taxSettings) || $taxSettings[$field] === null) {
      return $default;
    }
    return (string)$taxSettings[$field];
  }
}

if (!function_exists('tax_decimal')) {
  function tax_decimal(?array $taxSettings, string $field, string $default = '0.00'): string {
    if (!is_array($taxSettings) || !array_key_exists($field, $taxSettings) || $taxSettings[$field] === null || $taxSettings[$field] === '') {
      return $default;
    }

    return number_format((float)$taxSettings[$field], 2, '.', '');
  }
}

if (!function_exists('tax_request_action_label')) {
  function tax_request_action_label(string $action): string {
    return match ($action) {
      'create' => 'New Tax',
      'update' => 'Update',
      'delete', 'inactive' => 'Inactive',
      default => ucwords(str_replace('_', ' ', $action)),
    };
  }
}

if (!function_exists('tax_status_label')) {
  function tax_status_label(string $status): string {
    return ucwords(str_replace(['_', '-'], ' ', $status !== '' ? $status : 'pending'));
  }
}
?>

<style>
  @media (min-width: 701px){
    .taxes-actions-col{
      width:230px !important;
      text-align:center;
    }

    .taxes-actions-cell{
      width:230px;
      text-align:center;
      vertical-align:middle;
      white-space:nowrap;
    }

    .taxes-actions-cell .row-actions{
      justify-content:center;
      gap:6px;
      flex-wrap:wrap;
    }

    .taxes-actions-cell form{
      margin:0;
    }
  }

  .status-badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-height:28px;
    padding:0 10px;
    border-radius:999px;
    font-weight:800;
    font-size:12px;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#1d4ed8;
  }

  .status-approved{
    border-color:#bbf7d0;
    background:#f0fdf4;
    color:#15803d;
  }

  .status-rejected{
    border-color:#fecaca;
    background:#fff5f5;
    color:#b91c1c;
  }

  .status-pending{
    border-color:#fde68a;
    background:#fffbeb;
    color:#b45309;
  }

  .status-inactive{
    border-color:#cbd5e1;
    background:#f8fafc;
    color:#64748b;
  }

  .tax-rejection-note{
    display:block;
    margin-top:6px;
    max-width:260px;
    color:#991b1b;
    font-size:12px;
    line-height:1.45;
    white-space:normal;
  }

  .tax-rejection-note strong{
    display:block;
    margin-bottom:2px;
  }

  .card-pagination{
    display:flex;
    align-items:center;
    justify-content:flex-end;
    gap:10px;
    padding-top:12px;
    flex-wrap:wrap;
  }

  .card-pagination .btn{
    min-width:78px;
    min-height:34px;
    padding:0 12px;
  }

  .card-pagination .btn:disabled{
    opacity:.48;
    cursor:not-allowed;
    transform:none;
  }

  .card-pagination-status{
    color:#64748b;
    font-size:13px;
    font-weight:700;
  }

  .approval-workflow{
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:10px;
    margin:0 0 14px;
  }

  .approval-step{
    border:1px solid #dbeafe;
    background:#f8fbff;
    border-radius:8px;
    padding:12px 14px;
  }

  .approval-step strong{
    display:block;
    margin-bottom:4px;
  }

  .tax-help-fab{
    position:fixed;
    right:24px;
    bottom:24px;
    z-index:9000;
    width:52px;
    height:52px;
    border-radius:999px;
    border:1px solid #bfdbfe;
    background:#2563eb;
    color:#fff;
    display:grid;
    place-items:center;
    font-size:24px;
    line-height:1;
    font-weight:900;
    box-shadow:0 18px 34px rgba(37,99,235,.28);
    cursor:pointer;
    transition:transform .16s ease, box-shadow .16s ease, background .16s ease;
  }

  .tax-help-fab:hover,
  .tax-help-fab:focus-visible{
    transform:translateY(-2px);
    box-shadow:0 22px 42px rgba(37,99,235,.34);
    background:#1d4ed8;
    outline:none;
  }

  .tax-guide-modal .modal{
    max-width:980px;
    border-radius:20px;
  }

  .tax-guide-modal .modal-header{
    align-items:flex-start;
  }

  .tax-guide-modal .modal-title{
    font-size:22px;
    font-weight:900;
  }

  .tax-guide-section{
    display:grid;
    gap:12px;
  }

  .tax-guide-chip{
    padding:8px 12px;
    border-radius:999px;
    background:#eff6ff;
    border:1px solid #bfdbfe;
  }

  .tax-guide-modal .approval-workflow{
    margin-bottom:0;
  }

  html[data-theme="dark"] .tax-guide-chip,
  html[data-theme="dark"] .approval-step{
    background:#141b26 !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  @media (max-width: 720px){
    .approval-workflow{
      grid-template-columns:1fr;
    }

    .tax-help-fab{
      right:18px;
      bottom:18px;
    }
  }
</style>

<div class="modal-overlay" id="taxFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="taxFilterTitle" data-modal-static="false">
  <div class="modal" tabindex="-1" style="max-width:560px;">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="taxFilterTitle">Filter Taxes</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Show active, pending, rejected, or inactive tax records.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close tax filters">&times;</button>
    </div>

    <form method="get" action="<?= e(Response::url('/taxes')) ?>">
      <div class="modal-body">
        <label>Status</label>
        <select class="input" name="status">
          <option value="all" <?= $taxStatusFilter === 'all' ? 'selected' : '' ?>>All records</option>
          <option value="active" <?= $taxStatusFilter === 'active' ? 'selected' : '' ?>>Active only</option>
          <?php if (!$isAgencyView): ?>
            <option value="pending" <?= $taxStatusFilter === 'pending' ? 'selected' : '' ?>>Pending approval</option>
            <option value="rejected" <?= $taxStatusFilter === 'rejected' ? 'selected' : '' ?>>Rejected requests</option>
            <option value="inactive" <?= $taxStatusFilter === 'inactive' ? 'selected' : '' ?>>Inactive history</option>
          <?php endif; ?>
        </select>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Apply Filter</button>
        <?php if ($taxStatusFilter !== 'all'): ?>
          <a class="btn" href="<?= e(Response::url('/taxes')) ?>">Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php if (!$isAgencyView): ?>
<button class="tax-help-fab" type="button" data-open-modal="taxGuideModal" aria-label="Show tax settings guide" title="Tax settings guide">?</button>

<div class="modal-overlay tax-guide-modal" id="taxGuideModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title">Tax Settings</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Finance submits tax changes. BU Head approval applies them to payroll.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close tax settings guide">&times;</button>
    </div>

    <div class="modal-body">
      <div class="tax-guide-section">
        <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
          <div>
            <h2 style="margin-bottom:8px;">Tax Settings</h2>
            <div class="small" style="opacity:.9;">
              Finance submits tax changes. BU Head approval applies them to payroll.
            </div>
          </div>
          <div class="small tax-guide-chip">
            Finance Input + BU Head Approval
          </div>
        </div>

        <div class="approval-workflow" aria-label="Tax approval workflow">
          <div class="approval-step">
            <strong>1. Finance Input</strong>
            <span class="small">Create, update, or inactive request.</span>
          </div>
          <div class="approval-step">
            <strong>2. BU Head Review</strong>
            <span class="small">Approve or reject pending request.</span>
          </div>
          <div class="approval-step">
            <strong>3. Active Tax</strong>
            <span class="small">Approved tax setting is applied to payroll.</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($canInputTaxes): ?>
  <div class="actions page-top-actions">
    <button class="btn primary" type="button" data-open-modal="taxCreateModal">+ Add Tax</button>
  </div>
<?php endif; ?>

<?php if ($showTaxActive): ?>
<div class="card">
  <h2 style="margin-bottom:12px;">Active Taxes</h2>
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:170px;">Name</th>
          <th style="min-width:220px;">Description</th>
          <th style="width:140px;">VAT</th>
          <th style="width:160px;">Withholding</th>
          <th style="min-width:200px;">Notes</th>
          <th style="min-width:110px;">Status</th>
          <th class="taxes-actions-col" style="text-align:center;">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($taxSettings)): ?>
        <?php foreach ($taxSettings as $tax): ?>
          <tr>
            <td data-label="Name"><strong><?= e(tax_value($tax, 'name', 'Tax Setting')) ?></strong></td>
            <td data-label="Description"><?= e(tax_value($tax, 'description', '-')) ?></td>
            <td data-label="VAT"><?= e(tax_decimal($tax, 'vat_rate', '0.00')) ?></td>
            <td data-label="Withholding"><?= e(tax_decimal($tax, 'withholding_rate', '0.00')) ?></td>
            <td data-label="Notes"><?= e(tax_value($tax, 'notes', '-')) ?></td>
            <td data-label="Status"><span class="status-badge status-approved">Active</span></td>
            <td data-label="Actions" class="actions row-actions taxes-actions-cell" style="justify-content:center;">
              <?php if ($canInputTaxes): ?>
                <button
                  class="btn"
                  type="button"
                  data-open-modal="taxEditModal"
                  data-id="<?= e(tax_value($tax, 'id')) ?>"
                  data-name="<?= e(tax_value($tax, 'name')) ?>"
                  data-description="<?= e(tax_value($tax, 'description')) ?>"
                  data-vat-rate="<?= e(tax_decimal($tax, 'vat_rate', '0.00')) ?>"
                  data-withholding-rate="<?= e(tax_decimal($tax, 'withholding_rate', '0.00')) ?>"
                  data-notes="<?= e(tax_value($tax, 'notes')) ?>"
                >Edit</button>
                <form method="post" action="<?= e(Response::url('/taxes/inactive')) ?>" data-confirm="Submit inactive request for BU Head approval?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e(tax_value($tax, 'id')) ?>">
                  <button class="btn danger" type="submit">Inactive</button>
                </form>
              <?php else: ?>
                <span class="small">View only</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No active tax records yet.</div>
            <div class="small" style="opacity:.8;">Finance can submit the first tax setting.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($showTaxInactive): ?>
<div class="card" style="margin-top:14px;">
  <h2 style="margin-bottom:12px;">Inactive / Past Taxes</h2>
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:170px;">Name</th>
          <th style="min-width:220px;">Description</th>
          <th style="width:140px;">VAT</th>
          <th style="width:160px;">Withholding</th>
          <th style="min-width:200px;">Notes</th>
          <th style="min-width:150px;">Updated</th>
          <th style="min-width:110px;">Status</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($inactiveTaxSettings)): ?>
        <?php foreach ($inactiveTaxSettings as $tax): ?>
          <?php $tax = is_array($tax) ? $tax : []; ?>
          <tr>
            <td data-label="Name"><strong><?= e(tax_value($tax, 'name', 'Tax Setting')) ?></strong></td>
            <td data-label="Description"><?= e(tax_value($tax, 'description', '-')) ?></td>
            <td data-label="VAT"><?= e(tax_decimal($tax, 'vat_rate', '0.00')) ?></td>
            <td data-label="Withholding"><?= e(tax_decimal($tax, 'withholding_rate', '0.00')) ?></td>
            <td data-label="Notes"><?= e(tax_value($tax, 'notes', '-')) ?></td>
            <td data-label="Updated"><?= e((string)($tax['updated_at'] ?? $tax['created_at'] ?? '')) ?></td>
            <td data-label="Status"><span class="status-badge status-inactive">Inactive</span></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No inactive tax history yet.</div>
            <div class="small" style="opacity:.8;">Past tax versions will appear here after approved updates or inactive requests.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($showTaxRequests): ?>
<div class="card" style="margin-top:14px;">
  <h2 style="margin-bottom:12px;">Tax Approval Requests</h2>
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:120px;">Action</th>
          <th style="min-width:170px;">Name</th>
          <th style="min-width:140px;">VAT</th>
          <th style="min-width:160px;">Withholding</th>
          <th style="min-width:180px;">Submitted</th>
          <th style="min-width:110px;">Status</th>
          <th class="taxes-actions-col" style="text-align:center;">Review</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($taxRequests)): ?>
        <?php foreach ($taxRequests as $request): ?>
          <?php
            $request = is_array($request) ? $request : [];
            $status = strtolower((string)($request['status'] ?? 'pending'));
          ?>
          <tr>
            <td data-label="Action"><?= e(tax_request_action_label((string)($request['action'] ?? ''))) ?></td>
            <td data-label="Name"><strong><?= e((string)($request['name'] ?? '')) ?></strong></td>
            <td data-label="VAT"><?= e(tax_decimal($request, 'vat_rate', '0.00')) ?></td>
            <td data-label="Withholding"><?= e(tax_decimal($request, 'withholding_rate', '0.00')) ?></td>
            <td data-label="Submitted">
              <?= e((string)($request['submitted_by_name'] ?? 'Finance')) ?><br>
              <span class="small"><?= e((string)($request['submitted_at'] ?? '')) ?></span>
            </td>
            <td data-label="Status">
              <span class="status-badge status-<?= e($status) ?>"><?= e(tax_status_label($status)) ?></span>
              <?php if ($status === 'rejected' && trim((string)($request['remarks'] ?? '')) !== ''): ?>
                <span class="tax-rejection-note">
                  <strong>Reason:</strong>
                  <?= e((string)$request['remarks']) ?>
                </span>
              <?php endif; ?>
            </td>
            <td data-label="Review" class="taxes-actions-cell">
              <?php if ($status === 'pending' && $canApproveTaxes): ?>
                <div class="actions row-actions">
                  <form method="post" action="<?= e(Response::url('/taxes/approve')) ?>" data-confirm="Approve this tax change?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)($request['id'] ?? '')) ?>">
                    <button class="btn primary" type="submit">Approve</button>
                  </form>
                  <button
                    class="btn danger"
                    type="button"
                    data-open-modal="taxRejectModal"
                    data-request-id="<?= e((string)($request['id'] ?? '')) ?>"
                    data-name="<?= e((string)($request['name'] ?? '')) ?>"
                  >Reject</button>
                </div>
              <?php elseif ($status === 'rejected' && $canInputTaxes && in_array((string)($request['action'] ?? ''), ['create', 'update'], true)): ?>
                <button
                  class="btn"
                  type="button"
                  data-open-modal="<?= ((int)($request['target_tax_setting_id'] ?? 0) > 0) ? 'taxEditModal' : 'taxCreateModal' ?>"
                  data-source-request-id="<?= e((string)($request['id'] ?? '')) ?>"
                  data-id="<?= e((string)($request['target_tax_setting_id'] ?? '')) ?>"
                  data-name="<?= e((string)($request['name'] ?? '')) ?>"
                  data-description="<?= e((string)($request['description'] ?? '')) ?>"
                  data-vat-rate="<?= e(tax_decimal($request, 'vat_rate', '0.00')) ?>"
                  data-withholding-rate="<?= e(tax_decimal($request, 'withholding_rate', '0.00')) ?>"
                  data-notes="<?= e((string)($request['notes'] ?? '')) ?>"
                >Edit &amp; Resubmit</button>
              <?php elseif (!empty($request['reviewed_by_name'])): ?>
                <?= e((string)$request['reviewed_by_name']) ?><br>
                <span class="small"><?= e((string)($request['reviewed_at'] ?? '')) ?></span>
              <?php else: ?>
                <span class="small">Waiting</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No approval requests.</div>
            <div class="small" style="opacity:.8;">Finance submissions will appear here for Finance Supervisor review.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($canInputTaxes): ?>
  <div class="modal-overlay" id="taxCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <h3 class="modal-title">Add Tax</h3>
        <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
      </div>

      <form method="post" action="<?= e(Response::url('/taxes/save')) ?>">
        <div class="modal-body">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" value="">
          <input type="hidden" name="source_request_id" id="create_tax_source_request_id" value="">

          <label>Tax Name</label>
          <input class="input" name="name" id="create_tax_name" required>

          <label>Description</label>
          <input class="input" name="description" id="create_tax_description">

          <div class="row">
            <div>
              <label>VAT Rate</label>
              <input class="input" type="number" step="0.01" name="vat_rate" id="create_tax_vat_rate" placeholder="0.12" required>
            </div>

            <div>
              <label>Withholding Rate</label>
              <input class="input" type="number" step="0.01" name="withholding_rate" id="create_tax_withholding_rate" placeholder="0.02" required>
            </div>
          </div>

          <label>Notes</label>
          <input class="input" name="notes" id="create_tax_notes" placeholder="Optional notes or policy reference">
        </div>

        <div class="modal-actions">
          <button class="btn primary" type="submit">Submit for Approval</button>
        </div>
      </form>
    </div>
  </div>

  <div class="modal-overlay" id="taxEditModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <h3 class="modal-title">Edit Tax</h3>
        <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
      </div>

      <form method="post" action="<?= e(Response::url('/taxes/save')) ?>">
        <div class="modal-body">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" id="edit_tax_id" value="">
          <input type="hidden" name="source_request_id" id="edit_tax_source_request_id" value="">

          <label>Tax Name</label>
          <input class="input" name="name" id="edit_tax_name" required>

          <label>Description</label>
          <input class="input" name="description" id="edit_tax_description">

          <div class="row">
            <div>
              <label>VAT Rate (Decimal)</label>
              <input class="input" type="number" step="0.01" name="vat_rate" id="edit_tax_vat_rate" placeholder="0.12" required>
            </div>

            <div>
              <label>Withholding Rate (Decimal)</label>
              <input class="input" type="number" step="0.01" name="withholding_rate" id="edit_tax_withholding_rate" placeholder="0.02" required>
            </div>
          </div>

          <label>Notes</label>
          <input class="input" name="notes" id="edit_tax_notes">
        </div>

        <div class="modal-actions">
          <button class="btn primary" type="submit">Submit for Approval</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php if ($canApproveTaxes): ?>
  <div class="modal-overlay" id="taxRejectModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <h3 class="modal-title">Reject Tax Change</h3>
        <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
      </div>

      <form method="post" action="<?= e(Response::url('/taxes/reject')) ?>">
        <div class="modal-body">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" id="reject_tax_request_id" value="">

          <div class="small" id="reject_tax_context" style="margin-bottom:10px; opacity:.8;"></div>

          <label>Reason for Rejection</label>
          <textarea class="input" name="remarks" id="reject_tax_remarks" rows="4" required placeholder="Explain what Finance needs to correct before resubmitting."></textarea>
        </div>

        <div class="modal-actions">
          <button class="btn danger" type="submit">Reject Request</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
(function(){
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

  function moveApprovalCardUp(title){
    var cards = Array.prototype.slice.call(document.querySelectorAll('.card'));
    var approvalCard = cards.find(function(card){
      var heading = card.querySelector('h2');
      return heading && heading.textContent.trim() === title;
    });
    var firstCard = cards[0];

    if(approvalCard && firstCard && approvalCard !== firstCard){
      firstCard.parentNode.insertBefore(approvalCard, firstCard);
    }
  }

  function setupCardPagination(){
    var perPage = 5;

    document.querySelectorAll('.card .table-wrap table').forEach(function(table){
      var tbody = table.querySelector('tbody');
      if(!tbody || table.dataset.paginated === '1') return;

      var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
      if(rows.length <= perPage) return;

      table.dataset.paginated = '1';
      var page = 1;
      var pages = Math.ceil(rows.length / perPage);
      var footer = document.createElement('div');
      footer.className = 'card-pagination';
      footer.innerHTML = '<span class="card-pagination-status"></span><button class="btn" type="button" data-page-prev>Prev</button><button class="btn" type="button" data-page-next>Next</button>';

      var wrap = table.closest('.table-wrap');
      if(wrap) wrap.insertAdjacentElement('afterend', footer);

      var status = footer.querySelector('.card-pagination-status');
      var prev = footer.querySelector('[data-page-prev]');
      var next = footer.querySelector('[data-page-next]');

      function render(){
        var start = (page - 1) * perPage;
        var end = start + perPage;
        rows.forEach(function(row, index){
          row.style.display = index >= start && index < end ? '' : 'none';
        });
        status.textContent = 'Page ' + page + ' of ' + pages + ' - ' + rows.length + ' rows';
        prev.disabled = page <= 1;
        next.disabled = page >= pages;
      }

      prev.addEventListener('click', function(){
        if(page > 1){
          page -= 1;
          render();
        }
      });

      next.addEventListener('click', function(){
        if(page < pages){
          page += 1;
          render();
        }
      });

      render();
    });
  }

  moveApprovalCardUp('Tax Approval Requests');
  setupCardPagination();

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'taxEditModal'){
        var idEl = document.getElementById('edit_tax_id');
        var sourceRequestEl = document.getElementById('edit_tax_source_request_id');
        var nameEl = document.getElementById('edit_tax_name');
        var descriptionEl = document.getElementById('edit_tax_description');
        var vatEl = document.getElementById('edit_tax_vat_rate');
        var withholdingEl = document.getElementById('edit_tax_withholding_rate');
        var notesEl = document.getElementById('edit_tax_notes');

        if(idEl) idEl.value = openBtn.getAttribute('data-id') || '';
        if(sourceRequestEl) sourceRequestEl.value = openBtn.getAttribute('data-source-request-id') || '';
        if(nameEl) nameEl.value = openBtn.getAttribute('data-name') || '';
        if(descriptionEl) descriptionEl.value = openBtn.getAttribute('data-description') || '';
        if(vatEl) vatEl.value = openBtn.getAttribute('data-vat-rate') || '';
        if(withholdingEl) withholdingEl.value = openBtn.getAttribute('data-withholding-rate') || '';
        if(notesEl) notesEl.value = openBtn.getAttribute('data-notes') || '';
      }

      if(modalId === 'taxCreateModal'){
        var createForm = document.querySelector('#taxCreateModal form');
        if(createForm) createForm.reset();
        var createSourceRequestEl = document.getElementById('create_tax_source_request_id');
        var createNameEl = document.getElementById('create_tax_name');
        var createDescriptionEl = document.getElementById('create_tax_description');
        var createVatEl = document.getElementById('create_tax_vat_rate');
        var createWithholdingEl = document.getElementById('create_tax_withholding_rate');
        var createNotesEl = document.getElementById('create_tax_notes');

        if(createSourceRequestEl) createSourceRequestEl.value = openBtn.getAttribute('data-source-request-id') || '';
        if(openBtn.hasAttribute('data-name')){
          if(createNameEl) createNameEl.value = openBtn.getAttribute('data-name') || '';
          if(createDescriptionEl) createDescriptionEl.value = openBtn.getAttribute('data-description') || '';
          if(createVatEl) createVatEl.value = openBtn.getAttribute('data-vat-rate') || '';
          if(createWithholdingEl) createWithholdingEl.value = openBtn.getAttribute('data-withholding-rate') || '';
          if(createNotesEl) createNotesEl.value = openBtn.getAttribute('data-notes') || '';
        }
      }

      if(modalId === 'taxRejectModal'){
        var rejectIdEl = document.getElementById('reject_tax_request_id');
        var rejectRemarksEl = document.getElementById('reject_tax_remarks');
        var rejectContextEl = document.getElementById('reject_tax_context');
        var requestId = openBtn.getAttribute('data-request-id') || '';
        var taxName = openBtn.getAttribute('data-name') || 'this request';

        if(rejectIdEl) rejectIdEl.value = requestId;
        if(rejectRemarksEl) rejectRemarksEl.value = '';
        if(rejectContextEl) rejectContextEl.textContent = 'Rejecting: ' + taxName;
      }

      openModal(modalId);
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }
  });
})();
</script>
