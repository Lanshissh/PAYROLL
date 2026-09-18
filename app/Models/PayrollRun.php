<?php
namespace App\Models;

final class PayrollRun extends BaseModel {
  private static bool $buildingScopeReady = false;
  private static bool $invoicePaymentSchemaReady = false;

  private const ALLOWED_STATUSES = [
    'draft',
    'agency_submitted',
    'operation_approved',
    'finance_approved',
    'bu_head_approved',
    'treasury_released',
  ];

  public static function all(?int $agencyId = null, ?string $role = null, array $buildingIds = []): array {
    self::ensureBuildingScopeSchema();

    $pdo = self::pdo();

    if ($role === 'agency' && $agencyId) {
      $st = $pdo->prepare("SELECT pr.*, a.name AS agency_name, b.name AS building_name
        FROM payroll_runs pr
        JOIN agencies a ON a.id = pr.agency_id
        JOIN buildings b ON b.id = pr.building_id
        WHERE pr.agency_id = ?
        ORDER BY pr.id DESC");
      $st->execute([$agencyId]);
      return $st->fetchAll();
    }

    if (in_array($role, ['operation', 'finance', 'finance_supervisor', 'bu_head', 'treasury', 'security_head'], true)) {
      $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));

      if (empty($buildingIds)) {
        return [];
      }

      $st = $pdo->prepare("
          SELECT pr.*, a.name AS agency_name, b.name AS building_name, b.id AS building_id
          FROM payroll_runs pr
          JOIN agencies a ON a.id = pr.agency_id
          JOIN buildings b ON b.id = pr.building_id
          WHERE pr.building_id IN (" . implode(',', array_fill(0, count($buildingIds), '?')) . ")
          ORDER BY pr.id DESC
      ");
      $st->execute($buildingIds);
      return $st->fetchAll();
    }

    return $pdo->query("SELECT pr.*, a.name AS agency_name, b.name AS building_name
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      JOIN buildings b ON b.id = pr.building_id
      ORDER BY pr.id DESC")->fetchAll();
  }

  public static function byEmployee(int $employeeId, bool $onlyFinalized = true): array {
    self::ensureBuildingScopeSchema();

    $pdo = self::pdo();

    $sql = "SELECT DISTINCT pr.*, a.name AS agency_name, b.name AS building_name
      FROM payroll_runs pr
      JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      JOIN agencies a ON a.id = pr.agency_id
      JOIN buildings b ON b.id = pr.building_id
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
    self::ensureBuildingScopeSchema();

    $st = self::pdo()->prepare("INSERT INTO payroll_runs
      (agency_id, building_id, cutoff_start, cutoff_end, status, created_by, created_at, updated_at)
      VALUES (?,?,?,?,?,?,NOW(),NOW())");
    $st->execute([
      $d['agency_id'],
      $d['building_id'],
      $d['cutoff_start'],
      $d['cutoff_end'],
      'draft',
      $d['created_by']
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  public static function find(int $id): ?array {
      self::ensureBuildingScopeSchema();

      $st = self::pdo()->prepare("
          SELECT pr.*, a.name AS agency_name, b.name AS building_name, b.id AS building_id
          FROM payroll_runs pr
          JOIN agencies a ON a.id = pr.agency_id
          JOIN buildings b ON b.id = pr.building_id
          WHERE pr.id = ?
          LIMIT 1
      ");
      $st->execute([$id]);
      $row = $st->fetch();
      return $row ?: null;
  }

  public static function findByAgencyAndCutoff(int $agencyId, int $buildingId, string $cutoffStart, string $cutoffEnd): ?array {
    self::ensureBuildingScopeSchema();

    $st = self::pdo()->prepare("SELECT pr.*, a.name AS agency_name, b.name AS building_name
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      JOIN buildings b ON b.id = pr.building_id
      WHERE pr.agency_id = ?
        AND pr.building_id = ?
        AND pr.cutoff_start = ?
        AND pr.cutoff_end = ?
      ORDER BY pr.id DESC
      LIMIT 1");
    $st->execute([$agencyId, $buildingId, $cutoffStart, $cutoffEnd]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function setStatus(int $id, string $status): void {
    self::ensureBuildingScopeSchema();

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
      'agency_submitted' => 'finance_approved',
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
      'operation_approved' => 2,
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
      'operation_approved' => 'Legacy Operation Review',
      'finance_approved' => 'Approved by BU Finance',
      'bu_head_approved' => 'Approved by BU Head',
      'treasury_released' => 'Released by BU Treasury / Ready for Payment',
      default => 'Draft',
    };
  }

  public static function ensureBuildingScopeSchema(): void {
    if (self::$buildingScopeReady) {
      return;
    }

    $pdo = self::pdo();
    self::ensureOperationStatusSchema($pdo);
    self::ensureInvoicePaymentSchema($pdo);

    $column = $pdo->prepare("SHOW COLUMNS FROM payroll_runs LIKE 'building_id'");
    $column->execute();
    $columnInfo = $column->fetch();

    if (!$columnInfo) {
      $pdo->exec("ALTER TABLE payroll_runs ADD COLUMN building_id int(11) DEFAULT NULL AFTER agency_id");
      $columnInfo = ['Null' => 'YES'];
    }

    $pdo->exec("
      UPDATE payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      SET pr.building_id = a.building_id
      WHERE pr.building_id IS NULL
        OR pr.building_id <= 0
    ");

    $missing = (int)$pdo->query("
      SELECT COUNT(*) AS total
      FROM payroll_runs
      WHERE building_id IS NULL
         OR building_id <= 0
    ")->fetchColumn();

    if ($missing === 0) {
      $column = $pdo->prepare("SHOW COLUMNS FROM payroll_runs LIKE 'building_id'");
      $column->execute();
      $columnInfo = $column->fetch() ?: $columnInfo;

      if (strtoupper((string)($columnInfo['Null'] ?? 'YES')) === 'YES') {
        $pdo->exec("ALTER TABLE payroll_runs MODIFY building_id int(11) NOT NULL");
      }
    }

    self::ensureIndex('idx_pr_agency', 'ADD KEY idx_pr_agency (agency_id)');
    self::ensureIndex('idx_pr_building', 'ADD KEY idx_pr_building (building_id)');

    if (self::indexExists('uniq_payroll_run_agency_cutoff')) {
      $pdo->exec("ALTER TABLE payroll_runs DROP INDEX uniq_payroll_run_agency_cutoff");
    }

    if (!self::indexExists('uniq_payroll_run_agency_building_cutoff')) {
      $pdo->exec("ALTER TABLE payroll_runs ADD UNIQUE KEY uniq_payroll_run_agency_building_cutoff (agency_id, building_id, cutoff_start, cutoff_end)");
    }

    try {
      if (!self::constraintExists('fk_pr_building')) {
        $pdo->exec("ALTER TABLE payroll_runs ADD CONSTRAINT fk_pr_building FOREIGN KEY (building_id) REFERENCES buildings (id)");
      }
    } catch (\Throwable $e) {
      // Older local databases may contain legacy rows that cannot accept the FK yet.
    }

    self::$buildingScopeReady = true;
  }

  public static function updateInvoice(int $id, string $path, string $originalName, int $userId, string $dt): void {
    self::ensureBuildingScopeSchema();

    $st = self::pdo()->prepare("
      UPDATE payroll_runs
      SET invoice_path = ?,
          invoice_original_name = ?,
          invoice_uploaded_by = ?,
          invoice_uploaded_at = ?,
          updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$path, $originalName, $userId, $dt, $id]);
  }

  public static function updatePaymentProof(int $id, string $path, string $originalName, int $userId, string $dt): void {
    self::ensureBuildingScopeSchema();

    $st = self::pdo()->prepare("
      UPDATE payroll_runs
      SET payment_proof_path = ?,
          payment_proof_original_name = ?,
          payment_uploaded_by = ?,
          payment_uploaded_at = ?,
          updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$path, $originalName, $userId, $dt, $id]);
  }

  private static function ensureInvoicePaymentSchema(\PDO $pdo): void {
    if (self::$invoicePaymentSchemaReady) {
      return;
    }

    $columns = [
      'invoice_path' => "ALTER TABLE payroll_runs ADD COLUMN invoice_path varchar(255) DEFAULT NULL AFTER locked_by",
      'invoice_original_name' => "ALTER TABLE payroll_runs ADD COLUMN invoice_original_name varchar(255) DEFAULT NULL AFTER invoice_path",
      'invoice_uploaded_by' => "ALTER TABLE payroll_runs ADD COLUMN invoice_uploaded_by int(11) DEFAULT NULL AFTER invoice_original_name",
      'invoice_uploaded_at' => "ALTER TABLE payroll_runs ADD COLUMN invoice_uploaded_at datetime DEFAULT NULL AFTER invoice_uploaded_by",
      'payment_proof_path' => "ALTER TABLE payroll_runs ADD COLUMN payment_proof_path varchar(255) DEFAULT NULL AFTER invoice_uploaded_at",
      'payment_proof_original_name' => "ALTER TABLE payroll_runs ADD COLUMN payment_proof_original_name varchar(255) DEFAULT NULL AFTER payment_proof_path",
      'payment_uploaded_by' => "ALTER TABLE payroll_runs ADD COLUMN payment_uploaded_by int(11) DEFAULT NULL AFTER payment_proof_original_name",
      'payment_uploaded_at' => "ALTER TABLE payroll_runs ADD COLUMN payment_uploaded_at datetime DEFAULT NULL AFTER payment_uploaded_by",
    ];

    foreach ($columns as $column => $sql) {
      $st = $pdo->prepare("SHOW COLUMNS FROM payroll_runs LIKE ?");
      $st->execute([$column]);
      if (!$st->fetch()) {
        $pdo->exec($sql);
      }
    }

    self::$invoicePaymentSchemaReady = true;
  }

  private static function ensureOperationStatusSchema(\PDO $pdo): void {
    $legacyStatus = 'oper' . 'ator_approved';

    try {
      $pdo->exec("
        ALTER TABLE payroll_runs
        MODIFY status enum('draft','agency_submitted','{$legacyStatus}','operation_approved','finance_approved','bu_head_approved','treasury_released') NOT NULL DEFAULT 'draft'
      ");
    } catch (\Throwable $e) {
    }

    try {
      $st = $pdo->prepare("UPDATE payroll_runs SET status = 'operation_approved' WHERE status = ?");
      $st->execute([$legacyStatus]);
    } catch (\Throwable $e) {
    }

    try {
      $pdo->exec("
        ALTER TABLE payroll_runs
        MODIFY status enum('draft','agency_submitted','operation_approved','finance_approved','bu_head_approved','treasury_released') NOT NULL DEFAULT 'draft'
      ");
    } catch (\Throwable $e) {
    }
  }

  private static function ensureIndex(string $name, string $definition): void {
    if (!self::indexExists($name)) {
      self::pdo()->exec("ALTER TABLE payroll_runs {$definition}");
    }
  }

  private static function indexExists(string $name): bool {
    $st = self::pdo()->prepare("SHOW INDEX FROM payroll_runs WHERE Key_name = ?");
    $st->execute([$name]);
    return (bool)$st->fetch();
  }

  private static function constraintExists(string $name): bool {
    $st = self::pdo()->prepare("
      SELECT 1
      FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA = DATABASE()
        AND TABLE_NAME = 'payroll_runs'
        AND CONSTRAINT_NAME = ?
      LIMIT 1
    ");
    $st->execute([$name]);
    return (bool)$st->fetchColumn();
  }
}
