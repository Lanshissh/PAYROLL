<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\Auth;

$u = Auth::user();
$lockedAgencyId = $lockedAgencyId ?? null;
$agencies = $agencies ?? [];
$employees = $employees ?? [];

// ✅ admin check (works even if stored as Admin / ADMIN)
$isAdmin = false;
if (function_exists('is_role')) {
  $isAdmin = is_role('admin');
} else {
  $isAdmin = (strtolower((string)($u['role'] ?? '')) === 'admin');
}
?>
<style>
  .uid-badge{
    display:inline-flex;
    align-items:center;
    padding:4px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:700;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#1d4ed8;
  }
  .uid-badge.missing{
    border-color:#fed7aa;
    background:#fff7ed;
    color:#c2410c;
  }
  .field-hint{
    margin-top:6px;
    font-size:12px;
    line-height:1.45;
    color:#64748b;
  }
  .field-hint strong{
    color:#0f172a;
  }
  .section-note{
    margin:0 0 14px 0;
    padding:12px 14px;
    border:1px solid #dbeafe;
    background:#f8fbff;
    border-radius:12px;
    color:#334155;
    font-size:13px;
    line-height:1.55;
  }
</style>

<h1>Employees</h1>

<div class="section-note">
  <strong>Biometrics UID Mapping:</strong> The <strong>Biometrics UID</strong> must match the exact UID from the ZKTeco device logs
  (example: <strong>1</strong>, <strong>4</strong>). This is how attendance logs are linked to the correct employee.
</div>

<div class="actions page-top-actions">
  <button class="btn primary" type="button" data-open-modal="empCreateModal">+ Add Employee</button>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th>Employee No</th>
          <th>Name</th>
          <th>Agency</th>
          <th>Position</th>
          <th>Biometrics UID</th>
          <th>Status</th>
          <th style="width:260px">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($employees as $e): ?>
        <?php $bioUid = trim((string)($e['biometrics_uid'] ?? '')); ?>
        <tr>
          <td data-label="Employee No"><?= e($e['employee_no'] ?? ('EMP-'.$e['id'])) ?></td>
          <td data-label="Name"><?= e(trim(($e['first_name'] ?? '').' '.($e['last_name'] ?? ''))) ?></td>
          <td data-label="Agency"><?= e($e['agency_name'] ?? ($e['agency'] ?? '')) ?></td>
          <td data-label="Position"><?= e($e['position'] ?? '') ?></td>
          <td data-label="Biometrics UID">
            <span class="uid-badge <?= $bioUid === '' ? 'missing' : '' ?>">
              <?= e($bioUid !== '' ? $bioUid : 'Not Mapped') ?>
            </span>
          </td>
          <td data-label="Status"><?= e($e['status'] ?? '') ?></td>

          <td data-label="Actions" class="actions row-actions" style="gap:8px; flex-wrap:wrap;">
            <button
              class="btn"
              type="button"
              data-open-modal="empEditModal"
              data-id="<?= e((string)$e['id']) ?>"
              data-agency_id="<?= e((string)($e['agency_id'] ?? '')) ?>"
              data-first_name="<?= e($e['first_name'] ?? '') ?>"
              data-last_name="<?= e($e['last_name'] ?? '') ?>"
              data-position="<?= e($e['position'] ?? '') ?>"
              data-daily_rate="<?= e((string)($e['daily_rate'] ?? '0')) ?>"
              data-hourly_rate="<?= e((string)($e['hourly_rate'] ?? '0')) ?>"
              data-biometrics_uid="<?= e($e['biometrics_uid'] ?? '') ?>"
              data-status="<?= e($e['status'] ?? 'active') ?>"
              data-shift_start="<?= e($e['shift_start'] ?? '08:00') ?>"
              data-shift_end="<?= e($e['shift_end'] ?? '17:00') ?>"
              data-rest_days="<?= e((string)($e['rest_days'] ?? '0')) ?>"
            >Edit</button>

            <?php if ($isAdmin): ?>
              <form method="post" action="<?= e(Response::url('/employees/deactivate')) ?>" data-confirm="Delete this employee?">
                <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                <input type="hidden" name="id" value="<?= e((string)$e['id']) ?>">
                <button class="btn danger" type="submit">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- CREATE MODAL -->
<div class="modal-overlay" id="empCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Employee</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/employees/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Agency</label>
        <select name="agency_id" id="emp_create_agency" <?= $lockedAgencyId ? 'disabled' : '' ?> required>
          <option value="" disabled selected>Select agency…</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ($lockedAgencyId && (int)$lockedAgencyId === (int)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if ($lockedAgencyId): ?>
          <input type="hidden" name="agency_id" value="<?= e((string)$lockedAgencyId) ?>">
        <?php endif; ?>

        <div class="row">
          <div>
            <label>First Name</label>
            <input class="input" name="first_name" required>
          </div>
          <div>
            <label>Last Name</label>
            <input class="input" name="last_name" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Position</label>
            <input class="input" name="position" required>
          </div>
          <div>
            <label>Biometrics UID</label>
            <input class="input" name="biometrics_uid" placeholder="Example: 1 or 4">
            <div class="field-hint">
              Use the exact UID shown by the ZKTeco device logs. This is <strong>not</strong> the Employee No.
            </div>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Daily Rate</label>
            <input class="input" type="number" step="0.01" name="daily_rate" value="0" required>
          </div>
          <div>
            <label>Hourly Rate</label>
            <input class="input" type="number" step="0.01" name="hourly_rate" value="0" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Shift Start</label>
            <input class="input" type="time" name="shift_start" value="08:00">
          </div>
          <div>
            <label>Shift End</label>
            <input class="input" type="time" name="shift_end" value="17:00">
          </div>
        </div>

        <label>Rest Days (0–6)</label>
        <input class="input" type="number" min="0" max="6" name="rest_days" value="0">

        <label>Status</label>
        <select class="input" name="status">
          <option value="active" selected>active</option>
          <option value="inactive">inactive</option>
        </select>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="empEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Employee</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/employees/update')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="emp_edit_id" value="">

        <label>Agency</label>
        <select name="agency_id" id="emp_edit_agency" <?= $lockedAgencyId ? 'disabled' : '' ?> required>
          <option value="" disabled>Select agency…</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>"><?= e($a['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($lockedAgencyId): ?>
          <input type="hidden" name="agency_id" value="<?= e((string)$lockedAgencyId) ?>">
        <?php endif; ?>

        <div class="row">
          <div>
            <label>First Name</label>
            <input class="input" name="first_name" id="emp_edit_first_name" required>
          </div>
          <div>
            <label>Last Name</label>
            <input class="input" name="last_name" id="emp_edit_last_name" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Position</label>
            <input class="input" name="position" id="emp_edit_position" required>
          </div>
          <div>
            <label>Biometrics UID</label>
            <input class="input" name="biometrics_uid" id="emp_edit_biometrics_uid" placeholder="Example: 1 or 4">
            <div class="field-hint">
              This must match the exact ZKTeco UID in Recent Logs, such as <strong>1</strong> or <strong>4</strong>.
            </div>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Daily Rate</label>
            <input class="input" type="number" step="0.01" name="daily_rate" id="emp_edit_daily_rate" required>
          </div>
          <div>
            <label>Hourly Rate</label>
            <input class="input" type="number" step="0.01" name="hourly_rate" id="emp_edit_hourly_rate" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Shift Start</label>
            <input class="input" type="time" name="shift_start" id="emp_edit_shift_start">
          </div>
          <div>
            <label>Shift End</label>
            <input class="input" type="time" name="shift_end" id="emp_edit_shift_end">
          </div>
        </div>

        <label>Rest Days (0–6)</label>
        <input class="input" type="number" min="0" max="6" name="rest_days" id="emp_edit_rest_days">

        <label>Status</label>
        <select class="input" name="status" id="emp_edit_status">
          <option value="active">active</option>
          <option value="inactive">inactive</option>
        </select>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit">Save</button>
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

  document.addEventListener('submit', function(e){
    var form = e.target;
    if(form && form.hasAttribute('data-confirm')){
      var msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if(!confirm(msg)) e.preventDefault();
    }
  });

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'empEditModal'){
        document.getElementById('emp_edit_id').value = openBtn.getAttribute('data-id') || '';
        document.getElementById('emp_edit_first_name').value = openBtn.getAttribute('data-first_name') || '';
        document.getElementById('emp_edit_last_name').value = openBtn.getAttribute('data-last_name') || '';
        document.getElementById('emp_edit_position').value = openBtn.getAttribute('data-position') || '';
        document.getElementById('emp_edit_daily_rate').value = openBtn.getAttribute('data-daily_rate') || '0';
        document.getElementById('emp_edit_hourly_rate').value = openBtn.getAttribute('data-hourly_rate') || '0';
        document.getElementById('emp_edit_biometrics_uid').value = openBtn.getAttribute('data-biometrics_uid') || '';
        document.getElementById('emp_edit_status').value = openBtn.getAttribute('data-status') || 'active';
        document.getElementById('emp_edit_shift_start').value = openBtn.getAttribute('data-shift_start') || '08:00';
        document.getElementById('emp_edit_shift_end').value = openBtn.getAttribute('data-shift_end') || '17:00';
        document.getElementById('emp_edit_rest_days').value = openBtn.getAttribute('data-rest_days') || '0';

        var agencyId = openBtn.getAttribute('data-agency_id') || '';
        var sel = document.getElementById('emp_edit_agency');
        if(sel) sel.value = agencyId;
      }

      openModal(modalId);
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }

    if(e.target.classList.contains('modal-overlay')){
      closeModal(e.target);
      return;
    }
  });

  document.addEventListener('keydown', function(e){
    if(e.key === 'Escape'){
      document.querySelectorAll('.modal-overlay.is-open').forEach(function(overlay){
        closeModal(overlay);
      });
    }
  });
})();
</script>