<?php

$allowedHostnames = array_values(array_filter(array_map(
  static fn(string $hostname): string => strtolower(trim($hostname)),
  explode(',', (string)($_ENV['RECAPTCHA_ALLOWED_HOSTNAMES'] ?? ''))
), static fn(string $hostname): bool => $hostname !== ''));

return [
  'enabled' => filter_var($_ENV['RECAPTCHA_ENABLED'] ?? '0', FILTER_VALIDATE_BOOLEAN),
  'site_key' => trim((string)($_ENV['RECAPTCHA_SITE_KEY'] ?? '')),
  'secret_key' => trim((string)($_ENV['RECAPTCHA_SECRET_KEY'] ?? '')),
  'minimum_score' => max(0.0, min(1.0, (float)($_ENV['RECAPTCHA_MIN_SCORE'] ?? 0.5))),
  'action' => trim((string)($_ENV['RECAPTCHA_ACTION'] ?? 'login')),
  'allowed_hostnames' => $allowedHostnames,
  'timeout' => max(2, (int)($_ENV['RECAPTCHA_TIMEOUT'] ?? 8)),
];
