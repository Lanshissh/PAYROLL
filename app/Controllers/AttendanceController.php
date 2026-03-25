<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\AttendanceLog;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\Agency;
use App\Models\Timesheet;
use App\Models\OvertimeRequest;
use App\Services\AttendanceCorrectionService;
use App\Services\TimesheetService;
use App\Services\ZK\ZKService;

final class AttendanceController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator','agency','finance');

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

    flash_set('success', "Timesheets generated: {$res['generated']} (employees: {$res['employees']}). OT synced: {$syncedOt}.");
    $this->redirect('/attendance?from='.urlencode($from).'&to='.urlencode($to));
  }

  public function exceptions(): void {
    Auth::requireRole('admin','operator','agency','finance');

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
    if (in_array($u['role'], ['admin','operator','finance'], true)) {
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
    } elseif (in_array($u['role'], ['operator','finance'], true)) {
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
    Auth::requireRole('admin','operator','agency','finance');

    $u = Auth::user();
    $from = $_GET['from'] ?? date('Y-m-01');
    $to = $_GET['to'] ?? date('Y-m-d');
    $status = $_GET['status'] ?? 'pending';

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
    if (in_array($u['role'], ['admin','finance','operator'], true)) {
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

    flash_set('success', "OT synced from timesheets: {$synced}");
    $this->redirect('/attendance/overtime?from='.urlencode($from).'&to='.urlencode($to).'&status=pending&agency_id='.urlencode((string)$agencyId));
  }

  public function reviewOvertime(): void {
    Auth::requireRole('admin','agency');

    $u = Auth::user();

    $id = (int)($_POST['id'] ?? 0);
    $action = trim($_POST['action'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    $from = $_POST['from'] ?? date('Y-m-01');
    $to = $_POST['to'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'pending';
    $agencyIdParam = $_POST['agency_id'] ?? '';

    if ($id <= 0 || !in_array($action, ['approve','decline'], true)) {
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

    if ($action === 'approve') {
      OvertimeRequest::approve($id, (int)Auth::id(), $remarks);
      AuditLog::log((int)Auth::id(), 'Overtime Approved', "OT ID: {$id}\nTimesheet ID: {$row['timesheet_id']}\nEmployee ID: {$row['employee_id']}\nDate: {$row['work_date']}\nMinutes OT: {$row['minutes_ot']}\nRemarks: {$remarks}");
      flash_set('success','OT approved for payment.');
    } else {
      OvertimeRequest::decline($id, (int)Auth::id(), $remarks);
      AuditLog::log((int)Auth::id(), 'Overtime Declined', "OT ID: {$id}\nTimesheet ID: {$row['timesheet_id']}\nEmployee ID: {$row['employee_id']}\nDate: {$row['work_date']}\nMinutes OT: {$row['minutes_ot']}\nRemarks: {$remarks}");
      flash_set('success','OT declined (not payable).');
    }

    $redir = '/attendance/overtime?status='.urlencode($status).'&from='.urlencode($from).'&to='.urlencode($to);
    if ($u['role'] !== 'agency' && $agencyIdParam !== '') {
      $redir .= '&agency_id='.urlencode((string)$agencyIdParam);
    }
    $this->redirect($redir);
  }

  public function corrections(): void {
    Auth::requireRole('admin','operator','agency','finance');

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
    if (in_array($u['role'], ['admin','finance'], true)) {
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

    if (!in_array($role, ['operator', 'finance'], true)) {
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

    if (in_array($role, ['operator','finance'], true)) {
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