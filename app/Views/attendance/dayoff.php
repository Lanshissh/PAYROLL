<?php
use App\Core\CSRF;
use App\Core\Response;

$rows = $rows ?? [];
$status = $status ?? 'pending';
$agencies = $agencies ?? [];
$agencyId = $agencyId ?? null;
$employees = $employees ?? [];

function dayoff_admin_badge_class(string $status): string {
  return match ($status) {
    'approved' => 'ok',
    'declined' => 'danger',
    default => 'warn',
  };
}
?>

<h1>Change Day-Off Requests</h1>

<div class="grid grid-2">
  <div class="card">
    <h2>Filter</h2>

    <form method="get" action="<?= e(Response::url('/attendance/dayoff')) ?>">
      <?php if (is_role('admin','bu_head')): ?>
        <label>Agency</label>
        <select class="input" name="agency_id">
          <option value="">-- all agencies --</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ((string)$agencyId === (string)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?><?php if (!empty($a['building_name'])): ?> (<?= e($a['building_name']) ?>)<?php endif; ?>
            </option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>

      <label>Status</label>
      <select class="input" name="status">
        <option value="pending"  <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
        <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
        <option value="declined" <?= $status === 'declined' ? 'selected' : '' ?>>Declined</option>
        <option value=""         <?= $status === '' ? 'selected' : '' ?>>All</option>
      </select>

      <div style="height:10px"></div>
      <button class="btn primary" type="submit">Apply</button>
      <a class="btn" href="<?= e(Response::url('/attendance')) ?>">Back</a>
    </form>
  </div>

  <div class="card">
    <h2>How it works</h2>
    <div class="small">
      <b>Agency → BU Head → Schedule Update</b><br><br>
      1. Agency submits a change day-off request for an employee.<br>
      2. BU Head reviews and approves or declines it.<br>
      3. If approved, the employee’s <b>rest days</b> are updated in the employee record.<br>
      4. If declined, the current schedule remains unchanged.
    </div>
  </div>
</div>

<?php if (is_role('admin','agency')): ?>
  <div style="height:14px"></div>

  <div class="card">
    <h2>New Change Day-Off Request</h2>
    <div class="small" style="margin-bottom:10px;">
      Submit a request to change an employee's scheduled rest days for BU Head approval.
    </div>

    <form method="post" action="<?= e(Response::url('/attendance/submit-dayoff')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

      <?php if (is_role('admin')): ?>
        <label>Agency</label>
        <select class="input" name="agency_id" required>
          <option value="">-- select agency --</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ((string)$agencyId === (string)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?><?php if (!empty($a['building_name'])): ?> (<?= e($a['building_name']) ?>)<?php endif; ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="small muted" style="margin-top:6px; margin-bottom:10px;">
          Select an agency first, then refresh this page to load employees for that agency.
        </div>
      <?php else: ?>
        <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
      <?php endif; ?>

      <label>Employee</label>
      <select class="input" id="dayoff_employee_id" name="employee_id" required <?= empty($employees) ? 'disabled' : '' ?>>
        <option value="">-- select employee --</option>
        <?php foreach ($employees as $emp): ?>
          <option
            value="<?= e((string)$emp['id']) ?>"
            data-rest-days="<?= e((string)($emp['rest_days'] ?? '')) ?>"
          >
            <?= e(trim(($emp['employee_name'] ?? '') . ' - ' . ($emp['employee_no'] ?? ''))) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <?php if (empty($employees)): ?>
        <div class="small muted" style="margin-top:6px; margin-bottom:10px;">
          No employees available. Select/filter an agency first.
        </div>
      <?php endif; ?>

      <label>Current Rest Days</label>
      <input class="input" id="dayoff_current_rest_days" name="current_rest_days" placeholder="Example: Sat,Sun" readonly>

      <label>Requested Rest Days</label>
      <input class="input" name="requested_rest_days" placeholder="Example: Mon,Tue" required>

      <label>Effective Date</label>
      <input class="input" type="date" name="effective_date" required>

      <label>Remarks / Reason</label>
      <textarea class="input" name="remarks" rows="3" placeholder="Optional remarks or reason for the request"></textarea>

      <div style="height:10px"></div>
      <button class="btn primary" type="submit" <?= empty($employees) ? 'disabled' : '' ?>>
        Submit Request
      </button>
    </form>
  </div>
<?php endif; ?>

<div style="height:14px"></div>

<div class="card">
  <div class="row" style="align-items:center;">
    <div>
      <h2 style="margin:0;">Request List</h2>
      <div class="small">Showing agency-filed requests for employee rest day changes.</div>
    </div>
    <div style="text-align:right;">
      <form method="get" action="<?= e(Response::url('/attendance/dayoff')) ?>">
        <?php if (is_role('admin','bu_head') && !empty($agencyId)): ?>
          <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
        <?php endif; ?>
        <input type="hidden" name="status" value="<?= e((string)$status) ?>">
        <button class="btn" type="submit">Refresh</button>
      </form>
    </div>
  </div>

  <div style="height:10px"></div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:160px;">Employee</th>
          <th style="min-width:100px;">Employee No</th>
          <th style="min-width:160px;">Current Rest Days</th>
          <th style="min-width:160px;">Requested Rest Days</th>
          <th style="min-width:130px;">Effective Date</th>
          <th style="min-width:120px;">Status</th>
          <th style="min-width:220px;">Reason</th>
          <th style="min-width:260px;">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="8" class="small muted">No day-off requests found for the selected filters.</td>
          </tr>
        <?php endif; ?>

        <?php foreach ($rows as $r): ?>
          <?php
            $st = strtolower((string)($r['status'] ?? 'pending'));
            $canReview = is_role('admin','bu_head') && $st === 'pending';
          ?>
          <tr>
            <td data-label="Employee"><?= e(trim(($r['last_name'] ?? '') . ', ' . ($r['first_name'] ?? ''))) ?></td>
            <td data-label="Employee No"><?= e($r['employee_no'] ?? '-') ?></td>
            <td data-label="Current Rest Days"><?= e($r['current_rest_days'] ?? '-') ?></td>
            <td data-label="Requested Rest Days"><?= e($r['requested_rest_days'] ?? '-') ?></td>
            <td data-label="Effective Date"><?= e($r['effective_date'] ?? '-') ?></td>
            <td data-label="Status">
              <span class="badge <?= e(dayoff_admin_badge_class($st)) ?>"><?= e($st) ?></span>
            </td>
            <td data-label="Reason"><?= e($r['reason'] ?? $r['remarks'] ?? '-') ?></td>
            <td data-label="Action">
              <?php if ($canReview): ?>
                <form method="post" action="<?= e(Response::url('/attendance/review-dayoff')) ?>" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                  <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string)$r['id']) ?>">
                  <input type="hidden" name="status" value="<?= e((string)$status) ?>">
                  <?php if (!empty($agencyId)): ?>
                    <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
                  <?php endif; ?>

                  <input class="input" name="remarks" placeholder="Remarks (optional)" style="min-width:160px; flex:1;">

                  <button class="btn primary" type="submit" name="action" value="approve">
                    Approve
                  </button>
                  <button class="btn" type="submit" name="action" value="decline">
                    Decline
                  </button>
                </form>
              <?php else: ?>
                <div class="small muted">
                  <?php if (is_role('agency')): ?>
                    View only.
                  <?php else: ?>
                    No action.
                  <?php endif; ?>
                </div>
              <?php endif; ?>

              <?php if (!empty($r['remarks'])): ?>
                <div class="small" style="margin-top:6px;">
                  <b>Remarks:</b> <?= e($r['remarks']) ?>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
  (function () {
    var employeeSelect = document.getElementById('dayoff_employee_id');
    var currentRestDaysInput = document.getElementById('dayoff_current_rest_days');

    if (!employeeSelect || !currentRestDaysInput) {
      return;
    }

    function syncCurrentRestDays() {
      var option = employeeSelect.options[employeeSelect.selectedIndex];
      if (!option) {
        currentRestDaysInput.value = '';
        return;
      }
      currentRestDaysInput.value = option.getAttribute('data-rest-days') || '';
    }

    employeeSelect.addEventListener('change', syncCurrentRestDays);
    syncCurrentRestDays();
  })();
</script>