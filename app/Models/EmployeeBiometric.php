<?php
namespace App\Models;

final class EmployeeBiometric extends BaseModel
{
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
            self::upsert($employeeId, $deviceId, $uid);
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

        self::deleteByEmployee($employeeId);

        $context = self::employeeContext($employeeId);
        if (!$context) {
            return;
        }

        $uid = trim((string)($context['biometrics_uid'] ?? ''));
        $status = strtolower(trim((string)($context['status'] ?? 'inactive')));
        $buildingIds = Agency::assignedBuildingIds($context);

        if ($uid === '' || $status !== 'active' || $buildingIds === []) {
            return;
        }

        foreach ($buildingIds as $buildingId) {
            foreach (BiometricsDevice::activeByBuilding($buildingId) as $device) {
                self::upsert($employeeId, (int)($device['id'] ?? 0), $uid);
            }
        }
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
