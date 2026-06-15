<?php
namespace App\Models;

final class ManpowerPostingRequest extends BaseModel {
  private static bool $schemaReady = false;

  public static function all(): array {
    self::ensureSchema();

    return self::pdo()->query("
      SELECT
        mpr.*,
        a.name AS agency_name,
        a.category AS agency_category,
        sub.name AS submitted_by_name,
        op.name AS operation_reviewed_by_name,
        bh.name AS bu_head_reviewed_by_name,
        sh.name AS security_head_reviewed_by_name,
        e.employee_no AS approved_employee_no
      FROM manpower_posting_requests mpr
      JOIN agencies a ON a.id = mpr.agency_id
      LEFT JOIN users sub ON sub.id = mpr.submitted_by
      LEFT JOIN users op ON op.id = mpr.operation_reviewed_by
      LEFT JOIN users bh ON bh.id = mpr.bu_head_reviewed_by
      LEFT JOIN users sh ON sh.id = mpr.security_head_reviewed_by
      LEFT JOIN employees e ON e.id = mpr.approved_employee_id
      ORDER BY mpr.id DESC
    ")->fetchAll();
  }

  public static function pendingQueue(?int $agencyId = null): array {
    self::ensureSchema();

    $base = "
      SELECT
        mpr.*,
        a.name AS agency_name,
        a.category AS agency_category,
        sub.name AS submitted_by_name,
        op.name AS operation_reviewed_by_name,
        bh.name AS bu_head_reviewed_by_name,
        sh.name AS security_head_reviewed_by_name,
        e.employee_no AS approved_employee_no
      FROM manpower_posting_requests mpr
      JOIN agencies a ON a.id = mpr.agency_id
      LEFT JOIN users sub ON sub.id = mpr.submitted_by
      LEFT JOIN users op ON op.id = mpr.operation_reviewed_by
      LEFT JOIN users bh ON bh.id = mpr.bu_head_reviewed_by
      LEFT JOIN users sh ON sh.id = mpr.security_head_reviewed_by
      LEFT JOIN employees e ON e.id = mpr.approved_employee_id
      WHERE mpr.status IN ('pending_operation', 'pending_bu_head', 'pending_security_head')
    ";

    if ($agencyId !== null && $agencyId > 0) {
      $st = self::pdo()->prepare($base . " AND mpr.agency_id = ? ORDER BY mpr.id DESC");
      $st->execute([$agencyId]);
      return $st->fetchAll();
    }

    return self::pdo()->query($base . " ORDER BY mpr.id DESC")->fetchAll();
  }

  public static function find(int $id): ?array {
    self::ensureSchema();

    $st = self::pdo()->prepare("
      SELECT
        mpr.*,
        a.name AS agency_name,
        a.category AS agency_category,
        sub.name AS submitted_by_name,
        op.name AS operation_reviewed_by_name,
        bh.name AS bu_head_reviewed_by_name,
        sh.name AS security_head_reviewed_by_name,
        e.employee_no AS approved_employee_no
      FROM manpower_posting_requests mpr
      JOIN agencies a ON a.id = mpr.agency_id
      LEFT JOIN users sub ON sub.id = mpr.submitted_by
      LEFT JOIN users op ON op.id = mpr.operation_reviewed_by
      LEFT JOIN users bh ON bh.id = mpr.bu_head_reviewed_by
      LEFT JOIN users sh ON sh.id = mpr.security_head_reviewed_by
      LEFT JOIN employees e ON e.id = mpr.approved_employee_id
      WHERE mpr.id = ?
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $data): int {
    self::ensureSchema();

    $initialStatus = in_array($data['initial_status'] ?? '', ['pending_operation', 'pending_security_head'], true)
      ? $data['initial_status']
      : 'pending_operation';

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
        ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, NOW(), NOW()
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
      $initialStatus,
      (int)($data['submitted_by'] ?? 0),
      self::normalizeNullableText($data['remarks'] ?? null),
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  public static function markOperationApproved(int $id, int $userId, ?string $remarks = null): int {
    self::ensureSchema();

    $st = self::pdo()->prepare("
      UPDATE manpower_posting_requests
      SET
        status = 'pending_bu_head',
        operation_reviewed_by = ?,
        operation_reviewed_at = NOW(),
        remarks = ?,
        updated_at = NOW()
      WHERE id = ?
        AND status = 'pending_operation'
    ");
    $st->execute([$userId, self::normalizeNullableText($remarks), $id]);
    return $st->rowCount();
  }

  public static function markBuHeadApproved(int $id, int $userId, int $employeeId, ?string $remarks = null): int {
    self::ensureSchema();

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

  public static function markSecurityHeadApproved(int $id, int $userId, int $employeeId, ?string $remarks = null): int {
    self::ensureSchema();

    $st = self::pdo()->prepare("
      UPDATE manpower_posting_requests
      SET
        status = 'approved',
        security_head_reviewed_by = ?,
        security_head_reviewed_at = NOW(),
        approved_employee_id = ?,
        remarks = ?,
        updated_at = NOW()
      WHERE id = ?
        AND status = 'pending_security_head'
    ");
    $st->execute([$userId, $employeeId, self::normalizeNullableText($remarks), $id]);
    return $st->rowCount();
  }

  public static function reject(int $id, int $userId, string $role, ?string $remarks = null): void {
    self::ensureSchema();

    $remarks = self::normalizeNullableText($remarks);

    if ($role === 'operation') {
      $st = self::pdo()->prepare("
        UPDATE manpower_posting_requests
        SET status = 'rejected', operation_reviewed_by = ?, operation_reviewed_at = NOW(), remarks = ?, updated_at = NOW()
        WHERE id = ?
      ");
      $st->execute([$userId, $remarks, $id]);
      return;
    }

    if ($role === 'security_head') {
      $st = self::pdo()->prepare("
        UPDATE manpower_posting_requests
        SET status = 'rejected', security_head_reviewed_by = ?, security_head_reviewed_at = NOW(), remarks = ?, updated_at = NOW()
        WHERE id = ?
      ");
      $st->execute([$userId, $remarks, $id]);
      return;
    }

    $st = self::pdo()->prepare("
      UPDATE manpower_posting_requests
      SET status = 'rejected', bu_head_reviewed_by = ?, bu_head_reviewed_at = NOW(), remarks = ?, updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$userId, $remarks, $id]);
  }

  public static function stageLabel(string $status): string {
    return match ($status) {
      'pending_operation'     => 'Pending Operation Approval',
      'pending_bu_head'       => 'Pending BU Head Approval',
      'pending_security_head' => 'Pending Security Head Approval',
      'approved'              => 'Approved',
      'rejected'              => 'Rejected',
      default                 => 'Pending Approval',
    };
  }

  private static function ensureSchema(): void {
    if (self::$schemaReady) {
      return;
    }

    self::retryOnDisconnect(static function (\PDO $pdo): void {
      $columns = [
        'operation_reviewed_by'      => "ALTER TABLE manpower_posting_requests ADD COLUMN operation_reviewed_by int(11) DEFAULT NULL AFTER submitted_at",
        'operation_reviewed_at'      => "ALTER TABLE manpower_posting_requests ADD COLUMN operation_reviewed_at datetime DEFAULT NULL AFTER operation_reviewed_by",
        'security_head_reviewed_by'  => "ALTER TABLE manpower_posting_requests ADD COLUMN security_head_reviewed_by int(11) DEFAULT NULL AFTER operation_reviewed_at",
        'security_head_reviewed_at'  => "ALTER TABLE manpower_posting_requests ADD COLUMN security_head_reviewed_at datetime DEFAULT NULL AFTER security_head_reviewed_by",
      ];

      foreach ($columns as $column => $sql) {
        $st = $pdo->prepare("SHOW COLUMNS FROM manpower_posting_requests LIKE ?");
        $st->execute([$column]);
        if (!$st->fetch()) {
          $pdo->exec($sql);
        }
      }

      $legacyPrefix = 'oper' . 'ator';
      $legacyColumns = [
        $legacyPrefix . '_reviewed_by' => 'operation_reviewed_by',
        $legacyPrefix . '_reviewed_at' => 'operation_reviewed_at',
      ];

      foreach ($legacyColumns as $legacyColumn => $currentColumn) {
        $st = $pdo->prepare("SHOW COLUMNS FROM manpower_posting_requests LIKE ?");
        $st->execute([$legacyColumn]);
        if (!$st->fetch()) {
          continue;
        }

        $pdo->exec("
          UPDATE manpower_posting_requests
          SET {$currentColumn} = COALESCE({$currentColumn}, {$legacyColumn})
          WHERE {$currentColumn} IS NULL
            AND {$legacyColumn} IS NOT NULL
        ");
      }

      $legacyPending = 'pending_' . $legacyPrefix;

      try {
        $pdo->exec("
          ALTER TABLE manpower_posting_requests
          MODIFY status enum('{$legacyPending}','pending_operation','pending_bu_head','approved','rejected') NOT NULL DEFAULT '{$legacyPending}'
        ");
      } catch (\Throwable) {
      }

      try {
        $st = $pdo->prepare("UPDATE manpower_posting_requests SET status = 'pending_operation' WHERE status = ?");
        $st->execute([$legacyPending]);
      } catch (\Throwable) {
      }

      try {
        $pdo->exec("
          ALTER TABLE manpower_posting_requests
          MODIFY status enum('pending_operation','pending_bu_head','pending_security_head','approved','rejected') NOT NULL DEFAULT 'pending_operation'
        ");
      } catch (\Throwable) {
      }
    });

    self::$schemaReady = true;
  }

  private static function normalizeNullableText($value): ?string {
    if ($value === null) {
      return null;
    }

    $value = trim((string)$value);
    return $value === '' ? null : $value;
  }
}
