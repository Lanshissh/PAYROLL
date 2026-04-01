<?php
use App\Core\CSRF;
use App\Core\Response;

$u = current_user();
?>
<h1>Attendance Exceptions</h1>

<div class="row" style="justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap;">
  <div>
    <div class="small muted">Timesheets with missing <b>IN</b> or <b>OUT</b>. Agency, operator, or admin can submit a correction request for employee attendance, then Admin reviews and approves or rejects.</div>
  </div>
  <div class="actions">
    <a class="btn" href="<?= e(Response::url('/attendance')) ?>">Recent Logs</a>
    <a class="btn" href="<?= e(Response::url('/attendance/corrections')) ?>">Correction Requests</a>
    <a class="btn" href="<?= e(Response::url('/attendance/overtime')) ?>">Overtime Approvals</a>
  </div>
</div>

<div style="height:12px"></div>

<div class="card">
  <form method="get" action="<?= e(Response::url('/attendance/exceptions')) ?>">
    <div class="row">
      <?php if (!is_role('agency')): ?>
      <div>
        <label>Agency</label>
        <select class="input" name="agency_id">
          <option value="">-- select --</option>
          <?php foreach (($agencies ?? []) as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ((string)($agencyId ?? '') === (string)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?> (<?= e($a['building_name'] ?? '') ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>

      <div>
        <label>From</label>
        <input class="input" type="date" name="from" value="<?= e($from) ?>">
      </div>
      <div>
        <label>To</label>
        <input class="input" type="date" name="to" value="<?= e($to) ?>">
      </div>
      <div style="align-self:end;">
        <button class="btn primary" type="submit">Apply</button>
      </div>
    </div>
  </form>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="row" style="justify-content:space-between;">
    <div>
      <h2>Missing IN/OUT</h2>
      <div class="small">Showing up to 500 exceptions within date range.</div>
    </div>
  </div>

  <?php if (!$agencyId && !is_role('agency')): ?>
    <div class="small muted" style="margin-top:8px;">Select an agency to view exceptions.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table responsive-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Employee</th>
            <th>Employee No</th>
            <th>Position</th>
            <th>Time In</th>
            <th>Time Out</th>
            <th>Worked (min)</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (($exceptions ?? []) as $t): ?>
            <tr>
              <td data-label="Date"><?= e($t['work_date']) ?></td>
              <td data-label="Employee"><?= e(trim(($t['last_name'] ?? '').', '.($t['first_name'] ?? ''))) ?></td>
              <td data-label="Employee No"><?= e($t['employee_no'] ?? '-') ?></td>
              <td data-label="Position"><?= e($t['position'] ?? '-') ?></td>
              <td data-label="Time In"><?= e($t['time_in'] ?? '-') ?></td>
              <td data-label="Time Out"><?= e($t['time_out'] ?? '-') ?></td>
              <td data-label="Worked"><?= e((string)($t['minutes_worked'] ?? 0)) ?></td>
              <td data-label="Action">
                <?php if (is_role('admin','operator','agency')): ?>
                  <button
                    class="btn"
                    type="button"
                    data-open-correction
                    data-timesheet-id="<?= e((string)$t['id']) ?>"
                    data-employee-id="<?= e((string)$t['employee_id']) ?>"
                    data-work-date="<?= e((string)$t['work_date']) ?>"
                    data-current-in="<?= e((string)($t['time_in'] ?? '')) ?>"
                    data-current-out="<?= e((string)($t['time_out'] ?? '')) ?>"
                  >Request Fix</button>
                <?php else: ?>
                  <span class="small muted">View only</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>

          <?php if (empty($exceptions)): ?>
            <tr><td colspan="8" class="small muted">No exceptions found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Correction Request Modal -->
<div class="modal-overlay" id="correctionModal">
  <div class="modal">
    <div class="modal-head">
      <div>
        <div class="modal-title">Attendance Correction Request</div>
        <div class="small muted" id="correctionSub"></div>
      </div>
      <button type="button" class="icon-btn" id="correctionClose" aria-label="Close">✕</button>
    </div>

    <form method="post" action="<?= e(Response::url('/attendance/corrections/request')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
      <input type="hidden" name="timesheet_id" id="timesheet_id">
      <input type="hidden" name="employee_id" id="employee_id">
      <input type="hidden" name="work_date" id="work_date">
      <input type="hidden" name="from" value="<?= e($from) ?>">
      <input type="hidden" name="to" value="<?= e($to) ?>">
      <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">

      <div class="row">
        <div>
          <label>Corrected Time In (optional)</label>
          <input class="input" type="datetime-local" name="proposed_time_in" id="proposed_time_in">
          <div class="small muted">Current: <span id="current_in">-</span></div>
        </div>
        <div>
          <label>Corrected Time Out (optional)</label>
          <input class="input" type="datetime-local" name="proposed_time_out" id="proposed_time_out">
          <div class="small muted">Current: <span id="current_out">-</span></div>
        </div>
      </div>

      <label>Reason</label>
      <textarea class="input" name="reason" rows="3" placeholder="e.g. forgot to tap OUT, agency representative confirmed with supervisor."></textarea>

      <div style="height:10px"></div>
      <div class="actions" style="justify-content:flex-end;">
        <button class="btn" type="button" id="correctionCancel">Cancel</button>
        <button class="btn primary" type="submit">Submit Request</button>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  const modal = document.getElementById('correctionModal');
  const openBtns = document.querySelectorAll('[data-open-correction]');
  const closeBtn = document.getElementById('correctionClose');
  const cancelBtn = document.getElementById('correctionCancel');

  function openModal(btn){
    document.getElementById('timesheet_id').value = btn.dataset.timesheetId;
    document.getElementById('employee_id').value = btn.dataset.employeeId;
    document.getElementById('work_date').value = btn.dataset.workDate;

    document.getElementById('current_in').textContent = btn.dataset.currentIn || '-';
    document.getElementById('current_out').textContent = btn.dataset.currentOut || '-';

    document.getElementById('correctionSub').textContent = 'Timesheet #' + btn.dataset.timesheetId + ' • ' + btn.dataset.workDate;

    modal.classList.add('is-open');
  }
  function closeModal(){ modal.classList.remove('is-open'); }

  openBtns.forEach(b => b.addEventListener('click', ()=>openModal(b)));
  closeBtn && closeBtn.addEventListener('click', closeModal);
  cancelBtn && cancelBtn.addEventListener('click', closeModal);
  modal.addEventListener('click', (e)=>{ if(e.target === modal) closeModal(); });
})();
</script>