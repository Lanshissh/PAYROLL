<?php
use App\Core\CSRF;
use App\Core\Response;

$holidays = $holidays ?? [];
?>
<h1>Holidays</h1>

<div class="actions page-top-actions">
  <button class="btn primary" type="button" data-open-modal="holidayCreateModal">+ Add Holiday</button>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="width:90px;">ID</th>
          <th style="min-width:180px;">Name</th>
          <th style="width:160px;">Date</th>
          <th style="width:160px;">Type</th>
          <th style="width:220px;">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($holidays as $h): ?>
        <tr>
          <td data-label="ID" style="white-space:nowrap; min-width:94px;"><?= e((string)($h['holiday_code'] ?? $h['id'])) ?></td>
          <td data-label="Name"><?= e($h['name'] ?? '') ?></td>
          <td data-label="Date"><?= e($h['holiday_date'] ?? '') ?></td>
          <td data-label="Type"><?= e($h['type'] ?? '') ?></td>

          <td data-label="Actions" class="actions row-actions">
            <button
              class="btn"
              type="button"
              data-open-modal="holidayEditModal"
              data-id="<?= e((string)$h['id']) ?>"
              data-name="<?= e($h['name'] ?? '') ?>"
              data-date="<?= e($h['holiday_date'] ?? '') ?>"
              data-type="<?= e($h['type'] ?? '') ?>"
            >Edit</button>

            <form method="post" action="<?= e(Response::url('/holidays/delete')) ?>" data-confirm="Delete this holiday?">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$h['id']) ?>">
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
<div class="modal-overlay" id="holidayCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Holiday</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/holidays/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Holiday Name</label>
        <input class="input" name="name" required>

        <label>Date</label>
        <input class="input" type="date" name="holiday_date" required>

        <label>Type</label>
        <select class="input" name="type" required>
          <option value="regular" selected>regular</option>
          <option value="special">special</option>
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
<div class="modal-overlay" id="holidayEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Holiday</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/holidays/update')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="holiday_edit_id">

        <label>Holiday Name</label>
        <input class="input" name="name" id="holiday_edit_name" required>

        <label>Date</label>
        <input class="input" type="date" name="holiday_date" id="holiday_edit_date" required>

        <label>Type</label>
        <select class="input" name="type" id="holiday_edit_type" required>
          <option value="regular">regular</option>
          <option value="special">special</option>
        </select>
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

      if(modalId === 'holidayEditModal'){
        document.getElementById('holiday_edit_id').value = openBtn.getAttribute('data-id') || '';
        document.getElementById('holiday_edit_name').value = openBtn.getAttribute('data-name') || '';
        document.getElementById('holiday_edit_date').value = openBtn.getAttribute('data-date') || '';
        document.getElementById('holiday_edit_type').value = openBtn.getAttribute('data-type') || 'regular';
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
