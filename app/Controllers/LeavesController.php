<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\AuditLog;

final class LeavesController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator','agency','finance');

    $u = Auth::user();
    $agencyId = ($u['role']==='agency') ? (int)$u['agency_id'] : null;

    $employees = Employee::all($agencyId);

    $this->view('leaves/index', [
      'leaves' => Leave::all($agencyId),
      'employees' => $employees,
      'lockedAgencyId' => $agencyId,
    ]);
  }

  // MODAL-BASED UX: no separate create page anymore
  public function create(): void {
    Auth::requireRole('admin','operator','agency');
    $this->redirect('/leaves');
  }

  public function store(): void {
    Auth::requireRole('admin','operator','agency');

    $u = Auth::user();
    $empId = (int)($_POST['employee_id'] ?? 0);
    $emp = Employee::find($empId);

    if (!$emp) {
      flash_set('error','Employee not found.');
      $this->redirect('/leaves');
      return;
    }

    if ($u['role']==='agency' && (int)$u['agency_id'] !== (int)$emp['agency_id']) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $start = $_POST['start_date'] ?? '';
    $end   = $_POST['end_date'] ?? '';

    if ($start === '' || $end === '') {
      flash_set('error','Start date and End date are required.');
      $this->redirect('/leaves');
      return;
    }

    $leaveType = $_POST['leave_type'] ?? 'vacation';
    $reason = trim($_POST['reason'] ?? '');

    $leaveId = Leave::create([
      'employee_id' => $empId,
      'start_date'  => $start,
      'end_date'    => $end,
      'leave_type'  => $leaveType,
      'reason'      => $reason,
    ]);

    // ✅ Audit
    AuditLog::log((int)Auth::id(), 'Leave Created',
      "Leave ID: {$leaveId}\n".
      "Employee ID: {$empId}\n".
      "Type: {$leaveType}\n".
      "Start: {$start}\n".
      "End: {$end}\n".
      "By Role: ".($u['role'] ?? '-')
    );

    flash_set('success','Leave request filed.');
    $this->redirect('/leaves');
  }

  public function update(): void {
    Auth::requireRole('admin','operator','agency');

    $u = Auth::user();
    $id = (int)($_POST['id'] ?? 0);

    $leave = Leave::find($id);
    if (!$leave) {
      flash_set('error','Leave not found.');
      $this->redirect('/leaves');
      return;
    }

    // Only pending can be edited
    if (strtolower((string)($leave['status'] ?? 'pending')) !== 'pending') {
      flash_set('error','Only pending leaves can be edited.');
      $this->redirect('/leaves');
      return;
    }

    // agency scope check
    if ($u['role']==='agency' && (int)$u['agency_id'] !== (int)$leave['agency_id']) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $empId = (int)($_POST['employee_id'] ?? 0);
    $emp = Employee::find($empId);
    if (!$emp) {
      flash_set('error','Employee not found.');
      $this->redirect('/leaves');
      return;
    }

    if ($u['role']==='agency' && (int)$u['agency_id'] !== (int)$emp['agency_id']) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $start = $_POST['start_date'] ?? '';
    $end   = $_POST['end_date'] ?? '';
    if ($start === '' || $end === '') {
      flash_set('error','Start date and End date are required.');
      $this->redirect('/leaves');
      return;
    }

    $leaveType = $_POST['leave_type'] ?? 'vacation';
    $reason = trim($_POST['reason'] ?? '');

    Leave::update($id, [
      'employee_id' => $empId,
      'start_date'  => $start,
      'end_date'    => $end,
      'leave_type'  => $leaveType,
      'reason'      => $reason,
    ]);

    // ✅ Audit
    AuditLog::log((int)Auth::id(), 'Leave Updated',
      "Leave ID: {$id}\n".
      "Employee ID: {$empId}\n".
      "Type: {$leaveType}\n".
      "Start: {$start}\n".
      "End: {$end}\n".
      "By Role: ".($u['role'] ?? '-')
    );

    flash_set('success','Leave updated.');
    $this->redirect('/leaves');
  }

  public function approve(): void {
    Auth::requireRole('agency','admin');

    $u = Auth::user();
    $id = (int)($_POST['id'] ?? 0);

    if ($u['role']==='agency') {
      $row = DB::pdo()->prepare("SELECT l.id, e.agency_id FROM leaves l JOIN employees e ON e.id=l.employee_id WHERE l.id=?");
      $row->execute([$id]);
      $r = $row->fetch();
      if (!$r || (int)$r['agency_id'] !== (int)$u['agency_id']) {
        http_response_code(403);
        echo "Forbidden";
        exit;
      }
    }

    Leave::setStatus($id, 'approved', (int)$u['id']);

    // ✅ Audit
    AuditLog::log((int)Auth::id(), 'Leave Approved',
      "Leave ID: {$id}\nBy Role: ".($u['role'] ?? '-')
    );

    flash_set('success','Leave approved.');
    $this->redirect('/leaves');
  }

  public function reject(): void {
    Auth::requireRole('agency','admin');

    $u = Auth::user();
    $id = (int)($_POST['id'] ?? 0);

    if ($u['role']==='agency') {
      $row = DB::pdo()->prepare("SELECT l.id, e.agency_id FROM leaves l JOIN employees e ON e.id=l.employee_id WHERE l.id=?");
      $row->execute([$id]);
      $r = $row->fetch();
      if (!$r || (int)$r['agency_id'] !== (int)$u['agency_id']) {
        http_response_code(403);
        echo "Forbidden";
        exit;
      }
    }

    Leave::setStatus($id, 'rejected', (int)$u['id']);

    // ✅ Audit
    AuditLog::log((int)Auth::id(), 'Leave Rejected',
      "Leave ID: {$id}\nBy Role: ".($u['role'] ?? '-')
    );

    flash_set('success','Leave rejected.');
    $this->redirect('/leaves');
  }
}