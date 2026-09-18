<?php
declare(strict_types=1);

use App\Controllers\AttendanceController;

$root = dirname(__DIR__);
ini_set('session.save_path', sys_get_temp_dir());
require $root . '/app/bootstrap.php';
require $root . '/vendor/autoload.php';
session_write_close();

try {
    $summary = (new AttendanceController())->syncAutomaticBiometricDutyNames();
    $complete = (int)($summary['failed'] ?? 0) === 0;
    echo json_encode([
        'ok' => true,
        'complete' => $complete,
        'checked_at' => date(DATE_ATOM),
        'summary' => $summary,
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL;

    // A temporarily offline terminal is reported in the summary and retried
    // on the next timer run; it must not make the scheduler itself unhealthy.
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, json_encode([
        'ok' => false,
        'checked_at' => date(DATE_ATOM),
        'error' => $e->getMessage() !== '' ? $e->getMessage() : get_class($e),
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(1);
}
