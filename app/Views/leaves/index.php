<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\Auth;

$u = Auth::user();

$employeeRows = isset($employees) && is_array($employees) ? $employees : [];
$leaveRows = isset($leaves) && is_array($leaves) ? $leaves : [];
$lockedAgencyId = $lockedAgencyId ?? null;
$agencies = $agencies ?? [];
$leaveSearch = trim((string)($leaveSearch ?? ''));
$leaveStatus = strtolower((string)($leaveStatus ?? 'all'));
$leaveTypeFilter = strtolower((string)($leaveTypeFilter ?? 'all'));
$dateFrom = trim((string)($dateFrom ?? ''));
$dateTo = trim((string)($dateTo ?? ''));
$hasLeaveFilter = !empty($hasLeaveFilter) || $leaveSearch !== '' || $leaveStatus !== 'all' || $leaveTypeFilter !== 'all' || $dateFrom !== '' || $dateTo !== '';

$pageTitle = 'Leaves';
$canFileLeave = in_array($u['role'] ?? '', ['admin', 'operator', 'agency'], true);
$canApproveLeave = in_array($u['role'] ?? '', ['admin', 'agency'], true);
?>

<style>
  .leaves-page .page-note{
    margin: 0 0 18px;
    color: #475569;
    font-size: 14px;
    line-height: 1.6;
  }

  .leaves-page .modal-overlay{
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 24px;
    z-index: 9999;
  }

  .leaves-page .modal-overlay.is-open{
    display: flex;
  }

  .leaves-page .modal{
    width: 100%;
    max-width: 720px;
    background: #ffffff;
    border-radius: 18px;
    border: 1px solid rgba(15, 23, 42, 0.08);
    box-shadow: 0 24px 80px rgba(15, 23, 42, 0.18);
    overflow: hidden;
  }

  .leaves-page .modal-header{
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 20px 24px 16px;
    border-bottom: 1px solid #e5e7eb;
  }

  .leaves-page .modal-title{
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    line-height: 1.2;
    color: #0f172a;
  }

  .leaves-page .modal-close{
    border: 0;
    background: transparent;
    color: #334155;
    font-size: 16px;
    cursor: pointer;
    padding: 6px 8px;
    border-radius: 8px;
  }

  .leaves-page .modal-close:hover{
    background: #f1f5f9;
  }

  .leaves-page .modal-body{
    padding: 22px 24px 24px;
  }

  .leaves-page .form-grid{
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px 20px;
  }

  .leaves-page .form-group{
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
  }

  .leaves-page .form-group.full{
    grid-column: 1 / -1;
  }

  .leaves-page .form-label{
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    color: #64748b;
  }

  .leaves-page .form-input,
  .leaves-page .form-select,
  .leaves-page .form-textarea{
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

  .leaves-page .form-textarea{
    min-height: 110px;
    resize: vertical;
  }

  .leaves-page .form-input:focus,
  .leaves-page .form-select:focus,
  .leaves-page .form-textarea:focus{
    border-color: #1d4ed8;
    box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.12);
  }

  .leaves-page .form-help{
    margin: 0;
    font-size: 12px;
    line-height: 1.5;
    color: #64748b;
  }

  .leaves-page .modal-actions{
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 24px;
    padding-top: 18px;
    border-top: 1px solid #e5e7eb;
  }

  .leaves-page .btn-secondary{
    background: #fff;
    border: 1px solid #cbd5e1;
    color: #0f172a;
  }

  .leaves-page .btn-secondary:hover{
    background: #f8fafc;
  }

  .leaves-page .table .actions{
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }

  .leaves-page .table .actions form{
    margin: 0;
  }

  .leaves-page .leave-actions-col{
    width: 280px;
    text-align: center;
  }

  .leaves-page .leave-actions-cell{
    justify-content: center;
  }

  @media (max-width: 768px){
    .leaves-page .modal{
      max-width: 100%;
      border-radius: 16px;
    }

    .leaves-page .modal-header{
      padding: 18px 18px 14px;
    }

    .leaves-page .modal-title{
      font-size: 22px;
    }

    .leaves-page .modal-body{
      padding: 18px;
    }

    .leaves-page .form-grid{
      grid-template-columns: 1fr;
      gap: 16px;
    }

    .leaves-page .modal-actions{
      flex-direction: column;
      align-items: stretch;
    }

  .leaves-page .modal-actions .btn{
    width: 100%;
  }

    .leaves-page .leave-filter-grid{
      grid-template-columns: 1fr;
    }

    .leaves-page .leave-actions-cell{
      justify-content: flex-start;
    }
  }

  .leaves-page .leave-filter-modal .modal{
    max-width: 560px;
    border-radius: 18px;
  }

  .leaves-page .leave-filter-modal .modal-header{
    padding: 16px 18px 12px;
  }

  .leaves-page .leave-filter-modal .modal-title{
    font-size: 22px;
  }

  .leaves-page .leave-filter-modal .modal-body{
    padding: 16px 18px 18px;
  }

  .leaves-page .leave-filter-grid{
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
  }

  .leaves-page .leave-filter-grid .form-group:first-child{
    grid-column: 1 / -1;
  }

  .leaves-page .leave-filter-dates{
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-top: 12px;
  }

  .leaves-page .leave-filter-actions{
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid #e5e7eb;
    flex-wrap: wrap;
  }

  @media (max-width: 900px){
    .leaves-page .leave-filter-grid,
    .leaves-page .leave-filter-dates{
      grid-template-columns: 1fr;
    }
  }
</style>

<div class="leaves-page">
  <?php if ($canFileLeave): ?>
    <div class="actions page-top-actions">
      <button class="btn primary" type="button" data-open-modal="leaveCreateModal">+ File Leave</button>
    </div>
  <?php endif; ?>

  <div class="modal-overlay leave-filter-modal" id="leaveFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="leaveFilterTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="leaveFilterTitle">Filter Leaves</h3>
          <p class="form-help" style="margin-top:6px;">Search leave records or narrow them by status, type, and date coverage.</p>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
      </div>

      <form method="get" action="<?= e(Response::url('/leaves')) ?>">
        <div class="modal-body">
          <div class="leave-filter-grid">
            <div class="form-group">
              <label class="form-label" for="leave_filter_q">Search</label>
              <input class="form-input" name="q" id="leave_filter_q" value="<?= e($leaveSearch) ?>" placeholder="Employee, code, agency, or reason">
            </div>

            <div class="form-group">
              <label class="form-label" for="leave_filter_status">Status</label>
              <select class="form-select" name="status" id="leave_filter_status">
                <option value="all" <?= $leaveStatus === 'all' ? 'selected' : '' ?>>All statuses</option>
                <option value="pending" <?= $leaveStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $leaveStatus === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="rejected" <?= $leaveStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="leave_filter_type">Leave Type</label>
              <select class="form-select" name="leave_type" id="leave_filter_type">
                <option value="all" <?= $leaveTypeFilter === 'all' ? 'selected' : '' ?>>All types</option>
                <option value="vacation" <?= $leaveTypeFilter === 'vacation' ? 'selected' : '' ?>>Vacation Leave</option>
                <option value="sick" <?= $leaveTypeFilter === 'sick' ? 'selected' : '' ?>>Sick Leave</option>
                <option value="emergency" <?= $leaveTypeFilter === 'emergency' ? 'selected' : '' ?>>Emergency Leave</option>
                <option value="maternity" <?= $leaveTypeFilter === 'maternity' ? 'selected' : '' ?>>Maternity Leave</option>
                <option value="paternity" <?= $leaveTypeFilter === 'paternity' ? 'selected' : '' ?>>Paternity Leave</option>
                <option value="others" <?= $leaveTypeFilter === 'others' ? 'selected' : '' ?>>Others</option>
              </select>
            </div>
          </div>

          <div class="leave-filter-dates">
            <div class="form-group">
              <label class="form-label" for="leave_filter_from">From Date</label>
              <input class="form-input" type="date" name="from" id="leave_filter_from" value="<?= e($dateFrom) ?>">
            </div>

            <div class="form-group">
              <label class="form-label" for="leave_filter_to">To Date</label>
              <input class="form-input" type="date" name="to" id="leave_filter_to" value="<?= e($dateTo) ?>">
            </div>
          </div>

          <div class="leave-filter-actions">
            <button class="btn primary" type="submit">Apply Filter</button>
            <?php if ($hasLeaveFilter): ?>
              <a class="btn btn-secondary" href="<?= e(Response::url('/leaves')) ?>">Clear</a>
            <?php endif; ?>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="table responsive-table">
        <thead>
          <tr>
            <th style="width:80px;">ID</th>
            <th>Employee</th>
            <th style="width:160px;">Type</th>
            <th style="width:140px;">From</th>
            <th style="width:140px;">To</th>
            <th style="width:130px;">Status</th>
            <th class="leave-actions-col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($leaveRows as $l): ?>
            <?php
              $status = strtolower((string)($l['status'] ?? 'pending'));
              $employeeName = $l['employee_name']
                ?? $l['employee']
                ?? trim(($l['first_name'] ?? '') . ' ' . ($l['last_name'] ?? ''));

              $leaveType = $l['leave_type'] ?? $l['type'] ?? '';
              $dateFrom = $l['start_date'] ?? $l['date_from'] ?? '';
              $dateTo = $l['end_date'] ?? $l['date_to'] ?? '';
              $reason = $l['reason'] ?? $l['notes'] ?? '';
              $isPending = $status === 'pending';
            ?>
            <tr>
              <td data-label="ID" style="white-space:nowrap; min-width:82px;"><?= e((string)($l['leave_code'] ?? $l['id'])) ?></td>
              <td data-label="Employee"><?= e($employeeName) ?></td>
              <td data-label="Type"><?= e($leaveType) ?></td>
              <td data-label="From"><?= e($dateFrom) ?></td>
              <td data-label="To"><?= e($dateTo) ?></td>
              <td data-label="Status">
                <?php if ($status === 'approved'): ?>
                  <span class="badge ok">approved</span>
                <?php elseif ($status === 'rejected'): ?>
                  <span class="badge danger">rejected</span>
                <?php else: ?>
                  <span class="badge">pending</span>
                <?php endif; ?>
              </td>

              <td data-label="Actions" class="actions row-actions leave-actions-cell" style="justify-content:center;">
                <?php if ($canFileLeave && $isPending): ?>
                  <button
                    class="btn"
                    type="button"
                    data-open-modal="leaveEditModal"
                    data-id="<?= e((string)$l['id']) ?>"
                    data-employee_id="<?= e((string)($l['employee_id'] ?? '')) ?>"
                    data-leave_type="<?= e($leaveType) ?>"
                    data-start_date="<?= e($dateFrom) ?>"
                    data-end_date="<?= e($dateTo) ?>"
                    data-reason="<?= e($reason) ?>"
                  >Edit</button>
                <?php endif; ?>

                <?php if ($canApproveLeave && $isPending): ?>
                  <form method="post" action="<?= e(Response::url('/leaves/approve')) ?>">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)$l['id']) ?>">
                    <button class="btn primary" type="submit">Approve</button>
                  </form>

                  <form method="post" action="<?= e(Response::url('/leaves/reject')) ?>">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)$l['id']) ?>">
                    <button class="btn danger" type="submit">Reject</button>
                  </form>
                <?php endif; ?>

                <?php if (!$isPending): ?>
                  <span class="form-help">No further action</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if (empty($leaveRows)): ?>
            <tr>
              <td colspan="7" style="text-align:center; color:#64748b;">
                <?= $hasLeaveFilter ? 'No leave records matched the selected filter.' : 'No leave records found.' ?>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($canFileLeave): ?>
    <div class="modal-overlay" id="leaveCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
      <div class="modal" tabindex="-1">
        <div class="modal-header">
          <h3 class="modal-title">File Leave for Employee</h3>
          <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
        </div>

        <form method="post" action="<?= e(Response::url('/leaves/store')) ?>">
          <div class="modal-body">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

            <div class="form-grid">
              <div class="form-group full">
                <label class="form-label" for="leave_create_employee_id">Employee</label>
                <select class="form-select" name="employee_id" id="leave_create_employee_id" required>
                  <option value="" selected disabled>Select employee...</option>
                  <?php foreach ($employeeRows as $emp): ?>
                    <?php
                      $empName = $emp['name']
                        ?? trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
                      $empNo = $emp['employee_no'] ?? '';
                    ?>
                    <option value="<?= e((string)$emp['id']) ?>">
                      <?= e(trim($empName . ($empNo !== '' ? ' - ' . $empNo : ''))) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label" for="leave_create_leave_type">Leave Type</label>
                <select class="form-select" name="leave_type" id="leave_create_leave_type" required>
                  <option value="vacation">Vacation Leave</option>
                  <option value="sick">Sick Leave</option>
                  <option value="emergency">Emergency Leave</option>
                  <option value="maternity">Maternity Leave</option>
                  <option value="paternity">Paternity Leave</option>
                  <option value="others">Others</option>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label" for="leave_create_start_date">Start Date</label>
                <input class="form-input" type="date" name="start_date" id="leave_create_start_date" required>
              </div>

              <div class="form-group">
                <label class="form-label" for="leave_create_end_date">End Date</label>
                <input class="form-input" type="date" name="end_date" id="leave_create_end_date" required>
              </div>

              <div class="form-group full">
                <label class="form-label" for="leave_create_reason">Reason</label>
                <textarea class="form-textarea" name="reason" id="leave_create_reason" rows="4" placeholder="Enter leave reason"></textarea>
                <p class="form-help">Status will start as pending and can be approved or rejected by the authorized approver.</p>
              </div>
            </div>
          </div>

          <div class="modal-actions">
            <button class="btn primary" type="submit">Save</button>
          </div>
        </form>
      </div>
    </div>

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

            <div class="form-grid">
              <div class="form-group full">
                <label class="form-label" for="leave_edit_employee_id">Employee</label>
                <select class="form-select" name="employee_id" id="leave_edit_employee_id" required>
                  <option value="" disabled>Select employee...</option>
                  <?php foreach ($employeeRows as $emp): ?>
                    <?php
                      $empName = $emp['name']
                        ?? trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
                      $empNo = $emp['employee_no'] ?? '';
                    ?>
                    <option value="<?= e((string)$emp['id']) ?>">
                      <?= e(trim($empName . ($empNo !== '' ? ' - ' . $empNo : ''))) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label" for="leave_edit_leave_type">Leave Type</label>
                <select class="form-select" name="leave_type" id="leave_edit_leave_type" required>
                  <option value="vacation">Vacation Leave</option>
                  <option value="sick">Sick Leave</option>
                  <option value="emergency">Emergency Leave</option>
                  <option value="maternity">Maternity Leave</option>
                  <option value="paternity">Paternity Leave</option>
                  <option value="others">Others</option>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label" for="leave_edit_start_date">Start Date</label>
                <input class="form-input" type="date" name="start_date" id="leave_edit_start_date" required>
              </div>

              <div class="form-group">
                <label class="form-label" for="leave_edit_end_date">End Date</label>
                <input class="form-input" type="date" name="end_date" id="leave_edit_end_date" required>
              </div>

              <div class="form-group full">
                <label class="form-label" for="leave_edit_reason">Reason</label>
                <textarea class="form-textarea" name="reason" id="leave_edit_reason" rows="4" placeholder="Enter leave reason"></textarea>
              </div>
            </div>
          </div>

          <div class="modal-actions">
            <button class="btn primary" type="submit">Update</button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>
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

  function resetCreateForm(){
    var form = document.querySelector('#leaveCreateModal form');
    if(form) form.reset();
  }

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'leaveCreateModal'){
        resetCreateForm();
      }

      if(modalId === 'leaveEditModal'){
        var idEl = document.getElementById('leave_edit_id');
        var empEl = document.getElementById('leave_edit_employee_id');
        var typeEl = document.getElementById('leave_edit_leave_type');
        var startEl = document.getElementById('leave_edit_start_date');
        var endEl = document.getElementById('leave_edit_end_date');
        var reasonEl = document.getElementById('leave_edit_reason');

        if(idEl) idEl.value = openBtn.getAttribute('data-id') || '';
        if(empEl) empEl.value = openBtn.getAttribute('data-employee_id') || '';
        if(typeEl) typeEl.value = openBtn.getAttribute('data-leave_type') || 'vacation';
        if(startEl) startEl.value = openBtn.getAttribute('data-start_date') || '';
        if(endEl) endEl.value = openBtn.getAttribute('data-end_date') || '';
        if(reasonEl) reasonEl.value = openBtn.getAttribute('data-reason') || '';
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
