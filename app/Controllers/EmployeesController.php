<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\Agency;
use App\Models\Employee;
use App\Models\User;
use App\Models\AuditLog;

final class EmployeesController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator','agency');

    $u = Auth::user();
    $agencyId = ($u['role']==='agency') ? (int)$u['agency_id'] : null;

    $this->view('employees/index', [
      'employees' => Employee::all($agencyId),
      'agencies'  => Agency::all(), // needed for modal dropdown (admin/operator)
      'lockedAgencyId' => $agencyId, // agency role = locked
    ]);
  }

  // MODAL-BASED UX: no separate create page anymore
  public function create(): void {
    Auth::requireRole('admin','operator','agency');
    $this->redirect('/employees');
  }

  /**
   * CREATE EMPLOYEE + AUTO CREATE USER ACCOUNT
   * Username: employee_no (ex: EMP-001)
   * Password: lowercase(full name no spaces) + employee_no(no dash) (ex: juandelacruzEMP001)
   *
   * Biometrics UID policy (Option A):
   * - If ACTIVE employee in same agency already uses UID => block
   * - If only INACTIVE employee has it => auto-free (set old biometrics_uid NULL) then allow reuse
   */
  public function store(): void {
    Auth::requireRole('admin','operator','agency');
    $u = Auth::user();

    $agencyId = ($u['role']==='agency') ? (int)$u['agency_id'] : (int)($_POST['agency_id'] ?? 0);
    if ($agencyId <= 0) { flash_set('error','Agency required.'); $this->redirect('/employees'); return; }

    $first = trim($_POST['first_name'] ?? '');
    $last  = trim($_POST['last_name'] ?? '');
    $position = trim($_POST['position'] ?? '');

    if ($first === '' || $last === '' || $position === '') {
      flash_set('error','First name, last name, and position are required.');
      $this->redirect('/employees');
      return;
    }

    $bioUidRaw = trim($_POST['biometrics_uid'] ?? '');
    $bioUid = ($bioUidRaw === '') ? null : $bioUidRaw;

    // ✅ Biometrics UID policy (Option A)
    if ($bioUid !== null) {
      $st = DB::pdo()->prepare("SELECT id, status FROM employees WHERE agency_id=? AND biometrics_uid=? LIMIT 1");
      $st->execute([$agencyId, $bioUid]);
      $row = $st->fetch();

      if ($row) {
        $rowStatus = (string)($row['status'] ?? '');
        if ($rowStatus === 'active') {
          flash_set('error','Biometrics UID is already used by an ACTIVE employee in this agency.');
          $this->redirect('/employees');
          return;
        }

        // Free UID from inactive employee so UNIQUE index won't block the insert
        $st2 = DB::pdo()->prepare("UPDATE employees SET biometrics_uid=NULL WHERE id=?");
        $st2->execute([(int)$row['id']]);
      }
    }

    // Auto-generate employee number per agency: EMP-001, EMP-002, ...
    $employeeNo = Employee::nextEmployeeNo($agencyId);

    // Create employee
    $newEmpId = Employee::create([
      'agency_id' => $agencyId,
      'employee_no' => $employeeNo,
      'first_name' => $first,
      'last_name' => $last,
      'position' => $position,
      'daily_rate' => (float)($_POST['daily_rate'] ?? 0),
      'hourly_rate' => (float)($_POST['hourly_rate'] ?? 0),
      'biometrics_uid' => $bioUid, // can be NULL
      'status' => $_POST['status'] ?? 'active',
    ]);

    // shift fields
    $st = DB::pdo()->prepare("UPDATE employees SET shift_start=?, shift_end=?, rest_days=? WHERE id=?");
    $st->execute([
      $_POST['shift_start'] ?? '08:00',
      $_POST['shift_end'] ?? '17:00',
      $_POST['rest_days'] ?? '0',
      $newEmpId
    ]);

    // ✅ AUTO CREATE EMPLOYEE PORTAL USER (if not exists)
    $existingPortal = User::findByEmployeeId($newEmpId);
    $autoCreated = false;
    $autoUsername = $employeeNo;
    $autoPasswordPlain = '';

    if (!$existingPortal) {
      // Ensure username unique (employee_no should be unique, but keep a safe fallback)
      if (User::findByUsername($autoUsername)) {
        $autoUsername = $employeeNo . '-' . $newEmpId;
      }

      $fullName = trim($first . ' ' . $last);

      // password format: lowercase(no spaces) + employee_no(no dash)
      $cleanName = strtolower(preg_replace('/\s+/', '', $fullName));
      $cleanEmpNo = str_replace('-', '', $employeeNo);
      $autoPasswordPlain = $cleanName . $cleanEmpNo;

      $newUserId = User::create([
        'name' => $fullName ?: $autoUsername,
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
          "Employee Portal Account Auto-Created\n".
          "User ID: {$newUserId}\n".
          "Username: {$autoUsername}\n".
          "Employee ID: {$newEmpId}\n".
          "Employee No: {$employeeNo}\n".
          "Agency ID: {$agencyId}",
      ]);
    }

    // ✅ AUDIT LOG (employee creation)
    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'create',
      'description' =>
        "Employee Created\n".
        "Employee ID: {$newEmpId}\n".
        "Employee No: {$employeeNo}\n".
        "Name: {$first} {$last}\n".
        "Agency ID: {$agencyId}",
    ]);

    if ($autoCreated) {
      flash_set('success', "Employee added + account created. Username: {$autoUsername} | Default Password: {$autoPasswordPlain}");
    } else {
      flash_set('success', 'Employee added. (Portal account already existed)');
    }

    $this->redirect('/employees');
  }

  // MODAL-BASED UX: no separate edit page anymore
  public function edit(): void {
    Auth::requireRole('admin','operator','agency');
    $this->redirect('/employees');
  }

  /**
   * Update employee + enforce Biometrics UID Option A
   */
  public function update(): void {
    Auth::requireRole('admin','operator','agency');

    $id = (int)($_POST['id'] ?? 0);
    $emp = Employee::find($id);
    if (!$emp) { flash_set('error','Not found.'); $this->redirect('/employees'); return; }

    $u = Auth::user();
    $agencyId = ($u['role']==='agency') ? (int)$u['agency_id'] : (int)($_POST['agency_id'] ?? 0);

    if ($u['role']==='agency' && (int)$u['agency_id'] !== (int)$emp['agency_id']) {
      http_response_code(403); echo "Forbidden"; exit;
    }

    // Keep employee_no immutable; if old record has none, generate one.
    $employeeNo = trim((string)($emp['employee_no'] ?? ''));
    if ($employeeNo === '') {
      $employeeNo = Employee::nextEmployeeNo((int)$emp['agency_id']);
    }

    $bioUidRaw = trim($_POST['biometrics_uid'] ?? '');
    $bioUid = ($bioUidRaw === '') ? null : $bioUidRaw;

    // ✅ Biometrics UID policy (Option A) on UPDATE
    if ($bioUid !== null) {
      $st = DB::pdo()->prepare("SELECT id, status FROM employees WHERE agency_id=? AND biometrics_uid=? AND id<>? LIMIT 1");
      $st->execute([$agencyId, $bioUid, $id]);
      $row = $st->fetch();

      if ($row) {
        $rowStatus = (string)($row['status'] ?? '');
        if ($rowStatus === 'active') {
          flash_set('error','Biometrics UID is already used by an ACTIVE employee in this agency.');
          $this->redirect('/employees');
          return;
        }

        // free UID from inactive employee
        $st2 = DB::pdo()->prepare("UPDATE employees SET biometrics_uid=NULL WHERE id=?");
        $st2->execute([(int)$row['id']]);
      }
    }

    Employee::update($id, [
      'agency_id' => $agencyId,
      'employee_no' => $employeeNo,
      'first_name' => trim($_POST['first_name'] ?? ''),
      'last_name' => trim($_POST['last_name'] ?? ''),
      'position' => trim($_POST['position'] ?? ''),
      'daily_rate' => (float)($_POST['daily_rate'] ?? 0),
      'hourly_rate' => (float)($_POST['hourly_rate'] ?? 0),
      'biometrics_uid' => $bioUid,
      'status' => $_POST['status'] ?? 'active',
    ]);

    $st = DB::pdo()->prepare("UPDATE employees SET shift_start=?, shift_end=?, rest_days=? WHERE id=?");
    $st->execute([
      $_POST['shift_start'] ?? '08:00',
      $_POST['shift_end'] ?? '17:00',
      $_POST['rest_days'] ?? '0',
      $id
    ]);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Employee Updated\n".
        "Employee ID: {$id}\n".
        "Employee No: {$employeeNo}\n".
        "Agency ID: {$agencyId}",
    ]);

    flash_set('success','Employee updated.');
    $this->redirect('/employees');
  }

  /**
   * Admin-only "delete" (deactivate)
   * - Sets employee status to inactive
   * - Clears biometrics_uid (Option A)
   * - Deactivates employee portal user (if exists)
   */
  public function deactivate(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $emp = Employee::find($id);
    if (!$emp) { flash_set('error','Not found.'); $this->redirect('/employees'); return; }

    Employee::deactivate($id);

    // Deactivate employee portal account (if any)
    $stU = DB::pdo()->prepare("UPDATE users SET is_active=0 WHERE employee_id=? AND role='employee'");
    $stU->execute([$id]);

    $employeeNo = trim((string)($emp['employee_no'] ?? ''));
    $fullName = trim(($emp['first_name'] ?? '').' '.($emp['last_name'] ?? ''));

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'deactivate',
      'description' =>
        "Employee Deactivated\n".
        "Employee ID: {$id}\n".
        "Employee No: {$employeeNo}\n".
        "Name: {$fullName}\n".
        "Employee portal account: deactivated (if existed)\n".
        "Biometrics UID: cleared",
    ]);

    flash_set('success','Employee deactivated.');
    $this->redirect('/employees');
  }
}