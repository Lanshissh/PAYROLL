<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\Agency;
use App\Models\Employee;
use App\Models\EmployeeBiometric;
use App\Models\User;
use App\Models\AuditLog;
use App\Models\ManpowerScheduleProposal;
use App\Models\ManpowerPostingRequest;
use App\Services\TimesheetService;

final class EmployeesController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator','agency','finance','bu_head');

    $u = Auth::user();
    $role = (string)($u['role'] ?? '');
    $agencyId = null;

    if ($role === 'agency') {
      $agencyId = (int)($u['agency_id'] ?? 0);
    }

    if ($role === 'finance' || $role === 'bu_head') {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        $agencyId = null;
      } elseif (!$this->canViewAgencyScoped($u, $agencyId)) {
        http_response_code(403);
        echo "Forbidden";
        exit;
      }
    }

    $agencies = $this->agenciesForUser($u);

    $employees = [];
    if ($role === 'agency') {
      $employees = Employee::all($agencyId);
    } elseif (in_array($role, ['finance', 'bu_head'], true)) {
      $employees = $agencyId ? Employee::all($agencyId) : [];
    } else {
      $employees = Employee::all($agencyId);
    }

    $canSeeProposalLists = in_array($role, ['admin','operator','agency','bu_head'], true);
    $postingRequests = array_values(array_filter(
      ManpowerPostingRequest::all(),
      fn(array $request): bool => $this->canAccessPostingRequest($u, $request)
    ));

    $this->view('employees/index', [
      'employees' => $employees,
      'agencies'  => $agencies,
      'lockedAgencyId' => $agencyId,
      'postingRequests' => $postingRequests,
      'scheduleProposals' => $canSeeProposalLists
        ? ManpowerScheduleProposal::all($agencyId)
        : [],
      'pendingScheduleProposals' => $canSeeProposalLists
        ? ManpowerScheduleProposal::pending($agencyId)
        : [],
      'positionProfiles' => $this->payrollPositionProfiles(),
    ]);
  }

  /**
   * Month calendar for agency schedules.
   *
   * Note:
   * Current employees table does not contain shift_start / shift_end / rest_days.
   * This method now defaults to treating active employees as scheduled to work
   * unless schedule data is provided from another source/table.
   */
  public function scheduleCalendar(): void {
    Auth::requireRole('admin','operator','agency','finance','bu_head');

    $u = Auth::user();
    $role = (string)($u['role'] ?? '');
    $agencyId = null;

    if ($role === 'agency') {
      $agencyId = (int)($u['agency_id'] ?? 0);
    }

    if ($role === 'finance' || $role === 'bu_head') {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        $agencyId = null;
      } elseif (!$this->canViewAgencyScoped($u, $agencyId)) {
        http_response_code(403);
        echo "Forbidden";
        exit;
      }
    }

    $agencies = $this->agenciesForUser($u);

    $employees = [];
    if ($role === 'agency') {
      $employees = Employee::all($agencyId);
    } elseif (in_array($role, ['finance', 'bu_head'], true)) {
      $employees = $agencyId ? Employee::all($agencyId) : [];
    } else {
      $employees = Employee::all($agencyId);
    }

    $activeEmployees = array_values(array_filter($employees, static function (array $e): bool {
      return strtolower((string)($e['status'] ?? '')) === 'active';
    }));

    $year = (int)($_GET['year'] ?? date('Y'));
    $month = (int)($_GET['month'] ?? date('n'));
    if ($year < 1970 || $year > 2100) {
      $year = (int)date('Y');
    }
    if ($month < 1 || $month > 12) {
      $month = (int)date('n');
    }

    $employeeId = (int)($_GET['employee_id'] ?? 0);
    $selectedEmployee = null;
    if ($employeeId > 0) {
      $selectedEmployee = Employee::find($employeeId);
      if (!$selectedEmployee || !$this->canAccessEmployeeRecord($u, $selectedEmployee)) {
        http_response_code(403);
        echo "Forbidden";
        exit;
      }
    }

    $first = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
    $daysInMonth = (int)$first->format('t');
    $startDow = (int)$first->format('w');

    $cells = [];
    for ($i = 0; $i < $startDow; $i++) {
      $cells[] = ['kind' => 'pad'];
    }

    for ($d = 1; $d <= $daysInMonth; $d++) {
      $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
      $isToday = ($dateStr === date('Y-m-d'));

      if ($selectedEmployee) {
        $cells[] = [
          'kind' => 'day',
          'day' => $d,
          'date' => $dateStr,
          'isToday' => $isToday,
          'isRest' => false,
          'workCount' => null,
        ];
      } else {
        $workCount = count($activeEmployees);
        $cells[] = [
          'kind' => 'day',
          'day' => $d,
          'date' => $dateStr,
          'isToday' => $isToday,
          'isRest' => false,
          'workCount' => $workCount,
        ];
      }
    }

    while (count($cells) % 7 !== 0) {
      $cells[] = ['kind' => 'pad'];
    }

    $weeks = array_chunk($cells, 7);

    $prev = $first->modify('-1 month');
    $next = $first->modify('+1 month');

    $this->view('employees/schedule_calendar', [
      'title' => 'Schedule calendar',
      'agencies' => $agencies,
      'lockedAgencyId' => $agencyId,
      'employees' => $employees,
      'activeEmployees' => $activeEmployees,
      'selectedEmployee' => $selectedEmployee,
      'year' => $year,
      'month' => $month,
      'weeks' => $weeks,
      'prevYear' => (int)$prev->format('Y'),
      'prevMonth' => (int)$prev->format('n'),
      'nextYear' => (int)$next->format('Y'),
      'nextMonth' => (int)$next->format('n'),
    ]);
  }

  public function create(): void {
    Auth::requireRole('admin','agency');
    $this->redirect('/employees');
  }

  /**
   * CREATE EMPLOYEE + AUTO CREATE USER ACCOUNT
   * Username: employee_no
   * Password: lowercase(full name no spaces) + employee_no(no dash)
   *
   * Biometrics UID policy:
   * - If ACTIVE employee in same agency already uses UID => block
   * - If only INACTIVE employee has it => free old UID and allow reuse
   */
  public function store(): void {
    Auth::requireRole('admin','agency');
    $u = Auth::user();

    if (($u['role'] ?? '') === 'agency') {
      $this->storePostingRequest($u);
      return;
    }

    $agencyId = $this->resolveAgencyIdForWrite($u, (int)($_POST['agency_id'] ?? 0));
    if ($agencyId <= 0) {
      flash_set('error', 'Agency required.');
      $this->redirect('/employees');
      return;
    }

    if (!$this->canManageAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $first = $this->cleanText($_POST['first_name'] ?? '');
    $last = $this->cleanText($_POST['last_name'] ?? '');
    $position = $this->cleanText($_POST['position'] ?? '');

    if ($first === '' || $last === '' || $position === '') {
      flash_set('error', 'First name, last name, and position/designation are required.');
      $this->redirect('/employees');
      return;
    }

    $status = $this->normalizeStatus($_POST['status'] ?? 'active');
    $dailyRate = max(0, (float)($_POST['daily_rate'] ?? 0));
    $hourlyRate = max(0, (float)($_POST['hourly_rate'] ?? 0));

    $bioUidRaw = trim((string)($_POST['biometrics_uid'] ?? ''));
    $bioUid = ($bioUidRaw === '') ? null : $bioUidRaw;

    if ($bioUid !== null && $this->findBiometricConflictForAgency($agencyId, $bioUid)) {
      flash_set('error', 'Biometrics UID is already used by an active employee in this building.');
      $this->redirect('/employees');
      return;
    }

    if ($bioUid !== null) {
      $st = DB::pdo()->prepare("SELECT id, status FROM employees WHERE agency_id=? AND biometrics_uid=? LIMIT 1");
      $st->execute([$agencyId, $bioUid]);
      $row = $st->fetch();

      if ($row) {
        $rowStatus = (string)($row['status'] ?? '');
        if ($rowStatus === 'active') {
          flash_set('error', 'Biometrics UID is already used by an ACTIVE employee in this agency.');
          $this->redirect('/employees');
          return;
        }

        $st2 = DB::pdo()->prepare("UPDATE employees SET biometrics_uid=NULL WHERE id=?");
        $st2->execute([(int)$row['id']]);
        EmployeeBiometric::deleteByEmployee((int)$row['id']);
      }
    }

    $employeeNo = Employee::nextEmployeeNo($agencyId);

    $newEmpId = Employee::create([
      'agency_id' => $agencyId,
      'employee_no' => $employeeNo,
      'first_name' => $first,
      'last_name' => $last,
      'position' => $position,
      'daily_rate' => $dailyRate,
      'hourly_rate' => $hourlyRate,
      'biometrics_uid' => $bioUid,
      'status' => $status,
    ]);
    EmployeeBiometric::syncEmployeeHomeDeviceMappings($newEmpId);

    $existingPortal = User::findByEmployeeId($newEmpId);
    $autoCreated = false;
    $autoUsername = $employeeNo;
    $autoPasswordPlain = '';

    if (!$existingPortal) {
      if (User::findByUsername($autoUsername)) {
        $autoUsername = $employeeNo . '-' . $newEmpId;
      }

      $fullName = trim($first . ' ' . $last);
      $cleanName = strtolower((string)preg_replace('/\s+/', '', $fullName));
      $cleanEmpNo = str_replace('-', '', $employeeNo);
      $autoPasswordPlain = $cleanName . $cleanEmpNo;

      $newUserId = User::create([
        'name' => $fullName !== '' ? $fullName : $autoUsername,
        'username' => $autoUsername,
        'password_hash' => password_hash($autoPasswordPlain, PASSWORD_DEFAULT),
        'role' => 'employee',
        'agency_id' => $agencyId ?: null,
        'building_id' => null,
        'employee_id' => $newEmpId,
        'is_active' => 1,
      ]);

      $autoCreated = true;

      AuditLog::create([
        'user_id' => (int)Auth::id(),
        'action' => 'create',
        'description' =>
          "Employee Portal Account Auto-Created\n" .
          "User ID: {$newUserId}\n" .
          "Username: {$autoUsername}\n" .
          "Employee ID: {$newEmpId}\n" .
          "Employee No: {$employeeNo}\n" .
          "Agency ID: {$agencyId}",
      ]);
    }

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'create',
      'description' =>
        "Manpower Created\n" .
        "Employee ID: {$newEmpId}\n" .
        "Employee No: {$employeeNo}\n" .
        "Name: {$first} {$last}\n" .
        "Position: {$position}\n" .
        "Agency ID: {$agencyId}\n" .
        "Daily Rate: {$dailyRate}\n" .
        "Hourly Rate: {$hourlyRate}\n" .
        "Biometrics UID: " . ($bioUid ?? 'NULL'),
    ]);

    if ($autoCreated) {
      flash_set('success', "Manpower added and employee portal account created. Username: {$autoUsername} | Default Password: {$autoPasswordPlain}");
    } else {
      flash_set('success', 'Manpower added successfully. Employee portal account already existed.');
    }

    $this->redirect('/employees');
  }

  private function storePostingRequest(array $u): void {
    $agencyId = $this->resolveAgencyIdForWrite($u, (int)($_POST['agency_id'] ?? 0));
    if ($agencyId <= 0) {
      flash_set('error', 'Agency required.');
      $this->redirect('/employees');
      return;
    }

    if (!$this->canManageAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $first = $this->cleanText($_POST['first_name'] ?? '');
    $last = $this->cleanText($_POST['last_name'] ?? '');
    $position = $this->cleanText($_POST['position'] ?? '');

    if ($first === '' || $last === '' || $position === '') {
      flash_set('error', 'First name, last name, and position/designation are required.');
      $this->redirect('/employees');
      return;
    }

    $dailyRate = max(0, (float)($_POST['daily_rate'] ?? 0));
    $hourlyRate = max(0, (float)($_POST['hourly_rate'] ?? 0));
    $bioUidRaw = trim((string)($_POST['biometrics_uid'] ?? ''));
    $bioUid = $bioUidRaw === '' ? null : $bioUidRaw;

    if ($bioUid !== null && $this->findBiometricConflictForAgency($agencyId, $bioUid)) {
      flash_set('error', 'Biometrics UID is already used by an active employee in this building.');
      $this->redirect('/employees');
      return;
    }

    $requestId = ManpowerPostingRequest::create([
      'agency_id' => $agencyId,
      'first_name' => $first,
      'last_name' => $last,
      'position' => $position,
      'daily_rate' => $dailyRate,
      'hourly_rate' => $hourlyRate,
      'biometrics_uid' => $bioUid,
      'submitted_by' => (int)Auth::id(),
      'remarks' => $this->cleanNullableText($_POST['remarks'] ?? null),
    ]);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'create',
      'description' =>
        "Manpower Posting Request Created\n" .
        "Request ID: {$requestId}\n" .
        "Agency ID: {$agencyId}\n" .
        "Name: {$first} {$last}\n" .
        "Position: {$position}\n" .
        "Daily Rate: {$dailyRate}\n" .
        "Hourly Rate: {$hourlyRate}\n" .
        "Biometrics UID: " . ($bioUid ?? 'NULL'),
    ]);

    flash_set('success', 'Manpower posting submitted and is now pending Operator approval.');
    $this->redirect('/employees');
  }

  public function edit(): void {
    Auth::requireRole('admin','agency');
    $this->redirect('/employees');
  }

  /**
   * Update employee + enforce Biometrics UID policy
   */
  public function update(): void {
    Auth::requireRole('admin','agency');

    $id = (int)($_POST['id'] ?? 0);
    $emp = Employee::find($id);
    if (!$emp) {
      flash_set('error', 'Employee not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    $agencyId = $this->resolveAgencyIdForWrite($u, (int)($_POST['agency_id'] ?? 0));

    if (!$this->canManageAgency($u, (int)$emp['agency_id'])) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ($agencyId <= 0) {
      flash_set('error', 'Agency required.');
      $this->redirect('/employees');
      return;
    }

    $first = $this->cleanText($_POST['first_name'] ?? '');
    $last = $this->cleanText($_POST['last_name'] ?? '');
    $position = $this->cleanText($_POST['position'] ?? '');

    if ($first === '' || $last === '' || $position === '') {
      flash_set('error', 'First name, last name, and position/designation are required.');
      $this->redirect('/employees');
      return;
    }

    $status = $this->normalizeStatus($_POST['status'] ?? ($emp['status'] ?? 'active'));
    $dailyRate = max(0, (float)($_POST['daily_rate'] ?? $emp['daily_rate'] ?? 0));
    $hourlyRate = max(0, (float)($_POST['hourly_rate'] ?? $emp['hourly_rate'] ?? 0));

    $employeeNo = trim((string)($emp['employee_no'] ?? ''));
    if ($employeeNo === '') {
      $employeeNo = Employee::nextEmployeeNo((int)$emp['agency_id']);
    }

    $bioUidRaw = trim((string)($_POST['biometrics_uid'] ?? ''));
    $bioUid = ($bioUidRaw === '') ? null : $bioUidRaw;

    if ($bioUid !== null && $this->findBiometricConflictForAgency($agencyId, $bioUid, $id)) {
      flash_set('error', 'Biometrics UID is already used by an active employee in this building.');
      $this->redirect('/employees');
      return;
    }

    if ($bioUid !== null) {
      $st = DB::pdo()->prepare("SELECT id, status FROM employees WHERE agency_id=? AND biometrics_uid=? AND id<>? LIMIT 1");
      $st->execute([$agencyId, $bioUid, $id]);
      $row = $st->fetch();

      if ($row) {
        $rowStatus = (string)($row['status'] ?? '');
        if ($rowStatus === 'active') {
          flash_set('error', 'Biometrics UID is already used by an ACTIVE employee in this agency.');
          $this->redirect('/employees');
          return;
        }

        $st2 = DB::pdo()->prepare("UPDATE employees SET biometrics_uid=NULL WHERE id=?");
        $st2->execute([(int)$row['id']]);
        EmployeeBiometric::deleteByEmployee((int)$row['id']);
      }
    }

    $oldAgencyId = (int)($emp['agency_id'] ?? 0);
    $oldPosition = (string)($emp['position'] ?? '');
    $oldStatus = (string)($emp['status'] ?? 'active');
    $oldBioUid = trim((string)($emp['biometrics_uid'] ?? ''));
    $oldDailyRate = (float)($emp['daily_rate'] ?? 0);
    $oldHourlyRate = (float)($emp['hourly_rate'] ?? 0);

    Employee::update($id, [
      'agency_id' => $agencyId,
      'employee_no' => $employeeNo,
      'first_name' => $first,
      'last_name' => $last,
      'position' => $position,
      'daily_rate' => $dailyRate,
      'hourly_rate' => $hourlyRate,
      'biometrics_uid' => $bioUid,
      'status' => $status,
    ]);
    EmployeeBiometric::syncEmployeeHomeDeviceMappings($id);

    $changes = [];

    if ($oldAgencyId !== $agencyId) {
      $changes[] = "Agency ID: {$oldAgencyId} -> {$agencyId}";
    }
    if ($oldPosition !== $position) {
      $changes[] = "Position: {$oldPosition} -> {$position}";
    }
    if ($oldStatus !== $status) {
      $changes[] = "Status: {$oldStatus} -> {$status}";
    }
    if ($oldBioUid !== (string)($bioUid ?? '')) {
      $changes[] = "Biometrics UID: " . ($oldBioUid !== '' ? $oldBioUid : 'NULL') . " -> " . ($bioUid ?? 'NULL');
    }
    if ((float)$oldDailyRate !== (float)$dailyRate) {
      $changes[] = "Daily Rate: {$oldDailyRate} -> {$dailyRate}";
    }
    if ((float)$oldHourlyRate !== (float)$hourlyRate) {
      $changes[] = "Hourly Rate: {$oldHourlyRate} -> {$hourlyRate}";
    }

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Updated\n" .
        "Employee ID: {$id}\n" .
        "Employee No: {$employeeNo}\n" .
        "Name: {$first} {$last}\n" .
        "Agency ID: {$agencyId}\n" .
        (!empty($changes) ? implode("\n", $changes) : "No material field changes captured"),
    ]);

    flash_set('success', 'Manpower updated successfully.');
    $this->redirect('/employees');
  }

  /**
   * Finance/Admin dedicated manpower rate entry update.
   * Only updates daily_rate and hourly_rate.
   */
  public function updateRates(): void {
    Auth::requireRole('admin','finance');

    $id = (int)($_POST['id'] ?? 0);
    $emp = Employee::find($id);
    if (!$emp) {
      flash_set('error', 'Employee not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    $agencyId = (int)($emp['agency_id'] ?? 0);

    if (!$this->canManageAgencyRates($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $dailyRate = max(0, (float)($_POST['daily_rate'] ?? $emp['daily_rate'] ?? 0));
    $hourlyRate = max(0, (float)($_POST['hourly_rate'] ?? $emp['hourly_rate'] ?? 0));

    $first = (string)($emp['first_name'] ?? '');
    $last = (string)($emp['last_name'] ?? '');
    $employeeNo = (string)($emp['employee_no'] ?? '');

    $oldDailyRate = (float)($emp['daily_rate'] ?? 0);
    $oldHourlyRate = (float)($emp['hourly_rate'] ?? 0);

    Employee::update($id, [
      'agency_id' => $agencyId,
      'employee_no' => $employeeNo,
      'first_name' => $first,
      'last_name' => $last,
      'position' => (string)($emp['position'] ?? ''),
      'daily_rate' => $dailyRate,
      'hourly_rate' => $hourlyRate,
      'biometrics_uid' => $emp['biometrics_uid'] ?? null,
      'status' => (string)($emp['status'] ?? 'active'),
    ]);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Rate Updated\n" .
        "Employee ID: {$id}\n" .
        "Employee No: {$employeeNo}\n" .
        "Name: {$first} {$last}\n" .
        "Agency ID: {$agencyId}\n" .
        "Daily Rate: {$oldDailyRate} -> {$dailyRate}\n" .
        "Hourly Rate: {$oldHourlyRate} -> {$hourlyRate}",
    ]);

    flash_set('success', 'Manpower rates updated successfully.');
    $this->redirect('/employees');
  }

  /**
   * Create a manpower/schedule proposal instead of directly applying live changes.
   *
   * Current employee table does not contain shift_start / shift_end / rest_days,
   * so proposal current values are left null/blank unless sourced elsewhere.
   */
  public function storeScheduleProposal(): void {
    Auth::requireRole('admin','agency');

    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $employee = Employee::find($employeeId);

    if (!$employee) {
      flash_set('error', 'Employee not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    $agencyId = (int)($employee['agency_id'] ?? 0);

    if (!$this->canManageAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $proposalId = ManpowerScheduleProposal::create([
      'employee_id' => $employeeId,
      'agency_id' => $agencyId,
      'current_position' => $employee['position'] ?? null,
      'proposed_position' => $this->cleanText($_POST['proposed_position'] ?? ($employee['position'] ?? '')),
      'current_shift_start' => null,
      'proposed_shift_start' => $this->normalizeTimeOrNull($_POST['proposed_shift_start'] ?? null),
      'current_shift_end' => null,
      'proposed_shift_end' => $this->normalizeTimeOrNull($_POST['proposed_shift_end'] ?? null),
      'current_rest_days' => '',
      'proposed_rest_days' => $this->normalizeRestDays($_POST['proposed_rest_days'] ?? '0'),
      'effective_date' => $this->normalizeDateOrNull($_POST['effective_date'] ?? null),
      'reason' => $this->cleanNullableText($_POST['reason'] ?? null),
      'status' => 'draft',
      'requested_by' => (int)Auth::id(),
      'requested_at' => date('Y-m-d H:i:s'),
      'remarks' => null,
    ]);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'create',
      'description' =>
        "Manpower Schedule Proposal Created\n" .
        "Proposal ID: {$proposalId}\n" .
        "Employee ID: {$employeeId}\n" .
        "Employee No: " . ($employee['employee_no'] ?? '') . "\n" .
        "Agency ID: {$agencyId}",
    ]);

    flash_set('success', 'Manpower schedule proposal created in draft status.');
    $this->redirect('/employees');
  }

  public function submitScheduleProposal(): void {
    Auth::requireRole('admin','agency');

    $id = (int)($_POST['id'] ?? 0);
    $proposal = ManpowerScheduleProposal::find($id);

    if (!$proposal) {
      flash_set('error', 'Proposal not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    $agencyId = (int)($proposal['agency_id'] ?? 0);

    if (!$this->canManageAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $status = (string)($proposal['status'] ?? 'draft');
    if (!in_array($status, ['draft', 'rejected'], true)) {
      flash_set('error', 'Only draft or rejected proposals can be submitted.');
      $this->redirect('/employees');
      return;
    }

    ManpowerScheduleProposal::submit($id, (int)Auth::id());

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Schedule Proposal Submitted\n" .
        "Proposal ID: {$id}\n" .
        "Employee ID: " . (int)($proposal['employee_id'] ?? 0) . "\n" .
        "Agency ID: {$agencyId}",
    ]);

    flash_set('success', 'Manpower schedule proposal submitted for review.');
    $this->redirect('/employees');
  }

  public function approveScheduleProposal(): void {
    Auth::requireRole('admin','operator','bu_head');

    $id = (int)($_POST['id'] ?? 0);
    $proposal = ManpowerScheduleProposal::find($id);

    if (!$proposal) {
      flash_set('error', 'Proposal not found.');
      $this->redirect('/employees');
      return;
    }

    if ((string)($proposal['status'] ?? '') !== 'submitted') {
      flash_set('error', 'Only submitted proposals can be approved.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    if (!$this->canViewAgencyScoped($u, (int)($proposal['agency_id'] ?? 0))) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);

    ManpowerScheduleProposal::approve($id, (int)Auth::id(), $remarks);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Schedule Proposal Approved\n" .
        "Proposal ID: {$id}\n" .
        "Employee ID: " . (int)($proposal['employee_id'] ?? 0) . "\n" .
        "Agency ID: " . (int)($proposal['agency_id'] ?? 0),
    ]);

    flash_set('success', 'Manpower schedule proposal approved and applied to employee record.');
    $this->redirect('/employees');
  }

  public function rejectScheduleProposal(): void {
    Auth::requireRole('admin','operator','bu_head');

    $id = (int)($_POST['id'] ?? 0);
    $proposal = ManpowerScheduleProposal::find($id);

    if (!$proposal) {
      flash_set('error', 'Proposal not found.');
      $this->redirect('/employees');
      return;
    }

    if ((string)($proposal['status'] ?? '') !== 'submitted') {
      flash_set('error', 'Only submitted proposals can be rejected.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    if (!$this->canViewAgencyScoped($u, (int)($proposal['agency_id'] ?? 0))) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);

    ManpowerScheduleProposal::reject($id, (int)Auth::id(), $remarks);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Schedule Proposal Rejected\n" .
        "Proposal ID: {$id}\n" .
        "Employee ID: " . (int)($proposal['employee_id'] ?? 0) . "\n" .
        "Agency ID: " . (int)($proposal['agency_id'] ?? 0) . "\n" .
        "Remarks: " . ($remarks ?? ''),
    ]);

    flash_set('success', 'Manpower schedule proposal rejected.');
    $this->redirect('/employees');
  }

  /**
   * Admin-only "delete" (deactivate)
   * - Sets employee status to inactive
   * - Clears biometrics_uid
   * - Deactivates employee portal user (if exists)
   */
  public function deactivate(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $emp = Employee::find($id);
    if (!$emp) {
      flash_set('error', 'Employee not found.');
      $this->redirect('/employees');
      return;
    }

    Employee::deactivate($id);
    EmployeeBiometric::deleteByEmployee($id);

    $stU = DB::pdo()->prepare("UPDATE users SET is_active=0 WHERE employee_id=? AND role='employee'");
    $stU->execute([$id]);

    $employeeNo = trim((string)($emp['employee_no'] ?? ''));
    $fullName = trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'deactivate',
      'description' =>
        "Manpower Deactivated\n" .
        "Employee ID: {$id}\n" .
        "Employee No: {$employeeNo}\n" .
        "Name: {$fullName}\n" .
        "Employee portal account: deactivated (if existed)\n" .
        "Biometrics UID: cleared",
    ]);

    flash_set('success', 'Employee / manpower record deactivated.');
    $this->redirect('/employees');
  }

  public function approvePostingByOperator(): void {
    Auth::requireRole('admin','operator');

    $id = (int)($_POST['id'] ?? 0);
    $request = ManpowerPostingRequest::find($id);
    if (!$request) {
      flash_set('error', 'Posting request not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessPostingRequest($u, $request)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ((string)($request['status'] ?? '') !== 'pending_operator') {
      flash_set('error', 'Only requests pending Operator approval can be approved.');
      $this->redirect('/employees');
      return;
    }

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);
    ManpowerPostingRequest::markOperatorApproved($id, (int)Auth::id(), $remarks);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Posting Approved by Operator\n" .
        "Request ID: {$id}\n" .
        "Agency ID: " . (int)($request['agency_id'] ?? 0),
    ]);

    flash_set('success', 'Manpower posting approved by Operator and forwarded to BU Head.');
    $this->redirect('/employees');
  }

  public function approvePostingByBuHead(): void {
    Auth::requireRole('admin','bu_head');

    $id = (int)($_POST['id'] ?? 0);
    $request = ManpowerPostingRequest::find($id);
    if (!$request) {
      flash_set('error', 'Posting request not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessPostingRequest($u, $request)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ((string)($request['status'] ?? '') !== 'pending_bu_head') {
      flash_set('error', 'Only requests pending BU Head approval can be approved.');
      $this->redirect('/employees');
      return;
    }

    $agencyId = (int)($request['agency_id'] ?? 0);
    $bioUid = trim((string)($request['biometrics_uid'] ?? ''));
    if ($bioUid !== '' && $this->findBiometricConflictForAgency($agencyId, $bioUid)) {
      flash_set('error', 'Biometrics UID is already used by an active employee in this building.');
      $this->redirect('/employees');
      return;
    }

    $employeeNo = Employee::nextEmployeeNo($agencyId);
    $employeeId = Employee::create([
      'agency_id' => $agencyId,
      'employee_no' => $employeeNo,
      'first_name' => (string)($request['first_name'] ?? ''),
      'last_name' => (string)($request['last_name'] ?? ''),
      'position' => (string)($request['position'] ?? ''),
      'daily_rate' => (float)($request['daily_rate'] ?? 0),
      'hourly_rate' => (float)($request['hourly_rate'] ?? 0),
      'biometrics_uid' => $bioUid !== '' ? $bioUid : null,
      'status' => 'active',
    ]);
    EmployeeBiometric::syncEmployeeHomeDeviceMappings($employeeId);

    $autoUsername = $employeeNo;
    if (User::findByUsername($autoUsername)) {
      $autoUsername = $employeeNo . '-' . $employeeId;
    }

    $fullName = trim((string)($request['first_name'] ?? '') . ' ' . (string)($request['last_name'] ?? ''));
    $cleanName = strtolower((string)preg_replace('/\s+/', '', $fullName));
    $cleanEmpNo = str_replace('-', '', $employeeNo);
    $autoPasswordPlain = $cleanName . $cleanEmpNo;

    $newUserId = User::create([
      'name' => $fullName !== '' ? $fullName : $autoUsername,
      'username' => $autoUsername,
      'password_hash' => password_hash($autoPasswordPlain, PASSWORD_DEFAULT),
      'role' => 'employee',
      'agency_id' => $agencyId ?: null,
      'building_id' => null,
      'employee_id' => $employeeId,
      'is_active' => 1,
    ]);

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);
    ManpowerPostingRequest::markBuHeadApproved($id, (int)Auth::id(), $employeeId, $remarks);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'create',
      'description' =>
        "Manpower Posting Final Approved by BU Head\n" .
        "Request ID: {$id}\n" .
        "Employee ID: {$employeeId}\n" .
        "User ID: {$newUserId}\n" .
        "Employee No: {$employeeNo}\n" .
        "Agency ID: {$agencyId}",
    ]);

    flash_set('success', "Manpower posting fully approved. Employee created. Username: {$autoUsername} | Default Password: {$autoPasswordPlain}");
    $this->redirect('/employees');
  }

  public function rejectPosting(): void {
    Auth::requireRole('admin','operator','bu_head');

    $id = (int)($_POST['id'] ?? 0);
    $request = ManpowerPostingRequest::find($id);
    if (!$request) {
      flash_set('error', 'Posting request not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessPostingRequest($u, $request)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $status = (string)($request['status'] ?? '');
    $role = (string)($u['role'] ?? '');
    if ($role === 'operator' && $status !== 'pending_operator') {
      flash_set('error', 'Operator can reject only requests pending Operator approval.');
      $this->redirect('/employees');
      return;
    }
    if ($role === 'bu_head' && $status !== 'pending_bu_head') {
      flash_set('error', 'BU Head can reject only requests pending BU Head approval.');
      $this->redirect('/employees');
      return;
    }

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);
    ManpowerPostingRequest::reject($id, (int)Auth::id(), $role === 'admin' ? ($status === 'pending_bu_head' ? 'bu_head' : 'operator') : $role, $remarks);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Posting Rejected\n" .
        "Request ID: {$id}\n" .
        "Agency ID: " . (int)($request['agency_id'] ?? 0) . "\n" .
        "Remarks: " . ($remarks ?? ''),
    ]);

    flash_set('success', 'Manpower posting request rejected.');
    $this->redirect('/employees');
  }

  private function resolveAgencyIdForWrite(array $user, int $postedAgencyId): int {
    if (($user['role'] ?? '') === 'agency') {
      return (int)($user['agency_id'] ?? 0);
    }
    return $postedAgencyId;
  }

  private function canManageAgency(array $user, int $agencyId): bool {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    return false;
  }

  private function canManageAgencyRates(array $user, int $agencyId): bool {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin') {
      return true;
    }

    if ($role !== 'finance') {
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

  private function canAccessEmployeeRecord(array $user, array $employee): bool {
    $role = (string)($user['role'] ?? '');
    $empAgency = (int)($employee['agency_id'] ?? 0);

    if ($role === 'admin' || $role === 'operator') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $empAgency;
    }

    if (in_array($role, ['finance', 'bu_head'], true)) {
      return $this->canViewAgencyScoped($user, $empAgency);
    }

    return false;
  }

  private function canViewAgencyScoped(array $user, int $agencyId): bool {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin' || $role === 'operator') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if (in_array($role, ['finance','bu_head'], true)) {
      $agency = Agency::find($agencyId);
      if (!$agency) {
        return false;
      }

      $buildingIds = $this->userBuildingIds($user);
      $agencyBuildingId = (int)($agency['building_id'] ?? 0);

      return $agencyBuildingId > 0 && in_array($agencyBuildingId, $buildingIds, true);
    }

    return false;
  }

  private function canAccessPostingRequest(array $user, array $request): bool {
    $agencyId = (int)($request['agency_id'] ?? 0);
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin' || $role === 'operator') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if ($role === 'bu_head') {
      return $this->canViewAgencyScoped($user, $agencyId);
    }

    return false;
  }

  private function agenciesForUser(array $user): array {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin' || $role === 'operator') {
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

    if (in_array($role, ['finance','bu_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        return [];
      }

      $all = Agency::all();
      return array_values(array_filter($all, function ($agency) use ($buildingIds) {
        $buildingId = (int)($agency['building_id'] ?? 0);
        return $buildingId > 0 && in_array($buildingId, $buildingIds, true);
      }));
    }

    return [];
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

  private function payrollPositionProfiles(): array {
    $st = DB::pdo()->query("
      SELECT
        position_name,
        rates_description,
        monthly_salary,
        daily_rate,
        hourly_rate
      FROM payroll_positions
      ORDER BY position_name ASC
    ");

    $rows = $st ? $st->fetchAll() : [];
    $profiles = [];

    if (is_array($rows)) {
      foreach ($rows as $row) {
        if (!is_array($row)) {
          continue;
        }

        $name = trim((string)($row['position_name'] ?? ''));
        if ($name === '') {
          continue;
        }

        $profiles[] = [
          'position_name' => $name,
          'rates_description' => (string)($row['rates_description'] ?? ''),
          'monthly_salary' => (float)($row['monthly_salary'] ?? 0),
          'daily_rate' => (float)($row['daily_rate'] ?? 0),
          'hourly_rate' => (float)($row['hourly_rate'] ?? 0),
        ];
      }
    }

    return $profiles;
  }

  private function findBiometricConflictForAgency(
    int $agencyId,
    ?string $uid,
    ?int $excludeEmployeeId = null
  ): ?array {
    $uid = trim((string)$uid);
    if ($agencyId <= 0 || $uid === '') {
      return null;
    }

    $agency = Agency::find($agencyId);
    $buildingId = (int)($agency['building_id'] ?? 0);

    if ($buildingId > 0) {
      return Employee::findActiveByBuildingAndBiometricsUid($buildingId, $uid, $excludeEmployeeId);
    }

    $existing = Employee::findActiveByAgencyAndBiometricsUid($agencyId, $uid);
    if (!$existing) {
      return null;
    }

    if ($excludeEmployeeId !== null && (int)($existing['id'] ?? 0) === $excludeEmployeeId) {
      return null;
    }

    return $existing;
  }

  private function cleanText(string $value): string {
    $value = trim($value);
    $value = preg_replace('/\s+/', ' ', $value);
    return (string)$value;
  }

  private function cleanNullableText($value): ?string {
    if ($value === null) {
      return null;
    }

    $value = $this->cleanText((string)$value);
    return $value === '' ? null : $value;
  }

  private function normalizeStatus(string $status): string {
    $status = strtolower(trim($status));
    return in_array($status, ['active', 'inactive'], true) ? $status : 'active';
  }

  private function normalizeTime(string $value, string $default): string {
    $value = trim($value);
    if (preg_match('/^\d{2}:\d{2}$/', $value)) {
      return $value;
    }
    return $default;
  }

  private function normalizeTimeOrNull($value): ?string {
    if (!is_string($value)) {
      return null;
    }

    $value = trim($value);
    if ($value === '') {
      return null;
    }

    return preg_match('/^\d{2}:\d{2}$/', $value) ? $value : null;
  }

  private function normalizeDateOrNull($value): ?string {
    if (!is_string($value)) {
      return null;
    }

    $value = trim($value);
    if ($value === '') {
      return null;
    }

    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
  }

  private function normalizeRestDays($value): string {
    $days = (int)$value;
    if ($days < 0) {
      $days = 0;
    }
    if ($days > 6) {
      $days = 6;
    }
    return (string)$days;
  }
}
