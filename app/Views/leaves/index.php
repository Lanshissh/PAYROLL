<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\Auth;

$u = Auth::user();

$employees = $employees ?? [];
$leaves = $leaves ?? [];
$lockedAgencyId = $lockedAgencyId ?? null;
$agencies = $agencies ?? [];
?>
<h1>Leaves</h1>

<div class="actions page-top-actions">
  <button class="btn primary" type="button" data-open-modal="leaveCreateModal">+ Add Leave</button>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="width:80px;">ID</th>
          <th>Employee</th>
          <th style="width:140px;">Type</th>
          <th style="width:140px;">From</th>
          <th style="width:140px;">To</th>
          <th style="width:130px;">Status</th>
          <th style="width:240px;">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($leaves as $l): ?>
        <tr>
          <td data-label="ID"><?= e((string)$l['id']) ?></td>
          <td data-label="Employee"><?= e($l['employee_name'] ?? $l['employee'] ?? '') ?></td>
          <td data-label="Type"><?= e($l['type'] ?? '') ?></td>
          <td data-label="From"><?= e($l['date_from'] ?? '') ?></td>
          <td data-label="To"><?= e($l['date_to'] ?? '') ?></td>
          <td data-label="Status">
            <?php $st = strtolower((string)($l['status'] ?? '')); ?>
            <?php if ($st === 'approved'): ?>
              <span class="badge ok">approved</span>
            <?php elseif ($st === 'rejected'): ?>
              <span class="badge danger">rejected</span>
            <?php else: ?>
              <span class="badge"><?= e($l['status'] ?? '') ?></span>
            <?php endif; ?>
          </td>

          <td data-label="Actions" class="actions row-actions">
            <button
              class="btn"
              type="button"
              data-open-modal="leaveEditModal"
              data-id="<?= e((string)$l['id']) ?>"
              data-employee_id="<?= e((string)($l['employee_id'] ?? '')) ?>"
              data-type="<?= e($l['type'] ?? '') ?>"
              data-date_from="<?= e($l['date_from'] ?? '') ?>"
              data-date_to="<?= e($l['date_to'] ?? '') ?>"
              data-status="<?= e($l['status'] ?? '') ?>"
              data-notes="<?= e($l['notes'] ?? '') ?>"
            >Edit</button>

            <form method="post" action="<?= e(Response::url('/leaves/delete')) ?>" data-confirm="Delete this leave record?">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$l['id']) ?>">
              <button class="btn danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- CREATE MODAL -->
<div class="modal-overlay" id="leaveCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Leave</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/leaves/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Employee</label>
        <select name="employee_id" required>
          <option value="" disabled selected>Select employee…</option>
          <?php foreach ($employees as $emp): ?>
            <option value="<?= e((string)$emp['id']) ?>">
              <?= e($emp['name'] ?? trim(($emp['first_name'] ?? '').' '.($emp['last_name'] ?? ''))) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label>Type</label>
        <select name="type" required>
          <option value="Sick Leave">Sick Leave</option>
          <option value="Vacation Leave">Vacation Leave</option>
          <option value="Emergency Leave">Emergency Leave</option>
          <option value="Maternity Leave">Maternity Leave</option>
          <option value="Paternity Leave">Paternity Leave</option>
          <option value="Others">Others</option>
        </select>

        <div class="row">
          <div>
            <label>From</label>
            <input class="input" type="date" name="date_from" required>
          </div>
          <div>
            <label>To</label>
            <input class="input" type="date" name="date_to" required>
          </div>
        </div>

        <label>Status</label>
        <select name="status" class="input" required>
          <option value="pending" selected>pending</option>
          <option value="approved">approved</option>
          <option value="rejected">rejected</option>
        </select>

        <label>Notes</label>
        <textarea class="input" name="notes" rows="3" placeholder="Optional"></textarea>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="leaveEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Leave</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/leaves/update')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="leave_edit_id">

        <label>Employee</label>
        <select name="employee_id" id="leave_edit_employee_id" required>
          <option value="" disabled>Select employee…</option>
          <?php foreach ($employees as $emp): ?>
            <option value="<?= e((string)$emp['id']) ?>">
              <?= e($emp['name'] ?? trim(($emp['first_name'] ?? '').' '.($emp['last_name'] ?? ''))) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label>Type</label>
        <select name="type" id="leave_edit_type" required>
          <option value="Sick Leave">Sick Leave</option>
          <option value="Vacation Leave">Vacation Leave</option>
          <option value="Emergency Leave">Emergency Leave</option>
          <option value="Maternity Leave">Maternity Leave</option>
          <option value="Paternity Leave">Paternity Leave</option>
          <option value="Others">Others</option>
        </select>

        <div class="row">
          <div>
            <label>From</label>
            <input class="input" type="date" name="date_from" id="leave_edit_date_from" required>
          </div>
          <div>
            <label>To</label>
            <input class="input" type="date" name="date_to" id="leave_edit_date_to" required>
          </div>
        </div>

        <label>Status</label>
        <select name="status" class="input" id="leave_edit_status" required>
          <option value="pending">pending</option>
          <option value="approved">approved</option>
          <option value="rejected">rejected</option>
        </select>

        <label>Notes</label>
        <textarea class="input" name="notes" id="leave_edit_notes" rows="3" placeholder="Optional"></textarea>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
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

      if(modalId === 'leaveEditModal'){
        document.getElementById('leave_edit_id').value = openBtn.getAttribute('data-id') || '';
        document.getElementById('leave_edit_employee_id').value = openBtn.getAttribute('data-employee_id') || '';
        document.getElementById('leave_edit_type').value = openBtn.getAttribute('data-type') || 'Sick Leave';
        document.getElementById('leave_edit_date_from').value = openBtn.getAttribute('data-date_from') || '';
        document.getElementById('leave_edit_date_to').value = openBtn.getAttribute('data-date_to') || '';
        document.getElementById('leave_edit_status').value = openBtn.getAttribute('data-status') || 'pending';
        document.getElementById('leave_edit_notes').value = openBtn.getAttribute('data-notes') || '';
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