<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\Agency;
use App\Models\Building;
use App\Models\Employee;
use App\Models\EmployeeBiometric;

final class AgenciesController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operation');

    $agencySearch = trim((string)($_GET['q'] ?? ''));
    if (strlen($agencySearch) > 120) {
      $agencySearch = substr($agencySearch, 0, 120);
    }

    $selectedBuildingId = (int)($_GET['building_id'] ?? 0);
    $hasAgencyFilter = $agencySearch !== '' || $selectedBuildingId > 0;
    $agencyFilterCount = ($agencySearch !== '' ? 1 : 0) + ($selectedBuildingId > 0 ? 1 : 0);

    $agencies = Agency::all();
    $buildings = Building::all();

    $this->view('agencies/index', [
      'title' => 'Agencies',
      'headerFilter' => [
        'modal' => 'agencyFilterModal',
        'label' => 'Filter',
        'active' => $hasAgencyFilter,
        'count' => $agencyFilterCount,
      ],
      'agencies' => $this->filterAgencies($agencies, $agencySearch, $selectedBuildingId),
      'buildings' => $buildings, // REQUIRED for modal dropdown
      'agencySearch' => $agencySearch,
      'selectedBuildingId' => $selectedBuildingId,
      'hasAgencyFilter' => $hasAgencyFilter,
    ]);
  }

  // MODAL-BASED UX: we no longer need separate pages
  public function create(): void {
    Auth::requireRole('admin','operation');
    $this->redirect('/agencies');
  }

  public function store(): void {
    Auth::requireRole('admin','operation');

    $buildingIds = $this->normalizeBuildingIds($_POST['building_ids'] ?? []);
    $name = trim($_POST['name'] ?? '');
    $agency_rate = trim($_POST['agency_rate'] ?? '');

    if (empty($buildingIds)) {
      flash_set('error', 'At least one building is required.');
      $this->redirect('/agencies');
    }

    if ($name === '') {
      flash_set('error', 'Name required.');
      $this->redirect('/agencies');
    }

    if ($agency_rate === '' || !is_numeric($agency_rate)) {
      flash_set('error', 'Agency rate is required.');
      $this->redirect('/agencies');
    }

    Agency::create([
      'agency_code'     => Agency::nextAgencyCode(),
      'building_ids'    => $buildingIds,
      'name'            => $name,
      'contact_person'  => trim($_POST['contact_person'] ?? ''),
      'contact_number'  => trim($_POST['contact_number'] ?? ''),
      'agency_rate'     => (float)$agency_rate,
    ]);

    flash_set('success', 'Agency added.');
    $this->redirect('/agencies');
  }

  // MODAL-BASED UX: we no longer need separate pages
  public function edit(): void {
    Auth::requireRole('admin','operation');
    $this->redirect('/agencies');
  }

  public function update(): void {
    Auth::requireRole('admin','operation');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid agency.');
      $this->redirect('/agencies');
    }

    $buildingIds = $this->normalizeBuildingIds($_POST['building_ids'] ?? []);
    $name = trim($_POST['name'] ?? '');
    $agency_rate = trim($_POST['agency_rate'] ?? '');

    if (empty($buildingIds)) {
      flash_set('error', 'At least one building is required.');
      $this->redirect('/agencies');
    }

    if ($name === '') {
      flash_set('error', 'Name required.');
      $this->redirect('/agencies');
    }

    if ($agency_rate === '' || !is_numeric($agency_rate)) {
      flash_set('error', 'Agency rate is required.');
      $this->redirect('/agencies');
    }

    $agency = Agency::find($id);
    if (!$agency) {
      flash_set('error', 'Agency not found.');
      $this->redirect('/agencies');
    }

    $agencyCode = (string)($agency['agency_code'] ?? '');
    if ($agencyCode === '') {
      $agencyCode = Agency::nextAgencyCode();
    }

    Agency::update($id, [
      'agency_code'     => $agencyCode,
      'building_ids'    => $buildingIds,
      'name'            => $name,
      'contact_person'  => trim($_POST['contact_person'] ?? ''),
      'contact_number'  => trim($_POST['contact_number'] ?? ''),
      'agency_rate'     => (float)$agency_rate,
    ]);
    $this->syncAgencyEmployeeBiometrics($id);

    flash_set('success', 'Updated.');
    $this->redirect('/agencies');
  }

  public function delete(): void {
    Auth::requireRole('admin','operation');

    $id = (int)($_POST['id'] ?? 0);
    if ($id) Agency::delete($id);

    flash_set('success', 'Deleted.');
    $this->redirect('/agencies');
  }

  private function filterAgencies(array $agencies, string $search, int $buildingId): array {
    $search = trim($search);

    return array_values(array_filter($agencies, static function (array $agency) use ($search, $buildingId): bool {
      if ($buildingId > 0 && !Agency::usesBuilding($agency, $buildingId)) {
        return false;
      }

      if ($search === '') {
        return true;
      }

      $haystack = [
        (string)($agency['agency_code'] ?? ''),
        (string)($agency['name'] ?? ''),
        (string)($agency['building_name'] ?? ''),
        (string)($agency['contact_person'] ?? ''),
        (string)($agency['contact_number'] ?? ''),
      ];

      foreach ($haystack as $value) {
        if (stripos($value, $search) !== false) {
          return true;
        }
      }

      return false;
    }));
  }

  private function normalizeBuildingIds($buildingIds): array {
    if (!is_array($buildingIds)) {
      return [];
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), static function ($id): bool {
      return $id > 0;
    })));
    sort($buildingIds);

    return $buildingIds;
  }

  private function syncAgencyEmployeeBiometrics(int $agencyId): void {
    foreach (Employee::active($agencyId) as $employee) {
      $employeeId = (int)($employee['id'] ?? 0);
      if ($employeeId <= 0) {
        continue;
      }

      EmployeeBiometric::syncEmployeeHomeDeviceMappings($employeeId);
    }
  }
}
