<?php

$notifyTypes = array_values(array_filter(array_map(
  static fn(string $type): string => trim($type),
  explode(',', (string)($_ENV['MAIL_NOTIFY_TYPES'] ?? ''))
), static fn(string $type): bool => $type !== ''));

return [
  'enabled' => filter_var($_ENV['MAIL_ENABLED'] ?? '0', FILTER_VALIDATE_BOOLEAN),
  'transport' => strtolower(trim((string)($_ENV['MAIL_TRANSPORT'] ?? 'mail'))),
  'from_address' => trim((string)($_ENV['MAIL_FROM_ADDRESS'] ?? 'no-reply@timekeeping.local')),
  'from_name' => trim((string)($_ENV['MAIL_FROM_NAME'] ?? ($_ENV['APP_NAME'] ?? 'TIMEKEEPING'))),
  'reply_to' => trim((string)($_ENV['MAIL_REPLY_TO'] ?? '')),
  'host' => trim((string)($_ENV['MAIL_HOST'] ?? '')),
  'port' => (int)($_ENV['MAIL_PORT'] ?? 587),
  'username' => trim((string)($_ENV['MAIL_USERNAME'] ?? '')),
  'password' => (string)($_ENV['MAIL_PASSWORD'] ?? ''),
  'encryption' => strtolower(trim((string)($_ENV['MAIL_ENCRYPTION'] ?? 'tls'))),
  'timeout' => max(1, (int)($_ENV['MAIL_TIMEOUT'] ?? 15)),
  'graph_tenant_id' => trim((string)($_ENV['MAIL_GRAPH_TENANT_ID'] ?? '')),
  'graph_client_id' => trim((string)($_ENV['MAIL_GRAPH_CLIENT_ID'] ?? '')),
  'graph_client_secret' => (string)($_ENV['MAIL_GRAPH_CLIENT_SECRET'] ?? ''),
  'graph_sender' => trim((string)($_ENV['MAIL_GRAPH_SENDER'] ?? ($_ENV['MAIL_FROM_ADDRESS'] ?? ''))),
  'graph_save_to_sent' => filter_var($_ENV['MAIL_GRAPH_SAVE_TO_SENT'] ?? '1', FILTER_VALIDATE_BOOLEAN),
  'notify_types' => $notifyTypes,
  'log_path' => dirname(__DIR__) . '/app/storage/mail.log',
];
