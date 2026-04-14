<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\Agency;
use App\Models\Building;

final class AgenciesController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator');

    $this->view('agencies/index', [
      'agencies'   => Agency::all(),
      'buildings'  => Building::all(), // REQUIRED for modal dropdown
    ]);
  }

  // MODAL-BASED UX: we no longer need separate pages
  public function create(): void {
    Auth::requireRole('admin','operator');
    $this->redirect('/agencies');
  }

  public function store(): void {
    Auth::requireRole('admin','operator');

    $building_id = (int)($_POST['building_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $agency_rate = trim($_POST['agency_rate'] ?? '');

    if ($building_id <= 0) {
      flash_set('error', 'Building is required.');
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
      'building_id'     => $building_id,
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
    Auth::requireRole('admin','operator');
    $this->redirect('/agencies');
  }

  public function update(): void {
    Auth::requireRole('admin','operator');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid agency.');
      $this->redirect('/agencies');
    }

    $building_id = (int)($_POST['building_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $agency_rate = trim($_POST['agency_rate'] ?? '');

    if ($building_id <= 0) {
      flash_set('error', 'Building is required.');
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
      'building_id'     => $building_id,
      'name'            => $name,
      'contact_person'  => trim($_POST['contact_person'] ?? ''),
      'contact_number'  => trim($_POST['contact_number'] ?? ''),
      'agency_rate'     => (float)$agency_rate,
    ]);

    flash_set('success', 'Updated.');
    $this->redirect('/agencies');
  }

  public function delete(): void {
    Auth::requireRole('admin','operator');

    $id = (int)($_POST['id'] ?? 0);
    if ($id) Agency::delete($id);

    flash_set('success', 'Deleted.');
    $this->redirect('/agencies');
  }
}
