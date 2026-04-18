<?php
namespace App\Models;

final class AttendanceLog extends BaseModel {
  public static function insertMany(array $rows): int {
    if (!$rows) return 0;
    $pdo = self::pdo();
    $pdo->beginTransaction();
    $st = $pdo->prepare("INSERT IGNORE INTO attendance_logs (biometrics_uid, log_time, device_ip, device_id, employee_id, created_at) VALUES (?,?,?,?,?,NOW())");
    $count = 0;
    foreach ($rows as $r) {
      $st->execute([
        $r['biometrics_uid'],
        $r['log_time'],
        $r['device_ip'],
        $r['device_id'] ?? null,
        $r['employee_id'] ?? null,
      ]);
      $count += $st->rowCount();
    }
    $pdo->commit();
    return $count;
  }

  public static function range(
    string $from,
    string $to,
    ?int $agencyId = null,
    array $buildingIds = []
  ): array {
    $pdo = self::pdo();

    if ($agencyId) {
      $st = $pdo->prepare("SELECT
          al.*,
          COALESCE(e.first_name, em.first_name) AS first_name,
          COALESCE(e.last_name, em.last_name) AS last_name,
          COALESCE(e.employee_no, em.employee_no) AS employee_no
        FROM attendance_logs al
        LEFT JOIN biometrics_devices bd ON bd.id = al.device_id
        LEFT JOIN employees e ON e.id = al.employee_id
        LEFT JOIN employee_biometrics eb
          ON e.id IS NULL
         AND al.device_id IS NOT NULL
         AND eb.device_id = al.device_id
         AND eb.biometrics_uid = al.biometrics_uid
         AND eb.is_active = 1
        LEFT JOIN employees em ON em.id = eb.employee_id
        WHERE COALESCE(e.agency_id, em.agency_id) = ?
          AND al.log_time BETWEEN ? AND ?
        ORDER BY al.log_time DESC
        LIMIT 500");
      $st->execute([$agencyId, $from . ' 00:00:00', $to . ' 23:59:59']);
      return $st->fetchAll();
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));

    if (!empty($buildingIds)) {
      $placeholders = implode(',', array_fill(0, count($buildingIds), '?'));
      $params = array_merge(
        $buildingIds,
        $buildingIds,
        [$from . ' 00:00:00', $to . ' 23:59:59']
      );

      $st = $pdo->prepare("SELECT
          al.*,
          COALESCE(e.first_name, em.first_name) AS first_name,
          COALESCE(e.last_name, em.last_name) AS last_name,
          COALESCE(e.employee_no, em.employee_no) AS employee_no
        FROM attendance_logs al
        LEFT JOIN biometrics_devices bd ON bd.id = al.device_id
        LEFT JOIN employees e ON e.id = al.employee_id
        LEFT JOIN employee_biometrics eb
          ON e.id IS NULL
         AND al.device_id IS NOT NULL
         AND eb.device_id = al.device_id
         AND eb.biometrics_uid = al.biometrics_uid
         AND eb.is_active = 1
        LEFT JOIN employees em ON em.id = eb.employee_id
        LEFT JOIN agencies a ON a.id = COALESCE(e.agency_id, em.agency_id)
        WHERE (
          bd.building_id IN ($placeholders)
          OR (
            (bd.building_id IS NULL OR bd.building_id = 0)
            AND " . Agency::buildingExistsCondition('a', count($buildingIds)) . "
          )
        )
          AND al.log_time BETWEEN ? AND ?
        ORDER BY al.log_time DESC
        LIMIT 500");
      $st->execute($params);
      return $st->fetchAll();
    }

    $st = $pdo->prepare("SELECT
        al.*,
        COALESCE(e.first_name, em.first_name) AS first_name,
        COALESCE(e.last_name, em.last_name) AS last_name,
        COALESCE(e.employee_no, em.employee_no) AS employee_no
      FROM attendance_logs al
      LEFT JOIN employees e ON e.id = al.employee_id
      LEFT JOIN employee_biometrics eb
        ON e.id IS NULL
       AND al.device_id IS NOT NULL
       AND eb.device_id = al.device_id
       AND eb.biometrics_uid = al.biometrics_uid
       AND eb.is_active = 1
      LEFT JOIN employees em ON em.id = eb.employee_id
      WHERE al.log_time BETWEEN ? AND ?
      ORDER BY al.log_time DESC
      LIMIT 500");
    $st->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
    return $st->fetchAll();
  }
}
