<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\Leave;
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

    $this->view('employee/dashboard', [
      'recent' => $recent,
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

  public function payslips(): void {
    $empId = $this->requireEmployee();

    // Employee sees only finalized by default (as implemented in PayrollRun::byEmployee)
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

    // Reuse PayrollController payslip rendering (it enforces employee_id automatically)
    $this->redirect('/payroll/payslip?id=' . $runId);
  }
}