<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\View;

$rows = $rows ?? [];
$agencies = $agencies ?? [];
$employees = $employees ?? [];
$from = $from ?? date('Y-m-01');
$to = $to ?? date('Y-m-d');
$status = $status ?? 'pending_bu_head';
$agencyId = $agencyId ?? null;
$liveStatusText = $liveStatusText ?? 'Overtime request list refreshes every 10 seconds.';
?>
<div
  id="overtime-page"
  data-live-url="<?= e(Response::url('/attendance/overtime-live')) ?>"
  data-live-interval="10000"
  data-csrf="<?= e(CSRF::token()) ?>"
  data-from="<?= e($from) ?>"
  data-to="<?= e($to) ?>"
  data-status="<?= e((string)$status) ?>"
  data-agency-id="<?= e((string)($agencyId ?? '')) ?>"
>
<h1>Overtime Approvals</h1>

<div class="grid grid-2">
  <div class="card">
    <h2>Filter</h2>
    <form method="get" action="<?= e(Response::url('/attendance/overtime')) ?>">
      <?php if (!is_role('agency') && !empty($agencyId)): ?>
        <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
      <?php endif; ?>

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
      1. Generate attendance timesheets first<br>
      2. Sync OT here only when OT should be requested<br>
      3. Agency submits OT to BU Head<br>
      4. BU Head approves or declines<br>
      5. Payroll uses <b>approved OT only</b>
    </div>

    <div style="height:10px"></div>

    <?php if (is_role('admin','operator') && !empty($agencyId)): ?>
      <form method="post" action="<?= e(Response::url('/attendance/sync-overtime')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
        <input type="hidden" name="from" value="<?= e($from) ?>">
        <input type="hidden" name="to" value="<?= e($to) ?>">
        <button class="btn primary" type="submit">Sync OT Requests</button>
      </form>
      <div style="height:10px"></div>
    <?php endif; ?>

    <h2 style="margin-top:0;">Request List</h2>
    <div class="small" id="overtime-live-status-text"><?= e($liveStatusText) ?></div>
    <div style="height:8px"></div>
    <div class="small muted">Keep this page open to refresh the request list. It will not create OT requests automatically.</div>
  </div>
</div>

<?php if (is_role('agency')): ?>
  <div style="height:14px"></div>

  <div class="card">
    <h2 style="margin-top:0;">New OT Request</h2>
    <div class="small">File an overtime request for your employees when OT did not come from the synced attendance or scheduling flow.</div>

    <div style="height:10px"></div>

    <form method="post" action="<?= e(Response::url('/attendance/submit-overtime')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
      <input type="hidden" name="from" value="<?= e($from) ?>">
      <input type="hidden" name="to" value="<?= e($to) ?>">
      <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">

      <div class="grid grid-2">
        <div>
          <label>Employee</label>
          <select class="input" name="employee_id" required <?= empty($employees) ? 'disabled' : '' ?>>
            <option value="">-- select employee --</option>
            <?php foreach ($employees as $emp): ?>
              <option value="<?= e((string)$emp['id']) ?>">
                <?= e(trim((string)($emp['employee_name'] ?? ''))) ?>
                <?php if (!empty($emp['employee_no'])): ?>
                  - <?= e((string)$emp['employee_no']) ?>
                <?php endif; ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (empty($employees)): ?>
            <div class="small muted" style="margin-top:6px;">
              No employees available. Select or filter an agency first.
            </div>
          <?php endif; ?>
        </div>

        <div>
          <label>Work Date</label>
          <input class="input" type="date" name="work_date" value="<?= e($to) ?>" required>
        </div>
      </div>

      <div class="grid grid-2">
        <div>
          <label>Start Time</label>
          <input class="input" type="time" name="start_time" required>
        </div>

        <div>
          <label>End Time</label>
          <input class="input" type="time" name="end_time" required>
        </div>
      </div>

      <label>Reason</label>
      <textarea
        class="input"
        name="reason"
        rows="3"
        placeholder="Explain why overtime was needed..."
        required
      ></textarea>

      <div style="height:10px"></div>
      <button class="btn primary" type="submit" <?= empty($employees) ? 'disabled' : '' ?>>Submit OT Request</button>
    </form>
  </div>
<?php endif; ?>

<div style="height:14px"></div>

<div id="overtime-table-section">
  <?= View::capture('attendance/partials/overtime_table', [
    'rows' => $rows,
    'from' => $from,
    'to' => $to,
    'status' => $status,
    'agencyId' => $agencyId,
    'standaloneLayout' => true,
  ]) ?>
</div>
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

(function(){
  var page = document.getElementById('overtime-page');
  if (!page || !window.fetch || !window.URLSearchParams) return;

  var liveUrl = page.getAttribute('data-live-url') || '';
  var csrfToken = page.getAttribute('data-csrf') || '';
  var tableSection = document.getElementById('overtime-table-section');
  if (!liveUrl || !csrfToken || !tableSection) return;

  var interval = parseInt(page.getAttribute('data-live-interval') || '10000', 10);
  if (!Number.isFinite(interval) || interval < 5000) {
    interval = 10000;
  }

  var timerId = 0;
  var isLoading = false;

  function setLiveStatus(text) {
    var status = document.getElementById('overtime-live-status-text');
    if (status) {
      status.textContent = text;
    }
  }

  function schedule(delay) {
    window.clearTimeout(timerId);
    timerId = window.setTimeout(runPoll, delay);
  }

  function buildBody() {
    var params = new URLSearchParams();
    var from = page.getAttribute('data-from') || '';
    var to = page.getAttribute('data-to') || '';
    var status = page.getAttribute('data-status') || '';
    var agencyId = page.getAttribute('data-agency-id') || '';

    params.set('_csrf', csrfToken);
    if (from) params.set('from', from);
    if (to) params.set('to', to);
    params.set('status', status);
    if (agencyId) params.set('agency_id', agencyId);

    return params;
  }

  function applyPayload(payload) {
    if (!payload || typeof payload !== 'object' || !payload.sections || typeof payload.sections.table !== 'string') {
      throw new Error('Invalid OT live refresh payload.');
    }

    tableSection.innerHTML = payload.sections.table;

    if (payload.live_status_text) {
      setLiveStatus(String(payload.live_status_text));
    }
  }

  function runPoll() {
    var modal = document.getElementById('otRemarksModal');

    if (isLoading) {
      schedule(interval);
      return;
    }

    if (document.hidden) {
      schedule(interval);
      return;
    }

    if (modal && modal.style.display === 'flex') {
      schedule(interval);
      return;
    }

    isLoading = true;
    setLiveStatus('Refreshing OT request list...');

    fetch(liveUrl, {
      method: 'POST',
      cache: 'no-store',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: buildBody()
    })
      .then(function(response) {
        if (!response.ok) {
          throw new Error('Live OT refresh failed with status ' + response.status);
        }
        return response.json();
      })
      .then(function(payload) {
        applyPayload(payload);
      })
      .catch(function() {
        setLiveStatus('OT request list unavailable. Retrying...');
      })
      .finally(function() {
        isLoading = false;
        schedule(interval);
      });
  }

  document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
      schedule(1000);
    }
  });

  window.addEventListener('beforeunload', function() {
    window.clearTimeout(timerId);
  });

  schedule(1000);
})();
</script>
