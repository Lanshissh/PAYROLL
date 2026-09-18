<?php
namespace App\Models;

final class BiometricUidMigration extends BaseModel
{
    private static bool $tableReady = false;

    public static function forDevice(int $deviceId): array
    {
        if ($deviceId <= 0) {
            return [];
        }

        self::ensureTable();
        $st = self::pdo()->prepare("SELECT old_uid, new_uid, cutover_at FROM biometric_uid_migrations WHERE device_id = ? ORDER BY cutover_at DESC, id DESC");
        $st->execute([$deviceId]);
        return $st->fetchAll();
    }

    public static function translate(array $migrations, string $uid, string $logTime): string
    {
        $uid = trim($uid);
        $logTimestamp = strtotime($logTime);
        if ($uid === '' || $logTimestamp === false) {
            return $uid;
        }

        foreach ($migrations as $migration) {
            if (trim((string)($migration['old_uid'] ?? '')) !== $uid) {
                continue;
            }

            $cutoverTimestamp = strtotime((string)($migration['cutover_at'] ?? ''));
            if ($cutoverTimestamp !== false && $logTimestamp <= $cutoverTimestamp) {
                $newUid = trim((string)($migration['new_uid'] ?? ''));
                return $newUid !== '' ? $newUid : $uid;
            }
        }

        return $uid;
    }

    private static function ensureTable(): void
    {
        if (self::$tableReady) {
            return;
        }

        self::pdo()->exec("
            CREATE TABLE IF NOT EXISTS biometric_uid_migrations (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                device_id INT NOT NULL,
                old_uid VARCHAR(30) NOT NULL,
                new_uid VARCHAR(30) NOT NULL,
                cutover_at DATETIME NOT NULL,
                notes VARCHAR(255) DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_biometric_uid_migration (device_id, old_uid, new_uid, cutover_at),
                KEY idx_biometric_uid_migration_lookup (device_id, old_uid, cutover_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        self::$tableReady = true;
    }
}
