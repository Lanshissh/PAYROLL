<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\View;

$rows = $rows ?? [];
$status = $status ?? '';
$from = trim((string)($from ?? ''));
$to = trim((string)($to ?? ''));
$agencies = $agencies ?? [];
$agencyId = $agencyId ?? null;
$employees = $employees ?? [];
$liveStatusText = $liveStatusText ?? 'Reliever request list updates live when requests change.';

$statusValue = (string)$status;
$isAgencyRequestMode = is_role('agency');
$viewerRequestCount = count($rows);
$statusCounts = $statusCounts ?? [];

if (array_key_exists('total', $statusCounts)) {
  $totalRequests = (int)($statusCounts['total'] ?? 0);
  $pendingCount = (int)($statusCounts['pending'] ?? 0);
  $approvedCount = (int)($statusCounts['approved'] ?? 0);
  $declinedCount = (int)($statusCounts['declined'] ?? 0);
} else {
  $totalRequests = $viewerRequestCount;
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
}

$selectedStatusLabel = match ($statusValue) {
  'approved' => 'Approved',
  'declined' => 'Declined',
  'pending' => 'Pending BU Head',
  default => 'All statuses',
};

$fromTime = strtotime((string)$from);
$toTime = strtotime((string)$to);
if ($fromTime !== false && $toTime !== false) {
  $periodLabel = date('M d, Y', $fromTime) . ' to ' . date('M d, Y', $toTime);
} elseif ($fromTime !== false) {
  $periodLabel = 'From ' . date('M d, Y', $fromTime);
} elseif ($toTime !== false) {
  $periodLabel = 'Until ' . date('M d, Y', $toTime);
} else {
  $periodLabel = 'All dates';
}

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

$showFilterCard = false;
$employeeCount = count($employees);
$buildRelieverStatusUrl = static function (string $targetStatus) use ($from, $to, $agencyId): string {
  $query = [];

  if ($targetStatus !== '') {
    $query['status'] = $targetStatus;
  }

  if (trim((string)$from) !== '') {
    $query['from'] = (string)$from;
  }

  if (trim((string)$to) !== '') {
    $query['to'] = (string)$to;
  }

  if (!empty($agencyId)) {
    $query['agency_id'] = (string)$agencyId;
  }

  return Response::url('/attendance/reliever' . (!empty($query) ? '?' . http_build_query($query) : ''));
};

$viewerReminder = null;
if ($totalRequests <= 0) {
  $viewerReminder = [
    'tone' => 'empty',
    'title' => 'No reliever requests in this viewer',
    'body' => 'Open the reliever viewer anytime to inspect requests once the agency files them.',
  ];
} elseif ($pendingCount > 0) {
  $viewerReminder = [
    'tone' => 'pending',
    'title' => 'Reliever requests are waiting for BU Head review',
    'body' => $pendingCount . ' request(s) are queued for approval or decline.',
  ];
} elseif ($declinedCount > 0) {
  $viewerReminder = [
    'tone' => 'declined',
    'title' => 'Some reliever requests were declined',
    'body' => $declinedCount . ' request(s) were declined and need a new reliever arrangement.',
  ];
} else {
  $viewerReminder = [
    'tone' => 'approved',
    'title' => 'Reliever requests are already approved',
    'body' => $approvedCount . ' request(s) already confirm duty coverage.',
  ];
}
?>

<?= View::capture('attendance/partials/approval_dashboard_styles', ['standaloneLayout' => true]) ?>

<div
  id="reliever-page"
  class="approval-page <?= $isAgencyRequestMode ? 'approval-page--request' : 'approval-page--approval' ?>"
  data-live-url="<?= e(Response::url('/attendance/reliever-live')) ?>"
  data-live-stream-url="<?= e(Response::url('/attendance/reliever-stream')) ?>"
  data-live-interval="10000"
  data-csrf="<?= e(CSRF::token()) ?>"
  data-from="<?= e($from) ?>"
  data-to="<?= e($to) ?>"
  data-default-status="<?= e($statusValue) ?>"
  data-status="<?= e($statusValue) ?>"
  data-agency-id="<?= e((string)($agencyId ?? '')) ?>"
>
  <div id="relieverFilterModal" class="modal-overlay approval-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="relieverFilterModalTitle" data-modal-static="false">
    <div class="modal">
      <div class="modal-header">
        <div>
          <p class="approval-kicker">Request Scope</p>
          <h2 id="relieverFilterModalTitle">Filter Requests</h2>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
      </div>

      <form class="approval-filter-form" method="get" action="<?= e(Response::url('/attendance/reliever')) ?>">
        <div class="modal-body">
          <div class="approval-status-strip" aria-label="Current filter summary">
            <span class="approval-badge primary"><?= e($selectedStatusLabel) ?></span>
            <span class="approval-badge muted"><?= e($periodLabel) ?></span>
            <span class="approval-badge muted"><?= e($selectedAgencyName) ?></span>
          </div>

          <?php if (is_role('agency')): ?>
            <div class="approval-filter-note">
              This board is locked to your agency. Leave dates blank to view all reliever requests; the status field only filters the viewer list.
            </div>
          <?php else: ?>
            <div>
              <label>Agency</label>
              <select class="input" name="agency_id">
                <option value="">All accessible agencies</option>
                <?php foreach ($agencies as $agencyRow): ?>
                  <option value="<?= e((string)($agencyRow['id'] ?? '')) ?>" <?= ((string)($agencyId ?? '') === (string)($agencyRow['id'] ?? '')) ? 'selected' : '' ?>>
                    <?= e((string)($agencyRow['name'] ?? '')) ?><?= !empty($agencyRow['building_name']) ? ' (' . e((string)$agencyRow['building_name']) . ')' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="approval-form-grid">
            <div>
              <label>From</label>
              <input class="input" type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div>
              <label>To</label>
              <input class="input" type="date" name="to" value="<?= e($to) ?>">
            </div>
          </div>

          <div>
            <label>Status</label>
            <select class="input" name="status">
              <option value="" <?= $statusValue === '' ? 'selected' : '' ?>>All statuses</option>
              <option value="pending" <?= $statusValue === 'pending' ? 'selected' : '' ?>>Pending BU Head</option>
              <option value="approved" <?= $statusValue === 'approved' ? 'selected' : '' ?>>Approved</option>
              <option value="declined" <?= $statusValue === 'declined' ? 'selected' : '' ?>>Declined</option>
            </select>
          </div>
        </div>

        <div class="modal-actions">
          <a class="btn" href="<?= e(Response::url('/attendance/reliever')) ?>">Clear</a>
          <button class="btn primary" type="submit">Apply Filter</button>
        </div>
      </form>
    </div>
  </div>

  <section class="card approval-workflow-summary-card" aria-labelledby="reliever-page-title">
    <div class="approval-section-title">
      <div>
        <p class="approval-kicker">Request Queue</p>
        <h2 id="reliever-page-title"><?= $isAgencyRequestMode ? 'Reliever Requests' : 'Reliever Approvals' ?></h2>
        <p>Review, approve, and track reliever posting requests.</p>
      </div>
      <button class="btn" type="button" onclick="openRelieverWorkflowModal()">Workflow Help</button>
    </div>

    <div id="reliever-summary-section">
      <?= View::capture('attendance/partials/reliever_summary', [
        'rows' => $rows,
        'statusCounts' => $statusCounts,
        'standaloneLayout' => true,
      ]) ?>
    </div>
  </section>

  <?php if (is_role('admin','agency')): ?>
    <section class="card approval-request-card">
      <div class="approval-section-title">
        <div>
          <p class="approval-kicker">Manual Filing</p>
          <h2>New Reliever Request</h2>
          <p>File a reliever posting request for employees who need duty coverage on a specific date.</p>
        </div>
        <div class="approval-request-cta">
          <span class="approval-badge primary"><?= is_role('admin') ? 'Admin Request' : 'Agency Request' ?></span>
          <button class="btn primary approval-request-launch" type="button" onclick="openRelieverRequestModal()" <?= empty($employees) ? 'disabled' : '' ?>>Request Reliever</button>
        </div>
      </div>

      <div class="approval-note">
        Use the <strong>Request Reliever</strong> button to open the reliever filing form in a modal.
        <?php if (empty($employees)): ?>
          Open <strong>Filter</strong> in the header, choose an agency, then click <strong>Apply Filter</strong> so the employee list can load.
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <div id="reliever-browser-section">
    <?= View::capture('attendance/partials/reliever_browser', [
      'rows' => $rows,
      'status' => $statusValue,
      'from' => $from,
      'to' => $to,
      'agencies' => $agencies,
      'agencyId' => $agencyId,
      'employees' => $employees,
      'statusCounts' => $statusCounts,
      'standaloneLayout' => true,
    ]) ?>
  </div>

  <div class="field-hint">
    Open the reliever viewer first, then use the actions inside it to approve or decline reliever posting requests.
  </div>
</div>

<button
  class="approval-workflow-help-button"
  type="button"
  onclick="openRelieverWorkflowModal()"
  aria-label="Open timekeeping workflow help"
  title="Timekeeping workflow"
>?</button>

<div id="relieverWorkflowModal" class="modal-overlay approval-modal approval-modal--workflow" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="relieverWorkflowModalTitle">
  <div class="modal">
    <div class="modal-header">
      <div>
        <p class="approval-kicker">Timekeeping Workflow</p>
        <h2 id="relieverWorkflowModalTitle"><?= $isAgencyRequestMode ? 'Reliever Requests' : 'Reliever Approvals' ?></h2>
      </div>
      <button class="modal-close" type="button" aria-label="Close workflow help" onclick="closeRelieverWorkflowModal()">&times;</button>
    </div>

    <div class="modal-body">
      <p class="approval-hero-lead">
        Review, approve, and track reliever posting requests with the same clean approval flow used in Overtime.
        Approved reliever requests confirm duty coverage for the assigned date.
      </p>

      <div class="approval-process-grid" aria-label="Reliever approval flow">
        <div class="approval-process-step">
          <span class="approval-process-step-num">1</span>
          <strong>Agency files request</strong>
          <span>Agency enters the employee, duty date, and the assigned reliever details.</span>
        </div>
        <div class="approval-process-step">
          <span class="approval-process-step-num">2</span>
          <strong>BU Head reviews</strong>
          <span>Approval or decline requires remarks for a clean audit trail.</span>
        </div>
        <div class="approval-process-step">
          <span class="approval-process-step-num">3</span>
          <strong>Coverage is confirmed</strong>
          <span>Approved requests lock in the reliever arrangement for duty coverage.</span>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if (is_role('admin','agency')): ?>
  <div id="relieverRequestModal" class="modal-overlay approval-modal approval-modal--request" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="relieverRequestModalTitle">
    <div class="modal">
      <div class="modal-header">
        <div>
          <p class="approval-kicker">Manual Filing</p>
          <h2 id="relieverRequestModalTitle">Request Reliever</h2>
        </div>
        <button class="modal-close" type="button" aria-label="Close reliever request modal" onclick="closeRelieverRequestModal()">&times;</button>
      </div>

      <form class="approval-request-form" method="post" action="<?= e(Response::url('/attendance/submit-reliever')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="status" value="<?= e($statusValue !== '' ? $statusValue : 'pending') ?>">
        <input type="hidden" name="from" value="<?= e($from) ?>">
        <input type="hidden" name="to" value="<?= e($to) ?>">

        <div class="modal-body">
          <?php if (is_role('admin')): ?>
            <div>
              <label for="relieverRequestAgency">Agency</label>
              <select class="input" id="relieverRequestAgency" name="agency_id" required>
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
              <label for="relieverRequestEmployee">Employee</label>
              <select class="input" id="relieverRequestEmployee" name="employee_id" required <?= empty($employees) ? 'disabled' : '' ?>>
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
                <div class="small muted" style="margin-top:6px;">No employees available for this scope yet.</div>
              <?php endif; ?>
            </div>

            <div>
              <label for="relieverRequestDutyDate">Duty Date</label>
              <input class="input" id="relieverRequestDutyDate" type="date" name="duty_date" required>
            </div>
          </div>

          <div>
            <label for="relieverRequestRelieverEmployee">Reliever Employee</label>
            <select class="input" id="relieverRequestRelieverEmployee" name="reliever_employee_id" required <?= empty($employees) ? 'disabled' : '' ?>>
              <option value="">-- select reliever employee --</option>
              <?php foreach ($employees as $emp): ?>
                <option value="<?= e((string)$emp['id']) ?>">
                  <?= e(trim((string)($emp['employee_name'] ?? ''))) ?>
                  <?php if (!empty($emp['employee_no'])): ?>
                    - <?= e((string)$emp['employee_no']) ?>
                  <?php endif; ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="small muted" style="margin-top:6px;">Choose the employee who will cover this duty.</div>
          </div>

          <div>
            <label for="relieverRequestRemarks">Remarks / Reason</label>
            <textarea class="input" id="relieverRequestRemarks" name="remarks" rows="4" placeholder="Add the reason for the reliever arrangement..." required></textarea>
          </div>
        </div>

        <div class="modal-actions">
          <button class="btn" type="button" onclick="closeRelieverRequestModal()">Cancel</button>
          <button class="btn primary" type="submit" <?= empty($employees) ? 'disabled' : '' ?>>Submit Reliever Request</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<div id="relieverViewerModal" class="modal-overlay approval-modal approval-modal--viewer" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="relieverViewerModalTitle">
  <div class="modal">
    <div class="modal-header">
      <div>
        <p class="approval-kicker">Request Viewer</p>
        <h2 id="relieverViewerModalTitle">Reliever Requests</h2>
        <div class="small" id="relieverViewerModalStatusText">Open a status card to inspect a focused reliever request list.</div>
      </div>
      <button class="modal-close" type="button" aria-label="Close reliever viewer modal" onclick="closeRelieverViewerModal()">&times;</button>
    </div>

    <div class="modal-body">
      <div id="reliever-table-section">
        <?= View::capture('attendance/partials/reliever_table', [
          'rows' => $rows,
          'status' => $statusValue,
          'from' => $from,
          'to' => $to,
          'agencyId' => $agencyId,
          'liveStatusText' => $liveStatusText,
          'standaloneLayout' => true,
        ]) ?>
      </div>
    </div>
  </div>
</div>

<div id="relieverRemarksModal" class="modal-overlay approval-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="relieverRemarksModalTitle">
  <div class="modal">
    <div class="modal-header">
      <div>
        <p class="approval-kicker">Review Decision</p>
        <h2 id="relieverRemarksModalTitle">Reliever Remarks</h2>
      </div>
      <button class="modal-close" type="button" aria-label="Close reliever remarks modal" onclick="closeRelieverRemarksModal()">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/attendance/review-reliever')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
      <input type="hidden" name="id" id="relieverRemarksId" value="">
      <input type="hidden" name="action" id="relieverRemarksAction" value="">
      <input type="hidden" name="status" value="<?= e($statusValue !== '' ? $statusValue : 'pending') ?>">
      <input type="hidden" name="from" value="<?= e($from) ?>">
      <input type="hidden" name="to" value="<?= e($to) ?>">
      <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">

      <div class="modal-body">
        <label for="relieverRemarksText">Remarks</label>
        <textarea class="input" id="relieverRemarksText" name="remarks" rows="4" placeholder="Enter remarks, minimum 5 words." required></textarea>
        <div class="small muted" style="margin-top:8px;">Approval and decline remarks must contain at least 5 words.</div>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" onclick="closeRelieverRemarksModal()">Cancel</button>
        <button class="btn primary" type="submit" id="relieverRemarksSubmitBtn">Submit</button>
      </div>
    </form>
  </div>
</div>

<script>
function openRelieverWorkflowModal() {
  var modal = document.getElementById('relieverWorkflowModal');
  if (!modal) return;
  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');
}

function closeRelieverWorkflowModal() {
  var modal = document.getElementById('relieverWorkflowModal');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
}

function openRelieverViewerModal(targetStatus, titleText) {
  var modal = document.getElementById('relieverViewerModal');
  var page = document.getElementById('reliever-page');
  var modalTitle = document.getElementById('relieverViewerModalTitle');
  var modalStatusText = document.getElementById('relieverViewerModalStatusText');
  var tableSection = document.getElementById('reliever-table-section');
  if (!modal || !page || !tableSection) return false;

  var liveUrl = page.getAttribute('data-live-url') || '';
  var csrfToken = page.getAttribute('data-csrf') || '';
  var from = page.getAttribute('data-from') || '';
  var to = page.getAttribute('data-to') || '';
  var agencyId = page.getAttribute('data-agency-id') || '';
  var statusToUse = typeof targetStatus === 'string' ? targetStatus : '';
  var viewerTitle = titleText || 'Reliever Requests';

  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');
  page.setAttribute('data-status', statusToUse);
  if (window.JDNRelieverLive && typeof window.JDNRelieverLive.restart === 'function') {
    window.JDNRelieverLive.restart();
  }

  if (modalTitle) {
    modalTitle.textContent = viewerTitle;
  }

  if (modalStatusText) {
    modalStatusText.textContent = statusToUse
      ? 'Loading the selected reliever request list.'
      : 'Loading all reliever requests in the current scope.';
  }

  if (!liveUrl || !csrfToken || !window.fetch || !window.URLSearchParams) {
    return false;
  }

  var params = new URLSearchParams();
  params.set('_csrf', csrfToken);
  if (from) params.set('from', from);
  if (to) params.set('to', to);
  params.set('status', statusToUse);
  if (agencyId) params.set('agency_id', agencyId);

  fetch(liveUrl, {
    method: 'POST',
    cache: 'no-store',
    credentials: 'same-origin',
    headers: {
      'Accept': 'application/json',
      'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: params
  })
    .then(function (response) {
      if (!response.ok) {
        throw new Error('Reliever viewer refresh failed with status ' + response.status);
      }
      return response.json();
    })
    .then(function (payload) {
      if (!payload || typeof payload !== 'object' || !payload.sections || typeof payload.sections.table !== 'string') {
        throw new Error('Invalid reliever viewer payload.');
      }

      tableSection.innerHTML = payload.sections.table;

      if (modalStatusText) {
        modalStatusText.textContent = payload.live_status_text
          ? String(payload.live_status_text)
          : 'Showing the selected reliever request list.';
      }
    })
    .catch(function () {
      if (modalStatusText) {
        modalStatusText.textContent = 'Reliever request list unavailable. Please try again.';
      }
    });

  return false;
}

function closeRelieverViewerModal() {
  var modal = document.getElementById('relieverViewerModal');
  var page = document.getElementById('reliever-page');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
  if (page) {
    page.setAttribute('data-status', page.getAttribute('data-default-status') || '');
    if (window.JDNRelieverLive && typeof window.JDNRelieverLive.restart === 'function') {
      window.JDNRelieverLive.restart();
    }
  }
}

function syncRelieverEmployeeChoices() {
  var coveredEmployee = document.getElementById('relieverRequestEmployee');
  var relieverEmployee = document.getElementById('relieverRequestRelieverEmployee');
  if (!coveredEmployee || !relieverEmployee) return;

  var coveredValue = coveredEmployee.value || '';
  Array.prototype.forEach.call(relieverEmployee.options, function (option) {
    option.disabled = coveredValue !== '' && option.value === coveredValue;
  });

  if (relieverEmployee.value !== '' && relieverEmployee.value === coveredValue) {
    relieverEmployee.value = '';
  }
}

function openRelieverRequestModal() {
  var modal = document.getElementById('relieverRequestModal');
  if (!modal) return;

  syncRelieverEmployeeChoices();
  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');

  window.setTimeout(function () {
    var firstField = document.getElementById('relieverRequestAgency')
      || document.getElementById('relieverRequestEmployee')
      || document.getElementById('relieverRequestDutyDate')
      || modal.querySelector('input, select, textarea, button');

    if (firstField && !firstField.disabled) {
      firstField.focus();
    }
  }, 50);
}

function closeRelieverRequestModal() {
  var modal = document.getElementById('relieverRequestModal');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
}

function openRelieverRemarksModal(action, id) {
  var modal = document.getElementById('relieverRemarksModal');
  var actionInput = document.getElementById('relieverRemarksAction');
  var idInput = document.getElementById('relieverRemarksId');
  var title = document.getElementById('relieverRemarksModalTitle');
  var submitBtn = document.getElementById('relieverRemarksSubmitBtn');
  var remarks = document.getElementById('relieverRemarksText');

  actionInput.value = action;
  idInput.value = id;
  remarks.value = '';
  submitBtn.classList.remove('primary', 'danger');

  if (action === 'approve') {
    title.textContent = 'Approve Reliever Request';
    submitBtn.textContent = 'Approve';
    submitBtn.classList.add('primary');
    remarks.placeholder = 'Enter approval remarks, minimum 5 words.';
  } else {
    title.textContent = 'Decline Reliever Request';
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

function closeRelieverRemarksModal() {
  var modal = document.getElementById('relieverRemarksModal');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
}

var relieverRequestEmployee = document.getElementById('relieverRequestEmployee');
var relieverRequestRelieverEmployee = document.getElementById('relieverRequestRelieverEmployee');
if (relieverRequestEmployee) {
  relieverRequestEmployee.addEventListener('change', syncRelieverEmployeeChoices);
}
if (relieverRequestRelieverEmployee) {
  relieverRequestRelieverEmployee.addEventListener('change', syncRelieverEmployeeChoices);
}
syncRelieverEmployeeChoices();

document.addEventListener('keydown', function (event) {
  if (event.key === 'Escape') {
    closeRelieverWorkflowModal();
    closeRelieverViewerModal();
    closeRelieverRequestModal();
    closeRelieverRemarksModal();
  }
});

[
  { id: 'relieverWorkflowModal', close: closeRelieverWorkflowModal },
  { id: 'relieverViewerModal', close: closeRelieverViewerModal },
  { id: 'relieverRequestModal', close: closeRelieverRequestModal },
  { id: 'relieverRemarksModal', close: closeRelieverRemarksModal }
].forEach(function (item) {
  var modal = document.getElementById(item.id);
  if (!modal) return;
  modal.addEventListener('click', function (event) {
    if (event.target === modal) {
      item.close();
    }
  });
});

(function () {
  var page = document.getElementById('reliever-page');
  if (!page || !window.fetch || !window.URLSearchParams) return;

  var liveUrl = page.getAttribute('data-live-url') || '';
  var streamUrl = page.getAttribute('data-live-stream-url') || '';
  var csrfToken = page.getAttribute('data-csrf') || '';
  var tableSection = document.getElementById('reliever-table-section');
  var browserSection = document.getElementById('reliever-browser-section');
  var summarySection = document.getElementById('reliever-summary-section');
  if (!liveUrl || !csrfToken || !tableSection) return;

  var interval = parseInt(page.getAttribute('data-live-interval') || '10000', 10);
  if (!Number.isFinite(interval) || interval < 5000) {
    interval = 10000;
  }

  var pollTimerId = 0;
  var fallbackTimerId = 0;
  var streamSource = null;
  var isLoading = false;
  var hasFirstPayload = false;

  function setLiveStatus(text) {
    var statusText = document.getElementById('reliever-live-status-text');
    if (statusText) {
      statusText.textContent = text;
    }
  }

  function schedulePoll(delay) {
    window.clearTimeout(pollTimerId);
    pollTimerId = window.setTimeout(runPoll, delay);
  }

  function buildQuery() {
    var params = new URLSearchParams();
    var from = page.getAttribute('data-from') || '';
    var to = page.getAttribute('data-to') || '';
    var status = page.getAttribute('data-status') || '';
    var agencyId = page.getAttribute('data-agency-id') || '';

    if (from) params.set('from', from);
    if (to) params.set('to', to);
    params.set('status', status);
    if (agencyId) params.set('agency_id', agencyId);
    params.set('_ts', String(Date.now()));

    return (streamUrl.indexOf('?') === -1 ? '?' : '&') + params.toString();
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
      throw new Error('Invalid reliever live refresh payload.');
    }

    if (summarySection && typeof payload.sections.summary === 'string') {
      summarySection.innerHTML = payload.sections.summary;
    }

    if (browserSection && typeof payload.sections.browser === 'string') {
      browserSection.innerHTML = payload.sections.browser;
    }

    tableSection.innerHTML = payload.sections.table;

    if (payload.live_status_text) {
      setLiveStatus(String(payload.live_status_text));
    }

    hasFirstPayload = true;
  }

  function runPoll() {
    if (isLoading) {
      schedulePoll(interval);
      return;
    }

    if (document.hidden) {
      schedulePoll(interval);
      return;
    }

    isLoading = true;
    setLiveStatus('Checking for reliever updates...');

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
          throw new Error('Live reliever refresh failed with status ' + response.status);
        }
        return response.json();
      })
      .then(function (payload) {
        applyPayload(payload);
      })
      .catch(function () {
        setLiveStatus('Live reliever updates unavailable. Retrying...');
      })
      .finally(function () {
        isLoading = false;
        schedulePoll(interval);
      });
  }

  function startPolling(immediate) {
    if (streamSource) {
      streamSource.close();
      streamSource = null;
    }
    window.clearTimeout(fallbackTimerId);
    schedulePoll(immediate ? 0 : interval);
  }

  function connectStream() {
    if (!streamUrl || !('EventSource' in window)) {
      startPolling(true);
      return;
    }

    var source;
    try {
      source = new EventSource(streamUrl + buildQuery());
    } catch (error) {
      startPolling(true);
      return;
    }

    streamSource = source;

    fallbackTimerId = window.setTimeout(function () {
      if (!hasFirstPayload) {
        source.close();
        startPolling(true);
      }
    }, 8000);

    source.addEventListener('reliever', function (event) {
      window.clearTimeout(fallbackTimerId);

      try {
        applyPayload(JSON.parse(event.data));
      } catch (error) {}
    });

    source.onerror = function () {
      if (!hasFirstPayload) {
        return;
      }
    };
  }

  function restartLiveTransport() {
    window.clearTimeout(pollTimerId);
    window.clearTimeout(fallbackTimerId);
    hasFirstPayload = false;

    if (streamSource) {
      streamSource.close();
      streamSource = null;
    }

    connectStream();
  }

  document.addEventListener('visibilitychange', function () {
    if (!document.hidden && pollTimerId) {
      schedulePoll(0);
    }
  });

  window.addEventListener('beforeunload', function () {
    if (streamSource) {
      streamSource.close();
      streamSource = null;
    }
    window.clearTimeout(pollTimerId);
    window.clearTimeout(fallbackTimerId);
  });

  window.JDNRelieverLive = {
    restart: restartLiveTransport
  };

  connectStream();
})();
</script>
