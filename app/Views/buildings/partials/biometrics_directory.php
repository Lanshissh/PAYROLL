<?php
use App\Core\CSRF;
use App\Core\Response;

$biometricsDevices = $biometricsDevices ?? [];
$hasBiometricsFilter = !empty($hasBiometricsFilter);
$liveStatusText = (string)($liveStatusText ?? 'Realtime refresh every 10 seconds.');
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
                <div class="biometrics-network-ip"><?= e((string)($device['ip_address'] ?? '')) ?></div>
                <div class="biometrics-network-port">Port <?= e((string)($device['port'] ?? '4370')) ?></div>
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
