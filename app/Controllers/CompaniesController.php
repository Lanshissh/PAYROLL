<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\Company;
use App\Models\Building;

final class CompaniesController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operation');

    $companies = Company::all();
    $buildings = Building::all();

    foreach ($companies as &$c) {
      $c['building_ids'] = Company::getBuildingIds((int)$c['id']);
    }

    $this->view('companies/index', [
      'title' => 'Companies',
      'companies' => $companies,
      'buildings' => $buildings
    ]);
  }

  public function store(): void {
    Auth::requireRole('admin','operation');

    $name = trim($_POST['name'] ?? '');
    $buildingIds = $_POST['building_ids'] ?? [];

    if ($name === '') {
      flash_set('error', 'Name is required.');
      $this->redirect('/companies');
    }

    if (!is_array($buildingIds)) {
      $buildingIds = [];
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), function ($id) {
      return $id > 0;
    })));

    foreach ($buildingIds as $buildingId) {
      if (Company::isBuildingAssignedToAnotherCompany($buildingId)) {
        flash_set('error', 'One or more selected buildings are already assigned to another company.');
        $this->redirect('/companies');
      }
    }

    $code = Company::nextCompanyCode();

    $companyId = Company::create([
      'company_code' => $code,
      'name' => $name
    ]);

    Company::syncBuildings($companyId, $buildingIds);

    flash_set('success', 'Company added.');
    $this->redirect('/companies');
  }

  public function update(): void {
    Auth::requireRole('admin','operation');

    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $buildingIds = $_POST['building_ids'] ?? [];

    if ($id <= 0 || $name === '') {
      flash_set('error', 'Invalid data.');
      $this->redirect('/companies');
    }

    if (!is_array($buildingIds)) {
      $buildingIds = [];
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), function ($idValue) {
      return $idValue > 0;
    })));

    foreach ($buildingIds as $buildingId) {
      if (Company::isBuildingAssignedToAnotherCompany($buildingId, $id)) {
        flash_set('error', 'One or more selected buildings are already assigned to another company.');
        $this->redirect('/companies');
      }
    }

    $company = Company::find($id);
    if (!$company) {
      flash_set('error', 'Company not found.');
      $this->redirect('/companies');
    }

    $code = (string)($company['company_code'] ?? '');
    if ($code === '') {
      $code = Company::nextCompanyCode();
    }

    Company::update($id, [
      'company_code' => $code,
      'name' => $name
    ]);

    Company::syncBuildings($id, $buildingIds);

    flash_set('success', 'Updated.');
    $this->redirect('/companies');
  }

  public function delete(): void {
    Auth::requireRole('admin','operation');

    $id = (int)($_POST['id'] ?? 0);

    if ($id <= 0) {
      flash_set('error', 'Invalid company.');
      $this->redirect('/companies');
    }

    $company = Company::find($id);
    if (!$company) {
      flash_set('error', 'Company not found.');
      $this->redirect('/companies');
    }

    if (Company::hasBuildings($id)) {
      flash_set('error', 'Cannot delete a company that still has assigned buildings. Remove the building assignments first.');
      $this->redirect('/companies');
    }

    Company::delete($id);

    flash_set('success', 'Deleted.');
    $this->redirect('/companies');
  }
}
