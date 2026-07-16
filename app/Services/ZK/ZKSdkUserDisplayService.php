<?php
namespace App\Services\ZK;

final class ZKSdkUserDisplayService
{
    public static function available(): bool
    {
        return is_file(__DIR__ . '/zk_user_display_name.ps1')
            && is_file(self::powershellPath());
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

        $helper = __DIR__ . '/zk_user_display_name.ps1';
        if (!is_file($helper)) {
            throw new \RuntimeException('ZKTeco SDK user display helper was not found: ' . $helper);
        }

        $powershell = self::powershellPath();

        if (!is_file($powershell)) {
            throw new \RuntimeException('32-bit Windows PowerShell was not found: ' . $powershell);
        }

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
}
