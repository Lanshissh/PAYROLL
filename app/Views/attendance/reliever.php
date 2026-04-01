<?php
use App\Core\CSRF;
use App\Core\Response;

$rows = $rows ?? [];
$status = $status ?? 'pending';
$agencies = $agencies ?? [];
$agencyId = $agencyId ?? null;
$employees = $employees ?? [];

function reliever_admin_badge_class(string $status): string {
  return match ($status) {
    'approved' => 'ok',
    'declined' => 'danger',
    default => 'warn',
  };
}
?>

<h1>Reliever Posting Requests</h1>

<div class="grid grid-2">
  <div class="card">
    <h2>Filter</h2>

    <form method="get" action="<?= e(Response::url('/attendance/reliever')) ?>">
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
      <b>Agency → BU Head → Approved / Declined</b><br><br>
      1. Agency submits a reliever posting request for an employee.<br>
      2. BU Head reviews the assigned reliever details.<br>
      3. Approved requests confirm duty coverage.<br>
      4. Declined requests require a new reliever arrangement.
    </div>
  </div>
</div>

<?php if (is_role('admin','agency')): ?>
  <div style="height:14px"></div>

  <div class="card">
    <h2 style="margin-top:0;">Create Reliever Posting Request</h2>
    <div class="small">Agency can file a reliever request for an employee who needs duty coverage.</div>

    <div style="height:10px"></div>

    <form method="post" action="<?= e(Response::url('/attendance/submit-reliever')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
      <input type="hidden" name="status" value="<?= e((string)$status) ?>">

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
      <?php elseif (!empty($agencyId)): ?>
        <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
      <?php endif; ?>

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
        <div class="small muted" style="margin-top:6px; margin-bottom:10px;">
          No employees available. Select/filter an agency first.
        </div>
      <?php endif; ?>

      <label>Duty Date</label>
      <input class="input" type="date" name="duty_date" required>

      <label>Reliever Name</label>
      <input class="input" type="text" name="reliever_name" placeholder="Enter reliever full name" required>

      <label>Reliever Contact</label>
      <input class="input" type="text" name="reliever_contact" placeholder="Enter reliever contact number" required>

      <label>Remarks</label>
      <textarea class="input" name="remarks" rows="3" placeholder="Optional notes about the reliever arrangement"></textarea>

      <div style="height:10px"></div>
      <button class="btn primary" type="submit" <?= empty($employees) ? 'disabled' : '' ?>>Submit Reliever Request</button>
    </form>
  </div>
<?php endif; ?>

<div style="height:14px"></div>

<div class="card">
  <div class="row" style="align-items:center;">
    <div>
      <h2 style="margin:0;">Request List</h2>
      <div class="small">Showing agency-filed requests for employee reliever posting.</div>
    </div>
    <div style="text-align:right;">
      <form method="get" action="<?= e(Response::url('/attendance/reliever')) ?>">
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
          <th style="min-width:130px;">Duty Date</th>
          <th style="min-width:180px;">Reliever Name</th>
          <th style="min-width:150px;">Contact</th>
          <th style="min-width:120px;">Status</th>
          <th style="min-width:220px;">Reason / Remarks</th>
          <th style="min-width:260px;">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="8" class="small muted">No reliever posting requests found for the selected filters.</td>
          </tr>
        <?php endif; ?>

        <?php foreach ($rows as $r): ?>
          <?php
            $st = strtolower((string)($r['status'] ?? 'pending'));
            $canReview = is_role('admin','bu_head') && $st === 'pending';
            $displayReason = trim((string)($r['reason'] ?? ''));
            $displayRemarks = trim((string)($r['remarks'] ?? ''));
            $displayNote = $displayReason !== '' ? $displayReason : ($displayRemarks !== '' ? $displayRemarks : '-');
          ?>
          <tr>
            <td data-label="Employee"><?= e(trim(($r['last_name'] ?? '') . ', ' . ($r['first_name'] ?? ''))) ?></td>
            <td data-label="Employee No"><?= e($r['employee_no'] ?? '-') ?></td>
            <td data-label="Duty Date"><?= e($r['duty_date'] ?? '-') ?></td>
            <td data-label="Reliever Name"><?= e($r['reliever_name'] ?? '-') ?></td>
            <td data-label="Contact"><?= e($r['reliever_contact'] ?? '-') ?></td>
            <td data-label="Status">
              <span class="badge <?= e(reliever_admin_badge_class($st)) ?>"><?= e($st) ?></span>
            </td>
            <td data-label="Reason / Remarks"><?= e($displayNote) ?></td>
            <td data-label="Action">
              <?php if ($canReview): ?>
                <form method="post" action="<?= e(Response::url('/attendance/review-reliever')) ?>" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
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

              <?php if (!empty($r['remarks']) && $displayReason !== $displayRemarks): ?>
                <div class="small" style="margin-top:6px;">
                  <b>Review Remarks:</b> <?= e($r['remarks']) ?>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>