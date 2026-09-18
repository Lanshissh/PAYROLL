<?php
namespace App\Models;

use RuntimeException;

final class TaxSetting extends BaseModel {
  private static bool $tableReady = false;
  private static bool $requestTableReady = false;

  private static function ensureTable(): void {
    if (self::$tableReady) {
      return;
    }

    self::pdo()->exec("
      CREATE TABLE IF NOT EXISTS tax_settings (
        id int(11) NOT NULL AUTO_INCREMENT,
        vat_rate decimal(10,4) NOT NULL DEFAULT 0.0000,
        withholding_rate decimal(10,4) NOT NULL DEFAULT 0.0000,
        notes varchar(255) DEFAULT NULL,
        updated_by int(11) DEFAULT NULL,
        created_at datetime NOT NULL DEFAULT current_timestamp(),
        updated_at datetime DEFAULT NULL,
        PRIMARY KEY (id),
        KEY idx_tax_settings_updated_by (updated_by)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    self::pdo()->exec("ALTER TABLE tax_settings ADD COLUMN IF NOT EXISTS name varchar(120) DEFAULT NULL AFTER id");
    self::pdo()->exec("ALTER TABLE tax_settings ADD COLUMN IF NOT EXISTS description varchar(255) DEFAULT NULL AFTER name");
    self::pdo()->exec("ALTER TABLE tax_settings ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER notes");

    self::$tableReady = true;
  }

  private static function ensureRequestTable(): void {
    if (self::$requestTableReady) {
      return;
    }

    self::ensureTable();

    self::pdo()->exec("
      CREATE TABLE IF NOT EXISTS tax_setting_requests (
        id int(11) NOT NULL AUTO_INCREMENT,
        target_tax_setting_id int(11) DEFAULT NULL,
        action varchar(20) NOT NULL DEFAULT 'create',
        name varchar(120) NOT NULL,
        description varchar(255) DEFAULT NULL,
        vat_rate decimal(10,4) NOT NULL DEFAULT 0.0000,
        withholding_rate decimal(10,4) NOT NULL DEFAULT 0.0000,
        notes varchar(255) DEFAULT NULL,
        status varchar(20) NOT NULL DEFAULT 'pending',
        submitted_by int(11) DEFAULT NULL,
        submitted_at datetime NOT NULL DEFAULT current_timestamp(),
        reviewed_by int(11) DEFAULT NULL,
        reviewed_at datetime DEFAULT NULL,
        remarks varchar(255) DEFAULT NULL,
        created_at datetime NOT NULL DEFAULT current_timestamp(),
        updated_at datetime DEFAULT NULL,
        PRIMARY KEY (id),
        KEY idx_tax_setting_requests_status (status),
        KEY idx_tax_setting_requests_target (target_tax_setting_id),
        KEY idx_tax_setting_requests_submitted_by (submitted_by),
        KEY idx_tax_setting_requests_reviewed_by (reviewed_by)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    self::$requestTableReady = true;
  }

  public static function all(): array {
    self::ensureTable();

    return self::pdo()->query("
      SELECT *
      FROM tax_settings
      WHERE is_active = 1
      ORDER BY id DESC
    ")->fetchAll();
  }

  public static function inactive(): array {
    self::ensureTable();

    $rows = self::pdo()->query("
      SELECT *
      FROM tax_settings
      WHERE is_active = 0
      ORDER BY COALESCE(updated_at, created_at) DESC, id DESC
    ")->fetchAll();

    return is_array($rows) ? $rows : [];
  }

  public static function find(int $id): ?array {
    self::ensureTable();

    $st = self::pdo()->prepare("
      SELECT *
      FROM tax_settings
      WHERE id = ?
        AND is_active = 1
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();

    if ($row) {
      return $row;
    }

    return [
      'id' => null,
      'name' => '',
      'description' => '',
      'vat_rate' => '0.0000',
      'withholding_rate' => '0.0000',
      'notes' => '',
    ];
  }

  public static function current(): ?array {
    self::ensureTable();

    $row = self::pdo()->query("
      SELECT *
      FROM tax_settings
      WHERE is_active = 1
      ORDER BY COALESCE(updated_at, created_at) DESC, id DESC
      LIMIT 1
    ")->fetch();

    return is_array($row) ? $row : null;
  }

  public static function requests(): array {
    self::ensureRequestTable();

    $rows = self::pdo()->query("
      SELECT
        r.*,
        submitter.name AS submitted_by_name,
        reviewer.name AS reviewed_by_name,
        target.name AS target_name
      FROM tax_setting_requests r
      LEFT JOIN users submitter ON submitter.id = r.submitted_by
      LEFT JOIN users reviewer ON reviewer.id = r.reviewed_by
      LEFT JOIN tax_settings target ON target.id = r.target_tax_setting_id
      WHERE r.status IN ('pending', 'rejected')
      ORDER BY
        CASE r.status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END,
        r.id DESC
    ")->fetchAll();

    return is_array($rows) ? $rows : [];
  }

  public static function findRequest(int $id): ?array {
    self::ensureRequestTable();

    $st = self::pdo()->prepare("
      SELECT *
      FROM tax_setting_requests
      WHERE id = ?
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();

    return is_array($row) ? $row : null;
  }

  public static function saveRequest(array $data): int {
    self::ensureRequestTable();

    $targetId = (int)($data['id'] ?? 0);
    $action = $targetId > 0 ? 'update' : 'create';

    if ($targetId > 0 && empty(self::find($targetId)['id'])) {
      throw new RuntimeException('Tax record not found.');
    }

    if (self::hasPendingRequest($targetId > 0 ? $targetId : null, (string)($data['name'] ?? ''))) {
      throw new RuntimeException('There is already a pending tax request for this record or name.');
    }

    $st = self::pdo()->prepare("
      INSERT INTO tax_setting_requests (
        target_tax_setting_id,
        action,
        name,
        description,
        vat_rate,
        withholding_rate,
        notes,
        status,
        submitted_by,
        submitted_at,
        created_at,
        updated_at
      ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW(), NOW(), NOW())
    ");
    $st->execute([
      $targetId > 0 ? $targetId : null,
      $action,
      $data['name'],
      $data['description'] !== '' ? $data['description'] : null,
      $data['vat_rate'],
      $data['withholding_rate'],
      $data['notes'] !== '' ? $data['notes'] : null,
      $data['updated_by'],
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  public static function deleteRequest(int $id, int $submittedBy): int {
    self::ensureRequestTable();

    $tax = self::find($id);
    if (!$tax || empty($tax['id'])) {
      throw new RuntimeException('Tax record not found.');
    }

    if (self::hasPendingRequest($id, (string)($tax['name'] ?? ''))) {
      throw new RuntimeException('There is already a pending tax request for this record.');
    }

    $st = self::pdo()->prepare("
      INSERT INTO tax_setting_requests (
        target_tax_setting_id,
        action,
        name,
        description,
        vat_rate,
        withholding_rate,
        notes,
        status,
        submitted_by,
        submitted_at,
        created_at,
        updated_at
      ) VALUES (?, 'inactive', ?, ?, ?, ?, ?, 'pending', ?, NOW(), NOW(), NOW())
    ");
    $st->execute([
      $id,
      $tax['name'] ?: 'Tax Setting',
      $tax['description'] !== '' ? $tax['description'] : null,
      $tax['vat_rate'],
      $tax['withholding_rate'],
      $tax['notes'] !== '' ? $tax['notes'] : null,
      $submittedBy,
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  private static function hasPendingRequest(?int $targetId, string $name): bool {
    self::ensureRequestTable();

    $sql = "
      SELECT id
      FROM tax_setting_requests
      WHERE status = 'pending'
        AND (name = ?";
    $params = [$name];

    if ($targetId !== null && $targetId > 0) {
      $sql .= " OR target_tax_setting_id = ?";
      $params[] = $targetId;
    }

    $sql .= ")
      LIMIT 1
    ";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);

    return (bool)$st->fetch();
  }

  public static function approveRequest(int $id, int $reviewedBy): array {
    self::ensureRequestTable();

    $pdo = self::pdo();
    $pdo->beginTransaction();

    try {
      $st = $pdo->prepare("
        SELECT *
        FROM tax_setting_requests
        WHERE id = ?
        LIMIT 1
        FOR UPDATE
      ");
      $st->execute([$id]);
      $request = $st->fetch();

      if (!is_array($request)) {
        throw new RuntimeException('Tax approval request not found.');
      }

      if ((string)($request['status'] ?? '') !== 'pending') {
        throw new RuntimeException('Only pending tax requests can be approved.');
      }

      $action = (string)($request['action'] ?? '');
      $targetId = (int)($request['target_tax_setting_id'] ?? 0);
      $reviewedByForFk = self::nullableExistingUserId($reviewedBy);

      if ($action === 'create') {
        $apply = $pdo->prepare("
          INSERT INTO tax_settings (
            name,
            description,
            vat_rate,
            withholding_rate,
            notes,
            updated_by,
            created_at,
            updated_at
          ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        $apply->execute([
          $request['name'],
          $request['description'],
          $request['vat_rate'],
          $request['withholding_rate'],
          $request['notes'],
          $reviewedByForFk,
        ]);
      } elseif ($action === 'update') {
        if ($targetId <= 0 || empty(self::find($targetId)['id'])) {
          throw new RuntimeException('Target tax record was not found.');
        }

        $deactivate = $pdo->prepare("
          UPDATE tax_settings
          SET is_active = 0,
              updated_by = ?,
              updated_at = NOW()
          WHERE id = ?
          LIMIT 1
        ");
        $deactivate->execute([$reviewedByForFk, $targetId]);

        $apply = $pdo->prepare("
          INSERT INTO tax_settings (
            name,
            description,
            vat_rate,
            withholding_rate,
            notes,
            is_active,
            updated_by,
            created_at,
            updated_at
          ) VALUES (?, ?, ?, ?, ?, 1, ?, NOW(), NOW())
        ");
        $apply->execute([
          $request['name'],
          $request['description'],
          $request['vat_rate'],
          $request['withholding_rate'],
          $request['notes'],
          $reviewedByForFk,
        ]);
      } elseif ($action === 'inactive' || $action === 'delete') {
        if ($targetId <= 0 || empty(self::find($targetId)['id'])) {
          throw new RuntimeException('Target tax record was not found.');
        }

        $apply = $pdo->prepare("
          UPDATE tax_settings
          SET is_active = 0,
              updated_by = ?,
              updated_at = NOW()
          WHERE id = ?
          LIMIT 1
        ");
        $apply->execute([$reviewedByForFk, $targetId]);
      } else {
        throw new RuntimeException('Unsupported tax request action.');
      }

      $mark = $pdo->prepare("
        UPDATE tax_setting_requests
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

    $request = self::findRequest($id);
    if (!$request) {
      throw new RuntimeException('Tax approval request not found.');
    }

    if ((string)($request['status'] ?? '') !== 'pending') {
      throw new RuntimeException('Only pending tax requests can be rejected.');
    }

    $st = self::pdo()->prepare("
      UPDATE tax_setting_requests
      SET status = 'rejected',
          reviewed_by = ?,
          reviewed_at = NOW(),
          remarks = ?,
          updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([
      $reviewedBy,
      $remarks !== '' ? $remarks : null,
      $id,
    ]);

    $request['status'] = 'rejected';
    return $request;
  }

  public static function save(array $data): void {
    self::ensureTable();

    $id = (int)($data['id'] ?? 0);

    if ($id > 0) {
      $st = self::pdo()->prepare("
        UPDATE tax_settings
        SET name = ?,
            description = ?,
            vat_rate = ?,
            withholding_rate = ?,
            notes = ?,
            updated_by = ?,
            updated_at = NOW()
        WHERE id = ?
      ");
      $st->execute([
        $data['name'],
        $data['description'] !== '' ? $data['description'] : null,
        $data['vat_rate'],
        $data['withholding_rate'],
        $data['notes'] !== '' ? $data['notes'] : null,
        $data['updated_by'],
        $id,
      ]);
      return;
    }

    $st = self::pdo()->prepare("
      INSERT INTO tax_settings (
        name,
        description,
        vat_rate,
        withholding_rate,
        notes,
        updated_by,
        created_at,
        updated_at
      ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    $st->execute([
      $data['name'],
      $data['description'] !== '' ? $data['description'] : null,
      $data['vat_rate'],
      $data['withholding_rate'],
      $data['notes'] !== '' ? $data['notes'] : null,
      $data['updated_by'],
    ]);
  }

  public static function delete(int $id): void {
    self::ensureTable();

    $st = self::pdo()->prepare("
      UPDATE tax_settings
      SET is_active = 0,
          updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$id]);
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
