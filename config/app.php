<?php
return [
  'name' => 'JDN PAYROLL',
  'timezone' => 'Asia/Manila',
  'debug' => (bool)($_ENV['APP_DEBUG'] ?? true),
  'url' => $_ENV['APP_URL'] ?? 'http://localhost:8080',
];
