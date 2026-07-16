<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Core\View;
use App\Models\User;
use App\Models\AuditLog;
use App\Services\RecaptchaService;

final class AuthController extends BaseController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            if (Auth::mustChangePassword()) {
                $this->redirect('/change-password');
                return;
            }

            $this->redirect('/');
            return;
        }

        View::render('auth/login', [
            'recaptchaEnabled' => RecaptchaService::enabled(),
            'recaptchaSiteKey' => RecaptchaService::siteKey(),
            'recaptchaAction' => RecaptchaService::action(),
        ]);
    }

    public function showChangePassword(): void
    {
        Auth::requireLogin();

        View::render('auth/change_password', [
            'user' => Auth::user(),
            'isForced' => Auth::mustChangePassword(),
        ]);
    }

    public function login(): void
    {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $recaptcha = RecaptchaService::verify(
            (string)($_POST['g-recaptcha-response'] ?? ''),
            (string)($_SERVER['REMOTE_ADDR'] ?? '')
        );

        if (($recaptcha['success'] ?? false) !== true) {
            flash_set('error', 'Security verification failed. Please try signing in again.');
            $this->redirect('/login');
            return;
        }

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
            'must_change_password' => (int)($user['must_change_password'] ?? 0),
        ];

        AuditLog::log(
            (int)$user['id'],
            'login',
            "User logged in\nUsername: {$user['username']}\nRole: {$user['role']}"
        );

        if (Auth::mustChangePassword()) {
            flash_set('success', 'Please change your password before continuing.');
            $this->redirect('/change-password');
            return;
        }

        $this->redirect('/');
    }

    public function changePassword(): void
    {
        Auth::requireLogin();

        $userId = (int)(Auth::id() ?? 0);
        $user = $userId > 0 ? User::find($userId) : null;
        $isForced = Auth::mustChangePassword();

        if (!$user) {
            unset($_SESSION['user']);
            flash_set('error', 'User account was not found. Please sign in again.');
            $this->redirect('/login');
            return;
        }

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            flash_set('error', 'Please fill in all password fields.');
            $this->redirect('/change-password');
            return;
        }

        if (!password_verify($currentPassword, $user['password_hash'] ?? '')) {
            flash_set('error', 'Current password is incorrect.');
            $this->redirect('/change-password');
            return;
        }

        if (strlen($newPassword) < 8) {
            flash_set('error', 'New password must be at least 8 characters.');
            $this->redirect('/change-password');
            return;
        }

        if ($newPassword !== $confirmPassword) {
            flash_set('error', 'New password and confirmation do not match.');
            $this->redirect('/change-password');
            return;
        }

        if (password_verify($newPassword, $user['password_hash'] ?? '')) {
            flash_set('error', 'New password must be different from your current password.');
            $this->redirect('/change-password');
            return;
        }

        User::updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT), false);
        $_SESSION['user']['must_change_password'] = 0;

        AuditLog::log(
            $userId,
            'password_change',
            ($isForced ? "User changed password after first login" : "User changed password") .
            "\nUsername: {$user['username']}"
        );

        flash_set('success', 'Password changed. You can now continue.');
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
