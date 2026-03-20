<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\Building;

final class BuildingsController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator');
    $this->view('buildings/index', ['buildings'=>Building::all()]);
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
      flash_set('error','Name required.');
      $this->redirect('/buildings'); // changed from /buildings/create
    }

    // Address is no longer used in Buildings (store empty string for compatibility)
    Building::create([
      'name' => $name,
      'address' => ''
    ]);

    flash_set('success','Building added.');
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
      flash_set('error','Invalid building.');
      $this->redirect('/buildings');
    }

    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
      flash_set('error','Name required.');
      $this->redirect('/buildings');
    }

    // Address is no longer used in Buildings (keep empty string for compatibility)
    Building::update($id, [
      'name' => $name,
      'address' => ''
    ]);

    flash_set('success','Updated.');
    $this->redirect('/buildings');
  }

  public function delete(): void {
    Auth::requireRole('admin','operator');

    $id = (int)($_POST['id'] ?? 0);
    if ($id) Building::delete($id);

    flash_set('success','Deleted.');
    $this->redirect('/buildings');
  }
}