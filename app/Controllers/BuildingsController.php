<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\BiometricsDevice;
use App\Models\Building;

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

    $deviceSearch = trim((string)($_GET['q'] ?? ''));
    if (strlen($deviceSearch) > 120) {
      $deviceSearch = substr($deviceSearch, 0, 120);
    }

    $deviceStatus = strtolower(trim((string)($_GET['device_status'] ?? 'all')));
    if (!in_array($deviceStatus, ['all', 'active', 'inactive'], true)) {
      $deviceStatus = 'all';
    }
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
      'deviceSearch' => $deviceSearch,
      'deviceStatus' => $deviceStatus,
      'hasBiometricsFilter' => $hasBiometricsFilter,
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
      "Biometrics Device Created\nDevice ID: {$id}\nBuilding ID: {$payload['building_id']}\nDevice Name: {$payload['device_name']}\nModel: {$payload['device_model']}\nIP: {$payload['ip_address']}:{$payload['port']}"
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
      "Biometrics Device Updated\nDevice ID: {$id}\nBuilding ID: {$payload['building_id']}\nDevice Name: {$payload['device_name']}\nModel: {$payload['device_model']}\nIP: {$payload['ip_address']}:{$payload['port']}"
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

  private function validateBiometricsInput(): ?array {
    $buildingId = (int)($_POST['building_id'] ?? 0);
    $deviceName = trim((string)($_POST['device_name'] ?? ''));
    $deviceModel = trim((string)($_POST['device_model'] ?? 'K40'));
    $ipAddress = trim((string)($_POST['ip_address'] ?? ''));
    $port = (int)($_POST['port'] ?? 4370);
    $serialNumber = trim((string)($_POST['serial_number'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));
    $isActive = (string)($_POST['is_active'] ?? '1') === '1';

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
}
