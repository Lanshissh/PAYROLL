<?php
namespace App\Controllers;

use App\Core\View;
use App\Core\Response;

abstract class BaseController {
  protected function view(string $view, array $data=[]): void {
    View::render($view, $data);
  }

  protected function redirect(string $path): void {
    Response::redirect($path);
  }

  protected function releaseSessionLock(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
      session_write_close();
    }
  }
}
