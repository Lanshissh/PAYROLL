<?php
namespace App\Services\ZK;

final class ZKSdkUserAccessService
{
    public static function templateActionsAvailable(): bool
    {
        return is_file(__DIR__ . '/zk_user_template_access.ps1')
            && is_file(self::powershellPath());
    }

    public static function blockTemplates(array $device, string $deviceUserId, string $backupPath): array
    {
        return self::runTemplateAction($device, $deviceUserId, 'block', $backupPath);
    }

    public static function restoreTemplates(array $device, string $deviceUserId, string $backupPath): array
    {
        return self::runTemplateAction($device, $deviceUserId, 'restore', $backupPath);
    }

    public static function setEnabled(array $device, string $deviceUserId, bool $enabled): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        $deviceUserId = trim($deviceUserId);

        if ($ip === '' || $port <= 0 || $port > 65535) {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        if ($deviceUserId === '') {
            throw new \InvalidArgumentException('Device user ID is required.');
        }

        $helper = __DIR__ . '/zk_user_access.ps1';
        if (!is_file($helper)) {
            throw new \RuntimeException('ZKTeco SDK user access helper was not found: ' . $helper);
        }

        $powershell = self::powershellPath();

        if (!is_file($powershell)) {
            throw new \RuntimeException('32-bit Windows PowerShell was not found: ' . $powershell);
        }

        $result = self::runHelper($powershell, $helper, [
            $ip,
            (string)$port,
            $deviceUserId,
            $enabled ? '1' : '0',
        ]);

        return [
            'device_user_id' => $deviceUserId,
            'enabled' => $enabled,
            'original_enabled' => self::parseBool((string)($result['fields']['original_enabled'] ?? '1')),
            'current_enabled' => self::parseBool((string)($result['fields']['current_enabled'] ?? ($enabled ? '1' : '0'))),
            'name' => (string)($result['fields']['name'] ?? ''),
            'output' => $result['output'],
        ];
    }

    private static function runTemplateAction(array $device, string $deviceUserId, string $action, string $backupPath): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        $deviceUserId = trim($deviceUserId);
        $action = strtolower(trim($action));
        $backupPath = trim($backupPath);

        if ($ip === '' || $port <= 0 || $port > 65535) {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        if ($deviceUserId === '') {
            throw new \InvalidArgumentException('Device user ID is required.');
        }

        if (!in_array($action, ['block', 'restore'], true)) {
            throw new \InvalidArgumentException('Unsupported user access action.');
        }

        if ($backupPath === '') {
            throw new \InvalidArgumentException('Template backup path is required.');
        }

        $helper = __DIR__ . '/zk_user_template_access.ps1';
        if (!is_file($helper)) {
            throw new \RuntimeException('ZKTeco SDK user template helper was not found: ' . $helper);
        }

        $powershell = self::powershellPath();

        if (!is_file($powershell)) {
            throw new \RuntimeException('32-bit Windows PowerShell was not found: ' . $powershell);
        }

        $result = self::runHelper($powershell, $helper, [
            $ip,
            (string)$port,
            $deviceUserId,
            $action,
            $backupPath,
        ]);

        return [
            'device_user_id' => $deviceUserId,
            'action' => $action,
            'backup_path' => $backupPath,
            'templates' => (int)($result['fields']['templates'] ?? 0),
            'deleted' => (int)($result['fields']['deleted'] ?? 0),
            'restored' => (int)($result['fields']['restored'] ?? 0),
            'profile_ok' => self::parseBool((string)($result['fields']['profile_ok'] ?? '0')),
            'enabled' => self::parseBool((string)($result['fields']['enabled'] ?? '1')),
            'name' => (string)($result['fields']['name'] ?? ''),
            'output' => $result['output'],
        ];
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
            throw new \RuntimeException('Unable to start the ZKTeco SDK user access helper.');
        }

        // Prevent PHP's max_execution_time from killing us during device I/O.
        $prevTimeLimit = (int)ini_get('max_execution_time');
        set_time_limit(300);

        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout   = '';
        $stderr   = '';
        $timeout  = 90; // seconds to wait for the PowerShell helper
        $deadline = microtime(true) + $timeout;

        while (true) {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                proc_terminate($process);
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($process);
                set_time_limit($prevTimeLimit);
                throw new \RuntimeException(
                    'ZKTeco SDK helper timed out after ' . $timeout . ' seconds. Device may be unreachable.'
                );
            }

            $read    = [$pipes[1], $pipes[2]];
            $write   = null;
            $except  = null;
            $tvSec   = (int)min($remaining, 5);
            $tvUsec  = 0;

            $changed = @stream_select($read, $write, $except, $tvSec, $tvUsec);
            if ($changed === false) {
                break;
            }

            foreach ($read as $pipe) {
                $data = fread($pipe, 8192);
                if ($data !== false && $data !== '') {
                    if ($pipe === $pipes[1]) {
                        $stdout .= $data;
                    } else {
                        $stderr .= $data;
                    }
                }
            }

            $status = proc_get_status($process);
            if (!$status['running']) {
                // Drain any remaining buffered output.
                $stdout .= (string)stream_get_contents($pipes[1]);
                $stderr .= (string)stream_get_contents($pipes[2]);
                break;
            }
        }

        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        set_time_limit($prevTimeLimit);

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
            $message = $protocolLine !== '' ? $protocolLine : ($lastLine !== '' ? $lastLine : 'ZKTeco SDK user access helper failed.');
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

    private static function parseBool(string $value): bool
    {
        return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on', 'enabled'], true);
    }

    private static function quote(string $value): string
    {
        return '"' . str_replace('"', '\"', $value) . '"';
    }
}
