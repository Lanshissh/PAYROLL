<?php
use App\Core\CSRF;
use App\Core\Response;

$taxSettings = isset($taxSettings) && is_array($taxSettings) ? $taxSettings : [];

function tax_value(?array $taxSettings, string $field, string $default = ''): string {
  if (!is_array($taxSettings) || !array_key_exists($field, $taxSettings) || $taxSettings[$field] === null) {
    return $default;
  }
  return (string)$taxSettings[$field];
}

function tax_decimal(?array $taxSettings, string $field, string $default = '0.00'): string {
  if (!is_array($taxSettings) || !array_key_exists($field, $taxSettings) || $taxSettings[$field] === null || $taxSettings[$field] === '') {
    return $default;
  }

  return number_format((float)$taxSettings[$field], 2, '.', '');
}
?>

<style>
  @media (min-width: 701px){
    .taxes-actions-col{
      width:190px !important;
    }

    .taxes-actions-cell{
      width:190px;
      text-align:right;
      vertical-align:middle;
      white-space:nowrap;
    }

    .taxes-actions-cell > .btn,
    .taxes-actions-cell > form{
      display:inline-flex;
      vertical-align:middle;
    }

    .taxes-actions-cell > .btn{
      margin-right:6px;
    }

    .taxes-actions-cell > form{
      margin:0;
    }
  }
</style>

<h1>Taxes</h1>

<div class="card" style="margin-bottom:14px;">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <h2 style="margin-bottom:8px;">VAT and Withholding</h2>
      <div class="small" style="opacity:.9;">
        Maintain decimal tax rates used as reference for payroll and billing computation.
        Example: VAT `0.12`, Withholding `0.02`.
      </div>
    </div>

    <div class="small" style="padding:8px 12px; border-radius:999px; background:#eff6ff; border:1px solid #bfdbfe;">
      Tax Settings
    </div>
  </div>
</div>

<div class="actions page-top-actions">
  <button class="btn primary" type="button" data-open-modal="taxCreateModal">+ Add Tax</button>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:170px;">Name</th>
          <th style="min-width:220px;">Description</th>
          <th style="width:140px;">VAT</th>
          <th style="width:160px;">Withholding</th>
          <th style="min-width:200px;">Notes</th>
          <th class="taxes-actions-col">Actions</th>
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
            <td data-label="Actions" class="actions row-actions taxes-actions-cell">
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
              <form method="post" action="<?= e(Response::url('/taxes/delete')) ?>" data-confirm="Delete tax record?">
                <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                <input type="hidden" name="id" value="<?= e(tax_value($tax, 'id')) ?>">
                <button class="btn danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="6" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No tax records yet.</div>
            <div class="small" style="opacity:.8;">Create your first tax setting.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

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

        <label>Tax Name</label>
        <input class="input" name="name" required>

        <label>Description</label>
        <input class="input" name="description">

        <div class="row">
          <div>
            <label>VAT Rate</label>
            <input class="input" type="number" step="0.01" name="vat_rate" placeholder="0.12" required>
          </div>

          <div>
            <label>Withholding Rate</label>
            <input class="input" type="number" step="0.01" name="withholding_rate" placeholder="0.02" required>
          </div>
        </div>

        <label>Notes</label>
        <input class="input" name="notes" placeholder="Optional notes or policy reference">
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Save</button>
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

      if(modalId === 'taxEditModal'){
        var idEl = document.getElementById('edit_tax_id');
        var nameEl = document.getElementById('edit_tax_name');
        var descriptionEl = document.getElementById('edit_tax_description');
        var vatEl = document.getElementById('edit_tax_vat_rate');
        var withholdingEl = document.getElementById('edit_tax_withholding_rate');
        var notesEl = document.getElementById('edit_tax_notes');

        if(idEl) idEl.value = openBtn.getAttribute('data-id') || '';
        if(nameEl) nameEl.value = openBtn.getAttribute('data-name') || '';
        if(descriptionEl) descriptionEl.value = openBtn.getAttribute('data-description') || '';
        if(vatEl) vatEl.value = openBtn.getAttribute('data-vat-rate') || '';
        if(withholdingEl) withholdingEl.value = openBtn.getAttribute('data-withholding-rate') || '';
        if(notesEl) notesEl.value = openBtn.getAttribute('data-notes') || '';
      }

      if(modalId === 'taxCreateModal'){
        var createForm = document.querySelector('#taxCreateModal form');
        if(createForm) createForm.reset();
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
