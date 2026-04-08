<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;

final class DashboardController extends BaseController
{
  public function home(): void
  {
    $u = Auth::user();
    if (!$u) {
      $this->redirect('/login');
      return;
    }

    $role = $u['role'] ?? '';
    $agencyId = $u['agency_id'] ?? null;

    $stats = $this->buildStats($role, $agencyId);

    $view = $this->resolveDashboardView($role);

    $this->view($view, [
      'stats' => $stats,
      'user'  => $u,
      'role'  => $role,
    ]);
  }

  private function resolveDashboardView(string $role): string
  {
    return match ($role) {
      'agency'    => 'dashboard/agency',
      'finance'   => 'dashboard/finance',
      'bu_head'   => 'dashboard/bu_head',
      'treasury'  => 'dashboard/treasury',
      'admin'     => 'dashboard/admin',
      'operator'  => 'dashboard/operator',
      default     => 'dashboard/home',
    };
  }

  private function buildStats(string $role, $agencyId): array
  {
    return match ($role) {
      'agency'    => $this->getAgencyStats($agencyId),
      'finance'   => $this->getFinanceStats(),
      'bu_head'   => $this->getBuHeadStats(),
      'treasury'  => $this->getTreasuryStats(),
      'admin',
      'operator'  => $this->getAdminOperatorStats(),
      default     => $this->getDefaultStats(),
    };
  }

  private function baseStats(): array
  {
    return [
      'employees' => 0,
      'attendance_records' => 0,
      'leaves' => 0,
      'payroll_runs' => 0,

      'pending_submit' => 0,
      'pending_agency_receive' => 0,
      'pending_finance_ack' => 0,
      'pending_finalize' => 0,
      'pending_leaves' => 0,

      // extra role-specific counters
      'for_bu_approval' => 0,
      'for_treasury_release' => 0,
      'released_payrolls' => 0,
    ];
  }

  private function count(string $sql, array $params = []): int
  {
    $pdo = DB::pdo();
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $val = $st->fetchColumn();
    return (int)($val ?? 0);
  }

  private function getDefaultStats(): array
  {
    return $this->baseStats();
  }

  private function getAgencyStats($agencyId): array
  {
    $stats = $this->baseStats();

    if (!$agencyId) {
      return $stats;
    }

    $stats['employees'] = $this->count(
      "SELECT COUNT(*) FROM employees WHERE agency_id=?",
      [$agencyId]
    );

    $stats['leaves'] = $this->count(
      "SELECT COUNT(*)
       FROM leaves l
       JOIN employees e ON e.id = l.employee_id
       WHERE e.agency_id=?",
      [$agencyId]
    );

    $stats['pending_leaves'] = $this->count(
      "SELECT COUNT(*)
       FROM leaves l
       JOIN employees e ON e.id = l.employee_id
       WHERE e.agency_id=? AND l.status='pending'",
      [$agencyId]
    );

    $stats['attendance_records'] = $this->count(
      "SELECT COUNT(*)
       FROM timesheets t
       JOIN employees e ON e.id = t.employee_id
       WHERE e.agency_id=?",
      [$agencyId]
    );

    $stats['payroll_runs'] = $this->count(
      "SELECT COUNT(*) FROM payroll_runs WHERE agency_id=?",
      [$agencyId]
    );

    $stats['pending_agency_receive'] = $this->count(
      "SELECT COUNT(*)
       FROM payroll_runs pr
       LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
       WHERE pr.agency_id=?
         AND pr.status='submitted'
         AND pa.agency_received_at IS NULL",
      [$agencyId]
    );

    return $stats;
  }

  private function getAdminOperatorStats(): array
  {
    $stats = $this->baseStats();

    $stats['employees'] = $this->count("SELECT COUNT(*) FROM employees");
    $stats['leaves'] = $this->count("SELECT COUNT(*) FROM leaves");
    $stats['attendance_records'] = $this->count("SELECT COUNT(*) FROM timesheets");
    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");

    $stats['pending_submit'] = $this->count(
      "SELECT COUNT(*) FROM payroll_runs WHERE status='draft'"
    );

    $stats['pending_agency_receive'] = $this->count(
      "SELECT COUNT(*)
       FROM payroll_runs pr
       LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
       WHERE pr.status='submitted'
         AND pa.agency_received_at IS NULL"
    );

    $stats['pending_finance_ack'] = $this->count(
      "SELECT COUNT(*)
       FROM payroll_runs pr
       LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
       WHERE pr.status='submitted'
         AND pa.agency_received_at IS NOT NULL
         AND pa.finance_ack_at IS NULL"
    );

    $stats['pending_finalize'] = $this->count(
      "SELECT COUNT(*)
       FROM payroll_runs pr
       LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
       WHERE pr.status='submitted'
         AND pa.finance_ack_at IS NOT NULL
         AND pa.finalized_at IS NULL"
    );

    return $stats;
  }

  private function getFinanceStats(): array
  {
    $stats = $this->baseStats();

    $stats['employees'] = $this->count("SELECT COUNT(*) FROM employees");
    $stats['attendance_records'] = $this->count("SELECT COUNT(*) FROM timesheets");
    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");

    $stats['pending_finance_ack'] = $this->count(
      "SELECT COUNT(*)
       FROM payroll_runs pr
       LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
       WHERE pr.status='submitted'
         AND pa.agency_received_at IS NOT NULL
         AND pa.finance_ack_at IS NULL"
    );

    $stats['pending_finalize'] = $this->count(
      "SELECT COUNT(*)
       FROM payroll_runs pr
       LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
       WHERE pr.status='submitted'
         AND pa.finance_ack_at IS NOT NULL
         AND pa.finalized_at IS NULL"
    );

    return $stats;
  }

  private function getBuHeadStats(): array
  {
    $stats = $this->baseStats();

    $stats['employees'] = $this->count("SELECT COUNT(*) FROM employees");
    $stats['attendance_records'] = $this->count("SELECT COUNT(*) FROM timesheets");
    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");

    // Adjust this query later if your BU Head approval uses a different table/column.
    $stats['for_bu_approval'] = $this->count(
      "SELECT COUNT(*)
       FROM payroll_runs pr
       LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
       WHERE pr.status='submitted'
         AND pa.finance_ack_at IS NOT NULL
         AND pa.finalized_at IS NULL"
    );

    return $stats;
  }

  private function getTreasuryStats(): array
  {
    $stats = $this->baseStats();

    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");

    // Adjust this query later if treasury uses a different release marker.
    $stats['for_treasury_release'] = $this->count(
      "SELECT COUNT(*)
       FROM payroll_runs pr
       LEFT JOIN payroll_approvals pa ON pa.payroll_run_id = pr.id
       WHERE pr.status='submitted'
         AND pa.finalized_at IS NOT NULL"
    );

    $stats['released_payrolls'] = $this->count(
      "SELECT COUNT(*)
       FROM payroll_runs
       WHERE status='released'"
    );

    return $stats;
  }
}