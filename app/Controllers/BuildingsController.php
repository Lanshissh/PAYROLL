<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\BiometricsDevice;
use App\Models\Building;
use App\Models\Employee;
use App\Models\EmployeeBiometric;
use App\Models\Holiday;
use App\Services\HolidayPayrollSyncService;
use App\Services\ZK\ZKEnrollmentPushService;
use App\Services\ZK\ZKEnrollmentAuditService;
use App\Services\ZK\ZKEmployeeSyncService;
use App\Services\ZK\ZKService;

final class BuildingsController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin');
    $buildingSearch = trim((string)($_GET['q'] ?? ''));
    if (strlen($buildingSearch) > 120) {
      $buildingSearch = substr($buildingSearch, 0, 120);
    }
    $hasBuildingFilter = $buildingSearch !== '';

    $buildings = Building::all();

    $this->view('buildings/index', [
      'title' => 'Buildings',
      'headerFilter' => [
        'modal' => 'buildingFilterModal',
        'label' => 'Filter',
        'active' => $hasBuildingFilter,
        'count' => $hasBuildingFilter ? 1 : 0,
      ],
      'buildings' => $this->filterBuildings($buildings, $buildingSearch),
      'holidayGroups' => Holiday::groups(),
      'buildingSearch' => $buildingSearch,
      'hasBuildingFilter' => $hasBuildingFilter,
    ]);
  }

  public function biometrics(): void {
    Auth::requireRole('admin');

    [$deviceSearch, $deviceStatus] = $this->biometricsFiltersFromRequest();
    $hasBiometricsFilter = $deviceSearch !== '' || $deviceStatus !== 'all';
    $biometricsFilterCount = ($deviceSearch !== '' ? 1 : 0) + ($deviceStatus !== 'all' ? 1 : 0);
    $devices = $this->withBiometricsEnrollmentAudits(
      $this->withBiometricsReachability(BiometricsDevice::all())
    );

    $this->view('buildings/biometrics', [
      'title' => 'Biometrics Devices',
      'headerFilter' => [
        'modal' => 'biometricsFilterModal',
        'label' => 'Filter',
        'active' => $hasBiometricsFilter,
        'count' => $biometricsFilterCount,
      ],
      'buildingOptions' => Building::all(),
      'biometricsDevices' => $this->filterBiometricsDevices($devices, $deviceSearch, $deviceStatus),
      'biometricsHealthDevices' => $devices,
      'biometricsWanIps' => ZKService::configuredWanFailoverIps(),
      'employeeOptions' => Employee::active(),
      'deviceSearch' => $deviceSearch,
      'deviceStatus' => $deviceStatus,
      'hasBiometricsFilter' => $hasBiometricsFilter,
    ]);
  }

  public function biometricsLive(): void {
    Auth::requireRole('admin');

    $this->releaseSessionLock();

    Response::json($this->buildBiometricsLivePayload());
  }

  public function biometricsUsers(): void {
    Auth::requireRole('admin');

    $deviceId = (int)($_GET['id'] ?? 0);
    $device = $deviceId > 0 ? BiometricsDevice::find($deviceId) : null;
    if (!$device || (int)($device['is_active'] ?? 0) !== 1) {
      Response::json(['ok' => false, 'error' => 'The active biometric device was not found.'], 404);
      return;
    }

    $this->releaseSessionLock();

    try {
      $audit = ZKEnrollmentAuditService::auditDevice($device);
      Response::json([
        'ok' => true,
        'html' => View::capture('buildings/partials/biometrics_users', [
          'audit' => $audit,
          'standaloneLayout' => true,
        ]),
        'audit' => [
          'device_id' => (int)$audit['device_id'],
          'audited_at' => (int)$audit['audited_at'],
          'summary' => $audit['summary'],
          'has_issues' => !empty($audit['has_issues']),
        ],
      ]);
    } catch (\Throwable $error) {
      Response::json([
        'ok' => false,
        'error' => 'Unable to read the biometric user list. ' . $error->getMessage(),
      ], 503);
    }
  }

  public function biometricsAutoSync(): void {
    Auth::requireRole('admin');

    $actorUserId = (int)(Auth::id() ?? 0);
    $this->releaseSessionLock();

    $result = $this->runRealtimeBiometricsSync($actorUserId);
    $payload = $this->buildBiometricsLivePayload((string)($result['live_status_text'] ?? ''));
    $payload['auto_sync'] = [
      'summary' => $result['summary'] ?? [],
      'notes' => $result['notes'] ?? [],
    ];

    Response::json($payload);
  }

  public function biometricsRealtimeHeartbeat(): void {
    Auth::requireRole('admin');

    $actorUserId = (int)(Auth::id() ?? 0);
    $this->releaseSessionLock();

    Response::json($this->runRealtimeBiometricsSync($actorUserId));
  }

  // MODAL-BASED UX: no separate create page anymore
  public function create(): void {
    Auth::requireRole('admin');
    $this->redirect('/buildings');
  }

  public function store(): void {
    Auth::requireRole('admin');

    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
      flash_set('error', 'Name required.');
      $this->redirect('/buildings');
    }

    $buildingCode = Building::nextBuildingCode();

    $holidayGroupId = (int)($_POST['holiday_group_id'] ?? 0);

    // Address is no longer used in Buildings (store empty string for compatibility)
    Building::create([
      'building_code' => $buildingCode,
      'name' => $name,
      'address' => '',
      'holiday_group_id' => $holidayGroupId,
    ]);

    flash_set('success', 'Building added.');
    $this->redirect('/buildings');
  }

  // MODAL-BASED UX: no separate edit page anymore
  public function edit(): void {
    Auth::requireRole('admin');
    $this->redirect('/buildings');
  }

  public function update(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid building.');
      $this->redirect('/buildings');
    }

    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
      flash_set('error', 'Name required.');
      $this->redirect('/buildings');
    }

    $building = Building::find($id);
    if (!$building) {
      flash_set('error', 'Building not found.');
      $this->redirect('/buildings');
    }

    $buildingCode = (string)($building['building_code'] ?? '');
    if ($buildingCode === '') {
      $buildingCode = Building::nextBuildingCode();
    }

    $holidayGroupId = (int)($_POST['holiday_group_id'] ?? 0);
    $oldHolidayGroupId = (int)($building['holiday_group_id'] ?? 0);

    // Address is no longer used in Buildings (keep empty string for compatibility)
    Building::update($id, [
      'building_code' => $buildingCode,
      'name' => $name,
      'address' => '',
      'holiday_group_id' => $holidayGroupId,
    ]);

    $updatedBuilding = Building::find($id);
    $newHolidayGroupId = (int)($updatedBuilding['holiday_group_id'] ?? 0);
    $sync = $newHolidayGroupId !== $oldHolidayGroupId
      ? HolidayPayrollSyncService::syncBuilding(
        $id,
        null,
        null,
        Auth::id() !== null ? (int)Auth::id() : null,
        'Building holiday set changed'
      )
      : [];

    flash_set('success', 'Updated.' . HolidayPayrollSyncService::flashMessage($sync));
    $this->redirect('/buildings');
  }

  public function delete(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
      Building::deactivate($id);
    }

    flash_set('success', 'Building marked inactive.');
    $this->redirect('/buildings');
  }

  public function storeBiometrics(): void {
    Auth::requireRole('admin');

    $payload = $this->validateBiometricsInput();
    if ($payload === null) {
      $this->redirect('/biometrics');
    }

    $id = BiometricsDevice::create($payload);

    AuditLog::log(
      Auth::id(),
      'create',
      "Biometrics Device Created\nDevice ID: {$id}\nBuilding ID: {$payload['building_id']}\nDevice Name: {$payload['device_name']}\nModel: {$payload['device_model']}\nIP: {$payload['ip_address']}:{$payload['port']}\nEnrollment Device: " . (!empty($payload['is_enrollment_device']) ? 'Yes' : 'No')
    );

    flash_set('success', 'Biometrics device added.');
    $this->redirect('/biometrics');
  }

  public function updateBiometrics(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid biometrics device.');
      $this->redirect('/biometrics');
    }

    $device = BiometricsDevice::find($id);
    if (!$device) {
      flash_set('error', 'Biometrics device not found.');
      $this->redirect('/biometrics');
    }

    $payload = $this->validateBiometricsInput();
    if ($payload === null) {
      $this->redirect('/biometrics');
    }

    BiometricsDevice::update($id, $payload);

    AuditLog::log(
      Auth::id(),
      'update',
      "Biometrics Device Updated\nDevice ID: {$id}\nBuilding ID: {$payload['building_id']}\nDevice Name: {$payload['device_name']}\nModel: {$payload['device_model']}\nIP: {$payload['ip_address']}:{$payload['port']}\nEnrollment Device: " . (!empty($payload['is_enrollment_device']) ? 'Yes' : 'No')
    );

    flash_set('success', 'Biometrics device updated.');
    $this->redirect('/biometrics');
  }

  public function deleteBiometrics(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid biometrics device.');
      $this->redirect('/biometrics');
    }

    $device = BiometricsDevice::find($id);
    if (!$device) {
      flash_set('error', 'Biometrics device not found.');
      $this->redirect('/biometrics');
    }

    BiometricsDevice::deactivate($id);

    AuditLog::log(
      Auth::id(),
      'inactive',
      "Biometrics Device Marked Inactive\nDevice ID: {$id}\nBuilding ID: ".(string)($device['building_id'] ?? '')."\nDevice Name: ".(string)($device['device_name'] ?? '')
    );

    flash_set('success', 'Biometrics device marked inactive.');
    $this->redirect('/biometrics');
  }

  public function switchBiometricsWan(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $targetIp = trim((string)($_POST['wan_ip'] ?? ''));
    $device = $id > 0 ? BiometricsDevice::find($id) : null;
    if (!$device) {
      flash_set('error', 'Biometrics device not found.');
      $this->redirect('/biometrics');
      return;
    }

    $wanIps = ZKService::configuredWanFailoverIps();
    $targetIndex = array_search($targetIp, $wanIps, true);
    if ($targetIndex === false) {
      flash_set('error', 'The selected WAN endpoint is not configured.');
      $this->redirect('/biometrics');
      return;
    }

    $previousIp = trim((string)($device['ip_address'] ?? ''));
    if ($previousIp === $targetIp) {
      flash_set('success', 'This device already prefers WAN ' . ((int)$targetIndex + 1) . '.');
      $this->redirect('/biometrics');
      return;
    }

    if (!BiometricsDevice::updateIpAddress($id, $targetIp)) {
      flash_set('error', 'Unable to switch the preferred WAN for this device.');
      $this->redirect('/biometrics');
      return;
    }

    AuditLog::log(
      Auth::id(),
      'Biometrics Preferred WAN Switched',
      "Device ID: {$id}\nDevice Name: " . (string)($device['device_name'] ?? '')
        . "\nPrevious IP: {$previousIp}\nPreferred WAN: " . ((int)$targetIndex + 1)
        . "\nNew IP: {$targetIp}\nAutomatic failover: enabled"
    );

    flash_set('success', (string)($device['device_name'] ?? 'Biometrics device') . ' now prefers WAN ' . ((int)$targetIndex + 1) . '. Automatic failover remains enabled.');
    $this->redirect('/biometrics');
  }

  public function syncBiometricsEmployees(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid biometrics device.');
      $this->redirect('/biometrics');
      return;
    }

    $device = BiometricsDevice::find($id);
    if (!$device) {
      flash_set('error', 'Biometrics device not found.');
      $this->redirect('/biometrics');
      return;
    }

    if ((int)($device['is_enrollment_device'] ?? 0) !== 1) {
      flash_set('error', 'Only the designated enrollment device can import employee UIDs.');
      $this->redirect('/biometrics');
      return;
    }

    $pendingFinalization = $this->finalizePendingBiometricsEnrollments($device);

    try {
      $result = ZKEmployeeSyncService::syncDeviceEmployees($device);
    } catch (\Throwable $e) {
      $debug = filter_var($_ENV['APP_DEBUG'] ?? '0', FILTER_VALIDATE_BOOLEAN);
      $friendly = 'Unable to import enrolled employee UIDs from the enrollment device. Please check the IP address, port, power, and network connection.';

      if ($debug) {
        $detail = $e->getMessage();
        if ($detail === '') {
          $detail = get_class($e);
        }
        $friendly .= ' Debug: ' . $detail;
      }

      AuditLog::log(
        Auth::id(),
        'Biometrics Enrollment Import Failed',
        "Device ID: {$id}\nDevice Name: " . (string)($device['device_name'] ?? '') . "\nIP: " . (string)($device['ip_address'] ?? '') . ':' . (string)($device['port'] ?? '4370') . "\nError: " . $e->getMessage()
      );

      flash_set('error', $friendly);
      $this->redirect('/biometrics');
      return;
    }

    $detailLines = [];
    foreach (($pendingFinalization['details'] ?? []) as $line) {
      $detailLines[] = (string)$line;
    }
    foreach (array_slice($result['details'] ?? [], 0, 25) as $line) {
      $detailLines[] = (string)$line;
    }

    if (count($result['details'] ?? []) > 25) {
      $detailLines[] = '... additional device records omitted from audit details.';
    }

    $description = [
      'Device ID: ' . $id,
      'Device Name: ' . (string)($device['device_name'] ?? ''),
      'IP: ' . (string)($device['ip_address'] ?? '') . ':' . (string)($device['port'] ?? '4370'),
      'Device Time: ' . (string)($result['device_time'] ?? 'unknown'),
      'Device Users: ' . (int)($result['total_users'] ?? 0),
      'Matched: ' . (int)($result['matched'] ?? 0),
      'New UID Assignments: ' . (int)($result['assigned'] ?? 0),
      'Updated Existing UIDs: ' . (int)($result['updated'] ?? 0),
      'Already Synced: ' . (int)($result['already_synced'] ?? 0),
      'Unmatched: ' . (int)($result['unmatched'] ?? 0),
      'Conflicts: ' . (int)($result['conflicts'] ?? 0),
      'Invalid Device Records: ' . (int)($result['invalid'] ?? 0),
      'Device Profiles Refreshed: ' . (int)($result['device_profiles_updated'] ?? 0),
      'Device Profile Refresh Failures: ' . (int)($result['device_profile_failures'] ?? 0),
      'Pending Enrollment Profiles Finalized: ' . (int)($pendingFinalization['completed'] ?? 0),
      'Pending Enrollment Profile Failures: ' . (int)($pendingFinalization['failed'] ?? 0),
    ];

    if ($detailLines !== []) {
      $description[] = '';
      $description[] = 'Sample Details:';
      foreach ($detailLines as $line) {
        $description[] = $line;
      }
    }

    AuditLog::log(
      Auth::id(),
      'Biometrics Enrollment Import',
      implode("\n", $description)
    );

    $successMessage = (string)($result['message'] ?? 'Enrollment device import completed.');
    if ((int)($pendingFinalization['completed'] ?? 0) > 0) {
      $successMessage .= ' Finalized ' . (int)$pendingFinalization['completed'] . ' pending enrollment profile(s).';
    }
    if ((int)($pendingFinalization['skipped_waiting'] ?? 0) > 0) {
      $successMessage .= ' Waiting for ' . (int)$pendingFinalization['skipped_waiting'] . ' recent enrollment(s) to finish before finalizing.';
    }

    flash_set('success', $successMessage);
    $this->redirect('/biometrics');
  }

  public function pushBiometricsEnrollments(): void {
    Auth::requireRole('admin');
    @set_time_limit(300);

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid biometrics device.');
      $this->redirect('/biometrics');
      return;
    }

    $device = BiometricsDevice::find($id);
    if (!$device) {
      flash_set('error', 'Biometrics device not found.');
      $this->redirect('/biometrics');
      return;
    }

    if ((int)($device['is_enrollment_device'] ?? 0) !== 1) {
      flash_set('error', 'Only the designated enrollment device can push employee enrollments to other devices.');
      $this->redirect('/biometrics');
      return;
    }

    $backgroundPush = filter_var(
      $_ENV['BIOMETRICS_BACKGROUND_ENROLLMENT_PUSH'] ?? '1',
      FILTER_VALIDATE_BOOLEAN
    );
    if ($backgroundPush) {
      $actorUserId = (int)(Auth::id() ?? 0);
      if (!$this->startBiometricsEnrollmentPushJob($id, $actorUserId)) {
        flash_set('error', 'Unable to start the enrollment push worker. Please contact the system administrator.');
        $this->redirect('/biometrics');
        return;
      }

      AuditLog::log(
        $actorUserId,
        'Biometrics Enrollment Push Queued',
        "Source Device ID: {$id}\nSource Device Name: " . (string)($device['device_name'] ?? '')
      );
      flash_set('success', 'Enrollment push started in the background. Fingerprint templates will be copied only to the other active devices assigned to the same building.');
      $this->redirect('/biometrics');
      return;
    }

    $pendingFinalization = $this->finalizePendingBiometricsEnrollments($device);

    try {
      $pushResult = ZKEnrollmentPushService::pushBuildingEnrollments($device);
    } catch (\Throwable $e) {
      $debug = filter_var($_ENV['APP_DEBUG'] ?? '0', FILTER_VALIDATE_BOOLEAN);
      $friendly = 'Unable to push enrollment data from the enrollment device to the other biometrics devices. Please check device power, network connection, and compatibility.';

      if ($debug) {
        $detail = $e->getMessage();
        if ($detail === '') {
          $detail = get_class($e);
        }
        $friendly .= ' Debug: ' . $detail;
      }

      AuditLog::log(
        Auth::id(),
        'Biometrics Enrollment Push Failed',
        "Source Device ID: {$id}\nSource Device Name: " . (string)($device['device_name'] ?? '') . "\nIP: " . (string)($device['ip_address'] ?? '') . ':' . (string)($device['port'] ?? '4370') . "\nError: " . $e->getMessage()
      );

      flash_set('error', $friendly);
      $this->redirect('/biometrics');
      return;
    }

    $detailLines = [];
    foreach (($pendingFinalization['details'] ?? []) as $line) {
      $detailLines[] = (string)$line;
    }
    foreach (array_slice($pushResult['details'] ?? [], 0, 25) as $line) {
      $detailLines[] = (string)$line;
    }

    if (count($pushResult['details'] ?? []) > 25) {
      $detailLines[] = '... additional push details omitted from audit details.';
    }

    $description = [
      'Source Device ID: ' . $id,
      'Source Device Name: ' . (string)($device['device_name'] ?? ''),
      'IP: ' . (string)($device['ip_address'] ?? '') . ':' . (string)($device['port'] ?? '4370'),
      'Source Device Time: ' . (string)($pushResult['device_time'] ?? 'unknown'),
      'Push Scope: all other active devices',
      'Push Date: ' . (string)($pushResult['work_date'] ?? date('Y-m-d')),
      'Pending Enrollment Profiles Finalized: ' . (int)($pendingFinalization['completed'] ?? 0),
      'Pending Enrollment Profile Failures: ' . (int)($pendingFinalization['failed'] ?? 0),
      'Target Devices: ' . (int)($pushResult['target_devices'] ?? 0),
      'Eligible Employees: ' . (int)($pushResult['eligible_users'] ?? 0),
      'Replicated Writes: ' . (int)($pushResult['replicated_writes'] ?? 0),
      'Failed Writes: ' . (int)($pushResult['failed_writes'] ?? 0),
      'Device Failures: ' . (int)($pushResult['device_failures'] ?? 0),
      'Skipped Unassigned: ' . (int)($pushResult['skipped_unassigned'] ?? 0),
      'Skipped Conflicts: ' . (int)($pushResult['skipped_conflicts'] ?? 0),
      'Skipped No Templates: ' . (int)($pushResult['skipped_no_templates'] ?? 0),
      'Skipped No Targets: ' . (int)($pushResult['skipped_no_targets'] ?? 0),
      'Invalid Source Users: ' . (int)($pushResult['invalid_users'] ?? 0),
    ];

    if ($detailLines !== []) {
      $description[] = '';
      $description[] = 'Sample Details:';
      foreach ($detailLines as $line) {
        $description[] = $line;
      }
    }

    AuditLog::log(
      Auth::id(),
      'Biometrics Enrollment Push',
      implode("\n", $description)
    );

    $pushMessage = (string)($pushResult['message'] ?? 'Enrollment push completed.');
    if ((int)($pendingFinalization['completed'] ?? 0) > 0) {
      $pushMessage .= ' Finalized ' . (int)$pendingFinalization['completed'] . ' pending enrollment profile(s).';
    }
    if ((int)($pendingFinalization['skipped_waiting'] ?? 0) > 0) {
      $pushMessage .= ' Waiting for ' . (int)$pendingFinalization['skipped_waiting'] . ' recent enrollment(s) to finish before finalizing.';
    }

    flash_set(
      'success',
      $pushMessage
    );
    $this->redirect('/biometrics');
  }

  private function startBiometricsEnrollmentPushJob(int $deviceId, int $actorUserId): bool {
    $script = dirname(__DIR__, 2) . '/bin/push-biometric-enrollments.php';
    if ($deviceId <= 0 || !is_file($script)) {
      return false;
    }

    $phpBinary = trim((string)($_ENV['PHP_CLI_BINARY'] ?? ''));
    if ($phpBinary === '') {
      $phpBinary = PHP_OS_FAMILY === 'Windows' ? PHP_BINARY : '/usr/bin/php';
    }

    if (PHP_OS_FAMILY === 'Windows') {
      $command = 'start /B "" '
        . escapeshellarg($phpBinary) . ' '
        . escapeshellarg($script) . ' '
        . $deviceId . ' ' . max(0, $actorUserId);
      $handle = @popen($command, 'r');
      if (!is_resource($handle)) {
        return false;
      }
      @pclose($handle);
      return true;
    }

    $command = 'nohup '
      . escapeshellarg($phpBinary) . ' '
      . escapeshellarg($script) . ' '
      . $deviceId . ' ' . max(0, $actorUserId)
      . ' > /dev/null 2>&1 & echo $!';
    $output = [];
    $exitCode = 1;
    @exec($command, $output, $exitCode);

    return $exitCode === 0 && preg_match('/^\d+$/', trim((string)($output[0] ?? ''))) === 1;
  }

  public function startBiometricsEnrollment(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $uid = (int)($_POST['uid'] ?? 0);
    $finger = (int)($_POST['finger'] ?? 0);

    if ($id <= 0) {
      flash_set('error', 'Invalid biometrics device.');
      $this->redirect('/biometrics');
      return;
    }

    if ($employeeId <= 0) {
      flash_set('error', 'Select the employee to enroll.');
      $this->redirect('/biometrics');
      return;
    }

    $device = BiometricsDevice::find($id);
    if (!$device) {
      flash_set('error', 'Biometrics device not found.');
      $this->redirect('/biometrics');
      return;
    }

    if ((int)($device['is_active'] ?? 0) !== 1) {
      flash_set('error', 'Only active biometrics devices can start enrollment.');
      $this->redirect('/biometrics');
      return;
    }

    if ((int)($device['is_enrollment_device'] ?? 0) !== 1) {
      flash_set('error', 'Use the designated enrollment device for remote fingerprint enrollment.');
      $this->redirect('/biometrics');
      return;
    }

    $employee = Employee::find($employeeId);
    if (!$employee || (string)($employee['status'] ?? '') !== 'active') {
      flash_set('error', 'Active employee not found.');
      $this->redirect('/biometrics');
      return;
    }

    $currentUid = trim((string)($employee['biometrics_uid'] ?? ''));
    $uidWasProvided = $uid > 0;
    $resolvedUidSource = 'manual';
    if ($uid <= 0) {
      try {
        $resolved = ZKService::resolveFingerprintEnrollmentUid($device, $employee);
        $uid = (int)($resolved['uid'] ?? 0);
        $resolvedUidSource = (string)($resolved['source'] ?? 'device');
      } catch (\Throwable $e) {
        $debug = filter_var($_ENV['APP_DEBUG'] ?? '0', FILTER_VALIDATE_BOOLEAN);
        $friendly = 'Unable to find an available numeric internal UID from the K40. Enter a numeric Internal Device UID, or make sure the device is online and readable.';

        if ($debug) {
          $detail = $e->getMessage() !== '' ? $e->getMessage() : get_class($e);
          $friendly .= ' Debug: ' . $detail;
        }

        flash_set('error', $friendly);
        $this->redirect('/biometrics');
        return;
      }
    }

    if ($uid <= 0 || $uid > 65535) {
      flash_set('error', 'Enter a numeric device UID from 1 to 65535.');
      $this->redirect('/biometrics');
      return;
    }

    if ($uidWasProvided && ctype_digit($currentUid) && $currentUid !== (string)$uid) {
      flash_set('error', 'This employee already has biometrics UID ' . $currentUid . '. Use that UID for enrollment.');
      $this->redirect('/biometrics');
      return;
    }

    $conflict = Employee::findActiveByBiometricsUid((string)$uid, $employeeId);
    if ($conflict) {
      flash_set('error', 'UID ' . $uid . ' is already assigned to another active employee.');
      $this->redirect('/biometrics');
      return;
    }

    if ($finger < 0 || $finger > 9) {
      flash_set('error', 'Finger slot must be between 0 and 9.');
      $this->redirect('/biometrics');
      return;
    }

    try {
      $result = ZKService::startFingerprintEnrollment($device, $employee, $uid, $finger);
    } catch (\Throwable $e) {
      $debug = filter_var($_ENV['APP_DEBUG'] ?? '0', FILTER_VALIDATE_BOOLEAN);
      $friendly = 'Unable to start remote fingerprint enrollment. Check device power, network connection, and whether this K40 firmware supports remote enrollment.';

      if ($debug) {
        $detail = $e->getMessage() !== '' ? $e->getMessage() : get_class($e);
        $friendly .= ' Debug: ' . $detail;
      }

      AuditLog::log(
        Auth::id(),
        'Biometrics Remote Enrollment Failed',
        "Device ID: {$id}\nEmployee ID: {$employeeId}\nUID: {$uid}\nFinger: {$finger}\nError: " . $e->getMessage()
      );
 
      flash_set('error', $friendly);
      $this->redirect('/biometrics');
      return;
    }

    if ($currentUid !== (string)$uid) {
      Employee::updateBiometricsUid($employeeId, (string)$uid);
      EmployeeBiometric::syncEmployeeHomeDeviceMappings($employeeId);
    }

    AuditLog::log(
      Auth::id(),
      'Biometrics Remote Enrollment Started',
      "Device ID: {$id}\nDevice Name: " . (string)($device['device_name'] ?? '') . "\nEmployee ID: {$employeeId}\nUID: {$uid}\nUID Source: {$resolvedUidSource}\nFinger: {$finger}\nDevice Time: " . (string)($result['device_time'] ?? 'unknown') . "\nConnection: " . (string)($result['connection_mode'] ?? '')
    );

    $this->rememberPendingBiometricsEnrollment($id, $employeeId, $uid, $finger);

    $profileNote = !empty($result['profile_written'])
      ? ' The device user details were refreshed for this UID.'
      : (!empty($result['profile_deferred'])
        ? ' The K40 will create the enrollment record during the scan. The system will finalize the saved device profile, import it, and push it automatically within a few seconds after the employee finishes the 3 scans.'
        : ' If the employee name does not appear on the K40 right away, finish the scan first and the system will finalize it automatically.');

    flash_set(
      'success',
      'Enrollment command sent using internal UID ' . $uid
        . ' for finger slot ' . $finger . '. Ask the employee to place the selected finger on '
        . (string)($device['device_name'] ?? 'the device') . ' and finish all 3 scans. '
        . 'To register a second finger, repeat enrollment for the same employee and UID using a different finger slot.'
        . $profileNote
    );
    $this->redirect('/biometrics');
  }

  public function updateBiometricsEmployeeName(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    if ($id <= 0 || $employeeId <= 0) {
      flash_set('error', 'Select a biometrics device and employee.');
      $this->redirect('/biometrics');
      return;
    }

    $device = BiometricsDevice::find($id);
    if (!$device || (int)($device['is_active'] ?? 0) !== 1) {
      flash_set('error', 'Active biometrics device not found.');
      $this->redirect('/biometrics');
      return;
    }

    $employee = Employee::find($employeeId);
    if (!$employee || (string)($employee['status'] ?? '') !== 'active') {
      flash_set('error', 'Active employee not found.');
      $this->redirect('/biometrics');
      return;
    }

    try {
      $result = ZKService::updateEmployeeDisplayName($device, $employee);
    } catch (\Throwable $e) {
      AuditLog::log(
        Auth::id(),
        'Biometrics Employee Name Update Failed',
        "Device ID: {$id}\nDevice Name: " . (string)($device['device_name'] ?? '') . "\nEmployee ID: {$employeeId}\nError: " . $e->getMessage()
      );
      flash_set('error', $e->getMessage());
      $this->redirect('/biometrics');
      return;
    }

    AuditLog::log(
      Auth::id(),
      'Biometrics Employee Name Updated',
      "Device ID: {$id}\nDevice Name: " . (string)($device['device_name'] ?? '')
        . "\nEmployee ID: {$employeeId}\nInternal UID: " . (string)($result['uid'] ?? '')
        . "\nUser ID: " . (string)($result['user_id'] ?? '')
        . "\nPrevious Name: " . (string)($result['previous_name'] ?? '')
        . "\nUpdated Name: " . (string)($result['display_name'] ?? '')
        . "\nFingerprint Templates: unchanged"
    );

    flash_set(
      'success',
      'Name updated to "' . (string)($result['display_name'] ?? '')
        . '". Internal UID ' . (string)($result['uid'] ?? '')
        . ', User ID ' . (string)($result['user_id'] ?? '')
        . ', and fingerprint templates were not changed.'
    );
    $this->redirect('/biometrics');
  }

  public function unlockBiometricsAdmin(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid biometrics device.');
      $this->redirect('/biometrics');
      return;
    }

    $device = BiometricsDevice::find($id);
    if (!$device) {
      flash_set('error', 'Biometrics device not found.');
      $this->redirect('/biometrics');
      return;
    }

    if ((int)($device['is_active'] ?? 0) !== 1) {
      flash_set('error', 'Only active biometrics devices can be unlocked.');
      $this->redirect('/biometrics');
      return;
    }

    try {
      $result = ZKService::clearDeviceAdmin($device);
    } catch (\Throwable $e) {
      $debug = filter_var($_ENV['APP_DEBUG'] ?? '0', FILTER_VALIDATE_BOOLEAN);
      $friendly = 'Unable to unlock device admin. Check device power, network connection, communication password, and firmware compatibility.';

      if ($debug) {
        $detail = $e->getMessage() !== '' ? $e->getMessage() : get_class($e);
        $friendly .= ' Debug: ' . $detail;
      }

      AuditLog::log(
        Auth::id(),
        'Biometrics Admin Unlock Failed',
        "Device ID: {$id}\nDevice Name: " . (string)($device['device_name'] ?? '') . "\nIP: " . (string)($device['ip_address'] ?? '') . ':' . (string)($device['port'] ?? '4370') . "\nError: " . $e->getMessage()
      );

      flash_set('error', $friendly);
      $this->redirect('/biometrics');
      return;
    }

    AuditLog::log(
      Auth::id(),
      'Biometrics Admin Unlocked',
      "Device ID: {$id}\nDevice Name: " . (string)($device['device_name'] ?? '') . "\nIP: " . (string)($device['ip_address'] ?? '') . ':' . (string)($device['port'] ?? '4370') . "\nDevice Time: " . (string)($result['device_time'] ?? 'unknown') . "\nConnection: " . (string)($result['connection_mode'] ?? '')
    );

    flash_set('success', 'Device administrator lock cleared. You can now open the K40 menu without admin verification. Recreate an admin on the device after enrollment if you want to lock the menu again.');
    $this->redirect('/biometrics');
  }

  public function lockBiometricsAdmin(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $adminUserId = trim((string)($_POST['admin_user_id'] ?? 'ADM-001'));
    $adminPassword = trim((string)($_POST['admin_password'] ?? ''));

    if ($id <= 0) {
      flash_set('error', 'Invalid biometrics device.');
      $this->redirect('/biometrics');
      return;
    }

    if ($adminUserId === '') {
      $adminUserId = 'ADM-001';
    }

    if (strlen($adminUserId) > 8) {
      flash_set('error', 'Admin ID must be 8 characters or fewer for the K40.');
      $this->redirect('/biometrics');
      return;
    }

    if (strlen($adminPassword) > 8) {
      flash_set('error', 'Admin PIN must be 8 characters or fewer for the K40.');
      $this->redirect('/biometrics');
      return;
    }

    $device = BiometricsDevice::find($id);
    if (!$device) {
      flash_set('error', 'Biometrics device not found.');
      $this->redirect('/biometrics');
      return;
    }

    if ((int)($device['is_active'] ?? 0) !== 1) {
      flash_set('error', 'Only active biometrics devices can be locked.');
      $this->redirect('/biometrics');
      return;
    }

    try {
      $result = ZKService::lockDeviceAdmin($device, $adminUserId, $adminPassword);
    } catch (\Throwable $e) {
      $debug = filter_var($_ENV['APP_DEBUG'] ?? '0', FILTER_VALIDATE_BOOLEAN);
      $friendly = 'Unable to lock device admin. Check device power, network connection, communication password, and firmware compatibility.';

      if ($debug) {
        $detail = $e->getMessage() !== '' ? $e->getMessage() : get_class($e);
        $friendly .= ' Debug: ' . $detail;
      }

      AuditLog::log(
        Auth::id(),
        'Biometrics Admin Lock Failed',
        "Device ID: {$id}\nDevice Name: " . (string)($device['device_name'] ?? '') . "\nAdmin ID: {$adminUserId}\nError: " . $e->getMessage()
      );

      flash_set('error', $friendly);
      $this->redirect('/biometrics');
      return;
    }

    AuditLog::log(
      Auth::id(),
      'Biometrics Admin Locked',
      "Device ID: {$id}\nDevice Name: " . (string)($device['device_name'] ?? '') . "\nAdmin ID: " . (string)($result['user_id'] ?? $adminUserId) . "\nDevice UID: " . (string)($result['uid'] ?? '') . "\nDevice Time: " . (string)($result['device_time'] ?? 'unknown') . "\nConnection: " . (string)($result['connection_mode'] ?? '')
    );

    flash_set('success', 'Device menu locked with admin ID ' . $adminUserId . '. Keep the admin PIN safe, or use Unlock Admin from this page if the device is locked again.');
    $this->redirect('/biometrics');
  }

  private function validateBiometricsInput(): ?array {
    $buildingId = (int)($_POST['building_id'] ?? 0);
    $deviceName = trim((string)($_POST['device_name'] ?? ''));
    $deviceModel = trim((string)($_POST['device_model'] ?? 'K40'));
    $ipAddress = trim((string)($_POST['ip_address'] ?? ''));
    $port = (int)($_POST['port'] ?? 4370);
    $serialNumber = trim((string)($_POST['serial_number'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));
    $isActive = (string)($_POST['is_active'] ?? '1') === '1';
    $isEnrollmentDevice = (string)($_POST['is_enrollment_device'] ?? '0') === '1';

    if ($buildingId <= 0 || !Building::find($buildingId)) {
      flash_set('error', 'Please select a valid building.');
      return null;
    }

    if ($deviceName === '') {
      flash_set('error', 'Device name is required.');
      return null;
    }

    if ($ipAddress === '' || filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
      flash_set('error', 'Please enter a valid device IP address.');
      return null;
    }

    if ($port <= 0 || $port > 65535) {
      flash_set('error', 'Please enter a valid device port.');
      return null;
    }

    return [
      'building_id' => $buildingId,
      'device_name' => $deviceName,
      'device_model' => $deviceModel !== '' ? $deviceModel : 'K40',
      'ip_address' => $ipAddress,
      'port' => $port,
      'serial_number' => $serialNumber,
      'notes' => $notes,
      'is_active' => $isActive,
      'is_enrollment_device' => $isEnrollmentDevice,
    ];
  }

  private function filterBuildings(array $buildings, string $search): array {
    $search = trim($search);
    if ($search === '') {
      return $buildings;
    }

    return array_values(array_filter($buildings, static function (array $building) use ($search): bool {
      return stripos((string)($building['building_code'] ?? ''), $search) !== false
        || stripos((string)($building['name'] ?? ''), $search) !== false
        || stripos((string)($building['address'] ?? ''), $search) !== false;
    }));
  }

  private function filterBiometricsDevices(array $devices, string $search, string $status): array {
    $search = trim($search);

    return array_values(array_filter($devices, static function (array $device) use ($search, $status): bool {
      if ($status === 'online' && empty($device['is_online'])) {
        return false;
      }

      if ($status === 'offline' && !empty($device['is_online'])) {
        return false;
      }

      if ($search === '') {
        return true;
      }

      $haystack = [
        (string)($device['device_name'] ?? ''),
        (string)($device['device_model'] ?? ''),
        (string)($device['serial_number'] ?? ''),
        (string)($device['ip_address'] ?? ''),
        (string)($device['building_name'] ?? ''),
        (string)($device['building_code'] ?? ''),
      ];

      foreach ($haystack as $value) {
        if (stripos($value, $search) !== false) {
          return true;
        }
      }

      return false;
    }));
  }

  private function biometricsFiltersFromRequest(): array {
    $deviceSearch = trim((string)($_POST['q'] ?? $_GET['q'] ?? ''));
    if (strlen($deviceSearch) > 120) {
      $deviceSearch = substr($deviceSearch, 0, 120);
    }

    $deviceStatus = strtolower(trim((string)($_POST['device_status'] ?? $_GET['device_status'] ?? 'all')));
    // Preserve old bookmarked filters while moving the directory to actual
    // connection status rather than the enabled/disabled configuration flag.
    if ($deviceStatus === 'active') {
      $deviceStatus = 'online';
    } elseif ($deviceStatus === 'inactive') {
      $deviceStatus = 'offline';
    }
    if (!in_array($deviceStatus, ['all', 'online', 'offline'], true)) {
      $deviceStatus = 'all';
    }

    return [$deviceSearch, $deviceStatus];
  }

  private function buildBiometricsLivePayload(?string $liveStatusText = null): array {
    [$deviceSearch, $deviceStatus] = $this->biometricsFiltersFromRequest();
    $hasBiometricsFilter = $deviceSearch !== '' || $deviceStatus !== 'all';
    $healthDevices = $this->withBiometricsEnrollmentAudits(
      $this->withBiometricsReachability(BiometricsDevice::all())
    );
    $devices = $this->filterBiometricsDevices($healthDevices, $deviceSearch, $deviceStatus);
    $liveStatusText = $liveStatusText !== null && trim($liveStatusText) !== ''
      ? trim($liveStatusText)
      : $this->currentBiometricsLiveStatusText();

    return [
      'sections' => [
        'deviceDirectory' => View::capture('buildings/partials/biometrics_directory', [
          'biometricsDevices' => $devices,
          'biometricsHealthDevices' => $healthDevices,
          'biometricsWanIps' => ZKService::configuredWanFailoverIps(),
          'hasBiometricsFilter' => $hasBiometricsFilter,
          'liveStatusText' => $liveStatusText,
          'standaloneLayout' => true,
        ]),
      ],
      'live_status_text' => $liveStatusText,
      'refreshed_at' => date(DATE_ATOM),
    ];
  }

  private function withBiometricsReachability(array $devices): array {
    $now = time();
    $freshForSeconds = 180;
    $stateDir = dirname(__DIR__) . '/storage/realtime_sync';

    foreach ($devices as &$device) {
      $deviceId = (int)($device['id'] ?? 0);
      $lastCheckedAt = 0;
      $lastStatus = '';
      $previousStatus = '';

      if ($deviceId > 0) {
        $statePath = $stateDir . '/device_' . $deviceId . '.json';
        if (is_file($statePath)) {
          $raw = @file_get_contents($statePath);
          $state = is_string($raw) ? json_decode($raw, true) : null;
          if (is_array($state)) {
            $lastCheckedAt = max(
              (int)($state['last_started_at'] ?? 0),
              (int)($state['last_finished_at'] ?? 0)
            );
            $lastStatus = strtolower(trim((string)($state['last_status'] ?? '')));
            $previousStatus = strtolower(trim((string)($state['previous_status'] ?? '')));
          }
        }
      }

      $isFresh = $lastCheckedAt > 0 && ($now - $lastCheckedAt) <= $freshForSeconds;
      $completedStatus = $lastStatus === 'running' ? $previousStatus : $lastStatus;
      $device['is_online'] = (int)($device['is_active'] ?? 0) === 1
        && $completedStatus === 'ok'
        && $isFresh;
      $device['reachability_checked_at'] = $lastCheckedAt;
      $device['reachability_status'] = $lastStatus;
      $device['reachability_completed_status'] = $completedStatus;
      $device['reachability_is_fresh'] = $isFresh;
    }
    unset($device);

    return $devices;
  }

  private function withBiometricsEnrollmentAudits(array $devices): array {
    foreach ($devices as &$device) {
      $audit = ZKEnrollmentAuditService::cachedAudit((int)($device['id'] ?? 0));
      $device['enrollment_audit'] = $audit;
      $device['enrollment_audit_is_fresh'] = is_array($audit) && !empty($audit['is_fresh']);
      $device['enrollment_needs_attention'] = is_array($audit)
        && !empty($audit['is_fresh'])
        && !empty($audit['has_issues']);
    }
    unset($device);

    return $devices;
  }

  private function runRealtimeBiometricsSync(?int $actorUserId = null): array {
    $summary = [
      'checked_devices' => 0,
      'finalized_profiles' => 0,
      'import_matched' => 0,
      'push_replicated_writes' => 0,
      'push_jobs_queued' => 0,
      'waiting' => 0,
      'failures' => 0,
      'throttled' => 0,
    ];
    $notes = [];
    if (!$this->biometricsRealtimeSyncEnabled()) {
      return [
        'summary' => $summary,
        'notes' => ['Automatic biometric enrollment sync is disabled for this environment.'],
        'live_status_text' => 'Automatic biometric enrollment sync is disabled locally.',
      ];
    }
    $interval = $this->biometricsRealtimeSyncIntervalSeconds();
    $gate = $this->beginBiometricsRealtimeTask($interval);

    if (empty($gate['allowed'])) {
      $state = $this->readBiometricsRealtimeState();
      if (is_array($state['summary'] ?? null)) {
        $summary = array_merge($summary, $state['summary']);
      }
      $summary['throttled'] = 1;
      $summary['next_check_seconds'] = (int)($gate['next_check_seconds'] ?? $interval);
      $notes = is_array($state['notes'] ?? null) ? array_values($state['notes']) : [];

      return [
        'summary' => $summary,
        'notes' => $notes,
        'live_status_text' => $this->biometricsRealtimeStatusText($state, (string)($gate['message'] ?? '')),
      ];
    }

    $ok = true;

    try {
      foreach ($this->pendingBiometricsEnrollmentDevices() as $device) {
        $summary['checked_devices']++;

        $pendingFinalization = $this->finalizePendingBiometricsEnrollments($device);
        $summary['finalized_profiles'] += (int)($pendingFinalization['completed'] ?? 0);
        $summary['waiting'] += (int)($pendingFinalization['skipped_waiting'] ?? 0);
        if ((int)($pendingFinalization['failed'] ?? 0) > 0) {
          $summary['failures'] += (int)($pendingFinalization['failed'] ?? 0);
        }

        if ((int)($pendingFinalization['completed'] ?? 0) <= 0) {
          continue;
        }

        try {
          $importResult = ZKEmployeeSyncService::syncDeviceEmployees($device);
          $summary['import_matched'] += (int)($importResult['matched'] ?? 0);

          $deviceId = (int)($device['id'] ?? 0);
          if (!$this->startBiometricsEnrollmentPushJob($deviceId, (int)($actorUserId ?? 0))) {
            throw new \RuntimeException('Unable to queue automatic fingerprint replication.');
          }
          $summary['push_jobs_queued']++;

          AuditLog::log(
            $actorUserId,
            'Biometrics Automatic Enrollment Push Queued',
            "Source Device ID: {$deviceId}\nSource Device Name: " . (string)($device['device_name'] ?? '') . "\nPush Scope: all other active devices"
          );

          $notes[] = trim((string)($device['device_name'] ?? 'Enrollment device'))
            . ': finalized '
            . (int)($pendingFinalization['completed'] ?? 0)
            . ', matched '
            . (int)($importResult['matched'] ?? 0)
            . ', automatic push queued only to the other active devices assigned to the same building.';
        } catch (\Throwable $e) {
          $summary['failures']++;
          $notes[] = trim((string)($device['device_name'] ?? 'Enrollment device')) . ': ' . $e->getMessage();

          AuditLog::log(
            $actorUserId,
            'Biometrics Realtime Enrollment Sync Failed',
            "Device ID: " . (int)($device['id'] ?? 0)
              . "\nDevice Name: " . (string)($device['device_name'] ?? '')
              . "\nError: " . $e->getMessage()
          );
        }
      }
    } catch (\Throwable $e) {
      $ok = false;
      $summary['failures']++;
      $notes[] = 'Realtime enrollment sync failed: ' . $e->getMessage();

      AuditLog::log(
        $actorUserId,
        'Biometrics Realtime Enrollment Sync Failed',
        "Error: " . $e->getMessage()
      );
    }

    $state = [
      'last_started_at' => (int)($gate['started_at'] ?? time()),
      'last_finished_at' => time(),
      'last_status' => $ok ? 'ok' : 'failed',
      'summary' => $summary,
      'notes' => array_slice(array_values($notes), -10),
    ];

    $this->finishBiometricsRealtimeTask($gate, $ok, $state);

    return [
      'summary' => $summary,
      'notes' => $notes,
      'live_status_text' => $this->biometricsRealtimeStatusText($state),
    ];
  }

  private function biometricsRealtimeSyncIntervalSeconds(): int {
    $seconds = (int)($_ENV['BIOMETRICS_REALTIME_SYNC_INTERVAL'] ?? 10);

    if ($seconds < 5) {
      return 5;
    }

    if ($seconds > 60) {
      return 60;
    }

    return $seconds;
  }

  private function biometricsRealtimeSyncEnabled(): bool {
    return filter_var(
      $_ENV['BIOMETRICS_REALTIME_SYNC_ENABLED'] ?? '0',
      FILTER_VALIDATE_BOOLEAN
    );
  }

  private function beginBiometricsRealtimeTask(int $interval): array {
    $startedAt = time();
    $statePath = $this->biometricsRealtimeStatePath();
    $lockPath = $this->biometricsRealtimeStorageDir() . '/biometrics_auto_sync.lock';

    if (!is_dir($this->biometricsRealtimeStorageDir())
      && !@mkdir($this->biometricsRealtimeStorageDir(), 0775, true)
      && !is_dir($this->biometricsRealtimeStorageDir())) {
      return [
        'allowed' => true,
        'state_path' => $statePath,
        'started_at' => $startedAt,
      ];
    }

    $lock = @fopen($lockPath, 'c+');
    if (!$lock) {
      return [
        'allowed' => true,
        'state_path' => $statePath,
        'started_at' => $startedAt,
      ];
    }

    if (!@flock($lock, LOCK_EX | LOCK_NB)) {
      @fclose($lock);
      return [
        'allowed' => false,
        'message' => 'Realtime enrollment sync is already running.',
        'next_check_seconds' => $interval,
      ];
    }

    $state = $this->readBiometricsRealtimeState();
    $lastSyncAt = max(
      (int)($state['last_started_at'] ?? 0),
      (int)($state['last_finished_at'] ?? 0)
    );

    $elapsed = $lastSyncAt > 0 ? ($startedAt - $lastSyncAt) : $interval;
    if ($lastSyncAt > 0 && $elapsed < $interval) {
      @flock($lock, LOCK_UN);
      @fclose($lock);

      return [
        'allowed' => false,
        'message' => 'Realtime enrollment sync was checked moments ago.',
        'next_check_seconds' => max(1, $interval - $elapsed),
      ];
    }

    @file_put_contents($statePath, json_encode([
      'last_started_at' => $startedAt,
      'last_finished_at' => null,
      'last_status' => 'running',
    ], JSON_UNESCAPED_SLASHES));

    return [
      'allowed' => true,
      'lock' => $lock,
      'state_path' => $statePath,
      'started_at' => $startedAt,
    ];
  }

  private function finishBiometricsRealtimeTask(array $gate, bool $ok, array $state): void {
    if (!empty($gate['state_path'])) {
      $payload = [
        'last_started_at' => (int)($state['last_started_at'] ?? ($gate['started_at'] ?? time())),
        'last_finished_at' => (int)($state['last_finished_at'] ?? time()),
        'last_status' => $ok ? 'ok' : 'failed',
        'summary' => is_array($state['summary'] ?? null) ? $state['summary'] : [],
        'notes' => is_array($state['notes'] ?? null) ? array_values($state['notes']) : [],
      ];

      @file_put_contents((string)$gate['state_path'], json_encode($payload, JSON_UNESCAPED_SLASHES));
    }

    if (isset($gate['lock']) && is_resource($gate['lock'])) {
      @flock($gate['lock'], LOCK_UN);
      @fclose($gate['lock']);
    }
  }

  private function biometricsRealtimeStatusText(array $state, string $fallbackMessage = ''): string {
    $checkedAtTs = max(
      (int)($state['last_finished_at'] ?? 0),
      (int)($state['last_started_at'] ?? 0)
    );
    $base = 'Last updated ' . date('M d, Y h:i:s A', $checkedAtTs > 0 ? $checkedAtTs : time());

    if (($state['last_status'] ?? '') === 'running') {
      return 'Realtime enrollment sync is checking devices...';
    }

    if ($fallbackMessage !== '') {
      $base .= ' | ' . $fallbackMessage;
    }

    $summary = is_array($state['summary'] ?? null) ? $state['summary'] : [];
    if ((int)($summary['finalized_profiles'] ?? 0) > 0
      || (int)($summary['import_matched'] ?? 0) > 0
      || (int)($summary['push_jobs_queued'] ?? 0) > 0
      || (int)($summary['push_replicated_writes'] ?? 0) > 0) {
      return $base
        . ' | Realtime enrollment sync: finalized '
        . (int)($summary['finalized_profiles'] ?? 0)
        . ', imported '
        . (int)($summary['import_matched'] ?? 0)
        . ', pushed '
        . (int)($summary['push_replicated_writes'] ?? 0)
        . ', background pushes queued '
        . (int)($summary['push_jobs_queued'] ?? 0)
        . '.';
    }

    if ((int)($summary['waiting'] ?? 0) > 0) {
      return $base . ' | Waiting for fingerprint scan to finish.';
    }

    if ((int)($summary['checked_devices'] ?? 0) > 0) {
      return $base . ' | Realtime enrollment sync ready.';
    }

    return $base;
  }

  private function currentBiometricsLiveStatusText(): string {
    return $this->biometricsRealtimeStatusText($this->readBiometricsRealtimeState());
  }

  private function readBiometricsRealtimeState(): array {
    $path = $this->biometricsRealtimeStatePath();
    if (!is_file($path)) {
      return [];
    }

    $raw = @file_get_contents($path);
    $state = is_string($raw) ? json_decode($raw, true) : null;

    return is_array($state) ? $state : [];
  }

  private function biometricsRealtimeStatePath(): string {
    return $this->biometricsRealtimeStorageDir() . '/biometrics_auto_sync.json';
  }

  private function biometricsRealtimeStorageDir(): string {
    return dirname(__DIR__) . '/storage/realtime_sync';
  }

  private function rememberPendingBiometricsEnrollment(int $deviceId, int $employeeId, int $uid, int $finger): void {
    if ($deviceId <= 0 || $employeeId <= 0 || $uid <= 0) {
      return;
    }

    $this->migrateLegacyPendingBiometricsEnrollments();

    $entries = $this->readPendingBiometricsEnrollmentsForDevice($deviceId);
    $entries[(string)$uid] = [
      'employee_id' => $employeeId,
      'uid' => $uid,
      'finger' => $finger,
      'recorded_at' => time(),
    ];
    $this->writePendingBiometricsEnrollmentsForDevice($deviceId, $entries);
  }

  private function pendingBiometricsEnrollmentDevices(): array {
    $this->migrateLegacyPendingBiometricsEnrollments();

    $dir = $this->biometricsRealtimeStorageDir();
    if (!is_dir($dir)) {
      return [];
    }

    $devices = [];
    foreach (glob($dir . '/pending_enrollment_device_*.json') ?: [] as $path) {
      if (!preg_match('/pending_enrollment_device_(\d+)\.json$/', basename($path), $matches)) {
        continue;
      }

      $deviceId = (int)($matches[1] ?? 0);
      if ($deviceId <= 0) {
        continue;
      }

      if ($this->readPendingBiometricsEnrollmentsForDevice($deviceId) === []) {
        @unlink($path);
        continue;
      }

      $device = BiometricsDevice::find($deviceId);
      if (!$device || (int)($device['is_enrollment_device'] ?? 0) !== 1 || (int)($device['is_active'] ?? 0) !== 1) {
        continue;
      }

      $devices[] = $device;
    }

    return $devices;
  }

  private function finalizePendingBiometricsEnrollments(array $device): array {
    $deviceId = (int)($device['id'] ?? 0);
    $this->migrateLegacyPendingBiometricsEnrollments();
    $pendingByDevice = $this->readPendingBiometricsEnrollmentsForDevice($deviceId);
    if ($deviceId <= 0 || !is_array($pendingByDevice) || $pendingByDevice === []) {
      return [
        'completed' => 0,
        'failed' => 0,
        'skipped_waiting' => 0,
        'details' => [],
      ];
    }

    $details = [];
    $completed = 0;
    $failed = 0;
    $skippedWaiting = 0;
    $remaining = [];
    $minimumAgeSeconds = 12;

    foreach ($pendingByDevice as $key => $entry) {
      $employeeId = (int)($entry['employee_id'] ?? 0);
      $uid = (int)($entry['uid'] ?? 0);
      $recordedAt = (int)($entry['recorded_at'] ?? 0);

      if ($employeeId <= 0 || $uid <= 0) {
        continue;
      }

      if ($recordedAt > 0 && (time() - $recordedAt) < $minimumAgeSeconds) {
        $skippedWaiting++;
        $remaining[$key] = $entry;
        continue;
      }

      $employee = Employee::find($employeeId);
      if (!$employee || (string)($employee['status'] ?? '') !== 'active') {
        $failed++;
        $details[] = 'Pending enrollment finalize skipped for employee #' . $employeeId . ': active employee record not found.';
        continue;
      }

      try {
        $result = ZKService::finalizeFingerprintEnrollmentProfile($device, $employee, $uid);
        $completed++;
        $details[] = 'Finalized pending enrollment profile for UID ' . $uid . ' (' . trim((string)($employee['first_name'] ?? '') . ' ' . (string)($employee['last_name'] ?? '')) . ') on ' . (string)($device['device_name'] ?? 'the device') . '.';
      } catch (\Throwable $e) {
        $failed++;
        $remaining[$key] = $entry;
        $details[] = 'Pending enrollment finalize failed for UID ' . $uid . ': ' . $e->getMessage();
      }
    }

    $this->writePendingBiometricsEnrollmentsForDevice($deviceId, $remaining);

    return [
      'completed' => $completed,
      'failed' => $failed,
      'skipped_waiting' => $skippedWaiting,
      'details' => $details,
    ];
  }

  private function migrateLegacyPendingBiometricsEnrollments(): void {
    $legacy = $_SESSION['biometrics_pending_enrollments'] ?? null;
    if (!is_array($legacy) || $legacy === []) {
      return;
    }

    foreach ($legacy as $deviceId => $entries) {
      $deviceId = (int)$deviceId;
      if ($deviceId <= 0 || !is_array($entries)) {
        continue;
      }

      $merged = $this->readPendingBiometricsEnrollmentsForDevice($deviceId);
      foreach ($entries as $entry) {
        if (!is_array($entry)) {
          continue;
        }

        $uid = (int)($entry['uid'] ?? 0);
        $employeeId = (int)($entry['employee_id'] ?? 0);
        if ($uid <= 0 || $employeeId <= 0) {
          continue;
        }

        $merged[(string)$uid] = [
          'employee_id' => $employeeId,
          'uid' => $uid,
          'finger' => (int)($entry['finger'] ?? 0),
          'recorded_at' => (int)($entry['recorded_at'] ?? time()),
        ];
      }

      $this->writePendingBiometricsEnrollmentsForDevice($deviceId, $merged);
    }

    unset($_SESSION['biometrics_pending_enrollments']);
  }

  private function readPendingBiometricsEnrollmentsForDevice(int $deviceId): array {
    $path = $this->pendingBiometricsEnrollmentStatePath($deviceId);
    if ($deviceId <= 0 || !is_file($path)) {
      return [];
    }

    $raw = @file_get_contents($path);
    $entries = is_string($raw) ? json_decode($raw, true) : null;

    return $this->sanitizePendingBiometricsEnrollments(is_array($entries) ? $entries : []);
  }

  private function writePendingBiometricsEnrollmentsForDevice(int $deviceId, array $entries): void {
    if ($deviceId <= 0) {
      return;
    }

    $path = $this->pendingBiometricsEnrollmentStatePath($deviceId);
    $entries = $this->sanitizePendingBiometricsEnrollments($entries);

    if ($entries === []) {
      if (is_file($path)) {
        @unlink($path);
      }
      return;
    }

    $dir = dirname($path);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
      return;
    }

    @file_put_contents($path, json_encode($entries, JSON_UNESCAPED_SLASHES));
  }

  private function pendingBiometricsEnrollmentStatePath(int $deviceId): string {
    return $this->biometricsRealtimeStorageDir() . '/pending_enrollment_device_' . $deviceId . '.json';
  }

  private function sanitizePendingBiometricsEnrollments(array $entries): array {
    $clean = [];

    foreach ($entries as $entry) {
      if (!is_array($entry)) {
        continue;
      }

      $uid = (int)($entry['uid'] ?? 0);
      $employeeId = (int)($entry['employee_id'] ?? 0);
      if ($uid <= 0 || $employeeId <= 0) {
        continue;
      }

      $clean[(string)$uid] = [
        'employee_id' => $employeeId,
        'uid' => $uid,
        'finger' => (int)($entry['finger'] ?? 0),
        'recorded_at' => (int)($entry['recorded_at'] ?? time()),
      ];
    }

    return $clean;
  }
}
