<?php
use App\Core\CSRF;
use App\Core\Response;

$rateProfiles = isset($rateProfiles) && is_array($rateProfiles) ? $rateProfiles : [];
$rateSettings = (isset($rateSettings) && is_array($rateSettings)) ? $rateSettings : null;

function rate_value(?array $rateSettings, string $field): string {
  if ($rateSettings === null || !array_key_exists($field, $rateSettings) || $rateSettings[$field] === null) {
    return '';
  }
  return (string)$rateSettings[$field];
}
?>
<style>
  .rate-actions-col{
    width:210px;
    text-align:center;
  }

  .rate-actions-cell{
    white-space:nowrap;
  }

  .rate-actions-cell .row-actions{
    justify-content:center;
    gap:6px;
    flex-wrap:nowrap;
  }

  .rate-actions-cell form{
    margin:0;
  }

  .rate-actions-cell .btn{
    width:78px;
    min-width:0;
    min-height:34px;
    padding:0 8px;
    white-space:nowrap;
  }

  @media (max-width: 720px){
    .rate-actions-cell .row-actions{
      flex-wrap:wrap;
      justify-content:flex-start;
    }

    .rate-actions-cell .btn,
    .rate-actions-cell form{
      width:100%;
    }
  }
</style>

<h1>Payroll Rate Multipliers</h1>

<div class="card" style="margin-bottom:14px;">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <h2 style="margin-bottom:8px;">Rate Multipliers</h2>
      <div class="small" style="opacity:.9;">
        Configure multiplier profiles used in payroll computation.
      </div>
    </div>

    <div class="small" style="padding:8px 12px; border-radius:999px; background:#eff6ff; border:1px solid #bfdbfe;">
      Multipliers Only
    </div>
  </div>
</div>

<div class="actions page-top-actions">
  <button class="btn primary" id="tourAddRateBtn" type="button" data-open-modal="rateCreateModal">+ Add Multiplier</button>
</div>

<div class="card">
  <div class="table-wrap" id="tourRatesTable">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:160px;">Name</th>
          <th style="min-width:100px;">Regular</th>
          <th style="min-width:100px;">OT</th>
          <th style="min-width:100px;">Holiday</th>
          <th style="min-width:100px;">Sunday</th>
          <th style="min-width:100px;">ND</th>
          <th class="rate-actions-col" style="text-align:center;">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($rateProfiles)): ?>
        <?php foreach ($rateProfiles as $profile): ?>
          <?php $profile = is_array($profile) ? $profile : []; ?>
          <tr>
            <td data-label="Name"><strong><?= e((string)($profile['name'] ?? '')) ?></strong></td>
            <td data-label="Regular"><?= e((string)($profile['regular'] ?? '')) ?></td>
            <td data-label="OT"><?= e((string)($profile['regular_ot'] ?? '')) ?></td>
            <td data-label="Holiday"><?= e((string)($profile['holiday'] ?? '')) ?></td>
            <td data-label="Sunday"><?= e((string)($profile['sunday'] ?? '')) ?></td>
            <td data-label="ND"><?= e((string)($profile['ot_night_diff'] ?? '')) ?></td>
            <td data-label="Actions" class="rate-actions-cell">
              <div class="actions row-actions">
                <button
                  class="btn tour-edit-btn"
                  type="button"
                  data-open-modal="rateEditModal"
                  data-id="<?= e((string)($profile['id'] ?? '')) ?>"
                  data-name="<?= e((string)($profile['name'] ?? '')) ?>"
                  data-description="<?= e((string)($profile['description'] ?? '')) ?>"
                  data-regular="<?= e((string)($profile['regular'] ?? '')) ?>"
                  data-regular-ot="<?= e((string)($profile['regular_ot'] ?? '')) ?>"
                  data-holiday="<?= e((string)($profile['holiday'] ?? '')) ?>"
                  data-holiday-ot="<?= e((string)($profile['holiday_ot'] ?? '')) ?>"
                  data-special-holiday="<?= e((string)($profile['special_holiday'] ?? '')) ?>"
                  data-special-holiday-ot="<?= e((string)($profile['special_holiday_ot'] ?? '')) ?>"
                  data-sunday="<?= e((string)($profile['sunday'] ?? '')) ?>"
                  data-sunday-ot="<?= e((string)($profile['sunday_ot'] ?? '')) ?>"
                  data-ot-night-diff="<?= e((string)($profile['ot_night_diff'] ?? '')) ?>"
                >Edit</button>

                <form method="post" action="<?= e(Response::url('/rates/delete')) ?>" data-confirm="Delete this multiplier profile?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)($profile['id'] ?? '')) ?>">
                  <button class="btn danger" type="submit">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No multiplier records yet.</div>
            <div class="small" style="opacity:.8;">Create your first payroll rate multiplier.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- CREATE MODAL -->
<div class="modal-overlay" id="rateCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Multiplier</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/rates/save')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" value="">

        <label>Multiplier Name</label>
        <input class="input" name="name" required>

        <label>Description</label>
        <input class="input" name="description">

        <div class="row">
          <div>
            <label>Regular</label>
            <input class="input" type="number" step="0.0001" name="regular" required>
          </div>
          <div>
            <label>Regular OT</label>
            <input class="input" type="number" step="0.0001" name="regular_ot" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Holiday</label>
            <input class="input" type="number" step="0.0001" name="holiday" required>
          </div>
          <div>
            <label>Holiday OT</label>
            <input class="input" type="number" step="0.0001" name="holiday_ot" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Special Holiday</label>
            <input class="input" type="number" step="0.0001" name="special_holiday" required>
          </div>
          <div>
            <label>Special Holiday OT</label>
            <input class="input" type="number" step="0.0001" name="special_holiday_ot" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Sunday</label>
            <input class="input" type="number" step="0.0001" name="sunday" required>
          </div>
          <div>
            <label>Sunday OT</label>
            <input class="input" type="number" step="0.0001" name="sunday_ot" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Night Diff</label>
            <input class="input" type="number" step="0.0001" name="ot_night_diff" required>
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
<div class="modal-overlay" id="rateEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Multiplier</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/rates/save')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="edit_rate_id" value="<?= e(rate_value($rateSettings, 'id')) ?>">

        <label>Multiplier Name</label>
        <input class="input" name="name" id="edit_rate_name" value="<?= e(rate_value($rateSettings, 'name')) ?>" required>

        <label>Description</label>
        <input class="input" name="description" id="edit_rate_description" value="<?= e(rate_value($rateSettings, 'description')) ?>">

        <div class="row">
          <div>
            <label>Regular</label>
            <input class="input" type="number" step="0.0001" name="regular" id="edit_rate_regular" value="<?= e(rate_value($rateSettings, 'regular')) ?>" required>
          </div>
          <div>
            <label>Regular OT</label>
            <input class="input" type="number" step="0.0001" name="regular_ot" id="edit_rate_regular_ot" value="<?= e(rate_value($rateSettings, 'regular_ot')) ?>" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Holiday</label>
            <input class="input" type="number" step="0.0001" name="holiday" id="edit_rate_holiday" value="<?= e(rate_value($rateSettings, 'holiday')) ?>" required>
          </div>
          <div>
            <label>Holiday OT</label>
            <input class="input" type="number" step="0.0001" name="holiday_ot" id="edit_rate_holiday_ot" value="<?= e(rate_value($rateSettings, 'holiday_ot')) ?>" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Special Holiday</label>
            <input class="input" type="number" step="0.0001" name="special_holiday" id="edit_rate_special_holiday" value="<?= e(rate_value($rateSettings, 'special_holiday')) ?>" required>
          </div>
          <div>
            <label>Special Holiday OT</label>
            <input class="input" type="number" step="0.0001" name="special_holiday_ot" id="edit_rate_special_holiday_ot" value="<?= e(rate_value($rateSettings, 'special_holiday_ot')) ?>" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Sunday</label>
            <input class="input" type="number" step="0.0001" name="sunday" id="edit_rate_sunday" value="<?= e(rate_value($rateSettings, 'sunday')) ?>" required>
          </div>
          <div>
            <label>Sunday OT</label>
            <input class="input" type="number" step="0.0001" name="sunday_ot" id="edit_rate_sunday_ot" value="<?= e(rate_value($rateSettings, 'sunday_ot')) ?>" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Night Diff</label>
            <input class="input" type="number" step="0.0001" name="ot_night_diff" id="edit_rate_ot_night_diff" value="<?= e(rate_value($rateSettings, 'ot_night_diff')) ?>" required>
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

      if(modalId === 'rateEditModal'){
        var idEl = document.getElementById('edit_rate_id');
        var nameEl = document.getElementById('edit_rate_name');
        var descriptionEl = document.getElementById('edit_rate_description');
        var regularEl = document.getElementById('edit_rate_regular');
        var regularOtEl = document.getElementById('edit_rate_regular_ot');
        var holidayEl = document.getElementById('edit_rate_holiday');
        var holidayOtEl = document.getElementById('edit_rate_holiday_ot');
        var specialHolidayEl = document.getElementById('edit_rate_special_holiday');
        var specialHolidayOtEl = document.getElementById('edit_rate_special_holiday_ot');
        var sundayEl = document.getElementById('edit_rate_sunday');
        var sundayOtEl = document.getElementById('edit_rate_sunday_ot');
        var otNightDiffEl = document.getElementById('edit_rate_ot_night_diff');

        if(idEl) idEl.value = openBtn.getAttribute('data-id') || '';
        if(nameEl) nameEl.value = openBtn.getAttribute('data-name') || '';
        if(descriptionEl) descriptionEl.value = openBtn.getAttribute('data-description') || '';
        if(regularEl) regularEl.value = openBtn.getAttribute('data-regular') || '';
        if(regularOtEl) regularOtEl.value = openBtn.getAttribute('data-regular-ot') || '';
        if(holidayEl) holidayEl.value = openBtn.getAttribute('data-holiday') || '';
        if(holidayOtEl) holidayOtEl.value = openBtn.getAttribute('data-holiday-ot') || '';
        if(specialHolidayEl) specialHolidayEl.value = openBtn.getAttribute('data-special-holiday') || '';
        if(specialHolidayOtEl) specialHolidayOtEl.value = openBtn.getAttribute('data-special-holiday-ot') || '';
        if(sundayEl) sundayEl.value = openBtn.getAttribute('data-sunday') || '';
        if(sundayOtEl) sundayOtEl.value = openBtn.getAttribute('data-sunday-ot') || '';
        if(otNightDiffEl) otNightDiffEl.value = openBtn.getAttribute('data-ot-night-diff') || '';
      }

      if(modalId === 'rateCreateModal'){
        var createForm = document.querySelector('#rateCreateModal form');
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
