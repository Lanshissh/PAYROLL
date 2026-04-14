<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\TaxSetting;

final class TaxesController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin', 'finance');

    $taxSettings = TaxSetting::all();

    $this->view('taxes/index', [
      'title' => 'Taxes',
      'taxSettings' => $taxSettings,
    ]);
  }

  public function save(): void {
    Auth::requireRole('admin', 'finance');

    $id = (int)($_POST['id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $vatRate = trim((string)($_POST['vat_rate'] ?? ''));
    $withholdingRate = trim((string)($_POST['withholding_rate'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));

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

    TaxSetting::save([
      'id' => $id,
      'name' => $name,
      'description' => $description,
      'vat_rate' => $vatRateValue,
      'withholding_rate' => $withholdingRateValue,
      'notes' => $notes,
      'updated_by' => (int)Auth::id(),
    ]);

    AuditLog::log(
      (int)Auth::id(),
      'Tax Settings Saved',
      "Tax Name: {$name}\nDescription: {$description}\nVAT Rate: {$vatRateValue}\nWithholding Rate: {$withholdingRateValue}\nNotes: {$notes}"
    );

    flash_set('success', 'Tax settings saved successfully.');
    $this->redirect('/taxes');
  }
}
