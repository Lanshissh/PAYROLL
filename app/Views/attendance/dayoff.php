<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\View;

$rows = $rows ?? [];
$status = $status ?? 'pending';
$agencies = $agencies ?? [];
$agencyId = $agencyId ?? null;
$employees = $employees ?? [];
$liveStatusText = $liveStatusText ?? 'Day-off request list refreshes every 10 seconds.';

$statusValue = (string)$status;
$totalRequests = count($rows);
$pendingCount = 0;
$approvedCount = 0;
$declinedCount = 0;

foreach ($rows as $row) {
  $rowStatus = strtolower((string)($row['status'] ?? 'pending'));

  if ($rowStatus === 'approved') {
    $approvedCount++;
  } elseif ($rowStatus === 'declined') {
    $declinedCount++;
  } else {
    $pendingCount++;
  }
}

$selectedStatusLabel = match ($statusValue) {
  'approved' => 'Approved',
  'declined' => 'Declined',
  'pending' => 'Pending BU Head',
  default => 'All statuses',
};

$selectedAgencyName = is_role('agency') ? 'My Agency' : 'All accessible agencies';
foreach ($agencies as $agencyRow) {
  if ((int)($agencyRow['id'] ?? 0) !== (int)($agencyId ?? 0)) {
    continue;
  }

  $selectedAgencyName = trim((string)($agencyRow['name'] ?? ''));
  if (!empty($agencyRow['building_name'])) {
    $selectedAgencyName .= ' (' . (string)$agencyRow['building_name'] . ')';
  }
  break;
}

$showFilterCard = is_role('admin');
$employeeCount = count($employees);
$viewerReminder = null;
if ($totalRequests <= 0) {
  $viewerReminder = [
    'tone' => 'empty',
    'title' => 'No day-off requests in this viewer',
    'body' => 'Open the day-off viewer anytime to inspect requests once the agency files them.',
  ];
} elseif ($pendingCount > 0) {
  $viewerReminder = [
    'tone' => 'pending',
    'title' => 'Day-off requests are waiting for BU Head review',
    'body' => $pendingCount . ' request(s) are queued for approval or decline.',
  ];
} elseif ($declinedCount > 0) {
  $viewerReminder = [
    'tone' => 'declined',
    'title' => 'Some day-off requests were declined',
    'body' => $declinedCount . ' request(s) were declined and the current schedule stays unchanged.',
  ];
} else {
  $viewerReminder = [
    'tone' => 'approved',
    'title' => 'Day-off requests are already approved',
    'body' => $approvedCount . ' request(s) already updated the approved rest-day arrangement.',
  ];
}
?>

<?= View::capture('attendance/partials/approval_dashboard_styles', ['standaloneLayout' => true]) ?>

<div
  id="dayoff-page"
  class="approval-page"
  data-live-url="<?= e(Response::url('/attendance/dayoff-live')) ?>"
  data-live-interval="10000"
  data-csrf="<?= e(CSRF::token()) ?>"
  data-status="<?= e($statusValue) ?>"
  data-agency-id="<?= e((string)($agencyId ?? '')) ?>"
>
  <section class="approval-hero<?= $showFilterCard ? '' : ' approval-hero--single' ?>" aria-labelledby="dayoff-page-title">
    <div class="card approval-hero-card">
      <div class="approval-hero-content">
        <p class="approval-kicker">Timekeeping Workflow</p>
        <h1 id="dayoff-page-title">Day-off Approvals</h1>
        <p class="approval-hero-lead">
          Review, approve, and track day-off change requests with the same clean approval flow used in Overtime.
          Approved requests update the employee's approved rest-day arrangement.
        </p>

        <div class="approval-process-grid" aria-label="Day-off approval flow">
          <div class="approval-process-step">
            <span class="approval-process-step-num">1</span>
            <strong>Agency files request</strong>
            <span>Agency chooses the employee, requested rest days, and the effective date.</span>
          </div>
          <div class="approval-process-step">
            <span class="approval-process-step-num">2</span>
            <strong>BU Head reviews</strong>
            <span>Approval or decline requires remarks for a clean audit trail.</span>
          </div>
          <div class="approval-process-step">
            <span class="approval-process-step-num">3</span>
            <strong>Schedule is updated</strong>
            <span>Approved requests update the employee record with the new rest-day schedule.</span>
          </div>
        </div>

        <div class="approval-summary-grid">
          <div class="approval-mini-stat">
            <b><?= e((string)$totalRequests) ?></b>
            <span>Total</span>
          </div>
          <div class="approval-mini-stat">
            <b><?= e((string)$pendingCount) ?></b>
            <span>For Review</span>
          </div>
          <div class="approval-mini-stat">
            <b><?= e((string)$approvedCount) ?></b>
            <span>Approved</span>
          </div>
          <div class="approval-mini-stat">
            <b><?= e((string)$declinedCount) ?></b>
            <span>Declined</span>
          </div>
        </div>
      </div>
    </div>

    <?php if ($showFilterCard): ?>
      <aside class="card approval-filter-card">
        <p class="approval-kicker">Request Scope</p>
        <h2>Filter Requests</h2>

        <div class="approval-status-strip" aria-label="Current filter summary">
          <span class="approval-badge primary"><?= e($selectedStatusLabel) ?></span>
          <span class="approval-badge muted"><?= e($selectedAgencyName) ?></span>
        </div>

        <form class="approval-filter-form" method="get" action="<?= e(Response::url('/attendance/dayoff')) ?>">
          <?php if (is_role('admin','bu_head')): ?>
            <div class="approval-filter-note">
              Use the <strong>Agency</strong> control in the top bar to focus this board on one agency.
            </div>
          <?php endif; ?>

          <?php if (!empty($agencyId)): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
          <?php endif; ?>

          <div>
            <label>Status</label>
            <select class="input" name="status">
              <option value="pending" <?= $statusValue === 'pending' ? 'selected' : '' ?>>Pending BU Head</option>
              <option value="approved" <?= $statusValue === 'approved' ? 'selected' : '' ?>>Approved</option>
              <option value="declined" <?= $statusValue === 'declined' ? 'selected' : '' ?>>Declined</option>
              <option value="" <?= $statusValue === '' ? 'selected' : '' ?>>All</option>
            </select>
          </div>

          <div class="approval-actions-row">
            <button class="btn primary" type="submit">Apply Filter</button>
            <a class="btn" href="<?= e(Response::url('/attendance/dayoff')) ?>">Clear</a>
            <a class="btn" href="<?= e(Response::url('/attendance')) ?>">Back</a>
          </div>
        </form>
      </aside>
    <?php endif; ?>
  </section>

  <?php if (is_role('admin','agency')): ?>
    <section class="card approval-request-card">
      <div class="approval-section-title">
        <div>
          <p class="approval-kicker">Manual Filing</p>
          <h2>New Change Day-off Request</h2>
          <p>File a change day-off request for employees who need a new approved rest-day schedule.</p>
        </div>
        <div class="approval-request-cta">
          <span class="approval-badge primary"><?= is_role('admin') ? 'Admin Request' : 'Agency Request' ?></span>
          <button class="btn primary approval-request-launch" type="button" onclick="openDayoffRequestModal()" <?= empty($employees) ? 'disabled' : '' ?>>Request Day-off</button>
        </div>
      </div>

      <div class="approval-note">
        Use the <strong>Request Day-off</strong> button to open the day-off filing form in a modal.
        <?php if (empty($employees)): ?>
          Use the <strong>Agency</strong> control in the top bar first so the employee list can load.
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <section class="card approval-browser-card">
    <div class="approval-section-title">
      <div>
        <h2 style="margin:0 0 6px;">Day-off Request Viewer</h2>
        <div class="small">Open one viewer modal to inspect day-off requests and review decisions without keeping the list on the dashboard.</div>
      </div>
      <span class="approval-badge primary"><?= e((string)$totalRequests) ?> Requests</span>
    </div>

    <div class="approval-browser-surface">
      <div class="approval-browser-copy">
        <div>
          <div class="small">Current Request Context</div>
          <strong style="font-size:20px; line-height:1.2;"><?= e($selectedAgencyName) ?></strong>
        </div>

        <div class="approval-browser-meta">
          <span class="approval-badge"><?= e('Status: ' . $selectedStatusLabel) ?></span>
          <span class="approval-badge"><?= e((string)$totalRequests) ?> Requests</span>
          <span class="approval-badge primary"><?= e((string)$pendingCount) ?> Pending Review</span>
          <span class="approval-badge muted"><?= e((string)$employeeCount) ?> Employees Loaded</span>
        </div>
      </div>

      <button class="btn primary approval-browser-open" type="button" onclick="openDayoffViewerModal()">Open Day-off Request Viewer</button>
    </div>

    <div class="approval-browser-dashboard">
      <div class="approval-browser-dashboard-card is-pending">
        <div class="small">Pending Requests</div>
        <div class="approval-browser-dashboard-value"><?= e((string)$pendingCount) ?></div>
        <div class="small">Requests already filed and waiting for BU Head review.</div>
      </div>

      <div class="approval-browser-dashboard-card is-approved">
        <div class="small">Approved Requests</div>
        <div class="approval-browser-dashboard-value"><?= e((string)$approvedCount) ?></div>
        <div class="small">Approved requests that already updated the employee rest-day schedule.</div>
      </div>

      <div class="approval-browser-dashboard-card is-declined">
        <div class="small">Declined Requests</div>
        <div class="approval-browser-dashboard-value"><?= e((string)$declinedCount) ?></div>
        <div class="small">Declined requests that keep the current rest-day schedule unchanged.</div>
      </div>

      <div class="approval-browser-dashboard-card is-total">
        <div class="small">Total Requests</div>
        <div class="approval-browser-dashboard-value"><?= e((string)$totalRequests) ?></div>
        <div class="small">All day-off requests currently visible inside this viewer scope.</div>
      </div>
    </div>

    <?php if ($viewerReminder !== null): ?>
      <div class="approval-browser-reminder is-<?= e((string)($viewerReminder['tone'] ?? 'empty')) ?>">
        <div class="small">Reminder Dashboard</div>
        <strong><?= e((string)($viewerReminder['title'] ?? 'Day-off reminder')) ?></strong>
        <div class="small"><?= e((string)($viewerReminder['body'] ?? '')) ?></div>
      </div>
    <?php endif; ?>

    <div class="field-hint">
      Open the day-off viewer first, then use the actions inside it to approve or decline day-off requests.
    </div>
  </section>
</div>

<?php if (is_role('admin','agency')): ?>
  <div id="dayoffRequestModal" class="modal-overlay approval-modal approval-modal--request" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="dayoffRequestModalTitle">
    <div class="modal">
      <div class="modal-header">
        <div>
          <p class="approval-kicker">Manual Filing</p>
          <h2 id="dayoffRequestModalTitle">Request Day-off</h2>
        </div>
        <button class="modal-close" type="button" aria-label="Close day-off request modal" onclick="closeDayoffRequestModal()">&times;</button>
      </div>

      <form class="approval-request-form" method="post" action="<?= e(Response::url('/attendance/submit-dayoff')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="status" value="<?= e($statusValue !== '' ? $statusValue : 'pending') ?>">

        <div class="modal-body">
          <?php if (is_role('admin')): ?>
            <div>
              <label for="dayoffRequestAgency">Agency</label>
              <select class="input" id="dayoffRequestAgency" name="agency_id" required>
                <option value="">-- select agency --</option>
                <?php foreach ($agencies as $agencyRow): ?>
                  <option value="<?= e((string)$agencyRow['id']) ?>" <?= ((string)$agencyId === (string)$agencyRow['id']) ? 'selected' : '' ?>>
                    <?= e((string)($agencyRow['name'] ?? '')) ?><?php if (!empty($agencyRow['building_name'])): ?> (<?= e((string)$agencyRow['building_name']) ?>)<?php endif; ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="small muted" style="margin-top:6px;">
                Use the top-bar Agency control first if you need this page to load employees for another agency.
              </div>
            </div>
          <?php elseif (!empty($agencyId)): ?>
            <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
          <?php endif; ?>

          <div class="approval-form-grid">
            <div>
              <label for="dayoffRequestEmployee">Employee</label>
              <select class="input" id="dayoffRequestEmployee" name="employee_id" required <?= empty($employees) ? 'disabled' : '' ?>>
                <option value="">-- select employee --</option>
                <?php foreach ($employees as $emp): ?>
                  <option value="<?= e((string)$emp['id']) ?>" data-rest-days="<?= e((string)($emp['rest_days'] ?? '')) ?>">
                    <?= e(trim((string)($emp['employee_name'] ?? ''))) ?>
                    <?php if (!empty($emp['employee_no'])): ?>
                      - <?= e((string)$emp['employee_no']) ?>
                    <?php endif; ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php if (empty($employees)): ?>
                <div class="small muted" style="margin-top:6px;">No employees available for this scope yet.</div>
              <?php endif; ?>
            </div>

            <div>
              <label for="dayoffRequestCurrentRestDays">Current Rest Days</label>
              <input class="input" id="dayoffRequestCurrentRestDays" name="current_rest_days" placeholder="Example: Sat,Sun" readonly>
            </div>
          </div>

          <div class="approval-form-grid">
            <div>
              <label for="dayoffRequestRestDays">Requested Rest Days</label>
              <input class="input" id="dayoffRequestRestDays" name="requested_rest_days" placeholder="Example: Mon,Tue" required>
            </div>

            <div>
              <label for="dayoffRequestEffectiveDate">Effective Date</label>
              <input class="input" id="dayoffRequestEffectiveDate" type="date" name="effective_date" required>
            </div>
          </div>

          <div>
            <label for="dayoffRequestRemarks">Remarks / Reason</label>
            <textarea class="input" id="dayoffRequestRemarks" name="remarks" rows="4" placeholder="Add the reason for the requested day-off change..." required></textarea>
          </div>
        </div>

        <div class="modal-actions">
          <button class="btn" type="button" onclick="closeDayoffRequestModal()">Cancel</button>
          <button class="btn primary" type="submit" <?= empty($employees) ? 'disabled' : '' ?>>Submit Day-off Request</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<div id="dayoffViewerModal" class="modal-overlay approval-modal approval-modal--viewer" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="dayoffViewerModalTitle">
  <div class="modal">
    <div class="modal-header">
      <div>
        <p class="approval-kicker">Request Viewer</p>
        <h2 id="dayoffViewerModalTitle">Day-off Requests</h2>
      </div>
      <button class="modal-close" type="button" aria-label="Close day-off viewer modal" onclick="closeDayoffViewerModal()">&times;</button>
    </div>

    <div class="modal-body">
      <div id="dayoff-table-section">
        <?= View::capture('attendance/partials/dayoff_table', [
          'rows' => $rows,
          'status' => $statusValue,
          'agencyId' => $agencyId,
          'liveStatusText' => $liveStatusText,
          'standaloneLayout' => true,
        ]) ?>
      </div>
    </div>
  </div>
</div>

<div id="dayoffRemarksModal" class="modal-overlay approval-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="dayoffRemarksModalTitle">
  <div class="modal">
    <div class="modal-header">
      <div>
        <p class="approval-kicker">Review Decision</p>
        <h2 id="dayoffRemarksModalTitle">Day-off Remarks</h2>
      </div>
      <button class="modal-close" type="button" aria-label="Close day-off remarks modal" onclick="closeDayoffRemarksModal()">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/attendance/review-dayoff')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
      <input type="hidden" name="id" id="dayoffRemarksId" value="">
      <input type="hidden" name="action" id="dayoffRemarksAction" value="">
      <input type="hidden" name="status" value="<?= e($statusValue !== '' ? $statusValue : 'pending') ?>">
      <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">

      <div class="modal-body">
        <label for="dayoffRemarksText">Remarks</label>
        <textarea class="input" id="dayoffRemarksText" name="remarks" rows="4" placeholder="Enter remarks, minimum 5 words." required></textarea>
        <div class="small muted" style="margin-top:8px;">Approval and decline remarks must contain at least 5 words.</div>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" onclick="closeDayoffRemarksModal()">Cancel</button>
        <button class="btn primary" type="submit" id="dayoffRemarksSubmitBtn">Submit</button>
      </div>
    </form>
  </div>
</div>

<script>
function syncDayoffCurrentRestDays() {
  var employeeSelect = document.getElementById('dayoffRequestEmployee');
  var currentRestDaysInput = document.getElementById('dayoffRequestCurrentRestDays');

  if (!employeeSelect || !currentRestDaysInput) {
    return;
  }

  var option = employeeSelect.options[employeeSelect.selectedIndex];
  currentRestDaysInput.value = option ? (option.getAttribute('data-rest-days') || '') : '';
}

function openDayoffViewerModal() {
  var modal = document.getElementById('dayoffViewerModal');
  if (!modal) return;
  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');
}

function closeDayoffViewerModal() {
  var modal = document.getElementById('dayoffViewerModal');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
}

function openDayoffRequestModal() {
  var modal = document.getElementById('dayoffRequestModal');
  if (!modal) return;

  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');
  syncDayoffCurrentRestDays();

  window.setTimeout(function () {
    var firstField = document.getElementById('dayoffRequestAgency')
      || document.getElementById('dayoffRequestEmployee')
      || document.getElementById('dayoffRequestRestDays')
      || modal.querySelector('input, select, textarea, button');

    if (firstField && !firstField.disabled) {
      firstField.focus();
    }
  }, 50);
}

function closeDayoffRequestModal() {
  var modal = document.getElementById('dayoffRequestModal');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
}

function openDayoffRemarksModal(action, id) {
  var modal = document.getElementById('dayoffRemarksModal');
  var actionInput = document.getElementById('dayoffRemarksAction');
  var idInput = document.getElementById('dayoffRemarksId');
  var title = document.getElementById('dayoffRemarksModalTitle');
  var submitBtn = document.getElementById('dayoffRemarksSubmitBtn');
  var remarks = document.getElementById('dayoffRemarksText');

  actionInput.value = action;
  idInput.value = id;
  remarks.value = '';
  submitBtn.classList.remove('primary', 'danger');

  if (action === 'approve') {
    title.textContent = 'Approve Day-off Request';
    submitBtn.textContent = 'Approve';
    submitBtn.classList.add('primary');
    remarks.placeholder = 'Enter approval remarks, minimum 5 words.';
  } else {
    title.textContent = 'Decline Day-off Request';
    submitBtn.textContent = 'Decline';
    submitBtn.classList.add('danger');
    remarks.placeholder = 'Enter decline remarks, minimum 5 words.';
  }

  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');

  window.setTimeout(function () {
    remarks.focus();
  }, 50);
}

function closeDayoffRemarksModal() {
  var modal = document.getElementById('dayoffRemarksModal');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
}

document.addEventListener('keydown', function (event) {
  if (event.key === 'Escape') {
    closeDayoffViewerModal();
    closeDayoffRequestModal();
    closeDayoffRemarksModal();
  }
});

[
  { id: 'dayoffViewerModal', close: closeDayoffViewerModal },
  { id: 'dayoffRequestModal', close: closeDayoffRequestModal },
  { id: 'dayoffRemarksModal', close: closeDayoffRemarksModal }
].forEach(function (item) {
  var modal = document.getElementById(item.id);
  if (!modal) return;
  modal.addEventListener('click', function (event) {
    if (event.target === modal) {
      item.close();
    }
  });
});

var dayoffEmployeeSelect = document.getElementById('dayoffRequestEmployee');
if (dayoffEmployeeSelect) {
  dayoffEmployeeSelect.addEventListener('change', syncDayoffCurrentRestDays);
  syncDayoffCurrentRestDays();
}

(function () {
  var page = document.getElementById('dayoff-page');
  if (!page || !window.fetch || !window.URLSearchParams) return;

  var liveUrl = page.getAttribute('data-live-url') || '';
  var csrfToken = page.getAttribute('data-csrf') || '';
  var tableSection = document.getElementById('dayoff-table-section');
  if (!liveUrl || !csrfToken || !tableSection) return;

  var interval = parseInt(page.getAttribute('data-live-interval') || '10000', 10);
  if (!Number.isFinite(interval) || interval < 5000) {
    interval = 10000;
  }

  var timerId = 0;
  var isLoading = false;

  function setLiveStatus(text) {
    var statusText = document.getElementById('dayoff-live-status-text');
    if (statusText) {
      statusText.textContent = text;
    }
  }

  function schedule(delay) {
    window.clearTimeout(timerId);
    timerId = window.setTimeout(runPoll, delay);
  }

  function buildBody() {
    var params = new URLSearchParams();
    var status = page.getAttribute('data-status') || '';
    var agencyId = page.getAttribute('data-agency-id') || '';

    params.set('_csrf', csrfToken);
    params.set('status', status);
    if (agencyId) params.set('agency_id', agencyId);

    return params;
  }

  function applyPayload(payload) {
    if (!payload || typeof payload !== 'object' || !payload.sections || typeof payload.sections.table !== 'string') {
      throw new Error('Invalid day-off live refresh payload.');
    }

    tableSection.innerHTML = payload.sections.table;

    if (payload.live_status_text) {
      setLiveStatus(String(payload.live_status_text));
    }
  }

  function hasBlockingModal() {
    var requestModal = document.getElementById('dayoffRequestModal');
    var remarksModal = document.getElementById('dayoffRemarksModal');

    return (requestModal && requestModal.classList.contains('is-open'))
      || (remarksModal && remarksModal.classList.contains('is-open'));
  }

  function runPoll() {
    if (isLoading) {
      schedule(interval);
      return;
    }

    if (document.hidden || hasBlockingModal()) {
      schedule(interval);
      return;
    }

    isLoading = true;
    setLiveStatus('Refreshing day-off request list...');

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
      .then(function (response) {
        if (!response.ok) {
          throw new Error('Live day-off refresh failed with status ' + response.status);
        }
        return response.json();
      })
      .then(function (payload) {
        applyPayload(payload);
      })
      .catch(function () {
        setLiveStatus('Day-off request list unavailable. Retrying...');
      })
      .finally(function () {
        isLoading = false;
        schedule(interval);
      });
  }

  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) {
      schedule(1000);
    }
  });

  window.addEventListener('beforeunload', function () {
    window.clearTimeout(timerId);
  });

  schedule(1000);
})();
</script>
