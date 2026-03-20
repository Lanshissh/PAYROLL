<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;

final class DashboardController extends BaseController {

  public function home(): void {
    // Redirect guests
    $u = Auth::user();
    if (!$u) {
      $this->redirect('/login');
      return;
    }

    $pdo = DB::pdo();

    $role = $u['role'] ?? '';
    $agencyId = $u['agency_id'] ?? null;

    // Helper to return COUNT(*) safely
    $count = function(string $sql, array $params = []) use ($pdo): int {
      $st = $pdo->prepare($sql);
      $st->execute($params);
      $val = $st->fetchColumn();
      return (int)($val ?? 0);
    };

    // Initialize all stats so the view never gets undefined keys
    $stats = [
      'employees' => 0,
      'attendance_records' => 0,
      'leaves' => 0,
      'payroll_runs' => 0,

      // Queue counters
      'pending_submit' => 0,
      'pending_agency_receive' => 0,
      'pending_finance_ack' => 0,
      'pending_finalize' => 0,

      // Optional: keep your existing key (if you still use it somewhere)
      'pending_leaves' => 0,
    ];

    // =========================
    // Agency-scoped stats
    // =========================
    if ($role === 'agency' && $agencyId) {

      $stats['employees'] = $count(
        "SELECT COUNT(*) FROM employees WHERE agency_id=?",
        [$agencyId]
      );

      $stats['leaves'] = $count(
        "SELECT COUNT(*)
         FROM leaves l
         JOIN employees e ON e.id = l.employee_id
         WHERE e.agency_id=?",
        [$agencyId]
      );

      // Pending leaves (your old stat)
      $stats['pending_leaves'] = $count(
        "SELECT COUNT(*)
         FROM leaves l
         JOIN employees e ON e.id = l.employee_id
         WHERE e.agency_id=? AND l.status='pending'",
        [$agencyId]
      );

      // Attendance records: use timesheets (recommended, since logs are biometrics_uid only)
      $stats['attendance_records'] = $count(
        "SELECT COUNT(*)
         FROM timesheets t
         JOIN employees e ON e.id = t.employee_id
         WHERE e.agency_id=?",
        [$agencyId]
      );

      $stats['payroll_runs'] = $count(
        "SELECT COUNT(*) FROM payroll_runs WHERE agency_id=?",
        [$agencyId]
      );

      // Queue: runs submitted but not yet received by agency
      $stats['pending_agency_receive'] = $count(
        "SELECT COUNT(*)
         FROM payroll_runs pr
         LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
         WHERE pr.agency_id=?
           AND pr.status='submitted'
           AND (pa.agency_received_at IS NULL)",
        [$agencyId]
      );

      // (Agency role does not handle finance ack/finalize; we keep as 0)

    } else {

      // =========================
      // Admin / Operator / Finance: global stats
      // =========================
      $stats['employees'] = $count("SELECT COUNT(*) FROM employees");
      $stats['leaves'] = $count("SELECT COUNT(*) FROM leaves");
      $stats['attendance_records'] = $count("SELECT COUNT(*) FROM timesheets");
      $stats['payroll_runs'] = $count("SELECT COUNT(*) FROM payroll_runs");

      // Queue: drafts that still need submission (Admin/Operator)
      $stats['pending_submit'] = $count(
        "SELECT COUNT(*) FROM payroll_runs WHERE status='draft'"
      );

      // Queue: agency receive pending (all agencies)
      $stats['pending_agency_receive'] = $count(
        "SELECT COUNT(*)
         FROM payroll_runs pr
         LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
         WHERE pr.status='submitted'
           AND (pa.agency_received_at IS NULL)"
      );

      // Queue: finance acknowledgement pending
      $stats['pending_finance_ack'] = $count(
        "SELECT COUNT(*)
         FROM payroll_runs pr
         LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
         WHERE pr.status='submitted'
           AND pa.agency_received_at IS NOT NULL
           AND (pa.finance_ack_at IS NULL)"
      );

      // Queue: ready to finalize
      $stats['pending_finalize'] = $count(
        "SELECT COUNT(*)
         FROM payroll_runs pr
         LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
         WHERE pr.status='submitted'
           AND pa.finance_ack_at IS NOT NULL
           AND (pa.finalized_at IS NULL)"
      );
    }

    $this->view('dashboard/home', ['stats' => $stats]);
  }
}