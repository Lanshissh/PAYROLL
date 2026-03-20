<?php
use App\Core\Auth;

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

function flash_set(string $key, string $message): void {
  $_SESSION['_flash'][$key] = $message;
}

function flash_get(string $key): ?string {
  $msg = $_SESSION['_flash'][$key] ?? null;
  if ($msg !== null) unset($_SESSION['_flash'][$key]);
  return $msg;
}

function current_user(): ?array { return Auth::user(); }

function is_role(string ...$roles): bool { return Auth::hasRole(...$roles); }
