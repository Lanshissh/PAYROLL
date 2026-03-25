<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\Agency;
use App\Models\PayrollApproval;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use App\Services\ExportService;
use App\Services\PayrollCalculator;

final class PayrollController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operator','agency','finance','bu_head');

    $u = Auth::user();
    $agencyId = ($u['role'] === 'agency') ? (int)$u['agency_id'] : null;
    $buildingIds = $this->userBuildingIds($u);

    $runs = PayrollRun::all($agencyId, $u['role'], $buildingIds);

    $agencies = [];
    if (in_array($u['role'], ['admin','operator'], true)) {
      $agencies = Agency::all();
    }

    $this->view('payroll/index', [
      'runs' => $runs,
      'agencies' => $agencies,
    ]);
  }

  public function create(): void {
    Auth::requireRole('admin','operator');
    $this->redirect('/payroll');
  }

  public function store(): void {
    Auth::requireRole('admin','operator');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $from = $_POST['cutoff_start'] ?? '';
    $to   = $_POST['cutoff_end'] ?? '';

    if ($agencyId <= 0 || $from === '' || $to === '') {
      flash_set('error','Please fill required fields.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $runId = PayrollRun::create([
      'agency_id'     => $agencyId,
      'cutoff_start'  => $from,
      'cutoff_end'    => $to,
      'created_by'    => (int)Auth::id(),
    ]);

    PayrollItem::deleteByRun($runId);
    $items = PayrollCalculator::computeForAgency($agencyId, $from, $to);

    $items = $this->applyApprovedOvertime($items, $from, $to);

    PayrollItem::insertMany($runId, $items);

    AuditLog::log((int)Auth::id(), 'Payroll Run Created',
      "Run ID: {$runId}\nAgency ID: {$agencyId}\nCutoff: {$from} to {$to}"
    );

    flash_set('success','Payroll run created (draft).');
    $this->redirect('/payroll/show?id='.$runId);
  }

  public function show(): void {
    Auth::requireRole('admin','operator','agency','finance','bu_head');

    $id = (int)($_GET['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $items = PayrollItem::byRun($id);
    $approval = PayrollApproval::findByRun($id);

    $summary = [
      'employees'   => 0,
      'days'        => 0,
      'hours'       => 0.0,
      'late_min'    => 0,
      'ut_min'      => 0,
      'ot_min'      => 0,
      'nd_min'      => 0,
      'base'        => 0.0,
      'holiday'     => 0.0,
      'ot_pay'      => 0.0,
      'nd_pay'      => 0.0,
      'adjustments' => 0.0,
      'gross'       => 0.0,
    ];

    foreach ($items as $it) {
      $summary['employees']   += 1;
      $summary['days']        += (int)($it['days_present'] ?? 0);
      $summary['hours']       += (float)($it['hours_worked'] ?? 0);
      $summary['late_min']    += (int)($it['late_minutes'] ?? 0);
      $summary['ut_min']      += (int)($it['ut_minutes'] ?? 0);
      $summary['ot_min']      += (int)($it['ot_minutes'] ?? 0);
      $summary['nd_min']      += (int)($it['nd_minutes'] ?? 0);
      $summary['base']        += (float)($it['base_pay'] ?? 0);
      $summary['holiday']     += (float)($it['holiday_pay'] ?? 0);
      $summary['ot_pay']      += (float)($it['ot_pay'] ?? 0);
      $summary['nd_pay']      += (float)($it['nd_pay'] ?? 0);
      $summary['adjustments'] += (float)($it['adjustments'] ?? 0);
      $summary['gross']       += (float)($it['gross_pay'] ?? 0);
    }

    foreach (['hours','base','holiday','ot_pay','nd_pay','adjustments','gross'] as $k) {
      $summary[$k] = round((float)$summary[$k], 2);
    }

    $this->view('payroll/view', [
      'run' => $run,
      'items' => $items,
      'approval' => $approval,
      'summary' => $summary,
    ]);
  }

  public function submit(): void {
    Auth::requireRole('admin','operator');

    $id = (int)($_POST['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if (($run['status'] ?? '') !== 'draft') {
      flash_set('error','Only draft payroll runs can be submitted.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollRun::setStatus($id,'submitted');
    PayrollApproval::upsert([
      'payroll_run_id' => $id,
      'submitted_by'   => (int)Auth::id(),
      'submitted_at'   => date('Y-m-d H:i:s'),
    ]);

    AuditLog::log((int)Auth::id(), 'Payroll Submitted',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])."\nCutoff: ".$run['cutoff_start']." to ".$run['cutoff_end']
    );

    flash_set('success','Submitted to BU Head for acknowledgment.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function buHeadReceive(): void {
    Auth::requireRole('bu_head','admin');

    $id = (int)($_POST['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if (($run['status'] ?? '') !== 'submitted') {
      flash_set('error','Only submitted payroll runs can be marked as received by BU Head.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    $approval = PayrollApproval::findByRun($id);
    if ($approval && !empty($approval['bu_head_received_at'])) {
      flash_set('error','This payroll run was already marked as received by BU Head.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollApproval::upsert([
      'payroll_run_id'      => $id,
      'bu_head_received_by' => (int)Auth::id(),
      'bu_head_received_at' => date('Y-m-d H:i:s'),
    ]);

    AuditLog::log((int)Auth::id(), 'Payroll BU Head Received',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])
    );

    flash_set('success','BU Head marked as received.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function agencyReceive(): void {
    Auth::requireRole('agency','admin');

    $id = (int)($_POST['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if (($run['status'] ?? '') !== 'submitted') {
      flash_set('error','Only submitted payroll runs can be marked as received.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    $approval = PayrollApproval::findByRun($id);

    if (!$approval || empty($approval['bu_head_received_at'])) {
      flash_set('error','Agency cannot acknowledge yet. BU Head must receive the payroll run first.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!empty($approval['agency_received_at'])) {
      flash_set('error','This payroll run was already marked as received by agency.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollApproval::upsert([
      'payroll_run_id'      => $id,
      'agency_received_by'  => (int)Auth::id(),
      'agency_received_at'  => date('Y-m-d H:i:s'),
    ]);

    AuditLog::log((int)Auth::id(), 'Payroll Agency Received',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])
    );

    flash_set('success','Agency marked as received.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function financeAcknowledge(): void {
    Auth::requireRole('finance','admin');

    $id = (int)($_POST['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if (($run['status'] ?? '') !== 'submitted') {
      flash_set('error','Only submitted payroll runs can be acknowledged by finance.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    $approval = PayrollApproval::findByRun($id);
    if (!$approval || empty($approval['agency_received_at'])) {
      flash_set('error','Finance cannot acknowledge yet. Agency must receive the payroll run first.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!empty($approval['finance_ack_at'])) {
      flash_set('error','This payroll run was already acknowledged by finance.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollApproval::upsert([
      'payroll_run_id' => $id,
      'finance_ack_by' => (int)Auth::id(),
      'finance_ack_at' => date('Y-m-d H:i:s'),
    ]);

    AuditLog::log((int)Auth::id(), 'Payroll Finance Acknowledged',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])
    );

    flash_set('success','Finance acknowledged.');
    $this->redirect('/payroll/show?id='.$id);
  }

  public function finalize(): void {
    Auth::requireRole('finance','admin');

    $id = (int)($_POST['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      flash_set('error','Not found.');
      $this->redirect('/payroll');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if (($run['status'] ?? '') === 'finalized') {
      flash_set('error','This payroll run is already finalized.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (($run['status'] ?? '') !== 'submitted') {
      flash_set('error','Only submitted payroll runs can be finalized.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    $approval = PayrollApproval::findByRun($id);
    if (!$approval || empty($approval['finance_ack_at'])) {
      flash_set('error','Cannot finalize yet. Finance must acknowledge the payroll run first.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    if (!empty($approval['finalized_at'])) {
      flash_set('error','This payroll run was already finalized.');
      $this->redirect('/payroll/show?id='.$id);
      return;
    }

    PayrollRun::setStatus($id,'finalized');
    PayrollApproval::upsert([
      'payroll_run_id' => $id,
      'finalized_by'   => (int)Auth::id(),
      'finalized_at'   => date('Y-m-d H:i:s'),
    ]);

    AuditLog::log((int)Auth::id(), 'Payroll Finalized',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])."\nCutoff: ".$run['cutoff_start']." to ".$run['cutoff_end']
    );

    flash_set('success','Payroll finalized.');
    $this->redirect('/payroll/show?id='.$id);
  }

  private function applyApprovedOvertime(array $items, string $from, string $to): array {
    foreach ($items as &$it) {
      $empId = (int)($it['employee_id'] ?? 0);
      if ($empId <= 0) {
        continue;
      }

      $approved = OvertimeRequest::approvedMinutesForEmployeeRange($empId, $from, $to);

      $oldMinutes = (int)($it['ot_minutes'] ?? 0);
      $oldPay = (float)($it['ot_pay'] ?? 0);

      $perMinute = 0.0;
      if ($oldMinutes > 0) {
        $perMinute = $oldPay / $oldMinutes;
      }

      $newPay = ($perMinute > 0 && $approved > 0) ? round($perMinute * $approved, 2) : 0.00;

      $it['ot_minutes'] = $approved;
      $it['ot_pay'] = $newPay;

      $base = (float)($it['base_pay'] ?? 0);
      $hol  = (float)($it['holiday_pay'] ?? 0);
      $nd   = (float)($it['nd_pay'] ?? 0);
      $adj  = (float)($it['adjustments'] ?? 0);

      $it['gross_pay'] = round($base + $hol + $newPay + $nd + $adj, 2);
    }
    unset($it);

    return $items;
  }

  public function exportCsv(): void {
    Auth::requireRole('admin','operator','agency','finance','bu_head');

    $id = (int)($_GET['id'] ?? 0);
    $run = PayrollRun::find($id);
    if (!$run) {
      http_response_code(404);
      echo "Not found";
      exit;
    }

    $u = Auth::user();
    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $items = PayrollItem::byRun($id);

    AuditLog::log((int)Auth::id(), 'Payroll Export CSV',
      "Run ID: {$id}\nAgency ID: ".((int)$run['agency_id'])
    );

    $header = ['Employee No','Name','Position','Days Present','Hours Worked','Late(min)','UT(min)','OT(min)','ND(min)','Base Pay','Holiday Pay','OT Pay','ND Pay','Adjustments','Gross Pay'];
    $rows = [];
    foreach ($items as $it) {
      $rows[] = [
        $it['employee_no'],
        $it['last_name'].', '.$it['first_name'],
        $it['position'],
        $it['days_present'],
        $it['hours_worked'],
        $it['late_minutes'],
        $it['ut_minutes'],
        $it['ot_minutes'],
        $it['nd_minutes'],
        $it['base_pay'],
        $it['holiday_pay'],
        $it['ot_pay'],
        $it['nd_pay'],
        $it['adjustments'],
        $it['gross_pay'],
      ];
    }

    $csv = ExportService::csv($header, $rows);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="payroll_run_'.$id.'.csv"');
    echo $csv;
    exit;
  }

  public function payslip(): void {
    Auth::requireRole('admin','operator','agency','finance','employee','bu_head');

    $runId = (int)($_GET['id'] ?? 0);

    $u = Auth::user();
    $role = $u['role'] ?? '';

    if ($role === 'employee') {
      $empId = isset($u['employee_id']) && $u['employee_id'] !== null ? (int)$u['employee_id'] : 0;

      if ($runId <= 0 || $empId <= 0) {
        flash_set('error', 'Your employee portal account is not linked to an employee record.');
        $this->redirect('/employee');
        return;
      }
    } else {
      $empId = (int)($_GET['emp'] ?? 0);

      if ($runId <= 0 || $empId <= 0) {
        flash_set('error', 'Invalid payslip request.');
        $this->redirect('/payroll');
        return;
      }
    }

    $run = PayrollRun::find($runId);
    if (!$run) {
      flash_set('error', 'Payroll run not found.');
      $this->redirect($role === 'employee' ? '/employee/payslips' : '/payroll');
      return;
    }

    if (!$this->canAccessRun($u, $run)) {
      http_response_code(403);
      echo 'Forbidden';
      exit;
    }

    $item = PayrollItem::findByRunAndEmployee($runId, $empId);
    if (!$item) {
      flash_set('error', 'Payslip not found for this employee.');
      $this->redirect($role === 'employee' ? '/employee/payslips' : ('/payroll/show?id=' . $runId));
      return;
    }

    AuditLog::log((int)Auth::id(), 'Payslip Viewed',
      "Run ID: {$runId}\nEmployee ID: {$empId}\nAgency ID: " . ((int)$run['agency_id'])
    );

    $this->view('payroll/payslip', [
      'run' => $run,
      'item' => $item,
    ]);
  }

  private function canAccessRun(array $user, array $run): bool {
    $role = $user['role'] ?? '';

    if ($role === 'admin') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === (int)($run['agency_id'] ?? 0);
    }

    if (in_array($role, ['operator', 'finance', 'bu_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      $runBuildingId = (int)($run['building_id'] ?? 0);
      return $runBuildingId > 0 && in_array($runBuildingId, $buildingIds, true);
    }

    return false;
  }

  private function canAccessAgency(array $user, int $agencyId): bool {
    $role = $user['role'] ?? '';

    if ($role === 'admin') {
      return true;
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
}