<?php
namespace App\Core;

final class Response {

  /**
   * Base path of the app, based on SCRIPT_NAME.
   * Example: /JDN-PAYROLL/public (when SCRIPT_NAME is /JDN-PAYROLL/public/index.php)
   */
  public static function basePath(): string {
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $base = str_replace('\\', '/', dirname($script));
    $base = rtrim($base, '/');
    return ($base === '' || $base === '.') ? '' : $base;
  }

  /**
   * Build a URL that works even if the app is installed in a subfolder.
   * - If $path is an absolute URL, it is returned as-is.
   * - If $path starts with "/", it is prefixed with basePath().
   */
  public static function url(string $path): string {
    $path = trim($path);
    if ($path === '') return self::basePath() . '/';

    // absolute URL (http/https)
    if (preg_match('#^https?://#i', $path)) return $path;

    $base = self::basePath();

    // if already includes base, return as-is
    if ($base !== '' && str_starts_with($path, $base . '/')) return $path;
    if ($base !== '' && $path === $base) return $path;

    // ensure path starts with "/"
    if ($path[0] !== '/') $path = '/' . $path;

    return $base . $path;
  }

  public static function redirect(string $path): void {
    header('Location: ' . self::url($path));
    exit;
  }
}