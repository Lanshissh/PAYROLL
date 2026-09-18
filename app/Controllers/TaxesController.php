<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\TaxSetting;
use RuntimeException;

final class TaxesController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin', 'finance', 'finance_supervisor', 'bu_head', 'agency');

    $user = Auth::user();
    $isAgency = strtolower((string)($user['role'] ?? '')) === 'agency';
    $taxStatusFilter = strtolower(trim((string)($_GET['status'] ?? 'all')));
    if (!in_array($taxStatusFilter, ['all', 'active', 'pending', 'rejected', 'inactive'], true)) {
      $taxStatusFilter = 'all';
    }

    $taxSettings = TaxSetting::all();
    if (!in_array($taxStatusFilter, ['all', 'active'], true)) {
      $taxSettings = [];
    }

    $taxRequests = $isAgency ? [] : TaxSetting::requests();
    if (in_array($taxStatusFilter, ['pending', 'rejected'], true)) {
      $taxRequests = array_values(array_filter($taxRequests, static function (array $request) use ($taxStatusFilter): bool {
        return strtolower((string)($request['status'] ?? 'pending')) === $taxStatusFilter;
      }));
    } elseif ($taxStatusFilter !== 'all') {
      $taxRequests = [];
    }

    $inactiveTaxSettings = $isAgency ? [] : TaxSetting::inactive();
    if ($taxStatusFilter !== 'inactive') {
      $inactiveTaxSettings = $taxStatusFilter === 'all' ? $inactiveTaxSettings : [];
    }

    $this->view('taxes/index', [
      'title' => 'Taxes',
      'headerFilter' => [
        'modal' => 'taxFilterModal',
        'label' => 'Filter',
        'active' => $taxStatusFilter !== 'all',
        'count' => $taxStatusFilter !== 'all' ? 1 : 0,
      ],
      'taxSettings' => $taxSettings,
      'inactiveTaxSettings' => $inactiveTaxSettings,
      'taxRequests' => $taxRequests,
      'isAgencyView' => $isAgency,
      'taxStatusFilter' => $taxStatusFilter,
    ]);
  }

  public function save(): void {
    Auth::requireRole('finance');

    $id = (int)($_POST['id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $vatRate = trim((string)($_POST['vat_rate'] ?? ''));
    $withholdingRate = trim((string)($_POST['withholding_rate'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));
    $sourceRequestId = (int)($_POST['source_request_id'] ?? 0);

    if ($name === '') {
      flash_set('error', 'Tax name is required.');
      $this->redirect('/taxes');
      return;
    }

    if ($vatRate === '' || !is_numeric($vatRate)) {
      flash_set('error', 'VAT rate is required and must be numeric.');
      $this->redirect('/taxes');
      return;
    }

    if ($withholdingRate === '' || !is_numeric($withholdingRate)) {
      flash_set('error', 'Withholding rate is required and must be numeric.');
      $this->redirect('/taxes');
      return;
    }

    $vatRateValue = (float)$vatRate;
    $withholdingRateValue = (float)$withholdingRate;

    if ($vatRateValue < 0 || $withholdingRateValue < 0) {
      flash_set('error', 'Tax rates cannot be negative.');
      $this->redirect('/taxes');
      return;
    }

    try {
      $requestId = TaxSetting::saveRequest([
        'id' => $id,
        'name' => $name,
        'description' => $description,
        'vat_rate' => $vatRateValue,
        'withholding_rate' => $withholdingRateValue,
        'notes' => $notes,
        'updated_by' => (int)Auth::id(),
        'source_request_id' => $sourceRequestId,
      ]);
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/taxes');
      return;
    }

    AuditLog::log(
      (int)Auth::id(),
      'Tax Settings Submitted',
      "Tax Name: {$name}\nDescription: {$description}\nVAT Rate: {$vatRateValue}\nWithholding Rate: {$withholdingRateValue}\nNotes: {$notes}"
    );

    $this->notifyTaxReviewers(
      'tax_settings_submitted',
      'Tax Change Waiting for Approval',
      "Finance submitted tax change #{$requestId}: {$name}.",
      '/taxes'
    );

    flash_set('success', 'Tax change submitted for Finance Supervisor approval.');
    $this->redirect('/taxes');
  }

  public function delete(): void {
    Auth::requireRole('finance');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid tax record.');
      $this->redirect('/taxes');
      return;
    }

    $tax = TaxSetting::find($id);
    if (!$tax || empty($tax['id'])) {
      flash_set('error', 'Tax record not found.');
      $this->redirect('/taxes');
      return;
    }

    try {
      $requestId = TaxSetting::deleteRequest($id, (int)Auth::id());
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/taxes');
      return;
    }

    AuditLog::log(
      (int)Auth::id(),
      'Tax Inactive Submitted',
      "Tax Name: " . (string)($tax['name'] ?? '-') . "\nTax ID: {$id}"
    );

    $this->notifyTaxReviewers(
      'tax_settings_inactive_submitted',
      'Tax Inactive Waiting for Approval',
      'Finance submitted tax inactive request #' . $requestId . ': ' . (string)($tax['name'] ?? 'Tax Setting') . '.',
      '/taxes'
    );

    flash_set('success', 'Tax inactive request submitted for Finance Supervisor approval.');
    $this->redirect('/taxes');
  }

  public function approve(): void {
    Auth::requireRole('finance_supervisor');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid tax approval request.');
      $this->redirect('/taxes');
      return;
    }

    try {
      $request = TaxSetting::approveRequest($id, (int)Auth::id());
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/taxes');
      return;
    }

    AuditLog::log(
      (int)Auth::id(),
      'Tax Settings Approved',
      "Request ID: {$id}\nAction: " . (string)($request['action'] ?? '-') . "\nTax Name: " . (string)($request['name'] ?? '-')
    );

    $this->notifyTaxSubmitter(
      $request,
      'tax_settings_approved',
      'Tax Change Approved',
      'Finance Supervisor approved tax request #' . $id . ': ' . (string)($request['name'] ?? 'Tax Setting') . '.'
    );
    $this->notifyTaxAgencyUsers(
      'tax_settings_updated',
      'Tax Settings Updated',
      'A tax settings update was approved: ' . (string)($request['name'] ?? 'Tax Setting') . '.'
    );

    flash_set('success', 'Tax change approved and applied.');
    $this->redirect('/taxes');
  }

  public function reject(): void {
    Auth::requireRole('finance_supervisor');

    $id = (int)($_POST['id'] ?? 0);
    $remarks = trim((string)($_POST['remarks'] ?? ''));

    if ($id <= 0) {
      flash_set('error', 'Invalid tax approval request.');
      $this->redirect('/taxes');
      return;
    }

    if ($remarks === '') {
      flash_set('error', 'Please enter a rejection reason before rejecting the tax request.');
      $this->redirect('/taxes');
      return;
    }

    try {
      $request = TaxSetting::rejectRequest($id, (int)Auth::id(), $remarks);
    } catch (RuntimeException $e) {
      flash_set('error', $e->getMessage());
      $this->redirect('/taxes');
      return;
    }

    AuditLog::log(
      (int)Auth::id(),
      'Tax Settings Rejected',
      "Request ID: {$id}\nAction: " . (string)($request['action'] ?? '-') . "\nTax Name: " . (string)($request['name'] ?? '-') . "\nRemarks: {$remarks}"
    );

    $message = 'Finance Supervisor rejected tax request #' . $id . ': ' . (string)($request['name'] ?? 'Tax Setting') . '.';
    if ($remarks !== '') {
      $message .= ' Remarks: ' . $remarks;
    }

    $this->notifyTaxSubmitter(
      $request,
      'tax_settings_rejected',
      'Tax Change Rejected',
      $message
    );

    flash_set('success', 'Tax change rejected.');
    $this->redirect('/taxes');
  }

  private function notifyTaxReviewers(string $type, string $title, string $message, string $linkUrl): void {
    $recipientIds = Notification::recipientIds([], null, ['finance_supervisor'], [], [(int)Auth::id()]);

    Notification::notifyUsers($recipientIds, [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => $linkUrl,
    ]);
  }

  private function notifyTaxSubmitter(array $request, string $type, string $title, string $message): void {
    $submittedBy = (int)($request['submitted_by'] ?? 0);
    if ($submittedBy <= 0) {
      return;
    }

    Notification::notifyUsers([$submittedBy], [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => '/taxes',
    ]);
  }

  private function notifyTaxAgencyUsers(string $type, string $title, string $message): void {
    $recipientIds = Notification::recipientIds([], null, ['agency'], [], [(int)Auth::id()]);

    Notification::notifyUsers($recipientIds, [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => '/taxes',
    ]);
  }
}
