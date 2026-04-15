<?php
namespace App\Models;

final class ManpowerPostingRequest extends BaseModel {

  public static function all(): array {
    return self::pdo()->query("
      SELECT
        mpr.*,
        a.name AS agency_name,
        sub.name AS submitted_by_name,
        op.name AS operator_reviewed_by_name,
        bh.name AS bu_head_reviewed_by_name,
        e.employee_no AS approved_employee_no
      FROM manpower_posting_requests mpr
      JOIN agencies a ON a.id = mpr.agency_id
      LEFT JOIN users sub ON sub.id = mpr.submitted_by
      LEFT JOIN users op ON op.id = mpr.operator_reviewed_by
      LEFT JOIN users bh ON bh.id = mpr.bu_head_reviewed_by
      LEFT JOIN employees e ON e.id = mpr.approved_employee_id
      ORDER BY mpr.id DESC
    ")->fetchAll();
  }

  public static function pendingQueue(): array {
    return self::pdo()->query("
      SELECT
        mpr.*,
        a.name AS agency_name,
        sub.name AS submitted_by_name,
        op.name AS operator_reviewed_by_name,
        bh.name AS bu_head_reviewed_by_name,
        e.employee_no AS approved_employee_no
      FROM manpower_posting_requests mpr
      JOIN agencies a ON a.id = mpr.agency_id
      LEFT JOIN users sub ON sub.id = mpr.submitted_by
      LEFT JOIN users op ON op.id = mpr.operator_reviewed_by
      LEFT JOIN users bh ON bh.id = mpr.bu_head_reviewed_by
      LEFT JOIN employees e ON e.id = mpr.approved_employee_id
      WHERE mpr.status IN ('pending_operator', 'pending_bu_head')
      ORDER BY mpr.id DESC
    ")->fetchAll();
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("
      SELECT
        mpr.*,
        a.name AS agency_name,
        sub.name AS submitted_by_name,
        op.name AS operator_reviewed_by_name,
        bh.name AS bu_head_reviewed_by_name,
        e.employee_no AS approved_employee_no
      FROM manpower_posting_requests mpr
      JOIN agencies a ON a.id = mpr.agency_id
      LEFT JOIN users sub ON sub.id = mpr.submitted_by
      LEFT JOIN users op ON op.id = mpr.operator_reviewed_by
      LEFT JOIN users bh ON bh.id = mpr.bu_head_reviewed_by
      LEFT JOIN employees e ON e.id = mpr.approved_employee_id
      WHERE mpr.id = ?
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $data): int {
    $st = self::pdo()->prepare("
      INSERT INTO manpower_posting_requests (
        agency_id,
        first_name,
        last_name,
        position,
        daily_rate,
        hourly_rate,
        biometrics_uid,
        status,
        submitted_by,
        submitted_at,
        remarks,
        created_at,
        updated_at
      ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, 'pending_operator', ?, NOW(), ?, NOW(), NOW()
      )
    ");
    $st->execute([
      (int)($data['agency_id'] ?? 0),
      trim((string)($data['first_name'] ?? '')),
      trim((string)($data['last_name'] ?? '')),
      trim((string)($data['position'] ?? '')),
      max(0, (float)($data['daily_rate'] ?? 0)),
      max(0, (float)($data['hourly_rate'] ?? 0)),
      self::normalizeNullableText($data['biometrics_uid'] ?? null),
      (int)($data['submitted_by'] ?? 0),
      self::normalizeNullableText($data['remarks'] ?? null),
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  public static function markOperatorApproved(int $id, int $userId, ?string $remarks = null): int {
    $st = self::pdo()->prepare("
      UPDATE manpower_posting_requests
      SET
        status = 'pending_bu_head',
        operator_reviewed_by = ?,
        operator_reviewed_at = NOW(),
        remarks = ?,
        updated_at = NOW()
      WHERE id = ?
        AND status = 'pending_operator'
    ");
    $st->execute([$userId, self::normalizeNullableText($remarks), $id]);
    return $st->rowCount();
  }

  public static function markBuHeadApproved(int $id, int $userId, int $employeeId, ?string $remarks = null): int {
    $st = self::pdo()->prepare("
      UPDATE manpower_posting_requests
      SET
        status = 'approved',
        bu_head_reviewed_by = ?,
        bu_head_reviewed_at = NOW(),
        approved_employee_id = ?,
        remarks = ?,
        updated_at = NOW()
      WHERE id = ?
        AND status = 'pending_bu_head'
    ");
    $st->execute([$userId, $employeeId, self::normalizeNullableText($remarks), $id]);
    return $st->rowCount();
  }

  public static function reject(int $id, int $userId, string $role, ?string $remarks = null): void {
    $remarks = self::normalizeNullableText($remarks);
    if ($role === 'operator') {
      $st = self::pdo()->prepare("
        UPDATE manpower_posting_requests
        SET
          status = 'rejected',
          operator_reviewed_by = ?,
          operator_reviewed_at = NOW(),
          remarks = ?,
          updated_at = NOW()
        WHERE id = ?
      ");
      $st->execute([$userId, $remarks, $id]);
      return;
    }

    $st = self::pdo()->prepare("
      UPDATE manpower_posting_requests
      SET
        status = 'rejected',
        bu_head_reviewed_by = ?,
        bu_head_reviewed_at = NOW(),
        remarks = ?,
        updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$userId, $remarks, $id]);
  }

  public static function stageLabel(string $status): string {
    return match ($status) {
      'pending_operator' => 'Pending Operator Approval',
      'pending_bu_head' => 'Pending BU Head Approval',
      'approved' => 'Approved',
      'rejected' => 'Rejected',
      default => 'Pending Operator Approval',
    };
  }

  private static function normalizeNullableText($value): ?string {
    if ($value === null) {
      return null;
    }

    $value = trim((string)$value);
    return $value === '' ? null : $value;
  }
}
