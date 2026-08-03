<?php
namespace App\Services\ZK;

final class ZKSdkUserDisplayService
{
    public static function available(): bool
    {
        return self::windowsHelperAvailable() || function_exists('socket_create');
    }

    public static function setDisplayName(array $device, string $deviceUserId, string $displayName): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        $deviceUserId = trim($deviceUserId);
        $displayName = self::formatDisplayName($displayName);

        if ($ip === '' || $port <= 0 || $port > 65535) {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        if ($deviceUserId === '') {
            throw new \InvalidArgumentException('Device user ID is required.');
        }

        if ($displayName === '') {
            throw new \InvalidArgumentException('Display name is required.');
        }

        if (!self::windowsHelperAvailable()) {
            return self::setDisplayNameWithPhpClient($device, $deviceUserId, $displayName);
        }

        return self::setDisplayNameWithWindowsHelper($device, $deviceUserId, $displayName);
    }

    public static function setDisplayNames(array $device, array $updates): array
    {
        $normalized = [];
        foreach ($updates as $update) {
            if (!is_array($update)) {
                continue;
            }

            $deviceUserId = trim((string)($update['device_user_id'] ?? ''));
            $displayName = self::formatDisplayName((string)($update['display_name'] ?? ''));
            if ($deviceUserId === '' || $displayName === '') {
                continue;
            }

            $normalized[$deviceUserId] = [
                'device_user_id' => $deviceUserId,
                'display_name' => $displayName,
            ];
        }

        if ($normalized === []) {
            return [];
        }

        if (!self::windowsHelperAvailable()) {
            return self::setDisplayNamesWithPhpClient($device, $normalized);
        }

        $results = [];
        foreach ($normalized as $deviceUserId => $update) {
            try {
                $results[$deviceUserId] = [
                    'ok' => true,
                    'result' => self::setDisplayNameWithWindowsHelper(
                        $device,
                        $deviceUserId,
                        (string)$update['display_name']
                    ),
                ];
            } catch (\Throwable $e) {
                $results[$deviceUserId] = [
                    'ok' => false,
                    'error' => self::errorMessage($e),
                ];
            }
        }

        return $results;
    }

    private static function setDisplayNameWithWindowsHelper(
        array $device,
        string $deviceUserId,
        string $displayName
    ): array {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        $helper = __DIR__ . '/zk_user_display_name.ps1';
        $powershell = self::powershellPath();

        $result = self::runHelper($powershell, $helper, [
            $ip,
            (string)$port,
            $deviceUserId,
            $displayName,
        ]);

        return [
            'device_user_id' => $deviceUserId,
            'display_name' => $displayName,
            'original_name' => (string)($result['fields']['original_name'] ?? ''),
            'current_name' => (string)($result['fields']['current_name'] ?? ''),
            'output' => $result['output'],
        ];
    }

    private static function setDisplayNameWithPhpClient(
        array $device,
        string $deviceUserId,
        string $displayName
    ): array {
        $results = self::setDisplayNamesWithPhpClient($device, [
            $deviceUserId => [
                'device_user_id' => $deviceUserId,
                'display_name' => $displayName,
            ],
        ]);
        $item = is_array($results[$deviceUserId] ?? null) ? $results[$deviceUserId] : [];
        if (empty($item['ok']) || !is_array($item['result'] ?? null)) {
            throw new \RuntimeException(
                trim((string)($item['error'] ?? 'Unable to update the biometrics terminal display name.'))
            );
        }

        return $item['result'];
    }

    private static function setDisplayNamesWithPhpClient(array $device, array $updates): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        $client = null;
        $results = [];

        try {
            $client = ZKService::connectClient($ip, $port);
            ZKService::disableClient($client);

            if (!method_exists($client, 'setUser')) {
                throw new \RuntimeException('The ZKTeco connection library cannot update device users.');
            }

            $profilesByUid = [];
            $profilesByUserId = [];
            foreach (ZKService::fetchUsersFromClient($client) as $user) {
                $uid = (int)($user['uid'] ?? 0);
                $userId = trim((string)($user['user_id'] ?? ''));
                if ($uid <= 0) {
                    continue;
                }

                $profilesByUid[$uid] = $user;
                if ($userId !== '') {
                    $profilesByUserId[strtolower($userId)][$uid] = $user;
                }
            }

            if ($profilesByUid === []) {
                throw new \RuntimeException(
                    'The biometrics terminal returned no user profiles for the requested name updates.'
                );
            }

            $refreshed = false;
            foreach ($updates as $deviceUserId => $update) {
                $displayName = self::formatDisplayName((string)($update['display_name'] ?? ''));
                $matches = $profilesByUserId[strtolower($deviceUserId)] ?? [];
                if ($matches === [] && preg_match('/^\d+$/', $deviceUserId) === 1) {
                    $numericUid = (int)$deviceUserId;
                    if (isset($profilesByUid[$numericUid])) {
                        $matches[$numericUid] = $profilesByUid[$numericUid];
                    }
                }

                if ($matches === []) {
                    $results[$deviceUserId] = [
                        'ok' => true,
                        'skipped' => true,
                        'message' => 'Device user ' . $deviceUserId . ' is not enrolled on this terminal.',
                    ];
                    continue;
                }

                if (count($matches) > 1) {
                    $results[$deviceUserId] = [
                        'ok' => false,
                        'error' => 'Device user ' . $deviceUserId . ' matched more than one terminal profile.',
                    ];
                    continue;
                }

                $profile = reset($matches);
                $uid = (int)($profile['uid'] ?? 0);
                $storedUserId = trim((string)($profile['user_id'] ?? ''));
                if ($storedUserId === '') {
                    $storedUserId = $deviceUserId;
                }

                $originalName = self::formatDisplayName((string)($profile['name'] ?? ''));

                try {
                    $written = $client->setUser(
                        $uid,
                        $storedUserId,
                        $displayName,
                        trim((string)($profile['password'] ?? '')),
                        (int)($profile['privilege'] ?? 0)
                    );

                    if (!$written) {
                        throw new \RuntimeException('The biometrics terminal rejected the display-name update.');
                    }

                    $results[$deviceUserId] = [
                        'ok' => true,
                        'result' => [
                            'device_user_id' => $deviceUserId,
                            'display_name' => $displayName,
                            'original_name' => $originalName,
                            'current_name' => $displayName,
                            'output' => 'Updated through the cross-platform PHP ZKTeco client.',
                        ],
                    ];
                    $refreshed = true;
                } catch (\Throwable $e) {
                    $results[$deviceUserId] = [
                        'ok' => false,
                        'error' => self::errorMessage($e),
                    ];
                }
            }

            if ($refreshed && method_exists($client, 'refreshData')) {
                $client->refreshData();
            }
        } catch (\Throwable $e) {
            $error = self::errorMessage($e);
            foreach ($updates as $deviceUserId => $update) {
                if (!isset($results[$deviceUserId])) {
                    $results[$deviceUserId] = [
                        'ok' => false,
                        'error' => $error,
                    ];
                }
            }
        } finally {
            if ($client !== null) {
                ZKService::enableClient($client);
                ZKService::disconnectClient($client);
            }
        }

        return $results;
    }

    private static function windowsHelperAvailable(): bool
    {
        return is_file(__DIR__ . '/zk_user_display_name.ps1')
            && is_file(self::powershellPath());
    }

    private static function runHelper(string $powershell, string $helper, array $args): array
    {
        $command = self::quote($powershell)
            . ' -NoProfile -ExecutionPolicy Bypass -File '
            . self::quote($helper);

        foreach ($args as $arg) {
            $command .= ' ' . self::quote((string)$arg);
        }

        $descriptors = [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = @proc_open($command, $descriptors, $pipes, dirname($helper));
        if (!is_resource($process)) {
            throw new \RuntimeException('Unable to start the ZKTeco SDK user display helper.');
        }

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        $output = trim(trim((string)$stdout) . "\n" . trim((string)$stderr));
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $output) ?: [])));
        $lastLine = $lines !== [] ? $lines[count($lines) - 1] : '';
        $protocolLine = '';
        for ($i = count($lines) - 1; $i >= 0; $i--) {
            if (str_starts_with($lines[$i], 'OK|') || str_starts_with($lines[$i], 'ERR|')) {
                $protocolLine = $lines[$i];
                break;
            }
        }

        if ($exitCode !== 0 || !str_starts_with($protocolLine, 'OK|')) {
            $message = $protocolLine !== '' ? $protocolLine : ($lastLine !== '' ? $lastLine : 'ZKTeco SDK user display helper failed.');
            throw new \RuntimeException($message);
        }

        return [
            'output' => $output,
            'fields' => self::parseFields($protocolLine),
        ];
    }

    private static function powershellPath(): string
    {
        $powershell = trim((string)($_ENV['ZK_SDK_POWERSHELL'] ?? ''));
        return $powershell !== ''
            ? $powershell
            : 'C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe';
    }

    private static function parseFields(string $line): array
    {
        $fields = [];
        foreach (explode('|', $line) as $part) {
            $pos = strpos($part, '=');
            if ($pos === false) {
                continue;
            }

            $fields[substr($part, 0, $pos)] = substr($part, $pos + 1);
        }

        return $fields;
    }

    private static function quote(string $value): string
    {
        return '"' . str_replace('"', '\"', $value) . '"';
    }

    private static function formatDisplayName(string $displayName): string
    {
        $displayName = trim($displayName);
        $displayName = preg_replace('/[^\x20-\x7E]/', '', $displayName) ?? '';
        $displayName = str_replace(['"', '%', '!', '^'], '', $displayName);
        $displayName = preg_replace('/\s+/', ' ', $displayName) ?? '';

        return substr($displayName, 0, 24);
    }

    private static function errorMessage(\Throwable $e): string
    {
        return $e->getMessage() !== '' ? $e->getMessage() : get_class($e);
    }
}
