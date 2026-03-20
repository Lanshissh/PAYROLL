<?php
/** @var array $logs */
/** @var array $filters */
/** @var int $page */
/** @var int $perPage */
/** @var int $total */
/** @var int $totalPages */

$q = $filters['q'] ?? '';
$action = $filters['action'] ?? '';
$from = $filters['from'] ?? '';
$to = $filters['to'] ?? '';

function audit_qs(array $overrides = []): string {
  $base = $_GET;
  foreach ($overrides as $k => $v) {
    if ($v === null || $v === '') unset($base[$k]);
    else $base[$k] = $v;
  }
  return '?' . http_build_query($base);
}

$actionOptions = [
  '' => 'All',
  'login' => 'Login',
  'logout' => 'Logout',
  'login_failed' => 'Login Failed',
  'create' => 'Create',
  'update' => 'Update',
  'delete' => 'Delete',
  'deactivate' => 'Deactivate',
  'submit' => 'Submit',
  'finalize' => 'Finalize',
  'password_change' => 'Password Change',
];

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

<div class="card" style="margin-bottom:12px;">
  <form method="get" class="row" style="align-items:end;">
    <div style="flex:1; min-width:220px;">
      <label>Search</label>
      <input class="input" type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="User, username, or description">
    </div>

    <div style="width:220px; min-width:180px;">
      <label>Action</label>
      <select class="input" name="action">
        <?php foreach ($actionOptions as $val => $label): ?>
          <option value="<?= htmlspecialchars($val) ?>" <?= ($action === $val ? 'selected' : '') ?>>
            <?= htmlspecialchars($label) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div style="width:180px;">
      <label>From</label>
      <input class="input" type="date" name="from" value="<?= htmlspecialchars($from) ?>">
    </div>

    <div style="width:180px;">
      <label>To</label>
      <input class="input" type="date" name="to" value="<?= htmlspecialchars($to) ?>">
    </div>

    <div class="actions">
      <button class="btn primary" type="submit">Filter</button>
      <a class="btn" href="<?= audit_qs(['q'=>'','action'=>'','from'=>'','to'=>'','page'=>1]) ?>">Reset</a>
    </div>
  </form>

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