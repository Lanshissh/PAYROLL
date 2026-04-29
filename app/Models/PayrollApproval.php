<?php
namespace App\Models;

final class PayrollApproval extends BaseModel {
  private static bool $schemaReady = false;

  public static function findByRun(int $runId): ?array {
    self::ensureOperationSchema();

    $st = self::pdo()->prepare("SELECT * FROM payroll_approvals WHERE payroll_run_id=?");
    $st->execute([$runId]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function ensureForRun(int $runId): void {
    if ($runId <= 0) {
      return;
    }

    self::ensureOperationSchema();

    $st = self::pdo()->prepare("INSERT IGNORE INTO payroll_approvals (payroll_run_id) VALUES (?)");
    $st->execute([$runId]);
  }

  public static function upsert(array $d): void {
    $runId = (int)($d['payroll_run_id'] ?? 0);
    if ($runId <= 0) {
      return;
    }

    self::ensureOperationSchema();
    self::ensureForRun($runId);

    $st = self::pdo()->prepare("
      INSERT INTO payroll_approvals
        (
          payroll_run_id,
          submitted_by, submitted_at,
          operation_approved_by, operation_approved_at,
          bu_head_received_by, bu_head_received_at,
          agency_received_by, agency_received_at,
          finance_ack_by, finance_ack_at,
          finalized_by, finalized_at
        )
      VALUES
        (?,?,?,?,?,?,?,?,?,?,?,?,?)
      ON DUPLICATE KEY UPDATE
        submitted_by          = COALESCE(VALUES(submitted_by), submitted_by),
        submitted_at          = COALESCE(VALUES(submitted_at), submitted_at),
        operation_approved_by  = COALESCE(VALUES(operation_approved_by), operation_approved_by),
        operation_approved_at  = COALESCE(VALUES(operation_approved_at), operation_approved_at),
        bu_head_received_by   = COALESCE(VALUES(bu_head_received_by), bu_head_received_by),
        bu_head_received_at   = COALESCE(VALUES(bu_head_received_at), bu_head_received_at),
        agency_received_by    = COALESCE(VALUES(agency_received_by), agency_received_by),
        agency_received_at    = COALESCE(VALUES(agency_received_at), agency_received_at),
        finance_ack_by        = COALESCE(VALUES(finance_ack_by), finance_ack_by),
        finance_ack_at        = COALESCE(VALUES(finance_ack_at), finance_ack_at),
        finalized_by          = COALESCE(VALUES(finalized_by), finalized_by),
        finalized_at          = COALESCE(VALUES(finalized_at), finalized_at)
    ");

    $st->execute([
      $runId,
      $d['submitted_by'] ?? null,
      $d['submitted_at'] ?? null,
      $d['operation_approved_by'] ?? null,
      $d['operation_approved_at'] ?? null,
      $d['bu_head_received_by'] ?? null,
      $d['bu_head_received_at'] ?? null,
      $d['agency_received_by'] ?? null,
      $d['agency_received_at'] ?? null,
      $d['finance_ack_by'] ?? null,
      $d['finance_ack_at'] ?? null,
      $d['finalized_by'] ?? null,
      $d['finalized_at'] ?? null,
    ]);
  }

  public static function markSubmitted(int $runId, int $userId, string $dt): void {
    self::upsert([
      'payroll_run_id' => $runId,
      'submitted_by' => $userId,
      'submitted_at' => $dt,
    ]);
  }

  public static function markOperationApproved(int $runId, int $userId, string $dt): void {
    self::upsert([
      'payroll_run_id' => $runId,
      'operation_approved_by' => $userId,
      'operation_approved_at' => $dt,
    ]);
  }

  public static function markBuHeadReceived(int $runId, int $userId, string $dt): void {
    self::upsert([
      'payroll_run_id' => $runId,
      'bu_head_received_by' => $userId,
      'bu_head_received_at' => $dt,
    ]);
  }

  public static function markAgencyReceived(int $runId, int $userId, string $dt): void {
    self::upsert([
      'payroll_run_id' => $runId,
      'agency_received_by' => $userId,
      'agency_received_at' => $dt,
    ]);
  }

  public static function markFinanceAck(int $runId, int $userId, string $dt): void {
    self::upsert([
      'payroll_run_id' => $runId,
      'finance_ack_by' => $userId,
      'finance_ack_at' => $dt,
    ]);
  }

  public static function markFinalized(int $runId, int $userId, string $dt): void {
    self::upsert([
      'payroll_run_id' => $runId,
      'finalized_by' => $userId,
      'finalized_at' => $dt,
    ]);
  }

  public static function workflowStage(?array $approval): string {
    if (!$approval) {
      return 'draft';
    }

    if (!empty($approval['finalized_at'])) {
      return 'treasury_released';
    }

    if (!empty($approval['bu_head_received_at'])) {
      return 'bu_head_approved';
    }

    if (!empty($approval['finance_ack_at'])) {
      return 'finance_approved';
    }

    if (!empty($approval['submitted_at'])) {
      return 'agency_submitted';
    }

    return 'draft';
  }

  public static function stageLabel(?array $approval): string {
    $stage = self::workflowStage($approval);

    return match ($stage) {
      'draft' => 'Draft',
      'agency_submitted' => 'Submitted by Agency',
      'finance_approved' => 'Approved by BU Finance',
      'bu_head_approved' => 'Approved by BU Head',
      'treasury_released' => 'Released by BU Treasury / Ready for Payment',
      default => 'Draft',
    };
  }

  public static function waitingForRole(?array $approval): string {
    return match (self::workflowStage($approval)) {
      'draft' => 'agency',
      'agency_submitted' => 'finance',
      'finance_approved' => 'bu_head',
      'bu_head_approved' => 'treasury',
      'treasury_released' => 'completed',
      default => 'agency',
    };
  }

  public static function nextActionLabel(?array $approval): string {
    return match (self::workflowStage($approval)) {
      'draft' => 'Waiting for Agency submission',
      'agency_submitted' => 'Waiting for BU Finance approval',
      'finance_approved' => 'Waiting for BU Head final approval',
      'bu_head_approved' => 'Waiting for BU Treasury release',
      'treasury_released' => 'Workflow complete',
      default => 'Waiting for Agency submission',
    };
  }

  public static function canSubmit(?array $approval): bool {
    return self::workflowStage($approval) === 'draft';
  }

  public static function canOperationApprove(?array $approval): bool {
    return false;
  }

  public static function canFinanceApprove(?array $approval): bool {
    return self::workflowStage($approval) === 'agency_submitted';
  }

  public static function canBuHeadApprove(?array $approval): bool {
    return self::workflowStage($approval) === 'finance_approved';
  }

  public static function canTreasuryRelease(?array $approval): bool {
    return self::workflowStage($approval) === 'bu_head_approved';
  }

  public static function timeline(?array $approval): array {
    $approval = $approval ?? [];

    return [
      [
        'key' => 'draft',
        'label' => 'Draft',
        'time' => null,
        'done' => true,
      ],
      [
        'key' => 'agency_submitted',
        'label' => 'Submitted by Agency',
        'time' => $approval['submitted_at'] ?? null,
        'done' => !empty($approval['submitted_at']),
      ],
      [
        'key' => 'finance_approved',
        'label' => 'Approved by BU Finance',
        'time' => $approval['finance_ack_at'] ?? null,
        'done' => !empty($approval['finance_ack_at']),
      ],
      [
        'key' => 'bu_head_approved',
        'label' => 'Approved by BU Head',
        'time' => $approval['bu_head_received_at'] ?? null,
        'done' => !empty($approval['bu_head_received_at']),
      ],
      [
        'key' => 'treasury_released',
        'label' => 'Released by BU Treasury / Ready for Payment',
        'time' => $approval['finalized_at'] ?? null,
        'done' => !empty($approval['finalized_at']),
      ],
    ];
  }

  private static function ensureOperationSchema(): void {
    if (self::$schemaReady) {
      return;
    }

    self::retryOnDisconnect(static function (\PDO $pdo): void {
      $columns = [
        'operation_approved_by' => "ALTER TABLE payroll_approvals ADD COLUMN operation_approved_by int(11) DEFAULT NULL AFTER submitted_at",
        'operation_approved_at' => "ALTER TABLE payroll_approvals ADD COLUMN operation_approved_at datetime DEFAULT NULL AFTER operation_approved_by",
      ];

      foreach ($columns as $column => $sql) {
        $st = $pdo->prepare("SHOW COLUMNS FROM payroll_approvals LIKE ?");
        $st->execute([$column]);
        if (!$st->fetch()) {
          $pdo->exec($sql);
        }
      }

      $legacyPrefix = 'oper' . 'ator';
      $legacyColumns = [
        $legacyPrefix . '_approved_by' => 'operation_approved_by',
        $legacyPrefix . '_approved_at' => 'operation_approved_at',
      ];

      foreach ($legacyColumns as $legacyColumn => $currentColumn) {
        $st = $pdo->prepare("SHOW COLUMNS FROM payroll_approvals LIKE ?");
        $st->execute([$legacyColumn]);
        if (!$st->fetch()) {
          continue;
        }

        $pdo->exec("
          UPDATE payroll_approvals
          SET {$currentColumn} = COALESCE({$currentColumn}, {$legacyColumn})
          WHERE {$currentColumn} IS NULL
            AND {$legacyColumn} IS NOT NULL
        ");
      }
    });

    self::$schemaReady = true;
  }
}
