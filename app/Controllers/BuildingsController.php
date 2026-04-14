<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\BiometricsDevice;
use App\Models\Building;

final class BuildingsController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator');
    $this->view('buildings/index', [
      'buildings' => Building::all(),
      'biometricsDevices' => BiometricsDevice::all(),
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
      $this->redirect('/buildings');
    }

    $id = BiometricsDevice::create($payload);

    AuditLog::log(
      Auth::id(),
      'create',
      "Biometrics Device Created\nDevice ID: {$id}\nBuilding ID: {$payload['building_id']}\nDevice Name: {$payload['device_name']}\nModel: {$payload['device_model']}\nIP: {$payload['ip_address']}:{$payload['port']}"
    );

    flash_set('success', 'Biometrics device added.');
    $this->redirect('/buildings');
  }

  public function updateBiometrics(): void {
    Auth::requireRole('admin','operator');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid biometrics device.');
      $this->redirect('/buildings');
    }

    $device = BiometricsDevice::find($id);
    if (!$device) {
      flash_set('error', 'Biometrics device not found.');
      $this->redirect('/buildings');
    }

    $payload = $this->validateBiometricsInput();
    if ($payload === null) {
      $this->redirect('/buildings');
    }

    BiometricsDevice::update($id, $payload);

    AuditLog::log(
      Auth::id(),
      'update',
      "Biometrics Device Updated\nDevice ID: {$id}\nBuilding ID: {$payload['building_id']}\nDevice Name: {$payload['device_name']}\nModel: {$payload['device_model']}\nIP: {$payload['ip_address']}:{$payload['port']}"
    );

    flash_set('success', 'Biometrics device updated.');
    $this->redirect('/buildings');
  }

  public function deleteBiometrics(): void {
    Auth::requireRole('admin','operator');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid biometrics device.');
      $this->redirect('/buildings');
    }

    $device = BiometricsDevice::find($id);
    if (!$device) {
      flash_set('error', 'Biometrics device not found.');
      $this->redirect('/buildings');
    }

    BiometricsDevice::delete($id);

    AuditLog::log(
      Auth::id(),
      'delete',
      "Biometrics Device Deleted\nDevice ID: {$id}\nBuilding ID: ".(string)($device['building_id'] ?? '')."\nDevice Name: ".(string)($device['device_name'] ?? '')
    );

    flash_set('success', 'Biometrics device deleted.');
    $this->redirect('/buildings');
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
}
