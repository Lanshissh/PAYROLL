<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\Agency;
use App\Models\Building;
use App\Models\User;
use App\Models\AuditLog;
use App\Services\NotificationEmailService;

final class UsersController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin');

    $userSearch = trim((string)($_GET['q'] ?? ''));
    if (strlen($userSearch) > 120) {
      $userSearch = substr($userSearch, 0, 120);
    }

    $selectedRole = trim((string)($_GET['role'] ?? ''));
    if ($selectedRole !== '' && !in_array($selectedRole, User::roles(), true)) {
      $selectedRole = '';
    }

    $selectedStatus = strtolower(trim((string)($_GET['status'] ?? '')));
    if (!in_array($selectedStatus, ['active', 'inactive'], true)) {
      $selectedStatus = '';
    }

    $selectedAgencyId = (int)($_GET['agency_id'] ?? 0);
    $selectedBuildingId = (int)($_GET['building_id'] ?? 0);

    $hasUserFilter = $userSearch !== ''
      || $selectedRole !== ''
      || $selectedStatus !== ''
      || $selectedAgencyId > 0
      || $selectedBuildingId > 0;

    $userFilterCount =
      ($userSearch !== '' ? 1 : 0) +
      ($selectedRole !== '' ? 1 : 0) +
      ($selectedStatus !== '' ? 1 : 0) +
      ($selectedAgencyId > 0 ? 1 : 0) +
      ($selectedBuildingId > 0 ? 1 : 0);

    $users = $this->filterUsers(
      User::all(),
      $userSearch,
      $selectedRole,
      $selectedStatus,
      $selectedAgencyId,
      $selectedBuildingId
    );

    $this->view('users/index', [
      'title'     => 'System Users',
      'headerFilter' => [
        'modal' => 'usersFilterModal',
        'label' => 'Filter',
        'active' => $hasUserFilter,
        'count' => $userFilterCount,
      ],
      'users'     => $users,
      'agencies'  => Agency::all(),
      'buildings' => Building::all(),
      'employees' => [],
      'lockedAgencyId' => null,
      'roles'     => User::roles(),
      'userSearch' => $userSearch,
      'selectedRole' => $selectedRole,
      'selectedStatus' => $selectedStatus,
      'selectedAgencyId' => $selectedAgencyId,
      'selectedBuildingId' => $selectedBuildingId,
      'hasUserFilter' => $hasUserFilter,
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
    $email = trim((string)($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'operation';

    $agencyId = ($_POST['agency_id'] ?? '') !== '' ? (int)$_POST['agency_id'] : null;
    $buildingId = ($_POST['building_id'] ?? '') !== '' ? (int)$_POST['building_id'] : null;
    $buildingIds = $this->extractBuildingIds($_POST);

    if ($name === '' || $username === '' || $email === '' || $password === '') {
      flash_set('error', 'Please fill in required fields.');
      $this->redirect('/users');
      return;
    }

    if (!in_array($role, User::roles(), true)) {
      flash_set('error', 'Invalid user role selected.');
      $this->redirect('/users');
      return;
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      flash_set('error', 'Enter a valid email address.');
      $this->redirect('/users');
      return;
    }

    if (User::findByUsername($username)) {
      flash_set('error', 'Username already exists.');
      $this->redirect('/users');
      return;
    }

    if ($email !== '' && User::findByEmail($email)) {
      flash_set('error', 'Email already exists.');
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

    } elseif (in_array($role, ['finance', 'bu_head', 'operation', 'treasury', 'finance_supervisor', 'security_head'], true)) {
      if (empty($buildingIds) && $buildingId) {
        $buildingIds = [$buildingId];
      }

      if (empty($buildingIds)) {
        flash_set('error', $this->buildingRoleErrorMessage($role));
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
      'user_code' => User::nextUserCode(),
      'name' => $name,
      'username' => $username,
      'email' => $email,
      'password_hash' => password_hash($password, PASSWORD_DEFAULT),
      'must_change_password' => 1,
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
      "Email: ".($email !== '' ? $email : 'NULL')."\n".
      "Username: {$username}\n".
      "Role: {$role}\n".
      "Agency ID: ".($agencyId ?? 'NULL')."\n".
      "Building ID: ".($buildingId ?? 'NULL')."\n".
      "Building IDs: ".(!empty($buildingIds) ? implode(',', $buildingIds) : 'NULL')
    );

    $credentialsSent = NotificationEmailService::sendNewUserCredentials(
      $email,
      $name,
      $username,
      $password,
      $role
    );

    if ($credentialsSent) {
      flash_set('success', 'User created and login credentials emailed to ' . $email . '.');
    } else {
      flash_set('error', 'User created, but the credentials email could not be sent. Check the mail configuration and provide the credentials securely.');
    }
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
    $email = trim((string)($_POST['email'] ?? ''));
    $role = $_POST['role'] ?? ($user['role'] ?? 'operation');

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

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      flash_set('error', 'Enter a valid email address.');
      $this->redirect('/users');
      return;
    }

    if ($username !== ($user['username'] ?? '') && User::findByUsername($username)) {
      flash_set('error', 'Username already exists.');
      $this->redirect('/users');
      return;
    }

    $currentEmail = trim((string)($user['email'] ?? ''));
    if ($email !== '' && strcasecmp($email, $currentEmail) !== 0 && User::findByEmail($email)) {
      flash_set('error', 'Email already exists.');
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

    } elseif (in_array($role, ['finance', 'bu_head', 'operation', 'treasury', 'finance_supervisor', 'security_head'], true)) {
      if (empty($buildingIds) && $buildingId) {
        $buildingIds = [$buildingId];
      }

      if (empty($buildingIds)) {
        flash_set('error', $this->buildingRoleErrorMessage($role));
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
      'user_code' => (string)(($user['user_code'] ?? '') !== '' ? $user['user_code'] : User::nextUserCode()),
      'name' => $name,
      'username' => $username,
      'email' => $email,
      'role' => $role,
      'agency_id' => $agencyId,
      'building_id' => $buildingId,
      'building_ids' => $buildingIds,
      'employee_id' => null,
      'is_active' => (int)($_POST['is_active'] ?? ($user['is_active'] ?? 1)),
    ]);

    $password = $_POST['password'] ?? '';
    if ($password !== '') {
      User::updatePassword($id, password_hash($password, PASSWORD_DEFAULT), true);
    }

    AuditLog::log((int)Auth::id(), 'update',
      "User updated\n".
      "User ID: {$id}\n".
      "Email: ".($email !== '' ? $email : 'NULL')."\n".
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

    User::setActiveStatus($id, $new === 1);

    AuditLog::log((int)Auth::id(), $new === 1 ? 'activate' : 'deactivate',
      "User ".($new === 1 ? 'Activated' : 'Deactivated')."\n".
      "User ID: {$id}\n".
      "Username: ".($user['username'] ?? '-')."\n".
      "Role: ".($user['role'] ?? '-')
    );

    flash_set('success', $new === 1 ? 'User activated.' : 'User deactivated and kept as inactive.');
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

  private function buildingRoleErrorMessage(string $role): string {
    return match ($role) {
      'finance' => 'Finance user must be assigned at least one building.',
      'bu_head' => 'BU Head user must be assigned at least one building.',
      'operation' => 'Operation user must be assigned at least one building.',
      'treasury' => 'Treasury user must be assigned at least one building.',
      default => 'This role must be assigned at least one building.',
    };
  }

  private function filterUsers(
    array $users,
    string $search,
    string $role,
    string $status,
    int $agencyId,
    int $buildingId
  ): array {
    $search = trim($search);

    return array_values(array_filter($users, static function (array $user) use ($search, $role, $status, $agencyId, $buildingId): bool {
      if ($role !== '' && (string)($user['role'] ?? '') !== $role) {
        return false;
      }

      if ($status !== '') {
        $userStatus = (int)($user['is_active'] ?? 1) === 1 ? 'active' : 'inactive';
        if ($userStatus !== $status) {
          return false;
        }
      }

      if ($agencyId > 0 && (int)($user['agency_id'] ?? 0) !== $agencyId) {
        return false;
      }

      if ($buildingId > 0) {
        $buildingIds = $user['building_ids'] ?? [];
        if (!is_array($buildingIds)) {
          $singleBuildingId = (int)($user['building_id'] ?? 0);
          $buildingIds = $singleBuildingId > 0 ? [$singleBuildingId] : [];
        }

        $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), static fn($id): bool => $id > 0)));
        if (!in_array($buildingId, $buildingIds, true)) {
          return false;
        }
      }

      if ($search === '') {
        return true;
      }

      $haystack = [
        (string)($user['id'] ?? ''),
        (string)($user['user_code'] ?? ''),
        (string)($user['name'] ?? ''),
        (string)($user['username'] ?? ''),
        (string)($user['email'] ?? ''),
        (string)($user['role'] ?? ''),
        (string)($user['agency_name'] ?? ''),
        (string)($user['building_names'] ?? ''),
        (string)($user['building_name'] ?? ''),
        (int)($user['is_active'] ?? 1) === 1 ? 'active' : 'inactive',
      ];

      foreach ($haystack as $value) {
        if ($value !== '' && stripos($value, $search) !== false) {
          return true;
        }
      }

      return false;
    }));
  }
}
