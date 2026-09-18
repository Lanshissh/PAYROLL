<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\Agency;
use App\Models\Notification;
use App\Models\PositionApprovalRequest;
use App\Services\PayrollCalculator;
use RuntimeException;

final class PositionController extends BaseController {

  public function index(): void {
    Auth::requireRole('finance', 'finance_supervisor', 'admin', 'agency');
    PositionApprovalRequest::ensureRequestTable();

    $user = Auth::user();
    $isAgency = strtolower((string)($user['role'] ?? '')) === 'agency';
    $visibleAgencies = $this->visibleAgenciesForUser($user);
    $visibleAgencyIds = $this->agencyIds($visibleAgencies);
    $selectedAgencyId = $isAgency ? (int)($user['agency_id'] ?? 0) : (int)($_GET['agency_id'] ?? 0);
    if ($selectedAgencyId <= 0) {
      $selectedAgencyId = null;
    }
    if ($selectedAgencyId !== null && !in_array($selectedAgencyId, $visibleAgencyIds, true)) {
      $selectedAgencyId = null;
    }
    if (!$this->isAdminUser($user) && $selectedAgencyId === null && count($visibleAgencyIds) === 1) {
      $selectedAgencyId = (int)$visibleAgencyIds[0];
    }

    $selectedId = (int)($_GET['id'] ?? 0);
    $position = $selectedId > 0 ? PositionApprovalRequest::findPosition($selectedId) : null;
    if ($position && !$this->userCanAccessAgency($user, (int)($position['agency_id'] ?? 0))) {
      $position = null;
    }

    $profiles = $this->filterRowsByVisibleAgencies(
      PositionApprovalRequest::activePositions($selectedAgencyId),
      $user,
      $visibleAgencyIds
    );
    $inactiveProfiles = $isAgency ? [] : $this->filterRowsByVisibleAgencies(
      PositionApprovalRequest::inactivePositions($selectedAgencyId),
      $user,
      $visibleAgencyIds
    );
    $positionRequests = $isAgency ? [] : $this->filterRowsByVisibleAgencies(
      PositionApprovalRequest::requests(),
      $user,
      $visibleAgencyIds
    );
    $rateYear = (int)date('Y');
    $annualWorkingDays = PayrollCalculator::annualWorkingDaysForYear($rateYear);

    $this->view('position/index', [
      'title' => 'Position / Designation',
      'profiles' => $profiles,
      'inactiveProfiles' => $inactiveProfiles,
      'position' => $position,
      'multiplierProfiles' => PositionApprovalRequest::activeMultiplierProfiles(),
      'positionRequests' => $positionRequests,
      'isAgencyView' => $isAgency,
      'agencies' => $visibleAgencies,
      'selectedAgencyId' => $selectedAgencyId,
      'rateYear' => $rateYear,
      'annualWorkingDays' => $annualWorkingDays,
      'monthlyEquivalentDays' => $annualWorkingDays / 12.0,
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
    $shiftType = strtolower(trim((string)($_POST['shift_type'] ?? 'day')));
    $ratesDescription = trim((string)($_POST['rates_description'] ?? ''));
    $monthlySalary = (float)($_POST['monthly_salary'] ?? 0);
    $regularHoursPerDay = (float)($_POST['regular_hours_per_day'] ?? 0);
    $autoDeductUnpaidBreak = (int)($_POST['auto_deduct_unpaid_break'] ?? 0) === 1;
    $compressedWorkweek = (int)($_POST['compressed_workweek'] ?? 0) === 1;
    $multiplierProfileId = (int)($_POST['multiplier_profile_id'] ?? 0);
    $sourceRequestId = (int)($_POST['source_request_id'] ?? 0);
    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $redirectPath = '/position';
    $user = Auth::user();

    if ($positionName === '') {
      flash_set('error', 'Position / Designation is required.');
      $this->redirect($redirectPath);
      return;
    }

    if (!in_array($shiftType, ['day', 'night'], true)) {
      flash_set('error', 'Please select Day Shift or Night Shift.');
      $this->redirect($redirectPath);
      return;
    }

    if ($monthlySalary < 0 || $regularHoursPerDay <= 0 || $regularHoursPerDay > 24) {
      flash_set('error', 'Monthly Salary and Regular Hours per Day must be valid.');
      $this->redirect($redirectPath);
      return;
    }

    if ($multiplierProfileId <= 0 || !PositionApprovalRequest::multiplierExists($multiplierProfileId)) {
      flash_set('error', 'Please select a valid multiplier profile.');
      $this->redirect($redirectPath);
      return;
    }

    if (!$this->userCanAccessAgency($user, $agencyId)) {
      flash_set('error', 'You can only submit positions for agencies assigned to your building.');
      $this->redirect($redirectPath);
      return;
    }

    if ($id > 0) {
      $targetPosition = PositionApprovalRequest::findPosition($id);
      if (!$targetPosition || !$this->userCanAccessAgency($user, (int)($targetPosition['agency_id'] ?? 0))) {
        flash_set('error', 'Position / designation was not found in your assigned agency scope.');
        $this->redirect($redirectPath);
        return;
      }
    }

    $rateYear = (int)date('Y');
    $baseRates = PayrollCalculator::calculateBaseRates($monthlySalary, $regularHoursPerDay, $rateYear);
    $annualWorkingDays = (int)$baseRates['annual_working_days'];
    $monthlyNoOfDays = (float)$baseRates['monthly_no_of_days'];
    $dailyRate = (float)$baseRates['daily_rate'];
    $hourlyRate = (float)$baseRates['hourly_rate'];

    try {
      $requestId = PositionApprovalRequest::saveRequest([
        'id' => $id,
        'position_name' => $positionName,
        'shift_type' => $shiftType,
        'rates_description' => $ratesDescription,
        'monthly_salary' => $monthlySalary,
        'monthly_no_of_days' => $monthlyNoOfDays,
        'regular_hours_per_day' => $regularHoursPerDay,
        'auto_deduct_unpaid_break' => $autoDeductUnpaidBreak ? 1 : 0,
        'compressed_workweek' => $compressedWorkweek ? 1 : 0,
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
      "Action: {$action}\nAgency ID: {$agencyId}\nPosition: {$positionName}\nShift: " . ucfirst($shiftType) . " Shift\nRates Description: {$ratesDescription}\nMonthly Salary: {$monthlySalary}\nRate Year: {$rateYear}\nAnnual Working Days: {$annualWorkingDays}\nRegular Hours per Day: {$regularHoursPerDay}\nAutomatic Unpaid Break: " . ($autoDeductUnpaidBreak ? 'Yes' : 'No') . "\nCompressed Workweek: " . ($compressedWorkweek ? 'Yes' : 'No') . "\nDaily Rate: " . round($dailyRate, 2) . "\nHourly Rate: " . round($hourlyRate, 2) . "\nMultiplier Profile ID: {$multiplierProfileId}"
    );

    $this->notifyPositionReviewers(
      $agencyId,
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

    if (!$this->userCanAccessAgency(Auth::user(), (int)($position['agency_id'] ?? 0))) {
      flash_set('error', 'Position / designation was not found in your assigned agency scope.');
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
      (int)($position['agency_id'] ?? 0),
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

    $pendingRequest = PositionApprovalRequest::findRequest($id);
    if (!$pendingRequest || !$this->userCanAccessAgency(Auth::user(), (int)($pendingRequest['agency_id'] ?? 0))) {
      flash_set('error', 'Position approval request was not found in your assigned agency scope.');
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
      (int)($request['agency_id'] ?? 0),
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

    $pendingRequest = PositionApprovalRequest::findRequest($id);
    if (!$pendingRequest || !$this->userCanAccessAgency(Auth::user(), (int)($pendingRequest['agency_id'] ?? 0))) {
      flash_set('error', 'Position approval request was not found in your assigned agency scope.');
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

  private function notifyPositionReviewers(int $agencyId, string $type, string $title, string $message, string $linkUrl): void {
    $recipientIds = Notification::recipientIds(['finance_supervisor'], $agencyId > 0 ? $agencyId : null, [], [], [(int)Auth::id()]);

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

  private function notifyPositionAgencyUsers(int $agencyId, string $type, string $title, string $message): void {
    if ($agencyId <= 0) {
      return;
    }

    $recipientIds = Notification::recipientIds(['agency'], $agencyId, [], [], [(int)Auth::id()]);

    Notification::notifyUsers($recipientIds, [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => '/position',
    ]);
  }

  private function visibleAgenciesForUser(array $user): array {
    $agencies = Agency::all();
    if ($this->isAdminUser($user)) {
      return $agencies;
    }

    $role = strtolower((string)($user['role'] ?? ''));
    if ($role === 'agency') {
      $agencyId = (int)($user['agency_id'] ?? 0);
      return array_values(array_filter(
        $agencies,
        static fn(array $agency): bool => (int)($agency['id'] ?? 0) === $agencyId
      ));
    }

    $buildingIds = $this->userBuildingIds($user);
    if (empty($buildingIds)) {
      return [];
    }

    return array_values(array_filter(
      $agencies,
      static fn(array $agency): bool => Agency::overlapsBuildings($agency, $buildingIds)
    ));
  }

  private function agencyIds(array $agencies): array {
    return array_values(array_unique(array_filter(
      array_map(static fn(array $agency): int => (int)($agency['id'] ?? 0), $agencies),
      static fn(int $id): bool => $id > 0
    )));
  }

  private function filterRowsByVisibleAgencies(array $rows, array $user, array $visibleAgencyIds): array {
    if ($this->isAdminUser($user)) {
      return $rows;
    }

    $visibleLookup = array_flip($visibleAgencyIds);
    return array_values(array_filter(
      $rows,
      static fn(array $row): bool => isset($visibleLookup[(int)($row['agency_id'] ?? 0)])
    ));
  }

  private function userCanAccessAgency(array $user, int $agencyId): bool {
    if ($agencyId <= 0) {
      return false;
    }

    if ($this->isAdminUser($user)) {
      return true;
    }

    $role = strtolower((string)($user['role'] ?? ''));
    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    $agency = Agency::find($agencyId);
    if (!$agency) {
      return false;
    }

    return Agency::overlapsBuildings($agency, $this->userBuildingIds($user));
  }

  private function userBuildingIds(array $user): array {
    $ids = [];

    if (isset($user['building_ids']) && is_array($user['building_ids'])) {
      foreach ($user['building_ids'] as $buildingId) {
        $buildingId = (int)$buildingId;
        if ($buildingId > 0) {
          $ids[] = $buildingId;
        }
      }
    }

    $singleBuildingId = (int)($user['building_id'] ?? 0);
    if ($singleBuildingId > 0) {
      $ids[] = $singleBuildingId;
    }

    $csv = trim((string)($user['building_ids_csv'] ?? ''));
    if ($csv !== '') {
      foreach (explode(',', $csv) as $value) {
        $buildingId = (int)trim($value);
        if ($buildingId > 0) {
          $ids[] = $buildingId;
        }
      }
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
    sort($ids);

    return $ids;
  }

  private function isAdminUser(array $user): bool {
    return strtolower((string)($user['role'] ?? '')) === 'admin';
  }
}
