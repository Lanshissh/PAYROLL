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
$liveStatusText = $liveStatusText ?? 'Day-off request list updates live when requests change.';

$statusValue = (string)$status;
$isAgencyRequestMode = is_role('agency');
$viewerRequestCount = count($rows);
$statusCounts = $statusCounts ?? [];
$dayoffRequestMinDate = date('Y-m-d');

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
$buildDayoffStatusUrl = static function (string $targetStatus) use ($from, $to, $agencyId): string {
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

  return Response::url('/attendance/dayoff' . (!empty($query) ? '?' . http_build_query($query) : ''));
};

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
  class="approval-page <?= $isAgencyRequestMode ? 'approval-page--request' : 'approval-page--approval' ?>"
  data-live-url="<?= e(Response::url('/attendance/dayoff-live')) ?>"
  data-live-stream-url="<?= e(Response::url('/attendance/dayoff-stream')) ?>"
  data-live-interval="10000"
  data-csrf="<?= e(CSRF::token()) ?>"
  data-from="<?= e($from) ?>"
  data-to="<?= e($to) ?>"
  data-default-status="<?= e($statusValue) ?>"
  data-status="<?= e($statusValue) ?>"
  data-agency-id="<?= e((string)($agencyId ?? '')) ?>"
>
  <div id="dayoffFilterModal" class="modal-overlay approval-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="dayoffFilterModalTitle" data-modal-static="false">
    <div class="modal">
      <div class="modal-header">
        <div>
          <p class="approval-kicker">Request Scope</p>
          <h2 id="dayoffFilterModalTitle">Filter Requests</h2>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
      </div>

      <form class="approval-filter-form" method="get" action="<?= e(Response::url('/attendance/dayoff')) ?>">
        <div class="modal-body">
          <div class="approval-status-strip" aria-label="Current filter summary">
            <span class="approval-badge primary"><?= e($selectedStatusLabel) ?></span>
            <span class="approval-badge muted"><?= e($periodLabel) ?></span>
            <span class="approval-badge muted"><?= e($selectedAgencyName) ?></span>
          </div>

          <?php if (is_role('agency')): ?>
            <div class="approval-filter-note">
              This board is locked to your agency. Leave dates blank to view all day-off requests; the status field only filters the viewer list.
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
          <a class="btn" href="<?= e(Response::url('/attendance/dayoff')) ?>">Clear</a>
          <button class="btn primary" type="submit">Apply Filter</button>
        </div>
      </form>
    </div>
  </div>

  <?php if (is_role('admin','agency')): ?>
    <section class="card approval-request-card">
      <div class="approval-section-title">
        <div>
          <p class="approval-kicker">Manual Filing</p>
          <h2>New Change Day-off Request</h2>
          <p>File a day-off swap when the agency moves an employee's rest day to a different duty date.</p>
        </div>
        <div class="approval-request-cta">
          <span class="approval-badge primary"><?= is_role('admin') ? 'Admin Request' : 'Agency Request' ?></span>
          <button class="btn primary approval-request-launch" type="button" onclick="openDayoffRequestModal()" <?= empty($employees) ? 'disabled' : '' ?>>Request Day-off</button>
        </div>
      </div>

      <div class="approval-note">
        Use the <strong>Request Day-off</strong> button to choose the current rest day to move and the new date that should become the employee's day-off.
        <?php if (empty($employees)): ?>
          Open <strong>Filter</strong> in the header, choose an agency, then click <strong>Apply Filter</strong> so the employee list can load.
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <div id="dayoff-browser-section">
    <?= View::capture('attendance/partials/dayoff_browser', [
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
</div>

<button
  class="approval-workflow-help-button"
  type="button"
  onclick="openDayoffWorkflowModal()"
  aria-label="Open timekeeping workflow help"
  title="Timekeeping workflow"
>?</button>

<div id="dayoffWorkflowModal" class="modal-overlay approval-modal approval-modal--workflow" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="dayoffWorkflowModalTitle">
  <div class="modal">
    <div class="modal-header">
      <div>
        <p class="approval-kicker">Timekeeping Workflow</p>
        <h2 id="dayoffWorkflowModalTitle"><?= $isAgencyRequestMode ? 'Day-off Requests' : 'Day-off Approvals' ?></h2>
      </div>
      <button class="modal-close" type="button" aria-label="Close workflow help" onclick="closeDayoffWorkflowModal()">&times;</button>
    </div>

    <div class="modal-body">
      <p class="approval-hero-lead">
        Review, approve, and track day-off swap requests with the same clean approval flow used in Overtime.
        Approved requests swap the employee's duty date and rest date directly in timekeeping.
      </p>

      <div class="approval-process-grid" aria-label="Day-off approval flow">
        <div class="approval-process-step">
          <span class="approval-process-step-num">1</span>
          <strong>Agency files request</strong>
          <span>Agency chooses the employee, the current rest day to move, and the duty date that will become the new day-off.</span>
        </div>
        <div class="approval-process-step">
          <span class="approval-process-step-num">2</span>
          <strong>BU Head reviews</strong>
          <span>Approval or decline requires remarks for a clean audit trail.</span>
        </div>
        <div class="approval-process-step">
          <span class="approval-process-step-num">3</span>
          <strong>Schedule is updated</strong>
          <span>Approved requests swap the selected dates so the old rest day becomes duty and the new date becomes day-off.</span>
        </div>
      </div>
    </div>
  </div>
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
        <input type="hidden" name="from" value="<?= e($from) ?>">
        <input type="hidden" name="to" value="<?= e($to) ?>">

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

          <div>
            <div>
              <label for="dayoffRequestEmployee">Employee</label>
              <select class="input" id="dayoffRequestEmployee" name="employee_id" required <?= empty($employees) ? 'disabled' : '' ?>>
                <option value="">-- select employee --</option>
                <?php foreach ($employees as $emp): ?>
                  <option
                    value="<?= e((string)$emp['id']) ?>"
                    data-rest-date-options="<?= e((string)json_encode(array_values($emp['rest_date_options'] ?? []))) ?>"
                  >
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
          </div>

          <div class="approval-form-grid">
            <div>
              <label for="dayoffRequestCurrentRestDate">Rest Day To Move</label>
              <select class="input" id="dayoffRequestCurrentRestDate" name="current_rest_date" required>
                <option value="">-- select current rest day --</option>
              </select>
              <div class="small muted" style="margin-top:6px;">
                This selected rest day will become the employee's duty date after approval.
              </div>
            </div>

            <div>
              <label for="dayoffRequestEffectiveDate">New Day-off Date</label>
              <input class="input" id="dayoffRequestEffectiveDate" type="date" name="effective_date" min="<?= e($dayoffRequestMinDate) ?>" required>
              <div class="small muted" style="margin-top:6px;">
                Choose the duty date that should become the employee's new day-off.
              </div>
            </div>
          </div>

          <input type="hidden" id="dayoffRequestRestDays" name="requested_rest_days" value="">
          <div class="small muted" id="dayoffRequestEffectiveDatePreview" style="margin-top:6px;">
            Choose the current rest day to move, then choose the new day-off date.
          </div>

          <div>
            <label for="dayoffRequestRemarks">Remarks / Reason</label>
            <textarea class="input" id="dayoffRequestRemarks" name="remarks" rows="4" placeholder="Explain why the rest day should move to a different duty date..." required></textarea>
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
        <div class="small" id="dayoffViewerModalStatusText">Open a status card to inspect a focused day-off request list.</div>
      </div>
      <button class="modal-close" type="button" aria-label="Close day-off viewer modal" onclick="closeDayoffViewerModal()">&times;</button>
    </div>

    <div class="modal-body">
      <div id="dayoff-table-section">
        <?= View::capture('attendance/partials/dayoff_table', [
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
      <input type="hidden" name="from" value="<?= e($from) ?>">
      <input type="hidden" name="to" value="<?= e($to) ?>">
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
function parseDayoffRestDateOptions(option) {
  if (!option) {
    return [];
  }

  var raw = option.getAttribute('data-rest-date-options') || '[]';

  try {
    var parsed = JSON.parse(raw);
    if (!Array.isArray(parsed)) {
      return [];
    }

    var minDateInput = document.getElementById('dayoffRequestEffectiveDate');
    var minDate = minDateInput ? (minDateInput.getAttribute('min') || '') : '';

    return parsed.filter(function (item) {
      return item && item.value && (!minDate || item.value >= minDate);
    });
  } catch (error) {
    return [];
  }
}

function formatDayoffDateLabel(rawValue) {
  if (!rawValue) {
    return '';
  }

  var dateValue = new Date(rawValue + 'T00:00:00');
  if (isNaN(dateValue.getTime())) {
    return '';
  }

  var shortWeekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  var shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

  return shortMonths[dateValue.getMonth()] + ' '
    + String(dateValue.getDate()).padStart(2, '0') + ', '
    + dateValue.getFullYear() + ' ('
    + (shortWeekdays[dateValue.getDay()] || '')
    + ')';
}

function formatDayoffLongDate(rawValue) {
  if (!rawValue) {
    return '';
  }

  var dateValue = new Date(rawValue + 'T00:00:00');
  if (isNaN(dateValue.getTime())) {
    return '';
  }

  var longWeekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  var longMonths = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

  return longWeekdays[dateValue.getDay()] + ', '
    + longMonths[dateValue.getMonth()] + ' '
    + String(dateValue.getDate()).padStart(2, '0') + ', '
    + dateValue.getFullYear();
}

function openDayoffWorkflowModal() {
  var modal = document.getElementById('dayoffWorkflowModal');
  if (!modal) return;
  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');
}

function closeDayoffWorkflowModal() {
  var modal = document.getElementById('dayoffWorkflowModal');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
}

function populateDayoffCurrentRestDateOptions(options) {
  var currentRestDateSelect = document.getElementById('dayoffRequestCurrentRestDate');
  if (!currentRestDateSelect) {
    return;
  }

  var previousValue = currentRestDateSelect.value || '';
  currentRestDateSelect.innerHTML = '';

  var placeholder = document.createElement('option');
  placeholder.value = '';
  placeholder.textContent = '-- select current rest day --';
  currentRestDateSelect.appendChild(placeholder);

  (options || []).forEach(function (item) {
    if (!item || !item.value || !item.label) {
      return;
    }

    var option = document.createElement('option');
    option.value = item.value;
    option.textContent = item.label;
    currentRestDateSelect.appendChild(option);
  });

  if (previousValue && currentRestDateSelect.querySelector('option[value="' + previousValue + '"]')) {
    currentRestDateSelect.value = previousValue;
  } else if ((options || []).length > 0) {
    currentRestDateSelect.value = options[0].value || '';
  } else {
    currentRestDateSelect.value = '';
  }

  currentRestDateSelect.disabled = (options || []).length === 0;
}

function syncDayoffRestDateOptions() {
  var employeeSelect = document.getElementById('dayoffRequestEmployee');

  if (!employeeSelect) {
    return;
  }

  var option = employeeSelect.options[employeeSelect.selectedIndex];
  populateDayoffCurrentRestDateOptions(parseDayoffRestDateOptions(option));
  syncDayoffRequestedRestDay();
}

function syncDayoffRequestedRestDay() {
  var currentRestDateSelect = document.getElementById('dayoffRequestCurrentRestDate');
  var effectiveDateInput = document.getElementById('dayoffRequestEffectiveDate');
  var requestedRestDayInput = document.getElementById('dayoffRequestRestDays');
  var preview = document.getElementById('dayoffRequestEffectiveDatePreview');

  if (!currentRestDateSelect || !effectiveDateInput || !requestedRestDayInput) {
    return;
  }

  var newDayOffDate = effectiveDateInput.value || '';
  var currentRestDate = currentRestDateSelect.value || '';
  var currentRestLabel = currentRestDateSelect.options[currentRestDateSelect.selectedIndex]
    ? currentRestDateSelect.options[currentRestDateSelect.selectedIndex].text
    : '';
  var newDayOffLabel = formatDayoffDateLabel(newDayOffDate);

  requestedRestDayInput.value = newDayOffLabel;

  if (!currentRestDate && !newDayOffDate) {
    if (preview) {
      preview.textContent = 'Choose the current rest day to move, then choose the new day-off date.';
    }
    return;
  }

  if (!currentRestDate) {
    if (preview) {
      preview.textContent = 'Choose which current rest day should become duty.';
    }
    return;
  }

  if (!newDayOffDate || !newDayOffLabel) {
    requestedRestDayInput.value = '';
    if (preview) {
      preview.textContent = currentRestLabel + ' is selected to become duty. Choose the new day-off date next.';
    }
    return;
  }

  if (currentRestDate === newDayOffDate) {
    requestedRestDayInput.value = '';
    if (preview) {
      preview.textContent = 'Pick a different new day-off date. The rest day to move cannot be the same date.';
    }
    return;
  }

  if (preview) {
    preview.textContent = 'Swap summary: '
      + currentRestLabel
      + ' becomes duty, and '
      + formatDayoffLongDate(newDayOffDate)
      + ' becomes the new day-off.';
  }
}

function openDayoffViewerModal(targetStatus, titleText) {
  var modal = document.getElementById('dayoffViewerModal');
  var page = document.getElementById('dayoff-page');
  var modalTitle = document.getElementById('dayoffViewerModalTitle');
  var modalStatusText = document.getElementById('dayoffViewerModalStatusText');
  var tableSection = document.getElementById('dayoff-table-section');
  if (!modal || !page || !tableSection) return false;

  var liveUrl = page.getAttribute('data-live-url') || '';
  var csrfToken = page.getAttribute('data-csrf') || '';
  var from = page.getAttribute('data-from') || '';
  var to = page.getAttribute('data-to') || '';
  var agencyId = page.getAttribute('data-agency-id') || '';
  var statusToUse = typeof targetStatus === 'string' ? targetStatus : '';
  var viewerTitle = titleText || 'Day-off Requests';

  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');
  page.setAttribute('data-status', statusToUse);
  if (window.JDNDayoffLive && typeof window.JDNDayoffLive.restart === 'function') {
    window.JDNDayoffLive.restart();
  }

  if (modalTitle) {
    modalTitle.textContent = viewerTitle;
  }

  if (modalStatusText) {
    modalStatusText.textContent = statusToUse
      ? 'Loading the selected day-off request list.'
      : 'Loading all day-off requests in the current scope.';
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
        throw new Error('Day-off viewer refresh failed with status ' + response.status);
      }
      return response.json();
    })
    .then(function (payload) {
      if (!payload || typeof payload !== 'object' || !payload.sections || typeof payload.sections.table !== 'string') {
        throw new Error('Invalid day-off viewer payload.');
      }

      tableSection.innerHTML = payload.sections.table;

      if (modalStatusText) {
        modalStatusText.textContent = payload.live_status_text
          ? String(payload.live_status_text)
          : 'Showing the selected day-off request list.';
      }
    })
    .catch(function () {
      if (modalStatusText) {
        modalStatusText.textContent = 'Day-off request list unavailable. Please try again.';
      }
    });

  return false;
}

function closeDayoffViewerModal() {
  var modal = document.getElementById('dayoffViewerModal');
  var page = document.getElementById('dayoff-page');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
  if (page) {
    page.setAttribute('data-status', page.getAttribute('data-default-status') || '');
    if (window.JDNDayoffLive && typeof window.JDNDayoffLive.restart === 'function') {
      window.JDNDayoffLive.restart();
    }
  }
}

function openDayoffRequestModal() {
  var modal = document.getElementById('dayoffRequestModal');
  if (!modal) return;

  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');
  syncDayoffRestDateOptions();
  syncDayoffRequestedRestDay();

  window.setTimeout(function () {
    var firstField = document.getElementById('dayoffRequestAgency')
      || document.getElementById('dayoffRequestEmployee')
      || document.getElementById('dayoffRequestCurrentRestDate')
      || document.getElementById('dayoffRequestEffectiveDate')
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
    closeDayoffWorkflowModal();
    closeDayoffViewerModal();
    closeDayoffRequestModal();
    closeDayoffRemarksModal();
  }
});

[
  { id: 'dayoffWorkflowModal', close: closeDayoffWorkflowModal },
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
  dayoffEmployeeSelect.addEventListener('change', syncDayoffRestDateOptions);
  syncDayoffRestDateOptions();
}

var dayoffCurrentRestDateSelect = document.getElementById('dayoffRequestCurrentRestDate');
if (dayoffCurrentRestDateSelect) {
  dayoffCurrentRestDateSelect.addEventListener('change', syncDayoffRequestedRestDay);
}

var dayoffEffectiveDateInput = document.getElementById('dayoffRequestEffectiveDate');
if (dayoffEffectiveDateInput) {
  dayoffEffectiveDateInput.addEventListener('change', syncDayoffRequestedRestDay);
  dayoffEffectiveDateInput.addEventListener('input', syncDayoffRequestedRestDay);
  syncDayoffRequestedRestDay();
}

(function () {
  var page = document.getElementById('dayoff-page');
  if (!page || !window.fetch || !window.URLSearchParams) return;

  var liveUrl = page.getAttribute('data-live-url') || '';
  var streamUrl = page.getAttribute('data-live-stream-url') || '';
  var csrfToken = page.getAttribute('data-csrf') || '';
  var tableSection = document.getElementById('dayoff-table-section');
  var browserSection = document.getElementById('dayoff-browser-section');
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
    var statusText = document.getElementById('dayoff-live-status-text');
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
      throw new Error('Invalid day-off live refresh payload.');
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
    setLiveStatus('Checking for day-off updates...');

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
        setLiveStatus('Live day-off updates unavailable. Retrying...');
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

    source.addEventListener('dayoff', function (event) {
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

  window.JDNDayoffLive = {
    restart: restartLiveTransport
  };

  connectStream();
})();
</script>

    