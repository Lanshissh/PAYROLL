<?php
use App\Core\CSRF;
use App\Core\Response;

$agencies = $agencies ?? [];
$buildings = $buildings ?? [];
$users = $users ?? [];
$roles = $roles ?? [];
$userSearch = trim((string)($userSearch ?? ''));
$selectedRole = trim((string)($selectedRole ?? ''));
$selectedStatus = trim((string)($selectedStatus ?? ''));
$selectedAgencyId = (int)($selectedAgencyId ?? 0);
$selectedBuildingId = (int)($selectedBuildingId ?? 0);
$hasUserFilter = !empty($hasUserFilter)
  || $userSearch !== ''
  || $selectedRole !== ''
  || $selectedStatus !== ''
  || $selectedAgencyId > 0
  || $selectedBuildingId > 0;

$pageTitle = 'System Users';

$formatRoleLabel = static function (string $role): string {
  return match ($role) {
    'bu_head' => 'BU Head',
    default => ucwords(str_replace('_', ' ', $role)),
  };
};
?>

<style>
  .users-page .modal-overlay{
    position:fixed;
    inset:0;
    background:rgba(15, 23, 42, 0.56);
    display:none;
    align-items:flex-start;
    justify-content:center;
    padding:48px 20px 24px;
    overflow-y:auto;
    z-index:9999;
  }

  .users-page .modal-overlay.open{
    display:flex;
  }

  .users-page .modal{
    width:100%;
    max-width:640px;
    background:#ffffff;
    border-radius:14px;
    border:1px solid rgba(15, 23, 42, 0.08);
    box-shadow:0 24px 80px rgba(15, 23, 42, 0.18);
    overflow:hidden;
  }

  .users-page .users-filter-modal .modal{
    max-width:560px;
  }

  .users-page .modal-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:16px;
    padding:18px 20px 14px;
    border-bottom:1px solid #e5e7eb;
  }

  .users-page .modal-title{
    margin:0;
    font-size:22px;
    font-weight:700;
    line-height:1.2;
    color:#0f172a;
  }

  .users-page .modal-close{
    border:0;
    background:transparent;
    color:#334155;
    font-size:16px;
    cursor:pointer;
    padding:6px 8px;
    border-radius:8px;
  }

  .users-page .modal-close:hover{
    background:#f1f5f9;
  }

  .users-page .modal-body{
    padding:18px 20px 20px;
    max-height:min(72vh, 680px);
    overflow-y:auto;
  }

  .users-page .form-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:16px;
  }

  .users-page .filter-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
  }

  .users-page .form-group{
    display:flex;
    flex-direction:column;
    gap:8px;
    min-width:0;
  }

  .users-page .form-group.full{
    grid-column:1 / -1;
  }

  .users-page .form-label{
    font-size:13px;
    font-weight:600;
    letter-spacing:0.02em;
    text-transform:uppercase;
    color:#64748b;
  }

  .users-page .form-input,
  .users-page .form-select{
    width:100%;
    min-height:44px;
    padding:10px 14px;
    border:1px solid #cbd5e1;
    border-radius:10px;
    background:#fff;
    color:#0f172a;
    font-size:15px;
    outline:none;
    box-sizing:border-box;
  }

  .users-page .form-input:focus,
  .users-page .form-select:focus{
    border-color:#1d4ed8;
    box-shadow:0 0 0 3px rgba(29, 78, 216, 0.12);
  }

  .users-page .form-help{
    margin:0;
    font-size:12px;
    line-height:1.5;
    color:#64748b;
  }

  .users-page .page-note{
    margin:0 0 18px;
    color:#475569;
    font-size:14px;
    line-height:1.6;
  }

  .users-page .modal-actions{
    display:flex;
    align-items:center;
    gap:12px;
    margin-top:20px;
    padding-top:16px;
    border-top:1px solid #e5e7eb;
  }

  .users-page .btn-secondary{
    background:#fff;
    border:1px solid #cbd5e1;
    color:#0f172a;
  }

  .users-page .btn-secondary:hover{
    background:#f8fafc;
  }

  .users-page .filter-actions{
    justify-content:flex-start;
    flex-wrap:wrap;
  }

  .users-page .table .actions{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
  }

  .users-page .table .actions form{
    margin:0;
  }

  .users-page .users-actions-col{
    width:200px;
    text-align:center;
  }

  .users-page .users-actions-cell{
    justify-content:center;
    white-space:nowrap;
  }

  .users-page .building-picker{
    display:grid;
    gap:10px;
  }

  .users-page .building-picker-toggle{
    align-self:flex-start;
    min-height:40px;
    padding:0 14px;
    font-size:13px;
    font-weight:700;
    letter-spacing:0.04em;
  }

  .users-page .building-picker-summary{
    font-size:13px;
    line-height:1.5;
    color:#475569;
  }

  .users-page .building-picker-panel{
    display:grid;
    gap:10px;
    padding:12px;
    border:1px solid #dbe3ef;
    border-radius:10px;
    background:#f8fafc;
  }

  .users-page .building-picker-panel[hidden]{
    display:none !important;
  }

  .users-page .building-picker-toolbar{
    display:flex;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
  }

  .users-page .building-picker-link{
    padding:0;
    border:0;
    background:transparent;
    color:#1d4ed8;
    font-size:12px;
    font-weight:600;
    cursor:pointer;
  }

  .users-page .building-picker-link:hover{
    text-decoration:underline;
  }

  .users-page .building-picker-list{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:10px;
    max-height:220px;
    overflow-y:auto;
    padding-right:4px;
  }

  .users-page .building-checkbox-item{
    display:flex;
    align-items:flex-start;
    gap:10px;
    padding:10px 12px;
    border:1px solid #dbe3ef;
    border-radius:10px;
    background:#ffffff;
    color:#0f172a;
    font-size:13px;
    line-height:1.4;
    cursor:pointer;
  }

  .users-page .building-checkbox-item input{
    margin-top:2px;
    flex:0 0 auto;
  }

  .users-page .building-checkbox-empty{
    padding:10px 12px;
    border:1px dashed #cbd5e1;
    border-radius:10px;
    color:#64748b;
    font-size:13px;
  }

  html[data-theme="dark"] .users-page .modal{
    border-color:#2b3546 !important;
    background:#171e2a !important;
    color:#e8edf5 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .users-page .modal-header,
  html[data-theme="dark"] .users-page .modal-actions{
    border-color:#2b3546 !important;
  }

  html[data-theme="dark"] .users-page .modal-title{
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .users-page .modal-close{
    color:#cbd5e1 !important;
  }

  html[data-theme="dark"] .users-page .modal-close:hover{
    background:#1f2937 !important;
  }

  html[data-theme="dark"] .users-page .form-label{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .users-page .page-note,
  html[data-theme="dark"] .users-page .form-help,
  html[data-theme="dark"] .users-page .building-picker-summary{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .users-page .form-input,
  html[data-theme="dark"] .users-page .form-select{
    border-color:#334155 !important;
    background:#111827 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .users-page .btn-secondary{
    border-color:#334155 !important;
    background:#0f172a !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .users-page .btn-secondary:hover{
    background:#111827 !important;
  }

  html[data-theme="dark"] .users-page .building-picker-panel{
    border-color:#334155 !important;
    background:#111827 !important;
  }

  html[data-theme="dark"] .users-page .building-checkbox-item{
    border-color:#334155 !important;
    background:#17202d !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .users-page .building-checkbox-empty{
    border-color:#334155 !important;
    color:#9aa7b8 !important;
    background:#111827 !important;
  }

  @media (max-width: 768px){
    .users-page .modal-overlay{
      padding:24px 12px;
    }

    .users-page .modal{
      max-width:100%;
      border-radius:12px;
    }

    .users-page .modal-header{
      padding:16px 16px 12px;
    }

    .users-page .modal-title{
      font-size:20px;
    }

    .users-page .modal-body{
      padding:16px;
      max-height:none;
    }

    .users-page .form-grid,
    .users-page .filter-grid,
    .users-page .building-picker-list{
      grid-template-columns:1fr;
    }

    .users-page .modal-actions{
      flex-direction:column;
      align-items:stretch;
    }

    .users-page .modal-actions .btn{
      width:100%;
    }

    .users-page .users-actions-cell{
      justify-content:flex-start;
      white-space:normal;
    }
  }
</style>

<div class="users-page">
  <div class="modal-overlay users-filter-modal" id="usersFilterModal" aria-hidden="true">
    <div class="modal">
      <div class="modal-header">
        <h3 class="modal-title">Filter Users</h3>
        <button type="button" class="modal-close" data-close-modal="usersFilterModal" aria-label="Close">&times;</button>
      </div>

      <div class="modal-body">
        <form method="get" action="<?= e(Response::url('/users')) ?>">
          <div class="filter-grid">
            <div class="form-group full">
              <label class="form-label" for="users_filter_q">Search</label>
              <input class="form-input" id="users_filter_q" name="q" value="<?= e($userSearch) ?>" placeholder="User, email, username, role, agency, or building">
            </div>

            <div class="form-group">
              <label class="form-label" for="users_filter_role">Role</label>
              <select class="form-select" id="users_filter_role" name="role">
                <option value="">All roles</option>
                <?php foreach ($roles as $roleOption): ?>
                  <option value="<?= e($roleOption) ?>" <?= $selectedRole === $roleOption ? 'selected' : '' ?>>
                    <?= e($formatRoleLabel((string)$roleOption)) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="users_filter_status">Status</label>
              <select class="form-select" id="users_filter_status" name="status">
                <option value="">All status</option>
                <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>>active</option>
                <option value="inactive" <?= $selectedStatus === 'inactive' ? 'selected' : '' ?>>inactive</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="users_filter_agency_id">Agency</label>
              <select class="form-select" id="users_filter_agency_id" name="agency_id">
                <option value="0">All agencies</option>
                <?php foreach ($agencies as $agency): ?>
                  <option value="<?= e((string)($agency['id'] ?? 0)) ?>" <?= $selectedAgencyId === (int)($agency['id'] ?? 0) ? 'selected' : '' ?>>
                    <?= e((string)($agency['name'] ?? '')) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="users_filter_building_id">Building</label>
              <select class="form-select" id="users_filter_building_id" name="building_id">
                <option value="0">All buildings</option>
                <?php foreach ($buildings as $building): ?>
                  <option value="<?= e((string)($building['id'] ?? 0)) ?>" <?= $selectedBuildingId === (int)($building['id'] ?? 0) ? 'selected' : '' ?>>
                    <?= e((string)($building['name'] ?? '')) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="modal-actions filter-actions">
            <button type="submit" class="btn primary">Apply Filter</button>
            <?php if ($hasUserFilter): ?>
              <a class="btn btn-secondary" href="<?= e(Response::url('/users')) ?>">Clear</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <h1><?= e($pageTitle) ?></h1>
  <p class="page-note">
    This page is for system login accounts only. Employee accounts are removed. Employees are now managed as manpower records under agencies.
  </p>

  <div class="actions page-top-actions">
    <button class="btn primary" id="tourAddUserBtn" type="button" data-open-modal="userCreateModal">
      + Add System User
    </button>
    <button class="btn btn-secondary" type="button" data-open-modal="usersFilterModal">
      Filter
    </button>
  </div>

  <div class="card">
    <div class="table-wrap" id="tourUsersTable">
      <table class="table responsive-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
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
              $role = (string)($u['role'] ?? '');

              $agencyLabel = $role === 'agency'
                ? (string)($u['agency_name'] ?? '-')
                : '-';

              $buildingLabel = in_array($role, ['finance', 'bu_head', 'operation', 'treasury', 'finance_supervisor', 'security_head'], true)
                ? ((string)($u['building_names'] ?? '') !== '' ? (string)$u['building_names'] : (string)($u['building_name'] ?? '-'))
                : '-';

              $buildingIds = $u['building_ids'] ?? [];
              if (!is_array($buildingIds)) {
                $buildingIds = [];
              }
              $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), static fn($id): bool => $id > 0)));
              $primaryBuildingId = (int)($u['building_id'] ?? 0);
              if (empty($buildingIds) && $primaryBuildingId > 0) {
                $buildingIds = [$primaryBuildingId];
              }
            ?>
            <tr>
              <td data-label="ID" style="white-space:nowrap; min-width:88px;"><?= e((string)($u['user_code'] ?? $u['id'])) ?></td>
              <td data-label="Name"><?= e((string)($u['name'] ?? '')) ?></td>
              <td data-label="Email"><?= e((string)($u['email'] ?? '-')) ?></td>
              <td data-label="Username"><?= e((string)($u['username'] ?? '')) ?></td>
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
                  data-id="<?= e((string)($u['id'] ?? '')) ?>"
                  data-name="<?= e((string)($u['name'] ?? '')) ?>"
                  data-email="<?= e((string)($u['email'] ?? '')) ?>"
                  data-username="<?= e((string)($u['username'] ?? '')) ?>"
                  data-role="<?= e($role) ?>"
                  data-agency_id="<?= e((string)($u['agency_id'] ?? '')) ?>"
                  data-building-ids="<?= e(implode(',', array_map('strval', $buildingIds))) ?>"
                  data-is_active="<?= e((string)($u['is_active'] ?? 1)) ?>"
                >Edit</button>

                <form method="post" action="<?= e(Response::url('/users/inactive')) ?>">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)($u['id'] ?? '')) ?>">
                  <button class="btn danger" type="submit">
                    <?= (int)($u['is_active'] ?? 1) === 1 ? 'Inactive' : 'Activate' ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if (empty($users)): ?>
            <tr>
              <td colspan="9" style="text-align:center; padding:24px;">
                <div style="font-weight:700; margin-bottom:6px;">
                  <?= $hasUserFilter ? 'No users matched the selected filter.' : 'No system users found.' ?>
                </div>
                <div class="small" style="opacity:.8;">
                  <?= $hasUserFilter ? 'Try adjusting the search, role, status, agency, or building filter.' : 'Create a system user to give someone access to the app.' ?>
                </div>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="modal-overlay" id="userCreateModal" aria-hidden="true">
    <div class="modal">
      <div class="modal-header">
        <h3 class="modal-title">Create System User</h3>
        <button type="button" class="modal-close" data-close-modal="userCreateModal" aria-label="Close">&times;</button>
      </div>

      <div class="modal-body">
        <form method="post" action="<?= e(Response::url('/users/store')) ?>" id="create_user_form">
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
              <label class="form-label" for="create_user_email">Email</label>
              <input class="form-input" type="email" id="create_user_email" name="email" placeholder="name@example.com">
              <p class="form-help">Optional. Used for contact and future notifications.</p>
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
                <?php foreach ($roles as $roleOption): ?>
                  <option value="<?= e($roleOption) ?>"><?= e($formatRoleLabel((string)$roleOption)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group full" id="create_agency_wrap" style="display:none;">
              <label class="form-label" for="create_user_agency_id">Agency</label>
              <select class="form-select" name="agency_id" id="create_user_agency_id">
                <option value="">Select</option>
                <?php foreach ($agencies as $agency): ?>
                  <option value="<?= e((string)($agency['id'] ?? '')) ?>"><?= e((string)($agency['name'] ?? '')) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="form-help">Required for agency users.</p>
            </div>

            <div class="form-group full" id="create_building_wrap" style="display:none;">
              <label class="form-label">Buildings</label>
              <div class="building-picker">
                <button
                  class="btn btn-secondary building-picker-toggle"
                  type="button"
                  data-building-picker-toggle="create"
                  aria-expanded="false"
                  aria-controls="create_building_panel"
                >CHOOSE BUILDING</button>

                <div class="building-picker-summary" id="create_building_summary">No buildings selected.</div>

                <div class="building-picker-panel" id="create_building_panel" hidden>
                  <div class="building-picker-toolbar">
                    <button type="button" class="building-picker-link" data-building-picker-select-all="create">Select all</button>
                    <button type="button" class="building-picker-link" data-building-picker-clear="create">Clear</button>
                  </div>

                  <div class="building-picker-list">
                    <?php if (!empty($buildings)): ?>
                      <?php foreach ($buildings as $building): ?>
                        <label class="building-checkbox-item" for="create_building_<?= e((string)($building['id'] ?? '')) ?>">
                          <input
                            type="checkbox"
                            id="create_building_<?= e((string)($building['id'] ?? '')) ?>"
                            name="building_ids[]"
                            value="<?= e((string)($building['id'] ?? '')) ?>"
                            data-building-checkbox="create"
                            data-building-label="<?= e((string)($building['name'] ?? '')) ?>"
                          >
                          <span><?= e((string)($building['name'] ?? '')) ?></span>
                        </label>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <div class="building-checkbox-empty">No buildings available.</div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <p class="form-help">Required for operation, finance, BU Head, and Treasury.</p>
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

  <div class="modal-overlay" id="userEditModal" aria-hidden="true">
    <div class="modal">
      <div class="modal-header">
        <h3 class="modal-title">Edit System User</h3>
        <button type="button" class="modal-close" data-close-modal="userEditModal" aria-label="Close">&times;</button>
      </div>

      <div class="modal-body">
        <form method="post" action="<?= e(Response::url('/users/update')) ?>" id="edit_user_form">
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
              <label class="form-label" for="edit_user_email">Email</label>
              <input class="form-input" type="email" name="email" id="edit_user_email" placeholder="name@example.com">
              <p class="form-help">Optional. Used for contact and future notifications.</p>
            </div>

            <div class="form-group">
              <label class="form-label" for="edit_user_password">Password (optional)</label>
              <input class="form-input" type="password" name="password" id="edit_user_password">
              <p class="form-help">Changing this password will require the user to set a new one on next login.</p>
            </div>

            <div class="form-group">
              <label class="form-label" for="edit_user_role">Role</label>
              <select class="form-select" name="role" id="edit_user_role">
                <?php foreach ($roles as $roleOption): ?>
                  <option value="<?= e($roleOption) ?>"><?= e($formatRoleLabel((string)$roleOption)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group full" id="edit_agency_wrap" style="display:none;">
              <label class="form-label" for="edit_user_agency_id">Agency</label>
              <select class="form-select" name="agency_id" id="edit_user_agency_id">
                <option value="">Select</option>
                <?php foreach ($agencies as $agency): ?>
                  <option value="<?= e((string)($agency['id'] ?? '')) ?>"><?= e((string)($agency['name'] ?? '')) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="form-help">Required for agency users.</p>
            </div>

            <div class="form-group full" id="edit_building_wrap" style="display:none;">
              <label class="form-label">Buildings</label>
              <div class="building-picker">
                <button
                  class="btn btn-secondary building-picker-toggle"
                  type="button"
                  data-building-picker-toggle="edit"
                  aria-expanded="false"
                  aria-controls="edit_building_panel"
                >CHOOSE BUILDING</button>

                <div class="building-picker-summary" id="edit_building_summary">No buildings selected.</div>

                <div class="building-picker-panel" id="edit_building_panel" hidden>
                  <div class="building-picker-toolbar">
                    <button type="button" class="building-picker-link" data-building-picker-select-all="edit">Select all</button>
                    <button type="button" class="building-picker-link" data-building-picker-clear="edit">Clear</button>
                  </div>

                  <div class="building-picker-list">
                    <?php if (!empty($buildings)): ?>
                      <?php foreach ($buildings as $building): ?>
                        <label class="building-checkbox-item" for="edit_building_<?= e((string)($building['id'] ?? '')) ?>">
                          <input
                            type="checkbox"
                            id="edit_building_<?= e((string)($building['id'] ?? '')) ?>"
                            name="building_ids[]"
                            value="<?= e((string)($building['id'] ?? '')) ?>"
                            data-building-checkbox="edit"
                            data-building-label="<?= e((string)($building['name'] ?? '')) ?>"
                          >
                          <span><?= e((string)($building['name'] ?? '')) ?></span>
                        </label>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <div class="building-checkbox-empty">No buildings available.</div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <p class="form-help">Required for operation, finance, BU Head, and Treasury.</p>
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
(function(){
  function roleNeedsBuildings(role) {
    return ['finance', 'bu_head', 'operation', 'treasury', 'finance_supervisor', 'security_head'].indexOf(String(role || '')) !== -1;
  }

  function getPickerElements(key) {
    return {
      toggle: document.querySelector('[data-building-picker-toggle="' + key + '"]'),
      panel: document.getElementById(key + '_building_panel'),
      summary: document.getElementById(key + '_building_summary'),
      checkboxes: Array.from(document.querySelectorAll('[data-building-checkbox="' + key + '"]'))
    };
  }

  function setBuildingPanelOpen(key, open) {
    var picker = getPickerElements(key);
    if (!picker.panel || !picker.toggle) return;

    picker.panel.hidden = !open;
    picker.toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  function clearBuildingChoices(key) {
    getPickerElements(key).checkboxes.forEach(function(checkbox) {
      checkbox.checked = false;
    });
  }

  function setBuildingChoices(key, values) {
    var wanted = new Set((Array.isArray(values) ? values : []).map(String));

    getPickerElements(key).checkboxes.forEach(function(checkbox) {
      checkbox.checked = wanted.has(String(checkbox.value));
    });
  }

  function updateBuildingSummary(key) {
    var picker = getPickerElements(key);
    if (!picker.summary) return;

    var labels = picker.checkboxes
      .filter(function(checkbox) { return checkbox.checked; })
      .map(function(checkbox) { return checkbox.getAttribute('data-building-label') || checkbox.value; });

    if (labels.length === 0) {
      picker.summary.textContent = 'No buildings selected.';
      return;
    }

    if (labels.length <= 2) {
      picker.summary.textContent = labels.join(', ');
      return;
    }

    picker.summary.textContent = labels.slice(0, 2).join(', ') + ' +' + (labels.length - 2) + ' more';
  }

  function applyRoleUI(role, agencyWrap, buildingWrap, pickerKey) {
    if (!agencyWrap || !buildingWrap) return;

    if (role === 'agency') {
      agencyWrap.style.display = '';
      buildingWrap.style.display = 'none';
      setBuildingPanelOpen(pickerKey, false);
    } else if (roleNeedsBuildings(role)) {
      buildingWrap.style.display = '';
      agencyWrap.style.display = 'none';
    } else {
      agencyWrap.style.display = 'none';
      buildingWrap.style.display = 'none';
      setBuildingPanelOpen(pickerKey, false);
    }
  }

  function openModal(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) return;

    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');

    var firstField = modal.querySelector('input, select, textarea, button');
    if (firstField) {
      setTimeout(function() {
        firstField.focus();
      }, 0);
    }
  }

  function closeModal(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) return;

    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  }

  document.addEventListener('DOMContentLoaded', function() {
    updateBuildingSummary('create');
    updateBuildingSummary('edit');
    setBuildingPanelOpen('create', false);
    setBuildingPanelOpen('edit', false);

    applyRoleUI(
      (document.getElementById('create_user_role') || {}).value || '',
      document.getElementById('create_agency_wrap'),
      document.getElementById('create_building_wrap'),
      'create'
    );

    applyRoleUI(
      (document.getElementById('edit_user_role') || {}).value || '',
      document.getElementById('edit_agency_wrap'),
      document.getElementById('edit_building_wrap'),
      'edit'
    );
  });

  document.addEventListener('change', function(e) {
    if (e.target.id === 'create_user_role') {
      applyRoleUI(e.target.value, document.getElementById('create_agency_wrap'), document.getElementById('create_building_wrap'), 'create');
      return;
    }

    if (e.target.id === 'edit_user_role') {
      applyRoleUI(e.target.value, document.getElementById('edit_agency_wrap'), document.getElementById('edit_building_wrap'), 'edit');
      return;
    }

    var pickerKey = e.target.getAttribute('data-building-checkbox');
    if (pickerKey) {
      updateBuildingSummary(pickerKey);
    }
  });

  document.addEventListener('click', function(e) {
    var openBtn = e.target.closest('[data-open-modal]');
    if (openBtn) {
      var modalId = openBtn.getAttribute('data-open-modal') || openBtn.dataset.openModal;
      if (!modalId) return;

      if (modalId === 'userCreateModal') {
        var createForm = document.getElementById('create_user_form');
        if (createForm) createForm.reset();

        clearBuildingChoices('create');
        updateBuildingSummary('create');
        setBuildingPanelOpen('create', false);

        applyRoleUI(
          (document.getElementById('create_user_role') || {}).value || '',
          document.getElementById('create_agency_wrap'),
          document.getElementById('create_building_wrap'),
          'create'
        );
      }

      if (modalId === 'userEditModal') {
        var editUserId = document.getElementById('edit_user_id');
        var editUserName = document.getElementById('edit_user_name');
        var editUserEmail = document.getElementById('edit_user_email');
        var editUsername = document.getElementById('edit_user_username');
        var editRole = document.getElementById('edit_user_role');
        var editAgencyId = document.getElementById('edit_user_agency_id');
        var editIsActive = document.getElementById('edit_user_is_active');
        var editPassword = document.getElementById('edit_user_password');

        if (editUserId) editUserId.value = openBtn.dataset.id || '';
        if (editUserName) editUserName.value = openBtn.dataset.name || '';
        if (editUserEmail) editUserEmail.value = openBtn.dataset.email || '';
        if (editUsername) editUsername.value = openBtn.dataset.username || '';
        if (editRole) editRole.value = openBtn.dataset.role || 'admin';
        if (editAgencyId) editAgencyId.value = openBtn.dataset.agency_id || '';
        if (editIsActive) editIsActive.value = openBtn.dataset.is_active || '1';
        if (editPassword) editPassword.value = '';

        var idsCsv = openBtn.getAttribute('data-building-ids') || openBtn.getAttribute('data-building_ids') || '';
        var ids = idsCsv
          ? idsCsv.split(',').map(function(value) { return value.trim(); }).filter(Boolean)
          : [];

        clearBuildingChoices('edit');
        setBuildingChoices('edit', ids);
        updateBuildingSummary('edit');
        setBuildingPanelOpen('edit', false);

        applyRoleUI(
          editRole ? editRole.value : '',
          document.getElementById('edit_agency_wrap'),
          document.getElementById('edit_building_wrap'),
          'edit'
        );
      }

      openModal(modalId);
      return;
    }

    var closeBtn = e.target.closest('[data-close-modal]');
    if (closeBtn) {
      var closeModalId = closeBtn.getAttribute('data-close-modal') || closeBtn.dataset.closeModal;
      if (closeModalId) {
        closeModal(closeModalId);
      }
      return;
    }

    if (e.target.classList.contains('modal-overlay')) {
      closeModal(e.target.id);
      return;
    }

    var toggleBtn = e.target.closest('[data-building-picker-toggle]');
    if (toggleBtn) {
      var toggleKey = toggleBtn.getAttribute('data-building-picker-toggle');
      var panel = document.getElementById(toggleKey + '_building_panel');
      if (!panel) return;

      setBuildingPanelOpen(toggleKey, panel.hidden);
      return;
    }

    var selectAllBtn = e.target.closest('[data-building-picker-select-all]');
    if (selectAllBtn) {
      var selectAllKey = selectAllBtn.getAttribute('data-building-picker-select-all');
      getPickerElements(selectAllKey).checkboxes.forEach(function(checkbox) {
        checkbox.checked = true;
      });
      updateBuildingSummary(selectAllKey);
      return;
    }

    var clearBtn = e.target.closest('[data-building-picker-clear]');
    if (clearBtn) {
      var clearKey = clearBtn.getAttribute('data-building-picker-clear');
      clearBuildingChoices(clearKey);
      updateBuildingSummary(clearKey);
    }
  });
})();
</script>
