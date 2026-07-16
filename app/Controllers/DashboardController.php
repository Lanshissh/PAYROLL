<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\Agency;
use App\Models\ChangeDayOffRequest;
use App\Models\EmployeeSchedule;
use App\Models\PayrollRun;
use App\Models\RelieverPostingRequest;
use App\Models\Timesheet;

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
      'pending_tax_approval_requests' => 0,
      'pending_rate_approval_requests' => 0,
      'pending_position_approval_requests' => 0,
      'pending_finance_supervisor_approvals' => 0,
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

  private function countPayrollRunsByStatus(string $status, ?int $agencyId = null, array $buildingIds = []): int
  {
    $sql = "SELECT COUNT(*) FROM payroll_runs WHERE status = ?";
    $params = [$status];

    if ($agencyId !== null && $agencyId > 0) {
      $sql .= " AND agency_id = ?";
      $params[] = $agencyId;
    }

    $buildingIds = $this->normalizeIds($buildingIds);
    if (!empty($buildingIds)) {
      $sql .= " AND building_id IN (" . implode(',', array_fill(0, count($buildingIds), '?')) . ")";
      $params = array_merge($params, $buildingIds);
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

    $stats = array_merge($stats, $this->pendingRequestStats((int)$agencyId));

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

    $stats = array_merge($stats, $this->pendingRequestStats());

    return $stats;
  }

  private function getOperationStats(?array $user = null): array
  {
    $stats = $this->baseStats();

    $stats['employees'] = $this->count("SELECT COUNT(*) FROM employees");
    $stats['attendance_records'] = $this->count("SELECT COUNT(*) FROM timesheets");
    $stats['payroll_runs'] = $this->count("SELECT COUNT(*) FROM payroll_runs");
    $stats['pending_schedule_operation_approvals'] = $this->countPendingScheduleOperationApprovals($user);
    $buildingIds = $this->userBuildingIds($user);
    $stats['pending_finance_ack'] = $this->countPayrollRunsByStatus('agency_submitted', null, $buildingIds);
    $stats['for_bu_approval'] = $this->countPayrollRunsByStatus('finance_approved', null, $buildingIds);
    $stats['for_treasury_release'] = $this->countPayrollRunsByStatus('bu_head_approved', null, $buildingIds);

    return $stats;
  }

  private function userBuildingIds(?array $user): array
  {
    $ids = is_array($user['building_ids'] ?? null) ? $user['building_ids'] : [];
    if (empty($ids)) {
      $singleBuildingId = (int)($user['building_id'] ?? 0);
      $ids = $singleBuildingId > 0 ? [$singleBuildingId] : [];
    }

    return $this->normalizeIds($ids);
  }

  private function normalizeIds(array $ids): array
  {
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
        AND aa.workflow_type = 'schedule'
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
    $buildingIds = $this->userBuildingIds(Auth::user());

    $stats['employees'] = $this->countScopedEmployees($buildingIds);
    $stats['attendance_records'] = $this->countScopedTimesheets($buildingIds);
    $stats['payroll_runs'] = $this->countScopedPayrollRuns($buildingIds);
    $stats['pending_finance_ack'] = $this->countPayrollRunsByStatus('agency_submitted', null, $buildingIds);
    $stats['for_bu_approval'] = $this->countPayrollRunsByStatus('finance_approved', null, $buildingIds);
    $stats['pending_tax_approval_requests'] = $this->countPendingApprovalRequests('tax_setting_requests');
    $stats['pending_rate_approval_requests'] = $this->countPendingApprovalRequests('payroll_multiplier_profile_requests');
    $stats['pending_position_approval_requests'] = $this->countPendingApprovalRequests('payroll_position_requests');
    $stats['pending_finance_supervisor_approvals'] =
      $stats['pending_tax_approval_requests']
      + $stats['pending_rate_approval_requests']
      + $stats['pending_position_approval_requests'];

    return $stats;
  }

  private function getBuHeadStats(): array
  {
    $stats = $this->baseStats();
    $buildingIds = $this->userBuildingIds(Auth::user());

    $stats['employees'] = $this->countScopedEmployees($buildingIds);
    $stats['attendance_records'] = $this->countScopedTimesheets($buildingIds);
    $stats['payroll_runs'] = $this->countScopedPayrollRuns($buildingIds);
    $stats['for_bu_approval'] = $this->countPayrollRunsByStatus('finance_approved', null, $buildingIds);
    $stats = array_merge($stats, $this->pendingRequestStats(null, $buildingIds));

    return $stats;
  }

  private function getTreasuryStats(): array
  {
    $stats = $this->baseStats();
    $buildingIds = $this->userBuildingIds(Auth::user());

    $stats['payroll_runs'] = $this->countScopedPayrollRuns($buildingIds);
    $stats['for_treasury_release'] = $this->countPayrollRunsByStatus('bu_head_approved', null, $buildingIds);
    $stats['released_payrolls'] = $this->countPayrollRunsByStatus('treasury_released', null, $buildingIds);

    return $stats;
  }

  private function getFinanceSupervisorStats(): array
  {
    $stats = $this->baseStats();
    $buildingIds = $this->userBuildingIds(Auth::user());

    $stats['employees'] = $this->countScopedEmployees($buildingIds);
    $stats['attendance_records'] = $this->countScopedTimesheets($buildingIds);
    $stats['payroll_runs'] = $this->countScopedPayrollRuns($buildingIds);
    $stats['pending_finance_ack'] = $this->countPayrollRunsByStatus('agency_submitted', null, $buildingIds);
    $stats['for_bu_approval'] = $this->countPayrollRunsByStatus('finance_approved', null, $buildingIds);
    $stats['pending_tax_approval_requests'] = $this->countPendingApprovalRequests('tax_setting_requests');
    $stats['pending_rate_approval_requests'] = $this->countPendingApprovalRequests('payroll_multiplier_profile_requests');
    $stats['pending_position_approval_requests'] = $this->countPendingApprovalRequests('payroll_position_requests');
    $stats['pending_finance_supervisor_approvals'] =
      $stats['pending_tax_approval_requests']
      + $stats['pending_rate_approval_requests']
      + $stats['pending_position_approval_requests'];

    return $stats;
  }

  private function countPendingApprovalRequests(string $table): int
  {
    $allowedTables = [
      'tax_setting_requests',
      'payroll_multiplier_profile_requests',
      'payroll_position_requests',
    ];

    if (!in_array($table, $allowedTables, true) || !$this->tableExists($table)) {
      return 0;
    }

    return $this->count("SELECT COUNT(*) FROM {$table} WHERE status = 'pending'");
  }

  private function tableExists(string $table): bool
  {
    $st = DB::pdo()->prepare("
      SELECT COUNT(*)
      FROM information_schema.tables
      WHERE table_schema = DATABASE()
        AND table_name = ?
    ");
    $st->execute([$table]);

    return (int)($st->fetchColumn() ?: 0) > 0;
  }

  private function getSecurityHeadStats(): array
  {
    $stats = $this->baseStats();
    $buildingIds = $this->userBuildingIds(Auth::user());

    $stats['employees'] = $this->countScopedEmployees($buildingIds, 'security');
    $stats['attendance_records'] = $this->countScopedTimesheets($buildingIds, 'security');
    $stats['payroll_runs'] = $this->countScopedPayrollRuns($buildingIds, 'security');
    $stats = array_merge($stats, $this->pendingRequestStats(null, $buildingIds, 'security'));

    return $stats;
  }

  private function countScopedEmployees(array $buildingIds = [], ?string $agencyCategory = null): int
  {
    $buildingIds = $this->normalizeIds($buildingIds);
    $params = [];
    $sql = "
      SELECT COUNT(DISTINCT e.id)
      FROM employees e
      JOIN agencies a ON a.id = e.agency_id
      WHERE 1=1
    ";

    if ($agencyCategory !== null && $agencyCategory !== '') {
      $sql .= " AND LOWER(COALESCE(a.category, '')) = ? ";
      $params[] = strtolower($agencyCategory);
    }

    if ($buildingIds !== []) {
      $sql .= " AND " . $this->agencyBuildingScopeSql('a', $buildingIds, $params);
    }

    return $this->count($sql, $params);
  }

  private function countScopedTimesheets(array $buildingIds = [], ?string $agencyCategory = null): int
  {
    Timesheet::ensureValidationColumns();
    EmployeeSchedule::ensureSchema();

    $buildingIds = $this->normalizeIds($buildingIds);
    $params = [];
    $sql = "
      SELECT COUNT(DISTINCT t.id)
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      JOIN agencies a ON a.id = e.agency_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = t.employee_id
       AND es.work_date = t.work_date
      WHERE 1=1
    ";

    if ($agencyCategory !== null && $agencyCategory !== '') {
      $sql .= " AND LOWER(COALESCE(a.category, '')) = ? ";
      $params[] = strtolower($agencyCategory);
    }

    if ($buildingIds !== []) {
      $sql .= " AND COALESCE(t.building_id, es.building_id, a.building_id) IN (" . implode(',', array_fill(0, count($buildingIds), '?')) . ")";
      $params = array_merge($params, $buildingIds);
    }

    return $this->count($sql, $params);
  }

  private function countScopedPayrollRuns(array $buildingIds = [], ?string $agencyCategory = null): int
  {
    PayrollRun::ensureBuildingScopeSchema();

    $buildingIds = $this->normalizeIds($buildingIds);
    $params = [];
    $sql = "
      SELECT COUNT(DISTINCT pr.id)
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      WHERE 1=1
    ";

    if ($agencyCategory !== null && $agencyCategory !== '') {
      $sql .= " AND LOWER(COALESCE(a.category, '')) = ? ";
      $params[] = strtolower($agencyCategory);
    }

    if ($buildingIds !== []) {
      $sql .= " AND pr.building_id IN (" . implode(',', array_fill(0, count($buildingIds), '?')) . ")";
      $params = array_merge($params, $buildingIds);
    }

    return $this->count($sql, $params);
  }

  private function pendingRequestStats(?int $agencyId = null, array $buildingIds = [], ?string $agencyCategory = null): array
  {
    Timesheet::ensureValidationColumns();
    EmployeeSchedule::ensureSchema();
    ChangeDayOffRequest::ensureSchema();
    RelieverPostingRequest::ensureRelieverEmployeeColumn();

    return [
      'pending_overtime_requests' => $this->countPendingOvertimeRequests($agencyId, $buildingIds, $agencyCategory),
      'pending_dayoff_requests' => $this->countPendingDayoffRequests($agencyId, $buildingIds, $agencyCategory),
      'pending_reliever_requests' => $this->countPendingRelieverRequests($agencyId, $buildingIds, $agencyCategory),
    ];
  }

  private function countPendingOvertimeRequests(?int $agencyId, array $buildingIds, ?string $agencyCategory): int
  {
    $buildingIds = $this->normalizeIds($buildingIds);
    $params = [];
    $sql = "
      SELECT COUNT(DISTINCT otr.id)
      FROM overtime_requests otr
      JOIN agencies a ON a.id = otr.agency_id
      LEFT JOIN timesheets t ON t.id = otr.timesheet_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = otr.employee_id
       AND es.agency_id = otr.agency_id
       AND es.work_date = otr.work_date
      WHERE otr.status = 'pending_bu_head'
    ";

    $this->applyRequestScope($sql, $params, 'otr.agency_id', 'COALESCE(t.building_id, es.building_id, a.building_id)', $agencyId, $buildingIds, $agencyCategory);

    return $this->count($sql, $params);
  }

  private function countPendingDayoffRequests(?int $agencyId, array $buildingIds, ?string $agencyCategory): int
  {
    $buildingIds = $this->normalizeIds($buildingIds);
    $params = [];
    $sql = "
      SELECT COUNT(DISTINCT cdr.id)
      FROM change_dayoff_requests cdr
      JOIN agencies a ON a.id = cdr.agency_id
      LEFT JOIN employee_schedules es_effective
        ON es_effective.employee_id = cdr.employee_id
       AND es_effective.agency_id = cdr.agency_id
       AND es_effective.work_date = cdr.effective_date
      LEFT JOIN employee_schedules es_current
        ON es_current.employee_id = cdr.employee_id
       AND es_current.agency_id = cdr.agency_id
       AND es_current.work_date = cdr.current_rest_date
      WHERE cdr.status = 'pending'
    ";

    $this->applyRequestScope($sql, $params, 'cdr.agency_id', 'COALESCE(es_effective.building_id, es_current.building_id, a.building_id)', $agencyId, $buildingIds, $agencyCategory);

    return $this->count($sql, $params);
  }

  private function countPendingRelieverRequests(?int $agencyId, array $buildingIds, ?string $agencyCategory): int
  {
    $buildingIds = $this->normalizeIds($buildingIds);
    $params = [];
    $sql = "
      SELECT COUNT(DISTINCT rpr.id)
      FROM reliever_posting_requests rpr
      JOIN agencies a ON a.id = rpr.agency_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = rpr.employee_id
       AND es.agency_id = rpr.agency_id
       AND es.work_date = rpr.duty_date
      WHERE rpr.status = 'pending'
    ";

    $this->applyRequestScope($sql, $params, 'rpr.agency_id', 'COALESCE(es.building_id, a.building_id)', $agencyId, $buildingIds, $agencyCategory);

    return $this->count($sql, $params);
  }

  private function applyRequestScope(string &$sql, array &$params, string $agencyColumn, string $buildingExpression, ?int $agencyId, array $buildingIds, ?string $agencyCategory): void
  {
    if ($agencyId !== null && $agencyId > 0) {
      $sql .= " AND {$agencyColumn} = ? ";
      $params[] = $agencyId;
    }

    if ($agencyCategory !== null && $agencyCategory !== '') {
      $sql .= " AND LOWER(COALESCE(a.category, '')) = ? ";
      $params[] = strtolower($agencyCategory);
    }

    $buildingIds = $this->normalizeIds($buildingIds);
    if ($buildingIds !== []) {
      $sql .= " AND {$buildingExpression} IN (" . implode(',', array_fill(0, count($buildingIds), '?')) . ")";
      $params = array_merge($params, $buildingIds);
    }
  }

  private function agencyBuildingScopeSql(string $agencyAlias, array $buildingIds, array &$params): string
  {
    Agency::ensureBuildingPivotTable();

    $buildingIds = $this->normalizeIds($buildingIds);
    if ($buildingIds === []) {
      return '1 = 0';
    }

    $placeholders = implode(',', array_fill(0, count($buildingIds), '?'));
    $params = array_merge($params, $buildingIds, $buildingIds);

    return "(
      {$agencyAlias}.building_id IN ({$placeholders})
      OR EXISTS (
        SELECT 1
        FROM agency_buildings ab_scope
        WHERE ab_scope.agency_id = {$agencyAlias}.id
          AND ab_scope.building_id IN ({$placeholders})
      )
    )";
  }
}
