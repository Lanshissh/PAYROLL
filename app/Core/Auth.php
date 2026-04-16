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

  public static function check(): bool {
    return self::user() !== null;
  }

  public static function mustChangePassword(): bool {
    $u = self::user();
    return $u !== null && (int)($u['must_change_password'] ?? 0) === 1;
  }

  public static function requireLogin(): void {
    if (!self::check()) {
      Response::redirect('/login');
      exit;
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
