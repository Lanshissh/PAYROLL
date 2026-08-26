<?php
namespace App\Models;

use RuntimeException;

final class PositionApprovalRequest extends BaseModel {
  private static bool $tableReady = false;
  private static bool $requestTableReady = false;

  public static function ensureTable(): void {
    if (self::$tableReady) {
      return;
    }

    $pdo = self::pdo();
    $pdo->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER multiplier_profile_id
    ");

    $pdo->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS agency_id INT NULL AFTER id
    ");

    $pdo->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS regular_hours_per_day DECIMAL(5,2) NOT NULL DEFAULT 8.00 AFTER monthly_no_of_days
    ");

    $pdo->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS auto_deduct_unpaid_break TINYINT(1) NOT NULL DEFAULT 0 AFTER regular_hours_per_day
    ");

    $pdo->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS compressed_workweek TINYINT(1) NOT NULL DEFAULT 0 AFTER auto_deduct_unpaid_break
    ");

    $pdo->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS shift_type VARCHAR(10) NOT NULL DEFAULT 'day' AFTER position_name
    ");

    $pdo->exec("
      ALTER TABLE payroll_multiplier_profiles
      ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER ot_night_diff
    ");

    $indexSt = $pdo->prepare("
      SHOW INDEX FROM payroll_positions
      WHERE Key_name = 'uniq_payroll_positions_name'
    ");
    $indexSt->execute();
    if ($indexSt->fetch()) {
      $pdo->exec("ALTER TABLE payroll_positions DROP INDEX uniq_payroll_positions_name");
    }

    $agencyIndexSt = $pdo->prepare("
      SHOW INDEX FROM payroll_positions
      WHERE Key_name = 'idx_payroll_positions_agency'
    ");
    $agencyIndexSt->execute();
    if (!$agencyIndexSt->fetch()) {
      $pdo->exec("ALTER TABLE payroll_positions ADD KEY idx_payroll_positions_agency (agency_id)");
    }

    self::$tableReady = true;
  }

  public static function ensureRequestTable(): void {
    if (self::$requestTableReady) {
      return;
    }

    self::ensureTable();
    self::pdo()->exec("
      CREATE TABLE IF NOT EXISTS payroll_position_requests (
        id int(11) NOT NULL AUTO_INCREMENT,
        target_position_id int(11) DEFAULT NULL,
        agency_id int(11) DEFAULT NULL,
        action varchar(20) NOT NULL DEFAULT 'create',
        position_name varchar(160) NOT NULL,
        shift_type varchar(10) NOT NULL DEFAULT 'day',
        rates_description varchar(255) DEFAULT NULL,
        monthly_salary decimal(12,2) NOT NULL DEFAULT 0.00,
        monthly_no_of_days decimal(10,2) NOT NULL DEFAULT 0.00,
        regular_hours_per_day decimal(5,2) NOT NULL DEFAULT 8.00,
        auto_deduct_unpaid_break tinyint(1) NOT NULL DEFAULT 0,
        compressed_workweek tinyint(1) NOT NULL DEFAULT 0,
        daily_rate decimal(12,4) NOT NULL DEFAULT 0.0000,
        hourly_rate decimal(12,4) NOT NULL DEFAULT 0.0000,
        multiplier_profile_id int(11) NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'pending',
        submitted_by int(11) DEFAULT NULL,
        submitted_at datetime NOT NULL DEFAULT current_timestamp(),
        reviewed_by int(11) DEFAULT NULL,
        reviewed_at datetime DEFAULT NULL,
        remarks varchar(255) DEFAULT NULL,
        created_at datetime NOT NULL DEFAULT current_timestamp(),
        updated_at datetime DEFAULT NULL,
        PRIMARY KEY (id),
        KEY idx_ppr_status (status),
        KEY idx_ppr_target (target_position_id),
        KEY idx_ppr_agency (agency_id),
        KEY idx_ppr_submitted_by (submitted_by),
        KEY idx_ppr_reviewed_by (reviewed_by),
        KEY idx_ppr_multiplier (multiplier_profile_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    self::pdo()->exec("
      ALTER TABLE payroll_position_requests
      ADD COLUMN IF NOT EXISTS agency_id INT NULL AFTER target_position_id
    ");

    self::pdo()->exec("
      ALTER TABLE payroll_position_requests
      ADD COLUMN IF NOT EXISTS regular_hours_per_day DECIMAL(5,2) NOT NULL DEFAULT 8.00 AFTER monthly_no_of_days
    ");

    self::pdo()->exec("
      ALTER TABLE payroll_position_requests
      ADD COLUMN IF NOT EXISTS auto_deduct_unpaid_break TINYINT(1) NOT NULL DEFAULT 0 AFTER regular_hours_per_day
    ");

    self::pdo()->exec("
      ALTER TABLE payroll_position_requests
      ADD COLUMN IF NOT EXISTS compressed_workweek TINYINT(1) NOT NULL DEFAULT 0 AFTER auto_deduct_unpaid_break
    ");

    self::pdo()->exec("
      ALTER TABLE payroll_position_requests
      ADD COLUMN IF NOT EXISTS shift_type VARCHAR(10) NOT NULL DEFAULT 'day' AFTER position_name
    ");

    $requestAgencyIndexSt = self::pdo()->prepare("
      SHOW INDEX FROM payroll_position_requests
      WHERE Key_name = 'idx_ppr_agency'
    ");
    $requestAgencyIndexSt->execute();
    if (!$requestAgencyIndexSt->fetch()) {
      self::pdo()->exec("ALTER TABLE payroll_position_requests ADD KEY idx_ppr_agency (agency_id)");
    }

    self::$requestTableReady = true;
  }

  public static function activePositions(?int $agencyId = null): array {
    self::ensureRequestTable();

    $sql = "
      SELECT p.*, m.name AS multiplier_name, a.name AS agency_name
      FROM payroll_positions p
      LEFT JOIN payroll_multiplier_profiles m ON m.id = p.multiplier_profile_id
      LEFT JOIN agencies a ON a.id = p.agency_id
      WHERE p.is_active = 1
    ";
    $params = [];

    if ($agencyId !== null && $agencyId > 0) {
      $sql .= " AND p.agency_id = ?";
      $params[] = $agencyId;
    }

    $sql .= " ORDER BY p.position_name ASC";
    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();

    return is_array($rows) ? $rows : [];
  }

  public static function inactivePositions(?int $agencyId = null): array {
    self::ensureRequestTable();

    $sql = "
      SELECT p.*, m.name AS multiplier_name, a.name AS agency_name
      FROM payroll_positions p
      LEFT JOIN payroll_multiplier_profiles m ON m.id = p.multiplier_profile_id
      LEFT JOIN agencies a ON a.id = p.agency_id
      WHERE p.is_active = 0
    ";
    $params = [];

    if ($agencyId !== null && $agencyId > 0) {
      $sql .= " AND p.agency_id = ?";
      $params[] = $agencyId;
    }

    $sql .= " ORDER BY COALESCE(p.updated_at, p.created_at) DESC, p.id DESC";
    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();

    return is_array($rows) ? $rows : [];
  }

  public static function activeMultiplierProfiles(): array {
    self::ensureRequestTable();

    $rows = self::pdo()->query("
      SELECT id, name, description
      FROM payroll_multiplier_profiles
      WHERE is_active = 1
      ORDER BY name ASC
    ")->fetchAll();

    return is_array($rows) ? $rows : [];
  }

  public static function findPosition(int $id): ?array {
    self::ensureRequestTable();

    $st = self::pdo()->prepare("
      SELECT *
      FROM payroll_positions
      WHERE id = ?
        AND is_active = 1
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();

    return is_array($row) ? $row : null;
  }

  public static function requests(): array {
    self::ensureRequestTable();

    $rows = self::pdo()->query("
      SELECT
        r.*,
        submitter.name AS submitted_by_name,
        reviewer.name AS reviewed_by_name,
        target.position_name AS target_name,
        multiplier.name AS multiplier_name,
        agency.name AS agency_name,
        (
          SELECT previous.remarks
          FROM payroll_position_requests previous
          WHERE previous.status IN ('rejected', 'resubmitted')
            AND previous.remarks IS NOT NULL
            AND previous.remarks <> ''
            AND previous.submitted_at < r.submitted_at
            AND previous.position_name = r.position_name
            AND COALESCE(previous.target_position_id, 0) = COALESCE(r.target_position_id, 0)
            AND COALESCE(previous.agency_id, 0) = COALESCE(r.agency_id, 0)
          ORDER BY previous.submitted_at DESC, previous.id DESC
          LIMIT 1
        ) AS previous_rejection_reason
      FROM payroll_position_requests r
      LEFT JOIN users submitter ON submitter.id = r.submitted_by
      LEFT JOIN users reviewer ON reviewer.id = r.reviewed_by
      LEFT JOIN payroll_positions target ON target.id = r.target_position_id
      LEFT JOIN payroll_multiplier_profiles multiplier ON multiplier.id = r.multiplier_profile_id
      LEFT JOIN agencies agency ON agency.id = r.agency_id
      WHERE (
        r.status = 'pending'
        OR (
          r.status = 'rejected'
          AND NOT EXISTS (
            SELECT 1
            FROM payroll_position_requests newer
            WHERE newer.id <> r.id
              AND newer.status IN ('pending', 'approved')
              AND newer.submitted_at > r.submitted_at
              AND newer.position_name = r.position_name
              AND COALESCE(newer.target_position_id, 0) = COALESCE(r.target_position_id, 0)
              AND COALESCE(newer.agency_id, 0) = COALESCE(r.agency_id, 0)
          )
        )
      )
      ORDER BY
        CASE r.status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END,
        r.id DESC
    ")->fetchAll();

    return is_array($rows) ? $rows : [];
  }

  public static function findRequest(int $id): ?array {
    self::ensureRequestTable();

    $st = self::pdo()->prepare("
      SELECT
        r.*,
        agency.name AS agency_name
      FROM payroll_position_requests r
      LEFT JOIN agencies agency ON agency.id = r.agency_id
      WHERE r.id = ?
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();

    return is_array($row) ? $row : null;
  }

  public static function multiplierExists(int $id): bool {
    self::ensureRequestTable();

    $st = self::pdo()->prepare("
      SELECT id
      FROM payroll_multiplier_profiles
      WHERE id = ?
        AND is_active = 1
      LIMIT 1
    ");
    $st->execute([$id]);

    return (bool)$st->fetch();
  }

  public static function agencyExists(int $id): bool {
    self::ensureRequestTable();

    $st = self::pdo()->prepare("
      SELECT id
      FROM agencies
      WHERE id = ?
        AND is_active = 1
      LIMIT 1
    ");
    $st->execute([$id]);

    return (bool)$st->fetch();
  }

  public static function positionNameExists(string $name, int $excludeId = 0, ?int $agencyId = null): bool {
    self::ensureRequestTable();

    $agencySql = '';
    $agencyParams = [];
    if ($agencyId !== null && $agencyId > 0) {
      $agencySql = ' AND agency_id = ?';
      $agencyParams[] = $agencyId;
    }

    if ($excludeId > 0) {
      $st = self::pdo()->prepare("
        SELECT id
        FROM payroll_positions
        WHERE position_name = ?
          AND id <> ?
          AND is_active = 1
          {$agencySql}
        LIMIT 1
      ");
      $st->execute(array_merge([$name, $excludeId], $agencyParams));
    } else {
      $st = self::pdo()->prepare("
        SELECT id
        FROM payroll_positions
        WHERE position_name = ?
          AND is_active = 1
          {$agencySql}
        LIMIT 1
      ");
      $st->execute(array_merge([$name], $agencyParams));
    }

    return (bool)$st->fetch();
  }

  public static function hasPendingRequest(?int $targetId, string $positionName, ?int $agencyId = null): bool {
    self::ensureRequestTable();

    $sql = "
      SELECT id
      FROM payroll_position_requests
      WHERE status = 'pending'
        AND (position_name = ?";
    $params = [$positionName];

    if ($targetId !== null && $targetId > 0) {
      $sql .= " OR target_position_id = ?";
      $params[] = $targetId;
    }

    $sql .= ")";

    if ($agencyId !== null && $agencyId > 0) {
      $sql .= " AND agency_id = ?";
      $params[] = $agencyId;
    }

    $sql .= "
      LIMIT 1
    ";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);

    return (bool)$st->fetch();
  }

  public static function saveRequest(array $data): int {
    self::ensureRequestTable();

    $targetId = (int)($data['id'] ?? 0);
    $action = $targetId > 0 ? 'update' : 'create';
    $positionName = trim((string)($data['position_name'] ?? ''));
    $shiftType = strtolower(trim((string)($data['shift_type'] ?? 'day')));
    $agencyId = (int)($data['agency_id'] ?? 0);

    if (!in_array($shiftType, ['day', 'night'], true)) {
      throw new RuntimeException('Please select Day Shift or Night Shift.');
    }

    if ($agencyId <= 0 || !self::agencyExists($agencyId)) {
      throw new RuntimeException('Please select a valid agency for this position / designation.');
    }

    if ($targetId > 0 && !self::findPosition($targetId)) {
      throw new RuntimeException('Position / designation was not found.');
    }

    if (self::positionNameExists($positionName, $targetId, $agencyId)) {
      throw new RuntimeException('Position / Designation already exists.');
    }

    if (self::hasPendingRequest($targetId > 0 ? $targetId : null, $positionName, $agencyId)) {
      throw new RuntimeException('There is already a pending position request for this record or name.');
    }

    $st = self::pdo()->prepare("
      INSERT INTO payroll_position_requests (
        target_position_id,
        agency_id,
        action,
        position_name,
        shift_type,
        rates_description,
        monthly_salary,
        monthly_no_of_days,
        regular_hours_per_day,
        auto_deduct_unpaid_break,
        compressed_workweek,
        daily_rate,
        hourly_rate,
        multiplier_profile_id,
        status,
        submitted_by,
        submitted_at,
        created_at,
        updated_at
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW(), NOW(), NOW())
    ");
    $st->execute([
      $targetId > 0 ? $targetId : null,
      $agencyId,
      $action,
      $positionName,
      $shiftType,
      trim((string)($data['rates_description'] ?? '')) !== '' ? trim((string)$data['rates_description']) : null,
      (float)($data['monthly_salary'] ?? 0),
      (float)($data['monthly_no_of_days'] ?? 0),
      (float)($data['regular_hours_per_day'] ?? 8),
      !empty($data['auto_deduct_unpaid_break']) ? 1 : 0,
      !empty($data['compressed_workweek']) ? 1 : 0,
      (float)($data['daily_rate'] ?? 0),
      (float)($data['hourly_rate'] ?? 0),
      (int)($data['multiplier_profile_id'] ?? 0),
      (int)($data['submitted_by'] ?? 0),
    ]);

    $requestId = (int)self::pdo()->lastInsertId();
    $sourceRequestId = (int)($data['source_request_id'] ?? 0);
    if ($sourceRequestId > 0) {
      $markSource = self::pdo()->prepare("
        UPDATE payroll_position_requests
        SET status = 'resubmitted',
            updated_at = NOW()
        WHERE id = ?
          AND status = 'rejected'
      ");
      $markSource->execute([$sourceRequestId]);
    }

    return $requestId;
  }

  public static function inactiveRequest(int $id, int $submittedBy): int {
    self::ensureRequestTable();

    $position = self::findPosition($id);
    if (!$position) {
      throw new RuntimeException('Position / designation was not found.');
    }

    $positionName = (string)($position['position_name'] ?? '');
    $agencyId = (int)($position['agency_id'] ?? 0);
    if (self::hasPendingRequest($id, $positionName, $agencyId > 0 ? $agencyId : null)) {
      throw new RuntimeException('There is already a pending position request for this record.');
    }

    $st = self::pdo()->prepare("
      INSERT INTO payroll_position_requests (
        target_position_id,
        agency_id,
        action,
        position_name,
        shift_type,
        rates_description,
        monthly_salary,
        monthly_no_of_days,
        regular_hours_per_day,
        auto_deduct_unpaid_break,
        compressed_workweek,
        daily_rate,
        hourly_rate,
        multiplier_profile_id,
        status,
        submitted_by,
        submitted_at,
        created_at,
        updated_at
      ) VALUES (?, ?, 'inactive', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW(), NOW(), NOW())
    ");
    $st->execute([
      $id,
      $agencyId > 0 ? $agencyId : null,
      $positionName,
      in_array((string)($position['shift_type'] ?? 'day'), ['day', 'night'], true) ? (string)$position['shift_type'] : 'day',
      $position['rates_description'] !== '' ? $position['rates_description'] : null,
      (float)($position['monthly_salary'] ?? 0),
      (float)($position['monthly_no_of_days'] ?? 0),
      (float)($position['regular_hours_per_day'] ?? 8),
      !empty($position['auto_deduct_unpaid_break']) ? 1 : 0,
      !empty($position['compressed_workweek']) ? 1 : 0,
      (float)($position['daily_rate'] ?? 0),
      (float)($position['hourly_rate'] ?? 0),
      (int)($position['multiplier_profile_id'] ?? 0),
      $submittedBy,
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  public static function approveRequest(int $id, int $reviewedBy): array {
    self::ensureRequestTable();

    $pdo = self::pdo();
    $pdo->beginTransaction();

    try {
      $st = $pdo->prepare("
        SELECT *
        FROM payroll_position_requests
        WHERE id = ?
        LIMIT 1
        FOR UPDATE
      ");
      $st->execute([$id]);
      $request = $st->fetch();

      if (!is_array($request)) {
        throw new RuntimeException('Position approval request not found.');
      }

      if ((string)($request['status'] ?? '') !== 'pending') {
        throw new RuntimeException('Only pending position requests can be approved.');
      }

      $action = (string)($request['action'] ?? '');
      $targetId = (int)($request['target_position_id'] ?? 0);
      $positionName = (string)($request['position_name'] ?? '');
      $agencyId = (int)($request['agency_id'] ?? 0);
      $reviewedByForFk = self::nullableExistingUserId($reviewedBy);
      $submittedByForFk = self::nullableExistingUserId((int)($request['submitted_by'] ?? 0));

      if ($action === 'create') {
        if ($agencyId <= 0 || !self::agencyExists($agencyId)) {
          throw new RuntimeException('Agency for this position / designation was not found.');
        }

        if (self::positionNameExists($positionName, 0, $agencyId)) {
          throw new RuntimeException('Position / Designation already exists.');
        }

        $apply = $pdo->prepare("
          INSERT INTO payroll_positions (
            agency_id,
            position_name,
            shift_type,
            rates_description,
            monthly_salary,
            monthly_no_of_days,
            regular_hours_per_day,
            auto_deduct_unpaid_break,
            compressed_workweek,
            daily_rate,
            hourly_rate,
            multiplier_profile_id,
            created_by,
            updated_by,
            created_at,
            updated_at
          ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        $apply->execute([
          $agencyId,
          $request['position_name'],
          $request['shift_type'],
          $request['rates_description'],
          $request['monthly_salary'],
          $request['monthly_no_of_days'],
          $request['regular_hours_per_day'],
          $request['auto_deduct_unpaid_break'],
          $request['compressed_workweek'],
          $request['daily_rate'],
          $request['hourly_rate'],
          $request['multiplier_profile_id'],
          $submittedByForFk,
          $reviewedByForFk,
        ]);
      } elseif ($action === 'update') {
        if ($targetId <= 0 || !self::findPosition($targetId)) {
          throw new RuntimeException('Target position / designation was not found.');
        }

        if ($agencyId <= 0 || !self::agencyExists($agencyId)) {
          throw new RuntimeException('Agency for this position / designation was not found.');
        }

        if (self::positionNameExists($positionName, $targetId, $agencyId)) {
          throw new RuntimeException('Position / Designation already exists.');
        }

        $deactivate = $pdo->prepare("
          UPDATE payroll_positions
          SET is_active = 0,
              updated_by = ?,
              updated_at = NOW()
          WHERE id = ?
          LIMIT 1
        ");
        $deactivate->execute([$reviewedByForFk, $targetId]);

        $apply = $pdo->prepare("
          INSERT INTO payroll_positions (
            agency_id,
            position_name,
            shift_type,
            rates_description,
            monthly_salary,
            monthly_no_of_days,
            regular_hours_per_day,
            auto_deduct_unpaid_break,
            compressed_workweek,
            daily_rate,
            hourly_rate,
            multiplier_profile_id,
            is_active,
            created_by,
            updated_by,
            created_at,
            updated_at
          ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, NOW(), NOW())
        ");
        $apply->execute([
          $agencyId,
          $request['position_name'],
          $request['shift_type'],
          $request['rates_description'],
          $request['monthly_salary'],
          $request['monthly_no_of_days'],
          $request['regular_hours_per_day'],
          $request['auto_deduct_unpaid_break'],
          $request['compressed_workweek'],
          $request['daily_rate'],
          $request['hourly_rate'],
          $request['multiplier_profile_id'],
          $submittedByForFk,
          $reviewedByForFk,
        ]);
      } elseif ($action === 'inactive' || $action === 'delete') {
        if ($targetId <= 0 || !self::findPosition($targetId)) {
          throw new RuntimeException('Target position / designation was not found.');
        }

        $apply = $pdo->prepare("
          UPDATE payroll_positions
          SET is_active = 0,
              updated_by = ?,
              updated_at = NOW()
          WHERE id = ?
          LIMIT 1
        ");
        $apply->execute([$reviewedByForFk, $targetId]);
      } else {
        throw new RuntimeException('Unsupported position request action.');
      }

      $mark = $pdo->prepare("
        UPDATE payroll_position_requests
        SET status = 'approved',
            reviewed_by = ?,
            reviewed_at = NOW(),
            updated_at = NOW()
        WHERE id = ?
      ");
      $mark->execute([$reviewedBy, $id]);

      $pdo->commit();
      $request['status'] = 'approved';
      return $request;
    } catch (\Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }

      if ($e instanceof RuntimeException) {
        throw $e;
      }

      throw new RuntimeException($e->getMessage(), 0, $e);
    }
  }

  public static function rejectRequest(int $id, int $reviewedBy, string $remarks = ''): array {
    self::ensureRequestTable();
    $remarks = trim($remarks);

    if ($remarks === '') {
      throw new RuntimeException('Rejection reason is required.');
    }

    $st = self::pdo()->prepare("
      SELECT *
      FROM payroll_position_requests
      WHERE id = ?
      LIMIT 1
    ");
    $st->execute([$id]);
    $request = $st->fetch();

    if (!is_array($request)) {
      throw new RuntimeException('Position approval request not found.');
    }

    if ((string)($request['status'] ?? '') !== 'pending') {
      throw new RuntimeException('Only pending position requests can be rejected.');
    }

    $update = self::pdo()->prepare("
      UPDATE payroll_position_requests
      SET status = 'rejected',
          reviewed_by = ?,
          reviewed_at = NOW(),
          remarks = ?,
          updated_at = NOW()
      WHERE id = ?
    ");
    $update->execute([
      $reviewedBy,
      $remarks !== '' ? $remarks : null,
      $id,
    ]);

    $request['status'] = 'rejected';
    return $request;
  }

  private static function nullableExistingUserId(int $userId): ?int {
    if ($userId <= 0) {
      return null;
    }

    $st = self::pdo()->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
    $st->execute([$userId]);

    return $st->fetch() ? $userId : null;
  }
}
