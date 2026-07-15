<?php
namespace App\Models;

final class Employee extends BaseModel
{
    private static bool $photoColumnReady = false;

    private static function ensurePhotoColumn(): void
    {
        if (self::$photoColumnReady) {
            return;
        }

        $pdo = self::pdo();

        self::ensureColumn('photo_path', "photo_path varchar(255) DEFAULT NULL AFTER hourly_rate");
        self::ensureColumn('agency_employee_id', "agency_employee_id varchar(100) DEFAULT NULL AFTER employee_no");

        self::$photoColumnReady = true;
    }

    private static function ensureColumn(string $column, string $definition): void
    {
        $pdo = self::pdo();

        try {
            $pdo->exec("ALTER TABLE employees ADD COLUMN IF NOT EXISTS {$definition}");
        } catch (\Throwable $e) {
            $st = $pdo->query("SHOW COLUMNS FROM employees LIKE " . $pdo->quote($column));
            $exists = $st ? $st->fetch() : false;
            if (!$exists) {
                $pdo->exec("ALTER TABLE employees ADD COLUMN {$definition}");
            }
        }
    }

    public static function ensurePhotoSchema(): void
    {
        self::ensurePhotoColumn();
    }

    /**
     * Returns ALL employees (including inactive).
     * Used by admin/operation/agency listing pages.
     */
    public static function all(?int $agencyId = null): array
    {
        self::ensurePhotoColumn();

        if ($agencyId) {
            $st = self::pdo()->prepare("
                SELECT e.*, a.name AS agency_name, b.name AS building_name
                FROM employees e
                JOIN agencies a ON a.id = e.agency_id
                JOIN buildings b ON b.id = a.building_id
                WHERE e.agency_id = ?
                ORDER BY e.id DESC
            ");
            $st->execute([$agencyId]);
            return $st->fetchAll();
        }

        return self::pdo()->query("
            SELECT e.*, a.name AS agency_name, b.name AS building_name
            FROM employees e
            JOIN agencies a ON a.id = e.agency_id
            JOIN buildings b ON b.id = a.building_id
            ORDER BY e.id DESC
        ")->fetchAll();
    }

    /**
     * Returns only ACTIVE employees.
     */
    public static function active(?int $agencyId = null): array
    {
        self::ensurePhotoColumn();

        if ($agencyId) {
            $st = self::pdo()->prepare("
                SELECT e.*, a.name AS agency_name, b.name AS building_name
                FROM employees e
                JOIN agencies a ON a.id = e.agency_id
                JOIN buildings b ON b.id = a.building_id
                WHERE e.agency_id = ? AND e.status = 'active'
                ORDER BY e.id DESC
            ");
            $st->execute([$agencyId]);
            return $st->fetchAll();
        }

        $st = self::pdo()->prepare("
            SELECT e.*, a.name AS agency_name, b.name AS building_name
            FROM employees e
            JOIN agencies a ON a.id = e.agency_id
            JOIN buildings b ON b.id = a.building_id
            WHERE e.status = 'active'
            ORDER BY e.id DESC
        ");
        $st->execute();
        return $st->fetchAll();
    }

    public static function activeByBuilding(int $buildingId): array
    {
        self::ensurePhotoColumn();

        if ($buildingId <= 0) {
            return [];
        }

        Agency::ensureBuildingPivotTable();

        $sql = "
            SELECT e.*, a.name AS agency_name, b.name AS building_name
            FROM employees e
            JOIN agencies a ON a.id = e.agency_id
            JOIN buildings b ON b.id = a.building_id
            WHERE " . Agency::buildingExistsCondition('a', 1) . "
              AND e.status = 'active'
            ORDER BY e.id ASC
        ";

        $st = self::pdo()->prepare($sql);
        $st->execute([$buildingId]);

        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        self::ensurePhotoColumn();

        $st = self::pdo()->prepare("
            SELECT e.*, a.name AS agency_name, b.name AS building_name
            FROM employees e
            JOIN agencies a ON a.id = e.agency_id
            JOIN buildings b ON b.id = a.building_id
            WHERE e.id = ?
        ");
        $st->execute([$id]);
        $row = $st->fetch();

        return $row ?: null;
    }

    public static function findActiveByAgencyAndBiometricsUid(int $agencyId, string $uid): ?array
    {
        self::ensurePhotoColumn();

        $uid = trim($uid);
        if ($agencyId <= 0 || $uid === '') {
            return null;
        }

        $st = self::pdo()->prepare("
            SELECT e.*, a.name AS agency_name, b.name AS building_name
            FROM employees e
            JOIN agencies a ON a.id = e.agency_id
            JOIN buildings b ON b.id = a.building_id
            WHERE e.agency_id = ? AND e.biometrics_uid = ? AND e.status = 'active'
            LIMIT 1
        ");
        $st->execute([$agencyId, $uid]);
        $row = $st->fetch();

        return $row ?: null;
    }

    public static function findActiveByBuildingAndBiometricsUid(
        int $buildingId,
        string $uid,
        ?int $excludeEmployeeId = null
    ): ?array
    {
        self::ensurePhotoColumn();

        $uid = trim($uid);
        if ($buildingId <= 0 || $uid === '') {
            return null;
        }

        $sql = "
            SELECT e.*, a.name AS agency_name, b.name AS building_name
            FROM employees e
            JOIN agencies a ON a.id = e.agency_id
            JOIN buildings b ON b.id = a.building_id
            WHERE " . Agency::buildingExistsCondition('a', 1) . "
              AND e.biometrics_uid = ?
              AND e.status = 'active'
        ";
        $params = [$buildingId, $uid];

        if ($excludeEmployeeId !== null && $excludeEmployeeId > 0) {
            $sql .= " AND e.id <> ? ";
            $params[] = $excludeEmployeeId;
        }

        $sql .= " LIMIT 1 ";

        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();

        return $row ?: null;
    }

    public static function findActiveByBiometricsUid(string $uid, ?int $excludeEmployeeId = null): ?array
    {
        self::ensurePhotoColumn();

        $uid = trim($uid);
        if ($uid === '') {
            return null;
        }

        $sql = "
            SELECT e.*, a.name AS agency_name, b.name AS building_name
            FROM employees e
            JOIN agencies a ON a.id = e.agency_id
            JOIN buildings b ON b.id = a.building_id
            WHERE e.biometrics_uid = ?
              AND e.status = 'active'
        ";
        $params = [$uid];

        if ($excludeEmployeeId !== null && $excludeEmployeeId > 0) {
            $sql .= " AND e.id <> ? ";
            $params[] = $excludeEmployeeId;
        }

        $sql .= " LIMIT 1 ";

        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();

        return $row ?: null;
    }

    /**
     * Generate the next employee number for an agency in the format EMP-001, EMP-002, ...
     * Starts at 001 per agency.
     */
    public static function nextEmployeeNo(int $agencyId): string
    {
        self::ensurePhotoColumn();

        $st = self::pdo()->prepare("
            SELECT MAX(CAST(SUBSTRING(employee_no, 5) AS UNSIGNED)) AS max_no
            FROM employees
            WHERE agency_id = ? AND employee_no LIKE 'EMP-%'
        ");
        $st->execute([$agencyId]);
        $max = (int)($st->fetch()['max_no'] ?? 0);
        $next = $max + 1;

        return 'EMP-' . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
    }

    public static function create(array $d): int
    {
        self::ensurePhotoColumn();

        $normalized = self::normalizePayload($d);

        $st = self::pdo()->prepare("
            INSERT INTO employees
            (agency_id, employee_no, agency_employee_id, first_name, last_name, position, daily_rate, hourly_rate, photo_path, biometrics_uid, status, created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW())
        ");
        $st->execute([
            $normalized['agency_id'],
            $normalized['employee_no'],
            $normalized['agency_employee_id'],
            $normalized['first_name'],
            $normalized['last_name'],
            $normalized['position'],
            $normalized['daily_rate'],
            $normalized['hourly_rate'],
            $normalized['photo_path'],
            $normalized['biometrics_uid'],
            $normalized['status'],
        ]);

        return (int) self::pdo()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        self::ensurePhotoColumn();

        $normalized = self::normalizePayload($d);

        $st = self::pdo()->prepare("
            UPDATE employees SET
                agency_id = ?,
                employee_no = ?,
                agency_employee_id = ?,
                first_name = ?,
                last_name = ?,
                position = ?,
                daily_rate = ?,
                hourly_rate = ?,
                photo_path = ?,
                biometrics_uid = ?,
                status = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $st->execute([
            $normalized['agency_id'],
            $normalized['employee_no'],
            $normalized['agency_employee_id'],
            $normalized['first_name'],
            $normalized['last_name'],
            $normalized['position'],
            $normalized['daily_rate'],
            $normalized['hourly_rate'],
            $normalized['photo_path'],
            $normalized['biometrics_uid'],
            $normalized['status'],
            $id
        ]);
    }

    public static function updatePhotoPath(int $id, ?string $photoPath): void
    {
        self::ensurePhotoColumn();

        $photoPath = self::normalizePhotoPath($photoPath);
        $st = self::pdo()->prepare("
            UPDATE employees
            SET photo_path = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $st->execute([$photoPath, $id]);
    }

    /**
     * Schedule fields are not stored in the employees table
     * in the current database schema.
     *
     * Keep this method as a no-op to avoid breaking any caller
     * until scheduling is moved to employee_schedules.
     */
    public static function updateSchedule(int $id, ?string $shiftStart, ?string $shiftEnd, string|array|null $restDays): void
    {
        // No-op for now because employees table has no:
        // shift_start, shift_end, rest_days
        // These should be handled in employee_schedules or another schedule-specific table.
    }

    /**
     * Rest days are not stored in the employees table
     * in the current database schema.
     *
     * Keep this method as a no-op to avoid breaking any caller
     * until scheduling is handled in the proper table.
     */
    public static function updateRestDays(int $id, string|array|null $restDays): void
    {
        // No-op for now because employees table has no rest_days column.
    }

    /**
     * Applies only the position change because schedule fields
     * are not part of the employees table in the current schema.
     */
    public static function applyApprovedScheduleProposal(array $proposal): void
    {
        $employeeId = (int)($proposal['employee_id'] ?? 0);
        if ($employeeId <= 0) {
            return;
        }

        $employee = self::find($employeeId);
        if (!$employee) {
            return;
        }

        $position = trim((string)($proposal['proposed_position'] ?? ''));
        if ($position === '') {
            $position = (string)($employee['position'] ?? '');
        }

        $st = self::pdo()->prepare("
            UPDATE employees
            SET position = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $st->execute([
            $position,
            $employeeId
        ]);
    }

    /**
     * When deactivating, free biometrics_uid so it can be reused by a future employee.
     */
    public static function deactivate(int $id): void
    {
        self::ensurePhotoColumn();

        $st = self::pdo()->prepare("
            UPDATE employees
            SET status = 'inactive', biometrics_uid = NULL, updated_at = NOW()
            WHERE id = ?
        ");
        $st->execute([$id]);
    }

    public static function updateBiometricsUid(int $id, ?string $uid): void
    {
        self::ensurePhotoColumn();

        $uid = is_string($uid) ? trim($uid) : null;
        if ($uid === '') {
            $uid = null;
        }

        $st = self::pdo()->prepare("
            UPDATE employees
            SET biometrics_uid = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $st->execute([$uid, $id]);
    }

    public static function biometricsUidAvailability(): array
    {
        $rows = self::pdo()->query("
            SELECT biometrics_uid FROM employees
            WHERE biometrics_uid IS NOT NULL AND TRIM(biometrics_uid) <> ''
            UNION ALL
            SELECT biometrics_uid FROM employee_biometrics
            WHERE biometrics_uid IS NOT NULL AND TRIM(biometrics_uid) <> ''
        ")->fetchAll();

        $used = [];
        foreach ($rows as $row) {
            $uid = trim((string)($row['biometrics_uid'] ?? ''));
            if (preg_match('/^\d+$/', $uid) !== 1) {
                continue;
            }

            $uidNumber = (int)$uid;
            if ($uidNumber > 0 && $uidNumber <= 65535) {
                $used[$uidNumber] = true;
            }
        }

        $nextUid = null;
        for ($candidate = 1; $candidate <= 65535; $candidate++) {
            if (!isset($used[$candidate])) {
                $nextUid = $candidate;
                break;
            }
        }

        return [
            'next_uid' => $nextUid,
            'highest_uid' => $used !== [] ? max(array_keys($used)) : null,
            'used_count' => count($used),
            'generated_at' => date(DATE_ATOM),
        ];
    }

    private static function normalizePayload(array $d): array
    {
        $bio = $d['biometrics_uid'] ?? null;
        if (is_string($bio)) {
            $bio = trim($bio);
            if ($bio === '') {
                $bio = null;
            }
        }

        $firstName = trim((string)($d['first_name'] ?? ''));
        $lastName = trim((string)($d['last_name'] ?? ''));
        $position = trim((string)($d['position'] ?? ''));
        $employeeNo = trim((string)($d['employee_no'] ?? ''));
        $agencyEmployeeId = trim((string)($d['agency_employee_id'] ?? ''));
        $status = strtolower(trim((string)($d['status'] ?? 'active')));

        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = 'active';
        }

        return [
            'agency_id'     => (int)($d['agency_id'] ?? 0),
            'employee_no'   => $employeeNo,
            'agency_employee_id' => $agencyEmployeeId === '' ? null : $agencyEmployeeId,
            'first_name'    => $firstName,
            'last_name'     => $lastName,
            'position'      => $position,
            'daily_rate'    => max(0, (float)($d['daily_rate'] ?? 0)),
            'hourly_rate'   => max(0, (float)($d['hourly_rate'] ?? 0)),
            'photo_path'    => self::normalizePhotoPath($d['photo_path'] ?? null),
            'biometrics_uid'=> $bio,
            'status'        => $status,
        ];
    }

    private static function normalizePhotoPath($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        return $value === '' ? null : $value;
    }

    private static function normalizeTimeOrNull($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        return preg_match('/^\d{2}:\d{2}$/', $value) ? $value : null;
    }

    private static function normalizeRestDays(string|array|null $restDays): ?string
    {
        if (is_array($restDays)) {
            $restDays = implode(',', array_map(static fn($v) => trim((string)$v), $restDays));
        }

        if ($restDays === null) {
            return null;
        }

        $restDays = trim((string)$restDays);
        if ($restDays === '') {
            return null;
        }

        return $restDays;
    }
}
