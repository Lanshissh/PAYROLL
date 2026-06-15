<?php
declare(strict_types=1);

$root = dirname(__DIR__);

// Load .env first so session_name and other settings can use it
$envFile = $root . '/.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (!str_contains($line, '=')) {
            continue;
        }

        [$k, $v] = array_map('trim', explode('=', $line, 2));
        if (strlen($v) >= 2 && (
            ($v[0] === '"' && $v[strlen($v) - 1] === '"') ||
            ($v[0] === "'" && $v[strlen($v) - 1] === "'")
        )) {
            $v = substr($v, 1, -1);
        }
        // System env vars (e.g. Railway) take precedence over .env file
        $sysVal = getenv($k);
        $_ENV[$k] = ($sysVal !== false && $sysVal !== '') ? $sysVal : $v;
    }
}

$appEnv = strtolower(trim((string)($_ENV['APP_ENV'] ?? 'production')));
$appDebug = trim((string)($_ENV['APP_DEBUG'] ?? '0'));
$isLocalDebug = $appEnv === 'local' && in_array($appDebug, ['1', 'true', 'yes', 'on'], true);

// In local debug mode, force PHP to see edited files immediately.
if ($isLocalDebug && function_exists('opcache_reset')) {
    @opcache_reset();
}

$sessionName = $_ENV['SESSION_NAME'] ?? 'PAYROLLSESS';
session_name($sessionName);
session_start();

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Asia/Manila');

// Basic PSR-4 autoloader (no composer required)
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

use App\Core\Config;
use App\Core\View;

Config::load($root . '/config');

require __DIR__ . '/Helpers/helpers.php';

ob_start();
register_shutdown_function(function (): void {
    if (ob_get_level() <= 0) {
        return;
    }

    $body = (string) ob_get_contents();

    if (http_response_code() === 403 && trim($body) === 'Forbidden') {
        ob_clean();
        echo View::capture('errors/403', [
            'title' => 'Forbidden',
            'standaloneLayout' => true,
        ]);
    }

    if (ob_get_level() > 0) {
        ob_end_flush();
    }
});
