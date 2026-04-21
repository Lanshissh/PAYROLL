<?php
namespace App\Core;

final class Router {
  private array $routes = [];

  public function get(string $path, callable $handler): void {
    $this->routes['GET'][$this->normalize($path)] = $handler;
  }

  public function post(string $path, callable $handler): void {
    $this->routes['POST'][$this->normalize($path)] = $handler;
  }

  /**
   * Dispatch request to registered handler.
   * - Normalizes trailing slashes.
   * - Provides a safe default redirect for "/" if not registered.
   * - Provides alias for old payroll route "/payroll/view" -> "/payroll/show".
   */
  public function dispatch(string $method, string $path): void {
    $method = strtoupper($method);
    $path = $this->normalize($path);

    // Alias: keep old payroll URL working after renaming controller action
    if ($method === 'GET' && $path === '/payroll/view') {
      $path = '/payroll/show';
    }

    // Exact match
    $handler = $this->routes[$method][$path] ?? null;
    if ($handler) {
      $handler();
      return;
    }

    // If home "/" isn't registered, redirect to first existing landing page
    if ($method === 'GET' && $path === '/') {
      foreach (['/dashboard', '/login', '/auth/login'] as $candidate) {
        $candidate = $this->normalize($candidate);
        if (isset($this->routes['GET'][$candidate])) {
          header('Location: ' . $candidate);
          return;
        }
      }
    }

    // Not found
    http_response_code(404);
    View::render('errors/404', [
      'standaloneLayout' => true,
      'requestedPath' => $path,
    ]);
  }

  private function normalize(string $path): string {
    // ensure it starts with "/"
    $path = trim($path);
    if ($path === '') return '/';
    if ($path[0] !== '/') $path = '/' . $path;

    // remove trailing slashes (except root "/")
    if ($path !== '/') {
      $path = rtrim($path, '/');
      if ($path === '') $path = '/';
    }
    return $path;
  }
}
