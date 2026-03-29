<?php
namespace App\Services\ZK;

final class ZKService
{
    public static function fetchLogs(string $ip, int $port = 4370): array
    {
        $result = self::fetchSyncData($ip, $port);
        return $result['logs'];
    }

    public static function fetchSyncData(string $ip, int $port = 4370): array
    {
        $pythonBin = (string)($_ENV['PYTHON_BIN'] ?? 'python');
        $password = (int)($_ENV['ZK_PASSWORD'] ?? 0);
        $timeout = (int)($_ENV['ZK_TIMEOUT'] ?? 60);
        if ($timeout <= 0) {
            $timeout = 60;
        }

        $scriptPath = dirname(__DIR__, 2) . '/storage/zk_py_sync.py';
        if (!is_file($scriptPath)) {
            throw new \RuntimeException('Python sync script not found: ' . $scriptPath);
        }

        $command = escapeshellarg($pythonBin) . ' '
            . escapeshellarg($scriptPath) . ' '
            . escapeshellarg($ip) . ' '
            . escapeshellarg((string)$port) . ' '
            . escapeshellarg((string)$password) . ' '
            . escapeshellarg((string)$timeout);

        $output = [];
        $exitCode = 0;
        @exec($command . ' 2>&1', $output, $exitCode);

        $raw = trim(implode("\n", $output));
        if ($raw === '') {
            throw new \RuntimeException('Python SDK returned no output.');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Invalid JSON from Python SDK: ' . $raw);
        }

        if (!empty($decoded['error'])) {
            throw new \RuntimeException((string)$decoded['error']);
        }

        $logs = [];
        $latestLogTime = null;

        foreach (($decoded['logs'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }

            $uid = trim((string)($row['uid'] ?? ''));
            $timestamp = trim((string)($row['time'] ?? ''));

            if ($uid === '' || $timestamp === '') {
                continue;
            }

            if ($latestLogTime === null || strtotime($timestamp) > strtotime($latestLogTime)) {
                $latestLogTime = $timestamp;
            }

            $logs[] = [
                'uid' => $uid,
                'time' => $timestamp,
            ];
        }

        $deviceTime = isset($decoded['device_time']) ? trim((string)$decoded['device_time']) : null;
        if ($deviceTime === '') {
            $deviceTime = null;
        }

        $clockDriftMinutes = null;
        if ($deviceTime !== null) {
            $deviceTs = strtotime($deviceTime);
            if ($deviceTs !== false) {
                $clockDriftMinutes = (int) floor((time() - $deviceTs) / 60);
            }
        }

        return [
            'logs' => $logs,
            'device_time' => $deviceTime,
            'clock_drift_minutes' => $clockDriftMinutes,
            'latest_log_time' => $latestLogTime,
            'library_class' => 'pyzk',
            'connection_mode' => 'python-sdk-on-demand',
        ];
    }

    public static function getDeviceTime(string $ip, int $port = 4370): ?string
    {
        $result = self::fetchSyncData($ip, $port);
        return $result['device_time'];
    }

    public static function getDeviceClockDriftMinutes(string $ip, int $port = 4370): ?int
    {
        $result = self::fetchSyncData($ip, $port);
        return $result['clock_drift_minutes'];
    }
}