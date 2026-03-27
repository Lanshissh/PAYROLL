<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\AttendanceLog;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\Agency;
use App\Models\ChangeDayOffRequest;
use App\Models\Employee;
use App\Models\RelieverPostingRequest;
use App\Models\Timesheet;
use App\Models\OvertimeRequest;
use App\Services\AttendanceCorrectionService;
use App\Services\TimesheetService;
use App\Services\ZK\ZKService;

final class AttendanceController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator','agency','finance','bu_head');

    $u = Auth::user();
    $agencyId = ($u['role'] === 'agency') ? (int)$u['agency_id'] : null;
    $buildingIds = $this->userBuildingIds($u);

    $from = $_GET['from'] ?? date('Y-m-01');
    $to = $_GET['to'] ?? date('Y-m-d');

    $logs = AttendanceLog::range($from, $to, $agencyId, $buildingIds);

    $this->view('attendance/index', [
      'logs' => $logs,
      'from' => $from,
      'to' => $to,
    ]);
  }

  public function sync(): void {
    Auth::requireRole('admin','operator');

    $ip = trim($_POST['device_ip'] ?? '');
    $port = (int)($_POST['device_port'] ?? 4370);
    if ($ip === '') {
      flash_set('error','Device IP required.');
      $this->redirect('/attendance');
      return;
    }

    $logs = ZKService::fetchLogs($ip, $port);

    $rows = [];
    foreach ($logs as $l) {
      $rows[] = [
        'biometrics_uid' => $l['uid'],
        'log_time' => $l['time'],
        'device_ip' => $ip,
      ];
    }

    $inserted = AttendanceLog::insertMany($rows);

    AuditLog::log((int)Auth::id(), 'Attendance Sync', "Device: {$ip}:{$port}\nInserted: {$inserted}");

    flash_set('success', "Sync done. Inserted {$inserted} new logs.");
    $this->redirect('/attendance');
  }

  public function generateTimesheets(): void {
    Auth::requireRole('admin','operator');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $from = $_POST['from'] ?? date('Y-m-01');
    $to = $_POST['to'] ?? date('Y-m-d');

    if ($agencyId <= 0) {
      flash_set('error','Select agency.');
      $this->redirect('/attendance');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $res = TimesheetService::generateForAgency($agencyId, $from, $to);
    $syncedOt = OvertimeRequest::syncAgencyRange($agencyId, $from, $to);

    AuditLog::log((int)Auth::id(), 'Timesheets Generated', "Agency ID: {$agencyId}\nRange: {$from} to {$to}\nGenerated: {$res['generated']}\nEmployees: {$res['employees']}\nOT Synced: {$syncedOt}");

    flash_set('success', "Timesheets generated: {$res['generated']} (employees: {$res['employees']}). OT routed for BU Head review: {$syncedOt}.");
    $this->redirect('/attendance?from='.urlencode($from).'&to='.urlencode($to));
  }

  public function exceptions(): void {
    Auth::requireRole('admin','operator','agency','finance','bu_head');

    $u = Auth::user();
    $from = $_GET['from'] ?? date('Y-m-01');
    $to = $_GET['to'] ?? date('Y-m-d');

    $agencyId = null;
    $buildingIds = $this->userBuildingIds($u);

    if ($u['role'] === 'agency') {
      $agencyId = (int)$u['agency_id'];
    } elseif ($u['role'] === 'admin') {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        $agencyId = null;
      }
    }

    $agencies = [];
    if (in_array($u['role'], ['admin','operator','finance','bu_head'], true)) {
      $agencies = $this->agenciesForUser($u);
    }

    $exceptions = [];
    if ($agencyId) {
      if (!$this->canAccessAgency($u, $agencyId)) {
        http_response_code(403);
        echo "Forbidden";
        exit;
      }
      $exceptions = Timesheet::exceptionsByAgency($agencyId, $from, $to);
    } elseif (in_array($u['role'], ['operator','finance','bu_head'], true)) {
      $exceptions = Timesheet::exceptionsByBuildings($buildingIds, $from, $to);
    }

    $this->view('attendance/exceptions', [
      'from' => $from,
      'to' => $to,
      'agencyId' => $agencyId,
      'agencies' => $agencies,
      'exceptions' => $exceptions
    ]);
  }

  public function overtime(): void {
    Auth::requireRole('admin','operator','agency','finance','bu_head');

    $u = Auth::user();
    $from = $_GET['from'] ?? date('Y-m-01');
    $to = $_GET['to'] ?? date('Y-m-d');
    $status = $_GET['status'] ?? 'pending_bu_head';

    $opts = [
      'from' => $from,
      'to' => $to,
      'status' => $status ?: null,
    ];

    if ($u['role'] === 'agency') {
      $opts['agency_id'] = (int)$u['agency_id'];
    } elseif ($u['role'] === 'admin') {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId > 0) {
        $opts['agency_id'] = $agencyId;
      }
    } else {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId > 0) {
        if (!$this->canAccessAgency($u, $agencyId)) {
          http_response_code(403);
          echo "Forbidden";
          exit;
        }
        $opts['agency_id'] = $agencyId;
      } else {
        $opts['building_ids'] = $this->userBuildingIds($u);
      }
    }

    $agencies = [];
    if (in_array($u['role'], ['admin','finance','operator','bu_head'], true)) {
      $agencies = $this->agenciesForUser($u);
    }

    $rows = OvertimeRequest::list($opts);

    $this->view('attendance/overtime', [
      'rows' => $rows,
      'from' => $from,
      'to' => $to,
      'status' => $status,
      'agencies' => $agencies,
      'agencyId' => $opts['agency_id'] ?? null
    ]);
  }

  public function syncOvertime(): void {
    Auth::requireRole('admin','operator');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $from = $_POST['from'] ?? date('Y-m-01');
    $to = $_POST['to'] ?? date('Y-m-d');

    if ($agencyId <= 0) {
      flash_set('error','Select agency.');
      $this->redirect('/attendance/overtime');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $synced = OvertimeRequest::syncAgencyRange($agencyId, $from, $to);

    AuditLog::log((int)Auth::id(), 'Overtime Synced', "Agency ID: {$agencyId}\nRange: {$from} to {$to}\nSynced: {$synced}");

    flash_set('success', "OT synced from timesheets and routed to BU Head: {$synced}");
    $this->redirect('/attendance/overtime?from='.urlencode($from).'&to='.urlencode($to).'&status=pending_bu_head&agency_id='.urlencode((string)$agencyId));
  }

  public function reviewOvertime(): void {
    Auth::requireRole('admin','agency','bu_head');

    $u = Auth::user();

    $id = (int)($_POST['id'] ?? 0);
    $action = trim($_POST['action'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    $from = $_POST['from'] ?? date('Y-m-01');
    $to = $_POST['to'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'pending_bu_head';
    $agencyIdParam = $_POST['agency_id'] ?? '';

    if ($id <= 0 || !in_array($action, ['submit','approve','decline'], true)) {
      flash_set('error','Invalid action.');
      $this->redirect('/attendance/overtime');
      return;
    }

    $row = OvertimeRequest::find($id);
    if (!$row) {
      flash_set('error','OT request not found.');
      $this->redirect('/attendance/overtime');
      return;
    }

    if ($u['role'] === 'agency' && (int)$row['agency_id'] !== (int)$u['agency_id']) {
      flash_set('error','Not allowed.');
      $this->redirect('/attendance/overtime');
      return;
    }

    if ($u['role'] === 'bu_head' && !$this->canAccessAgency($u, (int)$row['agency_id'])) {
      flash_set('error','Not allowed.');
      $this->redirect('/attendance/overtime');
      return;
    }

    $currentStatus = (string)($row['status'] ?? 'pending_bu_head');

    if ($action === 'submit') {
      if (!in_array($u['role'], ['agency','admin'], true)) {
        flash_set('error','Only agency or admin can submit OT to BU Head.');
        $this->redirect('/attendance/overtime');
        return;
      }

      if ($currentStatus === 'approved') {
        flash_set('error','Approved OT cannot be resubmitted.');
        $this->redirect('/attendance/overtime');
        return;
      }

      OvertimeRequest::submitToBuHead($id, $remarks);

      AuditLog::log((int)Auth::id(), 'Overtime Submitted to BU Head',
        "OT ID: {$id}\nTimesheet ID: {$row['timesheet_id']}\nEmployee ID: {$row['employee_id']}\nDate: {$row['work_date']}\nMinutes OT: {$row['minutes_ot']}\nRemarks: {$remarks}"
      );

      flash_set('success','OT submitted to BU Head.');
    } elseif ($action === 'approve') {
      if (!in_array($u['role'], ['bu_head','admin'], true)) {
        flash_set('error','Only BU Head or admin can approve OT.');
        $this->redirect('/attendance/overtime');
        return;
      }

      OvertimeRequest::approve($id, (int)Auth::id(), $remarks);

      AuditLog::log((int)Auth::id(), 'Overtime Approved',
        "OT ID: {$id}\nTimesheet ID: {$row['timesheet_id']}\nEmployee ID: {$row['employee_id']}\nDate: {$row['work_date']}\nMinutes OT: {$row['minutes_ot']}\nRemarks: {$remarks}"
      );

      flash_set('success','OT approved by BU Head for payroll.');
    } else {
      if (!in_array($u['role'], ['bu_head','admin'], true)) {
        flash_set('error','Only BU Head or admin can decline OT.');
        $this->redirect('/attendance/overtime');
        return;
      }

      OvertimeRequest::decline($id, (int)Auth::id(), $remarks);

      AuditLog::log((int)Auth::id(), 'Overtime Declined',
        "OT ID: {$id}\nTimesheet ID: {$row['timesheet_id']}\nEmployee ID: {$row['employee_id']}\nDate: {$row['work_date']}\nMinutes OT: {$row['minutes_ot']}\nRemarks: {$remarks}"
      );

      flash_set('success','OT declined by BU Head.');
    }

    $redir = '/attendance/overtime?status='.urlencode($status).'&from='.urlencode($from).'&to='.urlencode($to);
    if ($u['role'] !== 'agency' && $agencyIdParam !== '') {
      $redir .= '&agency_id='.urlencode((string)$agencyIdParam);
    }
    $this->redirect($redir);
  }

  public function reliever(): void {
    Auth::requireRole('admin','agency','finance','bu_head');

    $u = Auth::user();
    $status = $_GET['status'] ?? 'pending';
    $agencyId = null;

    $opts = [
      'status' => $status ?: null,
    ];

    if ($u['role'] === 'agency') {
      $agencyId = (int)$u['agency_id'];
      $opts['agency_id'] = $agencyId;
    } elseif ($u['role'] === 'admin') {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId > 0) {
        $opts['agency_id'] = $agencyId;
      }
    } else {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId > 0) {
        if (!$this->canAccessAgency($u, $agencyId)) {
          http_response_code(403);
          echo "Forbidden";
          exit;
        }
        $opts['agency_id'] = $agencyId;
      } else {
        $opts['building_ids'] = $this->userBuildingIds($u);
      }
    }

    $agencies = [];
    if (in_array($u['role'], ['admin','finance','bu_head'], true)) {
      $agencies = $this->agenciesForUser($u);
    }

    $rows = [];
    if (class_exists(RelieverPostingRequest::class) && method_exists(RelieverPostingRequest::class, 'list')) {
      $rows = RelieverPostingRequest::list($opts);
      if (!is_array($rows)) {
        $rows = [];
      }
    }

    $this->view('attendance/reliever', [
      'rows' => $rows,
      'status' => $status,
      'agencies' => $agencies,
      'agencyId' => $opts['agency_id'] ?? null,
    ]);
  }

  public function reviewReliever(): void {
    Auth::requireRole('admin','bu_head');

    $u = Auth::user();

    $id = (int)($_POST['id'] ?? 0);
    $action = trim((string)($_POST['action'] ?? ''));
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $status = $_POST['status'] ?? 'pending';
    $agencyIdParam = $_POST['agency_id'] ?? '';

    if ($id <= 0 || !in_array($action, ['approve','decline'], true)) {
      flash_set('error', 'Invalid action.');
      $this->redirect('/attendance/reliever');
      return;
    }

    if (!class_exists(RelieverPostingRequest::class) || !method_exists(RelieverPostingRequest::class, 'find')) {
      flash_set('error', 'Reliever Posting model support is missing.');
      $this->redirect('/attendance/reliever');
      return;
    }

    $row = RelieverPostingRequest::find($id);
    if (!$row) {
      flash_set('error', 'Request not found.');
      $this->redirect('/attendance/reliever');
      return;
    }

    if ($u['role'] === 'bu_head' && !$this->canAccessAgency($u, (int)$row['agency_id'])) {
      flash_set('error', 'Not allowed.');
      $this->redirect('/attendance/reliever');
      return;
    }

    $currentStatus = (string)($row['status'] ?? 'pending');
    if ($currentStatus !== 'pending') {
      flash_set('error', 'This request was already reviewed.');
      $redir = '/attendance/reliever?status='.urlencode($status);
      if ($agencyIdParam !== '') {
        $redir .= '&agency_id='.urlencode((string)$agencyIdParam);
      }
      $this->redirect($redir);
      return;
    }

    if ($action === 'approve') {
      if (method_exists(RelieverPostingRequest::class, 'approve')) {
        RelieverPostingRequest::approve($id, (int)Auth::id(), $remarks);
      }

      AuditLog::log((int)Auth::id(), 'Reliever Posting Approved',
        "Request ID: {$id}\nEmployee ID: {$row['employee_id']}\nReliever Name: {$row['reliever_name']}\nReliever Contact: {$row['reliever_contact']}\nDuty Date: {$row['duty_date']}\nRemarks: {$remarks}"
      );

      flash_set('success', 'Reliever posting request approved.');
    } else {
      if (method_exists(RelieverPostingRequest::class, 'decline')) {
        RelieverPostingRequest::decline($id, (int)Auth::id(), $remarks);
      }

      AuditLog::log((int)Auth::id(), 'Reliever Posting Declined',
        "Request ID: {$id}\nEmployee ID: {$row['employee_id']}\nReliever Name: {$row['reliever_name']}\nReliever Contact: {$row['reliever_contact']}\nDuty Date: {$row['duty_date']}\nRemarks: {$remarks}"
      );

      flash_set('success', 'Reliever posting request declined.');
    }

    $redir = '/attendance/reliever?status='.urlencode($status);
    if ($agencyIdParam !== '') {
      $redir .= '&agency_id='.urlencode((string)$agencyIdParam);
    }
    $this->redirect($redir);
  }

  public function dayoff(): void {
    Auth::requireRole('admin','agency','finance','bu_head');

    $u = Auth::user();
    $status = $_GET['status'] ?? 'pending';
    $agencyId = null;

    $opts = [
      'status' => $status ?: null,
    ];

    if ($u['role'] === 'agency') {
      $agencyId = (int)$u['agency_id'];
      $opts['agency_id'] = $agencyId;
    } elseif ($u['role'] === 'admin') {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId > 0) {
        $opts['agency_id'] = $agencyId;
      }
    } else {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId > 0) {
        if (!$this->canAccessAgency($u, $agencyId)) {
          http_response_code(403);
          echo "Forbidden";
          exit;
        }
        $opts['agency_id'] = $agencyId;
      } else {
        $opts['building_ids'] = $this->userBuildingIds($u);
      }
    }

    $agencies = [];
    if (in_array($u['role'], ['admin','finance','bu_head'], true)) {
      $agencies = $this->agenciesForUser($u);
    }

    $rows = [];
    if (class_exists(ChangeDayOffRequest::class) && method_exists(ChangeDayOffRequest::class, 'list')) {
      $rows = ChangeDayOffRequest::list($opts);
      if (!is_array($rows)) {
        $rows = [];
      }
    }

    $this->view('attendance/dayoff', [
      'rows' => $rows,
      'status' => $status,
      'agencies' => $agencies,
      'agencyId' => $opts['agency_id'] ?? null,
    ]);
  }

  public function reviewDayoff(): void {
    Auth::requireRole('admin','bu_head');

    $u = Auth::user();

    $id = (int)($_POST['id'] ?? 0);
    $action = trim((string)($_POST['action'] ?? ''));
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $status = $_POST['status'] ?? 'pending';
    $agencyIdParam = $_POST['agency_id'] ?? '';

    if ($id <= 0 || !in_array($action, ['approve','decline'], true)) {
      flash_set('error', 'Invalid action.');
      $this->redirect('/attendance/dayoff');
      return;
    }

    if (!class_exists(ChangeDayOffRequest::class) || !method_exists(ChangeDayOffRequest::class, 'find')) {
      flash_set('error', 'Change Day-Off model support is missing.');
      $this->redirect('/attendance/dayoff');
      return;
    }

    $row = ChangeDayOffRequest::find($id);
    if (!$row) {
      flash_set('error', 'Request not found.');
      $this->redirect('/attendance/dayoff');
      return;
    }

    if ($u['role'] === 'bu_head' && !$this->canAccessAgency($u, (int)$row['agency_id'])) {
      flash_set('error', 'Not allowed.');
      $this->redirect('/attendance/dayoff');
      return;
    }

    $currentStatus = (string)($row['status'] ?? 'pending');
    if ($currentStatus !== 'pending') {
      flash_set('error', 'This request was already reviewed.');
      $redir = '/attendance/dayoff?status='.urlencode($status);
      if ($agencyIdParam !== '') {
        $redir .= '&agency_id='.urlencode((string)$agencyIdParam);
      }
      $this->redirect($redir);
      return;
    }

    if ($action === 'approve') {
      if (!class_exists(Employee::class) || !method_exists(Employee::class, 'updateRestDays')) {
        flash_set('error', 'Employee rest-day update support is missing.');
        $this->redirect('/attendance/dayoff');
        return;
      }

      Employee::updateRestDays(
        (int)$row['employee_id'],
        (string)$row['requested_rest_days']
      );

      if (method_exists(ChangeDayOffRequest::class, 'approve')) {
        ChangeDayOffRequest::approve($id, (int)Auth::id(), $remarks);
      }

      AuditLog::log((int)Auth::id(), 'Change Day-Off Approved',
        "Request ID: {$id}\nEmployee ID: {$row['employee_id']}\nFrom: {$row['current_rest_days']}\nTo: {$row['requested_rest_days']}\nEffective Date: {$row['effective_date']}\nRemarks: {$remarks}"
      );

      flash_set('success', 'Change day-off request approved and employee schedule updated.');
    } else {
      if (method_exists(ChangeDayOffRequest::class, 'decline')) {
        ChangeDayOffRequest::decline($id, (int)Auth::id(), $remarks);
      }

      AuditLog::log((int)Auth::id(), 'Change Day-Off Declined',
        "Request ID: {$id}\nEmployee ID: {$row['employee_id']}\nFrom: {$row['current_rest_days']}\nTo: {$row['requested_rest_days']}\nEffective Date: {$row['effective_date']}\nRemarks: {$remarks}"
      );

      flash_set('success', 'Change day-off request declined.');
    }

    $redir = '/attendance/dayoff?status='.urlencode($status);
    if ($agencyIdParam !== '') {
      $redir .= '&agency_id='.urlencode((string)$agencyIdParam);
    }
    $this->redirect($redir);
  }

  public function corrections(): void {
    Auth::requireRole('admin','operator','agency','finance','bu_head');

    $u = Auth::user();
    $from = $_GET['from'] ?? date('Y-m-01');
    $to = $_GET['to'] ?? date('Y-m-d');
    $status = $_GET['status'] ?? 'pending';

    $opts = [
      'status' => $status ?: null,
      'from' => $from,
      'to' => $to,
    ];

    if ($u['role'] === 'operator') {
      $opts['requested_by'] = (int)$u['id'];
    }

    if ($u['role'] === 'agency') {
      $opts['agency_id'] = (int)$u['agency_id'];
    } else {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId > 0) {
        $opts['agency_id'] = $agencyId;
      }
    }

    $agencies = [];
    if (in_array($u['role'], ['admin','finance','bu_head'], true)) {
      $agencies = Agency::all();
    }

    $rows = AttendanceCorrection::list($opts);

    $this->view('attendance/corrections', [
      'rows' => $rows,
      'from' => $from,
      'to' => $to,
      'status' => $status,
      'agencies' => $agencies,
      'agencyId' => $opts['agency_id'] ?? null
    ]);
  }

  public function requestCorrection(): void {
    Auth::requireRole('admin','operator');

    $timesheetId = (int)($_POST['timesheet_id'] ?? 0);
    $employeeId  = (int)($_POST['employee_id'] ?? 0);
    $workDate    = trim($_POST['work_date'] ?? '');
    $proposedIn  = trim($_POST['proposed_time_in'] ?? '');
    $proposedOut = trim($_POST['proposed_time_out'] ?? '');
    $reason      = trim($_POST['reason'] ?? '');

    $from = $_POST['from'] ?? date('Y-m-01');
    $to = $_POST['to'] ?? date('Y-m-d');
    $agencyId = $_POST['agency_id'] ?? '';

    if ($timesheetId <= 0 || $employeeId <= 0 || $workDate === '') {
      flash_set('error','Invalid request.');
      $this->redirect('/attendance/exceptions');
      return;
    }
    if ($proposedIn === '' && $proposedOut === '') {
      flash_set('error','Provide at least one corrected time (IN or OUT).');
      $this->redirect('/attendance/exceptions?from='.urlencode($from).'&to='.urlencode($to).'&agency_id='.urlencode((string)$agencyId));
      return;
    }
    if ($reason === '') {
      flash_set('error','Reason is required.');
      $this->redirect('/attendance/exceptions?from='.urlencode($from).'&to='.urlencode($to).'&agency_id='.urlencode((string)$agencyId));
      return;
    }

    $pdo = DB::pdo();
    $st = $pdo->prepare("SELECT t.id, t.employee_id, t.work_date, t.time_in, t.time_out, e.agency_id
      FROM timesheets t
      JOIN employees e ON e.id=t.employee_id
      WHERE t.id=? AND t.employee_id=? AND t.work_date=?");
    $st->execute([$timesheetId, $employeeId, $workDate]);
    $ts = $st->fetch();

    if (!$ts) {
      flash_set('error','Timesheet not found.');
      $this->redirect('/attendance/exceptions');
      return;
    }

    if ($agencyId !== '' && !$this->canAccessAgency(Auth::user(), (int)$agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $pIn = $proposedIn !== '' ? $this->normalizeDatetimeLocal($proposedIn) : null;
    $pOut = $proposedOut !== '' ? $this->normalizeDatetimeLocal($proposedOut) : null;

    $newId = AttendanceCorrection::create([
      'timesheet_id' => $timesheetId,
      'employee_id' => $employeeId,
      'work_date' => $workDate,
      'original_time_in' => $ts['time_in'],
      'original_time_out' => $ts['time_out'],
      'proposed_time_in' => $pIn,
      'proposed_time_out' => $pOut,
      'reason' => $reason,
      'requested_by' => (int)Auth::id(),
    ]);

    AuditLog::log((int)Auth::id(), 'Attendance Correction Requested',
      "Request ID: {$newId}\nTimesheet ID: {$timesheetId}\nEmployee ID: {$employeeId}\nWork Date: {$workDate}\nProposed IN: ".($pIn ?? '-')."\nProposed OUT: ".($pOut ?? '-')."\nReason: {$reason}"
    );

    flash_set('success','Correction request submitted for admin approval.');
    $this->redirect('/attendance/corrections?status=pending&from='.urlencode($from).'&to='.urlencode($to).'&agency_id='.urlencode((string)$agencyId));
  }

  public function reviewCorrection(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $action = trim($_POST['action'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    $from = $_POST['from'] ?? date('Y-m-01');
    $to = $_POST['to'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'pending';
    $agencyId = $_POST['agency_id'] ?? '';

    if ($id <= 0 || !in_array($action, ['approve','reject'], true)) {
      flash_set('error','Invalid action.');
      $this->redirect('/attendance/corrections');
      return;
    }

    $row = AttendanceCorrection::find($id);
    if (!$row) {
      flash_set('error','Request not found.');
      $this->redirect('/attendance/corrections');
      return;
    }

    if (($row['status'] ?? '') !== 'pending') {
      flash_set('error','This request was already reviewed.');
      $this->redirect('/attendance/corrections?status='.urlencode($status).'&from='.urlencode($from).'&to='.urlencode($to).'&agency_id='.urlencode((string)$agencyId));
      return;
    }

    if ($action === 'reject') {
      AttendanceCorrection::setReviewed($id, 'rejected', (int)Auth::id(), $notes);
      AuditLog::log((int)Auth::id(), 'Attendance Correction Rejected', "Request ID: {$id}\nNotes: {$notes}");
      flash_set('success','Request rejected.');
      $this->redirect('/attendance/corrections?status=pending&from='.urlencode($from).'&to='.urlencode($to).'&agency_id='.urlencode((string)$agencyId));
      return;
    }

    $applied = AttendanceCorrectionService::apply(
      (int)$row['timesheet_id'],
      (int)$row['employee_id'],
      (string)$row['work_date'],
      $row['proposed_time_in'],
      $row['proposed_time_out']
    );

    AttendanceCorrection::setReviewed($id, 'approved', (int)Auth::id(), $notes);
    AttendanceCorrection::markApplied($id, $applied);

    $ts = Timesheet::findById((int)$row['timesheet_id']);
    if ($ts) {
      OvertimeRequest::upsertFromTimesheet($ts);
    }

    AuditLog::log((int)Auth::id(), 'Attendance Correction Approved',
      "Request ID: {$id}\nTimesheet ID: {$row['timesheet_id']}\nEmployee ID: {$row['employee_id']}\nWork Date: {$row['work_date']}\nCorrected IN: ".($applied['time_in'] ?? '-')."\nCorrected OUT: ".($applied['time_out'] ?? '-')
    );

    flash_set('success','Request approved and applied to timesheet.');
    $this->redirect('/attendance/corrections?status=pending&from='.urlencode($from).'&to='.urlencode($to).'&agency_id='.urlencode((string)$agencyId));
  }

  private function normalizeDatetimeLocal(string $v): string {
    $v = trim($v);
    if (strpos($v, 'T') !== false) {
      $v = str_replace('T', ' ', $v);
      if (strlen($v) === 16) $v .= ':00';
    }
    if (strlen($v) === 16) $v .= ':00';
    return $v;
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

  private function canAccessAgency(array $user, int $agencyId): bool {
    $role = $user['role'] ?? '';

    if ($role === 'admin') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if (!in_array($role, ['operator', 'finance', 'bu_head'], true)) {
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

  private function agenciesForUser(array $user): array {
    $role = $user['role'] ?? '';

    if ($role === 'admin') {
      return Agency::all();
    }

    if (in_array($role, ['operator','finance','bu_head'], true)) {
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
}