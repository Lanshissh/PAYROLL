<?php
use App\Core\Response;

/** @var array $logs */
/** @var array $filters */
/** @var array $actionOptions */
/** @var int $page */
/** @var int $perPage */
/** @var int $total */
/** @var int $totalPages */

$q = $filters['q'] ?? '';
$action = $filters['action'] ?? '';
$from = $filters['from'] ?? '';
$to = $filters['to'] ?? '';
$hasAuditFilter = $q !== '' || $action !== '' || $from !== '' || $to !== '';

function audit_qs(array $overrides = []): string {
  $base = $_GET;
  foreach ($overrides as $k => $v) {
    if ($v === null || $v === '') unset($base[$k]);
    else $base[$k] = $v;
  }
  return '?' . http_build_query($base);
}

function fmt_action(string $a): string {
  return $a === '' ? '' : ucfirst(str_replace('_', ' ', $a));
}
?>

<div class="page-header">
  <div>
    <h1>Audit Logs</h1>
    <p class="small">Admin only. Latest activities across the system.</p>
  </div>
</div>

<div class="modal-overlay audit-log-filter-modal" id="auditLogFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="auditLogFilterTitle" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="auditLogFilterTitle">Filter Audit Logs</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Search by user, action, description, or narrow the range by date.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
    </div>

    <form method="get" action="<?= e(Response::url('/audit-logs')) ?>" class="audit-log-filter-form">
      <div class="modal-body">
        <div class="row" style="gap:14px;">
          <div style="flex:1 1 220px;">
            <label>Search</label>
            <input class="input" type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="User, username, action, or description">
          </div>

          <div style="flex:1 1 220px;">
            <label>Action</label>
            <select class="input" name="action">
              <option value="">All actions</option>
              <?php foreach ($actionOptions as $option): ?>
                <option value="<?= htmlspecialchars($option) ?>" <?= ($action === $option ? 'selected' : '') ?>>
                  <?= htmlspecialchars(fmt_action($option)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div style="flex:1 1 180px;">
            <label>From</label>
            <input class="input" type="date" name="from" value="<?= htmlspecialchars($from) ?>">
          </div>

          <div style="flex:1 1 180px;">
            <label>To</label>
            <input class="input" type="date" name="to" value="<?= htmlspecialchars($to) ?>">
          </div>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Apply Filter</button>
        <?php if ($hasAuditFilter): ?>
          <a class="btn" href="<?= e(Response::url('/audit-logs')) ?>">Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="card" style="margin-bottom:12px;">
  <div class="small" style="margin-top:10px;">
    Showing <strong><?= (int)$total ?></strong> log(s)
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="width:170px;">Date/Time</th>
          <th style="width:240px;">User</th>
          <th style="width:140px;">Action</th>
          <th>Description</th>
          <th style="width:150px;">IP</th>
        </tr>
      </thead>

      <tbody>
        <?php if (!$logs): ?>
          <tr>
            <td colspan="5" class="small">No audit logs yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($logs as $l): ?>
            <?php
              $dt = $l['created_at'] ?? '';
              $uname = $l['user_name'] ?? '—';
              $uuser = $l['user_username'] ?? '—';
              $urole = $l['user_role'] ?? '—';
              $act = $l['action'] ?? '';
              $desc = $l['description'] ?? '';
              $ip = $l['ip_address'] ?? '';
              $badgeClass = $act !== '' ? ('badge ' . $act) : 'badge';
            ?>
            <tr>
              <td data-label="Date/Time"><?= htmlspecialchars($dt) ?></td>

              <td data-label="User">
                <strong><?= htmlspecialchars($uname) ?></strong><br>
                <span class="small">@<?= htmlspecialchars($uuser) ?> · <?= htmlspecialchars($urole) ?></span>
              </td>

              <td data-label="Action">
                <span class="<?= htmlspecialchars($badgeClass) ?>"><?= htmlspecialchars(fmt_action($act)) ?></span>
              </td>

              <td data-label="Description"><?= nl2br(htmlspecialchars($desc)) ?></td>

              <td data-label="IP"><?= htmlspecialchars($ip) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
    <div style="display:flex; justify-content:space-between; align-items:center; padding-top:12px; gap:12px; flex-wrap:wrap;">
      <div class="small">
        Page <?= (int)$page ?> of <?= (int)$totalPages ?>
      </div>

      <div class="actions">
        <a class="btn"
           <?= ($page <= 1 ? 'aria-disabled="true" style="pointer-events:none;opacity:.6;"' : '') ?>
           href="<?= audit_qs(['page' => max(1, $page - 1)]) ?>">
          Prev
        </a>

        <a class="btn"
           <?= ($page >= $totalPages ? 'aria-disabled="true" style="pointer-events:none;opacity:.6;"' : '') ?>
           href="<?= audit_qs(['page' => min($totalPages, $page + 1)]) ?>">
          Next
        </a>
      </div>
    </div>
  <?php endif; ?>
</div>
