<?php
namespace App\Services\ZK;

final class ZKService
{
    public static function fetchLogs(string $ip, int $port = 4370): array
    {
        $result = self::fetchSyncData($ip, $port);
        return $result['logs'];
    }

    public static function fetchSyncData(string $ip, int $port = 4370, ?int $timeoutOverride = null): array
    {
        $logs = [];
        $latestLogTime = null;
        $deviceTime = null;
        $client = self::connectClient($ip, $port, $timeoutOverride);
        $clientMeta = self::describeClient($client);

        try {
            // Attendance must be the first command on the fresh session. Some
            // K40 TCP firmwares accept user/admin writes but do not answer the
            // clock command; issuing getTime() first then poisons the socket
            // and makes a working attendance download appear empty.
            $deviceLogs = self::fetchLogsFromClient($client);
            $deviceTime = self::getDeviceTimeForClient($client);
            if ($deviceTime === null && $deviceLogs === [] && method_exists($client, 'getLastErrorMessage')) {
                $clientError = trim((string)$client->getLastErrorMessage());
                if ($clientError !== '') {
                    throw new \RuntimeException(
                        'Connected to the ZKTeco device, but it did not respond to attendance commands. '
                        . 'Check UDP/TCP port 4370 through the VPN/firewall or restart the terminal. '
                        . 'Device response: ' . $clientError
                    );
                }
            }

            foreach ($deviceLogs as $row) {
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
                    'user_id' => trim((string)($row['user_id'] ?? '')),
                    'time' => $timestamp,
                    'record_uid' => trim((string)($row['record_uid'] ?? $uid)),
                ];
            }
        } finally {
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

    public static function connectClient(string $ip, int $port = 4370, ?int $timeoutOverride = null): object
    {
        if (!function_exists('socket_create')) {
            throw new \RuntimeException('PHP sockets extension is not enabled.');
        }

        $timeout = $timeoutOverride ?? (int)($_ENV['ZK_TIMEOUT'] ?? 8);
        if ($timeout <= 0) {
            $timeout = 8;
        }
        $timeout = min($timeout, 20);

        $candidates = self::wanFailoverCandidates($ip);
        $errors = [];
        foreach ($candidates as $candidateIp) {
            try {
                return self::connectClientEndpoint($candidateIp, $port, $timeout);
            } catch (\Throwable $error) {
                $errors[] = $candidateIp . ': ' . trim($error->getMessage());
            }
        }

        if (count($candidates) > 1) {
            throw new \RuntimeException(
                'Unable to connect to the ZKTeco device through any configured WAN endpoint. '
                . implode(' | ', $errors)
            );
        }

        throw new \RuntimeException($errors[0] ?? 'Unable to connect to the ZKTeco device.');
    }

    private static function connectClientEndpoint(string $ip, int $port, int $timeout): object
    {
        $password = (int)($_ENV['ZK_PASSWORD'] ?? 0);

        $probeTimeout = min($timeout, 5);
        $probe = @fsockopen($ip, $port, $errno, $errstr, $probeTimeout);
        if (!$probe) {
            $message = trim((string)$errstr);
            throw new \RuntimeException(
                'Unable to reach the ZKTeco device on TCP port ' . $port . '. '
                . 'Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules.'
                . ($message !== '' ? ' Socket error: ' . $message : '')
            );
        }
        fclose($probe);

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

    private static function wanFailoverCandidates(string $requestedIp): array
    {
        $requestedIp = trim($requestedIp);
        $configured = self::configuredWanFailoverIps();
        if (count($configured) < 2 || !in_array($requestedIp, $configured, true)) {
            return [$requestedIp];
        }

        return array_merge(
            [$requestedIp],
            array_values(array_filter(
                $configured,
                static fn(string $candidate): bool => $candidate !== $requestedIp
            ))
        );
    }

    public static function configuredWanFailoverIps(): array
    {
        $configured = preg_split('/[\s,;]+/', trim((string)($_ENV['ZK_WAN_FAILOVER_IPS'] ?? '')));
        if (!is_array($configured)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('trim', $configured),
            static fn(string $candidate): bool => filter_var($candidate, FILTER_VALIDATE_IP) !== false
        )));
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
                $recordUid = trim((string)($row['record_uid'] ?? $row['uid'] ?? ''));
                $userId = trim((string)($row['user_id'] ?? $row['id'] ?? ''));
                $uid = $userId !== '' ? $userId : $recordUid;
                $timestamp = trim((string)($row['time'] ?? ''));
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
                'user_id' => $userId ?? '',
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

        if (method_exists($client, 'setUserEnrollmentBuffered')) {
            $bufferedUser = $user;
            $bufferedUser['uid'] = $uid;
            $bufferedUser['user_id'] = $userId;
            $bufferedUser['name'] = $name;
            $bufferedUser['password'] = $password;
            $bufferedUser['privilege'] = $privilege;

            if (!$client->setUserEnrollmentBuffered($bufferedUser, $templates)) {
                $detail = method_exists($client, 'getLastErrorMessage')
                    ? trim((string)$client->getLastErrorMessage())
                    : '';
                throw new \RuntimeException(
                    'Unable to write the buffered fingerprint enrollment to the target device.'
                    . ($detail !== '' ? ' ' . $detail : '')
                );
            }
            return;
        }

        if (!$client->setUser($uid, $userId, $name, $password, $privilege)) {
            throw new \RuntimeException('Unable to write the user profile to the target device.');
        }

        foreach ($templates as $template) {
            $data = $template['data'] ?? null;
            if (!is_string($data) || $data === '') {
                continue;
            }

            // Template packets contain the source terminal's internal UID in
            // bytes 3-4. A collision-safe target may use a different internal
            // UID, so rebind the packet without changing fingerprint payload.
            if (strlen($data) >= 6) {
                $data = substr($data, 0, 2)
                    . chr($uid % 256)
                    . chr(($uid >> 8) & 0xff)
                    . substr($data, 4);
            }

            if (!$client->setUserTemplate($data)) {
                $finger = (int)($template['finger'] ?? -1);
                throw new \RuntimeException('Unable to write fingerprint template ' . $finger . ' to the target device.');
            }
        }
    }

    public static function resolveFingerprintEnrollmentUid(array $device, array $employee): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        if ($ip === '' || $port <= 0) {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        $employeeNo = trim((string)($employee['employee_no'] ?? ''));
        $currentUid = trim((string)($employee['biometrics_uid'] ?? ''));
        $client = self::connectClient($ip, $port);
        $clientMeta = self::describeClient($client);

        try {
            self::disableClient($client);
            $users = self::fetchUsersFromClient($client);
        } finally {
            self::enableClient($client);
            self::disconnectClient($client);
        }

        $usedUids = [];
        foreach ($users as $user) {
            $deviceUid = (int)($user['uid'] ?? 0);
            if ($deviceUid > 0) {
                $usedUids[$deviceUid] = true;
            }

            $deviceUserId = trim((string)($user['user_id'] ?? ''));
            if ($employeeNo !== '' && strcasecmp($deviceUserId, $employeeNo) === 0 && $deviceUid > 0) {
                return [
                    'uid' => $deviceUid,
                    'source' => 'device_user_id',
                    'device_user_id' => (string)$deviceUid,
                    'library_class' => $clientMeta['library_class'] ?? '',
                    'connection_mode' => $clientMeta['connection_mode'] ?? '',
                ];
            }
        }

        if (ctype_digit($currentUid)) {
            $uid = (int)$currentUid;
            if ($uid > 0 && $uid <= 65535 && isset($usedUids[$uid])) {
                return [
                    'uid' => $uid,
                    'source' => 'existing_device_uid',
                    'device_user_id' => (string)$uid,
                    'library_class' => $clientMeta['library_class'] ?? '',
                    'connection_mode' => $clientMeta['connection_mode'] ?? '',
                ];
            }
        }

        for ($uid = 1; $uid <= 65535; $uid++) {
            if (!isset($usedUids[$uid])) {
                return [
                    'uid' => $uid,
                    'source' => 'lowest_free_uid',
                    'device_user_id' => (string)$uid,
                    'library_class' => $clientMeta['library_class'] ?? '',
                    'connection_mode' => $clientMeta['connection_mode'] ?? '',
                ];
            }
        }

        throw new \RuntimeException('No available numeric internal UID was found on the device.');
    }

    public static function updateEmployeeDisplayName(array $device, array $employee): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        if ($ip === '' || $port <= 0) {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        $employeeUid = trim((string)($employee['biometrics_uid'] ?? ''));
        $employeeNo = trim((string)($employee['employee_no'] ?? ''));
        $firstName = trim((string)($employee['first_name'] ?? ''));
        $lastName = trim((string)($employee['last_name'] ?? ''));
        $displayName = substr(trim($firstName . ' ' . $lastName), 0, 28);
        if ($displayName === '') {
            throw new \RuntimeException('The employee record has no name to send to the biometrics device.');
        }

        $client = self::connectClient($ip, $port);
        $clientMeta = self::describeClient($client);

        try {
            self::disableClient($client);
            $users = self::fetchUsersFromClient($client);
            $matchesByUserId = [];
            $matchesByInternalUid = [];
            $matchesByEmployeeNo = [];

            foreach ($users as $user) {
                $deviceUid = (int)($user['uid'] ?? 0);
                $deviceUserId = trim((string)($user['user_id'] ?? ''));
                if ($deviceUid <= 0) {
                    continue;
                }

                if ($employeeUid !== '' && $deviceUserId !== '' && strcasecmp($deviceUserId, $employeeUid) === 0) {
                    $matchesByUserId[$deviceUid] = $user;
                }

                if (ctype_digit($employeeUid) && $deviceUid === (int)$employeeUid) {
                    $matchesByInternalUid[$deviceUid] = $user;
                }

                if ($employeeNo !== '' && $deviceUserId !== '' && strcasecmp($deviceUserId, $employeeNo) === 0) {
                    $matchesByEmployeeNo[$deviceUid] = $user;
                }
            }

            $matches = $matchesByUserId !== []
                ? $matchesByUserId
                : ($matchesByInternalUid !== [] ? $matchesByInternalUid : $matchesByEmployeeNo);

            if ($matches === []) {
                throw new \RuntimeException('The employee is not enrolled on this device. Import users first so the biometrics ID can be matched.');
            }

            if (count($matches) !== 1) {
                throw new \RuntimeException('More than one device profile matched this employee. The name was not changed.');
            }

            $existing = reset($matches);
            $deviceUid = (int)($existing['uid'] ?? 0);
            $deviceUserId = trim((string)($existing['user_id'] ?? ''));
            if ($deviceUid <= 0 || $deviceUserId === '') {
                throw new \RuntimeException('The matched device profile has an invalid UID or User ID. The name was not changed.');
            }

            if (!method_exists($client, 'setUser')) {
                throw new \RuntimeException('This biometrics connection does not support name-only profile updates.');
            }

            $previousName = trim((string)($existing['name'] ?? ''));
            $written = (bool)$client->setUser(
                $deviceUid,
                $deviceUserId,
                $displayName,
                trim((string)($existing['password'] ?? '')),
                (int)($existing['privilege'] ?? 0)
            );
            if (!$written) {
                throw new \RuntimeException('The biometrics device rejected the name-only update.');
            }

            if (method_exists($client, 'refreshData')) {
                $client->refreshData();
            }

            $deviceTime = self::getDeviceTimeForClient($client);
        } finally {
            self::enableClient($client);
            self::disconnectClient($client);
        }

        return [
            'uid' => $deviceUid,
            'user_id' => $deviceUserId,
            'previous_name' => $previousName,
            'display_name' => $displayName,
            'device_time' => $deviceTime ?? null,
            'library_class' => $clientMeta['library_class'] ?? '',
            'connection_mode' => $clientMeta['connection_mode'] ?? '',
        ];
    }

    public static function startFingerprintEnrollment(array $device, array $employee, int $uid, int $finger): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        if ($ip === '' || $port <= 0) {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        if ($uid <= 0 || $uid > 65535) {
            throw new \InvalidArgumentException('Device UID must be between 1 and 65535.');
        }

        if ($finger < 0 || $finger > 9) {
            throw new \InvalidArgumentException('Finger slot must be between 0 and 9.');
        }

        $client = self::connectClient($ip, $port);
        $clientMeta = self::describeClient($client);

        try {
            if (!method_exists($client, 'startEnroll')) {
                throw new \RuntimeException('This ZKTeco connection library does not support remote enrollment start.');
            }

            $deviceTime = self::getDeviceTimeForClient($client);
            $employeeNo = trim((string)($employee['employee_no'] ?? ''));
            $firstName = trim((string)($employee['first_name'] ?? ''));
            $lastName = trim((string)($employee['last_name'] ?? ''));
            $name = trim($firstName . ' ' . $lastName);
            $deviceUserId = (string)$uid;
            $deviceUserAlreadyExists = false;

            if ($name === '') {
                $name = $employeeNo !== '' ? $employeeNo : $deviceUserId;
            }

            if (method_exists($client, 'getUser')) {
                try {
                    self::disableClient($client);
                    $existingUsers = self::fetchUsersFromClient($client);
                    foreach ($existingUsers as $existingUser) {
                        $existingUid = (int)($existingUser['uid'] ?? 0);
                        $existingUserId = trim((string)($existingUser['user_id'] ?? ''));
                        if ($existingUid === $uid || $existingUserId === $deviceUserId || ($employeeNo !== '' && strcasecmp($existingUserId, $employeeNo) === 0)) {
                            $deviceUserAlreadyExists = true;
                            break;
                        }
                    }
                } catch (\Throwable $ignored) {
                    $deviceUserAlreadyExists = false;
                } finally {
                    self::enableClient($client);
                }
            } else {
                self::enableClient($client);
            }

            $profileWritten = false;
            $profileDeferred = false;
            if ($deviceUserAlreadyExists && method_exists($client, 'setUser')) {
                try {
                    $profileWritten = (bool)$client->setUser($uid, $deviceUserId, $name, '', 0);
                    if ($profileWritten && method_exists($client, 'refreshData')) {
                        $client->refreshData();
                    }
                } catch (\Throwable $ignored) {
                    $profileWritten = false;
                }
            } elseif (!$deviceUserAlreadyExists) {
                $profileDeferred = true;
            }

            if (method_exists($client, 'cancelCapture')) {
                try {
                    $client->cancelCapture();
                } catch (\Throwable $ignored) {
                }
            }

            $enrollmentMode = 'start_enroll';
            if (method_exists($client, 'startEnrollEx')) {
                $started = (bool)$client->startEnrollEx($deviceUserId, $finger, 1);
                if ($started && method_exists($client, 'startIdentify')) {
                    try {
                        $client->startIdentify();
                    } catch (\Throwable $ignored) {
                    }
                }
                $enrollmentMode = 'start_enroll_ex';
            } else {
                $started = $client->startEnroll($uid, $finger);
            }

            if (!$started) {
                throw new \RuntimeException('The device rejected the remote enrollment command.');
            }
        } finally {
            self::disconnectClient($client);
        }

        return [
            'uid' => $uid,
            'finger' => $finger,
            'profile_written' => $profileWritten ?? false,
            'profile_deferred' => $profileDeferred ?? false,
            'device_user_exists' => $deviceUserAlreadyExists ?? false,
            'enrollment_mode' => $enrollmentMode ?? 'start_enroll',
            'device_time' => $deviceTime ?? null,
            'library_class' => $clientMeta['library_class'] ?? '',
            'connection_mode' => $clientMeta['connection_mode'] ?? '',
        ];
    }

    public static function finalizeFingerprintEnrollmentProfile(array $device, array $employee, int $uid): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        if ($ip === '' || $port <= 0) {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        if ($uid <= 0 || $uid > 65535) {
            throw new \InvalidArgumentException('Device UID must be between 1 and 65535.');
        }

        $employeeNo = trim((string)($employee['employee_no'] ?? ''));
        $firstName = trim((string)($employee['first_name'] ?? ''));
        $lastName = trim((string)($employee['last_name'] ?? ''));
        $name = trim($firstName . ' ' . $lastName);
        $deviceUserId = (string)$uid;
        if ($name === '') {
            $name = $employeeNo !== '' ? $employeeNo : $deviceUserId;
        }

        $client = self::connectClient($ip, $port);
        $clientMeta = self::describeClient($client);

        try {
            if (!method_exists($client, 'setUser')) {
                throw new \RuntimeException('This ZKTeco connection library does not support writing device users.');
            }

            $writeUid = $uid;
            if (method_exists($client, 'getUser')) {
                try {
                    self::disableClient($client);
                    foreach (self::fetchUsersFromClient($client) as $existingUser) {
                        $existingUid = (int)($existingUser['uid'] ?? 0);
                        $existingUserId = trim((string)($existingUser['user_id'] ?? ''));
                        if ($existingUid > 0 && ($existingUserId === $deviceUserId || ($employeeNo !== '' && strcasecmp($existingUserId, $employeeNo) === 0))) {
                            $writeUid = $existingUid;
                            break;
                        }
                    }
                } finally {
                    self::enableClient($client);
                }
            }

            $written = (bool)$client->setUser($writeUid, $deviceUserId, $name, '', 0);
            if (!$written) {
                throw new \RuntimeException('The device rejected the enrollment profile update.');
            }

            $refreshed = false;
            if (method_exists($client, 'refreshData')) {
                $refreshed = (bool)$client->refreshData();
            }

            $deviceTime = self::getDeviceTimeForClient($client);
        } finally {
            self::disconnectClient($client);
        }

        return [
            'uid' => $writeUid ?? $uid,
            'user_id' => $deviceUserId,
            'name' => $name,
            'refreshed' => $refreshed ?? false,
            'device_time' => $deviceTime ?? null,
            'library_class' => $clientMeta['library_class'] ?? '',
            'connection_mode' => $clientMeta['connection_mode'] ?? '',
        ];
    }

    public static function writeLcdMessage(array $device, array $lines): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        if ($ip === '' || $port <= 0) {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        $client = self::connectClient($ip, $port);
        $clientMeta = self::describeClient($client);
        $written = 0;

        try {
            if (!method_exists($client, 'writeLCD')) {
                throw new \RuntimeException('This ZKTeco connection library does not support writing LCD messages.');
            }

            if (method_exists($client, 'clearLCD')) {
                try {
                    $client->clearLCD();
                } catch (\Throwable $ignored) {
                }
            }

            foreach (array_values($lines) as $rank => $line) {
                $text = self::formatLcdLine((string)$line);
                if ($text === '') {
                    continue;
                }

                $result = $client->writeLCD($rank, $text);
                if ($result === false) {
                    throw new \RuntimeException('The device rejected the LCD message command.');
                }

                $written++;
            }
        } finally {
            self::disconnectClient($client);
        }

        return [
            'lines_written' => $written,
            'library_class' => $clientMeta['library_class'] ?? '',
            'connection_mode' => $clientMeta['connection_mode'] ?? '',
        ];
    }

    public static function clearDeviceAdmin(array $device): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        if ($ip === '' || $port <= 0) {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        $client = self::connectClient($ip, $port);
        $clientMeta = self::describeClient($client);

        try {
            if (!method_exists($client, 'clearAdmin')) {
                throw new \RuntimeException('This ZKTeco connection library does not support clearing device administrators.');
            }

            $deviceTime = self::getDeviceTimeForClient($client);
            $cleared = $client->clearAdmin();
            if (!$cleared) {
                throw new \RuntimeException('The device rejected the clear administrator command.');
            }
        } finally {
            self::disconnectClient($client);
        }

        return [
            'device_time' => $deviceTime ?? null,
            'library_class' => $clientMeta['library_class'] ?? '',
            'connection_mode' => $clientMeta['connection_mode'] ?? '',
        ];
    }

    private static function formatLcdLine(string $line): string
    {
        $line = preg_replace('/\s+/', ' ', trim($line)) ?? '';
        if ($line === '') {
            return '';
        }

        return substr($line, 0, 32);
    }

    public static function lockDeviceAdmin(array $device, string $adminUserId = 'ADM-001', string $password = ''): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        if ($ip === '' || $port <= 0) {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        $adminUserId = trim($adminUserId);
        if ($adminUserId === '') {
            $adminUserId = 'ADM-001';
        }

        if (strlen($adminUserId) > 8) {
            throw new \InvalidArgumentException('K40 admin user ID must be 8 characters or fewer.');
        }

        $password = trim($password);
        if (strlen($password) > 8) {
            throw new \InvalidArgumentException('K40 admin password must be 8 characters or fewer.');
        }

        $client = self::connectClient($ip, $port);
        $clientMeta = self::describeClient($client);

        try {
            if (!method_exists($client, 'setUser')) {
                throw new \RuntimeException('This ZKTeco connection library does not support writing device users.');
            }

            $deviceTime = self::getDeviceTimeForClient($client);
            $users = self::fetchUsersFromClient($client);
            $uid = self::resolveAdminUid($users, $adminUserId);
            $written = $client->setUser($uid, $adminUserId, $adminUserId, $password, 14);
            if (!$written) {
                throw new \RuntimeException('The device rejected the administrator user write command.');
            }
        } finally {
            self::disconnectClient($client);
        }

        return [
            'uid' => $uid ?? 0,
            'user_id' => $adminUserId,
            'device_time' => $deviceTime ?? null,
            'library_class' => $clientMeta['library_class'] ?? '',
            'connection_mode' => $clientMeta['connection_mode'] ?? '',
        ];
    }

    private static function resolveAdminUid(array $users, string $adminUserId): int
    {
        $usedUids = [];

        foreach ($users as $user) {
            $uid = (int)($user['uid'] ?? 0);
            if ($uid > 0) {
                $usedUids[$uid] = true;
            }

            if (strcasecmp(trim((string)($user['user_id'] ?? '')), $adminUserId) === 0 && $uid > 0) {
                return $uid;
            }
        }

        for ($uid = 65000; $uid >= 64000; $uid--) {
            if (!isset($usedUids[$uid])) {
                return $uid;
            }
        }

        throw new \RuntimeException('No available high-range UID was found for the administrator user.');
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
