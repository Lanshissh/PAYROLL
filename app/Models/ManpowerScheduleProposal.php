<?php
namespace App\Models;

final class ManpowerScheduleProposal extends BaseModel {
  private static bool $schemaReady = false;

  private static function ensureSchema(): void {
    if (self::$schemaReady) {
      return;
    }

    self::retryOnDisconnect(static function (\PDO $pdo): void {
      $columns = [];
      $st = $pdo->query("SHOW COLUMNS FROM manpower_schedule_proposals");
      foreach ($st->fetchAll() as $row) {
        $columns[(string)($row['Field'] ?? '')] = $row;
      }

      $definitions = [
        'operation_reviewed_by' => "ALTER TABLE manpower_schedule_proposals ADD COLUMN operation_reviewed_by int(11) DEFAULT NULL AFTER reviewed_at",
        'operation_reviewed_at' => "ALTER TABLE manpower_schedule_proposals ADD COLUMN operation_reviewed_at datetime DEFAULT NULL AFTER operation_reviewed_by",
      ];

      foreach ($definitions as $column => $sql) {
        if (!isset($columns[$column])) {
          $pdo->exec($sql);
        }
      }

      if (isset($columns['status'])) {
        $currentType = (string)($columns['status']['Type'] ?? '');
        if (!str_contains($currentType, 'operation_approved')) {
          $pdo->exec("ALTER TABLE manpower_schedule_proposals MODIFY COLUMN status ENUM('draft','submitted','operation_approved','approved','rejected') NOT NULL DEFAULT 'draft'");
        }
      }
    });

    self::$schemaReady = true;
  }

  public static function all(?int $agencyId = null): array {
    self::ensureSchema();
    if ($agencyId) {
      $st = self::pdo()->prepare("
        SELECT
          msp.*,
          e.employee_no,
          e.first_name,
          e.last_name,
          a.name AS agency_name,
          req.name AS requested_by_name,
          rev.name AS reviewed_by_name,
          opr.name AS operation_reviewed_by_name
        FROM manpower_schedule_proposals msp
        JOIN employees e ON e.id = msp.employee_id
        JOIN agencies a ON a.id = msp.agency_id
        LEFT JOIN users req ON req.id = msp.requested_by
        LEFT JOIN users rev ON rev.id = msp.reviewed_by
        LEFT JOIN users opr ON opr.id = msp.operation_reviewed_by
        WHERE msp.agency_id = ?
        ORDER BY msp.id DESC
      ");
      $st->execute([$agencyId]);
      return $st->fetchAll();
    }

    return self::pdo()->query("
      SELECT
        msp.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        a.name AS agency_name,
        req.name AS requested_by_name,
        rev.name AS reviewed_by_name,
        opr.name AS operation_reviewed_by_name
      FROM manpower_schedule_proposals msp
      JOIN employees e ON e.id = msp.employee_id
      JOIN agencies a ON a.id = msp.agency_id
      LEFT JOIN users req ON req.id = msp.requested_by
      LEFT JOIN users rev ON rev.id = msp.reviewed_by
      LEFT JOIN users opr ON opr.id = msp.operation_reviewed_by
      ORDER BY msp.id DESC
    ")->fetchAll();
  }

  public static function pending(?int $agencyId = null): array {
    self::ensureSchema();
    if ($agencyId) {
      $st = self::pdo()->prepare("
        SELECT
          msp.*,
          e.employee_no,
          e.first_name,
          e.last_name,
          a.name AS agency_name,
          req.name AS requested_by_name,
          rev.name AS reviewed_by_name,
          opr.name AS operation_reviewed_by_name
        FROM manpower_schedule_proposals msp
        JOIN employees e ON e.id = msp.employee_id
        JOIN agencies a ON a.id = msp.agency_id
        LEFT JOIN users req ON req.id = msp.requested_by
        LEFT JOIN users rev ON rev.id = msp.reviewed_by
        LEFT JOIN users opr ON opr.id = msp.operation_reviewed_by
        WHERE msp.agency_id = ?
          AND msp.status IN ('draft','submitted','operation_approved')
        ORDER BY msp.id DESC
      ");
      $st->execute([$agencyId]);
      return $st->fetchAll();
    }

    return self::pdo()->query("
      SELECT
        msp.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        a.name AS agency_name,
        req.name AS requested_by_name,
        rev.name AS reviewed_by_name,
        opr.name AS operation_reviewed_by_name
      FROM manpower_schedule_proposals msp
      JOIN employees e ON e.id = msp.employee_id
      JOIN agencies a ON a.id = msp.agency_id
      LEFT JOIN users req ON req.id = msp.requested_by
      LEFT JOIN users rev ON rev.id = msp.reviewed_by
      LEFT JOIN users opr ON opr.id = msp.operation_reviewed_by
      WHERE msp.status IN ('draft','submitted','operation_approved')
      ORDER BY msp.id DESC
    ")->fetchAll();
  }

  public static function find(int $id): ?array {
    self::ensureSchema();
    $st = self::pdo()->prepare("
      SELECT
        msp.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        a.name AS agency_name,
        req.name AS requested_by_name,
        rev.name AS reviewed_by_name,
        opr.name AS operation_reviewed_by_name
      FROM manpower_schedule_proposals msp
      JOIN employees e ON e.id = msp.employee_id
      JOIN agencies a ON a.id = msp.agency_id
      LEFT JOIN users req ON req.id = msp.requested_by
      LEFT JOIN users rev ON rev.id = msp.reviewed_by
      LEFT JOIN users opr ON opr.id = msp.operation_reviewed_by
      WHERE msp.id = ?
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $d): int {
    self::ensureSchema();
    $normalized = self::normalizePayload($d);

    $st = self::pdo()->prepare("
      INSERT INTO manpower_schedule_proposals (
        employee_id,
        agency_id,
        current_position,
        proposed_position,
        current_shift_start,
        proposed_shift_start,
        current_shift_end,
        proposed_shift_end,
        current_rest_days,
        proposed_rest_days,
        effective_date,
        reason,
        status,
        requested_by,
        requested_at,
        reviewed_by,
        reviewed_at,
        remarks,
        created_at,
        updated_at
      ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()
      )
    ");

    $st->execute([
      $normalized['employee_id'],
      $normalized['agency_id'],
      $normalized['current_position'],
      $normalized['proposed_position'],
      $normalized['current_shift_start'],
      $normalized['proposed_shift_start'],
      $normalized['current_shift_end'],
      $normalized['proposed_shift_end'],
      $normalized['current_rest_days'],
      $normalized['proposed_rest_days'],
      $normalized['effective_date'],
      $normalized['reason'],
      $normalized['status'],
      $normalized['requested_by'],
      $normalized['requested_at'],
      $normalized['reviewed_by'],
      $normalized['reviewed_at'],
      $normalized['remarks'],
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $d): void {
    $existing = self::find($id);
    if (!$existing) {
      return;
    }

    $normalized = self::normalizePayload(array_merge($existing, $d));

    $st = self::pdo()->prepare("
      UPDATE manpower_schedule_proposals
      SET
        employee_id = ?,
        agency_id = ?,
        current_position = ?,
        proposed_position = ?,
        current_shift_start = ?,
        proposed_shift_start = ?,
        current_shift_end = ?,
        proposed_shift_end = ?,
        current_rest_days = ?,
        proposed_rest_days = ?,
        effective_date = ?,
        reason = ?,
        status = ?,
        requested_by = ?,
        requested_at = ?,
        reviewed_by = ?,
        reviewed_at = ?,
        operation_reviewed_by = ?,
        operation_reviewed_at = ?,
        remarks = ?,
        updated_at = NOW()
      WHERE id = ?
    ");

    $st->execute([
      $normalized['employee_id'],
      $normalized['agency_id'],
      $normalized['current_position'],
      $normalized['proposed_position'],
      $normalized['current_shift_start'],
      $normalized['proposed_shift_start'],
      $normalized['current_shift_end'],
      $normalized['proposed_shift_end'],
      $normalized['current_rest_days'],
      $normalized['proposed_rest_days'],
      $normalized['effective_date'],
      $normalized['reason'],
      $normalized['status'],
      $normalized['requested_by'],
      $normalized['requested_at'],
      $normalized['reviewed_by'],
      $normalized['reviewed_at'],
      $normalized['operation_reviewed_by'],
      $normalized['operation_reviewed_at'],
      $normalized['remarks'],
      $id,
    ]);
  }

  public static function submit(int $id, int $userId): void {
    $st = self::pdo()->prepare("
      UPDATE manpower_schedule_proposals
      SET
        status = 'submitted',
        requested_by = ?,
        requested_at = NOW(),
        remarks = NULL,
        updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$userId, $id]);
  }

  public static function operationApprove(int $id, int $reviewedBy, ?string $remarks = null): void {
    $st = self::pdo()->prepare("
      UPDATE manpower_schedule_proposals
      SET
        status = 'operation_approved',
        operation_reviewed_by = ?,
        operation_reviewed_at = NOW(),
        remarks = ?,
        updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$reviewedBy, self::normalizeNullableText($remarks), $id]);
  }

  public static function finalApprove(int $id, int $reviewedBy, ?string $remarks = null): void {
    $proposal = self::find($id);
    if (!$proposal) {
      return;
    }

    $st = self::pdo()->prepare("
      UPDATE manpower_schedule_proposals
      SET
        status = 'approved',
        reviewed_by = ?,
        reviewed_at = NOW(),
        remarks = ?,
        updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$reviewedBy, self::normalizeNullableText($remarks), $id]);

    Employee::applyApprovedScheduleProposal($proposal);
  }

  public static function reject(int $id, int $reviewedBy, ?string $remarks = null): void {
    $st = self::pdo()->prepare("
      UPDATE manpower_schedule_proposals
      SET
        status = 'rejected',
        reviewed_by = ?,
        reviewed_at = NOW(),
        remarks = ?,
        updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$reviewedBy, self::normalizeNullableText($remarks), $id]);
  }

  public static function byEmployee(int $employeeId): array {
    $st = self::pdo()->prepare("
      SELECT
        msp.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        a.name AS agency_name,
        req.name AS requested_by_name,
        rev.name AS reviewed_by_name,
        opr.name AS operation_reviewed_by_name
      FROM manpower_schedule_proposals msp
      JOIN employees e ON e.id = msp.employee_id
      JOIN agencies a ON a.id = msp.agency_id
      LEFT JOIN users req ON req.id = msp.requested_by
      LEFT JOIN users rev ON rev.id = msp.reviewed_by
      LEFT JOIN users opr ON opr.id = msp.operation_reviewed_by
      WHERE msp.employee_id = ?
      ORDER BY msp.id DESC
    ");
    $st->execute([$employeeId]);
    return $st->fetchAll();
  }

  public static function canEdit(array $proposal): bool {
    return in_array((string)($proposal['status'] ?? 'draft'), ['draft', 'submitted'], true);
  }

  public static function canOperationApprove(array $proposal): bool {
    return (string)($proposal['status'] ?? '') === 'submitted';
  }

  public static function canFinalApprove(array $proposal): bool {
    return (string)($proposal['status'] ?? '') === 'operation_approved';
  }

  public static function agencyCategory(array $proposal): string {
    return strtolower(trim((string)($proposal['agency_category'] ?? 'housekeeping')));
  }

  public static function stageLabel(string $status): string {
    return match ($status) {
      'draft' => 'Draft',
      'submitted' => 'Submitted',
      'operation_approved' => 'Operation Approved',
      'approved' => 'Fully Approved',
      'rejected' => 'Rejected',
      default => 'Draft',
    };
  }

  private static function normalizePayload(array $d): array {
    $status = strtolower(trim((string)($d['status'] ?? 'draft')));
    if (!in_array($status, ['draft', 'submitted', 'operation_approved', 'approved', 'rejected'], true)) {
      $status = 'draft';
    }

    return [
      'employee_id' => (int)($d['employee_id'] ?? 0),
      'agency_id' => (int)($d['agency_id'] ?? 0),
      'current_position' => self::normalizeNullableText($d['current_position'] ?? null),
      'proposed_position' => self::normalizeNullableText($d['proposed_position'] ?? null),
      'current_shift_start' => self::normalizeTimeOrNull($d['current_shift_start'] ?? null),
      'proposed_shift_start' => self::normalizeTimeOrNull($d['proposed_shift_start'] ?? null),
      'current_shift_end' => self::normalizeTimeOrNull($d['current_shift_end'] ?? null),
      'proposed_shift_end' => self::normalizeTimeOrNull($d['proposed_shift_end'] ?? null),
      'current_rest_days' => self::normalizeNullableText($d['current_rest_days'] ?? null),
      'proposed_rest_days' => self::normalizeNullableText($d['proposed_rest_days'] ?? null),
      'effective_date' => self::normalizeDateOrNull($d['effective_date'] ?? null),
      'reason' => self::normalizeNullableText($d['reason'] ?? null),
      'status' => $status,
      'requested_by' => !empty($d['requested_by']) ? (int)$d['requested_by'] : null,
      'requested_at' => self::normalizeDateTimeOrNull($d['requested_at'] ?? null),
      'reviewed_by' => !empty($d['reviewed_by']) ? (int)$d['reviewed_by'] : null,
      'reviewed_at' => self::normalizeDateTimeOrNull($d['reviewed_at'] ?? null),
      'operation_reviewed_by' => !empty($d['operation_reviewed_by']) ? (int)$d['operation_reviewed_by'] : null,
      'operation_reviewed_at' => self::normalizeDateTimeOrNull($d['operation_reviewed_at'] ?? null),
      'remarks' => self::normalizeNullableText($d['remarks'] ?? null),
    ];
  }

  private static function normalizeNullableText($value): ?string {
    if ($value === null) {
      return null;
    }

    $value = trim((string)$value);
    return $value === '' ? null : $value;
  }

  private static function normalizeTimeOrNull($value): ?string {
    if (!is_string($value)) {
      return null;
    }

    $value = trim($value);
    if ($value === '') {
      return null;
    }

    return preg_match('/^\d{2}:\d{2}$/', $value) ? $value : null;
  }

  private static function normalizeDateOrNull($value): ?string {
    if (!is_string($value)) {
      return null;
    }

    $value = trim($value);
    if ($value === '') {
      return null;
    }

    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
  }

  private static function normalizeDateTimeOrNull($value): ?string {
    if (!is_string($value)) {
      return null;
    }

    $value = trim($value);
    if ($value === '') {
      return null;
    }

    return preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value) ? $value : null;
  }
}
