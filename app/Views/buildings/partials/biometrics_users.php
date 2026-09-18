<?php
$audit = is_array($audit ?? null) ? $audit : [];
$summary = is_array($audit['summary'] ?? null) ? $audit['summary'] : [];
$deviceUsers = is_array($audit['device_users'] ?? null) ? $audit['device_users'] : [];
$expectedEmployees = is_array($audit['expected_employees'] ?? null) ? $audit['expected_employees'] : [];
$missingEmployees = array_values(array_filter(
  $expectedEmployees,
  static fn(array $employee): bool => ($employee['status'] ?? '') === 'missing'
));
$statusLabels = [
  'matched' => 'Matched',
  'name_mismatch' => 'Name mismatch',
  'unexpected' => 'Unexpected ID',
  'duplicate_id' => 'Duplicate ID',
  'admin' => 'Device admin',
];
?>
<div class="biometrics-user-audit">
  <div class="biometrics-user-audit-head">
    <div>
      <h4><?= e((string)($audit['device_name'] ?? 'Biometric device')) ?></h4>
      <div class="small">
        <?= e((string)($audit['building_name'] ?? '')) ?>
        &middot; Checked <?= e((string)($audit['audited_at_text'] ?? 'now')) ?>
      </div>
    </div>
    <span class="badge <?= !empty($audit['has_issues']) ? 'biometrics-audit-badge-issue' : 'biometrics-audit-badge-clean' ?>">
      <?= !empty($audit['has_issues']) ? e((string)($summary['issues'] ?? 0)) . ' issue(s)' : 'Roster matched' ?>
    </span>
  </div>

  <div class="biometrics-audit-summary">
    <?php foreach ([
      'expected' => 'Expected',
      'enrolled' => 'On device',
      'matched' => 'Matched',
      'missing' => 'Missing',
      'unexpected' => 'Unexpected',
      'name_mismatches' => 'Wrong name',
    ] as $key => $label): ?>
      <div class="biometrics-audit-stat <?= in_array($key, ['missing', 'unexpected', 'name_mismatches'], true) && (int)($summary[$key] ?? 0) > 0 ? 'has-issue' : '' ?>">
        <strong><?= e((string)($summary[$key] ?? 0)) ?></strong>
        <span><?= e($label) ?></span>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="biometrics-audit-warning">
    <?= e((string)($audit['identity_note'] ?? 'This compares IDs and names only; it does not verify fingerprint ownership.')) ?>
  </div>

  <h4 class="biometrics-audit-section-title">Users currently stored on the device</h4>
  <div class="table-wrap biometrics-users-table-wrap">
    <table class="table biometrics-users-table">
      <thead>
        <tr>
          <th>Biometric ID</th>
          <th>Internal UID</th>
          <th>Stored name</th>
          <th>Expected employee</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($deviceUsers !== []): ?>
          <?php foreach ($deviceUsers as $user): ?>
            <?php
              $status = (string)($user['status'] ?? 'unexpected');
              $expected = is_array($user['expected_employee'] ?? null) ? $user['expected_employee'] : null;
            ?>
            <tr>
              <td data-label="Biometric ID"><strong><?= e((string)($user['biometric_id'] ?? '')) ?></strong></td>
              <td data-label="Internal UID"><?= e((string)($user['internal_uid'] ?? '')) ?></td>
              <td data-label="Stored name"><?= e((string)($user['name'] ?? 'Unnamed')) ?></td>
              <td data-label="Expected employee">
                <?php if ($expected): ?>
                  <strong><?= e((string)($expected['name'] ?? '')) ?></strong>
                  <div class="small"><?= e(trim((string)($expected['employee_no'] ?? '') . ' · ' . (string)($expected['agency_name'] ?? ''), ' ·')) ?></div>
                <?php else: ?>
                  <span class="small">No active employee with this ID in the building</span>
                <?php endif; ?>
              </td>
              <td data-label="Status">
                <span class="biometrics-audit-status is-<?= e($status) ?>"><?= e((string)($statusLabels[$status] ?? ucfirst($status))) ?></span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="5" class="small">The device returned an empty user list.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($missingEmployees !== []): ?>
    <h4 class="biometrics-audit-section-title">Expected employees missing from this device</h4>
    <div class="biometrics-missing-list">
      <?php foreach ($missingEmployees as $employee): ?>
        <div class="biometrics-missing-item">
          <strong>ID <?= e((string)($employee['biometric_id'] ?? '')) ?> &middot; <?= e((string)($employee['name'] ?? '')) ?></strong>
          <span><?= e(trim((string)($employee['employee_no'] ?? '') . ' · ' . (string)($employee['agency_name'] ?? ''), ' ·')) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
