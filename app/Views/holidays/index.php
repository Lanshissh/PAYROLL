<?php
use App\Core\CSRF;
use App\Core\Response;

$holidays = isset($holidays) && is_array($holidays) ? $holidays : [];
$holidayGroups = isset($holidayGroups) && is_array($holidayGroups) ? $holidayGroups : [];
$selectedHolidayGroupId = (int)($selectedHolidayGroupId ?? 0);
$selectedHolidayGroup = null;
foreach ($holidayGroups as $group) {
  if ((int)($group['id'] ?? 0) === $selectedHolidayGroupId) {
    $selectedHolidayGroup = $group;
    break;
  }
}
$selectedHolidayGroupName = (string)($selectedHolidayGroup['name'] ?? 'Holiday 1');

if (!function_exists('holiday_value')) {
  function holiday_value(?array $holiday, string $field, string $default = ''): string {
    if (!is_array($holiday) || !array_key_exists($field, $holiday) || $holiday[$field] === null) {
      return $default;
    }
    return (string)$holiday[$field];
  }
}

if (!function_exists('holiday_type_label')) {
  function holiday_type_label(string $type): string {
    return $type === 'special' ? 'Special' : 'Regular';
  }
}
?>

<style>
  .holiday-actions-col{
    width:220px;
    text-align:center;
  }

  thead .holiday-actions-col{
    text-align:center !important;
  }

  .holiday-actions-cell{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    flex-wrap:nowrap;
  }

  .holiday-actions-cell form{
    margin:0;
  }

  .holiday-top-actions{
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
  }

  .holiday-set-bar{
    display:flex;
    align-items:flex-end;
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
    margin:0 0 14px;
  }

  .holiday-set-picker{
    display:flex;
    align-items:flex-end;
    gap:10px;
    flex-wrap:wrap;
    margin:0;
  }

  @media (max-width: 720px){
    .holiday-actions-cell{
      justify-content:flex-start;
      flex-wrap:wrap;
    }

    .holiday-set-picker,
    .holiday-set-picker .btn{
      width:100%;
    }

    .holiday-set-picker .input{
      width:100%;
    }
  }
</style>

<h1>Holidays</h1>

<div class="card holiday-set-bar">
  <div>
    <h2 style="margin-bottom:6px;"><?= e($selectedHolidayGroupName) ?></h2>
    <div class="small" style="opacity:.8;">Buildings can choose which holiday set they follow.</div>
  </div>

  <form class="holiday-set-picker" method="get" action="<?= e(Response::url('/holidays')) ?>">
    <div>
      <label>Holiday Set</label>
      <select class="input" name="holiday_group_id" onchange="this.form.submit()">
        <?php foreach ($holidayGroups as $group): ?>
          <?php $groupId = (int)($group['id'] ?? 0); ?>
          <option value="<?= e((string)$groupId) ?>" <?= $groupId === $selectedHolidayGroupId ? 'selected' : '' ?>>
            <?= e((string)($group['name'] ?? 'Holiday Set')) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <noscript><button class="btn" type="submit">Open</button></noscript>
    <button class="btn" type="button" data-open-modal="holidayGroupCreateModal">+ Add Set</button>
    <button
      class="btn"
      type="button"
      data-open-modal="holidayGroupEditModal"
      data-id="<?= e((string)$selectedHolidayGroupId) ?>"
      data-name="<?= e($selectedHolidayGroupName) ?>"
    >Edit Set</button>
  </form>
</div>

<div class="actions page-top-actions holiday-top-actions">
  <button class="btn primary" type="button" data-open-modal="holidayCreateModal">+ Add Holiday</button>
</div>

<div class="card">
  <h2 style="margin-bottom:12px;">Active Holidays</h2>
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="width:110px;">Code</th>
          <th style="min-width:180px;">Name</th>
          <th style="width:160px;">Date</th>
          <th style="width:140px;">Type</th>
          <th class="holiday-actions-col" style="text-align:center;">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php if (!empty($holidays)): ?>
        <?php foreach ($holidays as $h): ?>
          <?php
            $h = is_array($h) ? $h : [];
            $holidayType = holiday_value($h, 'type', 'regular');
          ?>
          <tr>
            <td data-label="Code" style="white-space:nowrap;"><?= e(holiday_value($h, 'holiday_code', holiday_value($h, 'id', '-'))) ?></td>
            <td data-label="Name"><strong><?= e(holiday_value($h, 'name', '-')) ?></strong></td>
            <td data-label="Date"><?= e(holiday_value($h, 'holiday_date', '-')) ?></td>
            <td data-label="Type"><?= e(holiday_type_label($holidayType)) ?></td>

            <td data-label="Actions" class="actions row-actions holiday-actions-cell" style="justify-content:center;">
              <button
                class="btn"
                type="button"
                data-open-modal="holidayEditModal"
                data-id="<?= e(holiday_value($h, 'id')) ?>"
                data-holiday-group-id="<?= e(holiday_value($h, 'holiday_group_id', (string)$selectedHolidayGroupId)) ?>"
                data-name="<?= e(holiday_value($h, 'name')) ?>"
                data-date="<?= e(holiday_value($h, 'holiday_date')) ?>"
                data-type="<?= e($holidayType) ?>"
              >Edit</button>

              <form method="post" action="<?= e(Response::url('/holidays/inactive')) ?>" data-confirm="Mark this holiday inactive?">
                <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                <input type="hidden" name="id" value="<?= e(holiday_value($h, 'id')) ?>">
                <input type="hidden" name="holiday_group_id" value="<?= e((string)$selectedHolidayGroupId) ?>">
                <button class="btn danger" type="submit">Inactive</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="5" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No active holidays yet.</div>
            <div class="small" style="opacity:.8;">Add a holiday or load the standard Philippine regular holidays.</div>
          </td>
        </tr>
      <?php endif; ?>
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
        <input type="hidden" name="holiday_group_id" value="<?= e((string)$selectedHolidayGroupId) ?>">

        <label>Holiday Name</label>
        <input class="input" name="name" required>

        <label>Date</label>
        <input class="input" type="date" name="holiday_date" required>

        <label>Type</label>
        <select class="input" name="type" required>
          <option value="regular" selected>Regular</option>
          <option value="special">Special</option>
        </select>
      </div>

      <div class="modal-actions">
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
        <input type="hidden" name="holiday_group_id" id="holiday_edit_group_id" value="<?= e((string)$selectedHolidayGroupId) ?>">

        <label>Holiday Name</label>
        <input class="input" name="name" id="holiday_edit_name" required>

        <label>Date</label>
        <input class="input" type="date" name="holiday_date" id="holiday_edit_date" required>

        <label>Type</label>
        <select class="input" name="type" id="holiday_edit_type" required>
          <option value="regular">Regular</option>
          <option value="special">Special</option>
        </select>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Update</button>
      </div>
    </form>
  </div>
</div>

<!-- HOLIDAY SET CREATE MODAL -->
<div class="modal-overlay" id="holidayGroupCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Holiday Set</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/holidays/groups/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Set Name</label>
        <input class="input" name="name" placeholder="Holiday 2" required>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- HOLIDAY SET EDIT MODAL -->
<div class="modal-overlay" id="holidayGroupEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Holiday Set</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/holidays/groups/update')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="holiday_group_edit_id">

        <label>Set Name</label>
        <input class="input" name="name" id="holiday_group_edit_name" required>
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

      if(modalId === 'holidayEditModal'){
        var idEl = document.getElementById('holiday_edit_id');
        var groupEl = document.getElementById('holiday_edit_group_id');
        var nameEl = document.getElementById('holiday_edit_name');
        var dateEl = document.getElementById('holiday_edit_date');
        var typeEl = document.getElementById('holiday_edit_type');

        if(idEl) idEl.value = openBtn.getAttribute('data-id') || '';
        if(groupEl) groupEl.value = openBtn.getAttribute('data-holiday-group-id') || '<?= e((string)$selectedHolidayGroupId) ?>';
        if(nameEl) nameEl.value = openBtn.getAttribute('data-name') || '';
        if(dateEl) dateEl.value = openBtn.getAttribute('data-date') || '';
        if(typeEl) typeEl.value = openBtn.getAttribute('data-type') || 'regular';
      }

      if(modalId === 'holidayGroupEditModal'){
        var groupIdEl = document.getElementById('holiday_group_edit_id');
        var groupNameEl = document.getElementById('holiday_group_edit_name');

        if(groupIdEl) groupIdEl.value = openBtn.getAttribute('data-id') || '';
        if(groupNameEl) groupNameEl.value = openBtn.getAttribute('data-name') || '';
      }

      if(modalId === 'holidayCreateModal'){
        var createForm = document.querySelector('#holidayCreateModal form');
        if(createForm) {
          createForm.reset();
          var createType = createForm.querySelector('select[name="type"]');
          if(createType) createType.value = 'regular';
        }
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
