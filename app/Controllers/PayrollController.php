<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\DB;
use App\Models\Agency;
use App\Models\AttendanceLog;
use App\Models\Building;
use App\Models\ChangeDayOffRequest;
use App\Models\EmployeeSchedule;
use App\Models\Holiday;
use App\Models\Notification;
use App\Models\PayrollApproval;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\RelieverPostingRequest;
use App\Models\TaxSetting;
use App\Models\Timesheet;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use App\Services\CutoffPeriod;
use App\Services\ExportService;
use App\Services\PayrollCalculator;
use RuntimeException;

final class PayrollController extends BaseController {
  private const REPORT_PREVIEW_LIMIT = 120;

  public function index(): void {
    Auth::requireRole('admin','operation','agency','finance','bu_head','treasury','security_head');

    $u = Auth::user();
    $agencyId = ($u['role'] === 'agency') ? (int)$u['agency_id'] : null;
    $buildingIds = $this->userBuildingIds($u);

    $runs = PayrollRun::all($agencyId, $u['role'], $buildingIds);

    foreach ($runs as &$run) {
      $approval = PayrollApproval::findByRun((int)$run['id']);
      $run['workflow_stage'] = PayrollApproval::workflowStage($approval);
      $run['workflow_label'] = PayrollApproval::stageLabel($approval);
      $run['next_action_label'] = PayrollApproval::nextActionLabel($approval);
      if (($run['status'] ?? '') === 'bu_head_approved') {
        $run['next_action_label'] = !empty($run['invoice_uploaded_at'])
          ? 'Waiting for BU Treasury payment release'
          : 'Waiting for Agency invoice upload';
      }
    }
    unset($run);

    $agencies = [];
    if (in_array($u['role'], ['admin','agency'], true)) {
      if ($u['role'] === 'agency' && !empty($u['agency_id'])) {
        $agency = Agency::find((int)$u['agency_id']);
        $agencies = $agency ? [$agency] : [];
      } else {
        $agencies = Agency::all();
      }
    }

    $this->view('payroll/index', [
      'title' => 'Payroll',
      'runs' => $runs,
      'agencies' => $agencies,
      'payrollBuildingOptions' => $this->payrollBuildingOptionsForAgencies($agencies),
      'readyPayrollAttendancePeriods' => $this->readyAttendancePeriodsForPayroll($u, $agencies),
      'currentCutoffRange' => CutoffPeriod::currentRange(),
    ]);
  }

  public function analytics(): void {
    Auth::requireRole('admin','finance','finance_supervisor','bu_head');

    $u = Auth::user();
    $selection = $this->analyticsSelectionContext($u);
    $currentYear = (int)$selection['currentYear'];
    $selectedYear = (int)$selection['selectedYear'];
    $agencies = $selection['agencies'];
    $selectedAgencyId = $selection['selectedAgencyId'];
    $selectedAgencyName = $selection['selectedAgencyName'];

    $summary = $this->analyticsSummary($u, $selectedAgencyId, $selectedYear);
    $monthlyTotals = $this->analyticsMonthlyTotals($u, $selectedAgencyId, $selectedYear);
    $payrollBreakdown = $this->analyticsPayrollBreakdown($u, $selectedAgencyId, $selectedYear);
    $statusBreakdown = $this->analyticsStatusBreakdown($u, $selectedAgencyId, $selectedYear);
    $topEmployees = $this->analyticsTopEmployees($u, $selectedAgencyId, $selectedYear);
    $agencyTotals = $this->analyticsAgencyTotals($u, $selectedAgencyId, $selectedYear);
    $positionTotals = $this->analyticsPositionTotals($u, $selectedAgencyId, $selectedYear);
    $reportCatalog = $this->analyticsReportCatalog();
    $reportContext = $this->analyticsReportContext($u, $agencies, $selectedAgencyId, $selectedYear, $reportCatalog);

    // Used by the payroll_voucher preview UI to list only treasury-released vouchers.
    $voucherAgencyId = !empty($reportContext['filters']['agency_id']) ? (int)$reportContext['filters']['agency_id'] : $selectedAgencyId;
    $finishedVoucherDates = $this->analyticsFinishedPayrollVoucherDates($u, $voucherAgencyId, $selectedYear);


    $availableYears = [];
    for ($year = $currentYear; $year >= ($currentYear - 4); $year--) {
      $availableYears[] = $year;
    }
    $analyticsFilterCount =
      (((($u['role'] ?? '') !== 'agency') && $selectedAgencyId !== null) ? 1 : 0) +
      ($selectedYear !== $currentYear ? 1 : 0);

    $this->view('payroll/analytics', [
      'title' => 'Analytics & Reports',
      'finishedVoucherDates' => $finishedVoucherDates ?? [],
      
      'headerFilter' => [
        'modal' => 'analyticsFilterModal',
        'label' => 'Filter',
        'active' => $analyticsFilterCount > 0,
        'count' => $analyticsFilterCount,
      ],
      'agencies' => $agencies,
      'availableYears' => $availableYears,
      'selectedAgencyId' => $selectedAgencyId,
      'selectedAgencyName' => $selectedAgencyName,
      'selectedYear' => $selectedYear,
      'summary' => $summary,
      'monthlyTotals' => $monthlyTotals,
      'payrollBreakdown' => $payrollBreakdown,
      'statusBreakdown' => $statusBreakdown,
      'topEmployees' => $topEmployees,
      'agencyTotals' => $agencyTotals,
      'positionTotals' => $positionTotals,
      'reportCatalog' => array_values($reportCatalog),
      'reportFilters' => $reportContext['filters'],
      'reportBuildings' => $reportContext['buildings'],
      'reportEmployees' => $reportContext['employees'],
      'reportPositionOptionsByLocation' => $reportContext['position_options_by_location'],
      'activeReport' => $reportContext['report'],
      'finishedVoucherDates' => $finishedVoucherDates ?? [],
    ]);

  }

  public function exportAnalyticsExcel(): void {
    Auth::requireRole('admin','finance','finance_supervisor','bu_head');

    $exportContext = $this->analyticsExportContext(Auth::user());
    if ($exportContext === null) {
      return;
    }

    AuditLog::log((int)Auth::id(), 'Analytics Report Export Excel', $this->analyticsReportAuditContext(
      $exportContext['report'],
      $exportContext['filters']
    ));

    $this->streamAnalyticsReportExcel($exportContext['report'], $exportContext['filters']);
  }

  public function exportAnalyticsPdf(): void {
    Auth::requireRole('admin','finance','finance_supervisor','bu_head');

    $exportContext = $this->analyticsExportContext(Auth::user());
    if ($exportContext === null) {
      return;
    }

    AuditLog::log((int)Auth::id(), 'Analytics Report PDF View', $this->analyticsReportAuditContext(
      $exportContext['report'],
      $exportContext['filters']
    ));

    $this->view('payroll/analytics_report_pdf', [
      'title' => (string)($exportContext['report']['title'] ?? 'Analytics Report PDF'),
      'report' => $exportContext['report'],
      'reportFilters' => $exportContext['filters'],
      'selectedYear' => $exportContext['selectedYear'],
      'selectedAgencyName' => $exportContext['selectedAgencyName'],
      'standaloneLayout' => true,
    ]);
  }

  public function rates(): void {
    Auth::requireRole('admin','finance','finance_supervisor','bu_head','agency');

    $this->ensureMultiplierRequestTable();

    $user = Auth::user();
    $isAgency = strtolower((string)($user['role'] ?? '')) === 'agency';
    $selectedId = (int)($_GET['id'] ?? 0);
    $rateStatusFilter = strtolower(trim((string)($_GET['status'] ?? 'all')));
    if (!in_array($rateStatusFilter, ['all', 'active', 'pending', 'rejected', 'inactive'], true)) {
      $rateStatusFilter = 'all';
    }

    $profilesRaw = DB::pdo()->query("
      SELECT *
      FROM payroll_multiplier_profiles
      WHERE is_active = 1
      ORDER BY name ASC
    ")->fetchAll();

    $rateProfiles = [];
    if (is_array($profilesRaw)) {
      foreach ($profilesRaw as $row) {
        if (is_array($row)) {
          $rateProfiles[] = $row;
        }
      }
    }
    if (!in_array($rateStatusFilter, ['all', 'active'], true)) {
      $rateProfiles = [];
    }

    $inactiveRateProfiles = [];
    if (!$isAgency) {
      $inactiveProfilesRaw = DB::pdo()->query("
        SELECT *
        FROM payroll_multiplier_profiles
        WHERE is_active = 0
        ORDER BY COALESCE(updated_at, created_at) DESC, id DESC
      ")->fetchAll();

      if (is_array($inactiveProfilesRaw)) {
        foreach ($inactiveProfilesRaw as $row) {
          if (is_array($row)) {
            $inactiveRateProfiles[] = $row;
          }
        }
      }
    }
    if ($rateStatusFilter !== 'inactive') {
      $inactiveRateProfiles = $rateStatusFilter === 'all' ? $inactiveRateProfiles : [];
    }

    $rateRequests = $isAgency ? [] : $this->multiplierRequests();
    if (in_array($rateStatusFilter, ['pending', 'rejected'], true)) {
      $rateRequests = array_values(array_filter($rateRequests, static function (array $request) use ($rateStatusFilter): bool {
        return strtolower((string)($request['status'] ?? 'pending')) === $rateStatusFilter;
      }));
    } elseif ($rateStatusFilter !== 'all') {
      $rateRequests = [];
    }

    $rateSettings = null;
    if ($selectedId > 0) {
      $st = DB::pdo()->prepare("
        SELECT *
        FROM payroll_multiplier_profiles
        WHERE id = ?
          AND is_active = 1
        LIMIT 1
      ");
      $st->execute([$selectedId]);
      $row = $st->fetch();
      $rateSettings = is_array($row) ? $row : null;
    }

    $this->view('rate/index', [
      'title' => 'Payroll Rates',
      'headerFilter' => [
        'modal' => 'rateFilterModal',
        'label' => 'Filter',
        'active' => $rateStatusFilter !== 'all',
        'count' => $rateStatusFilter !== 'all' ? 1 : 0,
      ],
      'rateProfiles' => $rateProfiles,
      'inactiveRateProfiles' => $inactiveRateProfiles,
      'rateRequests' => $rateRequests,
      'rateSettings' => $rateSettings,
      'isAgencyView' => $isAgency,
      'rateStatusFilter' => $rateStatusFilter,
    ]);
  }

  public function saveRates(): void {
    Auth::requireRole('finance');

    $this->ensureMultiplierRequestTable();

    $id = (int)($_POST['id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));

    if ($name === '') {
      flash_set('error', 'Multiplier name is required.');
      $this->redirect('/rates');
      return;
    }

    $fields = [
      'regular',
      'regular_ot',
      'holiday',
      'holiday_ot',
      'special_holiday',
      'special_holiday_ot',
      'sunday',
      'sunday_ot',
      'ot_night_diff',
    ];

    $values = [];
    foreach ($fields as $field) {
      $raw = trim((string)($_POST[$field] ?? ''));
      if ($raw === '' || !is_numeric($raw)) {
        flash_set('error', 'All multiplier fields are required and must be numeric.');
        $this->redirect('/rates');
        return;
      }

      $num = (float)$raw;
      if ($num < 0) {
        flash_set('error', 'Multiplier values cannot be negative.');
        $this->redirect('/rates');
        return;
      }

      $values[$field] = $num;
    }

    if ($id > 0 && !$this->multiplierProfile($id)) {
      flash_set('error', 'Multiplier profile was not found.');
      $this->redirect('/rates');
      return;
    }

    if ($this->multiplierNameExists($name, $id)) {
      flash_set('error', 'Multiplier profile already exists.');
      $this->redirect('/rates');
      return;
    }

    if ($this->hasPendingMultiplierRequest($id > 0 ? $id : null, $name)) {
      flash_set('error', 'There is already a pending multiplier request for this profile or name.');
      $this->redirect('/rates');
      return;
    }

    $action = $id > 0 ? 'update' : 'create';
    $requestId = $this->createMultiplierRequest($id > 0 ? $id : null, $action, $name, $description, $values, (int)Auth::id());

    AuditLog::log(
      (int)Auth::id(),
      'Payroll Multiplier Profile Submitted',
      "Action: {$action}\nName: {$name}\nDescription: {$description}\nRegular: {$values['regular']}\nRegular OT: {$values['regular_ot']}\nHoliday: {$values['holiday']}\nHoliday OT: {$values['holiday_ot']}\nSpecial Holiday: {$values['special_holiday']}\nSpecial Holiday OT: {$values['special_holiday_ot']}\nSunday: {$values['sunday']}\nSunday OT: {$values['sunday_ot']}\nNight Diff: {$values['ot_night_diff']}"
    );

    $this->notifyMultiplierReviewers(
      'payroll_rate_submitted',
      'Payroll Rate Waiting for Approval',
      "Finance submitted multiplier request #{$requestId}: {$name}.",
      '/rates'
    );

    flash_set('success', 'Multiplier change submitted for Finance Supervisor approval.');
    $this->redirect('/rates');
  }

  public function deleteRate(): void {
    Auth::requireRole('finance');

    $this->ensureMultiplierRequestTable();

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Multiplier profile was not found.');
      $this->redirect('/rates');
      return;
    }

    $profile = $this->multiplierProfile($id);
    if (!$profile) {
      flash_set('error', 'Multiplier profile was not found.');
      $this->redirect('/rates');
      return;
    }

    if ($this->hasPendingMultiplierRequest($id, (string)($profile['name'] ?? ''))) {
      flash_set('error', 'There is already a pending multiplier request for this profile.');
      $this->redirect('/rates');
      return;
    }

    $values = [
      'regular' => (float)($profile['regular'] ?? 0),
      'regular_ot' => (float)($profile['regular_ot'] ?? 0),
      'holiday' => (float)($profile['holiday'] ?? 0),
      'holiday_ot' => (float)($profile['holiday_ot'] ?? 0),
      'special_holiday' => (float)($profile['special_holiday'] ?? 0),
      'special_holiday_ot' => (float)($profile['special_holiday_ot'] ?? 0),
      'sunday' => (float)($profile['sunday'] ?? 0),
      'sunday_ot' => (float)($profile['sunday_ot'] ?? 0),
      'ot_night_diff' => (float)($profile['ot_night_diff'] ?? 0),
    ];

    $requestId = $this->createMultiplierRequest(
      $id,
      'inactive',
      (string)($profile['name'] ?? ''),
      (string)($profile['description'] ?? ''),
      $values,
      (int)Auth::id()
    );

    AuditLog::log(
      (int)Auth::id(),
      'Payroll Multiplier Inactive Submitted',
      "Name: " . (string)($profile['name'] ?? '-') . "\nDescription: " . (string)($profile['description'] ?? '') . "\nMultiplier Profile ID: {$id}"
    );

    $this->notifyMultiplierReviewers(
      'payroll_rate_inactive_submitted',
      'Payroll Rate Inactive Waiting for Approval',
      'Finance submitted multiplier inactive request #' . $requestId . ': ' . (string)($profile['name'] ?? 'Multiplier Profile') . '.',
      '/rates'
    );

    flash_set('success', 'Multiplier inactive request submitted for Finance Supervisor approval.');
    $this->redirect('/rates');
  }

  public function approveRate(): void {
    Auth::requireRole('finance_supervisor');

    $this->ensureMultiplierRequestTable();

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid multiplier approval request.');
      $this->redirect('/rates');
      return;
    }

    try {
      $request = $this->approveMultiplierRequest($id, (int)Auth::id());
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/rates');
      return;
    }

    AuditLog::log(
      (int)Auth::id(),
      'Payroll Multiplier Profile Approved',
      "Request ID: {$id}\nAction: " . (string)($request['action'] ?? '-') . "\nName: " . (string)($request['name'] ?? '-')
    );

    $this->notifyMultiplierSubmitter(
      $request,
      'payroll_rate_approved',
      'Payroll Rate Approved',
      'Finance Supervisor approved multiplier request #' . $id . ': ' . (string)($request['name'] ?? 'Multiplier Profile') . '.'
    );
    $this->notifyMultiplierAgencyUsers(
      'payroll_rate_updated',
      'Payroll Multiplier Rates Updated',
      'A payroll multiplier rate update was approved: ' . (string)($request['name'] ?? 'Multiplier Profile') . '.'
    );

    flash_set('success', 'Multiplier change approved and applied.');
    $this->redirect('/rates');
  }

  public function rejectRate(): void {
    Auth::requireRole('finance_supervisor');

    $this->ensureMultiplierRequestTable();

    $id = (int)($_POST['id'] ?? 0);
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    if ($id <= 0) {
      flash_set('error', 'Invalid multiplier approval request.');
      $this->redirect('/rates');
      return;
    }

    if ($remarks === '') {
      flash_set('error', 'Please enter a rejection reason before rejecting the multiplier request.');
      $this->redirect('/rates');
      return;
    }

    try {
      $request = $this->rejectMultiplierRequest($id, (int)Auth::id(), $remarks);
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/rates');
      return;
    }

    AuditLog::log(
      (int)Auth::id(),
      'Payroll Multiplier Profile Rejected',
      "Request ID: {$id}\nAction: " . (string)($request['action'] ?? '-') . "\nName: " . (string)($request['name'] ?? '-') . "\nRemarks: {$remarks}"
    );

    $message = 'Finance Supervisor rejected multiplier request #' . $id . ': ' . (string)($request['name'] ?? 'Multiplier Profile') . '.';
    if ($remarks !== '') {
      $message .= ' Remarks: ' . $remarks;
    }

    $this->notifyMultiplierSubmitter(
      $request,
      'payroll_rate_rejected',
      'Payroll Rate Rejected',
      $message
    );

    flash_set('success', 'Multiplier change rejected.');
    $this->redirect('/rates');
  }

  private function notifyMultiplierReviewers(string $type, string $title, string $message, string $linkUrl): void {
    $recipientIds = Notification::recipientIds([], null, ['finance_supervisor'], [], [(int)Auth::id()]);

    Notification::notifyUsers($recipientIds, [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => $linkUrl,
    ]);
  }

  private function notifyMultiplierSubmitter(array $request, string $type, string $title, string $message): void {
    $submittedBy = (int)($request['submitted_by'] ?? 0);
    if ($submittedBy <= 0) {
      return;
    }

    Notification::notifyUsers([$submittedBy], [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => '/rates',
    ]);
  }

  private function notifyMultiplierAgencyUsers(string $type, string $title, string $message): void {
    $recipientIds = Notification::recipientIds([], null, ['agency'], [], [(int)Auth::id()]);

    Notification::notifyUsers($recipientIds, [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => '/rates',
    ]);
  }

  private function ensureMultiplierRequestTable(): void {
    static $ready = false;
    if ($ready) {
      return;
    }

    DB::pdo()->exec("
      CREATE TABLE IF NOT EXISTS payroll_multiplier_profile_requests (
        id int(11) NOT NULL AUTO_INCREMENT,
        target_profile_id int(11) DEFAULT NULL,
        action varchar(20) NOT NULL DEFAULT 'create',
        name varchar(120) NOT NULL,
        description varchar(255) DEFAULT NULL,
        regular decimal(10,4) NOT NULL,
        regular_ot decimal(10,4) NOT NULL,
        holiday decimal(10,4) NOT NULL,
        holiday_ot decimal(10,4) NOT NULL,
        special_holiday decimal(10,4) NOT NULL,
        special_holiday_ot decimal(10,4) NOT NULL,
        sunday decimal(10,4) NOT NULL,
        sunday_ot decimal(10,4) NOT NULL,
        ot_night_diff decimal(10,4) NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'pending',
        submitted_by int(11) DEFAULT NULL,
        submitted_at datetime NOT NULL DEFAULT current_timestamp(),
        reviewed_by int(11) DEFAULT NULL,
        reviewed_at datetime DEFAULT NULL,
        remarks varchar(255) DEFAULT NULL,
        created_at datetime NOT NULL DEFAULT current_timestamp(),
        updated_at datetime DEFAULT NULL,
        PRIMARY KEY (id),
        KEY idx_pmpr_status (status),
        KEY idx_pmpr_target (target_profile_id),
        KEY idx_pmpr_submitted_by (submitted_by),
        KEY idx_pmpr_reviewed_by (reviewed_by)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    DB::pdo()->exec("
      ALTER TABLE payroll_multiplier_profiles
      ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER ot_night_diff
    ");

    DB::pdo()->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER multiplier_profile_id
    ");

    $indexSt = DB::pdo()->prepare("
      SHOW INDEX FROM payroll_multiplier_profiles
      WHERE Key_name = 'uniq_payroll_multiplier_profiles_name'
    ");
    $indexSt->execute();
    if ($indexSt->fetch()) {
      DB::pdo()->exec("ALTER TABLE payroll_multiplier_profiles DROP INDEX uniq_payroll_multiplier_profiles_name");
    }

    $ready = true;
  }

  private function multiplierRequests(): array {
    $this->ensureMultiplierRequestTable();

    $rows = DB::pdo()->query("
      SELECT
        r.*,
        submitter.name AS submitted_by_name,
        reviewer.name AS reviewed_by_name,
        target.name AS target_name
      FROM payroll_multiplier_profile_requests r
      LEFT JOIN users submitter ON submitter.id = r.submitted_by
      LEFT JOIN users reviewer ON reviewer.id = r.reviewed_by
      LEFT JOIN payroll_multiplier_profiles target ON target.id = r.target_profile_id
      WHERE r.status IN ('pending', 'rejected')
      ORDER BY
        CASE r.status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END,
        r.id DESC
    ")->fetchAll();

    return is_array($rows) ? $rows : [];
  }

  private function multiplierProfile(int $id): ?array {
    $st = DB::pdo()->prepare("
      SELECT *
      FROM payroll_multiplier_profiles
      WHERE id = ?
        AND is_active = 1
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();

    return is_array($row) ? $row : null;
  }

  private function multiplierNameExists(string $name, int $excludeId = 0): bool {
    if ($excludeId > 0) {
      $st = DB::pdo()->prepare("
        SELECT id
        FROM payroll_multiplier_profiles
        WHERE name = ?
          AND id <> ?
          AND is_active = 1
        LIMIT 1
      ");
      $st->execute([$name, $excludeId]);
    } else {
      $st = DB::pdo()->prepare("
        SELECT id
        FROM payroll_multiplier_profiles
        WHERE name = ?
          AND is_active = 1
        LIMIT 1
      ");
      $st->execute([$name]);
    }

    return (bool)$st->fetch();
  }

  private function hasPendingMultiplierRequest(?int $targetId, string $name): bool {
    $sql = "
      SELECT id
      FROM payroll_multiplier_profile_requests
      WHERE status = 'pending'
        AND (name = ?";
    $params = [$name];

    if ($targetId !== null && $targetId > 0) {
      $sql .= " OR target_profile_id = ?";
      $params[] = $targetId;
    }

    $sql .= ")
      LIMIT 1
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);

    return (bool)$st->fetch();
  }

  private function createMultiplierRequest(?int $targetId, string $action, string $name, string $description, array $values, int $submittedBy): int {
    $st = DB::pdo()->prepare("
      INSERT INTO payroll_multiplier_profile_requests (
        target_profile_id,
        action,
        name,
        description,
        regular,
        regular_ot,
        holiday,
        holiday_ot,
        special_holiday,
        special_holiday_ot,
        sunday,
        sunday_ot,
        ot_night_diff,
        status,
        submitted_by,
        submitted_at,
        created_at,
        updated_at
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW(), NOW(), NOW())
    ");
    $st->execute([
      $targetId,
      $action,
      $name,
      $description !== '' ? $description : null,
      $values['regular'],
      $values['regular_ot'],
      $values['holiday'],
      $values['holiday_ot'],
      $values['special_holiday'],
      $values['special_holiday_ot'],
      $values['sunday'],
      $values['sunday_ot'],
      $values['ot_night_diff'],
      $submittedBy,
    ]);

    $newRequestId = (int)DB::pdo()->lastInsertId();

    return $newRequestId;
  }

  private function multiplierUsageCount(int $id): int {
    DB::pdo()->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER multiplier_profile_id
    ");

    $st = DB::pdo()->prepare("
      SELECT COUNT(*) AS total
      FROM payroll_positions
      WHERE multiplier_profile_id = ?
        AND is_active = 1
    ");
    $st->execute([$id]);

    return (int)($st->fetch()['total'] ?? 0);
  }

  private function approveMultiplierRequest(int $id, int $reviewedBy): array {
    $pdo = DB::pdo();
    $pdo->beginTransaction();

    try {
      $st = $pdo->prepare("
        SELECT *
        FROM payroll_multiplier_profile_requests
        WHERE id = ?
        LIMIT 1
        FOR UPDATE
      ");
      $st->execute([$id]);
      $request = $st->fetch();

      if (!is_array($request)) {
        throw new RuntimeException('Multiplier approval request not found.');
      }

      if ((string)($request['status'] ?? '') !== 'pending') {
        throw new RuntimeException('Only pending multiplier requests can be approved.');
      }

      $action = (string)($request['action'] ?? '');
      $targetId = (int)($request['target_profile_id'] ?? 0);
      $name = (string)($request['name'] ?? '');
      $reviewedByForFk = $this->nullableExistingUserId($reviewedBy);
      $submittedByForFk = $this->nullableExistingUserId((int)($request['submitted_by'] ?? 0));

      if ($action === 'create') {
        if ($this->multiplierNameExists($name)) {
          throw new RuntimeException('Multiplier profile already exists.');
        }

        $apply = $pdo->prepare("
          INSERT INTO payroll_multiplier_profiles (
            name,
            description,
            regular,
            regular_ot,
            holiday,
            holiday_ot,
            special_holiday,
            special_holiday_ot,
            sunday,
            sunday_ot,
            ot_night_diff,
            created_by,
            updated_by,
            created_at,
            updated_at
          ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        $apply->execute([
          $request['name'],
          $request['description'],
          $request['regular'],
          $request['regular_ot'],
          $request['holiday'],
          $request['holiday_ot'],
          $request['special_holiday'],
          $request['special_holiday_ot'],
          $request['sunday'],
          $request['sunday_ot'],
          $request['ot_night_diff'],
          $submittedByForFk,
          $reviewedByForFk,
        ]);
      } elseif ($action === 'update') {
        if ($targetId <= 0 || !$this->multiplierProfile($targetId)) {
          throw new RuntimeException('Target multiplier profile was not found.');
        }

        if ($this->multiplierNameExists($name, $targetId)) {
          throw new RuntimeException('Multiplier profile already exists.');
        }

        $deactivate = $pdo->prepare("
          UPDATE payroll_multiplier_profiles
          SET is_active = 0,
              updated_by = ?,
              updated_at = NOW()
          WHERE id = ?
          LIMIT 1
        ");
        $deactivate->execute([$reviewedByForFk, $targetId]);

        $apply = $pdo->prepare("
          INSERT INTO payroll_multiplier_profiles (
            name,
            description,
            regular,
            regular_ot,
            holiday,
            holiday_ot,
            special_holiday,
            special_holiday_ot,
            sunday,
            sunday_ot,
            ot_night_diff,
            is_active,
            created_by,
            updated_by,
            created_at,
            updated_at
          ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, NOW(), NOW())
        ");
        $apply->execute([
          $request['name'],
          $request['description'],
          $request['regular'],
          $request['regular_ot'],
          $request['holiday'],
          $request['holiday_ot'],
          $request['special_holiday'],
          $request['special_holiday_ot'],
          $request['sunday'],
          $request['sunday_ot'],
          $request['ot_night_diff'],
          $submittedByForFk,
          $reviewedByForFk,
        ]);

        $newProfileId = (int)$pdo->lastInsertId();
        if ($newProfileId > 0) {
          $movePositions = $pdo->prepare("
            UPDATE payroll_positions
            SET multiplier_profile_id = ?,
                updated_by = ?,
                updated_at = NOW()
            WHERE multiplier_profile_id = ?
              AND is_active = 1
          ");
          $movePositions->execute([$newProfileId, $reviewedByForFk, $targetId]);
        }
      } elseif ($action === 'inactive' || $action === 'delete') {
        if ($targetId <= 0 || !$this->multiplierProfile($targetId)) {
          throw new RuntimeException('Target multiplier profile was not found.');
        }

        $apply = $pdo->prepare("
          UPDATE payroll_multiplier_profiles
          SET is_active = 0,
              updated_by = ?,
              updated_at = NOW()
          WHERE id = ?
          LIMIT 1
        ");
        $apply->execute([$reviewedByForFk, $targetId]);
      } else {
        throw new RuntimeException('Unsupported multiplier request action.');
      }

      $mark = $pdo->prepare("
        UPDATE payroll_multiplier_profile_requests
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

  private function rejectMultiplierRequest(int $id, int $reviewedBy, string $remarks = ''): array {
    $remarks = trim($remarks);

    if ($remarks === '') {
      throw new RuntimeException('Rejection reason is required.');
    }

    $st = DB::pdo()->prepare("
      SELECT *
      FROM payroll_multiplier_profile_requests
      WHERE id = ?
      LIMIT 1
    ");
    $st->execute([$id]);
    $request = $st->fetch();

    if (!is_array($request)) {
      throw new RuntimeException('Multiplier approval request not found.');
    }

    if ((string)($request['status'] ?? '') !== 'pending') {
      throw new RuntimeException('Only pending multiplier requests can be rejected.');
    }

    $update = DB::pdo()->prepare("
      UPDATE payroll_multiplier_profile_requests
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

  private function nullableExistingUserId(int $userId): ?int {
    if ($userId <= 0) {
      return null;
    }

    $st = DB::pdo()->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
    $st->execute([$userId]);

    return $st->fetch() ? $userId : null;
  }

  public function create(): void {
    Auth::requireRole('agency');
    $this->redirect('/payroll');
  }

  public function store(): void {
    Auth::requireRole('agency');

    $attendanceApprovalId = (int)($_POST['attendance_approval_id'] ?? 0);
    if ($attendanceApprovalId <= 0) {
      flash_set('error','Please select ready attendance before creating a payroll voucher.');
      $this->redirect('/payroll');
      return;
    }

    $attendanceApproval = $this->findAttendanceApprovalById($attendanceApprovalId);
    if (!$attendanceApproval) {
      flash_set('error','Selected ready attendance was not found. Please refresh and try again.');
      $this->redirect('/payroll');
      return;
    }

    $agencyId = (int)($attendanceApproval['agency_id'] ?? 0);
    $buildingId = (int)($attendanceApproval['building_id'] ?? 0);
    $from = CutoffPeriod::normalizeDate($attendanceApproval['period_start'] ?? '');
    $to = CutoffPeriod::normalizeCutoffEndDate($attendanceApproval['period_end'] ?? '');

    if ($agencyId <= 0 || $buildingId <= 0 || $from === null || $to === null) {
      flash_set('error','Selected ready attendance has incomplete agency, building, or cutoff details.');
      $this->redirect('/payroll');
      return;
    }

    if ($from > $to) {
      flash_set('error','Cutoff start must not be later than cutoff end.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if (!$this->canAccessAgencyBuilding($u, $agencyId, $buildingId)) {
      flash_set('error','Please select a valid building for this agency.');
      $this->redirect('/payroll');
      return;
    }

    $attendanceRedirect = '/attendance?from='.urlencode($from)
      .'&to='.urlencode($to)
      .'&agency_id='.urlencode((string)$agencyId)
      .'&building_id='.urlencode((string)$buildingId);

    $existingRun = PayrollRun::findByAgencyAndCutoff($agencyId, $buildingId, $from, $to);
    if ($existingRun) {
      flash_set('error','A payroll voucher for this agency, building, and cutoff already exists.');
      $this->redirect('/payroll/show?id=' . (int)$existingRun['id']);
      return;
    }

    $attendanceStage = $this->attendanceWorkflowStage($attendanceApproval);

    if (!in_array($attendanceStage, ['operation_approved', 'bu_head_approved'], true)) {
      $label = $this->attendanceWorkflowLabel($attendanceApproval);
      flash_set(
        'error',
        'Payroll cannot be created yet. Attendance for this agency, building, and cutoff must be approved first. Current attendance stage: ' . $label . '.'
      );
      $this->redirect($attendanceRedirect);
      return;
    }

    if (!$this->attendanceApprovalIsFreshForPayroll($attendanceApproval, $agencyId, $buildingId, $from, $to)) {
      flash_set(
        'error',
        'Payroll cannot be created yet. Attendance was changed or refreshed after the last approval, so it must be submitted and approved again.'
      );
      $this->redirect($attendanceRedirect);
      return;
    }

    $pendingRequestBlocker = $this->pendingPayrollRequestBlocker($agencyId, $buildingId, $from, $to);
    if ($pendingRequestBlocker !== null) {
      flash_set('error', (string)$pendingRequestBlocker['message']);
      $this->redirect((string)$pendingRequestBlocker['url']);
      return;
    }

    // Payroll must consume the already approved timesheet snapshot. Regenerating
    // here changes payroll-affecting rows after approval and makes the same
    // attendance period fail the freshness check when a draft voucher is removed.
    $timesheetRefresh = [
      'generated' => 0,
      'overtime_synced' => 0,
    ];
    $attendanceSummary = $this->summaryAttendanceForAgencyRange($agencyId, $from, $to, $buildingId);
    $rowsCount = (int)($attendanceSummary['rows_count'] ?? 0);
    $employeesCount = (int)($attendanceSummary['employees_count'] ?? 0);

    if ($rowsCount <= 0 || $employeesCount <= 0) {
      flash_set(
        'error',
        'Payroll cannot be created because the approved attendance for this building and cutoff has no generated timesheet rows yet.'
      );
      $this->redirect($attendanceRedirect);
      return;
    }

    try {
      $items = PayrollCalculator::computeForAgency($agencyId, $from, $to, $buildingId);
      $items = $this->applyApprovedOvertime($items, $from, $to, $agencyId, $buildingId);
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage() . ' Please ask BU Finance to update the Position / Designation setup before creating payroll.');
      $this->redirect('/payroll');
      return;
    }

    if (empty($items)) {
      flash_set(
        'error',
        'Payroll voucher was not created because no payroll items were generated for the selected building and cutoff.'
      );
      $this->redirect('/payroll');
      return;
    }

    $runId = PayrollRun::create([
      'agency_id'     => $agencyId,
      'building_id'   => $buildingId,
      'cutoff_start'  => $from,
      'cutoff_end'    => $to,
      'created_by'    => (int)Auth::id(),
    ]);

    PayrollItem::deleteByRun($runId);
    PayrollItem::insertMany($runId, $items);
    $paidOvertimeIds = [];
    foreach ($items as $item) {
      foreach ((array)($item['_paid_overtime_request_ids'] ?? []) as $overtimeRequestId) {
        $paidOvertimeIds[] = (int)$overtimeRequestId;
      }
    }
    OvertimeRequest::markPaidByPayrollRun($paidOvertimeIds, $runId);
    PayrollApproval::ensureForRun($runId);

    $itemSummary = $this->summarizePayrollItems($items);

    AuditLog::log((int)Auth::id(), 'Payroll Run Created',
      "Run ID: {$runId}\nAgency ID: {$agencyId}\nBuilding ID: {$buildingId}\nCutoff: {$from} to {$to}\nAttendance Status: approved_by_bu_operation\nAttendance Rows: {$rowsCount}\nAttendance Employees: {$employeesCount}\nTimesheets Refreshed: " . (int)($timesheetRefresh['generated'] ?? 0) . "\nOvertime Synced: " . (int)($timesheetRefresh['overtime_synced'] ?? 0) . "\nPayroll Employees: {$itemSummary['employees']}\nSubtotal: {$itemSummary['subtotal_pay']}\nAdmin Fee: {$itemSummary['admin_fee']}\nTotal Amount: {$itemSummary['total_amount']}\nGross Pay: {$itemSummary['gross_pay']}"
    );

    flash_set(
      'success',
      'Payroll voucher created in draft status from approved attendance. Employees: '
      . $itemSummary['employees']
      . ', total amount: '
      . number_format((float)$itemSummary['total_amount'], 2)
      . '.'
    );

    $this->redirect('/payroll/show?id='.$runId);
  }

  public function show(): void {
    $viewData = $this->voucherViewData((int)($_GET['id'] ?? 0));
    if ($viewData === null) {
      return;
    }

    $this->view('payroll/view', $viewData);
  }

  public function exportPdf(): void {
    Auth::requireRole('admin','operation','agency','finance','bu_head','treasury','security_head');

    $viewData = $this->voucherViewData((int)($_GET['id'] ?? 0));
    if ($viewData === null) {
      return;
    }

    AuditLog::log((int)Auth::id(), 'Payroll Export PDF',
      "Run ID: " . (int)($viewData['run']['id'] ?? 0) . "\nAgency ID: " . (int)($viewData['run']['agency_id'] ?? 0)
    );

    $viewData['standaloneLayout'] = true;
    $this->view('payroll/voucher_pdf', $viewData);
  }

  public function submit(): void {
    Auth::requireRole('agency');

    $id = (int)($_POST['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $approval = PayrollApproval::findByRun($id);

    if (($run['status'] ?? '') !== 'draft' || !PayrollApproval::canSubmit($approval)) {
      flash_set('error','Only draft payroll vouchers can be submitted.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollRun::setStatus($id, 'agency_submitted');
    PayrollApproval::markSubmitted($id, (int)Auth::id(), date('Y-m-d H:i:s'));

    AuditLog::log((int)Auth::id(), 'Payroll Submitted by Agency',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])."\nCutoff: ".$run['cutoff_start']." to ".$run['cutoff_end']
    );

    $this->pushWorkflowNotification(
      $this->notificationRecipients((int)($run['agency_id'] ?? 0), ['agency', 'finance'], ['admin'], [(int)Auth::id()]),
      'payroll_submitted',
      'Payroll Submitted',
      "Payroll run #{$id} was submitted for BU Finance review.",
      '/payroll/show?id=' . $id
    );

    flash_set('success','Payroll voucher submitted by Agency to BU Finance for approval.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function operationApprove(): void {
    Auth::requireRole('operation');

    $id = (int)($_POST['id'] ?? 0);
    flash_set('error','Payroll Operation approval is no longer part of the workflow. Submitted vouchers now go directly to BU Finance.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function financeApprove(): void {
    Auth::requireRole('finance');

    $id = (int)($_POST['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $approval = PayrollApproval::findByRun($id);

    $stage = PayrollApproval::workflowStage($approval);

    if (!in_array((string)($run['status'] ?? ''), ['agency_submitted', 'operation_approved'], true) || !PayrollApproval::canFinanceApprove($approval)) {
      flash_set('error','BU Finance can approve only after Agency submission.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if ($stage !== 'agency_submitted' || !$approval || empty($approval['submitted_at'])) {
      flash_set('error','BU Finance cannot approve yet. Agency must submit the payroll first.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!empty($approval['finance_ack_at'])) {
      flash_set('error','This payroll run was already approved by BU Finance.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollApproval::markFinanceAck($id, (int)Auth::id(), date('Y-m-d H:i:s'));
    PayrollRun::setStatus($id, 'finance_approved');

    AuditLog::log((int)Auth::id(), 'Payroll Approved by BU Finance',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])
    );

    $this->pushWorkflowNotification(
      $this->notificationRecipients((int)($run['agency_id'] ?? 0), ['agency', 'finance', 'bu_head'], ['admin'], [(int)Auth::id()]),
      'payroll_finance_approved',
      'Payroll Approved by BU Finance',
      "Payroll run #{$id} was approved by BU Finance and forwarded to BU Head.",
      '/payroll/show?id=' . $id
    );

    flash_set('success','BU Finance approved the payroll voucher and forwarded it to BU Head.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function buHeadApprove(): void {
    Auth::requireRole('bu_head');

    $id = (int)($_POST['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $approval = PayrollApproval::findByRun($id);

    if (($run['status'] ?? '') !== 'finance_approved' || !PayrollApproval::canBuHeadApprove($approval)) {
      flash_set('error','BU Head can approve only after BU Finance approval.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!$approval || empty($approval['finance_ack_at'])) {
      flash_set('error','BU Head cannot approve yet. BU Finance must approve the payroll first.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!empty($approval['bu_head_received_at'])) {
      flash_set('error','This payroll run was already approved by BU Head.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollApproval::markBuHeadReceived($id, (int)Auth::id(), date('Y-m-d H:i:s'));
    PayrollRun::setStatus($id, 'bu_head_approved');

    AuditLog::log((int)Auth::id(), 'Payroll Approved by BU Head',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])
    );

    $this->pushWorkflowNotification(
      $this->notificationRecipients((int)($run['agency_id'] ?? 0), ['agency', 'finance', 'bu_head', 'treasury'], ['admin'], [(int)Auth::id()]),
      'payroll_bu_head_approved',
      'Payroll Approved by BU Head',
      "Payroll run #{$id} was approved by BU Head. Agency may now upload the invoice in the payroll voucher.",
      '/payroll/show?id=' . $id
    );

    flash_set('success','BU Head approved the payroll voucher. Agency may now upload the invoice.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function uploadInvoice(): void {
    Auth::requireRole('agency');

    $id = (int)($_POST['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $approval = PayrollApproval::findByRun($id);
    if (($run['status'] ?? '') !== 'bu_head_approved' || !empty($approval['finalized_at'])) {
      flash_set('error','Invoice upload is available only after BU Head approval and before Treasury release.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    try {
      $upload = $this->storePayrollDocumentUpload($id, $_FILES['invoice_file'] ?? null, 'invoice');
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollRun::updateInvoice($id, $upload['path'], $upload['original_name'], (int)Auth::id(), date('Y-m-d H:i:s'));

    AuditLog::log((int)Auth::id(), 'Payroll Invoice Uploaded',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])."\nInvoice: ".$upload['original_name']
    );

    $this->pushWorkflowNotification(
      $this->notificationRecipients((int)($run['agency_id'] ?? 0), ['treasury'], ['admin'], [(int)Auth::id()]),
      'payroll_submitted',
      'Payroll Invoice Submitted',
      "Agency uploaded the invoice for payroll run #{$id}. BU Treasury may now review it and release payment.",
      '/payroll/show?id=' . $id
    );

    flash_set('success','Invoice uploaded and submitted to BU Treasury.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function treasuryRelease(): void {
    Auth::requireRole('treasury');

    $id = (int)($_POST['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $approval = PayrollApproval::findByRun($id);

    if (($run['status'] ?? '') === 'treasury_released') {
      flash_set('error','This payroll run was already released by BU Treasury.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (($run['status'] ?? '') !== 'bu_head_approved' || !PayrollApproval::canTreasuryRelease($approval)) {
      flash_set('error','BU Treasury can release payment only after BU Head approval.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!$approval || empty($approval['bu_head_received_at'])) {
      flash_set('error','Cannot release yet. BU Head must approve the payroll first.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!empty($approval['finalized_at'])) {
      flash_set('error','This payroll run was already released by BU Treasury.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (empty($run['invoice_uploaded_at']) || empty($run['invoice_path'])) {
      flash_set('error','BU Treasury cannot release payment until the agency uploads the invoice.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    try {
      $upload = $this->storePayrollDocumentUpload($id, $_FILES['payment_file'] ?? null, 'payment');
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollRun::updatePaymentProof($id, $upload['path'], $upload['original_name'], (int)Auth::id(), date('Y-m-d H:i:s'));
    PayrollRun::setStatus($id, 'treasury_released');
    PayrollApproval::markFinalized($id, (int)Auth::id(), date('Y-m-d H:i:s'));

    AuditLog::log((int)Auth::id(), 'Payroll Released by BU Treasury',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])."\nCutoff: ".$run['cutoff_start']." to ".$run['cutoff_end']."\nPayment Proof: ".$upload['original_name']
    );

    $this->pushWorkflowNotification(
      $this->notificationRecipients((int)($run['agency_id'] ?? 0), ['agency', 'finance', 'bu_head', 'treasury'], ['admin'], [(int)Auth::id()]),
      'payroll_released',
      'Payroll Released by Treasury',
      "Payment for payroll run #{$id} was released by BU Treasury. The uploaded payment proof is available in the payroll voucher.",
      '/payroll/show?id=' . $id
    );

    flash_set('success','Payment proof uploaded and payroll released by BU Treasury.');
    $this->redirect('/payroll/show?id='.$id);
  }

  private function applyApprovedOvertime(array $items, string $from, string $to, int $agencyId, ?int $buildingId = null): array {
    $taxIncludeSubtotal = $this->agencyTaxIncludesSubtotal($agencyId);

    foreach ($items as &$it) {
      $approvedRequests = OvertimeRequest::approvedUnpaidPayrollRequestsForEmployee(
        (int)($it['employee_id'] ?? 0),
        $agencyId,
        $from,
        $to,
        $buildingId
      );
      $approved = 0;
      $paidOvertimeRequestIds = [];
      foreach ($approvedRequests as $approvedRequest) {
        $approved += max(0, (int)($approvedRequest['approved_minutes'] ?? 0));
        $paidOvertimeRequestIds[] = (int)($approvedRequest['id'] ?? 0);
      }
      $it['_paid_overtime_request_ids'] = array_values(array_filter($paidOvertimeRequestIds, static fn(int $id): bool => $id > 0));

      $oldRegularOtMinutes         = (int)($it['regular_ot_minutes'] ?? 0);
      $oldRegularHolidayOtMinutes  = (int)($it['regular_holiday_ot_minutes'] ?? 0);
      $oldSpecialHolidayOtMinutes  = (int)($it['special_holiday_ot_minutes'] ?? 0);
      $oldSundayOtMinutes          = (int)($it['sunday_ot_minutes'] ?? 0);

      $fallbackOldMinutes = (int)($it['ot_minutes'] ?? 0);
      $oldTotalOtMinutes = $oldRegularOtMinutes
        + $oldRegularHolidayOtMinutes
        + $oldSpecialHolidayOtMinutes
        + $oldSundayOtMinutes;

      if ($oldTotalOtMinutes <= 0) {
        $oldTotalOtMinutes = $fallbackOldMinutes;
      }

      if ($approved < 0) {
        $approved = 0;
      }

      if ($oldTotalOtMinutes <= 0 && $approved <= 0) {
        $it['regular_ot_minutes'] = 0;
        $it['regular_holiday_ot_minutes'] = 0;
        $it['special_holiday_ot_minutes'] = 0;
        $it['sunday_ot_minutes'] = 0;
        $it['ot_minutes'] = 0;

        $it['regular_ot_pay'] = 0.00;
        $it['regular_holiday_ot_pay'] = 0.00;
        $it['special_holiday_ot_pay'] = 0.00;
        $it['sunday_ot_pay'] = 0.00;
      } elseif ($oldTotalOtMinutes <= 0) {
        $hourlyRate = max(0.0, (float)($it['hourly_rate'] ?? 0));
        $regularOtMultiplier = max(0.0, (float)($it['regular_ot_multiplier'] ?? 0));
        $it['regular_ot_minutes'] = $approved;
        $it['regular_holiday_ot_minutes'] = 0;
        $it['special_holiday_ot_minutes'] = 0;
        $it['sunday_ot_minutes'] = 0;
        $it['ot_minutes'] = $approved;

        $it['regular_ot_pay'] = round($hourlyRate * ($approved / 60.0) * $regularOtMultiplier, 2);
        $it['regular_holiday_ot_pay'] = 0.00;
        $it['special_holiday_ot_pay'] = 0.00;
        $it['sunday_ot_pay'] = 0.00;
      } else {
        $carryForwardMinutes = max(0, $approved - $oldTotalOtMinutes);
        $approved = min($approved, $oldTotalOtMinutes);

        $ratios = [
          'regular_ot'          => $oldRegularOtMinutes,
          'regular_holiday_ot'  => $oldRegularHolidayOtMinutes,
          'special_holiday_ot'  => $oldSpecialHolidayOtMinutes,
          'sunday_ot'           => $oldSundayOtMinutes,
        ];

        if (array_sum($ratios) <= 0 && $fallbackOldMinutes > 0) {
          $ratios['regular_ot'] = $fallbackOldMinutes;
        }

        $newMinutes = [
          'regular_ot'          => 0,
          'regular_holiday_ot'  => 0,
          'special_holiday_ot'  => 0,
          'sunday_ot'           => 0,
        ];

        $remainders = [];
        $allocated = 0;

        foreach ($ratios as $key => $oldMinutes) {
          if ($oldTotalOtMinutes <= 0 || $oldMinutes <= 0 || $approved <= 0) {
            $newMinutes[$key] = 0;
            $remainders[$key] = 0;
            continue;
          }

          $exact = ($approved * $oldMinutes) / $oldTotalOtMinutes;
          $base = (int)floor($exact);
          $newMinutes[$key] = $base;
          $remainders[$key] = $exact - $base;
          $allocated += $base;
        }

        $remaining = max(0, $approved - $allocated);
        if ($remaining > 0) {
          arsort($remainders);
          foreach ($remainders as $key => $fraction) {
            if ($remaining <= 0) {
              break;
            }
            if (($ratios[$key] ?? 0) <= 0) {
              continue;
            }
            $newMinutes[$key]++;
            $remaining--;
          }
        }

        $it['regular_ot_minutes'] = $newMinutes['regular_ot'];
        $it['regular_holiday_ot_minutes'] = $newMinutes['regular_holiday_ot'];
        $it['special_holiday_ot_minutes'] = $newMinutes['special_holiday_ot'];
        $it['sunday_ot_minutes'] = $newMinutes['sunday_ot'];

        $it['regular_ot_pay'] = $this->recomputePayFromMinuteRatio((float)($it['regular_ot_pay'] ?? 0), $oldRegularOtMinutes, $newMinutes['regular_ot']);
        $it['regular_holiday_ot_pay'] = $this->recomputePayFromMinuteRatio((float)($it['regular_holiday_ot_pay'] ?? 0), $oldRegularHolidayOtMinutes, $newMinutes['regular_holiday_ot']);
        $it['special_holiday_ot_pay'] = $this->recomputePayFromMinuteRatio((float)($it['special_holiday_ot_pay'] ?? 0), $oldSpecialHolidayOtMinutes, $newMinutes['special_holiday_ot']);
        $it['sunday_ot_pay'] = $this->recomputePayFromMinuteRatio((float)($it['sunday_ot_pay'] ?? 0), $oldSundayOtMinutes, $newMinutes['sunday_ot']);

        if ($carryForwardMinutes > 0) {
          $hourlyRate = max(0.0, (float)($it['hourly_rate'] ?? 0));
          $regularOtMultiplier = max(0.0, (float)($it['regular_ot_multiplier'] ?? 0));
          $it['regular_ot_minutes'] += $carryForwardMinutes;
          $it['regular_ot_pay'] = round(
            (float)($it['regular_ot_pay'] ?? 0) + ($hourlyRate * ($carryForwardMinutes / 60.0) * $regularOtMultiplier),
            2
          );
        }

        $it['ot_minutes'] = (int)($it['regular_ot_minutes'] ?? 0)
          + (int)($it['regular_holiday_ot_minutes'] ?? 0)
          + (int)($it['special_holiday_ot_minutes'] ?? 0)
          + (int)($it['sunday_ot_minutes'] ?? 0);
      }

      $it['ot_pay'] = round(
        (float)($it['regular_ot_pay'] ?? 0)
        + (float)($it['regular_holiday_ot_pay'] ?? 0)
        + (float)($it['special_holiday_ot_pay'] ?? 0)
        + (float)($it['sunday_ot_pay'] ?? 0),
        2
      );

      $it['subtotal_pay'] = round(
        (float)($it['regular_pay'] ?? 0)
        + (float)($it['regular_ot_pay'] ?? 0)
        + (float)($it['regular_holiday_pay'] ?? 0)
        + (float)($it['regular_holiday_ot_pay'] ?? 0)
        + (float)($it['special_holiday_pay'] ?? 0)
        + (float)($it['special_holiday_ot_pay'] ?? 0)
        + (float)($it['sunday_pay'] ?? 0)
        + (float)($it['sunday_ot_pay'] ?? 0)
        + (float)($it['night_diff_pay'] ?? 0),
        2
      );

      $adjustments = (float)($it['adjustments'] ?? 0);
      $agencyRate = $this->normalizeTaxRate($it['agency_rate'] ?? 0);
      $vatRate = $this->normalizeTaxRate($it['vat_rate'] ?? 0);
      $withholdingRate = $this->normalizeTaxRate($it['withholding_rate'] ?? 0);

      $it['admin_fee'] = round((float)($it['subtotal_pay'] ?? 0) * $agencyRate, 2);
      $taxBase = $taxIncludeSubtotal
        ? ((float)($it['subtotal_pay'] ?? 0) + (float)($it['admin_fee'] ?? 0))
        : (float)($it['admin_fee'] ?? 0);
      $it['vat_amount'] = round($taxBase * $vatRate, 2);
      $it['withholding_tax'] = round($taxBase * $withholdingRate, 2);
      $it['total_amount'] = round(
        (float)($it['subtotal_pay'] ?? 0)
        + (float)($it['admin_fee'] ?? 0)
        + (float)($it['vat_amount'] ?? 0)
        - (float)($it['withholding_tax'] ?? 0),
        2
      );
      $it['gross_pay'] = round((float)$it['total_amount'] + $adjustments, 2);

      $calculationData = $it['calculation_data'] ?? null;
      if (is_array($calculationData)) {
        $calculationData['final_components'] = [
          'regular' => ['minutes' => (int)($it['regular_minutes'] ?? 0), 'pay' => round((float)($it['regular_pay'] ?? 0), 2)],
          'regular_ot' => ['minutes' => (int)($it['regular_ot_minutes'] ?? 0), 'pay' => round((float)($it['regular_ot_pay'] ?? 0), 2)],
          'holiday' => ['minutes' => (int)($it['regular_holiday_minutes'] ?? 0), 'pay' => round((float)($it['regular_holiday_pay'] ?? 0), 2)],
          'holiday_ot' => ['minutes' => (int)($it['regular_holiday_ot_minutes'] ?? 0), 'pay' => round((float)($it['regular_holiday_ot_pay'] ?? 0), 2)],
          'special_holiday' => ['minutes' => (int)($it['special_holiday_minutes'] ?? 0), 'pay' => round((float)($it['special_holiday_pay'] ?? 0), 2)],
          'special_holiday_ot' => ['minutes' => (int)($it['special_holiday_ot_minutes'] ?? 0), 'pay' => round((float)($it['special_holiday_ot_pay'] ?? 0), 2)],
          'sunday' => ['minutes' => (int)($it['sunday_minutes'] ?? 0), 'pay' => round((float)($it['sunday_pay'] ?? 0), 2)],
          'sunday_ot' => ['minutes' => (int)($it['sunday_ot_minutes'] ?? 0), 'pay' => round((float)($it['sunday_ot_pay'] ?? 0), 2)],
          'night_diff' => ['minutes' => (int)($it['night_diff_minutes'] ?? 0), 'pay' => round((float)($it['night_diff_pay'] ?? 0), 2)],
        ];
        $calculationData['final_totals'] = [
          'subtotal' => round((float)($it['subtotal_pay'] ?? 0), 2),
          'agency_fee' => round((float)($it['admin_fee'] ?? 0), 2),
          'vat' => round((float)($it['vat_amount'] ?? 0), 2),
          'withholding' => round((float)($it['withholding_tax'] ?? 0), 2),
          'adjustments' => round((float)($it['adjustments'] ?? 0), 2),
          'gross' => round((float)($it['gross_pay'] ?? 0), 2),
        ];
        $it['calculation_data'] = $calculationData;
      }
    }
    unset($it);

    return $items;
  }

  private function recomputePayFromMinuteRatio(float $oldPay, int $oldMinutes, int $newMinutes): float {
    if ($oldPay <= 0 || $oldMinutes <= 0 || $newMinutes <= 0) {
      return 0.00;
    }
    return round(($oldPay / $oldMinutes) * $newMinutes, 2);
  }

  public function exportCsv(): void {
    Auth::requireRole('admin','operation','agency','finance','bu_head','treasury','security_head');

    $id = (int)($_GET['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      http_response_code(404);
      echo "Not found";
      exit;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $items = $this->hydratePayrollItemsWithTaxes(PayrollItem::byRun($id), (int)($run['agency_id'] ?? 0));
    $items = $this->attachPayrollItemAttendanceTimes($items, $run);

    AuditLog::log((int)Auth::id(), 'Payroll Export CSV',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])
    );

    $attendanceDateColumns = $this->payrollVoucherAttendanceDateColumns(
      (string)($run['cutoff_start'] ?? ''),
      (string)($run['cutoff_end'] ?? '')
    );
    $attendanceHeaders = array_map(static function (array $day): string {
      return (string)($day['label'] ?? '');
    }, $attendanceDateColumns);

    $header = array_merge([
      'Employee No','Name','Position',
    ], $attendanceHeaders, [
      'Days Present','Hours Worked','Late(min)','UT(min)',
      'OT(min)','ND(min)','Regular Pay','OT Pay','Holiday','OT Holiday','Special Holiday',
      'OT Special Holiday','Sunday','OT Sunday','OT ND','Subtotal','Agency Fee','VAT','Withholding Tax','Total Amount',
      'Adjustments','Gross Pay'
    ]);

    $rows = [];
    foreach ($items as $it) {
      $attendanceByDate = is_array($it['attendance_times_by_date'] ?? null) ? $it['attendance_times_by_date'] : [];
      $attendanceValues = [];
      foreach ($attendanceDateColumns as $day) {
        $dateKey = (string)($day['date'] ?? '');
        $attendanceValues[] = $attendanceByDate[$dateKey] ?? '';
      }

      $rows[] = array_merge([
        $it['employee_no'],
        $it['last_name'].', '.$it['first_name'],
        $it['position'],
      ], $attendanceValues, [
        $it['days_present'],
        $it['hours_worked'],
        $it['late_minutes'],
        $it['ut_minutes'],
        $it['ot_minutes'],
        $it['nd_minutes'],
        $it['regular_pay'] ?? 0,
        $it['regular_ot_pay'] ?? 0,
        $it['regular_holiday_pay'] ?? 0,
        $it['regular_holiday_ot_pay'] ?? 0,
        $it['special_holiday_pay'] ?? 0,
        $it['special_holiday_ot_pay'] ?? 0,
        $it['sunday_pay'] ?? 0,
        $it['sunday_ot_pay'] ?? 0,
        $it['night_diff_pay'] ?? 0,
        $it['subtotal_pay'] ?? 0,
        $it['admin_fee'] ?? 0,
        $it['vat_amount'] ?? 0,
        $it['withholding_tax'] ?? 0,
        $it['total_amount'] ?? 0,
        $it['adjustments'],
        $it['gross_pay'],
      ]);
    }

    $csv = ExportService::csv($header, $rows);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="payroll_voucher_run_'.$id.'.csv"');
    echo $csv;
    exit;
  }

  private function payrollVoucherAttendanceDateColumns(string $from, string $to): array {
    $fromTs = strtotime($from);
    $toTs = strtotime($to);
    if ($fromTs === false || $toTs === false) {
      return [];
    }

    if ($fromTs > $toTs) {
      [$fromTs, $toTs] = [$toTs, $fromTs];
    }

    $days = [];
    $cursor = $fromTs;
    while ($cursor <= $toTs && count($days) < 31) {
      $days[] = [
        'date' => date('Y-m-d', $cursor),
        'label' => date('M d', $cursor),
      ];

      $cursor = strtotime('+1 day', $cursor);
      if ($cursor === false) {
        break;
      }
    }

    return $days;
  }

  private function voucherViewData(int $id): ?array {
    Auth::requireRole('admin','operation','agency','finance','bu_head','treasury','security_head');

    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return null;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo 'Forbidden';
      exit;
    }

    $items = $this->hydratePayrollItemsWithTaxes(PayrollItem::byRun($id), (int)($run['agency_id'] ?? 0));
    $items = $this->attachPayrollItemAttendanceTimes($items, $run);
    $approval = PayrollApproval::findByRun($id);

    $summary = [
      'employees'                 => 0,
      'days'                      => 0,
      'hours'                     => 0.0,
      'late_min'                  => 0,
      'ut_min'                    => 0,
      'ot_min'                    => 0,
      'nd_min'                    => 0,
      'regular_pay'               => 0.0,
      'regular_ot_pay'            => 0.0,
      'regular_holiday_pay'       => 0.0,
      'regular_holiday_ot_pay'    => 0.0,
      'special_holiday_pay'       => 0.0,
      'special_holiday_ot_pay'    => 0.0,
      'sunday_pay'                => 0.0,
      'sunday_ot_pay'             => 0.0,
      'night_diff_pay'            => 0.0,
      'subtotal_pay'              => 0.0,
      'admin_fee'                 => 0.0,
      'vat_amount'                => 0.0,
      'withholding_tax'           => 0.0,
      'total_amount'              => 0.0,
      'base'                      => 0.0,
      'holiday'                   => 0.0,
      'ot_pay'                    => 0.0,
      'nd_pay'                    => 0.0,
      'adjustments'               => 0.0,
      'gross'                     => 0.0,
    ];

    foreach ($items as $it) {
      $summary['employees']              += 1;
      $summary['days']                   += (int)($it['days_present'] ?? 0);
      $summary['hours']                  += (float)($it['hours_worked'] ?? 0);
      $summary['late_min']               += (int)($it['late_minutes'] ?? 0);
      $summary['ut_min']                 += (int)($it['ut_minutes'] ?? 0);
      $summary['ot_min']                 += (int)($it['ot_minutes'] ?? 0);
      $summary['nd_min']                 += (int)($it['nd_minutes'] ?? 0);
      $summary['regular_pay']            += (float)($it['regular_pay'] ?? 0);
      $summary['regular_ot_pay']         += (float)($it['regular_ot_pay'] ?? 0);
      $summary['regular_holiday_pay']    += (float)($it['regular_holiday_pay'] ?? 0);
      $summary['regular_holiday_ot_pay'] += (float)($it['regular_holiday_ot_pay'] ?? 0);
      $summary['special_holiday_pay']    += (float)($it['special_holiday_pay'] ?? 0);
      $summary['special_holiday_ot_pay'] += (float)($it['special_holiday_ot_pay'] ?? 0);
      $summary['sunday_pay']             += (float)($it['sunday_pay'] ?? 0);
      $summary['sunday_ot_pay']          += (float)($it['sunday_ot_pay'] ?? 0);
      $summary['night_diff_pay']         += (float)($it['night_diff_pay'] ?? 0);
      $summary['subtotal_pay']           += (float)($it['subtotal_pay'] ?? 0);
      $summary['admin_fee']              += (float)($it['admin_fee'] ?? 0);
      $summary['vat_amount']             += (float)($it['vat_amount'] ?? 0);
      $summary['withholding_tax']        += (float)($it['withholding_tax'] ?? 0);
      $summary['total_amount']           += (float)($it['total_amount'] ?? 0);
      $summary['base']                   += (float)($it['base_pay'] ?? 0);
      $summary['holiday']                += (float)($it['holiday_pay'] ?? 0);
      $summary['ot_pay']                 += (float)($it['ot_pay'] ?? 0);
      $summary['nd_pay']                 += (float)($it['nd_pay'] ?? 0);
      $summary['adjustments']            += (float)($it['adjustments'] ?? 0);
      $summary['gross']                  += (float)($it['gross_pay'] ?? 0);
    }

    foreach ([
      'hours','regular_pay','regular_ot_pay','regular_holiday_pay','regular_holiday_ot_pay',
      'special_holiday_pay','special_holiday_ot_pay','sunday_pay','sunday_ot_pay',
      'night_diff_pay','subtotal_pay','admin_fee','vat_amount','withholding_tax','total_amount','base','holiday',
      'ot_pay','nd_pay','adjustments','gross'
    ] as $key) {
      $summary[$key] = round((float)$summary[$key], 2);
    }

    $run['workflow_stage'] = PayrollApproval::workflowStage($approval);
    $run['workflow_label'] = PayrollApproval::stageLabel($approval);
    $run['next_action_label'] = PayrollApproval::nextActionLabel($approval);
    if (($run['status'] ?? '') === 'bu_head_approved') {
      $run['next_action_label'] = !empty($run['invoice_uploaded_at'])
        ? 'Waiting for BU Treasury payment release'
        : 'Waiting for Agency invoice upload';
    }

    $agencyId = (int)($run['agency_id'] ?? 0);
    $buildingId = (int)($run['building_id'] ?? 0);
    $cutoffStart = (string)($run['cutoff_start'] ?? '');
    $cutoffEnd = (string)($run['cutoff_end'] ?? '');
    $sourceEmployeeIds = $this->payrollItemEmployeeIds($items);
    $sourceAttendanceRows = [];
    $sourceScheduleRows = [];
    $sourceHolidays = [];
    $sourceAttendanceLogRows = [];
    $sourceOvertimeRows = [];
    $sourceRelieverRows = [];
    $sourceDayOffRows = [];

    if ($agencyId > 0 && $cutoffStart !== '' && $cutoffEnd !== '') {
      $sourceBuildingId = $buildingId > 0 ? $buildingId : null;
      $sourceAttendanceRows = !empty($sourceEmployeeIds)
        ? Timesheet::payrollRangeForAgencyWithEmployee($agencyId, $cutoffStart, $cutoffEnd, $sourceBuildingId, $sourceEmployeeIds)
        : [];
      $sourceScheduleRows = EmployeeSchedule::all($agencyId, $cutoffStart, $cutoffEnd, null, $sourceBuildingId);
      $sourceAttendanceLogRows = AttendanceLog::range($cutoffStart, $cutoffEnd, $agencyId, $sourceBuildingId ? [$sourceBuildingId] : []);
      $sourceHolidays = $this->voucherSourceHolidays($cutoffStart, $cutoffEnd, $sourceBuildingId);
      $sourceOvertimeRows = $this->voucherSourceOvertimeRequests($agencyId, $sourceEmployeeIds, $cutoffStart, $cutoffEnd, $sourceBuildingId);
      $sourceRelieverRows = $this->voucherSourceRelieverRequests($agencyId, $sourceEmployeeIds, $cutoffStart, $cutoffEnd, $sourceBuildingId);
      $sourceDayOffRows = $this->voucherSourceDayOffRequests($agencyId, $sourceEmployeeIds, $cutoffStart, $cutoffEnd, $sourceBuildingId);
    }

    $items = $this->attachPayrollItemCalculationDetails(
      $items,
      $sourceScheduleRows,
      $agencyId,
      $cutoffStart
    );

    return [
      'run' => $run,
      'items' => $items,
      'approval' => $approval,
      'summary' => $summary,
      'workflowTimeline' => PayrollApproval::timeline($approval),
      'nextActionLabel' => $run['next_action_label'],
      'sourceAttendanceRows' => $sourceAttendanceRows,
      'sourceScheduleRows' => $sourceScheduleRows,
      'sourceAttendanceLogRows' => $sourceAttendanceLogRows,
      'sourceHolidays' => $sourceHolidays,
      'sourceOvertimeRows' => $sourceOvertimeRows,
      'sourceRelieverRows' => $sourceRelieverRows,
      'sourceDayOffRows' => $sourceDayOffRows,
      'sourceConnectionCounts' => [
        'attendance' => count($sourceAttendanceRows),
        'schedule' => count($sourceScheduleRows),
        'holidays' => count($sourceHolidays),
        'overtime' => count($sourceOvertimeRows),
        'reliever' => count($sourceRelieverRows),
        'dayoff' => count($sourceDayOffRows),
      ],
    ];
  }

  private function attachPayrollItemCalculationDetails(
    array $items,
    array $scheduleRows,
    int $agencyId,
    string $effectiveDate
  ): array {
    $scheduleRatesByEmployee = [];
    foreach ($scheduleRows as $scheduleRow) {
      $employeeId = (int)($scheduleRow['employee_id'] ?? 0);
      $positionName = trim((string)($scheduleRow['position_name'] ?? $scheduleRow['position'] ?? ''));
      if ($employeeId <= 0 || $positionName === '') {
        continue;
      }

      $dailyRate = max(0.0, (float)($scheduleRow['daily_rate'] ?? 0));
      $hourlyRate = max(0.0, (float)($scheduleRow['hourly_rate'] ?? 0));
      $rateKey = strtolower($positionName)
        . '|' . number_format($dailyRate, 8, '.', '')
        . '|' . number_format($hourlyRate, 8, '.', '');
      if (!isset($scheduleRatesByEmployee[$employeeId][$rateKey])) {
        $scheduleRatesByEmployee[$employeeId][$rateKey] = [
          'position_name' => $positionName,
          'daily_rate' => $dailyRate,
          'hourly_rate' => $hourlyRate,
          'work_date' => (string)($scheduleRow['work_date'] ?? $effectiveDate),
        ];
      }
    }

    foreach ($items as &$item) {
      if (!is_array($item)) {
        continue;
      }

      $existingCalculation = $item['calculation_data'] ?? null;
      if (is_string($existingCalculation) && trim($existingCalculation) !== '') {
        continue;
      }
      if (is_array($existingCalculation) && $existingCalculation !== []) {
        continue;
      }

      $employeeId = (int)($item['employee_id'] ?? 0);
      $rateRows = array_values($scheduleRatesByEmployee[$employeeId] ?? []);
      if ($rateRows === []) {
        continue;
      }

      $positionDetails = [];
      foreach ($rateRows as $rateRow) {
        $positionName = (string)$rateRow['position_name'];
        $rates = PayrollCalculator::getRatesForPosition(
          $positionName,
          $agencyId,
          (string)($rateRow['work_date'] ?? $effectiveDate)
        ) ?? [];
        $dailyRate = (float)($rateRow['daily_rate'] ?? 0);
        $hourlyRate = (float)($rateRow['hourly_rate'] ?? 0);
        if ($dailyRate <= 0) {
          $dailyRate = max(0.0, (float)($rates['daily_rate'] ?? 0));
        }
        if ($hourlyRate <= 0) {
          $hourlyRate = max(0.0, (float)($rates['hourly_rate'] ?? 0));
        }

        $positionDetails[] = [
          'position_name' => $positionName,
          'rate_year' => (int)($rates['rate_year'] ?? 0),
          'annual_working_days' => (int)($rates['annual_working_days'] ?? 0),
          'monthly_salary' => round((float)($rates['monthly_salary'] ?? 0), 4),
          'monthly_no_of_days' => round((float)($rates['monthly_no_of_days'] ?? 0), 4),
          'regular_hours_per_day' => round((float)($rates['regular_hours_per_day'] ?? 0), 4),
          'daily_rate' => round($dailyRate, 6),
          'hourly_rate' => round($hourlyRate, 6),
          'uses_monthly_salary_basis' => false,
          'uses_semimonthly_day_factor' => false,
          'components' => [
            'regular' => ['multiplier' => round((float)($rates['regular'] ?? 1), 6)],
            'regular_ot' => ['multiplier' => round((float)($rates['regular_ot'] ?? 0), 6)],
            'holiday' => ['multiplier' => round((float)($rates['holiday'] ?? 0), 6)],
            'holiday_ot' => ['multiplier' => round((float)($rates['holiday_ot'] ?? 0), 6)],
            'special_holiday' => ['multiplier' => round((float)($rates['special_holiday'] ?? 0), 6)],
            'special_holiday_ot' => ['multiplier' => round((float)($rates['special_holiday_ot'] ?? 0), 6)],
            'sunday' => ['multiplier' => round((float)($rates['sunday'] ?? 0), 6)],
            'sunday_ot' => ['multiplier' => round((float)($rates['sunday_ot'] ?? 0), 6)],
          ],
        ];
      }

      $positionNames = array_values(array_unique(array_map(
        static fn(array $detail): string => (string)($detail['position_name'] ?? ''),
        $positionDetails
      )));
      if (trim((string)($item['position_name'] ?? '')) === '') {
        $item['position_name'] = implode(' / ', array_filter($positionNames));
      }
      $singlePosition = count($positionDetails) === 1 ? $positionDetails[0] : null;
      $legacyHourlyRate = max(0.0, (float)($singlePosition['hourly_rate'] ?? 0));
      $legacyComponents = is_array($singlePosition['components'] ?? null)
        ? $singlePosition['components']
        : [];
      $minutesFromStoredPay = static function (
        float $pay,
        float $hourlyRate,
        float $multiplier,
        int $fallbackMinutes = 0
      ): int {
        if ($pay > 0 && $hourlyRate > 0 && $multiplier > 0) {
          return max(0, (int)round(($pay / ($hourlyRate * $multiplier)) * 60.0));
        }

        return max(0, $fallbackMinutes);
      };
      $legacyComponent = static function (
        string $key,
        string $payKey,
        int $fallbackMinutes = 0
      ) use ($item, $legacyHourlyRate, $legacyComponents, $minutesFromStoredPay): array {
        $pay = round((float)($item[$payKey] ?? 0), 2);
        $multiplier = max(0.0, (float)($legacyComponents[$key]['multiplier'] ?? 0));
        return [
          'minutes' => $minutesFromStoredPay($pay, $legacyHourlyRate, $multiplier, $fallbackMinutes),
          'pay' => $pay,
        ];
      };
      $item['calculation_data'] = [
        'version' => 1,
        'legacy_voucher_fallback' => true,
        'positions' => $positionDetails,
        'final_components' => [
          'regular' => $legacyComponent('regular', 'regular_pay'),
          'regular_ot' => $legacyComponent('regular_ot', 'regular_ot_pay'),
          'holiday' => $legacyComponent('holiday', 'regular_holiday_pay'),
          'holiday_ot' => $legacyComponent('holiday_ot', 'regular_holiday_ot_pay'),
          'special_holiday' => $legacyComponent('special_holiday', 'special_holiday_pay'),
          'special_holiday_ot' => $legacyComponent('special_holiday_ot', 'special_holiday_ot_pay'),
          'sunday' => $legacyComponent('sunday', 'sunday_pay'),
          'sunday_ot' => $legacyComponent('sunday_ot', 'sunday_ot_pay'),
          'night_diff' => ['minutes' => (int)($item['nd_minutes'] ?? 0), 'pay' => round((float)($item['night_diff_pay'] ?? 0), 2)],
        ],
      ];
    }
    unset($item);

    return $items;
  }

  private function payrollItemEmployeeIds(array $items): array {
    $ids = [];
    foreach ($items as $item) {
      $id = (int)($item['employee_id'] ?? 0);
      if ($id > 0) {
        $ids[$id] = $id;
      }
    }

    return array_values($ids);
  }

  private function attachPayrollItemAttendanceTimes(array $items, array $run): array {
    if (empty($items)) {
      return $items;
    }

    $agencyId = (int)($run['agency_id'] ?? 0);
    $buildingId = (int)($run['building_id'] ?? 0);
    $cutoffStart = trim((string)($run['cutoff_start'] ?? ''));
    $cutoffEnd = trim((string)($run['cutoff_end'] ?? ''));
    $employeeIds = $this->payrollItemEmployeeIds($items);

    if ($agencyId <= 0 || $cutoffStart === '' || $cutoffEnd === '' || empty($employeeIds)) {
      foreach ($items as &$item) {
        $item['attendance_times'] = '-';
        $item['attendance_times_by_date'] = [];
        $item['attendance_time_rows'] = [];
      }
      unset($item);
      return $items;
    }

    $attendanceRows = Timesheet::payrollRangeForAgencyWithEmployee(
      $agencyId,
      $cutoffStart,
      $cutoffEnd,
      $buildingId > 0 ? $buildingId : null,
      $employeeIds
    );

    $timesByEmployee = [];
    $timesByEmployeeDate = [];
    $timeRowsByEmployee = [];
    foreach ($attendanceRows as $row) {
      $employeeId = (int)($row['employee_id'] ?? 0);
      $workDate = trim((string)($row['work_date'] ?? ''));
      $timeIn = trim((string)($row['time_in'] ?? ''));
      $timeOut = trim((string)($row['time_out'] ?? ''));
      if ($employeeId <= 0 || $workDate === '') {
        continue;
      }

      $timeLabel = $this->payrollVoucherAttendanceTimeRangeLabel($timeIn, $timeOut);
      $timesByEmployee[$employeeId][] = $this->payrollVoucherAttendanceTimeLabel($workDate, $timeIn, $timeOut);
      $timesByEmployeeDate[$employeeId][$workDate] = $timeLabel;
      $timeRowsByEmployee[$employeeId][] = [
        'date' => $workDate,
        'date_label' => $this->payrollVoucherAttendanceDateLabel($workDate),
        'in' => $this->payrollVoucherAttendanceSingleTimeLabel($timeIn),
        'out' => $this->payrollVoucherAttendanceSingleTimeLabel($timeOut),
        'time' => $timeLabel,
        'minutes_worked' => (int)($row['minutes_worked'] ?? 0),
        'total' => $this->reportDtrHours((int)($row['minutes_worked'] ?? 0)),
      ];
    }

    foreach ($items as &$item) {
      $employeeId = (int)($item['employee_id'] ?? 0);
      $labels = $employeeId > 0 ? ($timesByEmployee[$employeeId] ?? []) : [];
      $item['attendance_times'] = $labels !== [] ? count($labels) . ' day' . (count($labels) === 1 ? '' : 's') : '-';
      $item['attendance_times_by_date'] = $employeeId > 0 ? ($timesByEmployeeDate[$employeeId] ?? []) : [];
      $item['attendance_time_rows'] = $employeeId > 0 ? ($timeRowsByEmployee[$employeeId] ?? []) : [];
    }
    unset($item);

    return $items;
  }

  private function payrollVoucherAttendanceDateLabel(string $workDate): string {
    $dateTs = strtotime($workDate);
    return $dateTs !== false ? date('M d', $dateTs) : $workDate;
  }

  private function payrollVoucherAttendanceTimeRangeLabel(string $timeIn, string $timeOut): string {
    return $this->payrollVoucherAttendanceSingleTimeLabel($timeIn) . ' - ' . $this->payrollVoucherAttendanceSingleTimeLabel($timeOut);
  }

  private function payrollVoucherAttendanceSingleTimeLabel(string $value): string {
    $formatTime = static function (string $value): string {
      $value = trim($value);
      if ($value === '') {
        return '-';
      }

      $ts = strtotime($value);
      return $ts !== false ? date('h:i A', $ts) : $value;
    };

    return $formatTime($value);
  }

  private function payrollVoucherAttendanceTimeLabel(string $workDate, string $timeIn, string $timeOut): string {
    return $this->payrollVoucherAttendanceDateLabel($workDate) . ': ' . $this->payrollVoucherAttendanceTimeRangeLabel($timeIn, $timeOut);
  }

  private function voucherSourceHolidays(string $from, string $to, ?int $buildingId = null): array {
    if ($from === '' || $to === '') {
      return [];
    }

    return array_slice(Holiday::allForBuilding($buildingId, $from, $to), 0, 200);
  }

  private function pendingPayrollRequestBlocker(int $agencyId, int $buildingId, string $from, string $to): ?array {
    $pendingBuHeadOvertime = $this->countPendingPayrollOvertimeRequests($agencyId, $buildingId, $from, $to, ['pending_bu_head']);
    if ($pendingBuHeadOvertime > 0) {
      return [
        'message' => "Payroll cannot be created yet. {$pendingBuHeadOvertime} overtime request(s) in this cutoff still need approval.",
        'url' => $this->approvalQueueUrl('/attendance/overtime', 'pending_bu_head', $agencyId, $from, $to),
      ];
    }

    $pendingDraftOvertime = $this->countPendingPayrollOvertimeRequests($agencyId, $buildingId, $from, $to, ['pending']);
    if ($pendingDraftOvertime > 0) {
      return [
        'message' => "Payroll cannot be created yet. {$pendingDraftOvertime} overtime request(s) in this cutoff still need agency submission.",
        'url' => $this->approvalQueueUrl('/attendance/overtime', 'pending', $agencyId, $from, $to),
      ];
    }

    $pendingReliever = $this->countPendingPayrollRelieverRequests($agencyId, $buildingId, $from, $to);
    if ($pendingReliever > 0) {
      return [
        'message' => "Payroll cannot be created yet. {$pendingReliever} reliever posting request(s) in this cutoff still need approval.",
        'url' => $this->approvalQueueUrl('/attendance/reliever', 'pending', $agencyId, $from, $to),
      ];
    }

    $pendingDayOff = $this->countPendingPayrollDayOffRequests($agencyId, $buildingId, $from, $to);
    if ($pendingDayOff > 0) {
      return [
        'message' => "Payroll cannot be created yet. {$pendingDayOff} change day-off request(s) in this cutoff still need approval.",
        'url' => $this->approvalQueueUrl('/attendance/dayoff', 'pending', $agencyId, $from, $to),
      ];
    }

    return null;
  }

  private function approvalQueueUrl(string $path, string $status, int $agencyId, string $from, string $to): string {
    return $path . '?' . http_build_query([
      'status' => $status,
      'agency_id' => $agencyId,
      'from' => $from,
      'to' => $to,
    ]);
  }

  private function countPendingPayrollOvertimeRequests(int $agencyId, int $buildingId, string $from, string $to, array $statuses): int {
    $statuses = array_values(array_unique(array_filter(array_map('strval', $statuses), static fn(string $status): bool => trim($status) !== '')));
    if ($statuses === []) {
      return 0;
    }

    $statusPlaceholders = implode(',', array_fill(0, count($statuses), '?'));

    $st = DB::pdo()->prepare("
      SELECT COUNT(DISTINCT otr.id) AS pending_count
      FROM overtime_requests otr
      LEFT JOIN timesheets t ON t.id = otr.timesheet_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = otr.employee_id
       AND es.agency_id = otr.agency_id
       AND es.work_date = otr.work_date
      WHERE otr.agency_id = ?
        AND otr.work_date BETWEEN ? AND ?
        AND otr.status IN ({$statusPlaceholders})
        AND COALESCE(t.building_id, es.building_id, ?) = ?
    ");
    $st->execute(array_merge([$agencyId, $from, $to], $statuses, [$buildingId, $buildingId]));
    return (int)($st->fetch()['pending_count'] ?? 0);
  }

  private function countPendingPayrollRelieverRequests(int $agencyId, int $buildingId, string $from, string $to): int {
    RelieverPostingRequest::ensureRelieverEmployeeColumn();

    $st = DB::pdo()->prepare("
      SELECT COUNT(DISTINCT rpr.id) AS pending_count
      FROM reliever_posting_requests rpr
      LEFT JOIN employee_schedules es
        ON es.employee_id = rpr.employee_id
       AND es.agency_id = rpr.agency_id
       AND es.work_date = rpr.duty_date
      WHERE rpr.agency_id = ?
        AND rpr.duty_date BETWEEN ? AND ?
        AND rpr.status = 'pending'
        AND COALESCE(es.building_id, ?) = ?
    ");
    $st->execute([$agencyId, $from, $to, $buildingId, $buildingId]);
    return (int)($st->fetch()['pending_count'] ?? 0);
  }

  private function countPendingPayrollDayOffRequests(int $agencyId, int $buildingId, string $from, string $to): int {
    ChangeDayOffRequest::ensureSchema();

    $st = DB::pdo()->prepare("
      SELECT COUNT(DISTINCT cdr.id) AS pending_count
      FROM change_dayoff_requests cdr
      LEFT JOIN employee_schedules es_effective
        ON es_effective.employee_id = cdr.employee_id
       AND es_effective.agency_id = cdr.agency_id
       AND es_effective.work_date = cdr.effective_date
      LEFT JOIN employee_schedules es_current
        ON es_current.employee_id = cdr.employee_id
       AND es_current.agency_id = cdr.agency_id
       AND es_current.work_date = cdr.current_rest_date
      WHERE cdr.agency_id = ?
        AND (
          cdr.effective_date BETWEEN ? AND ?
          OR cdr.current_rest_date BETWEEN ? AND ?
        )
        AND cdr.status = 'pending'
        AND COALESCE(es_effective.building_id, es_current.building_id, ?) = ?
    ");
    $st->execute([$agencyId, $from, $to, $from, $to, $buildingId, $buildingId]);
    return (int)($st->fetch()['pending_count'] ?? 0);
  }

  private function voucherSourceOvertimeRequests(
    int $agencyId,
    array $employeeIds,
    string $from,
    string $to,
    ?int $buildingId
  ): array {
    $employeeIds = $this->normalizeSourceEmployeeIds($employeeIds);
    if ($agencyId <= 0 || empty($employeeIds) || $from === '' || $to === '') {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
    $params = array_merge([$agencyId], $employeeIds, [$from, $to]);
    $buildingFilter = '';

    if (($buildingId ?? 0) > 0) {
      $buildingFilter = " AND COALESCE(t.building_id, es.building_id, ?) = ? ";
      $params[] = (int)$buildingId;
      $params[] = (int)$buildingId;
    }

    $sql = "
      SELECT DISTINCT
        otr.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        COALESCE(tb.name, sb.name) AS building_name
      FROM overtime_requests otr
      JOIN employees e ON e.id = otr.employee_id
      LEFT JOIN timesheets t ON t.id = otr.timesheet_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = otr.employee_id
       AND es.work_date = otr.work_date
      LEFT JOIN buildings tb ON tb.id = t.building_id
      LEFT JOIN buildings sb ON sb.id = es.building_id
      WHERE otr.agency_id = ?
        AND otr.employee_id IN ({$placeholders})
        AND otr.work_date BETWEEN ? AND ?
        {$buildingFilter}
      ORDER BY otr.work_date ASC, e.last_name ASC, e.first_name ASC, otr.id ASC
      LIMIT 500
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  private function voucherSourceRelieverRequests(
    int $agencyId,
    array $employeeIds,
    string $from,
    string $to,
    ?int $buildingId
  ): array {
    RelieverPostingRequest::ensureRelieverEmployeeColumn();

    $employeeIds = $this->normalizeSourceEmployeeIds($employeeIds);
    if ($agencyId <= 0 || empty($employeeIds) || $from === '' || $to === '') {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
    $params = array_merge([$agencyId], $employeeIds, $employeeIds, [$from, $to]);
    $buildingFilter = '';

    if (($buildingId ?? 0) > 0) {
      $buildingFilter = " AND COALESCE(es.building_id, ?) = ? ";
      $params[] = (int)$buildingId;
      $params[] = (int)$buildingId;
    }

    $sql = "
      SELECT DISTINCT
        rpr.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        re.employee_no AS reliever_employee_no,
        CONCAT(TRIM(COALESCE(re.first_name, '')), ' ', TRIM(COALESCE(re.last_name, ''))) AS reliever_employee_name,
        b.name AS building_name
      FROM reliever_posting_requests rpr
      JOIN employees e ON e.id = rpr.employee_id
      LEFT JOIN employees re ON re.id = rpr.reliever_employee_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = rpr.employee_id
       AND es.work_date = rpr.duty_date
      LEFT JOIN buildings b ON b.id = es.building_id
      WHERE rpr.agency_id = ?
        AND (
          rpr.employee_id IN ({$placeholders})
          OR rpr.reliever_employee_id IN ({$placeholders})
        )
        AND rpr.duty_date BETWEEN ? AND ?
        {$buildingFilter}
      ORDER BY rpr.duty_date ASC, e.last_name ASC, e.first_name ASC, rpr.id ASC
      LIMIT 500
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  private function voucherSourceDayOffRequests(
    int $agencyId,
    array $employeeIds,
    string $from,
    string $to,
    ?int $buildingId
  ): array {
    $employeeIds = $this->normalizeSourceEmployeeIds($employeeIds);
    if ($agencyId <= 0 || empty($employeeIds) || $from === '' || $to === '') {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
    $params = array_merge([$agencyId], $employeeIds, [$from, $to, $from, $to]);
    $buildingFilter = '';

    if (($buildingId ?? 0) > 0) {
      $buildingFilter = " AND COALESCE(es_effective.building_id, es_current.building_id, ?) = ? ";
      $params[] = (int)$buildingId;
      $params[] = (int)$buildingId;
    }

    $sql = "
      SELECT DISTINCT
        cdr.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        COALESCE(be.name, bc.name) AS building_name
      FROM change_dayoff_requests cdr
      JOIN employees e ON e.id = cdr.employee_id
      LEFT JOIN employee_schedules es_effective
        ON es_effective.employee_id = cdr.employee_id
       AND es_effective.work_date = cdr.effective_date
      LEFT JOIN employee_schedules es_current
        ON es_current.employee_id = cdr.employee_id
       AND es_current.work_date = cdr.current_rest_date
      LEFT JOIN buildings be ON be.id = es_effective.building_id
      LEFT JOIN buildings bc ON bc.id = es_current.building_id
      WHERE cdr.agency_id = ?
        AND cdr.employee_id IN ({$placeholders})
        AND (
          cdr.effective_date BETWEEN ? AND ?
          OR cdr.current_rest_date BETWEEN ? AND ?
        )
        {$buildingFilter}
      ORDER BY COALESCE(cdr.effective_date, cdr.current_rest_date) ASC, e.last_name ASC, e.first_name ASC, cdr.id ASC
      LIMIT 500
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  private function normalizeSourceEmployeeIds(array $employeeIds): array {
    return array_values(array_unique(array_filter(array_map('intval', $employeeIds), static fn(int $id): bool => $id > 0)));
  }

  private function summarizePayrollItems(array $items): array {
    $summary = [
      'employees' => 0,
      'subtotal_pay' => 0.0,
      'admin_fee' => 0.0,
      'vat_amount' => 0.0,
      'withholding_tax' => 0.0,
      'total_amount' => 0.0,
      'gross_pay' => 0.0,
    ];

    foreach ($items as $it) {
      $summary['employees'] += 1;
      $summary['subtotal_pay'] += (float)($it['subtotal_pay'] ?? 0);
      $summary['admin_fee'] += (float)($it['admin_fee'] ?? 0);
      $summary['vat_amount'] += (float)($it['vat_amount'] ?? 0);
      $summary['withholding_tax'] += (float)($it['withholding_tax'] ?? 0);
      $summary['total_amount'] += (float)($it['total_amount'] ?? 0);
      $summary['gross_pay'] += (float)($it['gross_pay'] ?? 0);
    }

    $summary['subtotal_pay'] = round((float)$summary['subtotal_pay'], 2);
    $summary['admin_fee'] = round((float)$summary['admin_fee'], 2);
    $summary['vat_amount'] = round((float)$summary['vat_amount'], 2);
    $summary['withholding_tax'] = round((float)$summary['withholding_tax'], 2);
    $summary['total_amount'] = round((float)$summary['total_amount'], 2);
    $summary['gross_pay'] = round((float)$summary['gross_pay'], 2);

    return $summary;
  }

  private function hydratePayrollItemsWithTaxes(array $items, int $agencyId = 0): array {
    $taxSetting = $this->taxSettingForAgency($agencyId);
    $vatRate = $this->normalizeTaxRate($taxSetting['vat_rate'] ?? 0);
    $withholdingRate = $this->normalizeTaxRate($taxSetting['withholding_rate'] ?? 0);
    $taxIncludeSubtotal = $this->agencyTaxIncludesSubtotal($agencyId);

    foreach ($items as &$item) {
      if (!is_array($item)) {
        continue;
      }

      $adminFee = round((float)($item['admin_fee'] ?? 0), 2);
      $subtotalPay = round((float)($item['subtotal_pay'] ?? 0), 2);
      $taxBase = $taxIncludeSubtotal ? ($subtotalPay + $adminFee) : $adminFee;
      $vatAmount = round($taxBase * $vatRate, 2);
      $withholdingTax = round($taxBase * $withholdingRate, 2);
      $totalAmount = round(
        $subtotalPay
        + $adminFee
        + $vatAmount
        - $withholdingTax,
        2
      );
      $grossPay = round($totalAmount + (float)($item['adjustments'] ?? 0), 2);

      $item['vat_rate'] = $vatRate;
      $item['withholding_rate'] = $withholdingRate;
      $item['vat_amount'] = $vatAmount;
      $item['withholding_tax'] = $withholdingTax;
      $item['total_amount'] = $totalAmount;
      $item['gross_pay'] = max(0.0, $grossPay);
    }
    unset($item);

    return $items;
  }

  private function taxSettingForAgency(int $agencyId): ?array {
    $agency = $agencyId > 0 ? Agency::find($agencyId) : null;
    $taxSettingId = is_array($agency) ? (int)($agency['tax_setting_id'] ?? 0) : 0;
    $taxSetting = $taxSettingId > 0 ? TaxSetting::find($taxSettingId) : null;

    if (!empty($taxSetting['id'])) {
      return $taxSetting;
    }

    return TaxSetting::current();
  }

  private function agencyTaxIncludesSubtotal(int $agencyId): bool {
    $agency = $agencyId > 0 ? Agency::find($agencyId) : null;
    return is_array($agency) && (int)($agency['tax_include_subtotal'] ?? 0) === 1;
  }

  private function normalizeTaxRate($value): float {
    $rate = max(0.0, (float)$value);

    if ($rate > 1) {
      $rate /= 100.0;
    }

    return $rate;
  }

  private function canAccessRun(array $user, array $run): bool {
    $role = $user['role'] ?? '';

    if ($role === 'admin') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === (int)($run['agency_id'] ?? 0);
    }

    if (in_array($role, ['operation', 'finance', 'bu_head', 'treasury', 'finance_supervisor', 'security_head'], true)) {
      $buildingId = (int)($run['building_id'] ?? 0);
      if ($buildingId > 0) {
        return $this->canAccessAgencyBuilding($user, (int)($run['agency_id'] ?? 0), $buildingId);
      }

      return $this->canAccessAgency($user, (int)($run['agency_id'] ?? 0));
    }

    return false;
  }

  private function canAccessAgency(array $user, int $agencyId): bool {
    $role = $user['role'] ?? '';

    if ($role === 'admin') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if (!in_array($role, ['operation', 'finance', 'bu_head', 'treasury', 'finance_supervisor', 'security_head'], true)) {
      return false;
    }

    $agency = Agency::find($agencyId);
    if (!$agency) {
      return false;
    }

    if ($role === 'security_head' && strtolower(trim(($agency['category'] ?? ''))) !== 'security') {
      return false;
    }
    if ($role === 'operation' && strtolower(trim(($agency['category'] ?? ''))) !== 'housekeeping') {
      return false;
    }

    $buildingIds = $this->userBuildingIds($user);
    return Agency::overlapsBuildings($agency, $buildingIds);
  }

  private function canAccessAgencyBuilding(array $user, int $agencyId, int $buildingId): bool {
    if ($agencyId <= 0 || $buildingId <= 0) {
      return false;
    }

    $agency = Agency::find($agencyId);
    if (!$agency || !Agency::usesBuilding($agency, $buildingId)) {
      return false;
    }

    $role = (string)($user['role'] ?? '');
    if ($role === 'admin') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if (in_array($role, ['operation', 'finance', 'bu_head', 'treasury', 'finance_supervisor', 'security_head'], true)) {
      return in_array($buildingId, $this->userBuildingIds($user), true);
    }

    return false;
  }

  private function userBuildingIds(array $user): array {
    $ids = $user['building_ids'] ?? [];

    if (!is_array($ids) || empty($ids)) {
      $single = (int)($user['building_id'] ?? 0);
      $ids = $single > 0 ? [$single] : [];
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
    sort($ids);

    return $ids;
  }

  private function payrollBuildingOptionsForAgencies(array $agencies): array {
    $buildingMap = [];
    foreach (Building::all() as $building) {
      $id = (int)($building['id'] ?? 0);
      if ($id > 0) {
        $buildingMap[$id] = $building;
      }
    }

    $optionsByAgency = [];
    foreach ($agencies as $agency) {
      $agencyId = (int)($agency['id'] ?? 0);
      if ($agencyId <= 0) {
        continue;
      }

      $options = [];
      foreach (Agency::assignedBuildingIds($agency) as $buildingId) {
        $building = $buildingMap[$buildingId] ?? null;
        $label = $building ? trim((string)($building['name'] ?? '')) : '';
        $code = $building ? trim((string)($building['building_code'] ?? '')) : '';

        if ($label === '' && $code !== '') {
          $label = $code;
        }
        if ($label === '') {
          $label = 'Building #' . $buildingId;
        }

        $options[] = [
          'id' => $buildingId,
          'name' => $label,
        ];
      }

      $optionsByAgency[$agencyId] = $options;
    }

    return $optionsByAgency;
  }

  private function readyAttendancePeriodsForPayroll(array $user, array $agencies): array {
    $role = (string)($user['role'] ?? '');
    if (!in_array($role, ['admin', 'agency'], true)) {
      return [];
    }

    $agencyIds = array_values(array_unique(array_filter(
      array_map(static fn(array $agency): int => (int)($agency['id'] ?? 0), $agencies),
      static fn(int $agencyId): bool => $agencyId > 0
    )));

    if (empty($agencyIds)) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($agencyIds), '?'));
    $st = DB::pdo()->prepare("
      SELECT
        aa.id AS approval_id,
        aa.agency_id,
        a.name AS agency_name,
        aa.building_id,
        b.name AS building_name,
        aa.period_start,
        aa.period_end,
        COALESCE(aa.bu_head_approved_at, aa.operation_approved_at, aa.updated_at, aa.created_at) AS approved_at
      FROM attendance_approvals aa
      JOIN agencies a ON a.id = aa.agency_id
      JOIN buildings b ON b.id = aa.building_id
      LEFT JOIN payroll_runs pr
        ON pr.agency_id = aa.agency_id
       AND pr.building_id = aa.building_id
       AND pr.cutoff_start = aa.period_start
       AND pr.cutoff_end = aa.period_end
      WHERE aa.agency_id IN ({$placeholders})
        AND aa.workflow_type = 'attendance'
        AND aa.building_id > 0
        AND pr.id IS NULL
        AND (
          aa.status = 'bu_head_approved'
          OR aa.operation_approved_at IS NOT NULL
          OR aa.bu_head_approved_at IS NOT NULL
        )
      ORDER BY aa.period_end DESC, aa.period_start DESC, a.name ASC, b.name ASC
    ");
    $st->execute($agencyIds);

    $periods = [];
    foreach ($st->fetchAll() as $row) {
      $agencyId = (int)($row['agency_id'] ?? 0);
      $buildingId = (int)($row['building_id'] ?? 0);
      $periodStart = trim((string)($row['period_start'] ?? ''));
      $periodEnd = trim((string)($row['period_end'] ?? ''));

      if (
        $agencyId <= 0 ||
        $buildingId <= 0 ||
        $periodStart === '' ||
        $periodEnd === '' ||
        !$this->canAccessAgencyBuilding($user, $agencyId, $buildingId)
      ) {
        continue;
      }

      $approval = $this->findAttendanceApproval($agencyId, $periodStart, $periodEnd, $buildingId);
      if (!$this->attendanceApprovalIsFreshForPayroll($approval, $agencyId, $buildingId, $periodStart, $periodEnd)) {
        continue;
      }

      $attendanceSummary = $this->summaryAttendanceForAgencyRange($agencyId, $periodStart, $periodEnd, $buildingId);
      if ((int)($attendanceSummary['rows_count'] ?? 0) <= 0 || (int)($attendanceSummary['employees_count'] ?? 0) <= 0) {
        continue;
      }

      $periods[] = [
        'approval_id' => (int)($row['approval_id'] ?? 0),
        'agency_id' => $agencyId,
        'agency_name' => (string)($row['agency_name'] ?? 'Agency'),
        'building_id' => $buildingId,
        'building_name' => (string)($row['building_name'] ?? 'Building'),
        'period_start' => $periodStart,
        'period_end' => $periodEnd,
        'approved_at' => (string)($row['approved_at'] ?? ''),
      ];
    }

    return $periods;
  }

  private function findAttendanceApproval(int $agencyId, string $from, string $to, ?int $buildingId = null): ?array {
    $scopeBuildingId = max(0, (int)($buildingId ?? 0));
    $st = DB::pdo()->prepare("SELECT * FROM attendance_approvals WHERE agency_id = ? AND building_id = ? AND workflow_type = 'attendance' AND period_start = ? AND period_end = ? LIMIT 1");
    $st->execute([$agencyId, $scopeBuildingId, $from, $to]);
    $row = $st->fetch();
    return $row ?: null;
  }

  private function findAttendanceApprovalById(int $approvalId): ?array {
    if ($approvalId <= 0) {
      return null;
    }

    $st = DB::pdo()->prepare("SELECT * FROM attendance_approvals WHERE id = ? AND workflow_type = 'attendance' LIMIT 1");
    $st->execute([$approvalId]);
    $row = $st->fetch();
    return $row ?: null;
  }

  private function attendanceApprovalIsFreshForPayroll(?array $approval, int $agencyId, int $buildingId, string $from, string $to): bool {
    if (!in_array($this->attendanceWorkflowStage($approval), ['operation_approved', 'bu_head_approved'], true)) {
      return false;
    }

    $approvedAt = trim((string)(($approval['bu_head_approved_at'] ?? '') ?: ($approval['operation_approved_at'] ?? '')));
    if ($approvedAt === '') {
      return false;
    }

    $latestTimesheetUpdate = $this->latestAttendanceTimesheetTimestamp($agencyId, $buildingId, $from, $to);
    if ($latestTimesheetUpdate === '') {
      return false;
    }

    return strtotime($approvedAt) !== false
      && strtotime($latestTimesheetUpdate) !== false
      && strtotime($approvedAt) >= strtotime($latestTimesheetUpdate);
  }

  private function latestAttendanceTimesheetTimestamp(int $agencyId, int $buildingId, string $from, string $to): string {
    if ($agencyId <= 0 || $buildingId <= 0 || trim($from) === '' || trim($to) === '') {
      return '';
    }

    $st = DB::pdo()->prepare("
      SELECT MAX(COALESCE(t.updated_at, t.created_at)) AS latest_timesheet_at
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = t.employee_id
       AND es.work_date = t.work_date
      WHERE e.agency_id = ?
        AND t.work_date BETWEEN ? AND ?
        AND COALESCE(t.building_id, es.building_id) = ?
    ");
    $st->execute([$agencyId, $from, $to, $buildingId]);

    return trim((string)($st->fetch()['latest_timesheet_at'] ?? ''));
  }

  private function summaryAttendanceForAgencyRange(int $agencyId, string $from, string $to, ?int $buildingId = null): array {
    return Timesheet::payrollSummaryByAgencyRange($agencyId, $from, $to, $buildingId);
  }

  private function attendanceWorkflowStage(?array $approval): string {
    if (!$approval) {
      return 'draft';
    }

    $status = strtolower(trim((string)($approval['status'] ?? '')));
    if ($status === 'bu_head_approved') {
      return 'bu_head_approved';
    }

    if (!empty($approval['bu_head_approved_at'])) {
      return 'bu_head_approved';
    }
    if (!empty($approval['operation_approved_at'])) {
      return 'operation_approved';
    }
    if (!empty($approval['submitted_at'])) {
      return 'agency_submitted';
    }
    return 'draft';
  }

  private function attendanceWorkflowLabel(?array $approval): string {
    return match ($this->attendanceWorkflowStage($approval)) {
      'agency_submitted' => 'Submitted by Agency',
      'operation_approved' => 'Approved by BU Operation / Ready for Payroll',
      'bu_head_approved' => 'Approved / Ready for Payroll',
      default => 'Draft',
    };
  }

  private function analyticsVisibleAgencies(array $user): array {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin') {
      return Agency::all();
    }

    if ($role === 'agency') {
      $agencyId = (int)($user['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        return [];
      }

      $agency = Agency::find($agencyId);
      return $agency ? [$agency] : [];
    }

    if (in_array($role, ['operation', 'finance', 'bu_head', 'treasury', 'finance_supervisor', 'security_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        return [];
      }

      return array_values(array_filter(Agency::all(), function (array $agency) use ($buildingIds, $role): bool {
        if (!Agency::overlapsBuildings($agency, $buildingIds)) {
          return false;
        }
        if ($role === 'security_head') {
          return strtolower(trim(($agency['category'] ?? ''))) === 'security';
        }
        if ($role === 'operation') {
          return strtolower(trim(($agency['category'] ?? ''))) === 'housekeeping';
        }
        return true;
      }));
    }

    return [];
  }

  private function analyticsSelectionContext(array $user): array {
    $currentYear = (int)date('Y');
    $selectedYear = (int)($_GET['year'] ?? $currentYear);

    if ($selectedYear < ($currentYear - 5) || $selectedYear > ($currentYear + 1)) {
      $selectedYear = $currentYear;
    }

    $agencies = $this->analyticsVisibleAgencies($user);
    $allowedAgencyIds = array_values(array_filter(array_map(
      static fn(array $agency): int => (int)($agency['id'] ?? 0),
      $agencies
    )));

    $selectedAgencyId = null;
    if (($user['role'] ?? '') === 'agency') {
      $selectedAgencyId = (int)($user['agency_id'] ?? 0);
    } else {
      $requestedAgencyId = (int)($_GET['agency_id'] ?? 0);
      if ($requestedAgencyId > 0) {
        if (!in_array($requestedAgencyId, $allowedAgencyIds, true) || !$this->canAccessAgency($user, $requestedAgencyId)) {
          http_response_code(403);
          echo 'Forbidden';
          exit;
        }

        $selectedAgencyId = $requestedAgencyId;
      }
    }

    $selectedAgencyName = 'All visible agencies';
    foreach ($agencies as $agency) {
      if ((int)($agency['id'] ?? 0) === (int)$selectedAgencyId) {
        $selectedAgencyName = (string)($agency['name'] ?? 'Selected Agency');
        break;
      }
    }

    if (($user['role'] ?? '') === 'agency' && $selectedAgencyId) {
      $selectedAgencyName = $selectedAgencyName !== 'All visible agencies'
        ? $selectedAgencyName
        : 'Your agency';
    }

    return [
      'currentYear' => $currentYear,
      'selectedYear' => $selectedYear,
      'agencies' => $agencies,
      'selectedAgencyId' => $selectedAgencyId,
      'selectedAgencyName' => $selectedAgencyName,
    ];
  }

  private function analyticsScope(array $user, ?int $agencyId, int $year): array {
    $yearStart = sprintf('%04d-01-01', $year);
    $yearEnd = sprintf('%04d-12-31', $year);
    $role = (string)($user['role'] ?? '');

    $where = ['pr.cutoff_end BETWEEN ? AND ?'];
    $params = [$yearStart, $yearEnd];

    if ($role === 'agency') {
      $resolvedAgencyId = (int)($user['agency_id'] ?? 0);
      if ($resolvedAgencyId <= 0) {
        $where[] = '1 = 0';
      } else {
        $where[] = 'pr.agency_id = ?';
        $params[] = $resolvedAgencyId;
      }
    } elseif ($agencyId !== null && $agencyId > 0) {
      $where[] = 'pr.agency_id = ?';
      $params[] = $agencyId;
    } elseif (in_array($role, ['operation', 'finance', 'bu_head', 'treasury', 'finance_supervisor', 'security_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        $where[] = '1 = 0';
      } else {
        $where[] = 'pr.building_id IN (' . implode(',', array_fill(0, count($buildingIds), '?')) . ')';
        $params = array_merge($params, $buildingIds);
      }
    }

    return [
      'where' => implode(' AND ', $where),
      'params' => $params,
    ];
  }

  private function analyticsFinishedPayrollVoucherDates(array $user, ?int $agencyId, int $year): array {
    // Returns distinct cutoff_end dates for payroll runs where workflow stage is treasury_released.
    $role = (string)($user['role'] ?? '');

    $yearStart = sprintf('%04d-01-01', $year);
    $yearEnd = sprintf('%04d-12-31', $year);

    $where = ['pr.status = ?','pr.cutoff_end BETWEEN ? AND ?'];
    $params = ['treasury_released', $yearStart, $yearEnd];

    if ($role === 'agency') {
      $resolvedAgencyId = (int)($user['agency_id'] ?? 0);
      if ($resolvedAgencyId <= 0) {
        $where[] = '1 = 0';
      } else {
        $where[] = 'pr.agency_id = ?';
        $params[] = $resolvedAgencyId;
      }
    } elseif ($agencyId !== null && $agencyId > 0) {
      $where[] = 'pr.agency_id = ?';
      $params[] = $agencyId;
    } elseif (in_array($role, ['operation','finance','bu_head','treasury','finance_supervisor','security_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        $where[] = '1 = 0';
      } else {
        $where[] = 'pr.building_id IN (' . implode(',', array_fill(0, count($buildingIds), '?')) . ')';
        $params = array_merge($params, $buildingIds);
      }
    } else {
      $where[] = '1 = 0';
    }

    $sql = "
      SELECT
        DISTINCT pr.cutoff_end AS cutoff_end
      FROM payroll_runs pr
      WHERE " . implode(' AND ', $where) . "
      ORDER BY pr.cutoff_end DESC
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();

    $dates = [];
    foreach (is_array($rows) ? $rows : [] as $row) {
      $cutoffEnd = trim((string)($row['cutoff_end'] ?? ''));
      if ($cutoffEnd === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $cutoffEnd)) {
        continue;
      }
      $dates[] = [
        'value' => $cutoffEnd,
        'label' => $cutoffEnd,
      ];
    }

    return $dates;
  }

  private function analyticsSummary(array $user, ?int $agencyId, int $year): array {
    $scope = $this->analyticsScope($user, $agencyId, $year);

    $sql = "
      SELECT
        COUNT(DISTINCT pi.employee_id) AS headcount,
        COUNT(DISTINCT pr.id) AS payroll_runs,
        COALESCE(SUM(pi.subtotal_pay), 0) AS total_payroll,
        COALESCE(SUM(pi.base_pay), 0) AS total_salaries,
        COALESCE(SUM(COALESCE(pi.holiday_pay, 0) + COALESCE(pi.ot_pay, 0) + COALESCE(pi.nd_pay, 0) + COALESCE(pi.adjustments, 0)), 0) AS total_benefits,
        COALESCE(AVG(pi.base_pay), 0) AS average_salary,
        COALESCE(AVG(COALESCE(pi.holiday_pay, 0) + COALESCE(pi.ot_pay, 0) + COALESCE(pi.nd_pay, 0) + COALESCE(pi.adjustments, 0)), 0) AS average_benefit
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      LEFT JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      WHERE {$scope['where']}
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($scope['params']);
    $row = $st->fetch();

    return [
      'headcount' => (int)($row['headcount'] ?? 0),
      'payroll_runs' => (int)($row['payroll_runs'] ?? 0),
      'total_payroll' => round((float)($row['total_payroll'] ?? 0), 2),
      'total_salaries' => round((float)($row['total_salaries'] ?? 0), 2),
      'total_benefits' => round((float)($row['total_benefits'] ?? 0), 2),
      'average_salary' => round((float)($row['average_salary'] ?? 0), 2),
      'average_benefit' => round((float)($row['average_benefit'] ?? 0), 2),
    ];
  }

  private function analyticsMonthlyTotals(array $user, ?int $agencyId, int $year): array {
    $scope = $this->analyticsScope($user, $agencyId, $year);

    $sql = "
      SELECT
        MONTH(pr.cutoff_end) AS month_number,
        COUNT(DISTINCT pr.id) AS payroll_runs,
        COALESCE(SUM(pi.subtotal_pay), 0) AS total_payroll
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      LEFT JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      WHERE {$scope['where']}
      GROUP BY MONTH(pr.cutoff_end)
      ORDER BY MONTH(pr.cutoff_end) ASC
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($scope['params']);
    $rows = $st->fetchAll();

    $months = [];
    foreach ([
      1 => 'Jan',
      2 => 'Feb',
      3 => 'Mar',
      4 => 'Apr',
      5 => 'May',
      6 => 'Jun',
      7 => 'Jul',
      8 => 'Aug',
      9 => 'Sep',
      10 => 'Oct',
      11 => 'Nov',
      12 => 'Dec',
    ] as $monthNumber => $monthLabel) {
      $months[$monthNumber] = [
        'month_number' => $monthNumber,
        'month_label' => $monthLabel,
        'payroll_runs' => 0,
        'total_payroll' => 0.0,
      ];
    }

    foreach ($rows as $row) {
      $monthNumber = (int)($row['month_number'] ?? 0);
      if (!isset($months[$monthNumber])) {
        continue;
      }

      $months[$monthNumber]['payroll_runs'] = (int)($row['payroll_runs'] ?? 0);
      $months[$monthNumber]['total_payroll'] = round((float)($row['total_payroll'] ?? 0), 2);
    }

    return array_values($months);
  }

  private function analyticsPayrollBreakdown(array $user, ?int $agencyId, int $year): array {
    $scope = $this->analyticsScope($user, $agencyId, $year);

    $sql = "
      SELECT
        COALESCE(SUM(pi.base_pay), 0) AS salary,
        COALESCE(SUM(pi.ot_pay), 0) AS overtime,
        COALESCE(SUM(pi.holiday_pay), 0) AS holiday,
        COALESCE(SUM(pi.nd_pay), 0) AS night_diff,
        COALESCE(SUM(pi.adjustments), 0) AS adjustments
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      LEFT JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      WHERE {$scope['where']}
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($scope['params']);
    $row = $st->fetch();

    return [
      'salary' => round((float)($row['salary'] ?? 0), 2),
      'overtime' => round((float)($row['overtime'] ?? 0), 2),
      'holiday' => round((float)($row['holiday'] ?? 0), 2),
      'night_diff' => round((float)($row['night_diff'] ?? 0), 2),
      'adjustments' => round((float)($row['adjustments'] ?? 0), 2),
    ];
  }

  private function analyticsStatusBreakdown(array $user, ?int $agencyId, int $year): array {
    $scope = $this->analyticsScope($user, $agencyId, $year);

    $sql = "
      SELECT
        pr.status,
        COUNT(DISTINCT pr.id) AS payroll_runs,
        COALESCE(SUM(pi.subtotal_pay), 0) AS total_payroll
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      LEFT JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      WHERE {$scope['where']}
      GROUP BY pr.status
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($scope['params']);
    $rows = $st->fetchAll();

    $mapped = [];
    foreach (PayrollRun::allowedStatuses() as $status) {
      $mapped[$status] = [
        'status' => $status,
        'label' => PayrollRun::stageLabel($status),
        'payroll_runs' => 0,
        'total_payroll' => 0.0,
      ];
    }

    foreach ($rows as $row) {
      $status = (string)($row['status'] ?? '');
      if (!isset($mapped[$status])) {
        continue;
      }

      $mapped[$status]['payroll_runs'] = (int)($row['payroll_runs'] ?? 0);
      $mapped[$status]['total_payroll'] = round((float)($row['total_payroll'] ?? 0), 2);
    }

    return array_values($mapped);
  }

  private function analyticsTopEmployees(array $user, ?int $agencyId, int $year): array {
    $scope = $this->analyticsScope($user, $agencyId, $year);

    $sql = "
      SELECT
        pi.employee_id,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        COALESCE(SUM(pi.subtotal_pay), 0) AS total_payroll,
        COALESCE(SUM(pi.base_pay), 0) AS total_salary,
        COALESCE(SUM(pi.ot_pay), 0) AS overtime_pay,
        COALESCE(SUM(pi.holiday_pay), 0) AS holiday_pay,
        COALESCE(SUM(pi.nd_pay), 0) AS night_diff_pay,
        COALESCE(SUM(pi.adjustments), 0) AS adjustments
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      JOIN employees e ON e.id = pi.employee_id
      WHERE {$scope['where']}
      GROUP BY pi.employee_id, e.employee_no, e.first_name, e.last_name, e.position
      ORDER BY total_payroll DESC, e.last_name ASC, e.first_name ASC
      LIMIT 50
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($scope['params']);
    $rows = $st->fetchAll();

    return array_map(static function (array $row): array {
      return [
        'employee_id' => (int)($row['employee_id'] ?? 0),
        'employee_no' => (string)($row['employee_no'] ?? ''),
        'first_name' => (string)($row['first_name'] ?? ''),
        'last_name' => (string)($row['last_name'] ?? ''),
        'position' => (string)($row['position'] ?? ''),
        'total_payroll' => round((float)($row['total_payroll'] ?? 0), 2),
        'total_salary' => round((float)($row['total_salary'] ?? 0), 2),
        'overtime_pay' => round((float)($row['overtime_pay'] ?? 0), 2),
        'holiday_pay' => round((float)($row['holiday_pay'] ?? 0), 2),
        'night_diff_pay' => round((float)($row['night_diff_pay'] ?? 0), 2),
        'adjustments' => round((float)($row['adjustments'] ?? 0), 2),
      ];
    }, is_array($rows) ? $rows : []);
  }

  private function analyticsAgencyTotals(array $user, ?int $agencyId, int $year): array {
    $scope = $this->analyticsScope($user, $agencyId, $year);

    $sql = "
      SELECT
        a.id,
        a.name,
        COALESCE(SUM(pi.subtotal_pay), 0) AS total_payroll
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      LEFT JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      WHERE {$scope['where']}
      GROUP BY a.id, a.name
      ORDER BY total_payroll DESC, a.name ASC
      LIMIT 6
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($scope['params']);
    $rows = $st->fetchAll();

    return array_map(static function (array $row): array {
      return [
        'id' => (int)($row['id'] ?? 0),
        'label' => (string)($row['name'] ?? 'Unknown Agency'),
        'value' => round((float)($row['total_payroll'] ?? 0), 2),
      ];
    }, is_array($rows) ? $rows : []);
  }

  private function analyticsPositionTotals(array $user, ?int $agencyId, int $year): array {
    $scope = $this->analyticsScope($user, $agencyId, $year);

    $sql = "
      SELECT
        e.position,
        COALESCE(SUM(pi.subtotal_pay), 0) AS total_payroll
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      JOIN employees e ON e.id = pi.employee_id
      WHERE {$scope['where']}
      GROUP BY e.position
      ORDER BY total_payroll DESC, e.position ASC
      LIMIT 6
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($scope['params']);
    $rows = $st->fetchAll();

    return array_map(static function (array $row): array {
      return [
        'label' => (string)($row['position'] ?? 'Unassigned'),
        'value' => round((float)($row['total_payroll'] ?? 0), 2),
      ];
    }, is_array($rows) ? $rows : []);
  }

  private function analyticsReportCatalog(): array {
    return [
      'time_logs' => [
        'key' => 'time_logs',
        'title' => 'Time Logs',
        'category' => 'Attendance',
        'description' => 'Mapped attendance punches with validation status, device source, and scheduled-building context.',
        'supports' => 'Date range, agency, building, employee',
      ],
      'attendance_employee' => [
        'key' => 'attendance_employee',
        'title' => 'Attendance Report per Employee',
        'category' => 'Attendance',
        'description' => 'Daily employee attendance by schedule with time in/out, worked hours, late, undertime, OT, night diff, and status.',
        'supports' => 'Date range, agency, building, employee',
      ],
      'personnel_deployment' => [
        'key' => 'personnel_deployment',
        'title' => 'Personnel Deployment Report',
        'category' => 'Attendance',
        'description' => 'Daily personnel assigned to a selected post, with actual biometric attendance and approved reliever coverage.',
        'supports' => 'Date range, agency, building, position',
      ],
      'payroll_voucher' => [
        'key' => 'payroll_voucher',
        'title' => 'Payroll Voucher',
        'category' => 'Payroll',
        'description' => 'Attendance-style payroll voucher report with duty details and payroll amounts per employee work date.',
        'supports' => 'Date range, agency, building, employee',
      ],
      'payroll_summary' => [
        'key' => 'payroll_summary',
        'title' => 'Payroll Summary',
        'category' => 'Payroll',
        'description' => 'Employee-level payroll breakdown by voucher, including base pay, OT, holiday, ND, and gross.',
        'supports' => 'Date range, agency, building, employee',
      ],
      'employee_ledger' => [
        'key' => 'employee_ledger',
        'title' => 'Employee Ledger',
        'category' => 'Payroll',
        'description' => 'Payroll history ledger per employee across released and in-progress payroll vouchers.',
        'supports' => 'Date range, agency, building, employee',
      ],
      'payroll_summary_building' => [
        'key' => 'payroll_summary_building',
        'title' => 'Payroll Summary per Building',
        'category' => 'Payroll',
        'description' => 'Building roll-up of vouchers, employees, salary totals, and total payroll value.',
        'supports' => 'Date range, agency, building',
      ],
      'payroll_summary_agency' => [
        'key' => 'payroll_summary_agency',
        'title' => 'Payroll Summary per Agency',
        'category' => 'Payroll',
        'description' => 'Agency roll-up with voucher counts, headcount, gross payroll, and total amount.',
        'supports' => 'Date range, agency, building',
      ],
      'manpower_designation' => [
        'key' => 'manpower_designation',
        'title' => 'Manpower List with Designation',
        'category' => 'Workforce',
        'description' => 'Current manpower roster with designation, rate, status, agency, and building assignment.',
        'supports' => 'Agency, building, employee',
      ],
      'monthly_salary' => [
        'key' => 'monthly_salary',
        'title' => 'Monthly Salary',
        'category' => 'Workforce',
        'description' => 'Employee roster with mapped monthly salary, daily rate, and hourly rate by designation.',
        'supports' => 'Agency, building, employee',
      ],
      'posting_schedule' => [
        'key' => 'posting_schedule',
        'title' => 'Employee Posting Schedule',
        'category' => 'Scheduling',
        'description' => 'Scheduled duty postings with first duty, second duty, overtime, and posting period details.',
        'supports' => 'Date range, agency, building, employee',
      ],
      'overtime_requests' => [
        'key' => 'overtime_requests',
        'title' => 'Overtime Requests',
        'category' => 'Scheduling',
        'description' => 'Overtime request register with requested vs approved minutes, work dates, and approval status.',
        'supports' => 'Date range, agency, building, employee',
      ],
      'change_dayoff' => [
        'key' => 'change_dayoff',
        'title' => 'Change Day-Off',
        'category' => 'Requests',
        'description' => 'Change day-off requests with current/rest-day mapping, effective date, and review result.',
        'supports' => 'Date range, agency, building, employee',
      ],
      'reliever_approval' => [
        'key' => 'reliever_approval',
        'title' => 'Reliever Approval',
        'category' => 'Requests',
        'description' => 'Reliever posting requests with reliever details, duty date, and approval trail.',
        'supports' => 'Date range, agency, building, employee',
      ],
    ];
  }

  private function analyticsReportContext(
    array $user,
    array $agencies,
    ?int $selectedAgencyId,
    int $selectedYear,
    array $catalog,
    ?int $limit = self::REPORT_PREVIEW_LIMIT,
    bool $exportMode = false
  ): array {
    $accessibleAgencyIds = array_values(array_unique(array_filter(array_map(
      static fn(array $agency): int => (int)($agency['id'] ?? 0),
      $agencies
    ), static fn(int $id): bool => $id > 0)));
    sort($accessibleAgencyIds);

    $defaultFrom = sprintf('%04d-01-01', $selectedYear);
    $defaultTo = sprintf('%04d-12-31', $selectedYear);

    $reportKey = trim((string)($_GET['report_key'] ?? ''));
    if (!isset($catalog[$reportKey])) {
      $reportKey = '';
    }

    $reportFrom = $this->normalizeReportDate($_GET['report_from'] ?? $defaultFrom, $defaultFrom);
    $reportTo = $this->normalizeReportDate($_GET['report_to'] ?? $defaultTo, $defaultTo);
    if ($reportFrom > $reportTo) {
      [$reportFrom, $reportTo] = [$reportTo, $reportFrom];
    }

    $role = (string)($user['role'] ?? '');
    if ($role === 'agency') {
      $reportAgencyId = (int)($user['agency_id'] ?? 0);
    } else {
      $requestedAgencyId = (int)($_GET['report_agency_id'] ?? ($selectedAgencyId ?? 0));
      $reportAgencyId = in_array($requestedAgencyId, $accessibleAgencyIds, true) ? $requestedAgencyId : 0;
    }

    $buildings = $this->analyticsReportVisibleBuildings($agencies, $reportAgencyId > 0 ? $reportAgencyId : null);
    $accessibleBuildingIds = array_values(array_unique(array_filter(array_map(
      static fn(array $building): int => (int)($building['id'] ?? 0),
      $buildings
    ), static fn(int $id): bool => $id > 0)));
    sort($accessibleBuildingIds);

    $requestedBuildingId = (int)($_GET['report_building_id'] ?? 0);
    $reportBuildingId = in_array($requestedBuildingId, $accessibleBuildingIds, true) ? $requestedBuildingId : 0;

    $employees = $this->analyticsReportVisibleEmployees(
      $accessibleAgencyIds,
      $reportAgencyId > 0 ? $reportAgencyId : null,
      $reportBuildingId > 0 ? $reportBuildingId : null
    );
    $accessibleEmployeeIds = array_values(array_unique(array_filter(array_map(
      static fn(array $employee): int => (int)($employee['id'] ?? 0),
      $employees
    ), static fn(int $id): bool => $id > 0)));
    sort($accessibleEmployeeIds);

    $requestedEmployeeId = (int)($_GET['report_employee_id'] ?? 0);
    $reportEmployeeId = in_array($requestedEmployeeId, $accessibleEmployeeIds, true) ? $requestedEmployeeId : 0;

    $positionOptionsByLocation = [];
    if ($accessibleAgencyIds !== []) {
      foreach (EmployeeSchedule::personnelDeploymentPositionOptions($accessibleAgencyIds, $reportFrom, $reportTo) as $option) {
        $optionAgencyId = (int)($option['agency_id'] ?? 0);
        $optionBuildingId = (int)($option['building_id'] ?? 0);
        $positionName = trim((string)($option['position_name'] ?? ''));
        if ($optionAgencyId <= 0 || $optionBuildingId <= 0 || $positionName === '') {
          continue;
        }

        $key = $optionAgencyId . '|' . $optionBuildingId;
        $positionOptionsByLocation[$key][$positionName] = $positionName;
      }
    }
    foreach ($positionOptionsByLocation as $key => $positions) {
      natcasesort($positions);
      $positionOptionsByLocation[$key] = array_values($positions);
    }

    $reportPosition = '';
    if ($reportKey === 'personnel_deployment' && $reportAgencyId > 0 && $reportBuildingId > 0) {
      $requestedPosition = trim((string)($_GET['report_position'] ?? ''));
      foreach ((array)($positionOptionsByLocation[$reportAgencyId . '|' . $reportBuildingId] ?? []) as $positionOption) {
        if (strcasecmp((string)$positionOption, $requestedPosition) === 0) {
          $reportPosition = (string)$positionOption;
          break;
        }
      }
    }

    $reportAgencyName = 'All visible agencies';
    if ($reportAgencyId > 0) {
      foreach ($agencies as $agency) {
        if ((int)($agency['id'] ?? 0) === $reportAgencyId) {
          $reportAgencyName = (string)($agency['name'] ?? 'Selected agency');
          break;
        }
      }
    }

    $reportBuildingName = 'All visible buildings';
    if ($reportBuildingId > 0) {
      foreach ($buildings as $building) {
        if ((int)($building['id'] ?? 0) === $reportBuildingId) {
          $reportBuildingName = (string)($building['name'] ?? 'Selected building');
          break;
        }
      }
    }

    $reportEmployeeName = 'All visible employees';
    if ($reportEmployeeId > 0) {
      foreach ($employees as $employee) {
        if ((int)($employee['id'] ?? 0) === $reportEmployeeId) {
          $reportEmployeeName = $this->reportEmployeeOptionLabel($employee);
          break;
        }
      }
    }

    $filters = [
      'key' => $reportKey,
      'from' => $reportFrom,
      'to' => $reportTo,
      'agency_id' => $reportAgencyId > 0 ? $reportAgencyId : null,
      'building_id' => $reportBuildingId > 0 ? $reportBuildingId : null,
      'employee_id' => $reportEmployeeId > 0 ? $reportEmployeeId : null,
      'position' => $reportPosition,
      'agency_name' => $reportAgencyName,
      'building_name' => $reportBuildingName,
      'employee_name' => $reportEmployeeName,
      'position_name' => $reportPosition !== '' ? $reportPosition : 'Select a position',
      'accessible_agency_ids' => $accessibleAgencyIds,
      'limit' => $limit,
      'export_mode' => $exportMode,
    ];

    $report = null;
    if ($reportKey !== '') {
      $report = $this->analyticsGenerateStandardReport($catalog[$reportKey], $filters);
      if ($exportMode) {
        $report = $this->analyticsPrepareReportForExport($report);
      }
    }

    return [
      'filters' => $filters,
      'buildings' => $buildings,
      'employees' => $employees,
      'position_options_by_location' => $positionOptionsByLocation,
      'report' => $report,
    ];
  }

  private function analyticsReportVisibleBuildings(array $agencies, ?int $agencyId): array {
    $allowedBuildingIds = [];

    foreach ($agencies as $agency) {
      if ($agencyId !== null && (int)($agency['id'] ?? 0) !== $agencyId) {
        continue;
      }

      $allowedBuildingIds = array_merge($allowedBuildingIds, Agency::assignedBuildingIds($agency));
    }

    $allowedBuildingIds = array_values(array_unique(array_filter(array_map('intval', $allowedBuildingIds), static fn(int $id): bool => $id > 0)));
    sort($allowedBuildingIds);

    if ($allowedBuildingIds === []) {
      return [];
    }

    $rows = [];
    foreach (Building::all() as $building) {
      $buildingId = (int)($building['id'] ?? 0);
      if (!in_array($buildingId, $allowedBuildingIds, true)) {
        continue;
      }

      $rows[] = $building;
    }

    usort($rows, static function (array $left, array $right): int {
      return strcasecmp((string)($left['name'] ?? ''), (string)($right['name'] ?? ''));
    });

    return $rows;
  }

  private function analyticsReportVisibleEmployees(array $accessibleAgencyIds, ?int $agencyId, ?int $buildingId): array {
    $accessibleAgencyIds = array_values(array_unique(array_filter(array_map('intval', $accessibleAgencyIds), static fn(int $id): bool => $id > 0)));
    if ($accessibleAgencyIds === []) {
      return [];
    }

    $where = [];
    $params = [];

    if ($agencyId !== null && $agencyId > 0) {
      $where[] = 'e.agency_id = ?';
      $params[] = $agencyId;
    } else {
      $placeholders = implode(',', array_fill(0, count($accessibleAgencyIds), '?'));
      $where[] = "e.agency_id IN ({$placeholders})";
      $params = array_merge($params, $accessibleAgencyIds);
    }

    if ($buildingId !== null && $buildingId > 0) {
      $where[] = Agency::buildingExistsCondition('a', 1);
      $params[] = $buildingId;
    }

    $sql = "
      SELECT
        e.id,
        e.agency_id,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        e.status,
        a.name AS agency_name,
        b.name AS building_name
      FROM employees e
      JOIN agencies a ON a.id = e.agency_id
      LEFT JOIN buildings b ON b.id = a.building_id
      WHERE " . implode(' AND ', $where) . "
      ORDER BY (e.status = 'active') DESC, e.last_name ASC, e.first_name ASC, e.id ASC
      LIMIT 500
    ";

    return $this->analyticsFetchRows($sql, $params);
  }

  private function normalizeReportDate($value, string $fallback): string {
    $value = trim((string)$value);
    if ($value !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return $value;
    }

    return $fallback;
  }

  private function analyticsReportQueryScope(
    array $filters,
    string $agencyExpr,
    ?string $buildingExpr = null,
    ?string $employeeExpr = null,
    ?string $dateExpr = null
  ): array {
    $where = [];
    $params = [];

    $accessibleAgencyIds = array_values(array_unique(array_filter(array_map(
      'intval',
      is_array($filters['accessible_agency_ids'] ?? null) ? $filters['accessible_agency_ids'] : []
    ), static fn(int $id): bool => $id > 0)));

    if ($accessibleAgencyIds === []) {
      $where[] = '1 = 0';
    } elseif (!empty($filters['agency_id'])) {
      $where[] = $agencyExpr . ' = ?';
      $params[] = (int)$filters['agency_id'];
    } else {
      $placeholders = implode(',', array_fill(0, count($accessibleAgencyIds), '?'));
      $where[] = $agencyExpr . " IN ({$placeholders})";
      $params = array_merge($params, $accessibleAgencyIds);
    }

    if ($buildingExpr !== null && !empty($filters['building_id'])) {
      $where[] = $buildingExpr . ' = ?';
      $params[] = (int)$filters['building_id'];
    }

    if ($employeeExpr !== null && !empty($filters['employee_id'])) {
      $where[] = $employeeExpr . ' = ?';
      $params[] = (int)$filters['employee_id'];
    }

    if ($dateExpr !== null) {
      $where[] = $dateExpr . ' >= ?';
      $params[] = (string)($filters['from'] ?? '');
      $where[] = $dateExpr . ' <= ?';
      $params[] = (string)($filters['to'] ?? '');
    }

    return [
      'where' => 'WHERE ' . implode(' AND ', $where),
      'params' => $params,
    ];
  }

  private function analyticsGenerateStandardReport(array $template, array $filters): array {
    $report = match ($template['key']) {
      'time_logs' => $this->analyticsReportTimeLogs($filters),
      'attendance_employee' => $this->analyticsReportAttendancePerEmployee($filters),
      'personnel_deployment' => $this->analyticsReportPersonnelDeployment($filters),
      'payroll_voucher' => $this->analyticsReportPayrollVoucher($filters),
      'payroll_summary' => $this->analyticsReportPayrollSummary($filters),
      'employee_ledger' => $this->analyticsReportEmployeeLedger($filters),
      'payroll_summary_building' => $this->analyticsReportPayrollSummaryPerBuilding($filters),
      'payroll_summary_agency' => $this->analyticsReportPayrollSummaryPerAgency($filters),
      'manpower_designation' => $this->analyticsReportManpowerDesignation($filters),
      'monthly_salary' => $this->analyticsReportMonthlySalary($filters),
      'posting_schedule' => $this->analyticsReportPostingSchedule($filters),
      'overtime_requests' => $this->analyticsReportOvertimeRequests($filters),
      'change_dayoff' => $this->analyticsReportChangeDayoff($filters),
      'reliever_approval' => $this->analyticsReportRelieverApproval($filters),
      default => [
        'columns' => [],
        'rows' => [],
        'summary' => [],
        'empty_message' => 'This report is not available yet.',
        'preview_note' => '',
      ],
    };

    $report['key'] = (string)($template['key'] ?? '');
    $report['title'] = (string)($template['title'] ?? 'Standard Report');
    $report['category'] = (string)($template['category'] ?? 'Reports');
    $report['description'] = (string)($template['description'] ?? '');
    $report['supports'] = (string)($template['supports'] ?? '');
    $report['preview_limit'] = self::REPORT_PREVIEW_LIMIT;
    $report['generated_at'] = date('Y-m-d H:i:s');

    return $report;
  }

  private function analyticsExportContext(array $user): ?array {
    $selection = $this->analyticsSelectionContext($user);
    $reportCatalog = $this->analyticsReportCatalog();
    $reportContext = $this->analyticsReportContext(
      $user,
      $selection['agencies'],
      $selection['selectedAgencyId'],
      $selection['selectedYear'],
      $reportCatalog,
      null,
      true
    );

    $report = $reportContext['report'] ?? null;
    if (!is_array($report)) {
      flash_set('error', 'Generate a standard report first before exporting.');
      $this->redirect('/payroll/analytics');
      return null;
    }

    return [
      'selectedYear' => (int)$selection['selectedYear'],
      'selectedAgencyId' => $selection['selectedAgencyId'],
      'selectedAgencyName' => (string)($selection['selectedAgencyName'] ?? 'All visible agencies'),
      'filters' => $reportContext['filters'],
      'report' => $report,
    ];
  }

  private function analyticsPrepareReportForExport(array $report): array {
    $summary = is_array($report['summary'] ?? null) ? $report['summary'] : [];
    foreach ($summary as &$metric) {
      $metric['label'] = preg_replace('/^Preview\s+/i', '', (string)($metric['label'] ?? 'Metric')) ?? (string)($metric['label'] ?? 'Metric');
    }
    unset($metric);
    $report['summary'] = $summary;

    $note = trim((string)($report['preview_note'] ?? ''));
    if ($note !== '') {
      $note = preg_replace('/\bpreview\b\s*/i', '', $note) ?? $note;
      $note = preg_replace('/\s{2,}/', ' ', $note) ?? $note;
      $report['preview_note'] = trim($note);
    }

    return $report;
  }

  private function analyticsReportAuditContext(array $report, array $filters): string {
    return 'Report: ' . (string)($report['title'] ?? 'Analytics Report')
      . "\nKey: " . (string)($report['key'] ?? '')
      . "\nFrom: " . (string)($filters['from'] ?? '')
      . "\nTo: " . (string)($filters['to'] ?? '')
      . "\nAgency: " . (string)($filters['agency_name'] ?? 'All visible agencies')
      . "\nBuilding: " . (string)($filters['building_name'] ?? 'All visible buildings')
      . "\nEmployee: " . (string)($filters['employee_name'] ?? 'All visible employees')
      . "\nPosition: " . (string)($filters['position_name'] ?? 'All positions')
      . "\nRows: " . count(is_array($report['rows'] ?? null) ? $report['rows'] : []);
  }

  private function analyticsReportFilename(array $report, string $extension): string {
    $title = strtolower(trim((string)($report['title'] ?? 'analytics_report')));
    $title = preg_replace('/[^a-z0-9]+/i', '_', $title) ?? 'analytics_report';
    $title = trim($title, '_');
    if ($title === '') {
      $title = 'analytics_report';
    }

    return $title . '_' . date('Ymd_His') . '.' . ltrim($extension, '.');
  }

  private function streamAnalyticsReportExcel(array $report, array $filters): void {
    if ((string)($report['key'] ?? '') === 'personnel_deployment') {
      $this->streamAnalyticsPersonnelDeploymentExcel($report, $filters);
      return;
    }

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheetTitleSource = (string)($report['title'] ?? 'Analytics Report');
    if (!empty($filters['employee_id'])) {
      $employeeSheetTitle = trim((string)($filters['employee_name'] ?? ''));
      if ($employeeSheetTitle !== '' && stripos($employeeSheetTitle, 'All visible employees') === false) {
        $employeeSheetTitle = preg_replace('/^[^-]+-\s*/', '', $employeeSheetTitle) ?? $employeeSheetTitle;
        $employeeSheetTitle = preg_replace('/\s+\(Inactive\)$/i', '', $employeeSheetTitle) ?? $employeeSheetTitle;
        $sheetTitleSource = $employeeSheetTitle;
      }
    }

    $sheetTitle = preg_replace('/[\\\\\\/?*:\\[\\]]+/', ' ', $sheetTitleSource) ?? 'Analytics Report';
    $sheetTitle = trim($sheetTitle);
    if ($sheetTitle === '') {
      $sheetTitle = 'Analytics Report';
    }
    $sheet->setTitle(substr($sheetTitle, 0, 31));

    $columns = is_array($report['columns'] ?? null) ? $report['columns'] : [];
    $rows = is_array($report['rows'] ?? null) ? $report['rows'] : [];
    $summary = is_array($report['summary'] ?? null) ? $report['summary'] : [];
    $columnCount = max(1, count($columns));
    $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnCount);

    $rowIndex = 1;
    $sheet->setCellValueExplicit('A' . $rowIndex, (string)($report['title'] ?? 'Analytics Report'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    if ($columnCount > 1) {
      $sheet->mergeCells('A' . $rowIndex . ':' . $lastColumn . $rowIndex);
    }
    $sheet->getStyle('A' . $rowIndex)->getFont()->setBold(true)->setSize(16);
    $rowIndex++;

    $sheet->setCellValueExplicit('A' . $rowIndex, (string)($report['description'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    if ($columnCount > 1) {
      $sheet->mergeCells('A' . $rowIndex . ':' . $lastColumn . $rowIndex);
    }
    $sheet->getStyle('A' . $rowIndex)->getFont()->setItalic(true);
    $rowIndex += 2;

    $dateScopeLabel = 'Date Range';
    $dateScopeValue = (string)($filters['from'] ?? '') . ' to ' . (string)($filters['to'] ?? '');

    $metaRows = [
      ['Category', (string)($report['category'] ?? 'Reports')],
      ['Generated', date('M d, Y h:i A', strtotime((string)($report['generated_at'] ?? 'now')))],
      [$dateScopeLabel, $dateScopeValue],
      ['Agency', (string)($filters['agency_name'] ?? 'All visible agencies')],
      ['Building', (string)($filters['building_name'] ?? 'All visible buildings')],
    ];
    if (!empty($filters['position'])) {
      $metaRows[] = ['Position', (string)($filters['position_name'] ?? $filters['position'])];
    } else {
      $metaRows[] = ['Employee', (string)($filters['employee_name'] ?? 'All visible employees')];
    }

    if (!empty($report['preview_note'])) {
      $metaRows[] = ['Note', (string)$report['preview_note']];
    }

    foreach ($summary as $metric) {
      $metaRows[] = [
        (string)($metric['label'] ?? 'Metric'),
        (string)($metric['value'] ?? '0'),
      ];
    }

    foreach ($metaRows as [$label, $value]) {
      $sheet->setCellValueExplicit('A' . $rowIndex, $label, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $sheet->setCellValueExplicit('B' . $rowIndex, $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $sheet->getStyle('A' . $rowIndex)->getFont()->setBold(true);
      $rowIndex++;
    }

    $rowIndex++;
    $headerRow = $rowIndex;

    foreach ($columns as $index => $column) {
      $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . $headerRow;
      $sheet->setCellValueExplicit($cell, (string)($column['label'] ?? 'Column'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    }

    $headerRange = 'A' . $headerRow . ':' . $lastColumn . $headerRow;
    $sheet->getStyle($headerRange)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
    $sheet->getStyle($headerRange)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('1D4ED8');
    $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    $dataRow = $headerRow + 1;
    if ($rows === []) {
      $sheet->setCellValueExplicit('A' . $dataRow, (string)($report['empty_message'] ?? 'No rows matched the selected filters.'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      if ($columnCount > 1) {
        $sheet->mergeCells('A' . $dataRow . ':' . $lastColumn . $dataRow);
      }
    } else {
      foreach ($rows as $row) {
        foreach ($columns as $index => $column) {
          $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . $dataRow;
          $columnKey = (string)($column['key'] ?? '');
          $sheet->setCellValueExplicit(
            $cell,
            (string)($row[$columnKey] ?? '-'),
            \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
          );
        }
        $dataRow++;
      }
    }

    $sheet->freezePane('A' . ($headerRow + 1));
    $sheet->getStyle('A1:' . $lastColumn . max($dataRow, $headerRow + 1))
      ->getAlignment()
      ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);

    for ($columnIndex = 1; $columnIndex <= $columnCount; $columnIndex++) {
      $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex);
      $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
    }

    $filename = $this->analyticsReportFilename($report, 'xlsx');

    while (ob_get_level() > 0) {
      ob_end_clean();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    $spreadsheet->disconnectWorksheets();
    exit;
  }

  private function streamAnalyticsPersonnelDeploymentExcel(array $report, array $filters): void {
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Personnel Deployment');
    $sheet->setShowGridlines(false);

    $from = trim((string)($filters['from'] ?? ''));
    $to = trim((string)($filters['to'] ?? ''));
    $fromTs = strtotime($from);
    $toTs = strtotime($to);
    $dateRangeLabel = ($fromTs !== false ? date('m/d/Y', $fromTs) : $from)
      . ' to '
      . ($toTs !== false ? date('m/d/Y', $toTs) : $to);
    $singleMonthRange = !empty($report['single_month_range']);

    $sheet->mergeCells('A1:G1');
    $sheet->setCellValue('A1', 'PERSONNEL DEPLOYMENT REPORT');
    $sheet->mergeCells('A2:G2');
    $sheet->setCellValue('A2', 'DATE RANGE: ' . $dateRangeLabel);
    $sheet->mergeCells('A3:G3');
    $sheet->setCellValue('A3', 'BUILDING: ' . strtoupper((string)($filters['building_name'] ?? '')));
    $sheet->mergeCells('A4:G4');
    $sheet->setCellValue('A4', 'POSITION: ' . strtoupper((string)($filters['position_name'] ?? $filters['position'] ?? '')));
    $sheet->mergeCells('A5:G5');
    $sheet->setCellValue('A5', 'AGENCY: ' . strtoupper((string)($filters['agency_name'] ?? '')));

    $sheet->mergeCells('A7:A8');
    $sheet->setCellValue('A7', 'DATE');
    $sheet->mergeCells('B7:C7');
    $sheet->setCellValue('B7', 'ACTUAL ATTENDANCE');
    $sheet->mergeCells('D7:D8');
    $sheet->setCellValue('D7', 'SCHEDULE');
    $sheet->mergeCells('E7:E8');
    $sheet->setCellValue('E7', 'POSITION');
    $sheet->mergeCells('F7:F8');
    $sheet->setCellValue('F7', 'RELIEVER');
    $sheet->mergeCells('G7:G8');
    $sheet->setCellValue('G7', 'NAME OF THE EMPLOYEE ON DUTY');
    $sheet->setCellValue('B8', 'IN');
    $sheet->setCellValue('C8', 'OUT');

    $rowIndex = 9;
    foreach ((array)($report['rows'] ?? []) as $row) {
      $workDate = trim((string)($row['date'] ?? ''));
      if ($workDate !== '') {
        $sheet->setCellValue('A' . $rowIndex, \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTimeImmutable($workDate)));
      }
      foreach (['B' => 'actual_in', 'C' => 'actual_out'] as $column => $field) {
        $time = trim((string)($row[$field] ?? ''));
        if ($time !== '') {
          $sheet->setCellValue(
            $column . $rowIndex,
            \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTimeImmutable('1970-01-01 ' . $time))
          );
        }
      }
      $sheet->setCellValueExplicit('D' . $rowIndex, (string)($row['schedule'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $sheet->setCellValueExplicit('E' . $rowIndex, (string)($row['position'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $sheet->setCellValueExplicit('F' . $rowIndex, (string)($row['reliever'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $sheet->setCellValueExplicit('G' . $rowIndex, strtoupper((string)($row['employee_on_duty'] ?? '')), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $sheet->setCellValue('H' . $rowIndex, max(0, (int)($row['minutes'] ?? 0)));
      $rowIndex++;
    }

    $lastDataRow = max(8, $rowIndex - 1);
    $totalRow = $rowIndex;
    $sheet->setCellValue('A' . $totalRow, 'TOTAL');
    $sheet->mergeCells('B' . $totalRow . ':C' . $totalRow);
    $sheet->setCellValueExplicit(
      'B' . $totalRow,
      (string)($report['total_hours_label'] ?? '0 HOURS'),
      \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
    );

    $sheet->getStyle('A1:G1')->getFont()->setBold(true)->setSize(22);
    $sheet->getStyle('A2:G5')->getFont()->setSize(11);
    $sheet->getStyle('A1:G8')->getAlignment()
      ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
      ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
    $sheet->getStyle('A7:G8')->getFont()->setBold(true);
    $sheet->getStyle('A7:G' . $totalRow)->getBorders()->getAllBorders()
      ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
      ->getColor()->setRGB('111111');
    $sheet->getStyle('A9:G' . $totalRow)->getAlignment()
      ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
    $sheet->getStyle('A9:D' . $totalRow)->getAlignment()
      ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('G9:G' . max(9, $lastDataRow))->getAlignment()
      ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('A' . $totalRow . ':G' . $totalRow)->getFont()->setBold(true);
    $sheet->getStyle('A9:A' . max(9, $lastDataRow))->getNumberFormat()
      ->setFormatCode($singleMonthRange ? 'd' : 'mmm d, yyyy');
    $sheet->getStyle('B9:C' . max(9, $lastDataRow))->getNumberFormat()->setFormatCode('h:mm AM/PM');
    $sheet->getStyle('D9:G' . max(9, $lastDataRow))->getAlignment()->setWrapText(true);

    foreach (['A' => 11, 'B' => 12, 'C' => 12, 'D' => 22, 'E' => 23, 'F' => 23, 'G' => 32] as $column => $width) {
      $sheet->getColumnDimension($column)->setWidth($width);
    }
    $sheet->getColumnDimension('H')->setVisible(false);
    $sheet->getRowDimension(1)->setRowHeight(30);
    $sheet->getRowDimension(6)->setRowHeight(8);
    $sheet->getRowDimension(7)->setRowHeight(28);
    $sheet->getRowDimension(8)->setRowHeight(24);
    for ($i = 9; $i <= $totalRow; $i++) {
      $sheet->getRowDimension($i)->setRowHeight(30);
    }

    $sheet->freezePane('A9');
    $sheet->getPageSetup()
      ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
      ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
      ->setFitToWidth(1)
      ->setFitToHeight(0);
    $sheet->getPageMargins()->setTop(0.35)->setRight(0.35)->setBottom(0.35)->setLeft(0.35);
    $sheet->getPageSetup()->setPrintArea('A1:G' . $totalRow);
    $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(7, 8);

    $filename = $this->analyticsReportFilename($report, 'xlsx');
    while (ob_get_level() > 0) {
      ob_end_clean();
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0, no-store, no-cache, must-revalidate');
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->setPreCalculateFormulas(true);
    $writer->save('php://output');
    $spreadsheet->disconnectWorksheets();
    exit;
  }

  private function analyticsReportLimitClause(array $filters): string {
    $limit = $filters['limit'] ?? self::REPORT_PREVIEW_LIMIT;
    if ($limit === null) {
      return '';
    }

    $limit = (int)$limit;
    if ($limit <= 0) {
      return '';
    }

    return ' LIMIT ' . $limit;
  }

  private function analyticsReportPersonnelDeployment(array $filters): array {
    $columns = [
      ['key' => 'date', 'label' => 'Date'],
      ['key' => 'actual_in', 'label' => 'Actual IN'],
      ['key' => 'actual_out', 'label' => 'Actual OUT'],
      ['key' => 'schedule', 'label' => 'Schedule'],
      ['key' => 'position', 'label' => 'Position'],
      ['key' => 'reliever', 'label' => 'Reliever'],
      ['key' => 'employee_on_duty', 'label' => 'Name of Employee on Duty'],
    ];

    $agencyId = (int)($filters['agency_id'] ?? 0);
    $buildingId = (int)($filters['building_id'] ?? 0);
    $positionName = trim((string)($filters['position'] ?? ''));
    $from = trim((string)($filters['from'] ?? ''));
    $to = trim((string)($filters['to'] ?? ''));

    if ($agencyId <= 0 || $buildingId <= 0 || $positionName === '') {
      return [
        'columns' => $columns,
        'rows' => [],
        'summary' => [],
        'empty_message' => 'Select an agency, building, and position to generate the Personnel Deployment Report.',
        'preview_note' => 'This report requires one agency, one building, and one position.',
      ];
    }

    $fromDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $from) ?: null;
    $toDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $to) ?: null;
    if (!$fromDate || !$toDate || $fromDate > $toDate || (int)$fromDate->diff($toDate)->days > 366) {
      return [
        'columns' => $columns,
        'rows' => [],
        'summary' => [],
        'empty_message' => 'Choose a valid date range of no more than 366 days.',
        'preview_note' => '',
      ];
    }

    $timeLabel = static function ($value, bool $compact = false): string {
      $value = trim((string)$value);
      if ($value === '') {
        return '';
      }

      $timestamp = strtotime($value);
      return $timestamp === false ? $value : date($compact ? 'g:iA' : 'g:i A', $timestamp);
    };
    $scheduledMinutes = static function (
      string $workDate,
      $scheduleIn,
      $scheduleOut,
      $actualIn,
      $actualOut
    ): int {
      $scheduleIn = trim((string)$scheduleIn);
      $scheduleOut = trim((string)$scheduleOut);
      $actualIn = trim((string)$actualIn);
      $actualOut = trim((string)$actualOut);
      if ($workDate === '' || $scheduleIn === '' || $scheduleOut === '' || $actualIn === '' || $actualOut === '') {
        return 0;
      }

      $scheduleInTs = strtotime($workDate . ' ' . $scheduleIn);
      $scheduleOutTs = strtotime($workDate . ' ' . $scheduleOut);
      $actualInTs = strtotime($actualIn);
      $actualOutTs = strtotime($actualOut);
      if ($scheduleInTs === false || $scheduleOutTs === false || $actualInTs === false || $actualOutTs === false) {
        return 0;
      }
      if ($scheduleOutTs <= $scheduleInTs) {
        $scheduleOutTs += 86400;
      }
      if ($actualOutTs <= $actualInTs || $actualInTs > $scheduleInTs || $actualOutTs < $scheduleOutTs) {
        return 0;
      }

      return max(0, intdiv($scheduleOutTs - $scheduleInTs, 60));
    };

    $rowsByDate = [];
    foreach (EmployeeSchedule::personnelDeploymentRows($agencyId, $buildingId, $from, $to, $positionName) as $rawRow) {
      $workDate = trim((string)($rawRow['work_date'] ?? ''));
      if ($workDate !== '') {
        $rowsByDate[$workDate][] = $rawRow;
      }
    }

    $allRows = [];
    for ($date = $fromDate; $date <= $toDate; $date = $date->modify('+1 day')) {
      $workDate = $date->format('Y-m-d');
      $dayRows = (array)($rowsByDate[$workDate] ?? []);
      if ($dayRows === []) {
        $allRows[] = [
          'date' => $date->format('M d, Y'),
          'actual_in' => '',
          'actual_out' => '',
          'schedule' => '',
          'position' => $positionName,
          'reliever' => '',
          'employee_on_duty' => 'NO PERSONNEL SCHEDULED',
          'minutes' => 0,
          'is_vacant' => true,
          '_minutes' => 0,
          '_scheduled' => false,
          '_attended' => false,
        ];
        continue;
      }

      foreach ($dayRows as $rawRow) {
        $scheduleIn = trim((string)($rawRow['first_duty_in'] ?? ''));
        $scheduleOut = trim((string)($rawRow['first_duty_out'] ?? ''));
        $actualIn = trim((string)($rawRow['actual_duty_in'] ?? ''));
        $actualOut = trim((string)($rawRow['actual_duty_out'] ?? ''));
        $hasDistinctOut = $actualIn !== ''
          && $actualOut !== ''
          && strtotime($actualIn) !== strtotime($actualOut);
        $validationStatus = strtolower(trim((string)($rawRow['actual_validation_status'] ?? '')));
        $isValidAttendance = $hasDistinctOut
          && in_array($validationStatus, ['valid', 'ot_pending_approval'], true);
        $creditedMinutes = $isValidAttendance
          ? $scheduledMinutes($workDate, $scheduleIn, $scheduleOut, $actualIn, $actualOut)
          : 0;
        $hasCreditableAttendance = $creditedMinutes > 0;
        $isReliever = (int)($rawRow['is_reliever'] ?? 0) === 1;

        $allRows[] = [
          'date' => $date->format('M d, Y'),
          'actual_in' => $timeLabel($actualIn),
          'actual_out' => $hasDistinctOut ? $timeLabel($actualOut) : '',
          'schedule' => $scheduleIn !== '' && $scheduleOut !== ''
            ? $timeLabel($scheduleIn, true) . '-' . $timeLabel($scheduleOut, true)
            : '',
          'position' => $isReliever ? '' : trim((string)($rawRow['position_name'] ?? $positionName)),
          'reliever' => $isReliever ? trim((string)($rawRow['reliever_position'] ?? 'Reliever')) : '',
          'employee_on_duty' => strtoupper(trim((string)($rawRow['employee_on_duty'] ?? ''))),
          'minutes' => $creditedMinutes,
          'is_vacant' => false,
          '_minutes' => $creditedMinutes,
          '_scheduled' => true,
          '_attended' => $hasCreditableAttendance,
        ];
      }
    }

    $totalRows = count($allRows);
    $limit = $filters['limit'] ?? null;
    $rows = $limit !== null && (int)$limit > 0
      ? array_slice($allRows, 0, (int)$limit)
      : $allRows;

    $scheduledCount = 0;
    $attendanceCount = 0;
    $totalMinutes = 0;
    foreach ($rows as $row) {
      $scheduledCount += !empty($row['_scheduled']) ? 1 : 0;
      $attendanceCount += !empty($row['_attended']) ? 1 : 0;
      $totalMinutes += max(0, (int)($row['_minutes'] ?? 0));
    }
    foreach ($rows as &$row) {
      unset($row['_minutes'], $row['_scheduled'], $row['_attended']);
    }
    unset($row);

    $previewNote = '';
    if (count($rows) < $totalRows) {
      $previewNote = 'Preview showing the first ' . count($rows) . ' of ' . $totalRows . ' deployment rows. Export to include the full date range.';
    }
    $totalHours = intdiv($totalMinutes, 60);
    $remainingMinutes = $totalMinutes % 60;
    $totalHoursLabel = $totalHours . ' ' . ($totalHours === 1 ? 'HOUR' : 'HOURS');
    if ($remainingMinutes > 0) {
      $totalHoursLabel .= ' ' . $remainingMinutes . ' ' . ($remainingMinutes === 1 ? 'MINUTE' : 'MINUTES');
    }

    return [
      'columns' => $columns,
      'rows' => $rows,
      'total_minutes' => $totalMinutes,
      'total_hours_label' => $totalHoursLabel,
      'single_month_range' => $fromDate->format('Y-m') === $toDate->format('Y-m'),
      'summary' => [
        ['label' => 'Scheduled Assignments', 'value' => number_format($scheduledCount)],
        ['label' => 'Attendance Recorded', 'value' => number_format($attendanceCount)],
        ['label' => 'Credited Schedule Time', 'value' => $totalHoursLabel],
      ],
      'empty_message' => 'No personnel deployment rows matched the selected filters.',
      'preview_note' => $previewNote,
    ];
  }

  private function analyticsReportTimeLogs(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope(
      $filters,
      'a.id',
      'COALESCE(es.building_id, al.scheduled_building_id, al.device_building_id, a.building_id)',
      'e.id',
      'COALESCE(es.work_date, DATE(al.log_time))'
    );

    $sql = "
      SELECT
        al.log_time,
        COALESCE(es.work_date, DATE(al.log_time)) AS shift_date,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        COALESCE(db.name, '-') AS device_building_name,
        COALESCE(sb.name, '-') AS scheduled_building_name,
        al.device_ip,
        CASE
          WHEN al.validation_status = 'no_schedule'
            AND ts.validation_status = 'valid'
            AND es.id IS NOT NULL
          THEN 'valid'
          ELSE al.validation_status
        END AS validation_status,
        CASE
          WHEN al.validation_status = 'no_schedule'
            AND ts.validation_status = 'valid'
            AND es.id IS NOT NULL
          THEN NULL
          ELSE al.validation_reason
        END AS validation_reason
      FROM attendance_logs al
      JOIN employees e ON e.id = al.employee_id
      JOIN agencies a ON a.id = e.agency_id
      LEFT JOIN buildings db ON db.id = al.device_building_id
      LEFT JOIN employee_schedules es
        ON es.id = (
          SELECT es2.id
          FROM employee_schedules es2
          WHERE es2.employee_id = e.id
            AND COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in) IS NOT NULL
            AND COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out) IS NOT NULL
            AND al.log_time >= TIMESTAMP(es2.work_date, COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in))
            AND al.log_time <= CASE
              WHEN COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out) <= COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in)
                THEN TIMESTAMP(DATE_ADD(es2.work_date, INTERVAL 1 DAY), COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out))
              ELSE TIMESTAMP(es2.work_date, COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out))
            END
          ORDER BY es2.work_date DESC, es2.id DESC
          LIMIT 1
        )
      LEFT JOIN timesheets ts
        ON ts.employee_id = e.id
       AND ts.work_date = COALESCE(es.work_date, DATE(al.log_time))
      LEFT JOIN buildings sb ON sb.id = COALESCE(es.building_id, al.scheduled_building_id)
      {$scope['where']}
      ORDER BY al.log_time DESC, al.id DESC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $validCount = 0;
    $exceptionCount = 0;
    $employees = [];

    $mappedRows = array_map(function (array $row) use (&$validCount, &$exceptionCount, &$employees): array {
      $status = (string)($row['validation_status'] ?? '');
      if ($status === 'valid') {
        $validCount++;
      } else {
        $exceptionCount++;
      }

      $employeeNo = (string)($row['employee_no'] ?? '');
      if ($employeeNo !== '') {
        $employees[$employeeNo] = true;
      }

      return [
        'log_time' => $this->reportDateTime((string)($row['log_time'] ?? '')),
        'shift_date' => $this->reportDate((string)($row['shift_date'] ?? '')),
        'employee_no' => $this->reportText($row['employee_no'] ?? null),
        'employee_name' => $this->reportEmployeeName($row),
        'position' => $this->reportText($row['position'] ?? null),
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'device_building' => $this->reportText($row['device_building_name'] ?? null),
        'scheduled_building' => $this->reportText($row['scheduled_building_name'] ?? null),
        'device_ip' => $this->reportText($row['device_ip'] ?? null),
        'status' => $this->reportStatusLabel($status),
        'reason' => $this->reportText($row['validation_reason'] ?? null),
      ];
    }, $rows);

    return [
      'columns' => [
        ['key' => 'log_time', 'label' => 'Log Time'],
        ['key' => 'shift_date', 'label' => 'Shift Date'],
        ['key' => 'employee_no', 'label' => 'Employee No'],
        ['key' => 'employee_name', 'label' => 'Employee Name'],
        ['key' => 'position', 'label' => 'Position'],
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'device_building', 'label' => 'Device Building'],
        ['key' => 'scheduled_building', 'label' => 'Scheduled Building'],
        ['key' => 'device_ip', 'label' => 'Device IP'],
        ['key' => 'status', 'label' => 'Status'],
        ['key' => 'reason', 'label' => 'Reason'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Preview Rows', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Valid', 'value' => $this->reportNumber($validCount)],
        ['label' => 'Exceptions', 'value' => $this->reportNumber($exceptionCount)],
        ['label' => 'Employees', 'value' => $this->reportNumber(count($employees))],
      ],
      'empty_message' => 'No attendance logs matched the current report filters.',
      'preview_note' => 'Showing the latest attendance log preview rows for the selected scope.',
    ];
  }

  private function analyticsReportAttendancePerEmployee(array $filters): array {
    // The agency-wide DTR grid needs every scheduled row in the selected
    // cutoff. Limiting this query before the grid is assembled drops the
    // earlier dates because rows are ordered newest-first. Keep the SQL limit
    // only for a single-employee report; the agency-wide table preview is
    // sliced after the complete DTR summary has been built.
    $isAgencyWideDtr = empty($filters['employee_id']);
    $limitClause = $isAgencyWideDtr ? '' : $this->analyticsReportLimitClause($filters);
    $attendanceCfg = Config::get('payroll.attendance', []);
    $inWindowBeforeMinutes = max(0, (int)($attendanceCfg['in_window_before_minutes'] ?? 240));
    $outWindowAfterMinutes = max(0, (int)($attendanceCfg['out_window_after_minutes'] ?? 240));
    $scope = $this->analyticsReportQueryScope(
      $filters,
      'a.id',
      'COALESCE(es.building_id, t.building_id, a.building_id)',
      'e.id',
      'es.work_date'
    );

    $sql = "
      SELECT
        es.work_date,
        es.first_duty_in,
        es.first_duty_out,
        es.second_duty_in,
        es.second_duty_out,
        es.overtime_in,
        es.overtime_out,
        es.employee_id,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        COALESCE(b.name, tb.name, ab.name) AS building_name,
        t.time_in,
        t.time_out,
        COALESCE(t.minutes_worked, 0) AS minutes_worked,
        COALESCE(t.minutes_late, 0) AS minutes_late,
        COALESCE(t.minutes_ut, 0) AS minutes_ut,
        COALESCE(t.minutes_ot, 0) AS minutes_ot,
        COALESCE(t.minutes_nd, 0) AS minutes_nd,
        t.is_rest_day,
        t.holiday_type,
        (
          SELECT GROUP_CONCAT(
            DATE_FORMAT(daylog.log_time, '%Y-%m-%d %H:%i:%s')
            ORDER BY daylog.log_time ASC
            SEPARATOR '|'
          )
          FROM attendance_logs daylog
          WHERE daylog.employee_id = es.employee_id
            AND daylog.log_time >= DATE_SUB(TIMESTAMP(es.work_date, COALESCE(es.first_duty_in, es.second_duty_in, es.overtime_in)), INTERVAL {$inWindowBeforeMinutes} MINUTE)
            AND daylog.log_time <= DATE_ADD(CASE
              WHEN COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out) <= COALESCE(es.first_duty_in, es.second_duty_in, es.overtime_in)
                THEN TIMESTAMP(DATE_ADD(es.work_date, INTERVAL 1 DAY), COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out))
              ELSE TIMESTAMP(es.work_date, COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out))
            END, INTERVAL {$outWindowAfterMinutes} MINUTE)
        ) AS daily_log_times,
        CASE
          WHEN t.id IS NULL THEN 'absent'
          WHEN t.time_in IS NULL AND t.time_out IS NULL THEN 'absent'
          ELSE COALESCE(t.validation_status, 'valid')
        END AS attendance_status,
        CASE
          WHEN t.id IS NULL THEN 'No timesheet generated for scheduled duty.'
          WHEN t.time_in IS NULL AND t.time_out IS NULL THEN 'No attendance punch captured.'
          ELSE t.validation_reason
        END AS attendance_reason
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      JOIN agencies a ON a.id = es.agency_id
      LEFT JOIN timesheets t
        ON t.employee_id = es.employee_id
       AND t.work_date = es.work_date
      LEFT JOIN buildings b ON b.id = es.building_id
      LEFT JOIN buildings tb ON tb.id = t.building_id
      LEFT JOIN buildings ab ON ab.id = a.building_id
      {$scope['where']}
      ORDER BY es.work_date DESC, e.last_name ASC, e.first_name ASC, es.id DESC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $employeeSet = [];
    $presentCount = 0;
    $absentCount = 0;
    $exceptionCount = 0;
    $workedMinutes = 0;
    $otMinutes = 0;
    $sheetRows = [];
    $sheetTotals = [
      'first_duty_minutes' => 0,
      'second_duty_minutes' => 0,
      'third_duty_minutes' => 0,
    ];
    $dtrDays = empty($filters['employee_id'])
      ? $this->reportDtrDateColumns((string)($filters['from'] ?? ''), (string)($filters['to'] ?? ''))
      : [];
    $dtrEmployees = [];
    $dtrShiftLabel = '';

    $mappedRows = array_map(function (array $row) use ($filters, $dtrDays, &$employeeSet, &$presentCount, &$absentCount, &$exceptionCount, &$workedMinutes, &$otMinutes, &$sheetRows, &$sheetTotals, &$dtrEmployees, &$dtrShiftLabel): array {
      $employeeNo = (string)($row['employee_no'] ?? '');
      if ($employeeNo !== '') {
        $employeeSet[$employeeNo] = true;
      }

      $status = strtolower((string)($row['attendance_status'] ?? ''));
      if ($status === 'absent') {
        $absentCount++;
      } else {
        $presentCount++;
      }
      if (!in_array($status, ['valid', 'ot_pending_approval'], true)) {
        $exceptionCount++;
      }

      $actualDutyPunches = $this->reportPairedDutyPunches($row);
      $creditedDutyMinutes = $this->reportCreditedDutyMinutes($row, $actualDutyPunches);
      $hasValidAttendance = in_array($status, ['valid', 'ot_pending_approval'], true);
      $minutesWorked = $hasValidAttendance
        ? (int)$creditedDutyMinutes['first'] + (int)$creditedDutyMinutes['second']
        : 0;
      $minutesOt = (int)($row['minutes_ot'] ?? 0);
      $workedMinutes += $minutesWorked;
      $otMinutes += $minutesOt;
      $workDate = (string)($row['work_date'] ?? '');
      $dayNumber = '-';
      $workDateTs = strtotime($workDate);
      if ($workDateTs !== false) {
        $dayNumber = date('j', $workDateTs);
      }

      if (!empty($filters['employee_id'])) {
        $sheetFirstDutyMinutes = $hasValidAttendance ? (int)$creditedDutyMinutes['first'] : 0;
        $sheetSecondDutyMinutes = $hasValidAttendance ? (int)$creditedDutyMinutes['second'] : 0;
        $sheetThirdDutyMinutes = $hasValidAttendance ? (int)$creditedDutyMinutes['third'] : 0;

        $sheetTotals['first_duty_minutes'] += $sheetFirstDutyMinutes;
        $sheetTotals['second_duty_minutes'] += $sheetSecondDutyMinutes;
        $sheetTotals['third_duty_minutes'] += $sheetThirdDutyMinutes;
        $sheetRows[] = [
          'date_day' => $dayNumber,
          'is_day_off' => trim((string)($row['first_duty_in'] ?? '')) === ''
            && trim((string)($row['first_duty_out'] ?? '')) === ''
            && trim((string)($row['second_duty_in'] ?? '')) === ''
            && trim((string)($row['second_duty_out'] ?? '')) === ''
            && trim((string)($row['overtime_in'] ?? '')) === ''
            && trim((string)($row['overtime_out'] ?? '')) === '',
          'first_in' => (string)($actualDutyPunches['first_in'] ?? '-'),
          'first_out' => (string)($actualDutyPunches['first_out'] ?? '-'),
          'second_in' => (string)($actualDutyPunches['second_in'] ?? '-'),
          'second_out' => (string)($actualDutyPunches['second_out'] ?? '-'),
          'third_in' => (string)($actualDutyPunches['third_in'] ?? '-'),
          'third_out' => (string)($actualDutyPunches['third_out'] ?? '-'),
        ];
      }

      if (empty($filters['employee_id']) && $workDate !== '' && isset($dtrDays[$workDate])) {
        $employeeKey = (string)((int)($row['employee_id'] ?? 0));
        if ($employeeKey === '0') {
          $employeeKey = strtolower($employeeNo . '|' . $this->reportEmployeeName($row));
        }

        if (!isset($dtrEmployees[$employeeKey])) {
          $dtrEmployees[$employeeKey] = [
            'employee_name' => strtoupper($this->reportEmployeeName($row)),
            'employee_no' => $this->reportText($row['employee_no'] ?? null),
            'agency' => $this->reportText($row['agency_name'] ?? null),
            'building' => $this->reportText($row['building_name'] ?? null),
            'days' => [],
            'total_minutes' => 0,
            'total_hours' => 0.0,
          ];
        }

        $range = $this->reportDtrScheduleRange($row);
        if ($dtrShiftLabel === '' && $range['in'] !== '' && $range['out'] !== '') {
          $dtrShiftLabel = $this->reportDtrTime($range['in']) . '-' . $this->reportDtrTime($range['out']);
        }

        $attendanceIn = trim((string)($row['time_in'] ?? ''));
        $attendanceOut = trim((string)($row['time_out'] ?? ''));
        if ($attendanceIn !== '' || $attendanceOut !== '') {
          $dtrEmployees[$employeeKey]['days'][$workDate] = [
            'in' => $this->reportDtrTime($attendanceIn),
            'out' => $this->reportDtrTime($attendanceOut),
            'total' => $this->reportDtrHours($minutesWorked),
          ];
          $dtrEmployees[$employeeKey]['total_minutes'] += $minutesWorked;
          $dtrEmployees[$employeeKey]['total_hours'] += round($minutesWorked / 60, 2);
        }
      }

      return [
        'work_date' => $this->reportDate($workDate),
        'employee_no' => $this->reportText($row['employee_no'] ?? null),
        'employee_name' => $this->reportEmployeeName($row),
        'position' => $this->reportText($row['position'] ?? null),
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'building' => $this->reportText($row['building_name'] ?? null),
        'first_duty' => $this->reportTimeRange($row['first_duty_in'] ?? null, $row['first_duty_out'] ?? null, 'Off / Not set'),
        'second_duty' => $this->reportTimeRange($row['second_duty_in'] ?? null, $row['second_duty_out'] ?? null, 'Off / Not set'),
        'third_duty' => $this->reportTimeRange($row['overtime_in'] ?? null, $row['overtime_out'] ?? null, 'None'),
        'time_in' => $this->reportDateTime((string)($row['time_in'] ?? '')),
        'time_out' => $this->reportDateTime((string)($row['time_out'] ?? '')),
        'worked_hours' => number_format($minutesWorked / 60, 2),
        'late_minutes' => $this->reportNumber((int)($row['minutes_late'] ?? 0)),
        'undertime_minutes' => $this->reportNumber((int)($row['minutes_ut'] ?? 0)),
        'ot_minutes' => $this->reportNumber($minutesOt),
        'nd_minutes' => $this->reportNumber((int)($row['minutes_nd'] ?? 0)),
        'day_type' => $this->reportAttendanceDayType($row),
        'status' => $this->reportStatusLabel($status),
        'reason' => $this->reportText($row['attendance_reason'] ?? null),
      ];
    }, $rows);

    $totalMappedRows = count($mappedRows);
    $previewLimit = $filters['limit'] ?? null;
    $previewTruncated = false;
    if ($isAgencyWideDtr && $previewLimit !== null && (int)$previewLimit > 0 && $totalMappedRows > (int)$previewLimit) {
      $mappedRows = array_slice($mappedRows, 0, (int)$previewLimit);
      $previewTruncated = true;
    }

    $columns = [
      ['key' => 'work_date', 'label' => 'Work Date'],
    ];

    if (empty($filters['employee_id'])) {
      $columns = array_merge($columns, [
        ['key' => 'employee_name', 'label' => 'Employee Name'],
        ['key' => 'employee_no', 'label' => 'Employee No'],
        ['key' => 'position', 'label' => 'Position'],
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'building', 'label' => 'Building'],
      ]);
    }

    $columns = array_merge($columns, [
      ['key' => 'first_duty', 'label' => '1st Duty'],
      ['key' => 'second_duty', 'label' => '2nd Duty'],
      ['key' => 'third_duty', 'label' => '3rd Duty'],
      ['key' => 'worked_hours', 'label' => 'Worked Hours'],
      ['key' => 'late_minutes', 'label' => 'Late Min'],
      ['key' => 'undertime_minutes', 'label' => 'UT Min'],
      ['key' => 'ot_minutes', 'label' => 'OT Min'],
      ['key' => 'nd_minutes', 'label' => 'ND Min'],
      ['key' => 'day_type', 'label' => 'Day Type'],
      ['key' => 'status', 'label' => 'Status'],
      ['key' => 'reason', 'label' => 'Reason'],
    ]);

    return [
      'columns' => $columns,
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Preview Rows', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Employees', 'value' => $this->reportNumber(count($employeeSet))],
        ['label' => 'Present', 'value' => $this->reportNumber($presentCount)],
        ['label' => 'Absent', 'value' => $this->reportNumber($absentCount)],
        ['label' => 'Exceptions', 'value' => $this->reportNumber($exceptionCount)],
        ['label' => 'Worked Hours', 'value' => number_format($workedMinutes / 60, 2)],
        ['label' => 'OT Hours', 'value' => number_format($otMinutes / 60, 2)],
      ],
      'empty_message' => 'No employee attendance rows matched the current report filters.',
      'preview_note' => $previewTruncated
        ? 'The DTR grid includes the complete selected cutoff. The detailed table preview shows the latest '
          . count($mappedRows) . ' of ' . $totalMappedRows . ' scheduled rows.'
        : 'Showing scheduled employee attendance rows with captured timesheet values for the selected scope.',
      'employee_attendance_sheet' => !empty($filters['employee_id']) ? [
        'rows' => array_reverse($sheetRows),
        'totals' => [
          'first_duty' => $this->reportHoursLabel((int)$sheetTotals['first_duty_minutes']),
          'second_duty' => $this->reportHoursLabel((int)$sheetTotals['second_duty_minutes']),
          'third_duty' => $this->reportHoursLabel((int)$sheetTotals['third_duty_minutes']),
          'grand_total' => $this->reportHoursLabel(
            (int)$sheetTotals['first_duty_minutes']
            + (int)$sheetTotals['second_duty_minutes']
            + (int)$sheetTotals['third_duty_minutes']
          ),
          'grand_total_decimal' => number_format((
            (int)$sheetTotals['first_duty_minutes']
            + (int)$sheetTotals['second_duty_minutes']
            + (int)$sheetTotals['third_duty_minutes']
          ) / 60, 2) . ' DECIMAL HRS',
        ],
      ] : null,
      'attendance_dtr_summary' => empty($filters['employee_id']) ? [
        'days' => array_values($dtrDays),
        'employees' => array_values(array_map(function (array $employee): array {
          $employee['total_hours'] = number_format((float)($employee['total_hours'] ?? 0), 2, '.', '');
          return $employee;
        }, $dtrEmployees)),
        'period_label' => $this->reportDtrPeriodLabel((string)($filters['from'] ?? ''), (string)($filters['to'] ?? '')),
        'post_label' => (string)($filters['building_name'] ?? 'All visible buildings'),
        'shift_label' => $dtrShiftLabel,
      ] : null,
    ];
  }

  private function analyticsReportPayrollVoucher(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope($filters, 'a.id', 'b.id', 'e.id', 'es.work_date');
    $scope['where'] .= " AND pr.status = ?";
    $scope['params'][] = 'treasury_released';

    $sql = "
      SELECT
        pr.id,
        pr.agency_id,
        pr.cutoff_start,
        pr.cutoff_end,
        pr.status,
        pr.created_at,
        es.work_date,
        es.first_duty_in,
        es.first_duty_out,
        es.second_duty_in,
        es.second_duty_out,
        es.overtime_in,
        es.overtime_out,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        b.name AS building_name,
        t.time_in,
        t.time_out,
        COALESCE(t.minutes_worked, 0) AS minutes_worked,
        COALESCE(t.minutes_late, 0) AS minutes_late,
        COALESCE(t.minutes_ut, 0) AS minutes_ut,
        COALESCE(t.minutes_ot, 0) AS minutes_ot,
        COALESCE(t.minutes_nd, 0) AS minutes_nd,
        t.is_rest_day,
        t.holiday_type,
        CASE
          WHEN t.id IS NULL THEN 'absent'
          WHEN t.time_in IS NULL AND t.time_out IS NULL THEN 'absent'
          ELSE COALESCE(t.validation_status, 'valid')
        END AS attendance_status,
        CASE
          WHEN t.id IS NULL THEN 'No timesheet generated for scheduled duty.'
          WHEN t.time_in IS NULL AND t.time_out IS NULL THEN 'No attendance punch captured.'
          ELSE t.validation_reason
        END AS attendance_reason,
        pi.regular_pay,
        pi.regular_ot_pay,
        pi.regular_holiday_pay,
        pi.regular_holiday_ot_pay,
        pi.special_holiday_pay,
        pi.special_holiday_ot_pay,
        pi.sunday_pay,
        pi.sunday_ot_pay,
        pi.night_diff_pay,
        pi.subtotal_pay,
        pi.admin_fee,
        pi.total_amount,
        pi.adjustments,
        pi.gross_pay
      FROM payroll_runs pr
      JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      JOIN employees e ON e.id = pi.employee_id
      JOIN agencies a ON a.id = pr.agency_id
      JOIN buildings b ON b.id = pr.building_id
      JOIN employee_schedules es
        ON es.employee_id = pi.employee_id
       AND es.agency_id = pr.agency_id
       AND (es.building_id = pr.building_id OR es.building_id IS NULL)
       AND es.work_date BETWEEN pr.cutoff_start AND pr.cutoff_end
      LEFT JOIN timesheets t
        ON t.employee_id = es.employee_id
       AND t.work_date = es.work_date
      {$scope['where']}
      ORDER BY es.work_date DESC, e.last_name ASC, e.first_name ASC, pr.id DESC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $employeeSet = [];
    $presentCount = 0;
    $absentCount = 0;
    $exceptionCount = 0;
    $workedMinutes = 0;
    $otMinutes = 0;
    $totalAmount = 0.0;
    $totalGross = 0.0;
    $taxCache = [];
    $payrollItemTotalsSeen = [];

    $mappedRows = array_map(function (array $row) use (&$employeeSet, &$presentCount, &$absentCount, &$exceptionCount, &$workedMinutes, &$otMinutes, &$totalAmount, &$totalGross, &$taxCache, &$payrollItemTotalsSeen): array {
      $employeeNo = (string)($row['employee_no'] ?? '');
      if ($employeeNo !== '') {
        $employeeSet[$employeeNo] = true;
      }

      $status = strtolower((string)($row['attendance_status'] ?? ''));
      if ($status === 'absent') {
        $absentCount++;
      } else {
        $presentCount++;
      }
      if (!in_array($status, ['valid', 'ot_pending_approval'], true)) {
        $exceptionCount++;
      }

      $minutesWorked = (int)($row['minutes_worked'] ?? 0);
      $minutesOt = (int)($row['minutes_ot'] ?? 0);
      $workedMinutes += $minutesWorked;
      $otMinutes += $minutesOt;

      $agencyId = (int)($row['agency_id'] ?? 0);
      if (!array_key_exists($agencyId, $taxCache)) {
        $taxSetting = $this->taxSettingForAgency($agencyId);
        $taxCache[$agencyId] = [
          'vat_rate' => $this->normalizeTaxRate($taxSetting['vat_rate'] ?? 0),
          'withholding_rate' => $this->normalizeTaxRate($taxSetting['withholding_rate'] ?? 0),
          'include_subtotal' => $this->agencyTaxIncludesSubtotal($agencyId),
        ];
      }

      $subtotal = round((float)($row['subtotal_pay'] ?? 0), 2);
      $agencyFee = round((float)($row['admin_fee'] ?? 0), 2);
      $taxConfig = $taxCache[$agencyId];
      $taxBase = !empty($taxConfig['include_subtotal']) ? ($subtotal + $agencyFee) : $agencyFee;
      $vatAmount = round($taxBase * (float)$taxConfig['vat_rate'], 2);
      $withholdingTax = round($taxBase * (float)$taxConfig['withholding_rate'], 2);
      $amount = round($subtotal + $agencyFee + $vatAmount - $withholdingTax, 2);
      $gross = round($amount + (float)($row['adjustments'] ?? 0), 2);

      $payrollItemKey = (string)((int)($row['id'] ?? 0)) . '|' . (string)((int)($row['employee_id'] ?? 0));
      if (!isset($payrollItemTotalsSeen[$payrollItemKey])) {
        $payrollItemTotalsSeen[$payrollItemKey] = true;
        $totalAmount += $amount;
        $totalGross += $gross;
      }

      return [
        'work_date' => $this->reportDate((string)($row['work_date'] ?? '')),
        'employee_name' => $this->reportEmployeeName($row),
        'employee_no' => $this->reportText($row['employee_no'] ?? null),
        'position' => $this->reportText($row['position'] ?? null),
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'building' => $this->reportText($row['building_name'] ?? null),
        'first_duty' => $this->reportTimeRange($row['first_duty_in'] ?? null, $row['first_duty_out'] ?? null, 'Off / Not set'),
        'second_duty' => $this->reportTimeRange($row['second_duty_in'] ?? null, $row['second_duty_out'] ?? null, 'Off / Not set'),
        'third_duty' => $this->reportTimeRange($row['overtime_in'] ?? null, $row['overtime_out'] ?? null, 'None'),
        'worked_hours' => number_format($minutesWorked / 60, 2),
        'late_minutes' => $this->reportNumber((int)($row['minutes_late'] ?? 0)),
        'undertime_minutes' => $this->reportNumber((int)($row['minutes_ut'] ?? 0)),
        'ot_minutes' => $this->reportNumber($minutesOt),
        'nd_minutes' => $this->reportNumber((int)($row['minutes_nd'] ?? 0)),
        'day_type' => $this->reportAttendanceDayType($row),
        'attendance_status' => $this->reportStatusLabel($status),
        'regular_pay' => $this->reportMoney($row['regular_pay'] ?? 0),
        'regular_ot_pay' => $this->reportMoney($row['regular_ot_pay'] ?? 0),
        'regular_holiday_pay' => $this->reportMoney($row['regular_holiday_pay'] ?? 0),
        'regular_holiday_ot_pay' => $this->reportMoney($row['regular_holiday_ot_pay'] ?? 0),
        'special_holiday_pay' => $this->reportMoney($row['special_holiday_pay'] ?? 0),
        'special_holiday_ot_pay' => $this->reportMoney($row['special_holiday_ot_pay'] ?? 0),
        'sunday_pay' => $this->reportMoney($row['sunday_pay'] ?? 0),
        'sunday_ot_pay' => $this->reportMoney($row['sunday_ot_pay'] ?? 0),
        'night_diff_pay' => $this->reportMoney($row['night_diff_pay'] ?? 0),
        'subtotal_pay' => $this->reportMoney($subtotal),
        'admin_fee' => $this->reportMoney($agencyFee),
        'vat_amount' => $this->reportMoney($vatAmount),
        'withholding_tax' => $this->reportMoney($withholdingTax),
        'total_amount' => $this->reportMoney($amount),
        'adjustments' => $this->reportMoney($row['adjustments'] ?? 0),
        'gross_pay' => $this->reportMoney($gross),
        'reason' => $this->reportText($row['attendance_reason'] ?? null),
      ];
    }, $rows);

    return [
      'columns' => [
        ['key' => 'work_date', 'label' => 'Work Date'],
        ['key' => 'employee_name', 'label' => 'Employee Name'],
        ['key' => 'employee_no', 'label' => 'Employee No'],
        ['key' => 'position', 'label' => 'Position'],
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'building', 'label' => 'Building'],
        ['key' => 'first_duty', 'label' => '1st Duty'],
        ['key' => 'second_duty', 'label' => '2nd Duty'],
        ['key' => 'third_duty', 'label' => '3rd Duty'],
        ['key' => 'worked_hours', 'label' => 'Worked Hours'],
        ['key' => 'late_minutes', 'label' => 'Late Min'],
        ['key' => 'undertime_minutes', 'label' => 'UT Min'],
        ['key' => 'ot_minutes', 'label' => 'OT Min'],
        ['key' => 'nd_minutes', 'label' => 'ND Min'],
        ['key' => 'day_type', 'label' => 'Day Type'],
        ['key' => 'attendance_status', 'label' => 'Attendance'],
        ['key' => 'regular_pay', 'label' => 'Regular Pay'],
        ['key' => 'regular_ot_pay', 'label' => 'OT Pay'],
        ['key' => 'regular_holiday_pay', 'label' => 'Holiday'],
        ['key' => 'regular_holiday_ot_pay', 'label' => 'OT Holiday'],
        ['key' => 'special_holiday_pay', 'label' => 'Special Holiday'],
        ['key' => 'special_holiday_ot_pay', 'label' => 'OT Special Holiday'],
        ['key' => 'sunday_pay', 'label' => 'Sunday'],
        ['key' => 'sunday_ot_pay', 'label' => 'OT Sunday'],
        ['key' => 'night_diff_pay', 'label' => 'OT ND'],
        ['key' => 'subtotal_pay', 'label' => 'Subtotal'],
        ['key' => 'admin_fee', 'label' => 'Agency Fee'],
        ['key' => 'vat_amount', 'label' => 'VAT'],
        ['key' => 'withholding_tax', 'label' => 'Withholding Tax'],
        ['key' => 'total_amount', 'label' => 'Total Amount'],
        ['key' => 'adjustments', 'label' => 'Adjustments'],
        ['key' => 'gross_pay', 'label' => 'Gross Pay'],
        ['key' => 'reason', 'label' => 'Reason'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Preview Rows', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Employees', 'value' => $this->reportNumber(count($employeeSet))],
        ['label' => 'Present', 'value' => $this->reportNumber($presentCount)],
        ['label' => 'Absent', 'value' => $this->reportNumber($absentCount)],
        ['label' => 'Exceptions', 'value' => $this->reportNumber($exceptionCount)],
        ['label' => 'Worked Hours', 'value' => number_format($workedMinutes / 60, 2)],
        ['label' => 'OT Hours', 'value' => number_format($otMinutes / 60, 2)],
        ['label' => 'Total Amount', 'value' => $this->reportMoney($totalAmount)],
        ['label' => 'Gross Pay', 'value' => $this->reportMoney($totalGross)],
      ],
      'empty_message' => 'No released payroll voucher attendance rows matched the current report filters.',
      'preview_note' => 'Showing released payroll voucher rows with attendance details and payroll amounts for the selected scope.',
    ];
  }

  private function analyticsReportPayrollSummary(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope($filters, 'a.id', 'b.id', 'e.id', 'pr.cutoff_end');

    $sql = "
      SELECT
        pr.id,
        pr.cutoff_start,
        pr.cutoff_end,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        b.name AS building_name,
        pi.days_present,
        pi.hours_worked,
        pi.base_pay,
        pi.ot_pay,
        pi.holiday_pay,
        pi.nd_pay,
        pi.adjustments,
        pi.gross_pay
      FROM payroll_runs pr
      JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      JOIN employees e ON e.id = pi.employee_id
      JOIN agencies a ON a.id = pr.agency_id
      JOIN buildings b ON b.id = pr.building_id
      {$scope['where']}
      ORDER BY pr.cutoff_end DESC, e.last_name ASC, e.first_name ASC, pr.id DESC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $grossTotal = 0.0;
    $employeeSet = [];

    $mappedRows = array_map(function (array $row) use (&$grossTotal, &$employeeSet): array {
      $gross = (float)($row['gross_pay'] ?? 0);
      $grossTotal += $gross;

      $employeeNo = (string)($row['employee_no'] ?? '');
      if ($employeeNo !== '') {
        $employeeSet[$employeeNo] = true;
      }

      return [
        'voucher_no' => 'PYRL-' . str_pad((string)max(0, (int)($row['id'] ?? 0)), 3, '0', STR_PAD_LEFT),
        'cutoff' => $this->reportDate((string)($row['cutoff_start'] ?? '')) . ' to ' . $this->reportDate((string)($row['cutoff_end'] ?? '')),
        'employee_no' => $this->reportText($row['employee_no'] ?? null),
        'employee_name' => $this->reportEmployeeName($row),
        'position' => $this->reportText($row['position'] ?? null),
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'building' => $this->reportText($row['building_name'] ?? null),
        'days_present' => $this->reportNumber((int)($row['days_present'] ?? 0)),
        'hours_worked' => number_format((float)($row['hours_worked'] ?? 0), 2),
        'base_pay' => $this->reportMoney($row['base_pay'] ?? 0),
        'ot_pay' => $this->reportMoney($row['ot_pay'] ?? 0),
        'holiday_pay' => $this->reportMoney($row['holiday_pay'] ?? 0),
        'nd_pay' => $this->reportMoney($row['nd_pay'] ?? 0),
        'adjustments' => $this->reportMoney($row['adjustments'] ?? 0),
        'gross_pay' => $this->reportMoney($gross),
      ];
    }, $rows);

    return [
      'columns' => [
        ['key' => 'voucher_no', 'label' => 'Voucher No'],
        ['key' => 'cutoff', 'label' => 'Cutoff'],
        ['key' => 'employee_no', 'label' => 'Employee No'],
        ['key' => 'employee_name', 'label' => 'Employee Name'],
        ['key' => 'position', 'label' => 'Position'],
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'building', 'label' => 'Building'],
        ['key' => 'days_present', 'label' => 'Days Present'],
        ['key' => 'hours_worked', 'label' => 'Hours Worked'],
        ['key' => 'base_pay', 'label' => 'Base Pay'],
        ['key' => 'ot_pay', 'label' => 'OT Pay'],
        ['key' => 'holiday_pay', 'label' => 'Holiday Pay'],
        ['key' => 'nd_pay', 'label' => 'ND Pay'],
        ['key' => 'adjustments', 'label' => 'Adjustments'],
        ['key' => 'gross_pay', 'label' => 'Gross Pay'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Preview Rows', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Employees', 'value' => $this->reportNumber(count($employeeSet))],
        ['label' => 'Gross Total', 'value' => $this->reportMoney($grossTotal)],
      ],
      'empty_message' => 'No payroll summary rows matched the current report filters.',
      'preview_note' => 'Showing payroll item preview rows inside the selected payroll scope.',
    ];
  }

  private function analyticsReportEmployeeLedger(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope($filters, 'a.id', 'b.id', 'e.id', 'pr.cutoff_end');

    $sql = "
      SELECT
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        b.name AS building_name,
        pr.id,
        pr.cutoff_start,
        pr.cutoff_end,
        pr.status,
        pi.base_pay,
        COALESCE(pi.holiday_pay, 0) + COALESCE(pi.ot_pay, 0) + COALESCE(pi.nd_pay, 0) + COALESCE(pi.adjustments, 0) AS variable_pay,
        pi.gross_pay,
        pi.total_amount
      FROM payroll_runs pr
      JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      JOIN employees e ON e.id = pi.employee_id
      JOIN agencies a ON a.id = pr.agency_id
      JOIN buildings b ON b.id = pr.building_id
      {$scope['where']}
      ORDER BY e.last_name ASC, e.first_name ASC, pr.cutoff_end DESC, pr.id DESC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $ledgerTotal = 0.0;
    $employeeSet = [];

    $mappedRows = array_map(function (array $row) use (&$ledgerTotal, &$employeeSet): array {
      $gross = (float)($row['gross_pay'] ?? 0);
      $ledgerTotal += $gross;
      $employeeNo = (string)($row['employee_no'] ?? '');
      if ($employeeNo !== '') {
        $employeeSet[$employeeNo] = true;
      }

      return [
        'employee_no' => $this->reportText($row['employee_no'] ?? null),
        'employee_name' => $this->reportEmployeeName($row),
        'position' => $this->reportText($row['position'] ?? null),
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'building' => $this->reportText($row['building_name'] ?? null),
        'voucher_no' => 'PYRL-' . str_pad((string)max(0, (int)($row['id'] ?? 0)), 3, '0', STR_PAD_LEFT),
        'cutoff' => $this->reportDate((string)($row['cutoff_start'] ?? '')) . ' to ' . $this->reportDate((string)($row['cutoff_end'] ?? '')),
        'status' => $this->reportStatusLabel((string)($row['status'] ?? '')),
        'base_pay' => $this->reportMoney($row['base_pay'] ?? 0),
        'variable_pay' => $this->reportMoney($row['variable_pay'] ?? 0),
        'gross_pay' => $this->reportMoney($gross),
        'total_amount' => $this->reportMoney($row['total_amount'] ?? 0),
      ];
    }, $rows);

    return [
      'columns' => [
        ['key' => 'employee_no', 'label' => 'Employee No'],
        ['key' => 'employee_name', 'label' => 'Employee Name'],
        ['key' => 'position', 'label' => 'Position'],
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'building', 'label' => 'Building'],
        ['key' => 'voucher_no', 'label' => 'Voucher No'],
        ['key' => 'cutoff', 'label' => 'Cutoff'],
        ['key' => 'status', 'label' => 'Status'],
        ['key' => 'base_pay', 'label' => 'Base Pay'],
        ['key' => 'variable_pay', 'label' => 'Variable Pay'],
        ['key' => 'gross_pay', 'label' => 'Gross Pay'],
        ['key' => 'total_amount', 'label' => 'Total Amount'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Preview Rows', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Employees', 'value' => $this->reportNumber(count($employeeSet))],
        ['label' => 'Ledger Gross', 'value' => $this->reportMoney($ledgerTotal)],
      ],
      'empty_message' => 'No employee ledger rows matched the current report filters.',
      'preview_note' => 'Showing the latest ledger entries per employee inside the selected payroll range.',
    ];
  }

  private function analyticsReportPayrollSummaryPerBuilding(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope($filters, 'a.id', 'b.id', null, 'pr.cutoff_end');

    $sql = "
      SELECT
        b.name AS building_name,
        COUNT(DISTINCT a.id) AS agency_count,
        COUNT(DISTINCT pi.employee_id) AS employee_count,
        COUNT(DISTINCT pr.id) AS voucher_count,
        COALESCE(SUM(pi.base_pay), 0) AS salary_total,
        COALESCE(SUM(pi.gross_pay), 0) AS gross_total,
        COALESCE(SUM(pi.total_amount), 0) AS total_amount
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      JOIN buildings b ON b.id = pr.building_id
      LEFT JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      {$scope['where']}
      GROUP BY b.id, b.name
      ORDER BY gross_total DESC, b.name ASC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $grossTotal = 0.0;

    $mappedRows = array_map(function (array $row) use (&$grossTotal): array {
      $gross = (float)($row['gross_total'] ?? 0);
      $grossTotal += $gross;

      return [
        'building' => $this->reportText($row['building_name'] ?? null),
        'agencies' => $this->reportNumber((int)($row['agency_count'] ?? 0)),
        'employees' => $this->reportNumber((int)($row['employee_count'] ?? 0)),
        'vouchers' => $this->reportNumber((int)($row['voucher_count'] ?? 0)),
        'salary_total' => $this->reportMoney($row['salary_total'] ?? 0),
        'gross_total' => $this->reportMoney($gross),
        'total_amount' => $this->reportMoney($row['total_amount'] ?? 0),
      ];
    }, $rows);

    return [
      'columns' => [
        ['key' => 'building', 'label' => 'Building'],
        ['key' => 'agencies', 'label' => 'Agencies'],
        ['key' => 'employees', 'label' => 'Employees'],
        ['key' => 'vouchers', 'label' => 'Vouchers'],
        ['key' => 'salary_total', 'label' => 'Salary Total'],
        ['key' => 'gross_total', 'label' => 'Gross Total'],
        ['key' => 'total_amount', 'label' => 'Total Amount'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Buildings', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Gross Total', 'value' => $this->reportMoney($grossTotal)],
      ],
      'empty_message' => 'No building payroll summary matched the current report filters.',
      'preview_note' => 'Showing grouped payroll totals by building for the current cutoff scope.',
    ];
  }

  private function analyticsReportPayrollSummaryPerAgency(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope($filters, 'a.id', 'b.id', null, 'pr.cutoff_end');

    $sql = "
      SELECT
        a.name AS agency_name,
        b.name AS building_name,
        COUNT(DISTINCT pi.employee_id) AS employee_count,
        COUNT(DISTINCT pr.id) AS voucher_count,
        COALESCE(SUM(pi.base_pay), 0) AS salary_total,
        COALESCE(SUM(pi.gross_pay), 0) AS gross_total,
        COALESCE(SUM(pi.total_amount), 0) AS total_amount
      FROM payroll_runs pr
      JOIN agencies a ON a.id = pr.agency_id
      JOIN buildings b ON b.id = pr.building_id
      LEFT JOIN payroll_items pi ON pi.payroll_run_id = pr.id
      {$scope['where']}
      GROUP BY a.id, a.name, b.name
      ORDER BY gross_total DESC, a.name ASC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $grossTotal = 0.0;

    $mappedRows = array_map(function (array $row) use (&$grossTotal): array {
      $gross = (float)($row['gross_total'] ?? 0);
      $grossTotal += $gross;

      return [
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'building' => $this->reportText($row['building_name'] ?? null),
        'employees' => $this->reportNumber((int)($row['employee_count'] ?? 0)),
        'vouchers' => $this->reportNumber((int)($row['voucher_count'] ?? 0)),
        'salary_total' => $this->reportMoney($row['salary_total'] ?? 0),
        'gross_total' => $this->reportMoney($gross),
        'total_amount' => $this->reportMoney($row['total_amount'] ?? 0),
      ];
    }, $rows);

    return [
      'columns' => [
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'building', 'label' => 'Building'],
        ['key' => 'employees', 'label' => 'Employees'],
        ['key' => 'vouchers', 'label' => 'Vouchers'],
        ['key' => 'salary_total', 'label' => 'Salary Total'],
        ['key' => 'gross_total', 'label' => 'Gross Total'],
        ['key' => 'total_amount', 'label' => 'Total Amount'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Agencies', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Gross Total', 'value' => $this->reportMoney($grossTotal)],
      ],
      'empty_message' => 'No agency payroll summary matched the current report filters.',
      'preview_note' => 'Showing grouped payroll totals by agency for the current cutoff scope.',
    ];
  }

  private function analyticsReportManpowerDesignation(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope($filters, 'a.id', 'a.building_id', 'e.id', null);

    $sql = "
      SELECT
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        e.status,
        e.daily_rate,
        e.hourly_rate,
        a.name AS agency_name,
        b.name AS building_name,
        e.created_at
      FROM employees e
      JOIN agencies a ON a.id = e.agency_id
      LEFT JOIN buildings b ON b.id = a.building_id
      {$scope['where']}
      ORDER BY (e.status = 'active') DESC, e.last_name ASC, e.first_name ASC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $active = 0;
    $inactive = 0;

    $mappedRows = array_map(function (array $row) use (&$active, &$inactive): array {
      $status = strtolower((string)($row['status'] ?? ''));
      if ($status === 'active') {
        $active++;
      } else {
        $inactive++;
      }

      return [
        'employee_no' => $this->reportText($row['employee_no'] ?? null),
        'employee_name' => $this->reportEmployeeName($row),
        'designation' => $this->reportText($row['position'] ?? null),
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'building' => $this->reportText($row['building_name'] ?? null),
        'status' => $this->reportStatusLabel($status),
        'daily_rate' => $this->reportMoney($row['daily_rate'] ?? 0),
        'hourly_rate' => $this->reportMoney($row['hourly_rate'] ?? 0),
        'created_at' => $this->reportDate((string)($row['created_at'] ?? '')),
      ];
    }, $rows);

    return [
      'columns' => [
        ['key' => 'employee_no', 'label' => 'Employee No'],
        ['key' => 'employee_name', 'label' => 'Employee Name'],
        ['key' => 'designation', 'label' => 'Designation'],
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'building', 'label' => 'Building'],
        ['key' => 'status', 'label' => 'Status'],
        ['key' => 'daily_rate', 'label' => 'Daily Rate'],
        ['key' => 'hourly_rate', 'label' => 'Hourly Rate'],
        ['key' => 'created_at', 'label' => 'Created'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Preview Headcount', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Active', 'value' => $this->reportNumber($active)],
        ['label' => 'Inactive', 'value' => $this->reportNumber($inactive)],
      ],
      'empty_message' => 'No manpower records matched the current report filters.',
      'preview_note' => 'Showing the current manpower roster preview with designation and rate information.',
    ];
  }

  private function analyticsReportMonthlySalary(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope($filters, 'a.id', 'a.building_id', 'e.id', null);

    $sql = "
      SELECT
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        e.status,
        COALESCE(pp.monthly_salary, ROUND(e.daily_rate * 26, 2)) AS monthly_salary,
        e.daily_rate,
        e.hourly_rate,
        a.name AS agency_name,
        b.name AS building_name
      FROM employees e
      JOIN agencies a ON a.id = e.agency_id
      LEFT JOIN buildings b ON b.id = a.building_id
      LEFT JOIN (
        SELECT
          LOWER(TRIM(position_name)) AS position_key,
          MAX(monthly_salary) AS monthly_salary
        FROM payroll_positions
        GROUP BY LOWER(TRIM(position_name))
      ) pp ON pp.position_key = LOWER(TRIM(COALESCE(e.position, '')))
      {$scope['where']}
      ORDER BY monthly_salary DESC, e.last_name ASC, e.first_name ASC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $monthlyTotal = 0.0;

    $mappedRows = array_map(function (array $row) use (&$monthlyTotal): array {
      $monthlySalary = (float)($row['monthly_salary'] ?? 0);
      $monthlyTotal += $monthlySalary;

      return [
        'employee_no' => $this->reportText($row['employee_no'] ?? null),
        'employee_name' => $this->reportEmployeeName($row),
        'position' => $this->reportText($row['position'] ?? null),
        'monthly_salary' => $this->reportMoney($monthlySalary),
        'daily_rate' => $this->reportMoney($row['daily_rate'] ?? 0),
        'hourly_rate' => $this->reportMoney($row['hourly_rate'] ?? 0),
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'building' => $this->reportText($row['building_name'] ?? null),
        'status' => $this->reportStatusLabel((string)($row['status'] ?? '')),
      ];
    }, $rows);

    $averageMonthly = count($mappedRows) > 0 ? $monthlyTotal / count($mappedRows) : 0.0;

    return [
      'columns' => [
        ['key' => 'employee_no', 'label' => 'Employee No'],
        ['key' => 'employee_name', 'label' => 'Employee Name'],
        ['key' => 'position', 'label' => 'Position'],
        ['key' => 'monthly_salary', 'label' => 'Monthly Salary'],
        ['key' => 'daily_rate', 'label' => 'Daily Rate'],
        ['key' => 'hourly_rate', 'label' => 'Hourly Rate'],
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'building', 'label' => 'Building'],
        ['key' => 'status', 'label' => 'Status'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Preview Employees', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Average Monthly', 'value' => $this->reportMoney($averageMonthly)],
        ['label' => 'Monthly Total', 'value' => $this->reportMoney($monthlyTotal)],
      ],
      'empty_message' => 'No monthly salary rows matched the current report filters.',
      'preview_note' => 'Showing the current salary mapping preview based on employee position and stored payroll-position rates.',
    ];
  }

  private function analyticsReportPostingSchedule(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope($filters, 'es.agency_id', 'es.building_id', 'e.id', 'es.work_date');

    $sql = "
      SELECT
        es.work_date,
        es.pc_from,
        es.pc_to,
        es.first_duty_in,
        es.first_duty_out,
        es.second_duty_in,
        es.second_duty_out,
        es.overtime_in,
        es.overtime_out,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        b.name AS building_name
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      JOIN agencies a ON a.id = es.agency_id
      LEFT JOIN buildings b ON b.id = es.building_id
      {$scope['where']}
      ORDER BY es.work_date DESC, e.last_name ASC, e.first_name ASC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $employeeSet = [];
    $buildingSet = [];

    $mappedRows = array_map(function (array $row) use (&$employeeSet, &$buildingSet): array {
      $employeeNo = (string)($row['employee_no'] ?? '');
      $building = (string)($row['building_name'] ?? '');
      if ($employeeNo !== '') {
        $employeeSet[$employeeNo] = true;
      }
      if ($building !== '') {
        $buildingSet[$building] = true;
      }

      return [
        'work_date' => $this->reportDate((string)($row['work_date'] ?? '')),
        'employee_no' => $this->reportText($row['employee_no'] ?? null),
        'employee_name' => $this->reportEmployeeName($row),
        'position' => $this->reportText($row['position'] ?? null),
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'building' => $this->reportText($row['building_name'] ?? null),
        'posting_period' => $this->reportDate((string)($row['pc_from'] ?? '')) . ' to ' . $this->reportDate((string)($row['pc_to'] ?? '')),
        'first_duty' => $this->reportTimeRange($row['first_duty_in'] ?? null, $row['first_duty_out'] ?? null, 'Off / Not set'),
        'second_duty' => $this->reportTimeRange($row['second_duty_in'] ?? null, $row['second_duty_out'] ?? null, 'Off / Not set'),
        'overtime_duty' => $this->reportTimeRange($row['overtime_in'] ?? null, $row['overtime_out'] ?? null, 'None'),
      ];
    }, $rows);

    return [
      'columns' => [
        ['key' => 'work_date', 'label' => 'Work Date'],
        ['key' => 'employee_no', 'label' => 'Employee No'],
        ['key' => 'employee_name', 'label' => 'Employee Name'],
        ['key' => 'position', 'label' => 'Position'],
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'building', 'label' => 'Building'],
        ['key' => 'posting_period', 'label' => 'Posting Period'],
        ['key' => 'first_duty', 'label' => '1st Duty'],
        ['key' => 'second_duty', 'label' => '2nd Duty'],
        ['key' => 'overtime_duty', 'label' => 'OT Duty'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Preview Rows', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Employees', 'value' => $this->reportNumber(count($employeeSet))],
        ['label' => 'Buildings', 'value' => $this->reportNumber(count($buildingSet))],
      ],
      'empty_message' => 'No employee posting schedules matched the current report filters.',
      'preview_note' => 'Showing scheduled posting rows for the selected date range.',
    ];
  }

  private function analyticsReportOvertimeRequests(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope(
      $filters,
      'a.id',
      'COALESCE(es.building_id, a.building_id)',
      'e.id',
      'otr.work_date'
    );

    $sql = "
      SELECT
        otr.work_date,
        otr.start_time,
        otr.end_time,
        otr.minutes_ot,
        otr.approved_minutes,
        otr.status,
        otr.reason,
        otr.remarks,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        COALESCE(b.name, pb.name) AS building_name
      FROM overtime_requests otr
      JOIN employees e ON e.id = otr.employee_id
      JOIN agencies a ON a.id = otr.agency_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = otr.employee_id
       AND es.work_date = otr.work_date
      LEFT JOIN buildings b ON b.id = es.building_id
      LEFT JOIN buildings pb ON pb.id = a.building_id
      {$scope['where']}
      ORDER BY otr.work_date DESC, e.last_name ASC, e.first_name ASC, otr.id DESC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $approvedMinutes = 0;
    $pendingCount = 0;

    $mappedRows = array_map(function (array $row) use (&$approvedMinutes, &$pendingCount): array {
      $approved = (int)($row['approved_minutes'] ?? 0);
      $approvedMinutes += $approved;

      $status = strtolower((string)($row['status'] ?? ''));
      if (in_array($status, ['pending', 'pending_bu_head'], true)) {
        $pendingCount++;
      }

      return [
        'work_date' => $this->reportDate((string)($row['work_date'] ?? '')),
        'employee_no' => $this->reportText($row['employee_no'] ?? null),
        'employee_name' => $this->reportEmployeeName($row),
        'position' => $this->reportText($row['position'] ?? null),
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'building' => $this->reportText($row['building_name'] ?? null),
        'time_range' => $this->reportTimeRange($row['start_time'] ?? null, $row['end_time'] ?? null, 'Not set'),
        'requested_minutes' => $this->reportNumber((int)($row['minutes_ot'] ?? 0)),
        'approved_minutes' => $this->reportNumber($approved),
        'status' => $this->reportStatusLabel($status),
        'reason' => $this->reportText($row['reason'] ?? null),
        'remarks' => $this->reportText($row['remarks'] ?? null),
      ];
    }, $rows);

    return [
      'columns' => [
        ['key' => 'work_date', 'label' => 'Work Date'],
        ['key' => 'employee_no', 'label' => 'Employee No'],
        ['key' => 'employee_name', 'label' => 'Employee Name'],
        ['key' => 'position', 'label' => 'Position'],
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'building', 'label' => 'Building'],
        ['key' => 'time_range', 'label' => 'Time Range'],
        ['key' => 'requested_minutes', 'label' => 'Requested Min'],
        ['key' => 'approved_minutes', 'label' => 'Approved Min'],
        ['key' => 'status', 'label' => 'Status'],
        ['key' => 'reason', 'label' => 'Reason'],
        ['key' => 'remarks', 'label' => 'Remarks'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Preview Requests', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Approved Minutes', 'value' => $this->reportNumber($approvedMinutes)],
        ['label' => 'Pending', 'value' => $this->reportNumber($pendingCount)],
      ],
      'empty_message' => 'No overtime requests matched the current report filters.',
      'preview_note' => 'Showing overtime request rows with current approval status and approved-minute values.',
    ];
  }

  private function analyticsReportChangeDayoff(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope($filters, 'a.id', 'b.id', 'e.id', 'cdr.effective_date');

    $sql = "
      SELECT
        cdr.effective_date,
        cdr.current_rest_days,
        cdr.requested_rest_days,
        cdr.status,
        cdr.reviewed_at,
        cdr.remarks,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        b.name AS building_name
      FROM change_dayoff_requests cdr
      JOIN employees e ON e.id = cdr.employee_id
      JOIN agencies a ON a.id = cdr.agency_id
      JOIN buildings b ON b.id = a.building_id
      {$scope['where']}
      ORDER BY cdr.effective_date DESC, e.last_name ASC, e.first_name ASC, cdr.id DESC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $approved = 0;
    $pending = 0;

    $mappedRows = array_map(function (array $row) use (&$approved, &$pending): array {
      $status = strtolower((string)($row['status'] ?? ''));
      if ($status === 'approved') {
        $approved++;
      } elseif ($status === 'pending') {
        $pending++;
      }

      return [
        'effective_date' => $this->reportDate((string)($row['effective_date'] ?? '')),
        'employee_no' => $this->reportText($row['employee_no'] ?? null),
        'employee_name' => $this->reportEmployeeName($row),
        'position' => $this->reportText($row['position'] ?? null),
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'building' => $this->reportText($row['building_name'] ?? null),
        'current_rest_days' => $this->reportText($row['current_rest_days'] ?? null),
        'requested_rest_days' => $this->reportText($row['requested_rest_days'] ?? null),
        'status' => $this->reportStatusLabel($status),
        'reviewed_at' => $this->reportDateTime((string)($row['reviewed_at'] ?? '')),
        'remarks' => $this->reportText($row['remarks'] ?? null),
      ];
    }, $rows);

    return [
      'columns' => [
        ['key' => 'effective_date', 'label' => 'Effective Date'],
        ['key' => 'employee_no', 'label' => 'Employee No'],
        ['key' => 'employee_name', 'label' => 'Employee Name'],
        ['key' => 'position', 'label' => 'Position'],
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'building', 'label' => 'Building'],
        ['key' => 'current_rest_days', 'label' => 'Current Rest Days'],
        ['key' => 'requested_rest_days', 'label' => 'Requested Rest Days'],
        ['key' => 'status', 'label' => 'Status'],
        ['key' => 'reviewed_at', 'label' => 'Reviewed At'],
        ['key' => 'remarks', 'label' => 'Remarks'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Preview Requests', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Approved', 'value' => $this->reportNumber($approved)],
        ['label' => 'Pending', 'value' => $this->reportNumber($pending)],
      ],
      'empty_message' => 'No change day-off requests matched the current report filters.',
      'preview_note' => 'Showing change day-off requests with requested rest-day movement and review status.',
    ];
  }

  private function analyticsReportRelieverApproval(array $filters): array {
    $limitClause = $this->analyticsReportLimitClause($filters);
    $scope = $this->analyticsReportQueryScope(
      $filters,
      'a.id',
      'COALESCE(es.building_id, a.building_id)',
      'e.id',
      'rpr.duty_date'
    );

    $sql = "
      SELECT
        rpr.duty_date,
        rpr.reliever_name,
        rpr.reliever_contact,
        rpr.reason,
        rpr.status,
        rpr.reviewed_at,
        rpr.remarks,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        COALESCE(b.name, pb.name) AS building_name
      FROM reliever_posting_requests rpr
      JOIN employees e ON e.id = rpr.employee_id
      JOIN agencies a ON a.id = rpr.agency_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = rpr.employee_id
       AND es.work_date = rpr.duty_date
      LEFT JOIN buildings b ON b.id = es.building_id
      LEFT JOIN buildings pb ON pb.id = a.building_id
      {$scope['where']}
      ORDER BY rpr.duty_date DESC, e.last_name ASC, e.first_name ASC, rpr.id DESC
      {$limitClause}";

    $rows = $this->analyticsFetchRows($sql, $scope['params']);
    $approved = 0;
    $pending = 0;

    $mappedRows = array_map(function (array $row) use (&$approved, &$pending): array {
      $status = strtolower((string)($row['status'] ?? ''));
      if ($status === 'approved') {
        $approved++;
      } elseif ($status === 'pending') {
        $pending++;
      }

      return [
        'duty_date' => $this->reportDate((string)($row['duty_date'] ?? '')),
        'employee_no' => $this->reportText($row['employee_no'] ?? null),
        'employee_name' => $this->reportEmployeeName($row),
        'position' => $this->reportText($row['position'] ?? null),
        'agency' => $this->reportText($row['agency_name'] ?? null),
        'building' => $this->reportText($row['building_name'] ?? null),
        'reliever_name' => $this->reportText($row['reliever_name'] ?? null),
        'reliever_contact' => $this->reportText($row['reliever_contact'] ?? null),
        'reason' => $this->reportText($row['reason'] ?? null),
        'status' => $this->reportStatusLabel($status),
        'reviewed_at' => $this->reportDateTime((string)($row['reviewed_at'] ?? '')),
        'remarks' => $this->reportText($row['remarks'] ?? null),
      ];
    }, $rows);

    return [
      'columns' => [
        ['key' => 'duty_date', 'label' => 'Duty Date'],
        ['key' => 'employee_no', 'label' => 'Employee No'],
        ['key' => 'employee_name', 'label' => 'Employee Name'],
        ['key' => 'position', 'label' => 'Position'],
        ['key' => 'agency', 'label' => 'Agency'],
        ['key' => 'building', 'label' => 'Building'],
        ['key' => 'reliever_name', 'label' => 'Reliever Name'],
        ['key' => 'reliever_contact', 'label' => 'Reliever Contact'],
        ['key' => 'reason', 'label' => 'Reason'],
        ['key' => 'status', 'label' => 'Status'],
        ['key' => 'reviewed_at', 'label' => 'Reviewed At'],
        ['key' => 'remarks', 'label' => 'Remarks'],
      ],
      'rows' => $mappedRows,
      'summary' => [
        ['label' => 'Preview Requests', 'value' => $this->reportNumber(count($mappedRows))],
        ['label' => 'Approved', 'value' => $this->reportNumber($approved)],
        ['label' => 'Pending', 'value' => $this->reportNumber($pending)],
      ],
      'empty_message' => 'No reliever requests matched the current report filters.',
      'preview_note' => 'Showing reliever posting requests with reliever details and current approval status.',
    ];
  }

  private function analyticsFetchRows(string $sql, array $params = []): array {
    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();

    return is_array($rows) ? $rows : [];
  }

  private function reportEmployeeName(array $row): string {
    $first = trim((string)($row['first_name'] ?? ''));
    $last = trim((string)($row['last_name'] ?? ''));

    if ($last !== '' && $first !== '') {
      return $last . ', ' . $first;
    }
    if ($last !== '') {
      return $last;
    }
    if ($first !== '') {
      return $first;
    }

    return 'Unknown Employee';
  }

  private function reportEmployeeOptionLabel(array $row): string {
    $prefix = trim((string)($row['employee_no'] ?? ''));
    $label = $this->reportEmployeeName($row);
    $status = strtolower((string)($row['status'] ?? ''));

    $value = ($prefix !== '' ? $prefix . ' - ' : '') . $label;
    if ($status === 'inactive') {
      $value .= ' (Inactive)';
    }

    return $value;
  }

  private function reportText($value, string $fallback = '-'): string {
    $text = trim((string)$value);
    return $text !== '' ? $text : $fallback;
  }

  private function reportMoney($value): string {
    return number_format((float)$value, 2);
  }

  private function reportNumber($value): string {
    return number_format((float)$value, 0);
  }

  private function reportDate(string $value): string {
    $value = trim($value);
    if ($value === '') {
      return '-';
    }

    $ts = strtotime($value);
    return $ts !== false ? date('M d, Y', $ts) : $value;
  }

  private function reportDateTime(string $value): string {
    $value = trim($value);
    if ($value === '') {
      return '-';
    }

    $ts = strtotime($value);
    return $ts !== false ? date('M d, Y h:i A', $ts) : $value;
  }

  private function reportTime($value): string {
    $value = trim((string)$value);
    if ($value === '') {
      return '-';
    }

    $ts = strtotime('1970-01-01 ' . $value);
    return $ts !== false ? date('g:i A', $ts) : $value;
  }

  private function reportDtrTime($value): string {
    $value = trim((string)$value);
    if ($value === '') {
      return '';
    }

    $ts = preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1
      ? strtotime($value)
      : strtotime('1970-01-01 ' . $value);
    return $ts !== false ? date('Hi', $ts) . 'H' : strtoupper($value);
  }

  private function reportDtrHours(int $minutes): string {
    if ($minutes <= 0) {
      return '';
    }

    $hours = $minutes / 60;
    return abs($hours - round($hours)) < 0.01
      ? (string)((int)round($hours))
      : rtrim(rtrim(number_format($hours, 2, '.', ''), '0'), '.');
  }

  private function reportDtrDateColumns(string $from, string $to): array {
    $fromTs = strtotime($from);
    $toTs = strtotime($to);
    if ($fromTs === false || $toTs === false) {
      return [];
    }

    if ($fromTs > $toTs) {
      [$fromTs, $toTs] = [$toTs, $fromTs];
    }

    $days = [];
    $cursor = $fromTs;
    while ($cursor <= $toTs && count($days) < 31) {
      $dateKey = date('Y-m-d', $cursor);
      $days[$dateKey] = [
        'date' => $dateKey,
        'day' => date('j', $cursor),
      ];
      $cursor = strtotime('+1 day', $cursor);
      if ($cursor === false) {
        break;
      }
    }

    return $days;
  }

  private function reportDtrPeriodLabel(string $from, string $to): string {
    $fromTs = strtotime($from);
    $toTs = strtotime($to);
    if ($fromTs === false || $toTs === false) {
      return trim($from . ' - ' . $to, ' -');
    }

    if (date('Y-m', $fromTs) === date('Y-m', $toTs)) {
      return strtoupper(date('F', $fromTs)) . ' ' . date('j', $fromTs) . '-' . date('j, Y', $toTs);
    }

    return strtoupper(date('M j, Y', $fromTs) . ' - ' . date('M j, Y', $toTs));
  }

  private function reportDtrScheduleRange(array $row): array {
    $segments = [
      [$row['first_duty_in'] ?? null, $row['first_duty_out'] ?? null],
      [$row['second_duty_in'] ?? null, $row['second_duty_out'] ?? null],
      [$row['overtime_in'] ?? null, $row['overtime_out'] ?? null],
    ];

    $start = '';
    $end = '';
    foreach ($segments as $segment) {
      $segmentStart = trim((string)($segment[0] ?? ''));
      $segmentEnd = trim((string)($segment[1] ?? ''));
      if ($segmentStart !== '' && $start === '') {
        $start = $segmentStart;
      }
      if ($segmentEnd !== '') {
        $end = $segmentEnd;
      }
    }

    return [
      'in' => $start,
      'out' => $end,
    ];
  }

  private function reportPairedDutyPunches(array $row): array {
    $workDate = trim((string)($row['work_date'] ?? ''));
    $dailyLogTimes = trim((string)($row['daily_log_times'] ?? ''));
    if ($workDate === '' || $dailyLogTimes === '') {
      return [];
    }

    $segments = array_values(array_filter([
      $this->reportDutySegment($workDate, $row['first_duty_in'] ?? null, $row['first_duty_out'] ?? null, 'first'),
      $this->reportDutySegment($workDate, $row['second_duty_in'] ?? null, $row['second_duty_out'] ?? null, 'second'),
    ]));

    $overtimeSegment = $this->reportDutySegment(
      $workDate,
      $row['overtime_in'] ?? null,
      $row['overtime_out'] ?? null,
      'third'
    );
    if ($overtimeSegment !== null) {
      $scheduleDayEnd = strtotime($workDate . ' 23:59:59');
      foreach ($segments as $regularSegment) {
        if (
          $scheduleDayEnd !== false
          && (int)$regularSegment['end'] > $scheduleDayEnd
          && (int)$overtimeSegment['start'] < (int)$regularSegment['start']
        ) {
          $overtimeSegment['start'] += 86400;
          $overtimeSegment['end'] += 86400;
          break;
        }
      }

      $overtimeIsContainedInRegularDuty = false;
      foreach ($segments as $regularSegment) {
        if (
          (int)$overtimeSegment['start'] >= (int)$regularSegment['start']
          && (int)$overtimeSegment['end'] <= (int)$regularSegment['end']
        ) {
          $overtimeIsContainedInRegularDuty = true;
          break;
        }
      }

      if (!$overtimeIsContainedInRegularDuty) {
        $segments[] = $overtimeSegment;
      }
    }

    if ($segments === []) {
      return [];
    }

    usort($segments, static fn(array $left, array $right): int => (int)$left['start'] <=> (int)$right['start']);

    $logTimestamps = [];
    foreach (array_filter(array_map('trim', explode('|', $dailyLogTimes))) as $logTime) {
      $ts = strtotime($logTime);
      if ($ts !== false) {
        $logTimestamps[$ts] = $ts;
      }
    }

    if ($logTimestamps === []) {
      return [];
    }

    sort($logTimestamps);
    $paired = [];
    $rawTimestamps = [];
    $attendanceCfg = Config::get('payroll.attendance', []);
    $beforeSeconds = max(0, (int)($attendanceCfg['in_window_before_minutes'] ?? 240)) * 60;
    $afterSeconds = max(0, (int)($attendanceCfg['out_window_after_minutes'] ?? 240)) * 60;

    foreach ($segments as $index => $segment) {
      $slotPrefix = (string)($segment['slot'] ?? '');
      if ($slotPrefix === '') {
        continue;
      }

      $windowStart = (int)($segment['start'] ?? 0) - $beforeSeconds;
      $windowEnd = (int)($segment['end'] ?? 0) + $afterSeconds;
      $previousEnd = $index > 0 ? (int)($segments[$index - 1]['end'] ?? 0) : 0;
      $nextStart = isset($segments[$index + 1]) ? (int)($segments[$index + 1]['start'] ?? 0) : 0;

      if ($previousEnd > 0) {
        $gapMidpoint = intdiv($previousEnd + (int)($segment['start'] ?? 0), 2);
        if ($windowStart <= $gapMidpoint) {
          $windowStart = $gapMidpoint + 1;
        }
      }

      if ($nextStart > 0) {
        $gapMidpoint = intdiv((int)($segment['end'] ?? 0) + $nextStart, 2);
        if ($windowEnd >= $gapMidpoint) {
          $windowEnd = $gapMidpoint;
        }
      }

      $segmentPunches = array_values(array_filter(
        $logTimestamps,
        static fn(int $ts): bool => $ts >= $windowStart && $ts <= $windowEnd
      ));

      if ($segmentPunches === []) {
        continue;
      }

      $inTs = min($segmentPunches);
      $outTs = max($segmentPunches);
      $paired[$slotPrefix . '_in'] = date('g:i A', $inTs);
      $rawTimestamps[$slotPrefix . '_in'] = $inTs;
      $paired[$slotPrefix . '_credited_minutes'] = 0;

      if ($outTs !== $inTs) {
        $paired[$slotPrefix . '_out'] = date('g:i A', $outTs);
        $rawTimestamps[$slotPrefix . '_out'] = $outTs;
        $creditedStart = max($inTs, (int)($segment['start'] ?? 0));
        $creditedEnd = min($outTs, (int)($segment['end'] ?? 0));
        if ($creditedEnd > $creditedStart) {
          $paired[$slotPrefix . '_credited_minutes'] = (int)(($creditedEnd - $creditedStart) / 60);
        }
      }
    }

    foreach (['first', 'second', 'third'] as $prefix) {
      $inTs = (int)($rawTimestamps[$prefix . '_in'] ?? 0);
      $outTs = (int)($rawTimestamps[$prefix . '_out'] ?? 0);
      $paired[$prefix . '_minutes'] = $inTs > 0 && $outTs > $inTs ? (int)(($outTs - $inTs) / 60) : 0;
    }

    return $paired;
  }

  private function reportCreditedDutyMinutes(array $row, array $pairedPunches): array {
    $credited = [
      'first' => 0,
      'second' => 0,
      'third' => 0,
    ];
    $workDate = trim((string)($row['work_date'] ?? ''));
    if ($workDate === '') {
      return $credited;
    }

    $segments = array_values(array_filter([
      $this->reportDutySegment($workDate, $row['first_duty_in'] ?? null, $row['first_duty_out'] ?? null, 'first'),
      $this->reportDutySegment($workDate, $row['second_duty_in'] ?? null, $row['second_duty_out'] ?? null, 'second'),
      $this->reportDutySegment($workDate, $row['overtime_in'] ?? null, $row['overtime_out'] ?? null, 'third'),
    ]));
    if ($segments === []) {
      return $credited;
    }

    if ($pairedPunches !== []) {
      foreach ($credited as $slot => $_minutes) {
        $credited[$slot] = max(0, (int)($pairedPunches[$slot . '_credited_minutes'] ?? 0));
      }
      return $credited;
    }

    // Older timesheets may not retain the individual source punches. Use the
    // stored attendance interval as a safe fallback, while still crediting
    // only the portion that overlaps each approved schedule segment.
    $actualIn = strtotime(trim((string)($row['time_in'] ?? '')));
    $actualOut = strtotime(trim((string)($row['time_out'] ?? '')));
    if ($actualIn === false || $actualOut === false || $actualOut <= $actualIn) {
      return $credited;
    }

    foreach ($segments as $segment) {
      $slot = (string)($segment['slot'] ?? '');
      if (!array_key_exists($slot, $credited)) {
        continue;
      }

      $overlapStart = max($actualIn, (int)($segment['start'] ?? 0));
      $overlapEnd = min($actualOut, (int)($segment['end'] ?? 0));
      if ($overlapEnd > $overlapStart) {
        $credited[$slot] = (int)(($overlapEnd - $overlapStart) / 60);
      }
    }

    return $credited;
  }

  private function reportDutySegment(string $date, $start, $end, string $slot): ?array {
    $start = trim((string)$start);
    $end = trim((string)$end);
    if ($date === '' || $start === '' || $end === '') {
      return null;
    }

    $startTs = strtotime($date . ' ' . $start);
    $endTs = strtotime($date . ' ' . $end);
    if ($startTs === false || $endTs === false) {
      return null;
    }

    if ($endTs <= $startTs) {
      $endTs = strtotime('+1 day', $endTs);
    }
    if ($endTs === false || $endTs <= $startTs) {
      return null;
    }

    return [
      'slot' => $slot,
      'start' => $startTs,
      'end' => $endTs,
    ];
  }

  private function reportDutyMinutes($start, $end): int {
    $start = trim((string)$start);
    $end = trim((string)$end);

    if ($start === '' || $end === '') {
      return 0;
    }

    $startTs = strtotime('1970-01-01 ' . $start);
    $endTs = strtotime('1970-01-01 ' . $end);
    if ($startTs === false || $endTs === false) {
      return 0;
    }

    if ($endTs <= $startTs) {
      $endTs += 86400;
    }

    return max(0, (int)(($endTs - $startTs) / 60));
  }

  private function reportHoursLabel(int $minutes): string {
    if ($minutes <= 0) {
      return '0 MIN';
    }

    $hours = intdiv($minutes, 60);
    $remainingMinutes = $minutes % 60;
    $parts = [];

    if ($hours > 0) {
      $parts[] = $hours . ' ' . ($hours === 1 ? 'HR' : 'HRS');
    }
    if ($remainingMinutes > 0) {
      $parts[] = $remainingMinutes . ' MIN';
    }

    return implode(' ', $parts);
  }

  private function reportTimeRange($start, $end, string $fallback = '-'): string {
    $start = trim((string)$start);
    $end = trim((string)$end);

    if ($start === '' && $end === '') {
      return $fallback;
    }
    if ($start === '' || $end === '') {
      return $this->reportTime($start !== '' ? $start : $end);
    }

    return $this->reportTime($start) . ' - ' . $this->reportTime($end);
  }

  private function reportAttendanceDayType(array $row): string {
    $labels = [];
    if ((int)($row['is_rest_day'] ?? 0) === 1) {
      $labels[] = 'Rest Day';
    }

    $holidayType = strtolower(trim((string)($row['holiday_type'] ?? '')));
    if ($holidayType !== '') {
      $labels[] = $this->reportStatusLabel($holidayType) . ' Holiday';
    }

    return $labels !== [] ? implode(' / ', $labels) : 'Regular';
  }

  private function reportStatusLabel(string $status): string {
    $status = strtolower(trim($status));
    if ($status === '') {
      return '-';
    }

    if (in_array($status, PayrollRun::allowedStatuses(), true)) {
      return PayrollRun::stageLabel($status);
    }

    return ucwords(str_replace(['_', '-'], ' ', $status));
  }

  private function storePayrollDocumentUpload(int $runId, ?array $file, string $kind): array {
    $runId = (int)$runId;
    $kind = $kind === 'payment' ? 'payment' : 'invoice';
    if ($runId <= 0) {
      throw new RuntimeException('Payroll voucher is invalid.');
    }

    if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
      throw new RuntimeException($kind === 'payment' ? 'Please upload the payment proof.' : 'Please upload the invoice file.');
    }

    $error = (int)($file['error'] ?? UPLOAD_ERR_OK);
    if ($error !== UPLOAD_ERR_OK) {
      throw new RuntimeException('Upload failed. Please choose the file again.');
    }

    $tmpName = trim((string)($file['tmp_name'] ?? ''));
    $originalName = basename(trim((string)($file['name'] ?? '')));
    $size = (int)($file['size'] ?? 0);
    if ($tmpName === '' || $originalName === '') {
      throw new RuntimeException('Upload file is incomplete.');
    }

    $maxBytes = 10 * 1024 * 1024;
    if ($size <= 0 || $size > $maxBytes) {
      throw new RuntimeException('Upload must be 10 MB or smaller.');
    }

    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($kind === 'invoice') {
      if ($extension !== 'pdf') {
        throw new RuntimeException('Invoice uploads must be PDF files only.');
      }

      $mimeType = '';
      if (function_exists('finfo_open')) {
        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($fileInfo !== false) {
          $detectedMimeType = finfo_file($fileInfo, $tmpName);
          $mimeType = is_string($detectedMimeType) ? $detectedMimeType : '';
          finfo_close($fileInfo);
        }
      }
      if ($mimeType !== '' && !in_array($mimeType, ['application/pdf', 'application/x-pdf'], true)) {
        throw new RuntimeException('The selected invoice is not a valid PDF file.');
      }
    } else {
      $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
      if (!in_array($extension, $allowed, true)) {
        throw new RuntimeException('Allowed uploads: PDF, image, Word, or Excel files only.');
      }
    }

    $dir = dirname(__DIR__, 2)
      . DIRECTORY_SEPARATOR . 'public'
      . DIRECTORY_SEPARATOR . 'assets'
      . DIRECTORY_SEPARATOR . 'uploads'
      . DIRECTORY_SEPARATOR . 'payroll'
      . DIRECTORY_SEPARATOR . ($kind === 'payment' ? 'payments' : 'invoices');

    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
      throw new RuntimeException('Payroll upload directory could not be created.');
    }

    $filename = $kind . '_run_' . $runId . '_' . str_replace('.', '', uniqid('', true)) . '.' . $extension;
    $destination = $dir . DIRECTORY_SEPARATOR . $filename;
    $moved = is_uploaded_file($tmpName)
      ? @move_uploaded_file($tmpName, $destination)
      : @rename($tmpName, $destination);

    if (!$moved) {
      throw new RuntimeException('Uploaded file could not be saved.');
    }

    return [
      'path' => '/assets/uploads/payroll/' . ($kind === 'payment' ? 'payments' : 'invoices') . '/' . $filename,
      'original_name' => $originalName,
    ];
  }

  private function notificationRecipients(?int $agencyId, array $agencyRoles = [], array $globalRoles = [], array $extraUserIds = [], array $excludeUserIds = []): array {
    $excludeUserIds[] = (int)Auth::id();

    return Notification::recipientIds(
      $agencyRoles,
      $agencyId !== null ? (int)$agencyId : null,
      $globalRoles,
      $extraUserIds,
      $excludeUserIds
    );
  }

  private function pushWorkflowNotification(array $recipientIds, string $type, string $title, string $message, string $linkUrl = ''): void {
    Notification::notifyUsers($recipientIds, [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => $linkUrl,
    ]);
  }
}
