<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Core\View;
use App\Models\User;
use App\Models\AuditLog;

final class AuthController extends BaseController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
            return;
        }

        View::render('auth/login', []);
    }

    public function login(): void
    {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = User::findByUsername($username);
        $isSupportedRole = $user && in_array((string)($user['role'] ?? ''), User::roles(), true);

        $isValid =
            $user &&
            $isSupportedRole &&
            (int)($user['is_active'] ?? 0) === 1 &&
            password_verify($password, $user['password_hash'] ?? '');

        if (!$isValid) {
            if (!empty($user['id'])) {
                AuditLog::log(
                    (int)$user['id'],
                    'login_failed',
                    "Failed login attempt\nUsername: {$username}"
                );
            }

            if ($user && !$isSupportedRole) {
                flash_set('error', 'Employee portal accounts have been removed. Please use an active system account.');
            } else {
                flash_set('error', 'Invalid credentials.');
            }
            $this->redirect('/login');
            return;
        }

        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'role' => $user['role'],
            'agency_id' => !empty($user['agency_id']) ? (int)$user['agency_id'] : null,
            'building_id' => !empty($user['building_id']) ? (int)$user['building_id'] : null,
            'employee_id' => !empty($user['employee_id']) ? (int)$user['employee_id'] : null,
        ];

        AuditLog::log(
            (int)$user['id'],
            'login',
            "User logged in\nUsername: {$user['username']}\nRole: {$user['role']}"
        );

        $this->redirect('/');
    }

    public function logout(): void
    {
        $uid = $_SESSION['user']['id'] ?? null;
        $uname = $_SESSION['user']['username'] ?? null;
        $role = $_SESSION['user']['role'] ?? null;

        if ($uid !== null) {
            AuditLog::log(
                (int)$uid,
                'logout',
                "User logged out\nUsername: {$uname}\nRole: {$role}"
            );
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }

        session_destroy();
        Response::redirect('/login');
    }
}
