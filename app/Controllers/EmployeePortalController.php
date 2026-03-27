<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\ChangeDayOffRequest;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\OvertimeRequest;
use App\Models\PayrollRun;
use App\Models\RelieverPostingRequest;
use App\Models\Timesheet;

final class EmployeePortalController extends BaseController {

  private function requireEmployee(): int {
    Auth::requireRole('employee');

    $u = Auth::user();
    $empId = isset($u['employee_id']) && $u['employee_id'] !== null ? (int)$u['employee_id'] : 0;

    if ($empId <= 0) {
      flash_set('error', 'Your portal account is not linked to an employee record. Please contact admin.');
      $this->redirect('/login');
      exit;
    }

    return $empId;
  }

  public function dashboard(): void {
    $empId = $this->requireEmployee();

    $recent = Timesheet::recentByEmployee($empId, 14);
    $overtimeRows = [];

    if (class_exists(OvertimeRequest::class) && method_exists(OvertimeRequest::class, 'byEmployee')) {
      $overtimeRows = OvertimeRequest::byEmployee($empId);
      if (is_array($overtimeRows)) {
        $overtimeRows = array_slice($overtimeRows, 0, 5);
      } else {
        $overtimeRows = [];
      }
    }

    $this->view('employee/dashboard', [
      'recent' => $recent,
      'overtimeRows' => $overtimeRows,
    ]);
  }

  public function schedule(): void {
    $empId = $this->requireEmployee();

    $employee = null;

    if (class_exists(Employee::class) && method_exists(Employee::class, 'find')) {
      $employee = Employee::find($empId);
    }

    if (!$employee) {
      flash_set('error', 'Schedule details are not available yet for your account.');
      $this->redirect('/employee');
      return;
    }

    $this->view('employee/schedule', [
      'employee' => $employee,
    ]);
  }

  public function attendance(): void {
    $empId = $this->requireEmployee();

    $from = $_GET['from'] ?? date('Y-m-01');
    $to   = $_GET['to'] ?? date('Y-m-d');

    $rows = Timesheet::byEmployeeRange($empId, $from, $to);

    $this->view('employee/attendance', [
      'from' => $from,
      'to' => $to,
      'rows' => $rows,
    ]);
  }

  public function leaves(): void {
    $empId = $this->requireEmployee();

    $rows = Leave::byEmployee($empId);

    $this->view('employee/leaves', [
      'rows' => $rows,
    ]);
  }

  public function storeLeave(): void {
    $empId = $this->requireEmployee();

    $type = trim($_POST['type'] ?? '');
    $from = $_POST['from_date'] ?? '';
    $to   = $_POST['to_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if ($type === '' || $from === '' || $to === '' || $reason === '') {
      flash_set('error', 'Please fill all required fields.');
      $this->redirect('/employee/leaves');
      return;
    }

    $leaveId = Leave::createEmployeeRequest([
      'employee_id' => $empId,
      'type' => $type,
      'from_date' => $from,
      'to_date' => $to,
      'reason' => $reason,
    ]);

    AuditLog::log((int)Auth::id(), 'Employee Leave Requested',
      "Leave ID: {$leaveId}\nEmployee ID: {$empId}\nType: {$type}\nFrom: {$from}\nTo: {$to}"
    );

    flash_set('success', 'Leave request submitted.');
    $this->redirect('/employee/leaves');
  }

  public function overtime(): void {
    $empId = $this->requireEmployee();

    $rows = [];
    if (class_exists(OvertimeRequest::class) && method_exists(OvertimeRequest::class, 'byEmployee')) {
      $rows = OvertimeRequest::byEmployee($empId);
      if (!is_array($rows)) {
        $rows = [];
      }
    }

    $this->view('employee/overtime', [
      'rows' => $rows,
    ]);
  }

  public function storeOvertime(): void {
    $empId = $this->requireEmployee();

    $workDate = $_POST['work_date'] ?? '';
    $startTime = $_POST['start_time'] ?? '';
    $endTime = $_POST['end_time'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if ($workDate === '' || $startTime === '' || $endTime === '' || $reason === '') {
      flash_set('error', 'Please fill all required fields.');
      $this->redirect('/employee/overtime');
      return;
    }

    $startTs = strtotime($workDate . ' ' . $startTime);
    $endTs = strtotime($workDate . ' ' . $endTime);

    if ($startTs === false || $endTs === false) {
      flash_set('error', 'Invalid overtime date or time.');
      $this->redirect('/employee/overtime');
      return;
    }

    if ($endTs <= $startTs) {
      flash_set('error', 'End time must be later than start time.');
      $this->redirect('/employee/overtime');
      return;
    }

    $minutes = (int) round(($endTs - $startTs) / 60);
    if ($minutes <= 0) {
      flash_set('error', 'Invalid overtime duration.');
      $this->redirect('/employee/overtime');
      return;
    }

    if (!class_exists(OvertimeRequest::class) || !method_exists(OvertimeRequest::class, 'createEmployeeRequest')) {
      flash_set('error', 'Overtime request feature is not ready yet. Missing overtime model support.');
      $this->redirect('/employee/overtime');
      return;
    }

    $otId = OvertimeRequest::createEmployeeRequest([
      'employee_id' => $empId,
      'work_date' => $workDate,
      'start_time' => $startTime,
      'end_time' => $endTime,
      'minutes' => $minutes,
      'reason' => $reason,
    ]);

    AuditLog::log((int)Auth::id(), 'Employee Overtime Requested',
      "OT ID: {$otId}\nEmployee ID: {$empId}\nDate: {$workDate}\nStart: {$startTime}\nEnd: {$endTime}\nMinutes: {$minutes}"
    );

    flash_set('success', 'Overtime request submitted.');
    $this->redirect('/employee/overtime');
  }

  public function dayoff(): void {
    $empId = $this->requireEmployee();

    $employee = null;
    if (class_exists(Employee::class) && method_exists(Employee::class, 'find')) {
      $employee = Employee::find($empId);
    }

    if (!$employee) {
      flash_set('error', 'Employee record not found.');
      $this->redirect('/employee');
      return;
    }

    $rows = [];
    if (class_exists(ChangeDayOffRequest::class) && method_exists(ChangeDayOffRequest::class, 'byEmployee')) {
      $rows = ChangeDayOffRequest::byEmployee($empId);
      if (!is_array($rows)) {
        $rows = [];
      }
    }

    $this->view('employee/dayoff', [
      'employee' => $employee,
      'rows' => $rows,
    ]);
  }

  public function storeDayoff(): void {
    $empId = $this->requireEmployee();

    $requestedRestDays = trim((string)($_POST['requested_rest_days'] ?? ''));
    $effectiveDate = trim((string)($_POST['effective_date'] ?? ''));
    $reason = trim((string)($_POST['reason'] ?? ''));

    if ($requestedRestDays === '' || $effectiveDate === '' || $reason === '') {
      flash_set('error', 'Please fill all required fields.');
      $this->redirect('/employee/dayoff');
      return;
    }

    if (!class_exists(Employee::class) || !method_exists(Employee::class, 'find')) {
      flash_set('error', 'Employee schedule is not available.');
      $this->redirect('/employee/dayoff');
      return;
    }

    $employee = Employee::find($empId);
    if (!$employee) {
      flash_set('error', 'Employee record not found.');
      $this->redirect('/employee/dayoff');
      return;
    }

    $currentRestDays = trim((string)($employee['rest_days'] ?? ''));
    if ($currentRestDays !== '' && strcasecmp($currentRestDays, $requestedRestDays) === 0) {
      flash_set('error', 'Requested rest days are the same as your current rest days.');
      $this->redirect('/employee/dayoff');
      return;
    }

    if ($effectiveDate < date('Y-m-d')) {
      flash_set('error', 'Effective date must be today or a future date.');
      $this->redirect('/employee/dayoff');
      return;
    }

    if (!class_exists(ChangeDayOffRequest::class) || !method_exists(ChangeDayOffRequest::class, 'createEmployeeRequest')) {
      flash_set('error', 'Change Day-Off feature is not ready yet. Missing model support.');
      $this->redirect('/employee/dayoff');
      return;
    }

    $requestId = ChangeDayOffRequest::createEmployeeRequest([
      'employee_id' => $empId,
      'agency_id' => (int)($employee['agency_id'] ?? 0),
      'current_rest_days' => $currentRestDays,
      'requested_rest_days' => $requestedRestDays,
      'effective_date' => $effectiveDate,
      'reason' => $reason,
    ]);

    AuditLog::log((int)Auth::id(), 'Employee Change Day-Off Requested',
      "Request ID: {$requestId}\nEmployee ID: {$empId}\nCurrent Rest Days: {$currentRestDays}\nRequested Rest Days: {$requestedRestDays}\nEffective Date: {$effectiveDate}"
    );

    flash_set('success', 'Change day-off request submitted.');
    $this->redirect('/employee/dayoff');
  }

  public function reliever(): void {
    $empId = $this->requireEmployee();

    if (!class_exists(Employee::class) || !method_exists(Employee::class, 'find')) {
      flash_set('error', 'Employee schedule is not available.');
      $this->redirect('/employee');
      return;
    }

    $employee = Employee::find($empId);
    if (!$employee) {
      flash_set('error', 'Employee record not found.');
      $this->redirect('/employee');
      return;
    }

    $rows = [];
    if (class_exists(RelieverPostingRequest::class) && method_exists(RelieverPostingRequest::class, 'byEmployee')) {
      $rows = RelieverPostingRequest::byEmployee($empId);
      if (!is_array($rows)) {
        $rows = [];
      }
    }

    $this->view('employee/reliever', [
      'employee' => $employee,
      'rows' => $rows,
    ]);
  }

  public function storeReliever(): void {
    $empId = $this->requireEmployee();

    $dutyDate = trim((string)($_POST['duty_date'] ?? ''));
    $relieverName = trim((string)($_POST['reliever_name'] ?? ''));
    $relieverContact = trim((string)($_POST['reliever_contact'] ?? ''));
    $reason = trim((string)($_POST['reason'] ?? ''));

    if ($dutyDate === '' || $relieverName === '' || $relieverContact === '' || $reason === '') {
      flash_set('error', 'Please fill all required fields.');
      $this->redirect('/employee/reliever');
      return;
    }

    if ($dutyDate < date('Y-m-d')) {
      flash_set('error', 'Duty date must be today or a future date.');
      $this->redirect('/employee/reliever');
      return;
    }

    if (!class_exists(Employee::class) || !method_exists(Employee::class, 'find')) {
      flash_set('error', 'Employee schedule is not available.');
      $this->redirect('/employee/reliever');
      return;
    }

    $employee = Employee::find($empId);
    if (!$employee) {
      flash_set('error', 'Employee record not found.');
      $this->redirect('/employee/reliever');
      return;
    }

    if (!class_exists(RelieverPostingRequest::class) || !method_exists(RelieverPostingRequest::class, 'createEmployeeRequest')) {
      flash_set('error', 'Reliever posting feature is not ready yet. Missing model support.');
      $this->redirect('/employee/reliever');
      return;
    }

    $requestId = RelieverPostingRequest::createEmployeeRequest([
      'employee_id' => $empId,
      'agency_id' => (int)($employee['agency_id'] ?? 0),
      'duty_date' => $dutyDate,
      'reliever_name' => $relieverName,
      'reliever_contact' => $relieverContact,
      'reason' => $reason,
    ]);

    AuditLog::log((int)Auth::id(), 'Employee Reliever Posting Requested',
      "Request ID: {$requestId}\nEmployee ID: {$empId}\nDuty Date: {$dutyDate}\nReliever: {$relieverName}\nContact: {$relieverContact}"
    );

    flash_set('success', 'Reliever posting request submitted.');
    $this->redirect('/employee/reliever');
  }

  public function payslips(): void {
    $empId = $this->requireEmployee();

    $runs = PayrollRun::byEmployee($empId, true);

    $this->view('employee/payslips', [
      'runs' => $runs,
    ]);
  }

  public function payslip(): void {
    $this->requireEmployee();

    $runId = (int)($_GET['id'] ?? 0);
    if ($runId <= 0) {
      flash_set('error', 'Invalid payslip request.');
      $this->redirect('/employee/payslips');
      return;
    }

    $this->redirect('/payroll/payslip?id=' . $runId);
  }
}