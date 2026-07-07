<?php
use App\Core\CSRF;
use App\Core\Response;

$profiles = isset($profiles) && is_array($profiles) ? $profiles : [];
$multiplierProfiles = isset($multiplierProfiles) && is_array($multiplierProfiles) ? $multiplierProfiles : [];
$positionRequests = isset($positionRequests) && is_array($positionRequests) ? $positionRequests : [];
$positionRecord = (isset($position) && is_array($position)) ? $position : null;
$canInputPositions = function_exists('is_role') && is_role('finance');
$canApprovePositions = function_exists('is_role') && is_role('finance_supervisor');

if (!function_exists('position_value')) {
  function position_value(?array $positionRecord, string $field): string {
    if ($positionRecord === null || !array_key_exists($field, $positionRecord) || $positionRecord[$field] === null) {
      return '';
    }
    return (string)$positionRecord[$field];
  }
}

if (!function_exists('position_request_action_label')) {
  function position_request_action_label(string $action): string {
    return match ($action) {
      'create' => 'New Position',
      'update' => 'Update',
      'delete', 'inactive' => 'Inactive',
      default => ucwords(str_replace('_', ' ', $action)),
    };
  }
}

if (!function_exists('position_status_label')) {
  function position_status_label(string $status): string {
    return ucwords(str_replace(['_', '-'], ' ', $status !== '' ? $status : 'pending'));
  }
}
?>

<style>
  @media (min-width: 701px){
    .position-actions-col{
      width:190px !important;
      text-align:center;
    }

    .position-actions-cell{
      width:190px;
      text-align:center;
      vertical-align:middle;
      white-space:nowrap;
    }

    .position-actions-cell > .btn,
    .position-actions-cell > form{
      display:inline-flex;
      vertical-align:middle;
    }

    .position-actions-cell > .btn{
      margin-right:6px;
    }

    .position-actions-cell > form{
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
</style>

<?php if ($canInputPositions): ?>
  <div class="actions page-top-actions">
    <button class="btn primary" id="tourAddPositionBtn" type="button" data-open-modal="positionCreateModal">+ Add Position / Designation</button>
  </div>
<?php endif; ?>

<div class="card">
  <div class="table-wrap" id="tourPositionsTable">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:160px;">Position</th>
          <th style="min-width:180px;">Description</th>
          <th style="min-width:140px;">Multiplier</th>
          <th style="min-width:140px;">Monthly Salary</th>
          <th style="min-width:130px;">Monthly Days</th>
          <th style="min-width:120px;">Daily Rate</th>
          <th style="min-width:120px;">Hourly Rate</th>
          <th class="position-actions-col" style="text-align:center;">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php if (!empty($profiles)): ?>
        <?php foreach ($profiles as $profile): ?>
          <?php $profile = is_array($profile) ? $profile : []; ?>
          <tr>
            <td data-label="Position"><strong><?= e((string)($profile['position_name'] ?? '')) ?></strong></td>
            <td data-label="Description"><?= e((string)($profile['rates_description'] ?? '')) ?></td>
            <td data-label="Multiplier"><?= e((string)($profile['multiplier_name'] ?? '')) ?></td>
            <td data-label="Monthly Salary"><?= e(number_format((float)($profile['monthly_salary'] ?? 0), 2)) ?></td>
            <td data-label="Monthly Days"><?= e(number_format((float)($profile['monthly_no_of_days'] ?? 0), 2)) ?></td>
            <td data-label="Daily Rate"><?= e(number_format((float)($profile['daily_rate'] ?? 0), 2)) ?></td>
            <td data-label="Hourly Rate"><?= e(number_format((float)($profile['hourly_rate'] ?? 0), 2)) ?></td>
            <td data-label="Actions" class="actions row-actions position-actions-cell" style="justify-content:center;">
              <?php if ($canInputPositions): ?>
                <button
                  class="btn tour-edit-btn"
                  type="button"
                  data-open-modal="positionEditModal"
                  data-id="<?= e((string)($profile['id'] ?? '')) ?>"
                  data-position-name="<?= e((string)($profile['position_name'] ?? '')) ?>"
                  data-rates-description="<?= e((string)($profile['rates_description'] ?? '')) ?>"
                  data-multiplier-profile-id="<?= e((string)($profile['multiplier_profile_id'] ?? '')) ?>"
                  data-monthly-salary="<?= e((string)($profile['monthly_salary'] ?? '')) ?>"
                  data-monthly-no-of-days="<?= e((string)($profile['monthly_no_of_days'] ?? '')) ?>"
                  data-daily-rate="<?= e((string)($profile['daily_rate'] ?? '')) ?>"
                  data-hourly-rate="<?= e((string)($profile['hourly_rate'] ?? '')) ?>"
                >Edit</button>

                <form method="post" action="<?= e(Response::url('/position/inactive')) ?>" data-confirm="Submit inactive request for Finance Supervisor approval?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)($profile['id'] ?? '')) ?>">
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
          <td colspan="8" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No positions yet.</div>
            <div class="small" style="opacity:.8;">Create your first position / designation.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card" style="margin-top:14px;">
  <h2 style="margin-bottom:12px;">Position Approval Requests</h2>
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:120px;">Action</th>
          <th style="min-width:170px;">Position</th>
          <th style="min-width:140px;">Multiplier</th>
          <th style="min-width:140px;">Monthly Salary</th>
          <th style="min-width:120px;">Daily Rate</th>
          <th style="min-width:160px;">Submitted</th>
          <th style="min-width:110px;">Status</th>
          <th class="position-actions-col" style="text-align:center;">Review</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($positionRequests)): ?>
        <?php foreach ($positionRequests as $request): ?>
          <?php
            $request = is_array($request) ? $request : [];
            $status = strtolower((string)($request['status'] ?? 'pending'));
          ?>
          <tr>
            <td data-label="Action"><?= e(position_request_action_label((string)($request['action'] ?? ''))) ?></td>
            <td data-label="Position"><strong><?= e((string)($request['position_name'] ?? '')) ?></strong></td>
            <td data-label="Multiplier"><?= e((string)($request['multiplier_name'] ?? '-')) ?></td>
            <td data-label="Monthly Salary"><?= e(number_format((float)($request['monthly_salary'] ?? 0), 2)) ?></td>
            <td data-label="Daily Rate"><?= e(number_format((float)($request['daily_rate'] ?? 0), 2)) ?></td>
            <td data-label="Submitted">
              <?= e((string)($request['submitted_by_name'] ?? 'Finance')) ?><br>
              <span class="small"><?= e((string)($request['submitted_at'] ?? '')) ?></span>
            </td>
            <td data-label="Status">
              <span class="status-badge status-<?= e($status) ?>"><?= e(position_status_label($status)) ?></span>
            </td>
            <td data-label="Review" class="actions row-actions position-actions-cell" style="justify-content:center;">
              <?php if ($status === 'pending' && $canApprovePositions): ?>
                <form method="post" action="<?= e(Response::url('/position/approve')) ?>" data-confirm="Approve this position change?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)($request['id'] ?? '')) ?>">
                  <button class="btn primary" type="submit">Approve</button>
                </form>
                <form method="post" action="<?= e(Response::url('/position/reject')) ?>" data-confirm="Reject this position change?">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)($request['id'] ?? '')) ?>">
                  <button class="btn danger" type="submit">Reject</button>
                </form>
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
          <td colspan="8" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No approval requests.</div>
            <div class="small" style="opacity:.8;">Finance submissions will appear here for Finance Supervisor review.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($canInputPositions): ?>
<!-- CREATE MODAL -->
<div class="modal-overlay" id="positionCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Position / Designation</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/position/save')) ?>" id="positionCreateForm">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" value="">

        <label>Position / Designation</label>
        <input class="input" name="position_name" required>

        <label>Rates Description</label>
        <input class="input" name="rates_description">

        <label>Multiplier Profile</label>
        <select class="input" name="multiplier_profile_id" required>
          <option value="">-- Select Multiplier Profile --</option>
          <?php foreach ($multiplierProfiles as $multiplier): ?>
            <?php $multiplier = is_array($multiplier) ? $multiplier : []; ?>
            <option value="<?= e((string)($multiplier['id'] ?? '')) ?>">
              <?= e((string)($multiplier['name'] ?? '')) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <div class="row">
          <div>
            <label>Monthly Salary</label>
            <input class="input" type="number" step="0.01" min="0" name="monthly_salary" id="create_monthly_salary" required>
          </div>
          <div>
            <label>Monthly No. of Days</label>
            <input class="input" type="number" step="0.01" min="1" name="monthly_no_of_days" id="create_monthly_no_of_days" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Daily Rate</label>
            <input class="input" type="number" step="0.01" min="0" name="daily_rate" id="create_daily_rate" readonly>
          </div>
          <div>
            <label>Hourly Rate</label>
            <input class="input" type="number" step="0.01" min="0" name="hourly_rate" id="create_hourly_rate" readonly>
          </div>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Submit for Approval</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="positionEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Position / Designation</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/position/save')) ?>" id="positionEditForm">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="edit_position_id" value="<?= e(position_value($positionRecord, 'id')) ?>">

        <label>Position / Designation</label>
        <input class="input" name="position_name" id="edit_position_name" value="<?= e(position_value($positionRecord, 'position_name')) ?>" required>

        <label>Rates Description</label>
        <input class="input" name="rates_description" id="edit_rates_description" value="<?= e(position_value($positionRecord, 'rates_description')) ?>">

        <label>Multiplier Profile</label>
        <select class="input" name="multiplier_profile_id" id="edit_multiplier_profile_id" required>
          <option value="">-- Select Multiplier Profile --</option>
          <?php foreach ($multiplierProfiles as $multiplier): ?>
            <?php $multiplier = is_array($multiplier) ? $multiplier : []; ?>
            <option
              value="<?= e((string)($multiplier['id'] ?? '')) ?>"
              <?= (string)position_value($positionRecord, 'multiplier_profile_id') === (string)($multiplier['id'] ?? '') ? 'selected' : '' ?>
            >
              <?= e((string)($multiplier['name'] ?? '')) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <div class="row">
          <div>
            <label>Monthly Salary</label>
            <input class="input" type="number" step="0.01" min="0" name="monthly_salary" id="edit_monthly_salary" value="<?= e(position_value($positionRecord, 'monthly_salary')) ?>" required>
          </div>
          <div>
            <label>Monthly No. of Days</label>
            <input class="input" type="number" step="0.01" min="1" name="monthly_no_of_days" id="edit_monthly_no_of_days" value="<?= e(position_value($positionRecord, 'monthly_no_of_days')) ?>" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Daily Rate</label>
            <input class="input" type="number" step="0.01" min="0" name="daily_rate" id="edit_daily_rate" value="<?= e(position_value($positionRecord, 'daily_rate')) ?>" readonly>
          </div>
          <div>
            <label>Hourly Rate</label>
            <input class="input" type="number" step="0.01" min="0" name="hourly_rate" id="edit_hourly_rate" value="<?= e(position_value($positionRecord, 'hourly_rate')) ?>" readonly>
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

  function bindRateComputation(prefix){
    var monthlySalary = document.getElementById(prefix + '_monthly_salary');
    var monthlyDays = document.getElementById(prefix + '_monthly_no_of_days');
    var dailyRate = document.getElementById(prefix + '_daily_rate');
    var hourlyRate = document.getElementById(prefix + '_hourly_rate');

    function computeRates() {
      if(!monthlySalary || !monthlyDays || !dailyRate || !hourlyRate) return;

      var salary = parseFloat(monthlySalary.value || '0');
      var days = parseFloat(monthlyDays.value || '0');

      var daily = 0;
      var hourly = 0;

      if (salary > 0 && days > 0) {
        daily = salary / days;
        hourly = daily / 8;
      }

      dailyRate.value = daily.toFixed(2);
      hourlyRate.value = hourly.toFixed(2);
    }

    if (monthlySalary && monthlyDays) {
      monthlySalary.addEventListener('input', computeRates);
      monthlyDays.addEventListener('input', computeRates);
      computeRates();
    }

    return computeRates;
  }

  var computeCreateRates = bindRateComputation('create');
  var computeEditRates = bindRateComputation('edit');

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'positionEditModal'){
        var idEl = document.getElementById('edit_position_id');
        var positionNameEl = document.getElementById('edit_position_name');
        var ratesDescriptionEl = document.getElementById('edit_rates_description');
        var multiplierEl = document.getElementById('edit_multiplier_profile_id');
        var monthlySalaryEl = document.getElementById('edit_monthly_salary');
        var monthlyDaysEl = document.getElementById('edit_monthly_no_of_days');
        var dailyRateEl = document.getElementById('edit_daily_rate');
        var hourlyRateEl = document.getElementById('edit_hourly_rate');

        if(idEl) idEl.value = openBtn.getAttribute('data-id') || '';
        if(positionNameEl) positionNameEl.value = openBtn.getAttribute('data-position-name') || '';
        if(ratesDescriptionEl) ratesDescriptionEl.value = openBtn.getAttribute('data-rates-description') || '';
        if(multiplierEl) multiplierEl.value = openBtn.getAttribute('data-multiplier-profile-id') || '';
        if(monthlySalaryEl) monthlySalaryEl.value = openBtn.getAttribute('data-monthly-salary') || '';
        if(monthlyDaysEl) monthlyDaysEl.value = openBtn.getAttribute('data-monthly-no-of-days') || '';
        if(dailyRateEl) dailyRateEl.value = openBtn.getAttribute('data-daily-rate') || '0.00';
        if(hourlyRateEl) hourlyRateEl.value = openBtn.getAttribute('data-hourly-rate') || '0.00';

        if(typeof computeEditRates === 'function') computeEditRates();
      }

      if(modalId === 'positionCreateModal'){
        var createForm = document.getElementById('positionCreateForm');
        if(createForm) createForm.reset();
        if(typeof computeCreateRates === 'function') computeCreateRates();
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
