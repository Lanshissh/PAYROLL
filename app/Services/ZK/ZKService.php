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
        $logs = [];
        $latestLogTime = null;
        $deviceTime = null;
        $client = self::connectClient($ip, $port);
        $clientMeta = self::describeClient($client);

        try {
            $deviceTime = self::getDeviceTimeForClient($client);
            self::disableClient($client);

            foreach (self::fetchLogsFromClient($client) as $row) {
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
                    'record_uid' => trim((string)($row['record_uid'] ?? $uid)),
                ];
            }
        } finally {
            self::enableClient($client);
            self::disconnectClient($client);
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
            'library_class' => $clientMeta['library_class'],
            'connection_mode' => $clientMeta['connection_mode'],
        ];
    }

    public static function fetchUsers(string $ip, int $port = 4370): array
    {
        $result = self::fetchUsersData($ip, $port);
        return $result['users'];
    }

    public static function fetchUsersData(string $ip, int $port = 4370): array
    {
        $deviceTime = null;
        $client = self::connectClient($ip, $port);
        $clientMeta = self::describeClient($client);

        try {
            $deviceTime = self::getDeviceTimeForClient($client);
            self::disableClient($client);
            $users = self::fetchUsersFromClient($client);
        } finally {
            self::enableClient($client);
            self::disconnectClient($client);
        }

        return [
            'users' => $users,
            'device_time' => $deviceTime,
            'library_class' => $clientMeta['library_class'],
            'connection_mode' => $clientMeta['connection_mode'],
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

    public static function connectClient(string $ip, int $port = 4370): object
    {
        $password = (int)($_ENV['ZK_PASSWORD'] ?? 0);
        if (!function_exists('socket_create')) {
            throw new \RuntimeException('PHP sockets extension is not enabled.');
        }

        $timeout = (int)($_ENV['ZK_TIMEOUT'] ?? 60);
        if ($timeout <= 0) {
            $timeout = 60;
        }

        $udpProbe = null;
        if ($password === 0) {
            $className = self::loadPhpLibraryClass();

            /** @var object $client */
            $client = new $className($ip, $port);

            if (method_exists($client, 'ping')) {
                try {
                    $udpProbe = $client->ping(3);
                } catch (\Throwable $probeError) {
                    $udpProbe = null;
                }
            }

            if (method_exists($client, 'setTimeout')) {
                $client->setTimeout($timeout, 0);
            }

            if ($client->connect($ip, $port)) {
                return $client;
            }
        }

        $tcpClient = new ZKTcpClient($ip, $port, $password);
        $tcpClient->setTimeout($timeout, 0);

        if ($tcpClient->connect($ip, $port)) {
            return $tcpClient;
        }

        $tcpError = trim($tcpClient->getLastErrorMessage());
        if ($tcpError !== '') {
            throw new \RuntimeException($tcpError);
        }

        if ($udpProbe !== null && $udpProbe !== false && $udpProbe !== 'down') {
            throw new \RuntimeException(
                'Device is reachable on TCP port ' . $port . ', but both the UDP handshake and TCP fallback failed. '
                . 'Check the device communication password/key and firmware compatibility.'
            );
        }

        throw new \RuntimeException('Unable to connect to the ZKTeco device via PHP socket library.');
    }

    public static function getDeviceTimeForClient(object $client): ?string
    {
        return self::safeGetDeviceTime($client);
    }

    public static function disableClient(object $client): void
    {
        self::safeDisableDevice($client);
    }

    public static function enableClient(object $client): void
    {
        self::safeEnableDevice($client);
    }

    public static function disconnectClient(object $client): void
    {
        self::safeDisconnect($client);
    }

    public static function fetchLogsFromClient(object $client): array
    {
        $logs = [];
        $rawLogs = $client->getAttendance();
        if (!is_array($rawLogs)) {
            return $logs;
        }

        foreach ($rawLogs as $row) {
            if (!is_array($row)) {
                continue;
            }

            if (array_key_exists('uid', $row) || array_key_exists('time', $row)) {
                $uid = trim((string)($row['uid'] ?? ''));
                $timestamp = trim((string)($row['time'] ?? ''));
                $recordUid = trim((string)($row['record_uid'] ?? $uid));
            } else {
                $recordUid = trim((string)($row[0] ?? ''));
                $userId = trim((string)($row[1] ?? ''));
                $uid = $userId !== '' ? $userId : $recordUid;
                $timestamp = trim((string)($row[3] ?? ''));
            }

            if ($uid === '' || $timestamp === '') {
                continue;
            }

            $logs[] = [
                'uid' => $uid,
                'time' => $timestamp,
                'record_uid' => $recordUid !== '' ? $recordUid : $uid,
            ];
        }

        return $logs;
    }

    public static function fetchUsersFromClient(object $client): array
    {
        $users = [];
        $rawUsers = $client->getUser();
        if (!is_array($rawUsers)) {
            return $users;
        }

        foreach ($rawUsers as $uidKey => $row) {
            if (!is_array($row)) {
                continue;
            }

            $uid = trim((string)$uidKey);
            $userId = trim((string)($row[0] ?? ''));
            $name = trim((string)($row[1] ?? ''));

            if ($uid === '' && $userId === '' && $name === '') {
                continue;
            }

            $users[] = [
                'uid' => $uid,
                'user_id' => $userId,
                'name' => $name,
                'privilege' => (int)($row[2] ?? 0),
                'password' => trim((string)($row[3] ?? '')),
                'card' => 0,
            ];
        }

        return $users;
    }

    public static function fetchUserTemplatesFromClient(object $client, int $uid): array
    {
        if ($uid <= 0) {
            return [];
        }

        $templates = [];
        $rawTemplates = $client->getUserTemplateAll($uid);
        if (!is_array($rawTemplates)) {
            return $templates;
        }

        foreach ($rawTemplates as $row) {
            if (!is_array($row)) {
                continue;
            }

            $data = $row[4] ?? null;
            if (!is_string($data) || $data === '') {
                continue;
            }

            $templates[] = [
                'size' => (int)($row[0] ?? 0),
                'uid' => (int)($row[1] ?? $uid),
                'finger' => (int)($row[2] ?? -1),
                'valid' => (int)($row[3] ?? 0),
                'data' => $data,
            ];
        }

        return $templates;
    }

    public static function writeUserEnrollmentToClient(object $client, array $user, array $templates): void
    {
        $uid = (int)($user['uid'] ?? 0);
        if ($uid <= 0) {
            throw new \RuntimeException('User UID is invalid for device enrollment push.');
        }

        $userId = trim((string)($user['user_id'] ?? ''));
        if ($userId === '') {
            $userId = (string)$uid;
        }

        $name = trim((string)($user['name'] ?? ''));
        if ($name === '') {
            $name = $userId;
        }

        $password = trim((string)($user['password'] ?? ''));
        $privilege = (int)($user['privilege'] ?? 0);

        if (!$client->setUser($uid, $userId, $name, $password, $privilege)) {
            throw new \RuntimeException('Unable to write the user profile to the target device.');
        }

        foreach ($templates as $template) {
            $data = $template['data'] ?? null;
            if (!is_string($data) || $data === '') {
                continue;
            }

            if (!$client->setUserTemplate($data)) {
                $finger = (int)($template['finger'] ?? -1);
                throw new \RuntimeException('Unable to write fingerprint template ' . $finger . ' to the target device.');
            }
        }
    }

    private static function loadPhpLibraryClass(): string
    {
        $libraryPath = dirname(__DIR__, 2) . '/Libraries/zklibrary.php';
        if (!is_file($libraryPath)) {
            throw new \RuntimeException('PHP ZK library not found: ' . $libraryPath);
        }

        $priorErrorLevel = error_reporting();
        require_once $libraryPath;
        error_reporting($priorErrorLevel);

        if (class_exists('ZKLibrary', false)) {
            return 'ZKLibrary';
        }

        if (class_exists(__NAMESPACE__ . '\\ZKLibrary', false)) {
            return __NAMESPACE__ . '\\ZKLibrary';
        }

        throw new \RuntimeException('PHP ZK library loaded, but class ZKLibrary was not found.');
    }

    private static function describeClient(object $client): array
    {
        $className = get_class($client);
        $shortName = str_contains($className, '\\')
            ? (string)substr($className, (int)strrpos($className, '\\') + 1)
            : $className;

        $connectionMode = method_exists($client, 'connectionMode')
            ? (string)$client->connectionMode()
            : 'php-socket-library';

        return [
            'library_class' => $shortName,
            'connection_mode' => $connectionMode,
        ];
    }

    private static function safeGetDeviceTime(object $client): ?string
    {
        try {
            $deviceTime = trim((string)$client->getTime());
            return $deviceTime !== '' ? $deviceTime : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function safeDisableDevice(object $client): void
    {
        try {
            $client->disableDevice();
        } catch (\Throwable $e) {
        }
    }

    private static function safeEnableDevice(object $client): void
    {
        try {
            $client->enableDevice();
        } catch (\Throwable $e) {
        }
    }

    private static function safeDisconnect(object $client): void
    {
        try {
            $client->disconnect();
        } catch (\Throwable $e) {
        }
    }
}
