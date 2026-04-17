<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\AuditLog;

final class PositionController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','agency');

    $selectedId = (int)($_GET['id'] ?? 0);

    $positionsRaw = DB::pdo()->query("
      SELECT p.*, m.name AS multiplier_name
      FROM payroll_positions p
      LEFT JOIN payroll_multiplier_profiles m ON m.id = p.multiplier_profile_id
      ORDER BY p.position_name ASC
    ")->fetchAll();

    $profiles = [];
    if (is_array($positionsRaw)) {
      foreach ($positionsRaw as $row) {
        if (is_array($row)) {
          $profiles[] = $row;
        }
      }
    }

    $multipliersRaw = DB::pdo()->query("
      SELECT id, name, description
      FROM payroll_multiplier_profiles
      ORDER BY name ASC
    ")->fetchAll();

    $multiplierProfiles = [];
    if (is_array($multipliersRaw)) {
      foreach ($multipliersRaw as $row) {
        if (is_array($row)) {
          $multiplierProfiles[] = $row;
        }
      }
    }

    $position = null;
    if ($selectedId > 0) {
      $st = DB::pdo()->prepare("
        SELECT *
        FROM payroll_positions
        WHERE id = ?
        LIMIT 1
      ");
      $st->execute([$selectedId]);

      $row = $st->fetch();
      $position = is_array($row) ? $row : null;
    }

    $this->view('position/index', [
      'title' => 'Position / Designation',
      'profiles' => $profiles,
      'position' => $position,
      'multiplierProfiles' => $multiplierProfiles,
    ]);
  }

  public function save(): void {
    Auth::requireRole('admin','agency');

    $id = (int)($_POST['id'] ?? 0);
    $positionName = trim((string)($_POST['position_name'] ?? ''));
    $ratesDescription = trim((string)($_POST['rates_description'] ?? ''));
    $monthlySalary = (float)($_POST['monthly_salary'] ?? 0);
    $monthlyNoOfDays = (float)($_POST['monthly_no_of_days'] ?? 0);
    $multiplierProfileId = (int)($_POST['multiplier_profile_id'] ?? 0);

    if ($positionName === '') {
      flash_set('error', 'Position / Designation is required.');
      $this->redirect('/position');
      return;
    }

    if ($monthlySalary < 0 || $monthlyNoOfDays <= 0) {
      flash_set('error', 'Monthly Salary and Monthly No. of Days must be valid.');
      $this->redirect('/position');
      return;
    }

    if ($multiplierProfileId <= 0) {
      flash_set('error', 'Please select a multiplier profile.');
      $this->redirect('/position');
      return;
    }

    $check = DB::pdo()->prepare("SELECT id FROM payroll_multiplier_profiles WHERE id = ? LIMIT 1");
    $check->execute([$multiplierProfileId]);
    if (!$check->fetch()) {
      flash_set('error', 'Selected multiplier profile was not found.');
      $this->redirect('/position');
      return;
    }

    $pdo = DB::pdo();

    // Prevent duplicate position names before saving.
    if ($id > 0) {
      $duplicateCheck = $pdo->prepare("
        SELECT id
        FROM payroll_positions
        WHERE position_name = ?
          AND id <> ?
        LIMIT 1
      ");
      $duplicateCheck->execute([$positionName, $id]);
    } else {
      $duplicateCheck = $pdo->prepare("
        SELECT id
        FROM payroll_positions
        WHERE position_name = ?
        LIMIT 1
      ");
      $duplicateCheck->execute([$positionName]);
    }

    if ($duplicateCheck->fetch()) {
      flash_set('error', 'Position / Designation already exists.');
      $this->redirect('/position');
      return;
    }

    $dailyRate = 0.00;
    $hourlyRate = 0.00;

    if ($monthlySalary > 0 && $monthlyNoOfDays > 0) {
        $dailyRate = (float) bcdiv((string)$monthlySalary, (string)$monthlyNoOfDays, 13);
        $hourlyRate = (float) bcdiv((string)$dailyRate, '8', 13);
    }

    if ($id > 0) {
      $stmt = $pdo->prepare("
        UPDATE payroll_positions SET
          position_name = ?,
          rates_description = ?,
          monthly_salary = ?,
          monthly_no_of_days = ?,
          daily_rate = ?,
          hourly_rate = ?,
          multiplier_profile_id = ?,
          updated_by = ?,
          updated_at = NOW()
        WHERE id = ?
      ");
      $stmt->execute([
        $positionName,
        $ratesDescription !== '' ? $ratesDescription : null,
        $monthlySalary,
        $monthlyNoOfDays,
        $dailyRate,   // no rounding
        $hourlyRate,  // no rounding
        $multiplierProfileId,
        (int)Auth::id(),
        $id,
      ]);
    } else {
      $stmt = $pdo->prepare("
        INSERT INTO payroll_positions (
          position_name,
          rates_description,
          monthly_salary,
          monthly_no_of_days,
          daily_rate,
          hourly_rate,
          multiplier_profile_id,
          created_by,
          updated_by,
          created_at,
          updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
      ");
      $stmt->execute([
        $positionName,
        $ratesDescription !== '' ? $ratesDescription : null,
        $monthlySalary,
        $monthlyNoOfDays,
        $dailyRate,   // no rounding
        $hourlyRate,  // no rounding
        $multiplierProfileId,
        (int)Auth::id(),
        (int)Auth::id(),
      ]);
    }

    AuditLog::log(
      (int)Auth::id(),
      'Position Saved',
      "Position: {$positionName}\nRates Description: {$ratesDescription}\nMonthly Salary: {$monthlySalary}\nMonthly No. of Days: {$monthlyNoOfDays}\nDaily Rate: " . round($dailyRate, 2) . "\nHourly Rate: " . round($hourlyRate, 2) . "\nMultiplier Profile ID: {$multiplierProfileId}"
    );

    flash_set('success', 'Position / designation saved successfully.');
    $this->redirect('/position');
  }

  public function delete(): void {
    Auth::requireRole('admin','agency');

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Position / designation was not found.');
      $this->redirect('/position');
      return;
    }

    $pdo = DB::pdo();

    $st = $pdo->prepare("
      SELECT id, position_name, rates_description, monthly_salary, monthly_no_of_days,
             daily_rate, hourly_rate, multiplier_profile_id
      FROM payroll_positions
      WHERE id = ?
      LIMIT 1
    ");
    $st->execute([$id]);
    $position = $st->fetch();

    if (!is_array($position)) {
      flash_set('error', 'Position / designation was not found.');
      $this->redirect('/position');
      return;
    }

    $positionName = trim((string)($position['position_name'] ?? ''));

    $usageCheck = $pdo->prepare("
      SELECT COUNT(*) AS total
      FROM employees
      WHERE position = ?
    ");
    $usageCheck->execute([$positionName]);
    $usageTotal = (int)($usageCheck->fetch()['total'] ?? 0);

    if ($usageTotal > 0) {
      flash_set('error', 'Cannot delete this position / designation because it is assigned to existing employees.');
      $this->redirect('/position');
      return;
    }

    $delete = $pdo->prepare("
      DELETE FROM payroll_positions
      WHERE id = ?
      LIMIT 1
    ");
    $delete->execute([$id]);

    AuditLog::log(
      (int)Auth::id(),
      'Position Deleted',
      "Position: {$positionName}\nRates Description: " . (string)($position['rates_description'] ?? '') .
      "\nMonthly Salary: " . (string)($position['monthly_salary'] ?? '') .
      "\nMonthly No. of Days: " . (string)($position['monthly_no_of_days'] ?? '') .
      "\nDaily Rate: " . round((float)($position['daily_rate'] ?? 0), 2) .
      "\nHourly Rate: " . round((float)($position['hourly_rate'] ?? 0), 2) .
      "\nMultiplier Profile ID: " . (string)($position['multiplier_profile_id'] ?? '')
    );

    flash_set('success', 'Position / designation deleted successfully.');
    $this->redirect('/position');
  }
}
