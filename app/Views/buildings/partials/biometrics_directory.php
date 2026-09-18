<?php
use App\Core\CSRF;
use App\Core\Response;

$biometricsDevices = $biometricsDevices ?? [];
$biometricsHealthDevices = $biometricsHealthDevices ?? $biometricsDevices;
$biometricsWanIps = is_array($biometricsWanIps ?? null) ? array_values($biometricsWanIps) : [];
$hasBiometricsFilter = !empty($hasBiometricsFilter);
$liveStatusText = (string)($liveStatusText ?? 'Realtime refresh every 10 seconds.');
$activeHealthDevices = array_values(array_filter($biometricsHealthDevices, static fn(array $device): bool => (int)($device['is_active'] ?? 0) === 1));
$offlineHealthDevices = array_values(array_filter($activeHealthDevices, static fn(array $device): bool => empty($device['is_online'])));
$auditIssueDevices = array_values(array_filter($activeHealthDevices, static fn(array $device): bool =>
  !empty($device['is_online']) && !empty($device['enrollment_needs_attention'])
));
$auditPendingDevices = array_values(array_filter($activeHealthDevices, static fn(array $device): bool =>
  !empty($device['is_online']) && empty($device['enrollment_audit_is_fresh'])
));
$activeHealthCount = count($activeHealthDevices);
$offlineHealthCount = count($offlineHealthDevices);
$onlineHealthCount = max(0, $activeHealthCount - $offlineHealthCount);
$auditIssueCount = count($auditIssueDevices);
$auditPendingCount = count($auditPendingDevices);
$attentionCount = $offlineHealthCount + $auditIssueCount;
$healthState = $activeHealthCount === 0
  ? 'empty'
  : ($attentionCount > 0 ? 'error' : ($auditPendingCount > 0 ? 'warning' : 'healthy'));
$healthTitle = $healthState === 'healthy'
  ? 'All active biometric devices are healthy'
  : ($healthState === 'error'
    ? ($attentionCount === 1
      ? '1 biometric device needs attention'
      : $attentionCount . ' biometric devices need attention')
    : ($healthState === 'warning' ? 'Enrollment audit required' : 'No active biometric devices to monitor'));
$healthMessage = $healthState === 'healthy'
  ? $onlineHealthCount . ' of ' . $activeHealthCount . ' active devices are online and their cached enrollment rosters match.'
  : ($healthState === 'error'
    ? $onlineHealthCount . ' of ' . $activeHealthCount . ' active devices are online. Review the connection or enrollment issues below.'
    : ($healthState === 'warning'
      ? $auditPendingCount . ' online device(s) need a current user-list check. Open User List on each device to audit it.'
      : 'Activate a device to begin health monitoring.'));
$offlineIds = array_map(static fn(array $device): int => (int)($device['id'] ?? 0), $offlineHealthDevices);
sort($offlineIds, SORT_NUMERIC);
$auditSignatures = array_map(static function (array $device): string {
  $summary = is_array($device['enrollment_audit']['summary'] ?? null) ? $device['enrollment_audit']['summary'] : [];
  return (int)($device['id'] ?? 0) . '-' . (int)($summary['missing'] ?? 0) . '-' . (int)($summary['unexpected'] ?? 0) . '-' . (int)($summary['name_mismatches'] ?? 0);
}, $auditIssueDevices);
sort($auditSignatures, SORT_NATURAL);
$pendingIds = array_map(static fn(array $device): int => (int)($device['id'] ?? 0), $auditPendingDevices);
sort($pendingIds, SORT_NUMERIC);
$healthSignature = $healthState . ':' . $activeHealthCount . ':off=' . implode(',', $offlineIds) . ':audit=' . implode(',', $auditSignatures) . ':pending=' . implode(',', $pendingIds);
?>
<div class="card biometrics-panel">
  <div class="biometrics-panel-head">
    <div>
      <h2>Device Directory</h2>
      <p>Track ZKTeco devices by assigned building, network address, live reachability, and which device acts as the enrollment source for importing and pushing employee templates.</p>
    </div>
    <div class="biometrics-live-stack">
      <span class="biometrics-count-pill"><?= e((string)count($biometricsDevices)) ?> devices</span>
      <span class="biometrics-live-status" id="biometrics-live-status-text"><?= e($liveStatusText) ?></span>
    </div>
  </div>

  <div
    class="biometrics-health-notice is-<?= e($healthState) ?>"
    data-biometrics-health
    data-health-state="<?= e($healthState) ?>"
    data-health-signature="<?= e($healthSignature) ?>"
    data-health-title="<?= e($healthTitle) ?>"
    data-health-message="<?= e($healthMessage) ?>"
    role="<?= $healthState === 'error' ? 'alert' : 'status' ?>"
    aria-live="polite"
  >
    <span class="biometrics-health-icon" aria-hidden="true"><?= $healthState === 'healthy' ? '&#10003;' : ($healthState === 'error' ? '!' : ($healthState === 'warning' ? '?' : '&minus;')) ?></span>
    <div class="biometrics-health-body">
      <div class="biometrics-health-title"><?= e($healthTitle) ?></div>
      <div class="biometrics-health-summary"><?= e($healthMessage) ?></div>
      <?php if ($offlineHealthDevices !== []): ?>
        <div class="biometrics-health-errors" aria-label="Offline biometric devices">
          <?php foreach ($offlineHealthDevices as $offlineDevice): ?>
            <?php
              $checkedAt = (int)($offlineDevice['reachability_checked_at'] ?? 0);
              $isFresh = !empty($offlineDevice['reachability_is_fresh']);
              $completedStatus = strtolower(trim((string)($offlineDevice['reachability_completed_status'] ?? '')));
              $reason = $checkedAt <= 0
                ? 'not checked yet'
                : (!$isFresh ? 'health check is stale' : ($completedStatus === 'failed' ? 'connection failed' : 'offline'));
            ?>
            <span
              class="biometrics-health-error-chip"
              title="<?= e($checkedAt > 0 ? 'Last checked ' . date('M d, Y h:i:s A', $checkedAt) : 'No device health check recorded') ?>"
            >
              <?= e((string)($offlineDevice['device_name'] ?? 'Device')) ?>
              &middot;
              <?= e((string)($offlineDevice['building_name'] ?? 'Unassigned')) ?>
              &middot;
              <?= e($reason) ?>
            </span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if ($auditIssueDevices !== []): ?>
        <div class="biometrics-health-errors" aria-label="Biometric enrollment issues">
          <?php foreach ($auditIssueDevices as $auditDevice): ?>
            <?php $auditSummary = is_array($auditDevice['enrollment_audit']['summary'] ?? null) ? $auditDevice['enrollment_audit']['summary'] : []; ?>
            <span class="biometrics-health-error-chip">
              <?= e((string)($auditDevice['device_name'] ?? 'Device')) ?>
              &middot; <?= e((string)($auditSummary['missing'] ?? 0)) ?> missing
              &middot; <?= e((string)($auditSummary['unexpected'] ?? 0)) ?> unexpected
              &middot; <?= e((string)($auditSummary['name_mismatches'] ?? 0)) ?> wrong name
            </span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if ($healthState === 'warning' && $auditPendingDevices !== []): ?>
        <div class="biometrics-health-errors" aria-label="Biometric devices awaiting enrollment audit">
          <?php foreach ($auditPendingDevices as $pendingDevice): ?>
            <span class="biometrics-health-error-chip">
              <?= e((string)($pendingDevice['device_name'] ?? 'Device')) ?>
              &middot; user list not checked recently
            </span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <span class="biometrics-health-refresh-note">Updates every 10 seconds</span>
  </div>

  <div class="table-wrap biometrics-scroll biometrics-table">
    <table class="table">
      <thead>
        <tr>
          <th style="width:90px;">ID</th>
          <th style="width:290px;">Device</th>
          <th style="width:190px;">Building</th>
          <th style="width:220px;">Network</th>
          <th style="width:110px;">Status</th>
          <th class="biometrics-actions-col"><span class="biometrics-actions-title">Actions</span></th>
        </tr>
      </thead>
      <tbody>
      <?php if ($biometricsDevices !== []): ?>
        <?php foreach ($biometricsDevices as $device): ?>
          <?php $isActive = (int)($device['is_active'] ?? 0) === 1; ?>
          <?php $isOnline = !empty($device['is_online']); ?>
          <?php $isEnrollmentDevice = (int)($device['is_enrollment_device'] ?? 0) === 1; ?>
          <?php
            $deviceIp = trim((string)($device['ip_address'] ?? ''));
            $preferredWanIndex = array_search($deviceIp, $biometricsWanIps, true);
            $alternateWanIndex = null;
            foreach ($biometricsWanIps as $wanIndex => $wanIp) {
              if ($wanIp !== $deviceIp) {
                $alternateWanIndex = (int)$wanIndex;
                break;
              }
            }
          ?>
          <tr>
            <td data-label="ID">
              <span class="biometrics-id-badge">#<?= e((string)($device['id'] ?? '')) ?></span>
            </td>
            <td data-label="Device">
              <div class="biometrics-device-name"><?= e((string)($device['device_name'] ?? '')) ?></div>
              <div class="biometrics-device-meta">
                <span class="biometrics-meta-chip"><?= e((string)($device['device_model'] ?? 'K40')) ?></span>
                <?php if (!empty($device['serial_number'])): ?>
                  <span class="biometrics-meta-chip muted">SN <?= e((string)$device['serial_number']) ?></span>
                <?php endif; ?>
                <?php if ($isEnrollmentDevice): ?>
                  <span class="biometrics-role-badge">Enrollment Device</span>
                <?php endif; ?>
              </div>
            </td>
            <td data-label="Building">
              <div class="biometrics-building">
                <div class="biometrics-building-name"><?= e((string)($device['building_name'] ?? '')) ?></div>
                <div class="biometrics-building-note">Assigned building</div>
              </div>
            </td>
            <td data-label="Network">
              <div class="biometrics-network">
                <div class="biometrics-network-ip"><?= e($deviceIp) ?></div>
                <div class="biometrics-network-port">Port <?= e((string)($device['port'] ?? '4370')) ?></div>
                <?php if ($preferredWanIndex !== false): ?>
                  <div class="biometrics-network-port">Preferred WAN <?= e((string)((int)$preferredWanIndex + 1)) ?></div>
                <?php endif; ?>
                <?php if ($isActive && $alternateWanIndex !== null): ?>
                  <form method="post" action="<?= e(Response::url('/buildings/biometrics/switch-wan')) ?>" data-confirm="Switch <?= e((string)($device['device_name'] ?? 'this device')) ?> to prefer WAN <?= e((string)($alternateWanIndex + 1)) ?>? Automatic failover will remain enabled.">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)($device['id'] ?? '')) ?>">
                    <input type="hidden" name="wan_ip" value="<?= e((string)$biometricsWanIps[$alternateWanIndex]) ?>">
                    <button class="btn biometrics-wan-switch" type="submit">Switch to WAN <?= e((string)($alternateWanIndex + 1)) ?></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
            <td data-label="Status">
              <div class="biometrics-status-wrap">
                <span
                  class="badge biometrics-status-badge <?= $isOnline ? 'is-online' : 'is-offline' ?>"
                  title="<?= e(!empty($device['reachability_checked_at']) ? 'Last checked ' . date('M d, Y h:i:s A', (int)$device['reachability_checked_at']) : 'No successful device check recorded') ?>"
                >
                  <?= $isOnline ? 'Online' : 'Offline' ?>
                </span>
              </div>
            </td>
            <td data-label="Actions" class="table-actions-cell">
              <div class="actions row-actions">
                <button
                  class="btn"
                  type="button"
                  data-open-modal="biometricEditModal"
                  data-id="<?= e((string)($device['id'] ?? '')) ?>"
                  data-building_id="<?= e((string)($device['building_id'] ?? '')) ?>"
                  data-device_name="<?= e((string)($device['device_name'] ?? '')) ?>"
                  data-device_model="<?= e((string)($device['device_model'] ?? 'K40')) ?>"
                  data-ip_address="<?= e((string)($device['ip_address'] ?? '')) ?>"
                  data-port="<?= e((string)($device['port'] ?? '4370')) ?>"
                  data-serial_number="<?= e((string)($device['serial_number'] ?? '')) ?>"
                  data-notes="<?= e((string)($device['notes'] ?? '')) ?>"
                  data-is_active="<?= e((string)($device['is_active'] ?? '1')) ?>"
                  data-is_enrollment_device="<?= e((string)($device['is_enrollment_device'] ?? '0')) ?>"
                >Edit</button>

                <button
                  class="btn primary"
                  type="button"
                  data-open-modal="biometricControlModal"
                  data-id="<?= e((string)($device['id'] ?? '')) ?>"
                  data-device_name="<?= e((string)($device['device_name'] ?? '')) ?>"
                  data-building_name="<?= e((string)($device['building_name'] ?? '')) ?>"
                  data-is_enrollment_device="<?= e((string)($device['is_enrollment_device'] ?? '0')) ?>"
                >Control</button>

                <button
                  class="btn"
                  type="button"
                  data-open-modal="biometricUsersModal"
                  data-biometrics-users
                  data-id="<?= e((string)($device['id'] ?? '')) ?>"
                  data-device_name="<?= e((string)($device['device_name'] ?? '')) ?>"
                  data-building_name="<?= e((string)($device['building_name'] ?? '')) ?>"
                  data-is-online="<?= $isOnline ? '1' : '0' ?>"
                >User List</button>

                <?php if ($isActive): ?>
                  <form method="post" action="<?= e(Response::url('/buildings/biometrics/inactive')) ?>" data-confirm="Mark this biometrics device inactive?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)($device['id'] ?? '')) ?>">
                    <button class="btn danger" type="submit">Inactive</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="6" class="small biometrics-empty">
            <?= $hasBiometricsFilter ? 'No biometrics devices matched the selected filter.' : 'No biometrics devices added yet.' ?>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
