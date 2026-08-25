<?php
declare(strict_types=1);

use App\Core\DB;
use App\Models\AuditLog;
use App\Models\BiometricsDevice;
use App\Services\ZK\ZKEnrollmentPushService;

require dirname(__DIR__) . '/app/bootstrap.php';

@set_time_limit(0);

$deviceId = (int)($argv[1] ?? 0);
$actorUserId = max(0, (int)($argv[2] ?? 0));
$stateDir = dirname(__DIR__) . '/app/storage/realtime_sync';
$jobLock = null;
$deviceLocks = [];
$statePath = $stateDir . '/manual_enrollment_push_device_' . $deviceId . '.json';

$writeState = static function (array $state) use ($stateDir, $statePath): void {
    if (!is_dir($stateDir) && !@mkdir($stateDir, 0775, true) && !is_dir($stateDir)) {
        return;
    }
    @file_put_contents($statePath, json_encode($state, JSON_UNESCAPED_SLASHES));
};

try {
    if ($deviceId <= 0) {
        throw new RuntimeException('Invalid enrollment device ID.');
    }

    $device = BiometricsDevice::find($deviceId);
    if (!$device || (int)($device['is_active'] ?? 0) !== 1 || (int)($device['is_enrollment_device'] ?? 0) !== 1) {
        throw new RuntimeException('The enrollment source is missing or inactive.');
    }

    if (!is_dir($stateDir) && !@mkdir($stateDir, 0775, true) && !is_dir($stateDir)) {
        throw new RuntimeException('Unable to create the biometric job directory.');
    }

    $jobLock = @fopen($stateDir . '/manual_enrollment_push_device_' . $deviceId . '.lock', 'c+');
    if (!is_resource($jobLock) || !@flock($jobLock, LOCK_EX | LOCK_NB)) {
        throw new RuntimeException('An enrollment push is already running for this device.');
    }

    $writeState([
        'last_started_at' => time(),
        'last_finished_at' => null,
        'last_status' => 'queued',
        'device_id' => $deviceId,
    ]);

    $buildingId = (int)($device['building_id'] ?? 0);
    $lockDeviceIds = [$deviceId];
    foreach (BiometricsDevice::activeByBuilding($buildingId) as $target) {
        $targetId = (int)($target['id'] ?? 0);
        if ($targetId > 0) {
            $lockDeviceIds[] = $targetId;
        }
    }
    $lockDeviceIds = array_values(array_unique($lockDeviceIds));
    sort($lockDeviceIds, SORT_NUMERIC);

    foreach ($lockDeviceIds as $lockDeviceId) {
        $handle = @fopen($stateDir . '/device_' . $lockDeviceId . '.lock', 'c+');
        if (!is_resource($handle) || !@flock($handle, LOCK_EX)) {
            throw new RuntimeException('Unable to reserve biometric device ' . $lockDeviceId . '.');
        }
        $deviceLocks[] = $handle;
    }

    $startedAt = time();
    $writeState([
        'last_started_at' => $startedAt,
        'last_finished_at' => null,
        'last_status' => 'running',
        'device_id' => $deviceId,
    ]);

    $result = ZKEnrollmentPushService::pushBuildingEnrollments($device);
    $summary = [
        'source_users' => (int)($result['source_users'] ?? 0),
        'eligible_users' => (int)($result['eligible_users'] ?? 0),
        'target_devices' => (int)($result['target_devices'] ?? 0),
        'replicated_writes' => (int)($result['replicated_writes'] ?? 0),
        'failed_writes' => (int)($result['failed_writes'] ?? 0),
        'device_failures' => (int)($result['device_failures'] ?? 0),
        'skipped_no_templates' => (int)($result['skipped_no_templates'] ?? 0),
        'message' => (string)($result['message'] ?? ''),
    ];
    $ok = $summary['failed_writes'] === 0 && $summary['device_failures'] === 0;

    AuditLog::log(
        $actorUserId > 0 ? $actorUserId : null,
        $ok ? 'Biometrics Enrollment Push' : 'Biometrics Enrollment Push Failed',
        "Background worker\nSource Device ID: {$deviceId}\n" . json_encode($summary, JSON_UNESCAPED_SLASHES)
    );
    $writeState([
        'last_started_at' => $startedAt,
        'last_finished_at' => time(),
        'last_status' => $ok ? 'ok' : 'failed',
        'device_id' => $deviceId,
        'summary' => $summary,
    ]);
} catch (Throwable $e) {
    $writeState([
        'last_started_at' => time(),
        'last_finished_at' => time(),
        'last_status' => 'failed',
        'device_id' => $deviceId,
        'error' => $e->getMessage(),
    ]);
    AuditLog::log(
        $actorUserId > 0 ? $actorUserId : null,
        'Biometrics Enrollment Push Failed',
        "Background worker\nSource Device ID: {$deviceId}\nError: " . $e->getMessage()
    );
    exit(1);
} finally {
    foreach (array_reverse($deviceLocks) as $handle) {
        if (is_resource($handle)) {
            @flock($handle, LOCK_UN);
            @fclose($handle);
        }
    }
    if (is_resource($jobLock)) {
        @flock($jobLock, LOCK_UN);
        @fclose($jobLock);
    }
}
