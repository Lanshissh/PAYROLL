<?php
use App\Core\CSRF;
use App\Core\Response;

$agencies  = $agencies ?? [];
$buildings = $buildings ?? [];
$users     = $users ?? [];

$pageTitle = 'System Users';
?>

<style>
  .users-page .modal-overlay{
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 24px;
    z-index: 9999;
  }

  .users-page .modal-overlay.open{
    display: flex;
  }

  .users-page .modal{
    width: 100%;
    max-width: 720px;
    background: #ffffff;
    border-radius: 18px;
    border: 1px solid rgba(15, 23, 42, 0.08);
    box-shadow: 0 24px 80px rgba(15, 23, 42, 0.18);
    overflow: hidden;
  }

  .users-page .modal-header{
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 20px 24px 16px;
    border-bottom: 1px solid #e5e7eb;
  }

  .users-page .modal-title{
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    line-height: 1.2;
    color: #0f172a;
  }

  .users-page .modal-close{
    border: 0;
    background: transparent;
    color: #334155;
    font-size: 16px;
    cursor: pointer;
    padding: 6px 8px;
    border-radius: 8px;
  }

  .users-page .modal-close:hover{
    background: #f1f5f9;
  }

  .users-page .modal-body{
    padding: 22px 24px 24px;
  }

  .users-page .form-grid{
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px 20px;
  }

  .users-page .form-group{
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
  }

  .users-page .form-group.full{
    grid-column: 1 / -1;
  }

  .users-page .form-label{
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    color: #64748b;
  }

  .users-page .form-input,
  .users-page .form-select{
    width: 100%;
    min-height: 46px;
    padding: 11px 14px;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    background: #fff;
    color: #0f172a;
    font-size: 15px;
    outline: none;
    box-sizing: border-box;
  }

  .users-page .form-input:focus,
  .users-page .form-select:focus{
    border-color: #1d4ed8;
    box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.12);
  }

  .users-page .form-select[multiple]{
    min-height: 140px;
    padding: 10px;
  }

  .users-page .form-help{
    margin: 0;
    font-size: 12px;
    line-height: 1.5;
    color: #64748b;
  }

  .users-page .page-note{
    margin: 0 0 18px;
    color: #475569;
    font-size: 14px;
    line-height: 1.6;
  }

  .users-page .modal-actions{
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 24px;
    padding-top: 18px;
    border-top: 1px solid #e5e7eb;
  }

  .users-page .btn-secondary{
    background: #fff;
    border: 1px solid #cbd5e1;
    color: #0f172a;
  }

  .users-page .btn-secondary:hover{
    background: #f8fafc;
  }

  .users-page .table .actions{
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }

  .users-page .table .actions form{
    margin: 0;
  }

  @media (max-width: 768px){
    .users-page .modal{
      max-width: 100%;
      border-radius: 16px;
    }

    .users-page .modal-header{
      padding: 18px 18px 14px;
    }

    .users-page .modal-title{
      font-size: 22px;
    }

    .users-page .modal-body{
      padding: 18px;
    }

    .users-page .form-grid{
      grid-template-columns: 1fr;
      gap: 16px;
    }

    .users-page .modal-actions{
      flex-direction: column;
      align-items: stretch;
    }

    .users-page .modal-actions .btn{
      width: 100%;
    }
  }
</style>

<div class="users-page">
  <h1><?= e($pageTitle) ?></h1>
  <p class="page-note">
    This page is for system login accounts only. Employee accounts are removed. Employees are now managed as manpower records under agencies.
  </p>

  <div class="actions page-top-actions">
    <button class="btn primary" id="tourAddUserBtn" type="button" data-open-modal="userCreateModal">
      + Add System User
    </button>
  </div>

  <div class="card">
    <div class="table-wrap" id="tourUsersTable">
      <table class="table responsive-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Username</th>
            <th>Role</th>
            <th>Agency</th>
            <th>Building(s)</th>
            <th>Status</th>
            <th class="users-actions-col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <?php
              $role = $u['role'] ?? '';

              $agencyLabel = ($role === 'agency')
                ? ($u['agency_name'] ?? '-')
                : '-';

              $buildingLabel = in_array($role, ['finance', 'bu_head', 'operator', 'treasury'], true)
                ? (($u['building_names'] ?? '') !== '' ? $u['building_names'] : ($u['building_name'] ?? '-'))
                : '-';

              $buildingIds = $u['building_ids'] ?? [];
              if (!is_array($buildingIds)) {
                $buildingIds = [];
              }
            ?>
            <tr>
              <td data-label="ID" style="white-space:nowrap; min-width:88px;"><?= e((string)($u['user_code'] ?? $u['id'])) ?></td>
              <td data-label="Name"><?= e($u['name']) ?></td>
              <td data-label="Username"><?= e($u['username']) ?></td>
              <td data-label="Role"><span class="badge"><?= e($role) ?></span></td>
              <td data-label="Agency"><?= e($agencyLabel) ?></td>
              <td data-label="Building(s)"><?= e($buildingLabel) ?></td>
              <td data-label="Status">
                <?php if ((int)($u['is_active'] ?? 1) === 1): ?>
                  <span class="badge ok">active</span>
                <?php else: ?>
                  <span class="badge danger">inactive</span>
                <?php endif; ?>
              </td>
              <td data-label="Actions" class="actions row-actions users-actions-cell">
                <button
                  class="btn tour-edit-btn"
                  type="button"
                  data-open-modal="userEditModal"
                  data-id="<?= e($u['id']) ?>"
                  data-name="<?= e($u['name']) ?>"
                  data-username="<?= e($u['username']) ?>"
                  data-role="<?= e($role) ?>"
                  data-agency_id="<?= e((string)($u['agency_id'] ?? '')) ?>"
                  data-building_id="<?= e((string)($u['building_id'] ?? '')) ?>"
                  data-building_ids="<?= e(implode(',', $buildingIds)) ?>"
                  data-is_active="<?= e((string)($u['is_active'] ?? 1)) ?>"
                >Edit</button>

                <form method="post" action="<?= e(Response::url('/users/delete')) ?>">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                  <button class="btn danger" type="submit">
                    <?= (int)($u['is_active'] ?? 1) ? 'Deactivate' : 'Activate' ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($users)): ?>
            <tr>
              <td colspan="8" style="text-align:center; padding:24px;">
                <div style="font-weight:700; margin-bottom:6px;">No system users found.</div>
                <div class="small" style="opacity:.8;">Create a system user to give someone access to the app.</div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- CREATE MODAL -->
  <div class="modal-overlay" id="userCreateModal" aria-hidden="true">
    <div class="modal">
      <div class="modal-header">
        <h3 class="modal-title">Create System User</h3>
        <button type="button" class="modal-close" data-close-modal="userCreateModal" aria-label="Close">&times;</button>
      </div>

      <div class="modal-body">
        <form method="post" action="<?= e(Response::url('/users/store')) ?>">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

          <div class="form-grid">
            <div class="form-group">
              <label class="form-label" for="create_user_name">Name</label>
              <input class="form-input" id="create_user_name" name="name" required>
            </div>

            <div class="form-group">
              <label class="form-label" for="create_user_username">Username</label>
              <input class="form-input" id="create_user_username" name="username" required>
            </div>

            <div class="form-group">
              <label class="form-label" for="create_user_password">Password</label>
              <input class="form-input" type="password" id="create_user_password" name="password" required>
              <p class="form-help">The user will be required to change this password on first login.</p>
            </div>

            <div class="form-group">
              <label class="form-label" for="create_user_role">Role</label>
              <select class="form-select" name="role" id="create_user_role" required>
                <option value="">Select</option>
                <option value="admin">admin</option>
                <option value="operator">operator</option>
                <option value="agency">agency</option>
                <option value="finance">finance</option>
                <option value="bu_head">bu_head</option>
                <option value="treasury">treasury</option>
              </select>
            </div>

            <div class="form-group full" id="create_agency_wrap" style="display:none;">
              <label class="form-label" for="create_user_agency_id">Agency</label>
              <select class="form-select" name="agency_id" id="create_user_agency_id">
                <option value="">Select</option>
                <?php foreach ($agencies as $a): ?>
                  <option value="<?= e($a['id']) ?>"><?= e($a['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="form-help">Required for agency users.</p>
            </div>

            <div class="form-group full" id="create_building_wrap" style="display:none;">
              <label class="form-label" for="create_user_building_ids">Buildings</label>
              <select class="form-select" name="building_ids[]" id="create_user_building_ids" multiple size="6">
                <?php foreach ($buildings as $b): ?>
                  <option value="<?= e($b['id']) ?>"><?= e($b['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="form-help">Required for operator, finance, BU Head, and Treasury. Hold Ctrl (Windows) or Command (Mac) to select multiple.</p>
            </div>

            <div class="form-group">
              <label class="form-label" for="create_user_is_active">Status</label>
              <select class="form-select" name="is_active" id="create_user_is_active">
                <option value="1">active</option>
                <option value="0">inactive</option>
              </select>
            </div>
          </div>

          <div class="modal-actions">
            <button type="submit" class="btn primary">Save</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- EDIT MODAL -->
  <div class="modal-overlay" id="userEditModal" aria-hidden="true">
    <div class="modal">
      <div class="modal-header">
        <h3 class="modal-title">Edit System User</h3>
        <button type="button" class="modal-close" data-close-modal="userEditModal" aria-label="Close">&times;</button>
      </div>

      <div class="modal-body">
        <form method="post" action="<?= e(Response::url('/users/update')) ?>">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" id="edit_user_id">

          <div class="form-grid">
            <div class="form-group">
              <label class="form-label" for="edit_user_name">Name</label>
              <input class="form-input" name="name" id="edit_user_name" required>
            </div>

            <div class="form-group">
              <label class="form-label" for="edit_user_username">Username</label>
              <input class="form-input" name="username" id="edit_user_username" required>
            </div>

            <div class="form-group">
              <label class="form-label" for="edit_user_password">Password (optional)</label>
              <input class="form-input" type="password" name="password" id="edit_user_password">
              <p class="form-help">Changing this password will require the user to set a new one on next login.</p>
            </div>

            <div class="form-group">
              <label class="form-label" for="edit_user_role">Role</label>
              <select class="form-select" name="role" id="edit_user_role">
                <option value="admin">admin</option>
                <option value="operator">operator</option>
                <option value="agency">agency</option>
                <option value="finance">finance</option>
                <option value="bu_head">bu_head</option>
                <option value="treasury">treasury</option>
              </select>
            </div>

            <div class="form-group full" id="edit_agency_wrap" style="display:none;">
              <label class="form-label" for="edit_user_agency_id">Agency</label>
              <select class="form-select" name="agency_id" id="edit_user_agency_id">
                <option value="">Select</option>
                <?php foreach ($agencies as $a): ?>
                  <option value="<?= e($a['id']) ?>"><?= e($a['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="form-help">Required for agency users.</p>
            </div>

            <div class="form-group full" id="edit_building_wrap" style="display:none;">
              <label class="form-label" for="edit_user_building_ids">Buildings</label>
              <select class="form-select" name="building_ids[]" id="edit_user_building_ids" multiple size="6">
                <?php foreach ($buildings as $b): ?>
                  <option value="<?= e($b['id']) ?>"><?= e($b['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="form-help">Required for operator, finance, BU Head, and Treasury. Hold Ctrl (Windows) or Command (Mac) to select multiple.</p>
            </div>

            <div class="form-group">
              <label class="form-label" for="edit_user_is_active">Status</label>
              <select class="form-select" name="is_active" id="edit_user_is_active">
                <option value="1">active</option>
                <option value="0">inactive</option>
              </select>
            </div>
          </div>

          <div class="modal-actions">
            <button type="submit" class="btn primary">Update</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function applyRoleUI(role, agencyWrap, buildingWrap) {
  if (!agencyWrap || !buildingWrap) return;

  if (role === 'agency') {
    agencyWrap.style.display = '';
    buildingWrap.style.display = 'none';
  } else if (role === 'finance' || role === 'bu_head' || role === 'operator' || role === 'treasury') {
    buildingWrap.style.display = '';
    agencyWrap.style.display = 'none';
  } else {
    agencyWrap.style.display = 'none';
    buildingWrap.style.display = 'none';
  }
}

function clearMultiSelect(selectEl) {
  if (!selectEl) return;

  Array.from(selectEl.options).forEach(function(option) {
    option.selected = false;
  });
}

function setMultiSelectValues(selectEl, values) {
  if (!selectEl) return;

  const wanted = new Set(values.map(String));
  Array.from(selectEl.options).forEach(function(option) {
    option.selected = wanted.has(String(option.value));
  });
}

function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (!modal) return;

  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}

function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (!modal) return;

  modal.classList.remove('open');
  modal.setAttribute('aria-hidden', 'true');
}

document.addEventListener('DOMContentLoaded', function() {
  const createRole = document.getElementById('create_user_role');
  const createAgencyWrap = document.getElementById('create_agency_wrap');
  const createBuildingWrap = document.getElementById('create_building_wrap');
  const createBuildingIds = document.getElementById('create_user_building_ids');

  if (createRole) {
    applyRoleUI(createRole.value, createAgencyWrap, createBuildingWrap);
    createRole.addEventListener('change', function() {
      applyRoleUI(this.value, createAgencyWrap, createBuildingWrap);
    });
  }

  const editRole = document.getElementById('edit_user_role');
  const editAgencyWrap = document.getElementById('edit_agency_wrap');
  const editBuildingWrap = document.getElementById('edit_building_wrap');
  const editUserId = document.getElementById('edit_user_id');
  const editUserName = document.getElementById('edit_user_name');
  const editUsername = document.getElementById('edit_user_username');
  const editAgencyId = document.getElementById('edit_user_agency_id');
  const editBuildingIds = document.getElementById('edit_user_building_ids');
  const editIsActive = document.getElementById('edit_user_is_active');

  if (editRole) {
    editRole.addEventListener('change', function() {
      applyRoleUI(this.value, editAgencyWrap, editBuildingWrap);
    });
  }

  document.querySelectorAll('[data-open-modal]').forEach(function(button) {
    button.addEventListener('click', function() {
      const modalId = this.dataset.openModal || this.getAttribute('data-open-modal');
      if (!modalId) return;

      if (modalId === 'userCreateModal') {
        const form = document.querySelector('#userCreateModal form');
        if (form) form.reset();

        clearMultiSelect(createBuildingIds);

        if (createRole) {
          applyRoleUI(createRole.value, createAgencyWrap, createBuildingWrap);
        }
      }

      if (modalId === 'userEditModal') {
        if (editUserId) editUserId.value = this.dataset.id || '';
        if (editUserName) editUserName.value = this.dataset.name || '';
        if (editUsername) editUsername.value = this.dataset.username || '';
        if (editRole) editRole.value = this.dataset.role || 'admin';
        if (editAgencyId) editAgencyId.value = this.dataset.agency_id || '';
        if (editIsActive) editIsActive.value = this.dataset.is_active || '1';

        const idsCsv = this.dataset.building_ids || '';
        const ids = idsCsv
          ? idsCsv.split(',').map(function(value) { return value.trim(); }).filter(Boolean)
          : (this.dataset.building_id ? [this.dataset.building_id] : []);

        clearMultiSelect(editBuildingIds);
        setMultiSelectValues(editBuildingIds, ids);

        applyRoleUI(editRole ? editRole.value : '', editAgencyWrap, editBuildingWrap);
      }

      openModal(modalId);
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach(function(button) {
    button.addEventListener('click', function() {
      const modalId = this.dataset.closeModal || this.getAttribute('data-close-modal');
      if (!modalId) return;
      closeModal(modalId);
    });
  });

  document.querySelectorAll('.modal-overlay').forEach(function(modal) {
    modal.addEventListener('click', function(e) {
      if (e.target === modal) {
        closeModal(modal.id);
      }
    });
  });

});
</script>
