<?php
namespace App\Models;

final class PayrollRun extends BaseModel {

  private const ALLOWED_STATUSES = [
    'draft',
    'agency_submitted',
    'operator_approved',
    'finance_approved',
    'bu_head_approved',
    'treasury_released',
  ];

  public static function all(?int $agencyId = null, ?string $role = null, array $buildingIds = []): array {
    $pdo = self::pdo();

    if ($role === 'agency' && $agencyId) {
      $st = $pdo->prepare("SELECT pr.*, a.name AS agency_name, b.name AS building_name
        FROM payroll_runs pr
        JOIN agencies a ON a.id = pr.agency_id
        JOIN buildings b ON b.id = a.building_id
        WHERE pr.agency_id = ?
        ORDER BY pr.id DESC");
      $st->execute([$agencyId]);
      return $st->fetchAll();
    }

    if (in_array($role, ['operator', 'finance', 'bu_head', 'treasury'], true)) {
      $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));

      if (empty($buildingIds)) {
        return [];
      }

      $placeholders = implode(',', array_fill(0, count($buildingIds), '?'));

      $st = $pdo->prepare("
          SELECT pr.*, a.name AS agency_name, b.name AS building_name, b.id AS building_id
          FROM payroll_runs pr
          JOIN agencies a ON a.id = pr.agency_id
          JOIN buildings b ON b.id = a.building_id
          WHERE a.building_id IN ($placeholders)
          ORDER BY pr.id DESC
      ");
      $st->execute($buildingIds);
      return $st->fetchAll();
    }

    return $pdo->query("SELECT pr.*, a.name AS agency_name, b.name AS building_name
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      JOIN buildings b ON b.id = a.building_id
      ORDER BY pr.id DESC")->fetchAll();
  }

  public static function byEmployee(int $employeeId, bool $onlyFinalized = true): array {
    $pdo = self::pdo();

    $sql = "SELECT DISTINCT pr.*, a.name AS agency_name, b.name AS building_name
      FROM payroll_runs pr
      JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      JOIN agencies a ON a.id = pr.agency_id
      JOIN buildings b ON b.id = a.building_id
      WHERE pi.employee_id = ?";

    if ($onlyFinalized) {
      $sql .= " AND pr.status = 'treasury_released'";
    }

    $sql .= " ORDER BY pr.id DESC";

    $st = $pdo->prepare($sql);
    $st->execute([$employeeId]);
    return $st->fetchAll();
  }

  public static function create(array $d): int {
    $st = self::pdo()->prepare("INSERT INTO payroll_runs
      (agency_id, cutoff_start, cutoff_end, status, created_by, created_at, updated_at)
      VALUES (?,?,?,?,?,NOW(),NOW())");
    $st->execute([
      $d['agency_id'],
      $d['cutoff_start'],
      $d['cutoff_end'],
      'draft',
      $d['created_by']
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  public static function find(int $id): ?array {
      $st = self::pdo()->prepare("
          SELECT pr.*, a.name AS agency_name, b.name AS building_name, b.id AS building_id
          FROM payroll_runs pr
          JOIN agencies a ON a.id = pr.agency_id
          JOIN buildings b ON b.id = a.building_id
          WHERE pr.id = ?
          LIMIT 1
      ");
      $st->execute([$id]);
      $row = $st->fetch();
      return $row ?: null;
  }

  public static function findByAgencyAndCutoff(int $agencyId, string $cutoffStart, string $cutoffEnd): ?array {
    $st = self::pdo()->prepare("SELECT pr.*, a.name AS agency_name, b.name AS building_name
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      JOIN buildings b ON b.id = a.building_id
      WHERE pr.agency_id = ? AND pr.cutoff_start = ? AND pr.cutoff_end = ?
      ORDER BY pr.id DESC
      LIMIT 1");
    $st->execute([$agencyId, $cutoffStart, $cutoffEnd]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function setStatus(int $id, string $status): void {
    if (!self::isValidStatus($status)) {
      $status = 'draft';
    }

    $st = self::pdo()->prepare("UPDATE payroll_runs
      SET status = ?, updated_at = NOW()
      WHERE id = ?");
    $st->execute([$status, $id]);
  }

  public static function isValidStatus(string $status): bool {
    return in_array($status, self::ALLOWED_STATUSES, true);
  }

  public static function allowedStatuses(): array {
    return self::ALLOWED_STATUSES;
  }

  public static function nextStatus(string $status): ?string {
    return match ($status) {
      'draft' => 'agency_submitted',
      'agency_submitted' => 'operator_approved',
      'operator_approved' => 'finance_approved',
      'finance_approved' => 'bu_head_approved',
      'bu_head_approved' => 'treasury_released',
      default => null,
    };
  }

  public static function canTransition(string $from, string $to): bool {
    return self::nextStatus($from) === $to;
  }

  public static function stageRank(string $status): int {
    return match ($status) {
      'draft' => 0,
      'agency_submitted' => 1,
      'operator_approved' => 2,
      'finance_approved' => 3,
      'bu_head_approved' => 4,
      'treasury_released' => 5,
      default => 0,
    };
  }

  public static function isReleased(string $status): bool {
    return $status === 'treasury_released';
  }

  public static function stageLabel(string $status): string {
    return match ($status) {
      'draft' => 'Draft',
      'agency_submitted' => 'Submitted by Agency',
      'operator_approved' => 'Approved by Operator',
      'finance_approved' => 'Approved by Finance',
      'bu_head_approved' => 'Approved by BU Head',
      'treasury_released' => 'Released by Treasury / Ready for Payment',
      default => 'Draft',
    };
  }
}