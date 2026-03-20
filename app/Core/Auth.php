<?php
namespace App\Core;

final class Auth {
  public static function user(): ?array {
    return $_SESSION['user'] ?? null;
  }

  public static function id(): ?int {
    $u = self::user();
    return $u['id'] ?? null;
  }

  public static function employeeId(): ?int {
    $u = self::user();
    return isset($u['employee_id']) && $u['employee_id'] !== null ? (int)$u['employee_id'] : null;
  }

  public static function check(): bool {
    return self::user() !== null;
  }

  public static function requireLogin(): void {
    if (!self::check()) {
      Response::redirect('/login');
      exit; // ✅ IMPORTANT: stop execution after redirect
    }
  }

  public static function hasRole(string ...$roles): bool {
    $u = self::user();
    if (!$u) return false;
    return in_array($u['role'] ?? null, $roles, true);
  }

  public static function requireRole(string ...$roles): void {
    self::requireLogin();
    if (!self::hasRole(...$roles)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }
  }
}