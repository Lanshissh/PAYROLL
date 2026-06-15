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

    $stats = $this->buildStats($role, $agencyId, $u);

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
      'agency'             => 'dashboard/agency',
      'finance'            => 'dashboard/finance',
      'finance_supervisor' => 'dashboard/finance_supervisor',
      'bu_head'            => 'dashboard/bu_head',
      'treasury'           => 'dashboard/treasury',
      'admin'              => 'dashboard/admin',
      'operation'          => 'dashboard/operation',
      'security_head'      => 'dashboard/security_head',
      default              => 'dashboard/home',
    };
  }

  private function buildStats(string $role, $agencyId, ?array $user = null): array
  {
    return match ($role) {
      'agency'             => $this->getAgencyStats($agencyId),
      'finance'            => $this->getFinanceStats(),
      'finance_supervisor' => $this->getFinanceSupervisorStats(),
      'bu_head'            => $this->getBuHeadStats(),
      'treasury'           => $this->getTreasuryStats(),
      'admin'              => $this->getAdminStats(),
      'operation'          => $this->getOperationStats($user),
      'security_head'      => $this->getSecurityHeadStats(),
      default              => $this->getDefaultStats(),
    };
  }

  private function baseStats(): array
  {
    return [
      'employees' => 0,
      'attendance_records' => 0,
      'payroll_runs' => 0,

      'pending_submit' => 0,
      'pending_finance_ack' => 0,
      'submitted_payroll_runs' => 0,
      'pending_overtime_requests' => 0,
      'pending_dayoff_requests' => 0,
      'pending_reliever_requests' => 0,
      'pending_schedule_operation_approvals' => 0,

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

  private function countPayrollRunsByStatus(string $status, ?int $agencyId = null): int
  {
    $sql = "SELECT COUNT(*) FROM payroll_runs WHERE status = ?";
    $params = [$status];

    if ($agencyId !== null && $agencyId > 0) {
      $sql .= " AND agency_id = ?";
      $params[] = $agencyId;
    }

    return $this->count($sql, $params);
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

    $stats['submitted_payroll_runs'] = $this->countPayrollRunsByStatus('agency_submitted', (int)$agencyId);

    $stats['pending_overtime_requests'] = $this->count(
      "SELECT COUNT(*)
       FROM overtime_requests
       WHERE agency_id = ?
         AND status IN ('pending', 'pending_bu_head')",
      [$agencyId]
    );

    $stats['pending_dayoff_requests'] = $this->count(
      "SELECT COUNT(*)
       FROM change_dayoff_requests
       WHERE agency_id = ?
         AND status = 'pending'",
      [$agencyId]
    );

    $stats['pending_reliever_requests'] = $this->count(
      "SELECT COUNT(*)
       FROM reliever_posting_requests
       WHERE agency_id = ?
         AND status = 'pending'",
      [$agencyId]
    );

    return $stats;
  }

  private function getAdminStats(): array
  {
    $stats = $this->baseStats();

    $stats['employees'] = $this->count("SELECT COUNT(*) FROM employees");
    $stats['attendance_records'] = $this->count("SELECT COUNT(*) FROM timesheets");
    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");

    $stats['pending_submit'] = $this->countPayrollRunsByStatus('draft');
    $stats['pending_finance_ack'] = $this->countPayrollRunsByStatus('agency_submitted');
    $stats['for_bu_approval'] = $this->countPayrollRunsByStatus('finance_approved');
    $stats['for_treasury_release'] = $this->countPayrollRunsByStatus('bu_head_approved');
    $stats['released_payrolls'] = $this->countPayrollRunsByStatus('treasury_released');

    $stats['pending_overtime_requests'] = $this->count(
      "SELECT COUNT(*)
       FROM overtime_requests
       WHERE status = 'pending_bu_head'"
    );

    $stats['pending_dayoff_requests'] = $this->count(
      "SELECT COUNT(*)
       FROM change_dayoff_requests
       WHERE status = 'pending'"
    );

    $stats['pending_reliever_requests'] = $this->count(
      "SELECT COUNT(*)
       FROM reliever_posting_requests
       WHERE status = 'pending'"
    );

    return $stats;
  }

  private function getOperationStats(?array $user = null): array
  {
    $stats = $this->baseStats();

    $stats['employees'] = $this->count("SELECT COUNT(*) FROM employees");
    $stats['attendance_records'] = $this->count("SELECT COUNT(*) FROM timesheets");
    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");
    $stats['pending_schedule_operation_approvals'] = $this->countPendingScheduleOperationApprovals($user);
    $stats['pending_finance_ack'] = $this->countPayrollRunsByStatus('agency_submitted');
    $stats['for_bu_approval'] = $this->countPayrollRunsByStatus('finance_approved');
    $stats['for_treasury_release'] = $this->countPayrollRunsByStatus('bu_head_approved');

    return $stats;
  }

  private function userBuildingIds(?array $user): array
  {
    $ids = is_array($user['building_ids'] ?? null) ? $user['building_ids'] : [];
    if (empty($ids)) {
      $singleBuildingId = (int)($user['building_id'] ?? 0);
      $ids = $singleBuildingId > 0 ? [$singleBuildingId] : [];
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
    sort($ids);

    return $ids;
  }

  private function countPendingScheduleOperationApprovals(?array $user): int
  {
    $buildingIds = $this->userBuildingIds($user);
    if (empty($buildingIds)) {
      return 0;
    }

    $placeholders = implode(',', array_fill(0, count($buildingIds), '?'));

    return $this->count(
      "
      SELECT COUNT(DISTINCT aa.id)
      FROM attendance_approvals aa
      JOIN agencies a ON a.id = aa.agency_id
      WHERE aa.status = 'agency_submitted'
        AND aa.operation_approved_at IS NULL
        AND (
          a.building_id IN ($placeholders)
          OR EXISTS (
            SELECT 1
            FROM agency_buildings ab_scope
            WHERE ab_scope.agency_id = aa.agency_id
              AND ab_scope.building_id IN ($placeholders)
          )
        )
        AND EXISTS (
          SELECT 1
          FROM employee_schedules es
          WHERE es.agency_id = aa.agency_id
            AND es.work_date BETWEEN aa.period_start AND aa.period_end
            AND (aa.building_id = 0 OR es.building_id = aa.building_id)
        )
      ",
      array_merge($buildingIds, $buildingIds)
    );
  }

  private function getFinanceStats(): array
  {
    $stats = $this->baseStats();

    $stats['employees'] = $this->count("SELECT COUNT(*) FROM employees");
    $stats['attendance_records'] = $this->count("SELECT COUNT(*) FROM timesheets");
    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");
    $stats['pending_finance_ack'] = $this->countPayrollRunsByStatus('agency_submitted');
    $stats['for_bu_approval'] = $this->countPayrollRunsByStatus('finance_approved');

    return $stats;
  }

  private function getBuHeadStats(): array
  {
    $stats = $this->baseStats();

    $stats['employees'] = $this->count("SELECT COUNT(*) FROM employees");
    $stats['attendance_records'] = $this->count("SELECT COUNT(*) FROM timesheets");
    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");
    $stats['for_bu_approval'] = $this->countPayrollRunsByStatus('finance_approved');

    $stats['pending_overtime_requests'] = $this->count(
      "SELECT COUNT(*)
       FROM overtime_requests
       WHERE status = 'pending_bu_head'"
    );

    $stats['pending_dayoff_requests'] = $this->count(
      "SELECT COUNT(*)
       FROM change_dayoff_requests
       WHERE status = 'pending'"
    );

    $stats['pending_reliever_requests'] = $this->count(
      "SELECT COUNT(*)
       FROM reliever_posting_requests
       WHERE status = 'pending'"
    );

    return $stats;
  }

  private function getTreasuryStats(): array
  {
    $stats = $this->baseStats();

    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");
    $stats['for_treasury_release'] = $this->countPayrollRunsByStatus('bu_head_approved');
    $stats['released_payrolls'] = $this->countPayrollRunsByStatus('treasury_released');

    return $stats;
  }

  private function getFinanceSupervisorStats(): array
  {
    $stats = $this->baseStats();

    $stats['employees'] = $this->count("SELECT COUNT(*) FROM employees");
    $stats['attendance_records'] = $this->count("SELECT COUNT(*) FROM timesheets");
    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");
    $stats['pending_finance_ack'] = $this->countPayrollRunsByStatus('agency_submitted');
    $stats['for_bu_approval'] = $this->countPayrollRunsByStatus('finance_approved');

    return $stats;
  }

  private function getSecurityHeadStats(): array
  {
    $stats = $this->baseStats();

    $stats['employees'] = $this->count("SELECT COUNT(*) FROM employees");
    $stats['attendance_records'] = $this->count("SELECT COUNT(*) FROM timesheets");
    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");

    $stats['pending_overtime_requests'] = $this->count(
      "SELECT COUNT(*) FROM overtime_requests WHERE status = 'pending_bu_head'"
    );

    $stats['pending_dayoff_requests'] = $this->count(
      "SELECT COUNT(*) FROM change_dayoff_requests WHERE status = 'pending'"
    );

    $stats['pending_reliever_requests'] = $this->count(
      "SELECT COUNT(*) FROM reliever_posting_requests WHERE status = 'pending'"
    );

    return $stats;
  }
}
