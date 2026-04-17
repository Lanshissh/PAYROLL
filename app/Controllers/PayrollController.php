<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\Agency;
use App\Models\PayrollApproval;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\TaxSetting;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use App\Services\ExportService;
use App\Services\PayrollCalculator;
use RuntimeException;

final class PayrollController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator','agency','finance','bu_head','treasury');

    $u = Auth::user();
    $agencyId = ($u['role'] === 'agency') ? (int)$u['agency_id'] : null;
    $buildingIds = $this->userBuildingIds($u);

    $runs = PayrollRun::all($agencyId, $u['role'], $buildingIds);

    foreach ($runs as &$run) {
      $approval = PayrollApproval::findByRun((int)$run['id']);
      $run['workflow_stage'] = PayrollApproval::workflowStage($approval);
      $run['workflow_label'] = PayrollApproval::stageLabel($approval);
      $run['next_action_label'] = PayrollApproval::nextActionLabel($approval);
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
    ]);
  }

  public function analytics(): void {
    Auth::requireRole('admin','operator','agency','finance','bu_head','treasury');

    $u = Auth::user();
    $currentYear = (int)date('Y');
    $selectedYear = (int)($_GET['year'] ?? $currentYear);

    if ($selectedYear < ($currentYear - 5) || $selectedYear > ($currentYear + 1)) {
      $selectedYear = $currentYear;
    }

    $agencies = $this->analyticsVisibleAgencies($u);
    $allowedAgencyIds = array_values(array_filter(array_map(
      static fn(array $agency): int => (int)($agency['id'] ?? 0),
      $agencies
    )));

    $selectedAgencyId = null;
    if (($u['role'] ?? '') === 'agency') {
      $selectedAgencyId = (int)($u['agency_id'] ?? 0);
    } else {
      $requestedAgencyId = (int)($_GET['agency_id'] ?? 0);
      if ($requestedAgencyId > 0) {
        if (!in_array($requestedAgencyId, $allowedAgencyIds, true) || !$this->canAccessAgency($u, $requestedAgencyId)) {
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

    if (($u['role'] ?? '') === 'agency' && $selectedAgencyId) {
      $selectedAgencyName = $selectedAgencyName !== 'All visible agencies'
        ? $selectedAgencyName
        : 'Your agency';
    }

    $summary = $this->analyticsSummary($u, $selectedAgencyId, $selectedYear);
    $monthlyTotals = $this->analyticsMonthlyTotals($u, $selectedAgencyId, $selectedYear);
    $payrollBreakdown = $this->analyticsPayrollBreakdown($u, $selectedAgencyId, $selectedYear);
    $statusBreakdown = $this->analyticsStatusBreakdown($u, $selectedAgencyId, $selectedYear);
    $topEmployees = $this->analyticsTopEmployees($u, $selectedAgencyId, $selectedYear);
    $agencyTotals = $this->analyticsAgencyTotals($u, $selectedAgencyId, $selectedYear);
    $positionTotals = $this->analyticsPositionTotals($u, $selectedAgencyId, $selectedYear);

    $availableYears = [];
    for ($year = $currentYear; $year >= ($currentYear - 4); $year--) {
      $availableYears[] = $year;
    }
    $analyticsFilterCount =
      (((($u['role'] ?? '') !== 'agency') && $selectedAgencyId !== null) ? 1 : 0) +
      ($selectedYear !== $currentYear ? 1 : 0);

    $this->view('payroll/analytics', [
      'title' => 'Analytics & Reports',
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
    ]);
  }

  public function rates(): void {
    Auth::requireRole('admin','finance');

    $selectedId = (int)($_GET['id'] ?? 0);

    $profilesRaw = DB::pdo()->query("
      SELECT *
      FROM payroll_multiplier_profiles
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

    $rateSettings = null;
    if ($selectedId > 0) {
      $st = DB::pdo()->prepare("
        SELECT *
        FROM payroll_multiplier_profiles
        WHERE id = ?
        LIMIT 1
      ");
      $st->execute([$selectedId]);
      $row = $st->fetch();
      $rateSettings = is_array($row) ? $row : null;
    }

    $this->view('rate/index', [
      'title' => 'Payroll Rates',
      'rateProfiles' => $rateProfiles,
      'rateSettings' => $rateSettings,
    ]);
  }

  public function saveRates(): void {
    Auth::requireRole('admin','finance');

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

    $pdo = DB::pdo();

    if ($id > 0) {
      $duplicateCheck = $pdo->prepare("
        SELECT id
        FROM payroll_multiplier_profiles
        WHERE name = ?
          AND id <> ?
        LIMIT 1
      ");
      $duplicateCheck->execute([$name, $id]);
    } else {
      $duplicateCheck = $pdo->prepare("
        SELECT id
        FROM payroll_multiplier_profiles
        WHERE name = ?
        LIMIT 1
      ");
      $duplicateCheck->execute([$name]);
    }

    if ($duplicateCheck->fetch()) {
      flash_set('error', 'Multiplier profile already exists.');
      $this->redirect('/rates');
      return;
    }

    if ($id > 0) {
      $stmt = $pdo->prepare("
        UPDATE payroll_multiplier_profiles SET
          name = ?,
          description = ?,
          regular = ?,
          regular_ot = ?,
          holiday = ?,
          holiday_ot = ?,
          special_holiday = ?,
          special_holiday_ot = ?,
          sunday = ?,
          sunday_ot = ?,
          ot_night_diff = ?,
          updated_by = ?,
          updated_at = NOW()
        WHERE id = ?
      ");
      $stmt->execute([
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
        (int)Auth::id(),
        $id,
      ]);
    } else {
      $stmt = $pdo->prepare("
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
      $stmt->execute([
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
        (int)Auth::id(),
        (int)Auth::id(),
      ]);
    }

    AuditLog::log(
      (int)Auth::id(),
      'Payroll Multiplier Profile Saved',
      "Name: {$name}\nDescription: {$description}\nRegular: {$values['regular']}\nRegular OT: {$values['regular_ot']}\nHoliday: {$values['holiday']}\nHoliday OT: {$values['holiday_ot']}\nSpecial Holiday: {$values['special_holiday']}\nSpecial Holiday OT: {$values['special_holiday_ot']}\nSunday: {$values['sunday']}\nSunday OT: {$values['sunday_ot']}\nNight Diff: {$values['ot_night_diff']}"
    );

    flash_set('success', 'Multiplier profile saved successfully.');
    $this->redirect('/rates');
  }

  public function deleteRate(): void {
    Auth::requireRole('admin','finance');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Multiplier profile was not found.');
      $this->redirect('/rates');
      return;
    }

    $pdo = DB::pdo();

    $profileStmt = $pdo->prepare("
      SELECT id, name, description
      FROM payroll_multiplier_profiles
      WHERE id = ?
      LIMIT 1
    ");
    $profileStmt->execute([$id]);
    $profile = $profileStmt->fetch();

    if (!is_array($profile)) {
      flash_set('error', 'Multiplier profile was not found.');
      $this->redirect('/rates');
      return;
    }

    $usageStmt = $pdo->prepare("
      SELECT COUNT(*) AS total
      FROM payroll_positions
      WHERE multiplier_profile_id = ?
    ");
    $usageStmt->execute([$id]);
    $usageTotal = (int)($usageStmt->fetch()['total'] ?? 0);

    if ($usageTotal > 0) {
      flash_set('error', 'Cannot delete this multiplier profile because it is assigned to existing positions / designations.');
      $this->redirect('/rates');
      return;
    }

    $deleteStmt = $pdo->prepare("
      DELETE FROM payroll_multiplier_profiles
      WHERE id = ?
      LIMIT 1
    ");
    $deleteStmt->execute([$id]);

    AuditLog::log(
      (int)Auth::id(),
      'Payroll Multiplier Profile Deleted',
      "Name: " . (string)($profile['name'] ?? '-') . "\nDescription: " . (string)($profile['description'] ?? '') . "\nMultiplier Profile ID: {$id}"
    );

    flash_set('success', 'Multiplier profile deleted successfully.');
    $this->redirect('/rates');
  }

  public function create(): void {
    Auth::requireRole('admin','agency');
    $this->redirect('/payroll');
  }

  public function store(): void {
    Auth::requireRole('admin','agency');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $from = trim((string)($_POST['cutoff_start'] ?? ''));
    $to   = trim((string)($_POST['cutoff_end'] ?? ''));

    if ($agencyId <= 0 || $from === '' || $to === '') {
      flash_set('error','Please fill required fields.');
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

    $existingRun = PayrollRun::findByAgencyAndCutoff($agencyId, $from, $to);
    if ($existingRun) {
      flash_set('error','A payroll voucher for this agency and cutoff already exists.');
      $this->redirect('/payroll/show?id=' . (int)$existingRun['id']);
      return;
    }

    $attendanceApproval = $this->findAttendanceApproval($agencyId, $from, $to);
    $attendanceStage = $this->attendanceWorkflowStage($attendanceApproval);

    if ($attendanceStage !== 'bu_head_approved') {
      $label = $this->attendanceWorkflowLabel($attendanceApproval);
      flash_set(
        'error',
        'Payroll cannot be created yet. Attendance for this agency and cutoff must be approved by BU Head first. Current attendance stage: ' . $label . '.'
      );
      $this->redirect('/attendance?from='.urlencode($from).'&to='.urlencode($to).'&agency_id='.urlencode((string)$agencyId));
      return;
    }

    $attendanceSummary = $this->summaryAttendanceForAgencyRange($agencyId, $from, $to);
    $rowsCount = (int)($attendanceSummary['rows_count'] ?? 0);
    $employeesCount = (int)($attendanceSummary['employees_count'] ?? 0);

    if ($rowsCount <= 0 || $employeesCount <= 0) {
      flash_set(
        'error',
        'Payroll cannot be created because the approved attendance for this cutoff has no generated timesheet rows yet.'
      );
      $this->redirect('/attendance?from='.urlencode($from).'&to='.urlencode($to).'&agency_id='.urlencode((string)$agencyId));
      return;
    }

    try {
      $items = PayrollCalculator::computeForAgency($agencyId, $from, $to);
      $items = $this->applyApprovedOvertime($items, $from, $to, $agencyId);
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/position');
      return;
    }

    if (empty($items)) {
      flash_set(
        'error',
        'Payroll voucher was not created because no payroll items were generated for the selected cutoff.'
      );
      $this->redirect('/payroll');
      return;
    }

    $runId = PayrollRun::create([
      'agency_id'     => $agencyId,
      'cutoff_start'  => $from,
      'cutoff_end'    => $to,
      'created_by'    => (int)Auth::id(),
    ]);

    PayrollItem::deleteByRun($runId);
    PayrollItem::insertMany($runId, $items);
    PayrollApproval::ensureForRun($runId);

    $itemSummary = $this->summarizePayrollItems($items);

    AuditLog::log((int)Auth::id(), 'Payroll Run Created',
      "Run ID: {$runId}\nAgency ID: {$agencyId}\nCutoff: {$from} to {$to}\nAttendance Status: bu_head_approved\nAttendance Rows: {$rowsCount}\nAttendance Employees: {$employeesCount}\nPayroll Employees: {$itemSummary['employees']}\nSubtotal: {$itemSummary['subtotal_pay']}\nAdmin Fee: {$itemSummary['admin_fee']}\nTotal Amount: {$itemSummary['total_amount']}\nGross Pay: {$itemSummary['gross_pay']}"
    );

    flash_set(
      'success',
      'Payroll voucher created in draft status from operator-approved attendance. Employees: '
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
    Auth::requireRole('admin','operator','agency','finance','bu_head','treasury');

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
    Auth::requireRole('agency','admin');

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

    flash_set('success','Payroll voucher submitted by Agency to Operator for approval.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function operatorApprove(): void {
    Auth::requireRole('operator','admin');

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

    if (($run['status'] ?? '') !== 'agency_submitted' || !PayrollApproval::canOperatorApprove($approval)) {
      flash_set('error','Operator can approve only submitted payroll vouchers.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!$approval || empty($approval['submitted_at'])) {
      flash_set('error','Operator cannot approve yet. Agency must submit the payroll first.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!empty($approval['operator_approved_at'])) {
      flash_set('error','This payroll run was already approved by Operator.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollApproval::markOperatorApproved($id, (int)Auth::id(), date('Y-m-d H:i:s'));
    PayrollRun::setStatus($id, 'operator_approved');

    AuditLog::log((int)Auth::id(), 'Payroll Approved by Operator',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])
    );

    flash_set('success','Operator approved the payroll voucher and forwarded it to Finance.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function financeApprove(): void {
    Auth::requireRole('finance','admin');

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

    if (($run['status'] ?? '') !== 'operator_approved' || !PayrollApproval::canFinanceApprove($approval)) {
      flash_set('error','Finance can approve only after Operator approval.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!$approval || empty($approval['operator_approved_at'])) {
      flash_set('error','Finance cannot approve yet. Operator must approve the payroll first.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!empty($approval['finance_ack_at'])) {
      flash_set('error','This payroll run was already approved by Finance.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollApproval::markFinanceAck($id, (int)Auth::id(), date('Y-m-d H:i:s'));
    PayrollRun::setStatus($id, 'finance_approved');

    AuditLog::log((int)Auth::id(), 'Payroll Approved by Finance',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])
    );

    flash_set('success','Finance approved the payroll voucher and forwarded it to BU Head.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function buHeadApprove(): void {
    Auth::requireRole('bu_head','admin');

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
      flash_set('error','BU Head can approve only after Finance approval.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!$approval || empty($approval['finance_ack_at'])) {
      flash_set('error','BU Head cannot approve yet. Finance must approve the payroll first.');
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

    flash_set('success','BU Head approved the payroll voucher and forwarded it to Treasury.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function treasuryRelease(): void {
    Auth::requireRole('treasury','admin');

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
      flash_set('error','This payroll run was already released by Treasury.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (($run['status'] ?? '') !== 'bu_head_approved' || !PayrollApproval::canTreasuryRelease($approval)) {
      flash_set('error','Treasury can release payment only after BU Head approval.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!$approval || empty($approval['bu_head_received_at'])) {
      flash_set('error','Cannot release yet. BU Head must approve the payroll first.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!empty($approval['finalized_at'])) {
      flash_set('error','This payroll run was already released by Treasury.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollRun::setStatus($id, 'treasury_released');
    PayrollApproval::markFinalized($id, (int)Auth::id(), date('Y-m-d H:i:s'));

    AuditLog::log((int)Auth::id(), 'Payroll Released by Treasury',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])."\nCutoff: ".$run['cutoff_start']." to ".$run['cutoff_end']
    );

    flash_set('success','Payroll released by Treasury and ready for payment.');
    $this->redirect('/payroll/show?id='.$id);
  }

  private function applyApprovedOvertime(array $items, string $from, string $to, int $agencyId): array {
    foreach ($items as &$it) {
      $approved = (int)OvertimeRequest::approvedMinutesForEmployeeRange((int)($it['employee_id'] ?? 0), $from, $to);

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

      if ($oldTotalOtMinutes <= 0) {
        $it['regular_ot_minutes'] = 0;
        $it['regular_holiday_ot_minutes'] = 0;
        $it['special_holiday_ot_minutes'] = 0;
        $it['sunday_ot_minutes'] = 0;
        $it['ot_minutes'] = 0;

        $it['regular_ot_pay'] = 0.00;
        $it['regular_holiday_ot_pay'] = 0.00;
        $it['special_holiday_ot_pay'] = 0.00;
        $it['sunday_ot_pay'] = 0.00;
      } else {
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
        $it['ot_minutes'] = array_sum($newMinutes);

        $it['regular_ot_pay'] = $this->recomputePayFromMinuteRatio((float)($it['regular_ot_pay'] ?? 0), $oldRegularOtMinutes, $newMinutes['regular_ot']);
        $it['regular_holiday_ot_pay'] = $this->recomputePayFromMinuteRatio((float)($it['regular_holiday_ot_pay'] ?? 0), $oldRegularHolidayOtMinutes, $newMinutes['regular_holiday_ot']);
        $it['special_holiday_ot_pay'] = $this->recomputePayFromMinuteRatio((float)($it['special_holiday_ot_pay'] ?? 0), $oldSpecialHolidayOtMinutes, $newMinutes['special_holiday_ot']);
        $it['sunday_ot_pay'] = $this->recomputePayFromMinuteRatio((float)($it['sunday_ot_pay'] ?? 0), $oldSundayOtMinutes, $newMinutes['sunday_ot']);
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
      $agencyRate = max(0.0, (float)($it['agency_rate'] ?? 0));
      $vatRate = $this->normalizeTaxRate($it['vat_rate'] ?? 0);
      $withholdingRate = $this->normalizeTaxRate($it['withholding_rate'] ?? 0);

      $it['admin_fee'] = round((float)($it['subtotal_pay'] ?? 0) * $agencyRate, 2);
      $it['vat_amount'] = round((float)($it['admin_fee'] ?? 0) * $vatRate, 2);
      $it['withholding_tax'] = round((float)($it['admin_fee'] ?? 0) * $withholdingRate, 2);
      $it['total_amount'] = round(
        (float)($it['subtotal_pay'] ?? 0)
        + (float)($it['admin_fee'] ?? 0)
        + (float)($it['vat_amount'] ?? 0)
        - (float)($it['withholding_tax'] ?? 0),
        2
      );
      $it['gross_pay'] = round((float)$it['total_amount'] + $adjustments, 2);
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
    Auth::requireRole('admin','operator','agency','finance','bu_head','treasury');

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

    $items = $this->hydratePayrollItemsWithTaxes(PayrollItem::byRun($id));

    AuditLog::log((int)Auth::id(), 'Payroll Export CSV',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])
    );

    $header = [
      'Employee No','Name','Position','Days Present','Hours Worked','Late(min)','UT(min)',
      'OT(min)','ND(min)','Regular Pay','OT Pay','Holiday','OT Holiday','Special Holiday',
      'OT Special Holiday','Sunday','OT Sunday','OT ND','Subtotal','Agency Fee','VAT','Withholding Tax','Total Amount',
      'Adjustments','Gross Pay'
    ];

    $rows = [];
    foreach ($items as $it) {
      $rows[] = [
        $it['employee_no'],
        $it['last_name'].', '.$it['first_name'],
        $it['position'],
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
      ];
    }

    $csv = ExportService::csv($header, $rows);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="payroll_voucher_run_'.$id.'.csv"');
    echo $csv;
    exit;
  }

  public function payslip(): void {
    Auth::requireRole('admin','finance');

    $runId = (int)($_GET['id'] ?? 0);
    $empId = (int)($_GET['emp'] ?? 0);

    if ($runId <= 0 || $empId <= 0) {
      flash_set('error', 'Invalid payslip request.');
      $this->redirect('/payroll');
      return;
    }

    $run = PayrollRun::find($runId);
    if (!$run) {
      flash_set('error', 'Payroll run not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo 'Forbidden';
      exit;
    }

    $item = PayrollItem::findByRunAndEmployee($runId, $empId);
    if (!$item) {
      flash_set('error', 'Payslip not found for this employee.');
      $this->redirect('/payroll/show?id=' . $runId);
      return;
    }

    $hydratedItems = $this->hydratePayrollItemsWithTaxes([$item]);
    $item = $hydratedItems[0] ?? $item;

    AuditLog::log((int)Auth::id(), 'Payslip Viewed',
      "Run ID: {$runId}\nEmployee ID: {$empId}\nAgency ID: " . ((int)$run['agency_id'])
    );

    $this->view('payroll/payslip', [
      'run' => $run,
      'item' => $item,
    ]);
  }

  private function voucherViewData(int $id): ?array {
    Auth::requireRole('admin','operator','agency','finance','bu_head','treasury');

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

    $items = $this->hydratePayrollItemsWithTaxes(PayrollItem::byRun($id));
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

    return [
      'run' => $run,
      'items' => $items,
      'approval' => $approval,
      'summary' => $summary,
      'workflowTimeline' => PayrollApproval::timeline($approval),
      'nextActionLabel' => PayrollApproval::nextActionLabel($approval),
    ];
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

  private function hydratePayrollItemsWithTaxes(array $items): array {
    $taxSetting = TaxSetting::current();
    $vatRate = $this->normalizeTaxRate($taxSetting['vat_rate'] ?? 0);
    $withholdingRate = $this->normalizeTaxRate($taxSetting['withholding_rate'] ?? 0);

    foreach ($items as &$item) {
      if (!is_array($item)) {
        continue;
      }

      $adminFee = round((float)($item['admin_fee'] ?? 0), 2);
      $vatAmount = round($adminFee * $vatRate, 2);
      $withholdingTax = round($adminFee * $withholdingRate, 2);
      $totalAmount = round(
        (float)($item['subtotal_pay'] ?? 0)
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

    if (in_array($role, ['operator', 'finance', 'bu_head', 'treasury'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      $runBuildingId = (int)($run['building_id'] ?? 0);
      return $runBuildingId > 0 && in_array($runBuildingId, $buildingIds, true);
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

    if (!in_array($role, ['operator', 'finance', 'bu_head', 'treasury'], true)) {
      return false;
    }

    $agency = Agency::find($agencyId);
    if (!$agency) {
      return false;
    }

    $buildingIds = $this->userBuildingIds($user);
    $agencyBuildingId = (int)($agency['building_id'] ?? 0);

    return $agencyBuildingId > 0 && in_array($agencyBuildingId, $buildingIds, true);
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

  private function findAttendanceApproval(int $agencyId, string $from, string $to): ?array {
    $st = DB::pdo()->prepare("SELECT * FROM attendance_approvals WHERE agency_id = ? AND period_start = ? AND period_end = ? LIMIT 1");
    $st->execute([$agencyId, $from, $to]);
    $row = $st->fetch();
    return $row ?: null;
  }

  private function summaryAttendanceForAgencyRange(int $agencyId, string $from, string $to): array {
    $st = DB::pdo()->prepare("
      SELECT
        COUNT(*) AS rows_count,
        COUNT(DISTINCT t.employee_id) AS employees_count,
        COALESCE(SUM(COALESCE(t.minutes_worked, 0)), 0) AS total_minutes_worked,
        COALESCE(SUM(COALESCE(t.minutes_late, 0)), 0) AS total_minutes_late,
        COALESCE(SUM(COALESCE(t.minutes_ut, 0)), 0) AS total_minutes_ut,
        COALESCE(SUM(COALESCE(t.minutes_ot, 0)), 0) AS total_minutes_ot,
        COALESCE(SUM(COALESCE(t.minutes_nd, 0)), 0) AS total_minutes_nd
      FROM timesheets t
      INNER JOIN employees e ON e.id = t.employee_id
      WHERE e.agency_id = ?
        AND t.work_date BETWEEN ? AND ?
    ");
    $st->execute([$agencyId, $from, $to]);
    $row = $st->fetch();

    return is_array($row) ? $row : [
      'rows_count' => 0,
      'employees_count' => 0,
      'total_minutes_worked' => 0,
      'total_minutes_late' => 0,
      'total_minutes_ut' => 0,
      'total_minutes_ot' => 0,
      'total_minutes_nd' => 0,
    ];
  }

  private function attendanceWorkflowStage(?array $approval): string {
    if (!$approval) {
      return 'draft';
    }
    if (!empty($approval['bu_head_approved_at'])) {
      return 'bu_head_approved';
    }
    if (!empty($approval['submitted_at'])) {
      return 'agency_submitted';
    }
    return 'draft';
  }

  private function attendanceWorkflowLabel(?array $approval): string {
    return match ($this->attendanceWorkflowStage($approval)) {
      'agency_submitted' => 'Submitted by Agency',
      'bu_head_approved' => 'Approved by BU Head / Ready for Payroll',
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

    if (in_array($role, ['operator', 'finance', 'bu_head', 'treasury'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        return [];
      }

      return array_values(array_filter(Agency::all(), static function (array $agency) use ($buildingIds): bool {
        $buildingId = (int)($agency['building_id'] ?? 0);
        return $buildingId > 0 && in_array($buildingId, $buildingIds, true);
      }));
    }

    return [];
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
    } elseif (in_array($role, ['operator', 'finance', 'bu_head', 'treasury'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        $where[] = '1 = 0';
      } else {
        $placeholders = implode(',', array_fill(0, count($buildingIds), '?'));
        $where[] = "a.building_id IN ($placeholders)";
        $params = array_merge($params, $buildingIds);
      }
    }

    return [
      'where' => implode(' AND ', $where),
      'params' => $params,
    ];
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
}
