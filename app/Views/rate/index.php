<?php
use App\Core\CSRF;
use App\Core\Response;

$rateProfiles = isset($rateProfiles) && is_array($rateProfiles) ? $rateProfiles : [];
$rateRequests = isset($rateRequests) && is_array($rateRequests) ? $rateRequests : [];
$rateSettings = (isset($rateSettings) && is_array($rateSettings)) ? $rateSettings : null;
$canInputRates = function_exists('is_role') && is_role('finance', 'finance_supervisor');
$canApproveRates = function_exists('is_role') && is_role('finance_supervisor');

if (!function_exists('rate_value')) {
  function rate_value(?array $rateSettings, string $field): string {
    if ($rateSettings === null || !array_key_exists($field, $rateSettings) || $rateSettings[$field] === null) {
      return '';
    }
    return (string)$rateSettings[$field];
  }
}

if (!function_exists('rate_request_action_label')) {
  function rate_request_action_label(string $action): string {
    return match ($action) {
      'create' => 'New Profile',
      'update' => 'Update',
      'delete', 'inactive' => 'Inactive',
      default => ucwords(str_replace('_', ' ', $action)),
    };
  }
}

if (!function_exists('rate_status_label')) {
  function rate_status_label(string $status): string {
    return ucwords(str_replace(['_', '-'], ' ', $status !== '' ? $status : 'pending'));
  }
}
?>
<style>
  .rate-actions-col{
    width:240px;
    text-align:center;
  }

  .rate-actions-cell{
    white-space:nowrap;
  }

  .rate-actions-cell .row-actions{
    justify-content:center;
    gap:6px;
    flex-wrap:wrap;
  }

  .rate-actions-cell form{
    margin:0;
  }

  .rate-actions-cell .btn{
    min-width:78px;
    min-height:34px;
    padding:0 8px;
    white-space:nowrap;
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

  .rate-help-fab{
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

  .rate-help-fab:hover,
  .rate-help-fab:focus-visible{
    transform:translateY(-2px);
    box-shadow:0 22px 42px rgba(37,99,235,.34);
    background:#1d4ed8;
    outline:none;
  }

  .rate-guide-modal .modal{
    max-width:980px;
    border-radius:20px;
  }

  .rate-guide-modal .modal-header{
    align-items:flex-start;
  }

  .rate-guide-modal .modal-title{
    font-size:22px;
    font-weight:900;
  }

  .rate-guide-section{
    display:grid;
    gap:12px;
  }

  .rate-guide-chip{
    padding:8px 12px;
    border-radius:999px;
    background:#eff6ff;
    border:1px solid #bfdbfe;
  }

  .rate-guide-modal .approval-workflow{
    margin-bottom:0;
  }

  html[data-theme="dark"] .rate-guide-chip,
  html[data-theme="dark"] .approval-step{
    background:#141b26 !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .rate-guide-section + .rate-guide-section{
    border-color:#2b3546 !important;
  }

  @media (max-width: 720px){
    .approval-workflow{
      grid-template-columns:1fr;
    }

    .rate-help-fab{
      right:18px;
      bottom:18px;
    }

    .rate-actions-cell .row-actions{
      justify-content:flex-start;
    }

    .rate-actions-cell .btn,
    .rate-actions-cell form{
      width:100%;
    }
  }
</style>

<h1>Payroll Rate Multipliers</h1>

<button class="rate-help-fab" type="button" data-open-modal="rateGuideModal" aria-label="Show rate multiplier guide" title="Rate multiplier guide">?</button>

<div class="modal-overlay rate-guide-modal" id="rateGuideModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title">Rate Multipliers</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Finance submits multiplier changes. BU Head approval applies them to payroll.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close rate multiplier guide">&times;</button>
    </div>

    <div class="modal-body">
      <div class="rate-guide-section">
        <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
          <div>
            <h2 style="margin-bottom:8px;">Rate Multipliers</h2>
            <div class="small" style="opacity:.9;">
              Finance submits multiplier changes. BU Head approval applies them to payroll.
            </div>
          </div>

          <div class="small rate-guide-chip">
            Finance Input + BU Head Approval
          </div>
        </div>

        <div class="approval-workflow" aria-label="Multiplier approval workflow">
          <div class="approval-step">
            <strong>1. Finance Input</strong>
            <span class="small">Create, update, or inactive request.</span>
          </div>
          <div class="approval-step">
            <strong>2. BU Head Review</strong>
            <span class="small">Approve or reject pending request.</span>
          </div>
          <div class="approval-step">
            <strong>3. Active Rate</strong>
            <span class="small">Approved multiplier is applied to payroll.</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($canInputRates): ?>
  <div class="actions page-top-actions">
    <button class="btn primary" id="tourAddRateBtn" type="button" data-open-modal="rateCreateModal">+ Add Multiplier</button>
  </div>
<?php endif; ?>

<div class="card">
  <h2 style="margin-bottom:12px;">Active Multipliers</h2>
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
          <th style="min-width:110px;">Status</th>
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
            <td data-label="Status"><span class="status-badge status-approved">Active</span></td>
            <td data-label="Actions" class="rate-actions-cell">
              <?php if ($canInputRates): ?>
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

                  <form method="post" action="<?= e(Response::url('/rates/inactive')) ?>" data-confirm="Submit inactive request for BU Head approval?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)($profile['id'] ?? '')) ?>">
                    <button class="btn danger" type="submit">Inactive</button>
                  </form>
                </div>
              <?php else: ?>
                <span class="small">View only</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="8" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No multiplier records yet.</div>
            <div class="small" style="opacity:.8;">Finance can submit the first payroll rate multiplier.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card" style="margin-top:14px;">
  <h2 style="margin-bottom:12px;">Multiplier Approval Requests</h2>
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:120px;">Action</th>
          <th style="min-width:160px;">Name</th>
          <th style="min-width:90px;">Regular</th>
          <th style="min-width:90px;">OT</th>
          <th style="min-width:90px;">Holiday</th>
          <th style="min-width:90px;">Sunday</th>
          <th style="min-width:90px;">ND</th>
          <th style="min-width:160px;">Submitted</th>
          <th style="min-width:110px;">Status</th>
          <th class="rate-actions-col" style="text-align:center;">Review</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($rateRequests)): ?>
        <?php foreach ($rateRequests as $request): ?>
          <?php
            $request = is_array($request) ? $request : [];
            $status = strtolower((string)($request['status'] ?? 'pending'));
          ?>
          <tr>
            <td data-label="Action"><?= e(rate_request_action_label((string)($request['action'] ?? ''))) ?></td>
            <td data-label="Name"><strong><?= e((string)($request['name'] ?? '')) ?></strong></td>
            <td data-label="Regular"><?= e((string)($request['regular'] ?? '')) ?></td>
            <td data-label="OT"><?= e((string)($request['regular_ot'] ?? '')) ?></td>
            <td data-label="Holiday"><?= e((string)($request['holiday'] ?? '')) ?></td>
            <td data-label="Sunday"><?= e((string)($request['sunday'] ?? '')) ?></td>
            <td data-label="ND"><?= e((string)($request['ot_night_diff'] ?? '')) ?></td>
            <td data-label="Submitted">
              <?= e((string)($request['submitted_by_name'] ?? 'Finance')) ?><br>
              <span class="small"><?= e((string)($request['submitted_at'] ?? '')) ?></span>
            </td>
            <td data-label="Status">
              <span class="status-badge status-<?= e($status) ?>"><?= e(rate_status_label($status)) ?></span>
            </td>
            <td data-label="Review" class="rate-actions-cell">
              <?php if ($status === 'pending' && $canApproveRates): ?>
                <div class="actions row-actions">
                  <form method="post" action="<?= e(Response::url('/rates/approve')) ?>" data-confirm="Approve this multiplier change?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)($request['id'] ?? '')) ?>">
                    <button class="btn primary" type="submit">Approve</button>
                  </form>
                  <form method="post" action="<?= e(Response::url('/rates/reject')) ?>" data-confirm="Reject this multiplier change?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)($request['id'] ?? '')) ?>">
                    <button class="btn danger" type="submit">Reject</button>
                  </form>
                </div>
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
          <td colspan="10" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No approval requests.</div>
            <div class="small" style="opacity:.8;">Finance submissions will appear here for Finance Supervisor review.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($canInputRates): ?>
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
          <button class="btn primary" type="submit">Submit for Approval</button>
        </div>
      </form>
    </div>
  </div>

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
          <button class="btn primary" type="submit">Submit for Approval</button>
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
