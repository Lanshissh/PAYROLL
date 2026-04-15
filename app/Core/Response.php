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
   * Request path relative to the app root (same normalization as App::run).
   * Use for nav active state and route checks when the app lives in a subfolder.
   */
  public static function requestPath(): string {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $base = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

    if ($base !== '' && $base !== '/' && str_starts_with($uri, $base)) {
      $uri = substr($uri, strlen($base));
      if ($uri === '') {
        $uri = '/';
      }
    }

    if ($uri === '/index.php') {
      $uri = '/';
    }

    if ($uri !== '/' && str_ends_with($uri, '/')) {
      $uri = rtrim($uri, '/');
    }

    return $uri;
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

  public static function json(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
      http_response_code(500);
      $json = '{"error":"Unable to encode JSON response."}';
    }

    echo $json;
    exit;
  }

  public static function redirect(string $path): void {
    header('Location: ' . self::url($path));
    exit;
  }
}
