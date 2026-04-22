<?php
use App\Core\CSRF;
use App\Core\Response;

$rows = $rows ?? [];

$pageTitle = 'My Overtime Requests';

function ot_status_badge_class(string $status): string {
  return match ($status) {
    'approved' => 'ok',
    'declined' => 'danger',
    'pending_bu_head' => 'warn',
    'pending' => 'warn',
    default => 'warn',
  };
}

function ot_status_label(string $status): string {
  return match ($status) {
    'pending_bu_head' => 'pending operator',
    default => $status,
  };
}
?>

<div class="page-head">
  <div>
    <h1><?= e($pageTitle) ?></h1>
    <div class="small">Submit your overtime request and track its approval progress.</div>
  </div>
</div>

<?php if (flash_has('error')): ?>
  <div class="alert error"><?= e(flash_get('error')) ?></div>
<?php endif; ?>
<?php if (flash_has('success')): ?>
  <div class="alert success"><?= e(flash_get('success')) ?></div>
<?php endif; ?>

<div class="grid grid-2" style="align-items:start;">
  <div class="card">
    <h2 style="margin-top:0;">Request Overtime</h2>

    <form method="post" action="<?= e(Response::url('/employee/overtime/store')) ?>">
      <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

      <div class="grid grid-2">
        <div>
          <label for="work_date">Work Date</label>
          <input
            class="input"
            type="date"
            id="work_date"
            name="work_date"
            max="<?= e(date('Y-m-d')) ?>"
            required
          >
        </div>

        <div></div>
      </div>

      <div class="grid grid-2">
        <div>
          <label for="start_time">Start Time</label>
          <input
            class="input"
            type="time"
            id="start_time"
            name="start_time"
            required
          >
        </div>

        <div>
          <label for="end_time">End Time</label>
          <input
            class="input"
            type="time"
            id="end_time"
            name="end_time"
            required
          >
        </div>
      </div>

      <div>
        <label for="reason">Reason</label>
        <textarea
          class="input"
          id="reason"
          name="reason"
          rows="4"
          placeholder="Explain why overtime was needed..."
          required
        ></textarea>
      </div>

      <div class="small" style="margin-top:8px;">
        The system will compute the total overtime minutes from your start and end time.
      </div>

      <div class="actions" style="margin-top:14px;">
        <button class="btn primary" type="submit">Submit Overtime Request</button>
      </div>
    </form>
  </div>

  <div class="card">
    <h2 style="margin-top:0;">Approval Flow</h2>
    <div class="small">Your overtime request now follows this flow:</div>

    <ul style="margin-top:8px; padding-left:18px;">
      <li>You submit the request with the actual rendered time.</li>
      <li>The request is routed for review.</li>
      <li>Operator approves or declines it.</li>
      <li>Only approved overtime is counted in payroll.</li>
    </ul>

    <div class="small" style="margin-top:10px;">
      Status meanings:
    </div>
    <ul style="margin-top:8px; padding-left:18px;">
      <li><b>pending operator</b> - waiting for Operator review</li>
      <li><b>approved</b> - included in payroll computation</li>
      <li><b>declined</b> - not payable</li>
    </ul>
  </div>
</div>

<div style="height:14px;"></div>

<div class="card">
  <h2 style="margin-top:0;">Request History</h2>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:120px;">Date</th>
          <th style="min-width:120px;">Start</th>
          <th style="min-width:120px;">End</th>
          <th style="min-width:120px;">Minutes</th>
          <th style="min-width:120px;">Approved</th>
          <th style="min-width:140px;">Status</th>
          <th style="min-width:220px;">Reason</th>
          <th style="min-width:220px;">Remarks</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr>
            <td colspan="8" class="small" style="text-align:center;">No overtime requests yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <?php
              $status = strtolower((string)($r['status'] ?? 'pending_bu_head'));
              $badgeClass = ot_status_badge_class($status);
            ?>
            <tr>
              <td data-label="Date"><?= e($r['work_date'] ?? '-') ?></td>
              <td data-label="Start"><?= e($r['start_time'] ?? '-') ?></td>
              <td data-label="End"><?= e($r['end_time'] ?? '-') ?></td>
              <td data-label="Minutes"><?= e((string)($r['minutes_ot'] ?? 0)) ?></td>
              <td data-label="Approved"><?= e((string)($r['approved_minutes'] ?? 0)) ?></td>
              <td data-label="Status">
                <span class="badge <?= e($badgeClass) ?>"><?= e(ot_status_label($status)) ?></span>
              </td>
              <td data-label="Reason"><?= e($r['reason'] ?? '-') ?></td>
              <td data-label="Remarks"><?= e($r['remarks'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
