<?php
namespace App\Models;

final class AttendanceLog extends BaseModel {
  public static function insertMany(array $rows): int {
    if (!$rows) return 0;
    $pdo = self::pdo();
    $pdo->beginTransaction();
    $st = $pdo->prepare("INSERT IGNORE INTO attendance_logs (biometrics_uid, log_time, device_ip, created_at) VALUES (?,?,?,NOW())");
    $count = 0;
    foreach ($rows as $r) {
      $st->execute([$r['biometrics_uid'], $r['log_time'], $r['device_ip']]);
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
      $st = $pdo->prepare("SELECT al.*, e.first_name, e.last_name, e.employee_no
        FROM attendance_logs al
        JOIN employees e ON e.biometrics_uid = al.biometrics_uid
        WHERE e.agency_id = ? AND al.log_time BETWEEN ? AND ?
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
        [$from . ' 00:00:00', $to . ' 23:59:59']
      );

      $st = $pdo->prepare("SELECT al.*, e.first_name, e.last_name, e.employee_no
        FROM attendance_logs al
        JOIN employees e ON e.biometrics_uid = al.biometrics_uid
        JOIN agencies a ON a.id = e.agency_id
        WHERE a.building_id IN ($placeholders)
          AND al.log_time BETWEEN ? AND ?
        ORDER BY al.log_time DESC
        LIMIT 500");
      $st->execute($params);
      return $st->fetchAll();
    }

    $st = $pdo->prepare("SELECT al.*, e.first_name, e.last_name, e.employee_no
      FROM attendance_logs al
      LEFT JOIN employees e ON e.biometrics_uid = al.biometrics_uid
      WHERE al.log_time BETWEEN ? AND ?
      ORDER BY al.log_time DESC
      LIMIT 500");
    $st->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
    return $st->fetchAll();
  }
}