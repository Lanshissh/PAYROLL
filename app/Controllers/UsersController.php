<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\Agency;
use App\Models\Building;
use App\Models\User;
use App\Models\AuditLog;

final class UsersController extends BaseController {

  public function index(): void {
    // Admin-only: employee accounts are now managed in Employees page
    Auth::requireRole('admin');

    $this->view('users/index', [
      'users'     => User::all(),
      'agencies'  => Agency::all(),
      'buildings' => Building::all(),
      'employees' => [],
      'lockedAgencyId' => null,
      'roles'     => User::roles(),
    ]);
  }

  public function create(): void {
    Auth::requireRole('admin');
    $this->redirect('/users');
  }

  public function store(): void {
    Auth::requireRole('admin');

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'operator';

    $agencyId = ($_POST['agency_id'] ?? '') !== '' ? (int)$_POST['agency_id'] : null;
    $buildingId = ($_POST['building_id'] ?? '') !== '' ? (int)$_POST['building_id'] : null;
    $buildingIds = $this->extractBuildingIds($_POST);

    if ($name === '' || $username === '' || $password === '') {
      flash_set('error', 'Please fill in required fields.');
      $this->redirect('/users');
      return;
    }

    if (!in_array($role, User::roles(), true)) {
      flash_set('error', 'Invalid user role selected.');
      $this->redirect('/users');
      return;
    }

    if (User::findByUsername($username)) {
      flash_set('error', 'Username already exists.');
      $this->redirect('/users');
      return;
    }

    // Employee accounts moved to Employees page
    if ($role === 'employee') {
      flash_set('error', 'Employee accounts are created in Employees page.');
      $this->redirect('/users');
      return;
    }

    if ($role === 'agency') {
      if (!$agencyId) {
        flash_set('error', 'Agency user must be assigned an agency.');
        $this->redirect('/users');
        return;
      }

      $buildingId = null;
      $buildingIds = [];

    } elseif (in_array($role, ['finance', 'bu_head', 'operator'], true)) {
      if (empty($buildingIds) && $buildingId) {
        $buildingIds = [$buildingId];
      }

      if (empty($buildingIds)) {
        flash_set(
          'error',
          $role === 'finance'
            ? 'Finance user must be assigned at least one building.'
            : ($role === 'bu_head'
              ? 'BU Head user must be assigned at least one building.'
              : 'Operator user must be assigned at least one building.')
        );
        $this->redirect('/users');
        return;
      }

      $agencyId = null;
      $buildingId = $buildingIds[0] ?? null;

    } else {
      // admin
      $agencyId = null;
      $buildingId = null;
      $buildingIds = [];
    }

    $newId = User::create([
      'name' => $name,
      'username' => $username,
      'password_hash' => password_hash($password, PASSWORD_DEFAULT),
      'role' => $role,
      'agency_id' => $agencyId,
      'building_id' => $buildingId,
      'building_ids' => $buildingIds,
      'employee_id' => null,
      'is_active' => (int)($_POST['is_active'] ?? 1),
    ]);

    AuditLog::log((int)Auth::id(), 'create',
      "User created\n".
      "User ID: {$newId}\n".
      "Username: {$username}\n".
      "Role: {$role}\n".
      "Agency ID: ".($agencyId ?? 'NULL')."\n".
      "Building ID: ".($buildingId ?? 'NULL')."\n".
      "Building IDs: ".(!empty($buildingIds) ? implode(',', $buildingIds) : 'NULL')
    );

    flash_set('success', 'User created.');
    $this->redirect('/users');
  }

  public function edit(): void {
    Auth::requireRole('admin');
    $this->redirect('/users');
  }

  public function update(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $user = User::find($id);
    if (!$user) {
      flash_set('error', 'User not found.');
      $this->redirect('/users');
      return;
    }

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? ($user['role'] ?? 'operator');

    $agencyId = ($_POST['agency_id'] ?? '') !== '' ? (int)$_POST['agency_id'] : null;
    $buildingId = ($_POST['building_id'] ?? '') !== '' ? (int)$_POST['building_id'] : null;
    $buildingIds = $this->extractBuildingIds($_POST);

    if ($name === '' || $username === '') {
      flash_set('error', 'Please fill in required fields.');
      $this->redirect('/users');
      return;
    }

    if (!in_array($role, User::roles(), true)) {
      flash_set('error', 'Invalid user role selected.');
      $this->redirect('/users');
      return;
    }

    if ($username !== ($user['username'] ?? '') && User::findByUsername($username)) {
      flash_set('error', 'Username already exists.');
      $this->redirect('/users');
      return;
    }

    // Employee accounts moved to Employees page
    if ($role === 'employee') {
      flash_set('error', 'Employee accounts are managed in Employees page.');
      $this->redirect('/users');
      return;
    }

    if ($role === 'agency') {
      if (!$agencyId) {
        flash_set('error', 'Agency user must be assigned an agency.');
        $this->redirect('/users');
        return;
      }

      $buildingId = null;
      $buildingIds = [];

    } elseif (in_array($role, ['finance', 'bu_head', 'operator'], true)) {
      if (empty($buildingIds) && $buildingId) {
        $buildingIds = [$buildingId];
      }

      if (empty($buildingIds)) {
        flash_set(
          'error',
          $role === 'finance'
            ? 'Finance user must be assigned at least one building.'
            : ($role === 'bu_head'
              ? 'BU Head user must be assigned at least one building.'
              : 'Operator user must be assigned at least one building.')
        );
        $this->redirect('/users');
        return;
      }

      $agencyId = null;
      $buildingId = $buildingIds[0] ?? null;

    } else {
      // admin
      $agencyId = null;
      $buildingId = null;
      $buildingIds = [];
    }

    User::update($id, [
      'name' => $name,
      'username' => $username,
      'role' => $role,
      'agency_id' => $agencyId,
      'building_id' => $buildingId,
      'building_ids' => $buildingIds,
      'employee_id' => null,
      'is_active' => (int)($_POST['is_active'] ?? ($user['is_active'] ?? 1)),
    ]);

    $password = $_POST['password'] ?? '';
    if ($password !== '') {
      User::updatePassword($id, password_hash($password, PASSWORD_DEFAULT));
    }

    AuditLog::log((int)Auth::id(), 'update',
      "User updated\n".
      "User ID: {$id}\n".
      "Username: {$username}\n".
      "Role: {$role}\n".
      "Agency ID: ".($agencyId ?? 'NULL')."\n".
      "Building ID: ".($buildingId ?? 'NULL')."\n".
      "Building IDs: ".(!empty($buildingIds) ? implode(',', $buildingIds) : 'NULL')
    );

    flash_set('success', 'User updated.');
    $this->redirect('/users');
  }

  public function delete(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $user = User::find($id);

    if (!$user) {
      flash_set('error', 'User not found.');
      $this->redirect('/users');
      return;
    }

    $current = (int)($user['is_active'] ?? 1);
    $new = $current === 1 ? 0 : 1;

    $st = DB::pdo()->prepare("UPDATE users SET is_active=? WHERE id=?");
    $st->execute([$new, $id]);

    AuditLog::log((int)Auth::id(), $new === 1 ? 'activate' : 'deactivate',
      "User ".($new === 1 ? 'Activated' : 'Deactivated')."\n".
      "User ID: {$id}\n".
      "Username: ".($user['username'] ?? '-')."\n".
      "Role: ".($user['role'] ?? '-')
    );

    flash_set('success', $new === 1 ? 'User activated.' : 'User deactivated.');
    $this->redirect('/users');
  }

  private function extractBuildingIds(array $post): array {
    $ids = $post['building_ids'] ?? [];

    if (!is_array($ids)) {
      $ids = $ids !== '' ? [$ids] : [];
    }

    $result = [];
    foreach ($ids as $id) {
      $id = (int)$id;
      if ($id > 0) {
        $result[] = $id;
      }
    }

    $result = array_values(array_unique($result));
    sort($result);

    return $result;
  }
}