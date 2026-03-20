<?php
namespace App\Core;

final class View {
  public static function render(string $view, array $data = []): void {
    extract($data);
    $viewFile = __DIR__ . '/../Views/' . $view . '.php';
    if (!file_exists($viewFile)) {
      http_response_code(500);
      echo "View not found: " . htmlspecialchars($view);
      exit;
    }
    require __DIR__ . '/../Views/layout/header.php';
    require $viewFile;
    require __DIR__ . '/../Views/layout/footer.php';
  }
}
