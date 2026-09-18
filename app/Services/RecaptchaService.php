<?php
namespace App\Services;

use App\Core\Config;

final class RecaptchaService
{
    private const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    public static function enabled(): bool
    {
        return (bool)Config::get('recaptcha.enabled', false)
            && self::siteKey() !== ''
            && self::secretKey() !== '';
    }

    public static function siteKey(): string
    {
        return trim((string)Config::get('recaptcha.site_key', ''));
    }

    public static function action(): string
    {
        $action = trim((string)Config::get('recaptcha.action', 'login'));
        return $action !== '' ? $action : 'login';
    }

    public static function verify(string $token, ?string $remoteIp = null): array
    {
        if (!self::enabled()) {
            return ['success' => true, 'reason' => 'disabled'];
        }

        $token = trim($token);
        if ($token === '') {
            return ['success' => false, 'reason' => 'missing_token'];
        }

        if (!function_exists('curl_init')) {
            return ['success' => false, 'reason' => 'curl_unavailable'];
        }

        $payload = [
            'secret' => self::secretKey(),
            'response' => $token,
        ];
        $remoteIp = trim((string)$remoteIp);
        if ($remoteIp !== '') {
            $payload['remoteip'] = $remoteIp;
        }

        $ch = curl_init(self::VERIFY_URL);
        if ($ch === false) {
            return ['success' => false, 'reason' => 'request_init_failed'];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => min(5, self::timeout()),
            CURLOPT_TIMEOUT => self::timeout(),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);

        $rawResponse = curl_exec($ch);
        $httpStatus = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $curlError = curl_errno($ch);
        curl_close($ch);

        if ($rawResponse === false || $curlError !== 0 || $httpStatus !== 200) {
            return ['success' => false, 'reason' => 'verification_unavailable'];
        }

        $response = json_decode((string)$rawResponse, true);
        if (!is_array($response) || ($response['success'] ?? false) !== true) {
            return ['success' => false, 'reason' => 'invalid_token'];
        }

        $expectedAction = self::action();
        if (!hash_equals($expectedAction, (string)($response['action'] ?? ''))) {
            return ['success' => false, 'reason' => 'action_mismatch'];
        }

        $score = (float)($response['score'] ?? 0);
        $minimumScore = (float)Config::get('recaptcha.minimum_score', 0.5);
        if ($score < $minimumScore) {
            return ['success' => false, 'reason' => 'score_too_low', 'score' => $score];
        }

        $hostname = self::normalizeHostname((string)($response['hostname'] ?? ''));
        if ($hostname === '' || !self::hostnameAllowed($hostname)) {
            return ['success' => false, 'reason' => 'hostname_mismatch', 'score' => $score];
        }

        $challengeTime = strtotime((string)($response['challenge_ts'] ?? ''));
        if ($challengeTime === false || abs(time() - $challengeTime) > 130) {
            return ['success' => false, 'reason' => 'expired_token', 'score' => $score];
        }

        return [
            'success' => true,
            'reason' => 'verified',
            'score' => $score,
            'hostname' => $hostname,
        ];
    }

    private static function secretKey(): string
    {
        return trim((string)Config::get('recaptcha.secret_key', ''));
    }

    private static function timeout(): int
    {
        return max(2, (int)Config::get('recaptcha.timeout', 8));
    }

    private static function hostnameAllowed(string $hostname): bool
    {
        $allowed = Config::get('recaptcha.allowed_hostnames', []);
        $allowed = is_array($allowed) ? $allowed : [];

        if ($allowed === []) {
            $requestHostname = self::normalizeHostname((string)($_SERVER['HTTP_HOST'] ?? ''));
            return $requestHostname !== '' && hash_equals($requestHostname, $hostname);
        }

        foreach ($allowed as $allowedHostname) {
            $allowedHostname = self::normalizeHostname((string)$allowedHostname);
            if ($allowedHostname !== '' && hash_equals($allowedHostname, $hostname)) {
                return true;
            }
        }

        return false;
    }

    private static function normalizeHostname(string $hostname): string
    {
        $hostname = strtolower(trim($hostname));
        if ($hostname === '') {
            return '';
        }

        if (str_contains($hostname, ':')) {
            $hostname = explode(':', $hostname, 2)[0];
        }

        return rtrim($hostname, '.');
    }
}
