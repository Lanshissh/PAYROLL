<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\AuditLog;

final class LeavesController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin', 'operator', 'agency', 'finance');

    $u = Auth::user();
    $agencyId = ($u['role'] === 'agency') ? (int)$u['agency_id'] : null;

    $employees = Employee::all($agencyId);

    $this->view('leaves/index', [
      'leaves' => Leave::all($agencyId),
      'employees' => $employees,
      'lockedAgencyId' => $agencyId,
    ]);
  }

  public function create(): void {
    Auth::requireRole('admin', 'operator', 'agency');
    $this->redirect('/leaves');
  }

  public function store(): void {
    Auth::requireRole('admin', 'operator', 'agency');

    $u = Auth::user();
    $empId = (int)($_POST['employee_id'] ?? 0);
    $emp = Employee::find($empId);

    if (!$emp) {
      flash_set('error', 'Employee not found.');
      $this->redirect('/leaves');
      return;
    }

    if (($u['role'] ?? '') === 'agency' && (int)$u['agency_id'] !== (int)$emp['agency_id']) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $start = trim((string)($_POST['start_date'] ?? ''));
    $end   = trim((string)($_POST['end_date'] ?? ''));
    $leaveType = trim((string)($_POST['leave_type'] ?? 'vacation'));
    $reason = trim((string)($_POST['reason'] ?? ''));

    if ($start === '' || $end === '') {
      flash_set('error', 'Start date and end date are required.');
      $this->redirect('/leaves');
      return;
    }

    if ($end < $start) {
      flash_set('error', 'End date cannot be earlier than start date.');
      $this->redirect('/leaves');
      return;
    }

    $leaveId = Leave::create([
      'leave_code'  => Leave::nextLeaveCode(),
      'employee_id' => $empId,
      'start_date'  => $start,
      'end_date'    => $end,
      'leave_type'  => $leaveType,
      'reason'      => $reason,
    ]);

    AuditLog::log((int)Auth::id(), 'Leave Filed For Employee',
      "Leave ID: {$leaveId}\n".
      "Employee ID: {$empId}\n".
      "Type: {$leaveType}\n".
      "Start: {$start}\n".
      "End: {$end}\n".
      "Filed By Role: ".($u['role'] ?? '-')
    );

    flash_set('success', 'Leave filed successfully.');
    $this->redirect('/leaves');
  }

  public function update(): void {
    Auth::requireRole('admin', 'operator', 'agency');

    $u = Auth::user();
    $id = (int)($_POST['id'] ?? 0);

    $leave = Leave::find($id);
    if (!$leave) {
      flash_set('error', 'Leave not found.');
      $this->redirect('/leaves');
      return;
    }

    if (strtolower((string)($leave['status'] ?? 'pending')) !== 'pending') {
      flash_set('error', 'Only pending leaves can be edited.');
      $this->redirect('/leaves');
      return;
    }

    if (($u['role'] ?? '') === 'agency' && (int)$u['agency_id'] !== (int)$leave['agency_id']) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $empId = (int)($_POST['employee_id'] ?? 0);
    $emp = Employee::find($empId);
    if (!$emp) {
      flash_set('error', 'Employee not found.');
      $this->redirect('/leaves');
      return;
    }

    if (($u['role'] ?? '') === 'agency' && (int)$u['agency_id'] !== (int)$emp['agency_id']) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $start = trim((string)($_POST['start_date'] ?? ''));
    $end   = trim((string)($_POST['end_date'] ?? ''));
    $leaveType = trim((string)($_POST['leave_type'] ?? 'vacation'));
    $reason = trim((string)($_POST['reason'] ?? ''));

    if ($start === '' || $end === '') {
      flash_set('error', 'Start date and end date are required.');
      $this->redirect('/leaves');
      return;
    }

    if ($end < $start) {
      flash_set('error', 'End date cannot be earlier than start date.');
      $this->redirect('/leaves');
      return;
    }

    $leaveCode = (string)($leave['leave_code'] ?? '');
    if ($leaveCode === '') {
      $leaveCode = Leave::nextLeaveCode();
    }

    Leave::update($id, [
      'leave_code'  => $leaveCode,
      'employee_id' => $empId,
      'start_date'  => $start,
      'end_date'    => $end,
      'leave_type'  => $leaveType,
      'reason'      => $reason,
    ]);

    AuditLog::log((int)Auth::id(), 'Leave Updated For Employee',
      "Leave ID: {$id}\n".
      "Employee ID: {$empId}\n".
      "Type: {$leaveType}\n".
      "Start: {$start}\n".
      "End: {$end}\n".
      "Updated By Role: ".($u['role'] ?? '-')
    );

    flash_set('success', 'Leave updated successfully.');
    $this->redirect('/leaves');
  }

  public function approve(): void {
    Auth::requireRole('agency', 'admin');

    $u = Auth::user();
    $id = (int)($_POST['id'] ?? 0);

    if (($u['role'] ?? '') === 'agency') {
      $row = DB::pdo()->prepare("SELECT l.id, e.agency_id FROM leaves l JOIN employees e ON e.id = l.employee_id WHERE l.id = ?");
      $row->execute([$id]);
      $r = $row->fetch();

      if (!$r || (int)$r['agency_id'] !== (int)$u['agency_id']) {
        http_response_code(403);
        echo "Forbidden";
        exit;
      }
    }

    Leave::setStatus($id, 'approved', (int)$u['id']);

    AuditLog::log((int)Auth::id(), 'Leave Approved',
      "Leave ID: {$id}\nApproved By Role: ".($u['role'] ?? '-')
    );

    flash_set('success', 'Leave approved.');
    $this->redirect('/leaves');
  }

  public function reject(): void {
    Auth::requireRole('agency', 'admin');

    $u = Auth::user();
    $id = (int)($_POST['id'] ?? 0);

    if (($u['role'] ?? '') === 'agency') {
      $row = DB::pdo()->prepare("SELECT l.id, e.agency_id FROM leaves l JOIN employees e ON e.id = l.employee_id WHERE l.id = ?");
      $row->execute([$id]);
      $r = $row->fetch();

      if (!$r || (int)$r['agency_id'] !== (int)$u['agency_id']) {
        http_response_code(403);
        echo "Forbidden";
        exit;
      }
    }

    Leave::setStatus($id, 'rejected', (int)$u['id']);

    AuditLog::log((int)Auth::id(), 'Leave Rejected',
      "Leave ID: {$id}\nRejected By Role: ".($u['role'] ?? '-')
    );

    flash_set('success', 'Leave rejected.');
    $this->redirect('/leaves');
  }
}
