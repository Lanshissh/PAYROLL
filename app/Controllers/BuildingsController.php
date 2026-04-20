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
use App\Services\ZK\ZKEnrollmentPushService;
use App\Services\ZK\ZKEmployeeSyncService;
use App\Services\ZK\ZKService;

final class BuildingsController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator');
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
      'buildingSearch' => $buildingSearch,
      'hasBuildingFilter' => $hasBuildingFilter,
    ]);
  }

  public function biometrics(): void {
    Auth::requireRole('admin','operator');

    [$deviceSearch, $deviceStatus] = $this->biometricsFiltersFromRequest();
    $hasBiometricsFilter = $deviceSearch !== '' || $deviceStatus !== 'all';
    $biometricsFilterCount = ($deviceSearch !== '' ? 1 : 0) + ($deviceStatus !== 'all' ? 1 : 0);

    $this->view('buildings/biometrics', [
      'title' => 'Biometrics Devices',
      'headerFilter' => [
        'modal' => 'biometricsFilterModal',
        'label' => 'Filter',
        'active' => $hasBiometricsFilter,
        'count' => $biometricsFilterCount,
      ],
      'buildingOptions' => Building::all(),
      'biometricsDevices' => $this->filterBiometricsDevices(BiometricsDevice::all(), $deviceSearch, $deviceStatus),
      'employeeOptions' => Employee::active(),
      'deviceSearch' => $deviceSearch,
      'deviceStatus' => $deviceStatus,
      'hasBiometricsFilter' => $hasBiometricsFilter,
    ]);
  }

  public function biometricsLive(): void {
    Auth::requireRole('admin','operator');

    [$deviceSearch, $deviceStatus] = $this->biometricsFiltersFromRequest();
    $hasBiometricsFilter = $deviceSearch !== '' || $deviceStatus !== 'all';
    $devices = $this->filterBiometricsDevices(BiometricsDevice::all(), $deviceSearch, $deviceStatus);
    $liveStatusText = 'Last updated ' . date('M d, Y h:i:s A');

    Response::json([
      'sections' => [
        'deviceDirectory' => View::capture('buildings/partials/biometrics_directory', [
          'biometricsDevices' => $devices,
          'hasBiometricsFilter' => $hasBiometricsFilter,
          'liveStatusText' => $liveStatusText,
          'standaloneLayout' => true,
        ]),
      ],
      'live_status_text' => $liveStatusText,
      'refreshed_at' => date(DATE_ATOM),
    ]);
  }

  // MODAL-BASED UX: no separate create page anymore
  public function create(): void {
    Auth::requireRole('admin','operator');
    $this->redirect('/buildings');
  }

  public function store(): void {
    Auth::requireRole('admin','operator');

    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
      flash_set('error', 'Name required.');
      $this->redirect('/buildings');
    }

    $buildingCode = Building::nextBuildingCode();

    // Address is no longer used in Buildings (store empty string for compatibility)
    Building::create([
      'building_code' => $buildingCode,
      'name' => $name,
      'address' => ''
    ]);

    flash_set('success', 'Building added.');
    $this->redirect('/buildings');
  }

  // MODAL-BASED UX: no separate edit page anymore
  public function edit(): void {
    Auth::requireRole('admin','operator');
    $this->redirect('/buildings');
  }

  public function update(): void {
    Auth::requireRole('admin','operator');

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

    // Address is no longer used in Buildings (keep empty string for compatibility)
    Building::update($id, [
      'building_code' => $buildingCode,
      'name' => $name,
      'address' => ''
    ]);

    flash_set('success', 'Updated.');
    $this->redirect('/buildings');
  }

  public function delete(): void {
    Auth::requireRole('admin','operator');

    $id = (int)($_POST['id'] ?? 0);
    if ($id) Building::delete($id);

    flash_set('success', 'Deleted.');
    $this->redirect('/buildings');
  }

  public function storeBiometrics(): void {
    Auth::requireRole('admin','operator');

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
    Auth::requireRole('admin','operator');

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
    Auth::requireRole('admin','operator');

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

    BiometricsDevice::delete($id);

    AuditLog::log(
      Auth::id(),
      'delete',
      "Biometrics Device Deleted\nDevice ID: {$id}\nBuilding ID: ".(string)($device['building_id'] ?? '')."\nDevice Name: ".(string)($device['device_name'] ?? '')
    );

    flash_set('success', 'Biometrics device deleted.');
    $this->redirect('/biometrics');
  }

  public function syncBiometricsEmployees(): void {
    Auth::requireRole('admin','operator');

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
      'Device User IDs Set To Numeric UID: ' . (int)($result['device_user_ids_updated'] ?? 0),
      'Device User ID Update Failures: ' . (int)($result['device_user_id_failures'] ?? 0),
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

    flash_set('success', (string)($result['message'] ?? 'Enrollment device import completed.'));
    $this->redirect('/biometrics');
  }

  public function pushBiometricsEnrollments(): void {
    Auth::requireRole('admin','operator');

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

    try {
      $importResult = ZKEmployeeSyncService::syncDeviceEmployees($device);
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
      'Import Matched: ' . (int)($importResult['matched'] ?? 0),
      'Import Assigned: ' . (int)($importResult['assigned'] ?? 0),
      'Import Updated: ' . (int)($importResult['updated'] ?? 0),
      'Target Devices: ' . (int)($pushResult['target_devices'] ?? 0),
      'Eligible Employees: ' . (int)($pushResult['eligible_users'] ?? 0),
      'Replicated Writes: ' . (int)($pushResult['replicated_writes'] ?? 0),
      'Failed Writes: ' . (int)($pushResult['failed_writes'] ?? 0),
      'Device Failures: ' . (int)($pushResult['device_failures'] ?? 0),
      'Skipped Unassigned: ' . (int)($pushResult['skipped_unassigned'] ?? 0),
      'Skipped Conflicts: ' . (int)($pushResult['skipped_conflicts'] ?? 0),
      'Skipped No Templates: ' . (int)($pushResult['skipped_no_templates'] ?? 0),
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

    flash_set(
      'success',
      'Import refreshed ' . (int)($importResult['matched'] ?? 0) . ' employee UID matches. '
      . (string)($pushResult['message'] ?? 'Enrollment push completed.')
    );
    $this->redirect('/biometrics');
  }

  public function startBiometricsEnrollment(): void {
    Auth::requireRole('admin','operator');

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

    $buildingId = (int)($device['building_id'] ?? 0);
    $buildingEmployeeIds = array_map(
      static fn(array $row): int => (int)($row['id'] ?? 0),
      Employee::activeByBuilding($buildingId)
    );
    if (!in_array($employeeId, $buildingEmployeeIds, true)) {
      flash_set('error', 'The selected employee is not assigned to this device building.');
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

    $conflict = Employee::findActiveByBuildingAndBiometricsUid($buildingId, (string)$uid, $employeeId);
    if ($conflict) {
      flash_set('error', 'UID ' . $uid . ' is already assigned to another active employee in this building.');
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

    $profileNote = !empty($result['profile_written'])
      ? ' The device user details were refreshed for this UID.'
      : ' If the employee name does not appear on the K40 right away, finish the scan first and then click Import Users.';

    flash_set('success', 'Enrollment command sent using internal UID ' . $uid . '. Ask the employee to place the selected finger on ' . (string)($device['device_name'] ?? 'the device') . '.' . $profileNote);
    $this->redirect('/biometrics');
  }

  public function unlockBiometricsAdmin(): void {
    Auth::requireRole('admin','operator');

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
    Auth::requireRole('admin','operator');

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
      if ($status === 'active' && (int)($device['is_active'] ?? 0) !== 1) {
        return false;
      }

      if ($status === 'inactive' && (int)($device['is_active'] ?? 0) === 1) {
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
    $deviceSearch = trim((string)($_GET['q'] ?? ''));
    if (strlen($deviceSearch) > 120) {
      $deviceSearch = substr($deviceSearch, 0, 120);
    }

    $deviceStatus = strtolower(trim((string)($_GET['device_status'] ?? 'all')));
    if (!in_array($deviceStatus, ['all', 'active', 'inactive'], true)) {
      $deviceStatus = 'all';
    }

    return [$deviceSearch, $deviceStatus];
  }
}
