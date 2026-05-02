<?php
namespace App\Services\ZK;

final class ZKSdkSmsService
{
    private const PERSONAL_SMS_TAG = 254;

    public static function writePersonalSms(array $device, string $deviceUserId, string $content, array $options = []): array
    {
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        $deviceUserId = trim($deviceUserId);
        $content = self::formatContent($content);

        if ($ip === '' || $port <= 0 || $port > 65535) {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        if ($deviceUserId === '') {
            throw new \InvalidArgumentException('Device user ID is required for Personal SMS.');
        }

        if ($content === '') {
            throw new \InvalidArgumentException('Personal SMS content is required.');
        }

        $smsId = (int)($options['sms_id'] ?? 0);
        if ($smsId <= 0 || $smsId > 65535) {
            throw new \InvalidArgumentException('Personal SMS ID must be between 1 and 65535.');
        }

        $tag = (int)($options['tag'] ?? self::PERSONAL_SMS_TAG);
        $validMinutes = (int)($options['valid_minutes'] ?? 1440);
        if ($validMinutes < 0) {
            $validMinutes = 0;
        } elseif ($validMinutes > 65535) {
            $validMinutes = 65535;
        }

        $startTime = trim((string)($options['start_time'] ?? date('Y-m-d H:i:s')));
        if ($startTime === '') {
            $startTime = date('Y-m-d H:i:s');
        }

        $helper = __DIR__ . '/zk_personal_sms.vbs';
        if (!is_file($helper)) {
            throw new \RuntimeException('ZKTeco SDK SMS helper was not found: ' . $helper);
        }

        $cscript = trim((string)($_ENV['ZK_SDK_CSCRIPT'] ?? ''));
        if ($cscript === '') {
            $cscript = 'C:\\Windows\\SysWOW64\\cscript.exe';
        }

        if (!is_file($cscript)) {
            throw new \RuntimeException('32-bit cscript.exe was not found: ' . $cscript);
        }

        $result = self::runHelper($cscript, $helper, [
            $ip,
            (string)$port,
            $deviceUserId,
            (string)$smsId,
            (string)$tag,
            (string)$validMinutes,
            $startTime,
            $content,
        ]);

        return [
            'sms_id' => $smsId,
            'tag' => $tag,
            'valid_minutes' => $validMinutes,
            'start_time' => $startTime,
            'content' => $content,
            'device_user_id' => $deviceUserId,
            'output' => $result['output'],
        ];
    }

    private static function runHelper(string $cscript, string $helper, array $args): array
    {
        $command = self::quote($cscript)
            . ' //nologo '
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
            throw new \RuntimeException('Unable to start the ZKTeco SDK SMS helper.');
        }

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        $output = trim(trim((string)$stdout) . "\n" . trim((string)$stderr));
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $output) ?: [])));
        $lastLine = $lines !== [] ? $lines[count($lines) - 1] : '';

        if ($exitCode !== 0 || !str_starts_with($lastLine, 'OK|')) {
            $message = $lastLine !== '' ? $lastLine : 'ZKTeco SDK SMS helper failed.';
            throw new \RuntimeException($message);
        }

        return [
            'output' => $output,
        ];
    }

    private static function quote(string $value): string
    {
        return '"' . str_replace('"', '\"', $value) . '"';
    }

    private static function formatContent(string $content): string
    {
        $content = str_replace(["\r\n", "\r", "\n"], '\\n', trim($content));
        $content = preg_replace('/[^\x20-\x7E]/', '', $content) ?? '';
        $content = str_replace(['"', '%', '!', '^'], '', $content);
        $content = preg_replace('/[ \t]+/', ' ', $content) ?? '';

        return substr($content, 0, 120);
    }
}
