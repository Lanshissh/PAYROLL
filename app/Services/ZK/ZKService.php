<?php
namespace App\Services\ZK;

final class ZKService {

  public static function fetchLogs(string $ip, int $port = 4370): array {
    $base = rtrim($_ENV['ZKBRIDGE_URL'] ?? 'http://127.0.0.1:5055', '/');
    $url  = $base . '/attendance';

    $payload = json_encode([
      'ip'        => $ip,
      'port'      => $port,
      'password'  => (int)($_ENV['ZK_PASSWORD'] ?? 0),
      'timeout'   => (int)($_ENV['ZK_TIMEOUT'] ?? 60),
      'force_udp' => filter_var(($_ENV['ZK_FORCE_UDP'] ?? '1'), FILTER_VALIDATE_BOOLEAN),
    ]);

    // Prefer cURL (most reliable)
    if (function_exists('curl_init')) {
      $ch = curl_init($url);
      curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 90,
      ]);
      $resp = curl_exec($ch);
      $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);

      if ($resp === false || $code < 200 || $code >= 300) return [];
      $data = json_decode($resp, true);
      return self::normalizeLogs($data);
    }

    // Fallback: file_get_contents
    $ctx = stream_context_create([
      'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\n",
        'content' => $payload,
        'timeout' => 90,
      ]
    ]);

    $resp = @file_get_contents($url, false, $ctx);
    if ($resp === false) return [];
    $data = json_decode($resp, true);
    return self::normalizeLogs($data);
  }

  private static function normalizeLogs($data): array {
    if (!is_array($data)) return [];
    $logs = $data['logs'] ?? null;
    if (!is_array($logs)) return [];

    $out = [];
    foreach ($logs as $l) {
      $uid  = isset($l['uid']) ? (string)$l['uid'] : '';
      $time = isset($l['time']) ? (string)$l['time'] : '';
      if ($uid !== '' && $time !== '') {
        $out[] = ['uid' => $uid, 'time' => $time];
      }
    }
    return $out;
  }
}