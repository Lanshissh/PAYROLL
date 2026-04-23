<?php
namespace App\Models;

final class ChangeDayOffRequest extends BaseModel {

  public static function createEmployeeRequest(array $data): int {
    $employeeId = (int)($data['employee_id'] ?? 0);
    $agencyId = (int)($data['agency_id'] ?? 0);
    $currentRestDays = trim((string)($data['current_rest_days'] ?? ''));
    $requestedRestDays = trim((string)($data['requested_rest_days'] ?? ''));
    $effectiveDate = trim((string)($data['effective_date'] ?? ''));
    $reason = trim((string)($data['reason'] ?? ''));

    if ($employeeId <= 0 || $agencyId <= 0 || $requestedRestDays === '' || $effectiveDate === '' || $reason === '') {
      return 0;
    }

    $st = self::pdo()->prepare("INSERT INTO change_dayoff_requests
      (
        employee_id,
        agency_id,
        current_rest_days,
        requested_rest_days,
        effective_date,
        reason,
        status,
        remarks,
        reviewed_by,
        reviewed_at,
        created_at,
        updated_at
      )
      VALUES
      (?,?,?,?,?,'pending',NULL,NULL,NULL,NOW(),NOW())");

    $st->execute([
      $employeeId,
      $agencyId,
      $currentRestDays !== '' ? $currentRestDays : null,
      $requestedRestDays,
      $effectiveDate,
      $reason
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  public static function byEmployee(int $employeeId): array {
    $st = self::pdo()->prepare("SELECT cdr.*,
        e.employee_no, e.first_name, e.last_name, e.position
      FROM change_dayoff_requests cdr
      JOIN employees e ON e.id = cdr.employee_id
      WHERE cdr.employee_id = ?
      ORDER BY cdr.id DESC
      LIMIT 200");
    $st->execute([$employeeId]);
    return $st->fetchAll();
  }

  public static function list(array $opts = []): array {
    $agencyId = $opts['agency_id'] ?? null;
    $buildingIds = $opts['building_ids'] ?? [];
    $status = $opts['status'] ?? null;
    $from = trim((string)($opts['from'] ?? ''));
    $to = trim((string)($opts['to'] ?? ''));

    $sql = "SELECT cdr.*,
        e.employee_no, e.first_name, e.last_name, e.position,
        a.name AS agency_name,
        b.name AS building_name
      FROM change_dayoff_requests cdr
      JOIN employees e ON e.id = cdr.employee_id
      JOIN agencies a ON a.id = cdr.agency_id
      JOIN buildings b ON b.id = a.building_id
      WHERE 1=1";
    $params = [];

    if ($agencyId) {
      $sql .= " AND cdr.agency_id = ?";
      $params[] = (int)$agencyId;
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (!empty($buildingIds)) {
      $sql .= " AND " . Agency::buildingExistsCondition('a', count($buildingIds));
      $params = array_merge($params, $buildingIds);
    }

    if ($from !== '') {
      $sql .= " AND cdr.effective_date >= ?";
      $params[] = $from;
    }

    if ($to !== '') {
      $sql .= " AND cdr.effective_date <= ?";
      $params[] = $to;
    }

    if ($status) {
      $sql .= " AND cdr.status = ?";
      $params[] = $status;
    }

    $sql .= " ORDER BY cdr.id DESC LIMIT 500";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function statusCounts(array $opts = []): array {
    $agencyId = $opts['agency_id'] ?? null;
    $buildingIds = $opts['building_ids'] ?? [];
    $from = trim((string)($opts['from'] ?? ''));
    $to = trim((string)($opts['to'] ?? ''));

    $sql = "SELECT cdr.status, COUNT(*) AS request_count
      FROM change_dayoff_requests cdr
      JOIN agencies a ON a.id = cdr.agency_id
      WHERE 1=1";
    $params = [];

    if ($agencyId) {
      $sql .= " AND cdr.agency_id = ?";
      $params[] = (int)$agencyId;
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (!empty($buildingIds)) {
      $sql .= " AND " . Agency::buildingExistsCondition('a', count($buildingIds));
      $params = array_merge($params, $buildingIds);
    }

    if ($from !== '') {
      $sql .= " AND cdr.effective_date >= ?";
      $params[] = $from;
    }

    if ($to !== '') {
      $sql .= " AND cdr.effective_date <= ?";
      $params[] = $to;
    }

    $sql .= " GROUP BY cdr.status";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);

    $counts = [
      'total' => 0,
      'pending' => 0,
      'approved' => 0,
      'declined' => 0,
    ];

    foreach ($st->fetchAll() as $row) {
      $status = trim((string)($row['status'] ?? ''));
      $count = (int)($row['request_count'] ?? 0);
      if ($status === '') {
        $status = 'unknown';
      }

      $counts[$status] = ($counts[$status] ?? 0) + $count;
      $counts['total'] += $count;
    }

    return $counts;
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("SELECT cdr.*,
        e.employee_no, e.first_name, e.last_name, e.position,
        a.name AS agency_name,
        b.name AS building_name
      FROM change_dayoff_requests cdr
      JOIN employees e ON e.id = cdr.employee_id
      JOIN agencies a ON a.id = cdr.agency_id
      JOIN buildings b ON b.id = a.building_id
      WHERE cdr.id = ?
      LIMIT 1");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function approve(int $id, int $reviewedBy, ?string $remarks = null): void {
    $row = self::find($id);

    $st = self::pdo()->prepare("UPDATE change_dayoff_requests
      SET status = 'approved',
          reviewed_by = ?,
          reviewed_at = NOW(),
          remarks = ?,
          updated_at = NOW()
      WHERE id = ?");
    $st->execute([$reviewedBy, $remarks, $id]);

    if ($row) {
      EmployeeSchedule::applyApprovedDayOff(
        (int)($row['employee_id'] ?? 0),
        (int)($row['agency_id'] ?? 0),
        (string)($row['effective_date'] ?? ''),
        (string)($row['requested_rest_days'] ?? '')
      );
    }
  }

  public static function decline(int $id, int $reviewedBy, ?string $remarks = null): void {
    $st = self::pdo()->prepare("UPDATE change_dayoff_requests
      SET status = 'declined',
          reviewed_by = ?,
          reviewed_at = NOW(),
          remarks = ?,
          updated_at = NOW()
      WHERE id = ?");
    $st->execute([$reviewedBy, $remarks, $id]);
  }
}
