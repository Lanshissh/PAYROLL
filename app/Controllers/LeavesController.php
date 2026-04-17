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

    $leaveSearch = trim((string)($_GET['q'] ?? ''));
    if (strlen($leaveSearch) > 120) {
      $leaveSearch = substr($leaveSearch, 0, 120);
    }

    $leaveStatus = strtolower(trim((string)($_GET['status'] ?? 'all')));
    if (!in_array($leaveStatus, ['all', 'pending', 'approved', 'rejected'], true)) {
      $leaveStatus = 'all';
    }

    $leaveType = strtolower(trim((string)($_GET['leave_type'] ?? 'all')));
    if (!in_array($leaveType, ['all', 'vacation', 'sick', 'emergency', 'maternity', 'paternity', 'others'], true)) {
      $leaveType = 'all';
    }

    $dateFrom = trim((string)($_GET['from'] ?? ''));
    $dateTo = trim((string)($_GET['to'] ?? ''));
    $hasLeaveFilter = $leaveSearch !== '' || $leaveStatus !== 'all' || $leaveType !== 'all' || $dateFrom !== '' || $dateTo !== '';
    $leaveFilterCount =
      ($leaveSearch !== '' ? 1 : 0) +
      ($leaveStatus !== 'all' ? 1 : 0) +
      ($leaveType !== 'all' ? 1 : 0) +
      ($dateFrom !== '' ? 1 : 0) +
      ($dateTo !== '' ? 1 : 0);

    $employees = Employee::all($agencyId);
    $leaves = Leave::all($agencyId);

    $this->view('leaves/index', [
      'title' => 'Leaves',
      'headerFilter' => [
        'modal' => 'leaveFilterModal',
        'label' => 'Filter',
        'active' => $hasLeaveFilter,
        'count' => $leaveFilterCount,
      ],
      'leaves' => $this->filterLeaves($leaves, $leaveSearch, $leaveStatus, $leaveType, $dateFrom, $dateTo),
      'employees' => $employees,
      'lockedAgencyId' => $agencyId,
      'leaveSearch' => $leaveSearch,
      'leaveStatus' => $leaveStatus,
      'leaveTypeFilter' => $leaveType,
      'dateFrom' => $dateFrom,
      'dateTo' => $dateTo,
      'hasLeaveFilter' => $hasLeaveFilter,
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

  private function filterLeaves(array $leaves, string $search, string $status, string $type, string $dateFrom, string $dateTo): array {
    $search = trim($search);

    return array_values(array_filter($leaves, static function (array $leave) use ($search, $status, $type, $dateFrom, $dateTo): bool {
      $leaveStatus = strtolower((string)($leave['status'] ?? 'pending'));
      if ($status !== 'all' && $leaveStatus !== $status) {
        return false;
      }

      $leaveType = strtolower((string)($leave['leave_type'] ?? $leave['type'] ?? ''));
      if ($type !== 'all' && $leaveType !== $type) {
        return false;
      }

      $startDate = (string)($leave['start_date'] ?? $leave['date_from'] ?? '');
      $endDate = (string)($leave['end_date'] ?? $leave['date_to'] ?? '');

      if ($dateFrom !== '' && $endDate !== '' && $endDate < $dateFrom) {
        return false;
      }

      if ($dateTo !== '' && $startDate !== '' && $startDate > $dateTo) {
        return false;
      }

      if ($search === '') {
        return true;
      }

      $employeeName = trim(
        (string)($leave['employee_name'] ?? $leave['employee'] ?? '') . ' ' .
        (string)($leave['first_name'] ?? '') . ' ' .
        (string)($leave['last_name'] ?? '')
      );

      $haystack = [
        (string)($leave['leave_code'] ?? ''),
        $employeeName,
        (string)($leave['agency_name'] ?? ''),
        (string)($leave['reason'] ?? $leave['notes'] ?? ''),
        $leaveType,
        $leaveStatus,
      ];

      foreach ($haystack as $value) {
        if (stripos($value, $search) !== false) {
          return true;
        }
      }

      return false;
    }));
  }
}
