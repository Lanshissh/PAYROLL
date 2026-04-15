<?php
namespace App\Core;

final class View {
  public static function render(string $view, array $data = []): void {
    echo self::capture($view, $data);
  }

  public static function capture(string $view, array $data = []): string {
    extract($data);
    $viewFile = __DIR__ . '/../Views/' . $view . '.php';
    if (!file_exists($viewFile)) {
      http_response_code(500);
      return "View not found: " . htmlspecialchars($view, ENT_QUOTES, 'UTF-8');
    }

    ob_start();
    if (!empty($standaloneLayout)) {
      require $viewFile;
      return (string) ob_get_clean();
    }
    require __DIR__ . '/../Views/layout/header.php';
    require $viewFile;
    require __DIR__ . '/../Views/layout/footer.php';
    return (string) ob_get_clean();
  }
}
