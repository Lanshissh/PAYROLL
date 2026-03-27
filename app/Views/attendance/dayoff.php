<?php
use App\Core\CSRF;
use App\Core\Response;

$rows = $rows ?? [];
$status = $status ?? 'pending';
$agencies = $agencies ?? [];
$agencyId = $agencyId ?? null;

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
      <?php if (is_role('admin','finance','bu_head')): ?>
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
      <b>Employee → BU Head → Schedule Update</b><br><br>
      1. Employee submits a change day-off request.<br>
      2. BU Head reviews and approves or declines it.<br>
      3. If approved, the employee’s <b>rest days</b> are updated in the employee record.<br>
      4. If declined, the current schedule remains unchanged.
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="row" style="align-items:center;">
    <div>
      <h2 style="margin:0;">Request List</h2>
      <div class="small">Showing employee requests for change of rest days.</div>
    </div>
    <div style="text-align:right;">
      <form method="get" action="<?= e(Response::url('/attendance/dayoff')) ?>">
        <?php if (is_role('admin','finance','bu_head') && !empty($agencyId)): ?>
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
            <td data-label="Reason"><?= e($r['reason'] ?? '-') ?></td>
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
                  <?php if (is_role('finance','agency')): ?>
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