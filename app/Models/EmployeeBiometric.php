<?php
namespace App\Models;

final class EmployeeBiometric extends BaseModel
{
    public static function activeRosterForDevice(int $deviceId, int $buildingId): array
    {
        if ($deviceId <= 0 || $buildingId <= 0) {
            return [];
        }

        Agency::ensureBuildingPivotTable();

        $sql = "
            SELECT
                e.*,
                a.name AS agency_name,
                b.name AS building_name,
                COALESCE(NULLIF(TRIM(eb.biometrics_uid), ''), e.biometrics_uid) AS device_biometrics_uid
            FROM employees e
            JOIN agencies a ON a.id = e.agency_id
            JOIN buildings b ON b.id = a.building_id
            LEFT JOIN employee_biometrics eb
              ON eb.employee_id = e.id
             AND eb.device_id = ?
             AND eb.is_active = 1
            WHERE " . Agency::buildingExistsCondition('a', 1) . "
              AND e.status = 'active'
            ORDER BY e.id ASC
        ";

        $st = self::pdo()->prepare($sql);
        $st->execute([$deviceId, $buildingId]);
        return $st->fetchAll();
    }

    public static function resolveEmployeeIdForDevice(?int $deviceId, ?string $uid): ?int
    {
        $deviceId = (int)$deviceId;
        $uid = trim((string)$uid);

        if ($deviceId <= 0 || $uid === '') {
            return null;
        }

        $st = self::pdo()->prepare("
            SELECT eb.employee_id
            FROM employee_biometrics eb
            JOIN employees e ON e.id = eb.employee_id
            WHERE eb.device_id = ?
              AND eb.biometrics_uid = ?
              AND eb.is_active = 1
              AND e.status = 'active'
            LIMIT 1
        ");
        $st->execute([$deviceId, $uid]);
        $row = $st->fetch();

        if ($row) {
            return (int)($row['employee_id'] ?? 0);
        }

        $employeeId = self::resolveHomeBuildingEmployeeId($deviceId, $uid);
        if ($employeeId !== null) {
          if (preg_match('/^\d+$/', $uid) === 1) {
            // Historical attendance records may carry an employee's former
            // building/global UID. They can be resolved for that punch, but
            // must never overwrite an established device-specific mapping.
            self::insertMissing($employeeId, $deviceId, $uid);
          }
        }

        return $employeeId;
    }

    public static function syncEmployeeHomeDeviceMappings(int $employeeId): void
    {
        $employeeId = (int)$employeeId;
        if ($employeeId <= 0) {
            return;
        }

        $context = self::employeeContext($employeeId);
        if (!$context) {
            return;
        }

        $uid = trim((string)($context['biometrics_uid'] ?? ''));
        $status = strtolower(trim((string)($context['status'] ?? 'inactive')));
        $buildingIds = Agency::assignedBuildingIds($context);

        if ($uid === '' || $status !== 'active' || $buildingIds === []) {
            self::deleteByEmployee($employeeId);
            return;
        }

        $deviceIds = [];
        foreach ($buildingIds as $buildingId) {
            foreach (BiometricsDevice::activeByBuilding($buildingId) as $device) {
                $deviceId = (int)($device['id'] ?? 0);
                if ($deviceId > 0) {
                    $deviceIds[$deviceId] = true;
                }
            }
        }

        if ($deviceIds === []) {
            self::deleteByEmployee($employeeId);
            return;
        }

        self::deleteOutsideDevices($employeeId, array_keys($deviceIds));

        foreach (array_keys($deviceIds) as $deviceId) {
            self::insertMissing($employeeId, (int)$deviceId, $uid);
        }
    }

    public static function setDeviceMapping(int $employeeId, int $deviceId, string $uid): void
    {
        $uid = trim($uid);
        if ($employeeId <= 0 || $deviceId <= 0 || $uid === '') {
            return;
        }

        self::upsert($employeeId, $deviceId, $uid);
    }

    public static function syncEmployeeAllActiveDeviceMappings(int $employeeId): void
    {
        $employeeId = (int)$employeeId;
        if ($employeeId <= 0) {
            return;
        }

        self::deleteByEmployee($employeeId);

        $context = self::employeeContext($employeeId);
        if (!$context) {
            return;
        }

        $uid = trim((string)($context['biometrics_uid'] ?? ''));
        $status = strtolower(trim((string)($context['status'] ?? 'inactive')));
        if ($uid === '' || $status !== 'active') {
            return;
        }

        foreach (BiometricsDevice::all() as $device) {
            if ((int)($device['is_active'] ?? 0) !== 1) {
                continue;
            }

            self::upsert($employeeId, (int)($device['id'] ?? 0), $uid);
        }
    }

    public static function deleteByEmployee(int $employeeId): void
    {
        $st = self::pdo()->prepare("DELETE FROM employee_biometrics WHERE employee_id = ?");
        $st->execute([(int)$employeeId]);
    }

    private static function deleteOutsideDevices(int $employeeId, array $deviceIds): void
    {
        $deviceIds = array_values(array_filter(array_map('intval', $deviceIds), static fn(int $id): bool => $id > 0));
        if ($deviceIds === []) {
            self::deleteByEmployee($employeeId);
            return;
        }

        $placeholders = implode(',', array_fill(0, count($deviceIds), '?'));
        $st = self::pdo()->prepare(
            "DELETE FROM employee_biometrics WHERE employee_id = ? AND device_id NOT IN ({$placeholders})"
        );
        $st->execute(array_merge([$employeeId], $deviceIds));
    }

    private static function insertMissing(int $employeeId, int $deviceId, string $uid): void
    {
        $st = self::pdo()->prepare("
            INSERT IGNORE INTO employee_biometrics (
                employee_id,
                device_id,
                biometrics_uid,
                is_active,
                created_at,
                updated_at
            ) VALUES (?, ?, ?, 1, NOW(), NOW())
        ");
        $st->execute([$employeeId, $deviceId, $uid]);

        $activate = self::pdo()->prepare("
            UPDATE employee_biometrics
            SET is_active = 1, updated_at = NOW()
            WHERE employee_id = ? AND device_id = ?
        ");
        $activate->execute([$employeeId, $deviceId]);
    }

    private static function resolveHomeBuildingEmployeeId(int $deviceId, string $uid): ?int
    {
        Agency::ensureBuildingPivotTable();

        $st = self::pdo()->prepare("
            SELECT e.id AS employee_id
            FROM biometrics_devices bd
            JOIN agency_buildings ab ON ab.building_id = bd.building_id
            JOIN agencies a ON a.id = ab.agency_id
            JOIN employees e ON e.agency_id = a.id
            WHERE bd.id = ?
              AND (e.biometrics_uid = ? OR e.employee_no = ?)
              AND e.status = 'active'
            ORDER BY e.id ASC
        ");
        $st->execute([$deviceId, $uid, $uid]);
        $rows = $st->fetchAll();

        if (count($rows) !== 1) {
            return null;
        }

        return (int)($rows[0]['employee_id'] ?? 0);
    }

    private static function upsert(int $employeeId, int $deviceId, string $uid): void
    {
        if ($employeeId <= 0 || $deviceId <= 0 || $uid === '') {
            return;
        }

        $st = self::pdo()->prepare("
            INSERT INTO employee_biometrics (
                employee_id,
                device_id,
                biometrics_uid,
                is_active,
                created_at,
                updated_at
            ) VALUES (?, ?, ?, 1, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                biometrics_uid = VALUES(biometrics_uid),
                is_active = 1,
                updated_at = NOW()
        ");
        $st->execute([$employeeId, $deviceId, $uid]);
    }

    private static function employeeContext(int $employeeId): ?array
    {
        Agency::ensureBuildingPivotTable();

        $st = self::pdo()->prepare("
            SELECT
                e.id,
                e.biometrics_uid,
                e.status,
                a.building_id,
                GROUP_CONCAT(DISTINCT ab.building_id ORDER BY ab.building_id SEPARATOR ',') AS building_ids_csv
            FROM employees e
            JOIN agencies a ON a.id = e.agency_id
            LEFT JOIN agency_buildings ab ON ab.agency_id = a.id
            WHERE e.id = ?
            GROUP BY e.id
            LIMIT 1
        ");
        $st->execute([$employeeId]);
        $row = $st->fetch();

        return $row ?: null;
    }
}
