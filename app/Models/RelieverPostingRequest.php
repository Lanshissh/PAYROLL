<?php
namespace App\Models;

final class RelieverPostingRequest extends BaseModel {
  private static bool $relieverEmployeeColumnReady = false;

  // ✅ NEW: Generic create method (used by AttendanceController)
  public static function create(array $data): int {
    self::ensureRelieverEmployeeColumn();

    $employeeId = (int)($data['employee_id'] ?? 0);
    $relieverEmployeeId = (int)($data['reliever_employee_id'] ?? 0);
    $agencyId = (int)($data['agency_id'] ?? 0);
    $dutyDate = trim((string)($data['duty_date'] ?? ''));
    $relieverName = trim((string)($data['reliever_name'] ?? ''));
    $relieverContact = trim((string)($data['reliever_contact'] ?? ''));
    $remarks = trim((string)($data['remarks'] ?? ''));

    if ($employeeId <= 0 || $agencyId <= 0 || $dutyDate === '' || $relieverName === '' || $relieverContact === '') {
      return 0;
    }

    $st = self::pdo()->prepare("INSERT INTO reliever_posting_requests
      (
        employee_id,
        reliever_employee_id,
        agency_id,
        duty_date,
        reliever_name,
        reliever_contact,
        reason,
        status,
        remarks,
        reviewed_by,
        reviewed_at,
        created_at,
        updated_at
      )
      VALUES
      (?,?,?,?,?,?,?,'pending',?,NULL,NULL,NOW(),NOW())");

    $st->execute([
      $employeeId,
      $relieverEmployeeId > 0 ? $relieverEmployeeId : null,
      $agencyId,
      $dutyDate,
      $relieverName,
      $relieverContact,
      $remarks, // reason (mapped)
      $remarks  // remarks
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  // EXISTING (kept for compatibility if used elsewhere)
  public static function createEmployeeRequest(array $data): int {
    self::ensureRelieverEmployeeColumn();

    $employeeId = (int)($data['employee_id'] ?? 0);
    $relieverEmployeeId = (int)($data['reliever_employee_id'] ?? 0);
    $agencyId = (int)($data['agency_id'] ?? 0);
    $dutyDate = trim((string)($data['duty_date'] ?? ''));
    $relieverName = trim((string)($data['reliever_name'] ?? ''));
    $relieverContact = trim((string)($data['reliever_contact'] ?? ''));
    $reason = trim((string)($data['reason'] ?? ''));

    if ($employeeId <= 0 || $agencyId <= 0 || $dutyDate === '' || $relieverName === '' || $relieverContact === '' || $reason === '') {
      return 0;
    }

    $st = self::pdo()->prepare("INSERT INTO reliever_posting_requests
      (
        employee_id,
        reliever_employee_id,
        agency_id,
        duty_date,
        reliever_name,
        reliever_contact,
        reason,
        status,
        remarks,
        reviewed_by,
        reviewed_at,
        created_at,
        updated_at
      )
      VALUES
      (?,?,?,?,?,?,?,'pending',NULL,NULL,NULL,NOW(),NOW())");

    $st->execute([
      $employeeId,
      $relieverEmployeeId > 0 ? $relieverEmployeeId : null,
      $agencyId,
      $dutyDate,
      $relieverName,
      $relieverContact,
      $reason
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  public static function byEmployee(int $employeeId): array {
    self::ensureRelieverEmployeeColumn();

    $st = self::pdo()->prepare("SELECT rpr.*,
        e.employee_no, e.first_name, e.last_name, e.position
      FROM reliever_posting_requests rpr
      JOIN employees e ON e.id = rpr.employee_id
      WHERE rpr.employee_id = ?
      ORDER BY rpr.id DESC
      LIMIT 200");
    $st->execute([$employeeId]);
    return $st->fetchAll();
  }

  public static function list(array $opts = []): array {
    self::ensureRelieverEmployeeColumn();

    $agencyId = $opts['agency_id'] ?? null;
    $buildingIds = $opts['building_ids'] ?? [];
    $status = $opts['status'] ?? null;
    $from = trim((string)($opts['from'] ?? ''));
    $to = trim((string)($opts['to'] ?? ''));

    $sql = "SELECT rpr.*,
        e.employee_no, e.first_name, e.last_name, e.position,
        re.employee_no AS reliever_employee_no,
        CONCAT(TRIM(COALESCE(re.first_name, '')), ' ', TRIM(COALESCE(re.last_name, ''))) AS reliever_employee_name,
        a.name AS agency_name,
        b.name AS building_name,
        reviewer.name AS reviewed_by_name
      FROM reliever_posting_requests rpr
      JOIN employees e ON e.id = rpr.employee_id
      LEFT JOIN employees re ON re.id = rpr.reliever_employee_id
      JOIN agencies a ON a.id = rpr.agency_id
      JOIN buildings b ON b.id = a.building_id
      LEFT JOIN users reviewer ON reviewer.id = rpr.reviewed_by
      WHERE 1=1";
    $params = [];

    if ($agencyId) {
      $sql .= " AND rpr.agency_id = ?";
      $params[] = (int)$agencyId;
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (!empty($buildingIds)) {
      $sql .= " AND " . Agency::buildingExistsCondition('a', count($buildingIds));
      $params = array_merge($params, $buildingIds);
    }

    if ($from !== '') {
      $sql .= " AND rpr.duty_date >= ?";
      $params[] = $from;
    }

    if ($to !== '') {
      $sql .= " AND rpr.duty_date <= ?";
      $params[] = $to;
    }

    if ($status) {
      $sql .= " AND rpr.status = ?";
      $params[] = $status;
    }

    $sql .= " ORDER BY rpr.id DESC LIMIT 500";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function statusCounts(array $opts = []): array {
    self::ensureRelieverEmployeeColumn();

    $agencyId = $opts['agency_id'] ?? null;
    $buildingIds = $opts['building_ids'] ?? [];
    $from = trim((string)($opts['from'] ?? ''));
    $to = trim((string)($opts['to'] ?? ''));

    $sql = "SELECT rpr.status, COUNT(*) AS request_count
      FROM reliever_posting_requests rpr
      JOIN agencies a ON a.id = rpr.agency_id
      WHERE 1=1";
    $params = [];

    if ($agencyId) {
      $sql .= " AND rpr.agency_id = ?";
      $params[] = (int)$agencyId;
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (!empty($buildingIds)) {
      $sql .= " AND " . Agency::buildingExistsCondition('a', count($buildingIds));
      $params = array_merge($params, $buildingIds);
    }

    if ($from !== '') {
      $sql .= " AND rpr.duty_date >= ?";
      $params[] = $from;
    }

    if ($to !== '') {
      $sql .= " AND rpr.duty_date <= ?";
      $params[] = $to;
    }

    $sql .= " GROUP BY rpr.status";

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

  public static function liveState(array $opts = [], ?string $status = null): array {
    self::ensureRelieverEmployeeColumn();

    $scope = self::aggregateLiveState($opts);
    $visibleOpts = $opts;
    $status = trim((string)$status);

    if ($status !== '') {
      $visibleOpts['status'] = $status;
    } else {
      unset($visibleOpts['status']);
    }

    $visible = self::aggregateLiveState($visibleOpts);

    return [
      'total' => (int)($scope['total'] ?? 0),
      'pending' => (int)($scope['pending'] ?? 0),
      'approved' => (int)($scope['approved'] ?? 0),
      'declined' => (int)($scope['declined'] ?? 0),
      'scope_updated_ts' => (int)($scope['updated_ts'] ?? 0),
      'scope_latest_id' => (int)($scope['latest_id'] ?? 0),
      'visible_count' => (int)($visible['total'] ?? 0),
      'visible_updated_ts' => (int)($visible['updated_ts'] ?? 0),
      'visible_latest_id' => (int)($visible['latest_id'] ?? 0),
      'status' => $status,
    ];
  }

  private static function aggregateLiveState(array $opts = []): array {
    self::ensureRelieverEmployeeColumn();

    $agencyId = $opts['agency_id'] ?? null;
    $buildingIds = $opts['building_ids'] ?? [];
    $status = $opts['status'] ?? null;
    $from = trim((string)($opts['from'] ?? ''));
    $to = trim((string)($opts['to'] ?? ''));

    $sql = "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN rpr.status = 'pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN rpr.status = 'approved' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN rpr.status = 'declined' THEN 1 ELSE 0 END) AS declined,
        COALESCE(MAX(UNIX_TIMESTAMP(COALESCE(rpr.updated_at, rpr.created_at))), 0) AS updated_ts,
        COALESCE(MAX(rpr.id), 0) AS latest_id
      FROM reliever_posting_requests rpr
      JOIN agencies a ON a.id = rpr.agency_id
      WHERE 1=1";
    $params = [];

    if ($agencyId) {
      $sql .= " AND rpr.agency_id = ?";
      $params[] = (int)$agencyId;
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (!empty($buildingIds)) {
      $sql .= " AND " . Agency::buildingExistsCondition('a', count($buildingIds));
      $params = array_merge($params, $buildingIds);
    }

    if ($from !== '') {
      $sql .= " AND rpr.duty_date >= ?";
      $params[] = $from;
    }

    if ($to !== '') {
      $sql .= " AND rpr.duty_date <= ?";
      $params[] = $to;
    }

    if ($status) {
      $sql .= " AND rpr.status = ?";
      $params[] = $status;
    }

    $st = self::pdo()->prepare($sql);
    $st->execute($params);

    return $st->fetch() ?: [
      'total' => 0,
      'pending' => 0,
      'approved' => 0,
      'declined' => 0,
      'updated_ts' => 0,
      'latest_id' => 0,
    ];
  }

  public static function find(int $id): ?array {
    self::ensureRelieverEmployeeColumn();

    $st = self::pdo()->prepare("SELECT rpr.*,
        e.employee_no, e.first_name, e.last_name, e.position,
        re.employee_no AS reliever_employee_no,
        CONCAT(TRIM(COALESCE(re.first_name, '')), ' ', TRIM(COALESCE(re.last_name, ''))) AS reliever_employee_name,
        a.name AS agency_name,
        b.name AS building_name,
        reviewer.name AS reviewed_by_name
      FROM reliever_posting_requests rpr
      JOIN employees e ON e.id = rpr.employee_id
      LEFT JOIN employees re ON re.id = rpr.reliever_employee_id
      JOIN agencies a ON a.id = rpr.agency_id
      JOIN buildings b ON b.id = a.building_id
      LEFT JOIN users reviewer ON reviewer.id = rpr.reviewed_by
      WHERE rpr.id = ?
      LIMIT 1");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function ensureRelieverEmployeeColumn(): void {
    if (self::$relieverEmployeeColumnReady) {
      return;
    }

    $pdo = self::pdo();
    $st = $pdo->query("SHOW COLUMNS FROM reliever_posting_requests LIKE " . $pdo->quote('reliever_employee_id'));
    if (!$st || !$st->fetch()) {
      $pdo->exec("ALTER TABLE reliever_posting_requests ADD COLUMN reliever_employee_id int(11) DEFAULT NULL AFTER employee_id");
    }

    self::$relieverEmployeeColumnReady = true;
  }

  public static function approve(int $id, int $reviewedBy, ?string $remarks = null): void {
    $row = self::find($id);

    $st = self::pdo()->prepare("UPDATE reliever_posting_requests
      SET status = 'approved',
          reviewed_by = ?,
          reviewed_at = NOW(),
          remarks = ?,
          updated_at = NOW()
      WHERE id = ?");
    $st->execute([$reviewedBy, $remarks, $id]);

    if ($row) {
      EmployeeSchedule::applyApprovedReliever(
        (int)($row['employee_id'] ?? 0),
        (int)($row['agency_id'] ?? 0),
        (string)($row['duty_date'] ?? ''),
        (int)($row['reliever_employee_id'] ?? 0),
        (string)($row['reliever_name'] ?? ''),
        (string)($row['reliever_contact'] ?? ''),
        $id
      );
    }
  }

  public static function decline(int $id, int $reviewedBy, ?string $remarks = null): void {
    $st = self::pdo()->prepare("UPDATE reliever_posting_requests
      SET status = 'declined',
          reviewed_by = ?,
          reviewed_at = NOW(),
          remarks = ?,
          updated_at = NOW()
      WHERE id = ?");
    $st->execute([$reviewedBy, $remarks, $id]);
  }
}
