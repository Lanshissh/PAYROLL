<?php
namespace App\Core;

final class Auth {
  private static bool $loadedUser = false;
  private static ?array $cachedUser = null;

  public static function user(): ?array {
    if (self::$loadedUser) {
      return self::$cachedUser;
    }

    self::$loadedUser = true;

    $sessionUser = $_SESSION['user'] ?? null;
    if (!is_array($sessionUser)) {
      self::$cachedUser = null;
      return null;
    }

    $userId = (int)($sessionUser['id'] ?? 0);
    if ($userId <= 0) {
      self::$cachedUser = $sessionUser;
      return self::$cachedUser;
    }

    try {
      $freshUser = \App\Models\User::find($userId);
      if (is_array($freshUser) && (int)($freshUser['is_active'] ?? 1) === 1) {
        $_SESSION['user'] = array_merge($sessionUser, $freshUser);
        self::$cachedUser = $_SESSION['user'];
        return self::$cachedUser;
      }
    } catch (\Throwable $e) {
      // Keep the existing session if the database is unavailable during bootstrap.
    }

    self::$cachedUser = $sessionUser;
    return self::$cachedUser;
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
