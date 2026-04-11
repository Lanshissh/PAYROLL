<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\Building;

final class BuildingsController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator');
    $this->view('buildings/index', ['buildings' => Building::all()]);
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

    $buildingCode = $this->makeBuildingCode($name);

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

    $buildingCode = $this->makeBuildingCode($name, $id);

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

  private function makeBuildingCode(string $name, int $id = 0): string {
    $base = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $name));
    $base = substr($base, 0, 12);

    if ($base === '') {
      $base = 'BLDG';
    }

    if ($id > 0) {
      return $base . '-' . $id;
    }

    return $base . '-' . date('YmdHis');
  }
}