<?php
namespace App\Models;

final class PayrollApproval extends BaseModel {

  public static function findByRun(int $runId): ?array {
    $st = self::pdo()->prepare("SELECT * FROM payroll_approvals WHERE payroll_run_id=?");
    $st->execute([$runId]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function ensureForRun(int $runId): void {
    if ($runId <= 0) {
      return;
    }

    $st = self::pdo()->prepare("INSERT IGNORE INTO payroll_approvals (payroll_run_id) VALUES (?)");
    $st->execute([$runId]);
  }

  public static function upsert(array $d): void {
    $runId = (int)($d['payroll_run_id'] ?? 0);
    if ($runId <= 0) {
      return;
    }

    self::ensureForRun($runId);

    $st = self::pdo()->prepare("
      INSERT INTO payroll_approvals
        (
          payroll_run_id,
          submitted_by, submitted_at,
          operator_approved_by, operator_approved_at,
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
        operator_approved_by  = COALESCE(VALUES(operator_approved_by), operator_approved_by),
        operator_approved_at  = COALESCE(VALUES(operator_approved_at), operator_approved_at),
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
      $d['operator_approved_by'] ?? null,
      $d['operator_approved_at'] ?? null,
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

  public static function markOperatorApproved(int $runId, int $userId, string $dt): void {
    self::upsert([
      'payroll_run_id' => $runId,
      'operator_approved_by' => $userId,
      'operator_approved_at' => $dt,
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

    if (!empty($approval['operator_approved_at'])) {
      return 'operator_approved';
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
      'operator_approved' => 'Approved by Operator',
      'finance_approved' => 'Approved by Finance',
      'bu_head_approved' => 'Approved by BU Head',
      'treasury_released' => 'Released by Treasury / Ready for Payment',
      default => 'Draft',
    };
  }

  public static function waitingForRole(?array $approval): string {
    return match (self::workflowStage($approval)) {
      'draft' => 'agency',
      'agency_submitted' => 'operator',
      'operator_approved' => 'finance',
      'finance_approved' => 'bu_head',
      'bu_head_approved' => 'treasury',
      'treasury_released' => 'completed',
      default => 'agency',
    };
  }

  public static function nextActionLabel(?array $approval): string {
    return match (self::workflowStage($approval)) {
      'draft' => 'Waiting for Agency submission',
      'agency_submitted' => 'Waiting for Operator approval',
      'operator_approved' => 'Waiting for Finance approval',
      'finance_approved' => 'Waiting for BU Head approval',
      'bu_head_approved' => 'Waiting for Treasury release',
      'treasury_released' => 'Workflow complete',
      default => 'Waiting for Agency submission',
    };
  }

  public static function canSubmit(?array $approval): bool {
    return self::workflowStage($approval) === 'draft';
  }

  public static function canOperatorApprove(?array $approval): bool {
    return self::workflowStage($approval) === 'agency_submitted';
  }

  public static function canFinanceApprove(?array $approval): bool {
    return self::workflowStage($approval) === 'operator_approved';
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
        'key' => 'operator_approved',
        'label' => 'Approved by Operator',
        'time' => $approval['operator_approved_at'] ?? null,
        'done' => !empty($approval['operator_approved_at']),
      ],
      [
        'key' => 'finance_approved',
        'label' => 'Approved by Finance',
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
        'label' => 'Released by Treasury / Ready for Payment',
        'time' => $approval['finalized_at'] ?? null,
        'done' => !empty($approval['finalized_at']),
      ],
    ];
  }
}