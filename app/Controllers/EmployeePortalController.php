<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\OvertimeRequest;
use App\Models\PayrollRun;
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