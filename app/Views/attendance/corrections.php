<?php
use App\Core\CSRF;
use App\Core\Response;

$u = current_user();
?>
<h1>Attendance Correction Requests</h1>

<div class="row" style="justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap;">
  <div class="small muted">Agency, operator, or admin can submit correction requests for employee attendance. Admin approves or rejects. All actions are audit-logged.</div>
  <div class="actions">
    <a class="btn" href="<?= e(Response::url('/attendance')) ?>">Recent Logs</a>
    <a class="btn" href="<?= e(Response::url('/attendance/exceptions')) ?>">Attendance Exceptions</a>
    <a class="btn" href="<?= e(Response::url('/attendance/overtime')) ?>">Overtime Approvals</a>
  </div>
</div>

<div style="height:12px"></div>

<div class="card">
  <form method="get" action="<?= e(Response::url('/attendance/corrections')) ?>">
    <div class="row">
      <?php if (in_array(($u['role'] ?? ''), ['admin','bu_head'], true)): ?>
      <div>
        <label>Agency</label>
        <select class="input" name="agency_id">
          <option value="">-- all --</option>
          <?php foreach (($agencies ?? []) as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ((string)($agencyId ?? '') === (string)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?> (<?= e($a['building_name'] ?? '') ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>

      <div>
        <label>Status</label>
        <select class="input" name="status">
          <?php foreach (['pending','approved','rejected'] as $st): ?>
            <option value="<?= e($st) ?>" <?= ($status === $st) ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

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
  <h2>Requests</h2>
  <div class="small">Showing up to 500 records.</div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Date</th>
          <th>Employee</th>
          <th>Agency</th>
          <th>Original</th>
          <th>Proposed</th>
          <th>Status</th>
          <th>Requested By</th>
          <th>Reviewed By</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($rows ?? []) as $r): ?>
          <tr>
            <td data-label="ID">#<?= e((string)$r['id']) ?></td>
            <td data-label="Date"><?= e($r['work_date']) ?></td>
            <td data-label="Employee"><?= e(trim(($r['last_name'] ?? '').', '.($r['first_name'] ?? ''))) ?> <span class="muted small">(<?= e($r['employee_no'] ?? '-') ?>)</span></td>
            <td data-label="Agency"><?= e($r['agency_name'] ?? '-') ?></td>
            <td data-label="Original">
              <div class="small">IN: <?= e($r['original_time_in'] ?? '-') ?></div>
              <div class="small">OUT: <?= e($r['original_time_out'] ?? '-') ?></div>
            </td>
            <td data-label="Proposed">
              <div class="small">IN: <?= e($r['proposed_time_in'] ?? '-') ?></div>
              <div class="small">OUT: <?= e($r['proposed_time_out'] ?? '-') ?></div>
            </td>
            <td data-label="Status">
              <span class="badge"><?= e($r['status']) ?></span>
              <?php if (($r['status'] ?? '') === 'approved'): ?>
                <div class="small muted">Applied: <?= e($r['applied_at'] ?? '-') ?></div>
              <?php endif; ?>
            </td>
            <td data-label="Requested By">
              <div class="small"><b><?= e($r['requested_by_name'] ?? '-') ?></b></div>
              <div class="small muted"><?= e($r['requested_at'] ?? '-') ?></div>
            </td>
            <td data-label="Reviewed By">
              <div class="small"><b><?= e($r['reviewed_by_name'] ?? '-') ?></b></div>
              <div class="small muted"><?= e($r['reviewed_at'] ?? '-') ?></div>
            </td>
            <td data-label="Action">
              <?php if (is_role('admin') && ($r['status'] ?? '') === 'pending'): ?>
                <button class="btn primary" type="button"
                  data-review
                  data-id="<?= e((string)$r['id']) ?>"
                  data-action="approve"
                >Approve</button>
                <button class="btn danger" type="button"
                  data-review
                  data-id="<?= e((string)$r['id']) ?>"
                  data-action="reject"
                >Reject</button>
              <?php else: ?>
                <span class="small muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>

        <?php if (empty($rows)): ?>
          <tr><td colspan="10" class="small muted">No requests found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Review Modal -->
<div class="modal-overlay" id="reviewModal">
  <div class="modal">
    <div class="modal-head">
      <div>
        <div class="modal-title" id="reviewTitle">Review Request</div>
        <div class="small muted" id="reviewSub"></div>
      </div>
      <button type="button" class="icon-btn" id="reviewClose" aria-label="Close">✕</button>
    </div>

    <form method="post" action="<?= e(Response::url('/attendance/corrections/review')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
      <input type="hidden" name="id" id="review_id">
      <input type="hidden" name="action" id="review_action">

      <input type="hidden" name="from" value="<?= e($from) ?>">
      <input type="hidden" name="to" value="<?= e($to) ?>">
      <input type="hidden" name="status" value="<?= e($status) ?>">
      <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">

      <label>Notes (optional)</label>
      <textarea class="input" name="notes" rows="3" placeholder="Optional notes for this decision..."></textarea>

      <div style="height:10px"></div>
      <div class="actions" style="justify-content:flex-end;">
        <button class="btn" type="button" id="reviewCancel">Cancel</button>
        <button class="btn primary" type="submit" id="reviewSubmit">Submit</button>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  const modal = document.getElementById('reviewModal');
  const btns = document.querySelectorAll('[data-review]');
  const closeBtn = document.getElementById('reviewClose');
  const cancelBtn = document.getElementById('reviewCancel');

  function openModal(btn){
    const id = btn.dataset.id;
    const act = btn.dataset.action;

    document.getElementById('review_id').value = id;
    document.getElementById('review_action').value = act;

    document.getElementById('reviewTitle').textContent = (act === 'approve' ? 'Approve' : 'Reject') + ' Request';
    document.getElementById('reviewSub').textContent = 'Request #' + id;

    const submit = document.getElementById('reviewSubmit');
    submit.classList.remove('danger');
    if (act === 'reject') submit.classList.add('danger');

    modal.classList.add('is-open');
  }
  function closeModal(){ modal.classList.remove('is-open'); }

  btns.forEach(b => b.addEventListener('click', ()=>openModal(b)));
  closeBtn && closeBtn.addEventListener('click', closeModal);
  cancelBtn && cancelBtn.addEventListener('click', closeModal);
  modal.addEventListener('click', (e)=>{ if(e.target === modal) closeModal(); });
})();
</script>