<?php
namespace App\Models;

final class PayrollApproval extends BaseModel {

  public static function findByRun(int $runId): ?array {
    $st = self::pdo()->prepare("SELECT * FROM payroll_approvals WHERE payroll_run_id=?");
    $st->execute([$runId]);
    $row = $st->fetch();
    return $row ?: null;
  }

  /**
   * Ensure an approval row exists for a payroll run.
   * This is useful so dashboard queue counts don't miss runs that have no approvals row yet.
   */
  public static function ensureForRun(int $runId): void {
    if ($runId <= 0) return;

    // Insert minimal row if not exists (requires UNIQUE or PRIMARY KEY on payroll_run_id)
    $st = self::pdo()->prepare("INSERT IGNORE INTO payroll_approvals (payroll_run_id) VALUES (?)");
    $st->execute([$runId]);
  }

  /**
   * Upsert while preserving existing values when incoming values are null.
   * (Nulls will NOT overwrite existing DB values.)
   */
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
          bu_head_received_by, bu_head_received_at,
          agency_received_by, agency_received_at,
          finance_ack_by, finance_ack_at,
          finalized_by, finalized_at
        )
      VALUES
        (?,?,?,?,?,?,?,?,?,?,?)
      ON DUPLICATE KEY UPDATE
        submitted_by         = COALESCE(VALUES(submitted_by), submitted_by),
        submitted_at         = COALESCE(VALUES(submitted_at), submitted_at),
        bu_head_received_by  = COALESCE(VALUES(bu_head_received_by), bu_head_received_by),
        bu_head_received_at  = COALESCE(VALUES(bu_head_received_at), bu_head_received_at),
        agency_received_by   = COALESCE(VALUES(agency_received_by), agency_received_by),
        agency_received_at   = COALESCE(VALUES(agency_received_at), agency_received_at),
        finance_ack_by       = COALESCE(VALUES(finance_ack_by), finance_ack_by),
        finance_ack_at       = COALESCE(VALUES(finance_ack_at), finance_ack_at),
        finalized_by         = COALESCE(VALUES(finalized_by), finalized_by),
        finalized_at         = COALESCE(VALUES(finalized_at), finalized_at)
    ");

    $st->execute([
      $runId,
      $d['submitted_by'] ?? null,
      $d['submitted_at'] ?? null,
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
      'submitted_at' => $dt
    ]);
  }

  public static function markBuHeadReceived(int $runId, int $userId, string $dt): void {
    self::upsert([
      'payroll_run_id' => $runId,
      'bu_head_received_by' => $userId,
      'bu_head_received_at' => $dt
    ]);
  }

  public static function markAgencyReceived(int $runId, int $userId, string $dt): void {
    self::upsert([
      'payroll_run_id' => $runId,
      'agency_received_by' => $userId,
      'agency_received_at' => $dt
    ]);
  }

  public static function markFinanceAck(int $runId, int $userId, string $dt): void {
    self::upsert([
      'payroll_run_id' => $runId,
      'finance_ack_by' => $userId,
      'finance_ack_at' => $dt
    ]);
  }

  public static function markFinalized(int $runId, int $userId, string $dt): void {
    self::upsert([
      'payroll_run_id' => $runId,
      'finalized_by' => $userId,
      'finalized_at' => $dt
    ]);
  }
}