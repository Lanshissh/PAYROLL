<?php
use App\Core\CSRF;
use App\Core\Response;

$rows = $rows ?? [];
$agencies = $agencies ?? [];
$from = $from ?? date('Y-m-01');
$to = $to ?? date('Y-m-d');
$status = $status ?? 'pending_bu_head';
$agencyId = $agencyId ?? null;
?>
<h1>Overtime Approvals</h1>

<div class="grid grid-2">
  <div class="card">
    <h2>Filter</h2>
    <form method="get" action="<?= e(Response::url('/attendance/overtime')) ?>">

      <?php if (is_role('admin','operator','bu_head')): ?>
        <div class="small muted" style="margin-bottom:10px;">Use the <strong>Agency</strong> control in the top bar to filter by agency.</div>
      <?php endif; ?>

      <div class="row">
        <div>
          <label>From</label>
          <input class="input" type="date" name="from" value="<?= e($from) ?>">
        </div>
        <div>
          <label>To</label>
          <input class="input" type="date" name="to" value="<?= e($to) ?>">
        </div>
      </div>

      <label>Status</label>
      <select class="input" name="status">
        <option value="pending_bu_head" <?= ($status === 'pending_bu_head') ? 'selected' : '' ?>>Pending BU Head</option>
        <option value="approved" <?= ($status === 'approved') ? 'selected' : '' ?>>Approved</option>
        <option value="declined" <?= ($status === 'declined') ? 'selected' : '' ?>>Declined</option>
        <option value="" <?= ($status === '' || $status === null) ? 'selected' : '' ?>>All</option>
      </select>

      <div style="height:10px"></div>
      <button class="btn primary" type="submit">Apply</button>
      <a class="btn" href="<?= e(Response::url('/attendance')) ?>">Back</a>
    </form>
  </div>

  <div class="card">
    <h2>How it works</h2>
    <div class="small">
      <b>Agency → BU Head → Payroll</b><br><br>
      1. OT comes from generated timesheets<br>
      2. Agency submits OT to BU Head<br>
      3. BU Head approves or declines<br>
      4. Payroll uses <b>approved OT only</b>
    </div>

    <div style="height:10px"></div>

    <?php if (is_role('admin','operator')): ?>
      <h2 style="margin-top:0;">Sync OT From Timesheets</h2>

      <form method="post" action="<?= e(Response::url('/attendance/sync-overtime')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Agency</label>
        <select class="input" name="agency_id" required>
          <option value="">-- select --</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ((string)($agencyId ?? '') === (string)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <div class="row">
          <div>
            <label>From</label>
            <input class="input" type="date" name="from" value="<?= e($from) ?>">
          </div>
          <div>
            <label>To</label>
            <input class="input" type="date" name="to" value="<?= e($to) ?>">
          </div>
        </div>

        <div style="height:10px"></div>
        <button class="btn primary" type="submit">Sync OT</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <h2>Overtime Requests</h2>

  <table class="table responsive-table">
    <thead>
      <tr>
        <th>Date</th>
        <th>Employee</th>
        <th>OT (min)</th>
        <th>Approved</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>

    <tbody>
    <?php foreach ($rows as $r): ?>
      <?php
        $st = (string)($r['status'] ?? 'pending_bu_head');

        $isPending = $st === 'pending_bu_head';
        $canSubmit = is_role('agency','admin') && $isPending;
        $canApprove = is_role('bu_head','admin') && $isPending;
      ?>
      <tr>
        <td data-label="Date"><?= e($r['work_date'] ?? '') ?></td>
        <td data-label="Employee"><?= e(trim(($r['last_name'] ?? '').', '.($r['first_name'] ?? ''))) ?></td>
        <td data-label="OT (min)"><?= e((string)($r['minutes_ot'] ?? 0)) ?></td>
        <td data-label="Approved"><?= e((string)($r['approved_minutes'] ?? 0)) ?></td>
        <td data-label="Status"><?= e($st) ?></td>

        <td data-label="Action">
          <?php if ($canSubmit): ?>
            <form method="post" action="<?= e(Response::url('/attendance/review-overtime')) ?>">
              <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
              <input type="hidden" name="id" value="<?= e((string)$r['id']) ?>">
              <input type="hidden" name="action" value="submit">
              <input type="hidden" name="from" value="<?= e($from) ?>">
              <input type="hidden" name="to" value="<?= e($to) ?>">
              <input type="hidden" name="status" value="<?= e($status) ?>">
              <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">
              <button class="btn" type="submit">Submit to BU Head</button>
            </form>
          <?php endif; ?>

          <?php if ($canApprove): ?>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button
                class="btn primary"
                type="button"
                onclick="openOtRemarksModal('approve', '<?= e((string)$r['id']) ?>')"
              >
                Approve
              </button>

              <button
                class="btn"
                type="button"
                onclick="openOtRemarksModal('decline', '<?= e((string)$r['id']) ?>')"
              >
                Decline
              </button>
            </div>
          <?php endif; ?>

          <?php if (!$canSubmit && !$canApprove): ?>
            <span class="small muted">View only</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>

    <?php if (empty($rows)): ?>
      <tr>
        <td colspan="6" class="small muted">No overtime requests found.</td>
      </tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<div id="otRemarksModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:9999; align-items:center; justify-content:center; padding:16px;">
  <div class="card" style="width:100%; max-width:520px; margin:0;">
    <h2 id="otRemarksModalTitle" style="margin-top:0;">OT Remarks</h2>

    <form method="post" action="<?= e(Response::url('/attendance/review-overtime')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
      <input type="hidden" name="id" id="otRemarksId" value="">
      <input type="hidden" name="action" id="otRemarksAction" value="">
      <input type="hidden" name="from" value="<?= e($from) ?>">
      <input type="hidden" name="to" value="<?= e($to) ?>">
      <input type="hidden" name="status" value="<?= e($status) ?>">
      <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">

      <label for="otRemarksText">Remarks</label>
      <textarea
        class="input"
        id="otRemarksText"
        name="remarks"
        rows="4"
        placeholder="Enter remarks..."
        required
      ></textarea>

      <div style="height:12px"></div>

      <div style="display:flex; gap:8px; justify-content:flex-end; flex-wrap:wrap;">
        <button class="btn" type="button" onclick="closeOtRemarksModal()">Cancel</button>
        <button class="btn primary" type="submit" id="otRemarksSubmitBtn">Submit</button>
      </div>
    </form>
  </div>
</div>

<script>
function openOtRemarksModal(action, id) {
  var modal = document.getElementById('otRemarksModal');
  var actionInput = document.getElementById('otRemarksAction');
  var idInput = document.getElementById('otRemarksId');
  var title = document.getElementById('otRemarksModalTitle');
  var submitBtn = document.getElementById('otRemarksSubmitBtn');
  var remarks = document.getElementById('otRemarksText');

  actionInput.value = action;
  idInput.value = id;
  remarks.value = '';

  if (action === 'approve') {
    title.textContent = 'Approve Overtime';
    submitBtn.textContent = 'Approve';
    remarks.placeholder = 'Enter approval remarks...';
  } else {
    title.textContent = 'Decline Overtime';
    submitBtn.textContent = 'Decline';
    remarks.placeholder = 'Enter decline remarks...';
  }

  modal.style.display = 'flex';
  setTimeout(function () {
    remarks.focus();
  }, 50);
}

function closeOtRemarksModal() {
  var modal = document.getElementById('otRemarksModal');
  modal.style.display = 'none';
}

document.addEventListener('keydown', function (event) {
  if (event.key === 'Escape') {
    closeOtRemarksModal();
  }
});

document.getElementById('otRemarksModal').addEventListener('click', function (event) {
  if (event.target === this) {
    closeOtRemarksModal();
  }
});
</script>