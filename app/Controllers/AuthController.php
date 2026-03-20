<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Core\View;
use App\Models\User;
use App\Models\AuditLog;

final class AuthController extends BaseController {

  public function showLogin(): void {
    if (Auth::check()) {
      // If already logged in, route employees to employee portal
      $u = Auth::user();
      if (($u['role'] ?? '') === 'employee') {
        $this->redirect('/employee');
        return;
      }
      $this->redirect('/');
      return;
    }

    View::render('auth/login', []);
  }

  public function login(): void {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = User::findByUsername($username);

    if (
      !$user ||
      (int)($user['is_active'] ?? 0) !== 1 ||
      !password_verify($password, $user['password_hash'] ?? '')
    ) {
      // Optional: log failed login attempts (no user_id)
      AuditLog::log(null, 'login_failed', "Username: {$username}");
      flash_set('error', 'Invalid credentials.');
      $this->redirect('/login');
      return; // ✅ IMPORTANT: stop execution
    }

    $_SESSION['user'] = [
      'id' => (int)$user['id'],
      'name' => $user['name'],
      'username' => $user['username'],
      'role' => $user['role'],

      // Existing fields
      'agency_id' => !empty($user['agency_id']) ? (int)$user['agency_id'] : null,

      // ✅ NEW: for employee portal + finance scoping
      'building_id' => !empty($user['building_id']) ? (int)$user['building_id'] : null,
      'employee_id' => !empty($user['employee_id']) ? (int)$user['employee_id'] : null,
    ];

    // ✅ AUDIT LOG: successful login
    AuditLog::log((int)$user['id'], 'login', "User logged in\nUsername: {$user['username']}\nRole: {$user['role']}");

    // ✅ Redirect employees to the portal
    if (($user['role'] ?? '') === 'employee') {
      $this->redirect('/employee');
      return;
    }

    $this->redirect('/');
  }

  public function logout(): void {
    // capture before destroy
    $uid = $_SESSION['user']['id'] ?? null;
    $uname = $_SESSION['user']['username'] ?? null;
    $role = $_SESSION['user']['role'] ?? null;

    // ✅ AUDIT LOG: logout
    AuditLog::log($uid ? (int)$uid : null, 'logout', "User logged out\nUsername: {$uname}\nRole: {$role}");

    session_destroy();
    Response::redirect('/login');
  }
}