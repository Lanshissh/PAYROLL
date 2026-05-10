<?php
return [
  'name' => $_ENV['APP_NAME'] ?? 'TIMEKEEPING',
  'timezone' => 'Asia/Manila',
  'debug' => (bool)($_ENV['APP_DEBUG'] ?? true),
  'url' => $_ENV['APP_URL'] ?? 'http://localhost:8080',
];
