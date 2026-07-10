<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\Agency;
use App\Models\Notification;
use App\Models\PositionApprovalRequest;
use RuntimeException;

final class PositionController extends BaseController {

  public function index(): void {
    Auth::requireRole('finance', 'finance_supervisor', 'admin', 'agency');
    PositionApprovalRequest::ensureRequestTable();

    $user = Auth::user();
    $isAgency = strtolower((string)($user['role'] ?? '')) === 'agency';
    $selectedAgencyId = $isAgency ? (int)($user['agency_id'] ?? 0) : (int)($_GET['agency_id'] ?? 0);
    if ($selectedAgencyId <= 0) {
      $selectedAgencyId = null;
    }

    $selectedId = (int)($_GET['id'] ?? 0);
    $position = $selectedId > 0 ? PositionApprovalRequest::findPosition($selectedId) : null;

    $this->view('position/index', [
      'title' => 'Position / Designation',
      'profiles' => PositionApprovalRequest::activePositions($selectedAgencyId),
      'inactiveProfiles' => $isAgency ? [] : PositionApprovalRequest::inactivePositions($selectedAgencyId),
      'position' => $position,
      'multiplierProfiles' => PositionApprovalRequest::activeMultiplierProfiles(),
      'positionRequests' => $isAgency ? [] : PositionApprovalRequest::requests(),
      'isAgencyView' => $isAgency,
      'agencies' => Agency::all(),
      'selectedAgencyId' => $selectedAgencyId,
      'hideHeaderAgencyPicker' => true,
      'headerFilter' => $isAgency ? [] : [
        'modal' => 'positionAgencyFilterModal',
        'label' => 'Filter',
        'active' => $selectedAgencyId !== null,
        'count' => $selectedAgencyId !== null ? 1 : 0,
      ],
    ]);
  }

  public function save(): void {
    Auth::requireRole('finance');
    PositionApprovalRequest::ensureRequestTable();

    $id = (int)($_POST['id'] ?? 0);
    $positionName = trim((string)($_POST['position_name'] ?? ''));
    $ratesDescription = trim((string)($_POST['rates_description'] ?? ''));
    $monthlySalary = (float)($_POST['monthly_salary'] ?? 0);
    $monthlyNoOfDays = (float)($_POST['monthly_no_of_days'] ?? 0);
    $multiplierProfileId = (int)($_POST['multiplier_profile_id'] ?? 0);
    $sourceRequestId = (int)($_POST['source_request_id'] ?? 0);
    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $redirectPath = '/position';

    if ($positionName === '') {
      flash_set('error', 'Position / Designation is required.');
      $this->redirect($redirectPath);
      return;
    }

    if ($monthlySalary < 0 || $monthlyNoOfDays <= 0) {
      flash_set('error', 'Monthly Salary and Monthly No. of Days must be valid.');
      $this->redirect($redirectPath);
      return;
    }

    if ($multiplierProfileId <= 0 || !PositionApprovalRequest::multiplierExists($multiplierProfileId)) {
      flash_set('error', 'Please select a valid multiplier profile.');
      $this->redirect($redirectPath);
      return;
    }

    $dailyRate = 0.00;
    $hourlyRate = 0.00;

    if ($monthlySalary > 0 && $monthlyNoOfDays > 0) {
      $dailyRate = $monthlySalary / $monthlyNoOfDays;
      $hourlyRate = $dailyRate / 8;
    }

    try {
      $requestId = PositionApprovalRequest::saveRequest([
        'id' => $id,
        'position_name' => $positionName,
        'rates_description' => $ratesDescription,
        'monthly_salary' => $monthlySalary,
        'monthly_no_of_days' => $monthlyNoOfDays,
        'daily_rate' => $dailyRate,
        'hourly_rate' => $hourlyRate,
        'multiplier_profile_id' => $multiplierProfileId,
        'agency_id' => $agencyId,
        'submitted_by' => (int)Auth::id(),
        'source_request_id' => $sourceRequestId,
      ]);
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect($redirectPath);
      return;
    }

    $action = $id > 0 ? 'update' : 'create';
    AuditLog::log(
      (int)Auth::id(),
      'Position Submitted',
      "Action: {$action}\nAgency ID: {$agencyId}\nPosition: {$positionName}\nRates Description: {$ratesDescription}\nMonthly Salary: {$monthlySalary}\nMonthly No. of Days: {$monthlyNoOfDays}\nDaily Rate: " . round($dailyRate, 2) . "\nHourly Rate: " . round($hourlyRate, 2) . "\nMultiplier Profile ID: {$multiplierProfileId}"
    );

    $this->notifyPositionReviewers(
      'payroll_position_submitted',
      'Position Waiting for Approval',
      "Finance submitted position request #{$requestId}: {$positionName}.",
      '/position'
    );

    flash_set('success', 'Position / designation change submitted for Finance Supervisor approval.');
    $this->redirect($redirectPath);
  }

  public function delete(): void {
    Auth::requireRole('finance');
    PositionApprovalRequest::ensureRequestTable();

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Position / designation was not found.');
      $this->redirect('/position');
      return;
    }

    $position = PositionApprovalRequest::findPosition($id);
    if (!$position) {
      flash_set('error', 'Position / designation was not found.');
      $this->redirect('/position');
      return;
    }

    try {
      $requestId = PositionApprovalRequest::inactiveRequest($id, (int)Auth::id());
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/position');
      return;
    }

    AuditLog::log(
      (int)Auth::id(),
      'Position Inactive Submitted',
      "Position: " . (string)($position['position_name'] ?? '-') . "\nPosition ID: {$id}"
    );

    $this->notifyPositionReviewers(
      'payroll_position_inactive_submitted',
      'Position Inactive Waiting for Approval',
      'Finance submitted position inactive request #' . $requestId . ': ' . (string)($position['position_name'] ?? 'Position') . '.',
      '/position'
    );

    flash_set('success', 'Position / designation inactive request submitted for Finance Supervisor approval.');
    $this->redirect('/position');
  }

  public function approve(): void {
    Auth::requireRole('finance_supervisor');
    PositionApprovalRequest::ensureRequestTable();

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid position approval request.');
      $this->redirect('/position');
      return;
    }

    try {
      $request = PositionApprovalRequest::approveRequest($id, (int)Auth::id());
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/position');
      return;
    }

    AuditLog::log(
      (int)Auth::id(),
      'Position Approved',
      "Request ID: {$id}\nAction: " . (string)($request['action'] ?? '-') . "\nPosition: " . (string)($request['position_name'] ?? '-')
    );

    $this->notifyPositionSubmitter(
      $request,
      'payroll_position_approved',
      'Position Approved',
      'Finance Supervisor approved position request #' . $id . ': ' . (string)($request['position_name'] ?? 'Position') . '.'
    );
    $this->notifyPositionAgencyUsers(
      'payroll_position_updated',
      'Position / Designation Updated',
      'A position/designation update was approved: ' . (string)($request['position_name'] ?? 'Position') . '.'
    );

    flash_set('success', 'Position / designation change approved and applied.');
    $this->redirect('/position');
  }

  public function reject(): void {
    Auth::requireRole('finance_supervisor');
    PositionApprovalRequest::ensureRequestTable();

    $id = (int)($_POST['id'] ?? 0);
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    if ($id <= 0) {
      flash_set('error', 'Invalid position approval request.');
      $this->redirect('/position');
      return;
    }

    if ($remarks === '') {
      flash_set('error', 'Please enter a rejection reason before rejecting the position request.');
      $this->redirect('/position');
      return;
    }

    try {
      $request = PositionApprovalRequest::rejectRequest($id, (int)Auth::id(), $remarks);
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/position');
      return;
    }

    AuditLog::log(
      (int)Auth::id(),
      'Position Rejected',
      "Request ID: {$id}\nAction: " . (string)($request['action'] ?? '-') . "\nPosition: " . (string)($request['position_name'] ?? '-') . "\nRemarks: {$remarks}"
    );

    $message = 'Finance Supervisor rejected position request #' . $id . ': ' . (string)($request['position_name'] ?? 'Position') . '.';
    if ($remarks !== '') {
      $message .= ' Remarks: ' . $remarks;
    }

    $this->notifyPositionSubmitter(
      $request,
      'payroll_position_rejected',
      'Position Rejected',
      $message
    );

    flash_set('success', 'Position / designation change rejected.');
    $this->redirect('/position');
  }

  private function notifyPositionReviewers(string $type, string $title, string $message, string $linkUrl): void {
    $recipientIds = Notification::recipientIds([], null, ['finance_supervisor'], [], [(int)Auth::id()]);

    Notification::notifyUsers($recipientIds, [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => $linkUrl,
    ]);
  }

  private function notifyPositionSubmitter(array $request, string $type, string $title, string $message): void {
    $submittedBy = (int)($request['submitted_by'] ?? 0);
    if ($submittedBy <= 0) {
      return;
    }

    Notification::notifyUsers([$submittedBy], [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => '/position',
    ]);
  }

  private function notifyPositionAgencyUsers(string $type, string $title, string $message): void {
    $recipientIds = Notification::recipientIds([], null, ['agency'], [], [(int)Auth::id()]);

    Notification::notifyUsers($recipientIds, [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => '/position',
    ]);
  }
}
