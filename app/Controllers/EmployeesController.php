<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;
use App\Models\Agency;
use App\Models\Employee;
use App\Models\EmployeeBiometric;
use App\Models\AuditLog;
use App\Models\ManpowerScheduleProposal;
use App\Models\ManpowerPostingRequest;
use App\Models\Notification;
use App\Services\TimesheetService;

final class EmployeesController extends BaseController {

  public function index(): void {
    Auth::requireRole('admin','operation','agency','finance','bu_head','security_head');

    $u = Auth::user();
    $role = (string)($u['role'] ?? '');
    $lockedAgencyId = $role === 'agency' ? (int)($u['agency_id'] ?? 0) : null;
    $agencyId = $this->selectedAgencyFilter($u);
    $statusFilter = $this->selectedEmployeeStatusFilter($_GET['status'] ?? null);
    $employeeFilterCount = ((($role !== 'agency') && $agencyId !== null) ? 1 : 0) + ($statusFilter !== null ? 1 : 0);

    $agencies = $this->agenciesForUser($u);
    $employees = $this->visibleEmployeesForUser($u, $agencyId, $statusFilter);
    $biometricsUidAvailability = $role === 'admin'
      ? Employee::biometricsUidAvailability()
      : null;
    $employeeFilesByEmployee = $this->employeeFilesByEmployeeIds(array_map(
      static fn(array $employee): int => (int)($employee['id'] ?? 0),
      $employees
    ));
    $this->view('employees/index', [
      'title' => 'Manpower Posting',
      'headerFilter' => [
        'modal' => 'employeeFilterModal',
        'label' => 'Filter',
        'active' => $employeeFilterCount > 0,
        'count' => $employeeFilterCount,
      ],
      'employees' => $employees,
      'employeeFilesByEmployee' => $employeeFilesByEmployee,
      'agencies'  => $agencies,
      'lockedAgencyId' => $lockedAgencyId > 0 ? $lockedAgencyId : null,
      'selectedAgencyId' => $agencyId,
      'selectedStatus' => $statusFilter ?? 'all',
      'pendingPostingRequests' => [],
      'agencyCategoryMap' => $this->agencyCategoryMap(),
      'positionProfiles' => $this->payrollPositionProfiles($lockedAgencyId > 0 ? $lockedAgencyId : null),
      'biometricsUidAvailability' => $biometricsUidAvailability,
    ]);
  }

  public function biometricsUidAvailability(): void {
    Auth::requireRole('admin');

    Response::json([
      'ok' => true,
      'availability' => Employee::biometricsUidAvailability(),
    ]);
  }

  /**
   * Month calendar for agency schedules.
   *
   * Note:
   * Current employees table does not contain shift_start / shift_end / rest_days.
   * This method now defaults to treating active employees as scheduled to work
   * unless schedule data is provided from another source/table.
   */
  public function scheduleCalendar(): void {
    Auth::requireRole('admin','operation','agency','finance','bu_head');

    $u = Auth::user();
    $role = (string)($u['role'] ?? '');
    $lockedAgencyId = $role === 'agency' ? (int)($u['agency_id'] ?? 0) : null;
    $agencyId = $this->selectedAgencyFilter($u);

    $agencies = $this->agenciesForUser($u);
    $employees = $this->visibleEmployeesForUser($u, $agencyId, null);

    $activeEmployees = array_values(array_filter($employees, static function (array $e): bool {
      return strtolower((string)($e['status'] ?? '')) === 'active';
    }));

    $year = (int)($_GET['year'] ?? date('Y'));
    $month = (int)($_GET['month'] ?? date('n'));
    if ($year < 1970 || $year > 2100) {
      $year = (int)date('Y');
    }
    if ($month < 1 || $month > 12) {
      $month = (int)date('n');
    }

    $employeeId = (int)($_GET['employee_id'] ?? 0);
    $selectedEmployee = null;
    if ($employeeId > 0) {
      $selectedEmployee = Employee::find($employeeId);
      if (!$selectedEmployee || !$this->canAccessEmployeeRecord($u, $selectedEmployee)) {
        http_response_code(403);
        echo "Forbidden";
        exit;
      }
    }

    $first = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
    $daysInMonth = (int)$first->format('t');
    $startDow = (int)$first->format('w');

    $cells = [];
    for ($i = 0; $i < $startDow; $i++) {
      $cells[] = ['kind' => 'pad'];
    }

    for ($d = 1; $d <= $daysInMonth; $d++) {
      $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
      $isToday = ($dateStr === date('Y-m-d'));

      if ($selectedEmployee) {
        $cells[] = [
          'kind' => 'day',
          'day' => $d,
          'date' => $dateStr,
          'isToday' => $isToday,
          'isRest' => false,
          'workCount' => null,
        ];
      } else {
        $workCount = count($activeEmployees);
        $cells[] = [
          'kind' => 'day',
          'day' => $d,
          'date' => $dateStr,
          'isToday' => $isToday,
          'isRest' => false,
          'workCount' => $workCount,
        ];
      }
    }

    while (count($cells) % 7 !== 0) {
      $cells[] = ['kind' => 'pad'];
    }

    $weeks = array_chunk($cells, 7);

    $prev = $first->modify('-1 month');
    $next = $first->modify('+1 month');

    $this->view('employees/schedule_calendar', [
      'title' => 'Schedule calendar',
      'agencies' => $agencies,
      'lockedAgencyId' => $lockedAgencyId > 0 ? $lockedAgencyId : null,
      'selectedAgencyId' => $agencyId,
      'employees' => $employees,
      'activeEmployees' => $activeEmployees,
      'selectedEmployee' => $selectedEmployee,
      'year' => $year,
      'month' => $month,
      'weeks' => $weeks,
      'prevYear' => (int)$prev->format('Y'),
      'prevMonth' => (int)$prev->format('n'),
      'nextYear' => (int)$next->format('Y'),
      'nextMonth' => (int)$next->format('n'),
    ]);
  }

  public function downloadBulkTemplate(): void {
    Auth::requireRole('admin','agency');

    $u = Auth::user();
    $role = strtolower((string)($u['role'] ?? ''));
    $agencies = $this->agenciesForUser($u);
    $positionProfiles = $this->payrollPositionProfiles($role === 'agency' ? (int)($u['agency_id'] ?? 0) : null);

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $spreadsheet->getProperties()
      ->setCreator('JDN Payroll')
      ->setTitle('Manpower Bulk Template')
      ->setSubject('Bulk manpower import template');

    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Manpower Template');

    $headers = [
      'Agency ID',
      'Employee ID',
      'First Name',
      'Last Name',
      'Position / Designation',
    ];

    foreach ($headers as $index => $header) {
      $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . '1';
      $sheet->setCellValueExplicit($cell, $header, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    }

    $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
    $headerRange = 'A1:' . $lastColumn . '1';
    $sheet->getStyle($headerRange)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
    $sheet->getStyle($headerRange)->getFill()
      ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
      ->getStartColor()->setRGB('1D4ED8');
    $sheet->getStyle($headerRange)->getAlignment()
      ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $sheet->freezePane('A2');
    $sheet->setAutoFilter('A1:' . $lastColumn . '1');

    foreach (range(1, count($headers)) as $columnIndex) {
      $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex))->setAutoSize(true);
    }

    $instructions = $spreadsheet->createSheet();
    $instructions->setTitle('Instructions');
    $instructionRows = [
      ['Column', 'Required', 'Notes'],
      ['Agency ID', $role === 'agency' ? 'Optional' : 'Yes', $role === 'agency' ? 'Agency users can leave this blank; their own agency will be used.' : 'Use an ID from the Agencies sheet.'],
      ['Employee ID', 'Yes', 'Type the ID from the agency. The system Employee Number, such as EMP-005, is generated automatically.'],
      ['First Name', 'Yes', 'Employee first name.'],
      ['Last Name', 'Yes', 'Employee last name.'],
      ['Position / Designation', 'Yes', 'Use a value from the Positions sheet. Daily and hourly rates are filled automatically from this position.'],
    ];

    foreach ($instructionRows as $rowNumber => $row) {
      foreach ($row as $index => $value) {
        $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . ($rowNumber + 1);
        $instructions->setCellValueExplicit($cell, (string)$value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      }
    }
    $instructions->getStyle('A1:C1')->getFont()->setBold(true);
    foreach (range('A', 'C') as $column) {
      $instructions->getColumnDimension($column)->setAutoSize(true);
    }

    $agencySheet = $spreadsheet->createSheet();
    $agencySheet->setTitle('Agencies');
    $agencySheet->setCellValueExplicit('A1', 'Agency ID', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $agencySheet->setCellValueExplicit('B1', 'Agency Name', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $agencySheet->getStyle('A1:B1')->getFont()->setBold(true);
    $agencyRow = 2;
    foreach ($agencies as $agency) {
      $agencySheet->setCellValueExplicit('A' . $agencyRow, (string)($agency['id'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $agencySheet->setCellValueExplicit('B' . $agencyRow, (string)($agency['name'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $agencyRow++;
    }
    $agencySheet->getColumnDimension('A')->setAutoSize(true);
    $agencySheet->getColumnDimension('B')->setAutoSize(true);

    $positionSheet = $spreadsheet->createSheet();
    $positionSheet->setTitle('Positions');
    $positionSheet->setCellValueExplicit('A1', 'Position / Designation', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $positionSheet->getStyle('A1')->getFont()->setBold(true);
    $positionRow = 2;
    foreach ($positionProfiles as $profile) {
      $positionSheet->setCellValueExplicit('A' . $positionRow, (string)($profile['position_name'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $positionRow++;
    }
    $positionSheet->getColumnDimension('A')->setAutoSize(true);

    $spreadsheet->setActiveSheetIndex(0);

    while (ob_get_level() > 0) {
      ob_end_clean();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="manpower_bulk_template.xlsx"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    $spreadsheet->disconnectWorksheets();
    exit;
  }

  public function bulkImport(): void {
    Auth::requireRole('admin','agency');

    $u = Auth::user();
    $upload = $_FILES['manpower_import_file'] ?? null;
    if (!is_array($upload) || (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
      flash_set('error', 'Please choose a manpower Excel or CSV file to upload.');
      $this->redirect('/employees');
      return;
    }

    $originalName = (string)($upload['name'] ?? 'manpower_import');
    $tmpName = (string)($upload['tmp_name'] ?? '');
    $ext = strtolower((string)pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($ext, ['csv', 'xlsx', 'xls'], true)) {
      flash_set('error', 'Supported manpower import formats are CSV, XLSX, and XLS.');
      $this->redirect('/employees');
      return;
    }

    try {
      $rows = $this->readManpowerImportRows($tmpName, $ext);
    } catch (\Throwable $e) {
      flash_set('error', 'Unable to read manpower import file. ' . $e->getMessage());
      $this->redirect('/employees');
      return;
    }

    if (count($rows) <= 1) {
      flash_set('error', 'The manpower import file is empty or has no data rows.');
      $this->redirect('/employees');
      return;
    }

    $header = $rows[0];
    $colMap = $this->buildManpowerImportColumnMap($header);
    $positionRates = $this->payrollPositionRateMap();
    $created = 0;
    $skipped = 0;
    $errors = [];
    $seenAgencyEmployeeIds = [];

    for ($index = 1; $index < count($rows); $index++) {
      $row = $rows[$index];
      $lineNo = $index + 1;

      if ($this->isManpowerImportRowEmpty($row)) {
        continue;
      }

      $agencyId = $this->resolveManpowerImportAgencyId($u, $this->getManpowerImportValue($row, $colMap, 'agency_id'));
      $agencyEmployeeId = $this->cleanText($this->getManpowerImportValue($row, $colMap, 'agency_employee_id'));
      $first = $this->cleanText($this->getManpowerImportValue($row, $colMap, 'first_name'));
      $last = $this->cleanText($this->getManpowerImportValue($row, $colMap, 'last_name'));
      $position = $this->cleanText($this->getManpowerImportValue($row, $colMap, 'position'));
      $status = 'active';
      $bioUid = null;

      if ($agencyId <= 0 || !$this->canManageAgency($u, $agencyId)) {
        $errors[] = "Row {$lineNo}: Agency is required or not allowed.";
        $skipped++;
        continue;
      }

      if ($agencyEmployeeId === '' || $first === '' || $last === '' || $position === '') {
        $errors[] = "Row {$lineNo}: Employee ID, first name, last name, and position/designation are required.";
        $skipped++;
        continue;
      }

      $seenKey = $agencyId . '|' . strtolower($agencyEmployeeId);
      if (isset($seenAgencyEmployeeIds[$seenKey]) || $this->agencyEmployeeIdExistsForAgency($agencyId, $agencyEmployeeId)) {
        $errors[] = "Row {$lineNo}: Employee ID {$agencyEmployeeId} already exists for this agency.";
        $skipped++;
        continue;
      }
      $seenAgencyEmployeeIds[$seenKey] = true;

      $positionRate = $positionRates[$agencyId][$this->normalizePositionLookupKey($position)] ?? null;
      if ($positionRate === null) {
        $errors[] = "Row {$lineNo}: Position/designation must match an active billing position.";
        $skipped++;
        continue;
      }
      $dailyRate = (float)($positionRate['daily_rate'] ?? 0);
      $hourlyRate = (float)($positionRate['hourly_rate'] ?? 0);
      $employeeNo = Employee::nextEmployeeNo($agencyId);

      $newEmpId = Employee::create([
        'agency_id' => $agencyId,
        'employee_no' => $employeeNo,
        'agency_employee_id' => $agencyEmployeeId,
        'first_name' => $first,
        'last_name' => $last,
        'position' => $position,
        'daily_rate' => $dailyRate,
        'hourly_rate' => $hourlyRate,
        'biometrics_uid' => $bioUid,
        'status' => $status,
      ]);
      EmployeeBiometric::syncEmployeeHomeDeviceMappings($newEmpId);
      $created++;

      AuditLog::create([
        'user_id' => (int)Auth::id(),
        'action' => 'create',
        'description' =>
          "Manpower Bulk Imported\n" .
          "System Record ID: {$newEmpId}\n" .
          "Employee Number: {$employeeNo}\n" .
          "Employee ID: {$agencyEmployeeId}\n" .
          "Name: {$first} {$last}\n" .
          "Position: {$position}\n" .
          "Agency ID: {$agencyId}\n" .
          "Daily Rate: {$dailyRate}\n" .
          "Hourly Rate: {$hourlyRate}\n" .
          "Biometrics UID: NULL\n" .
          "Source File: {$originalName}",
      ]);
    }

    if ($created > 0) {
      flash_set('success', "Bulk manpower import completed. {$created} record(s) created" . ($skipped > 0 ? ", {$skipped} skipped." : '.'));
    } else {
      flash_set('error', 'No manpower records were imported.');
    }

    if ($errors !== []) {
      flash_set('error', implode(' ', array_slice($errors, 0, 5)) . (count($errors) > 5 ? ' More rows were skipped.' : ''));
    }

    $this->redirect('/employees');
  }

  public function bulkPhotoUpload(): void {
    Auth::requireRole('admin','agency');

    $u = Auth::user();
    $agencyId = (int)($_POST['agency_id'] ?? 0);

    if ($agencyId <= 0 || !$this->canManageAgency($u, $agencyId)) {
      flash_set('error', 'Please choose the agency for the profile photo upload.');
      $this->redirect('/employees');
      return;
    }

    $upload = $_FILES['employee_photos'] ?? null;
    if (!is_array($upload) || !isset($upload['name'], $upload['tmp_name'], $upload['error'], $upload['size'])) {
      flash_set('error', 'Please choose one or more employee profile photos.');
      $this->redirect('/employees');
      return;
    }

    $employeesByNo = [];
    foreach (Employee::all($agencyId) as $employee) {
      if (!is_array($employee)) {
        continue;
      }

      $employeeNo = $this->normalizeEmployeePhotoImportKey((string)($employee['employee_no'] ?? ''));
      if ($employeeNo === '') {
        continue;
      }

      $employeesByNo[$employeeNo] = $employee;
    }

    if (empty($employeesByNo)) {
      flash_set('error', 'No manpower records were found for the selected agency.');
      $this->redirect('/employees');
      return;
    }

    $updated = 0;
    $skipped = 0;
    $errors = [];
    $seenEmployeeNos = [];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    $names = is_array($upload['name']) ? $upload['name'] : [$upload['name']];
    $tmpNames = is_array($upload['tmp_name']) ? $upload['tmp_name'] : [$upload['tmp_name']];
    $errorsByIndex = is_array($upload['error']) ? $upload['error'] : [$upload['error']];
    $sizes = is_array($upload['size']) ? $upload['size'] : [$upload['size']];

    foreach ($names as $index => $rawName) {
      $baseName = basename(str_replace('\\', '/', trim((string)$rawName)));
      $tmpName = trim((string)($tmpNames[$index] ?? ''));
      $uploadError = (int)($errorsByIndex[$index] ?? UPLOAD_ERR_NO_FILE);
      $fileSize = (int)($sizes[$index] ?? 0);

      if ($uploadError === UPLOAD_ERR_NO_FILE || $baseName === '') {
        continue;
      }

      if ($uploadError !== UPLOAD_ERR_OK) {
        $skipped++;
        $errors[] = ($baseName !== '' ? $baseName : 'Photo') . ': upload failed.';
        continue;
      }

      $photoExt = strtolower((string)pathinfo($baseName, PATHINFO_EXTENSION));
      if (!in_array($photoExt, $allowedExtensions, true)) {
        $skipped++;
        $errors[] = "{$baseName}: unsupported photo type.";
        continue;
      }

      $employeeNoKey = $this->normalizeEmployeePhotoImportKey((string)pathinfo($baseName, PATHINFO_FILENAME));
      if ($employeeNoKey === '' || !isset($employeesByNo[$employeeNoKey])) {
        $skipped++;
        $errors[] = "{$baseName}: no employee number match in selected agency.";
        continue;
      }

      if (isset($seenEmployeeNos[$employeeNoKey])) {
        $skipped++;
        $errors[] = "{$baseName}: duplicate photo for the same employee number.";
        continue;
      }
      $seenEmployeeNos[$employeeNoKey] = true;

      if ($fileSize <= 0 || $fileSize > (5 * 1024 * 1024)) {
        $skipped++;
        $errors[] = "{$baseName}: photo must be 5 MB or smaller.";
        continue;
      }

      if ($tmpName === '' || (!is_uploaded_file($tmpName) && !is_file($tmpName))) {
        $skipped++;
        $errors[] = "{$baseName}: uploaded photo could not be read.";
        continue;
      }

      $photoError = null;
      $validatedPhoto = $this->validatedEmployeePhotoUpload([
        'error' => UPLOAD_ERR_OK,
        'tmp_name' => $tmpName,
        'name' => $baseName,
        'size' => $fileSize,
      ], $photoError);

      if ($validatedPhoto === null) {
        $skipped++;
        $errors[] = "{$baseName}: " . ($photoError ?? 'photo could not be validated.');
        continue;
      }

      $employee = $employeesByNo[$employeeNoKey];
      $employeeId = (int)($employee['id'] ?? 0);

      try {
        $photoPath = $this->storeEmployeePhotoUpload($employeeId, $validatedPhoto, (string)($employee['photo_path'] ?? ''));
        Employee::updatePhotoPath($employeeId, $photoPath);
        $updated++;
      } catch (\Throwable $e) {
        $skipped++;
        $errors[] = "{$baseName}: photo could not be saved.";
      }
    }

    if ($updated > 0) {
      AuditLog::create([
        'user_id' => (int)($u['id'] ?? 0),
        'action' => 'employees.bulk_photo_upload',
        'details' => "Bulk profile photo upload completed for agency {$agencyId}. Updated: {$updated}; skipped: {$skipped}.",
      ]);

      $message = "Bulk profile photo upload completed. {$updated} photo(s) updated";
      $message .= $skipped > 0 ? ", {$skipped} skipped." : '.';
      if (!empty($errors)) {
        $message .= ' ' . implode(' ', array_slice($errors, 0, 3));
        if (count($errors) > 3) {
          $message .= ' More files were skipped.';
        }
      }
      flash_set('success', $message);
    } else {
      $message = 'No profile photos were updated.';
      if (!empty($errors)) {
        $message .= ' ' . implode(' ', array_slice($errors, 0, 5));
        if (count($errors) > 5) {
          $message .= ' More files were skipped.';
        }
      }
      flash_set('error', $message);
    }

    $this->redirect('/employees');
  }

  private function readManpowerImportRows(string $tmpName, string $ext): array {
    if ($ext === 'csv') {
      $rows = [];
      if (($handle = fopen($tmpName, 'r')) === false) {
        throw new \RuntimeException('CSV file could not be opened.');
      }

      while (($data = fgetcsv($handle)) !== false) {
        $rows[] = is_array($data) ? $data : [];
      }

      fclose($handle);
      return $rows;
    }

    $ioFactoryClass = '\\PhpOffice\\PhpSpreadsheet\\IOFactory';
    if (!class_exists($ioFactoryClass)) {
      throw new \RuntimeException('XLSX/XLS import requires PhpSpreadsheet. Install it or upload the file as CSV.');
    }

    $spreadsheet = $ioFactoryClass::load($tmpName);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = [];
    foreach ($sheet->toArray(null, true, true, false) as $row) {
      $rows[] = is_array($row) ? $row : [];
    }
    $spreadsheet->disconnectWorksheets();

    return $rows;
  }

  private function buildManpowerImportColumnMap(array $header): array {
    $map = [];
    foreach ($header as $index => $label) {
      $key = $this->normalizeManpowerImportHeader((string)$label);
      if ($key !== '') {
        $map[$key] = (int)$index;
      }
    }

    $aliases = [
      'agency_id' => ['agency_id', 'agencyid', 'agency'],
      'agency_employee_id' => ['employee_id', 'agency_employee_id', 'agencyemployeeid', 'employeeid', 'id_no', 'id_number'],
      'employee_no' => ['employee_number', 'employee_no', 'employeeno', 'system_employee_number'],
      'first_name' => ['first_name', 'firstname', 'first'],
      'last_name' => ['last_name', 'lastname', 'last', 'surname'],
      'position' => ['position_designation', 'position', 'designation'],
      'daily_rate' => ['daily_rate', 'daily'],
      'hourly_rate' => ['hourly_rate', 'hourly'],
      'biometrics_uid' => ['biometrics_uid', 'biometric_uid', 'bio_uid', 'uid'],
      'status' => ['status'],
    ];

    $resolved = [];
    foreach ($aliases as $field => $keys) {
      foreach ($keys as $key) {
        if (array_key_exists($key, $map)) {
          $resolved[$field] = $map[$key];
          break;
        }
      }
    }

    return $resolved;
  }

  private function normalizeManpowerImportHeader(string $label): string {
    $label = strtolower(trim($label));
    $label = preg_replace('/[^a-z0-9]+/', '_', $label) ?? '';
    return trim($label, '_');
  }

  private function getManpowerImportValue(array $row, array $colMap, string $field): string {
    if (!array_key_exists($field, $colMap)) {
      return '';
    }

    $index = (int)$colMap[$field];
    return trim((string)($row[$index] ?? ''));
  }

  private function resolveManpowerImportAgencyId(array $user, string $agencyCell): int {
    if (($user['role'] ?? '') === 'agency') {
      return (int)($user['agency_id'] ?? 0);
    }

    $agencyCell = trim($agencyCell);
    if ($agencyCell === '') {
      return 0;
    }

    if (ctype_digit($agencyCell) || is_numeric($agencyCell)) {
      return (int)$agencyCell;
    }

    foreach ($this->agenciesForUser($user) as $agency) {
      if (strcasecmp(trim((string)($agency['name'] ?? '')), $agencyCell) === 0) {
        return (int)($agency['id'] ?? 0);
      }
    }

    return 0;
  }

  private function isManpowerImportRowEmpty(array $row): bool {
    foreach ($row as $cell) {
      if (trim((string)$cell) !== '') {
        return false;
      }
    }
    return true;
  }

  public function create(): void {
    Auth::requireRole('admin','agency');
    $this->redirect('/employees');
  }

  /**
   * CREATE EMPLOYEE
   *
   * Biometrics UID policy:
   * - If ACTIVE employee in same agency already uses UID => block
   * - If only INACTIVE employee has it => free old UID and allow reuse
   */
  public function store(): void {
    Auth::requireRole('admin','agency');
    $u = Auth::user();

    if (($u['role'] ?? '') === 'agency') {
      $agencyId = $this->resolveAgencyIdForWrite($u, 0);
      if ($agencyId <= 0) {
        flash_set('error', 'Agency required.');
        $this->redirect('/employees');
        return;
      }

      if (!$this->canManageAgency($u, $agencyId)) {
        http_response_code(403);
        echo "Forbidden";
        exit;
      }

      $first = $this->cleanText($_POST['first_name'] ?? '');
      $last = $this->cleanText($_POST['last_name'] ?? '');
      $position = $this->cleanText($_POST['position'] ?? '');
      $agencyEmployeeId = $this->cleanText($_POST['agency_employee_id'] ?? '');
      $employeeNo = Employee::nextEmployeeNo($agencyId);

      if ($agencyEmployeeId === '' || $first === '' || $last === '' || $position === '') {
        flash_set('error', 'Employee ID, first name, last name, and position/designation are required.');
        $this->redirect('/employees');
        return;
      }

      if ($this->agencyEmployeeIdExistsForAgency($agencyId, $agencyEmployeeId)) {
        flash_set('error', 'Employee ID is already used by another manpower record in this agency.');
        $this->redirect('/employees');
        return;
      }

      $positionRate = $this->payrollPositionRateForAgency($agencyId, $position);
      if ($positionRate === null) {
        flash_set('error', 'Position/designation must match an active position for your agency.');
        $this->redirect('/employees');
        return;
      }

      $dailyRate = (float)($positionRate['daily_rate'] ?? 0);
      $hourlyRate = (float)($positionRate['hourly_rate'] ?? 0);

      $newEmpId = Employee::create([
        'agency_id' => $agencyId,
        'employee_no' => $employeeNo,
        'agency_employee_id' => $agencyEmployeeId,
        'first_name' => $first,
        'last_name' => $last,
        'position' => $position,
        'daily_rate' => $dailyRate,
        'hourly_rate' => $hourlyRate,
        'biometrics_uid' => null,
        'status' => 'active',
      ]);
      EmployeeBiometric::syncEmployeeHomeDeviceMappings($newEmpId);

      AuditLog::create([
        'user_id' => (int)Auth::id(),
        'action' => 'create',
        'description' =>
          "Manpower Created (by Agency)\n" .
          "System Record ID: {$newEmpId}\n" .
          "Employee Number: {$employeeNo}\n" .
          "Employee ID: {$agencyEmployeeId}\n" .
          "Name: {$first} {$last}\n" .
          "Position: {$position}\n" .
          "Agency ID: {$agencyId}\n" .
          "Daily Rate: {$dailyRate}\n" .
          "Hourly Rate: {$hourlyRate}\n" .
          "System User: not created",
      ]);

      $this->pushWorkflowNotification(
        $this->notificationRecipients($agencyId, [], ['admin'], [], [(int)Auth::id()]),
        'manpower_ready_for_biometrics',
        'New Manpower Ready for Biometrics',
        "{$first} {$last} was added by the agency as {$position}. Please prepare biometrics enrollment or UID mapping for employee no. {$employeeNo}.",
        '/biometrics'
      );

      flash_set('success', 'Manpower added successfully. No approval needed. Use the Files action to add 201 files and supporting documents.');
      $this->redirect('/employees');
      return;
    }

    $agencyId = $this->resolveAgencyIdForWrite($u, (int)($_POST['agency_id'] ?? 0));
    if ($agencyId <= 0) {
      flash_set('error', 'Agency required.');
      $this->redirect('/employees');
      return;
    }

    if (!$this->canManageAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $first = $this->cleanText($_POST['first_name'] ?? '');
    $last = $this->cleanText($_POST['last_name'] ?? '');
    $position = $this->cleanText($_POST['position'] ?? '');
    $employeeNo = $this->cleanText($_POST['employee_no'] ?? '');
    $agencyEmployeeId = $this->cleanText($_POST['agency_employee_id'] ?? '');
    $photoUploadError = null;
    $photoUpload = $this->validatedEmployeePhotoUpload($_FILES['photo'] ?? null, $photoUploadError);

    if ($employeeNo === '' || $first === '' || $last === '' || $position === '') {
      flash_set('error', 'Employee Number, first name, last name, and position/designation are required.');
      $this->redirect('/employees');
      return;
    }

    if ($this->employeeNoExistsForAgency($agencyId, $employeeNo)) {
      flash_set('error', 'Employee Number is already used by another manpower record in this agency.');
      $this->redirect('/employees');
      return;
    }

    if ($agencyEmployeeId !== '' && $this->agencyEmployeeIdExistsForAgency($agencyId, $agencyEmployeeId)) {
      flash_set('error', 'Employee ID is already used by another manpower record in this agency.');
      $this->redirect('/employees');
      return;
    }

    if ($photoUploadError !== null) {
      flash_set('error', $photoUploadError);
      $this->redirect('/employees');
      return;
    }

    $status = $this->normalizeStatus($_POST['status'] ?? 'active');
    $positionRate = $this->payrollPositionRateForAgency($agencyId, $position);
    if ($positionRate === null) {
      flash_set('error', 'Position/designation must match an active position for the selected agency.');
      $this->redirect('/employees');
      return;
    }

    $dailyRate = (float)($positionRate['daily_rate'] ?? 0);
    $hourlyRate = (float)($positionRate['hourly_rate'] ?? 0);

    $bioUidRaw = trim((string)($_POST['biometrics_uid'] ?? ''));
    $bioUid = ($bioUidRaw === '') ? null : $bioUidRaw;

    if ($bioUid !== null && $this->findBiometricConflictForAgency($agencyId, $bioUid)) {
      flash_set('error', 'Biometrics UID is already used by an active employee in this building.');
      $this->redirect('/employees');
      return;
    }

    if ($bioUid !== null) {
      $st = DB::pdo()->prepare("SELECT id, status FROM employees WHERE agency_id=? AND biometrics_uid=? LIMIT 1");
      $st->execute([$agencyId, $bioUid]);
      $row = $st->fetch();

      if ($row) {
        $rowStatus = (string)($row['status'] ?? '');
        if ($rowStatus === 'active') {
          flash_set('error', 'Biometrics UID is already used by an ACTIVE employee in this agency.');
          $this->redirect('/employees');
          return;
        }

        $st2 = DB::pdo()->prepare("UPDATE employees SET biometrics_uid=NULL WHERE id=?");
        $st2->execute([(int)$row['id']]);
        EmployeeBiometric::deleteByEmployee((int)$row['id']);
      }
    }

    $newEmpId = Employee::create([
      'agency_id' => $agencyId,
      'employee_no' => $employeeNo,
      'agency_employee_id' => $agencyEmployeeId,
      'first_name' => $first,
      'last_name' => $last,
      'position' => $position,
      'daily_rate' => $dailyRate,
      'hourly_rate' => $hourlyRate,
      'biometrics_uid' => $bioUid,
      'status' => $status,
    ]);
    EmployeeBiometric::syncEmployeeHomeDeviceMappings($newEmpId);

    $photoUploadSaved = false;
    if ($photoUpload !== null) {
      try {
        $storedPhotoPath = $this->storeEmployeePhotoUpload($newEmpId, $photoUpload);
        Employee::updatePhotoPath($newEmpId, $storedPhotoPath);
        $photoUploadSaved = true;
      } catch (\Throwable $e) {
        $photoUploadSaved = false;
      }
    }

    $photoAuditStatus = $photoUpload === null
      ? 'Not provided'
      : ($photoUploadSaved ? 'Uploaded' : 'Upload failed');

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'create',
      'description' =>
        "Manpower Created\n" .
        "System Record ID: {$newEmpId}\n" .
        "Employee Number: {$employeeNo}\n" .
        "Employee ID: " . ($agencyEmployeeId !== '' ? $agencyEmployeeId : 'N/A') . "\n" .
        "Name: {$first} {$last}\n" .
        "Position: {$position}\n" .
        "Agency ID: {$agencyId}\n" .
        "Daily Rate: {$dailyRate}\n" .
        "Hourly Rate: {$hourlyRate}\n" .
        "Photo: {$photoAuditStatus}\n" .
        "Biometrics UID: " . ($bioUid ?? 'NULL') . "\n" .
        "System User: not created",
    ]);

    $successMessage = 'Manpower added successfully. No system user was created for this employee.';
    if ($photoUpload !== null) {
      $successMessage .= $photoUploadSaved
        ? ' Employee photo uploaded successfully.'
        : ' Employee photo could not be saved, so a fallback avatar will still be used.';
    }
    $successMessage .= ' Use the Files action to add 201 files and supporting documents.';

    flash_set('success', $successMessage);
    $this->redirect('/employees');
  }

  private function storePostingRequest(array $u): void {
    $agencyId = $this->resolveAgencyIdForWrite($u, (int)($_POST['agency_id'] ?? 0));
    if ($agencyId <= 0) {
      flash_set('error', 'Agency required.');
      $this->redirect('/employees');
      return;
    }

    if (!$this->canManageAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $first = $this->cleanText($_POST['first_name'] ?? '');
    $last = $this->cleanText($_POST['last_name'] ?? '');
    $position = $this->cleanText($_POST['position'] ?? '');

    if ($first === '' || $last === '' || $position === '') {
      flash_set('error', 'First name, last name, and position/designation are required.');
      $this->redirect('/employees');
      return;
    }

    $dailyRate = max(0, (float)($_POST['daily_rate'] ?? 0));
    $hourlyRate = max(0, (float)($_POST['hourly_rate'] ?? 0));
    $bioUidRaw = trim((string)($_POST['biometrics_uid'] ?? ''));
    $bioUid = $bioUidRaw === '' ? null : $bioUidRaw;

    if ($bioUid !== null && $this->findBiometricConflictForAgency($agencyId, $bioUid)) {
      flash_set('error', 'Biometrics UID is already used by an active employee in this building.');
      $this->redirect('/employees');
      return;
    }

    $catSt = DB::pdo()->prepare("SELECT category FROM agencies WHERE id = ? LIMIT 1");
    $catSt->execute([$agencyId]);
    $agencyCategory = strtolower(trim((string)($catSt->fetchColumn() ?: 'housekeeping')));

    $isSecurity    = $agencyCategory === 'security';
    $initialStatus = $isSecurity ? 'pending_security_head' : 'pending_operation';

    $requestId = ManpowerPostingRequest::create([
      'agency_id'      => $agencyId,
      'first_name'     => $first,
      'last_name'      => $last,
      'position'       => $position,
      'daily_rate'     => $dailyRate,
      'hourly_rate'    => $hourlyRate,
      'biometrics_uid' => $bioUid,
      'submitted_by'   => (int)Auth::id(),
      'remarks'        => $this->cleanNullableText($_POST['remarks'] ?? null),
      'initial_status' => $initialStatus,
    ]);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'create',
      'description' =>
        "Manpower Posting Request Created\n" .
        "Request ID: {$requestId}\n" .
        "Agency ID: {$agencyId}\n" .
        "Name: {$first} {$last}\n" .
        "Position: {$position}\n" .
        "Daily Rate: {$dailyRate}\n" .
        "Hourly Rate: {$hourlyRate}\n" .
        "Biometrics UID: " . ($bioUid ?? 'NULL') . "\n" .
        "Initial Status: {$initialStatus}",
    ]);

    if ($isSecurity) {
      $this->pushWorkflowNotification(
        $this->notificationRecipients($agencyId, ['agency', 'security_head'], ['admin'], [(int)Auth::id()]),
        'manpower_posting_requested',
        'Manpower Posting Submitted',
        "{$first} {$last} was submitted as a manpower posting request and is now waiting for Security Head approval.",
        '/employees'
      );
      flash_set('success', 'Manpower posting submitted and is now pending Security Head approval.');
    } else {
      $this->pushWorkflowNotification(
        $this->notificationRecipients($agencyId, ['agency', 'operation'], ['admin'], [(int)Auth::id()]),
        'manpower_posting_requested',
        'Manpower Posting Submitted',
        "{$first} {$last} was submitted as a manpower posting request and is now waiting for Operation approval.",
        '/employees'
      );
      flash_set('success', 'Manpower posting submitted and is now pending Operation approval.');
    }

    $this->redirect('/employees');
  }

  public function edit(): void {
    Auth::requireRole('admin');
    $this->redirect('/employees');
  }

  /**
   * Update employee + enforce Biometrics UID policy
   */
  public function update(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $emp = Employee::find($id);
    if (!$emp) {
      flash_set('error', 'Employee not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    $photoFile = $_FILES['photo'] ?? null;
    $photoWasProvided = is_array($photoFile)
      && (int)($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $postedAgencyId = (int)($_POST['agency_id'] ?? 0);
    if ($photoWasProvided && $postedAgencyId <= 0) {
      $postedAgencyId = (int)($emp['agency_id'] ?? 0);
    }
    $agencyId = $this->resolveAgencyIdForWrite($u, $postedAgencyId);

    if (!$this->canManageAgency($u, (int)$emp['agency_id'])) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ($agencyId <= 0) {
      flash_set('error', 'Agency required.');
      $this->redirect('/employees');
      return;
    }

    $first = $this->cleanText($_POST['first_name'] ?? '');
    $last = $this->cleanText($_POST['last_name'] ?? '');
    $position = $this->cleanText($_POST['position'] ?? '');
    $employeeNo = $this->cleanText($_POST['employee_no'] ?? '');
    $agencyEmployeeId = $this->cleanText(
      array_key_exists('agency_employee_id', $_POST)
        ? (string)$_POST['agency_employee_id']
        : (string)($emp['agency_employee_id'] ?? '')
    );
    $photoUploadError = null;
    $photoUpload = $this->validatedEmployeePhotoUpload($photoFile, $photoUploadError);

    if ($photoWasProvided) {
      $first = $first !== '' ? $first : $this->cleanText((string)($emp['first_name'] ?? ''));
      $last = $last !== '' ? $last : $this->cleanText((string)($emp['last_name'] ?? ''));
      $position = $position !== '' ? $position : $this->cleanText((string)($emp['position'] ?? ''));
      $employeeNo = $employeeNo !== '' ? $employeeNo : $this->cleanText((string)($emp['employee_no'] ?? ''));
    }

    if ($photoUploadError !== null) {
      flash_set('error', $photoUploadError);
      $this->redirect('/employees');
      return;
    }

    if ($employeeNo === '' || $first === '' || $last === '' || $position === '') {
      flash_set('error', 'Employee Number, first name, last name, and position/designation are required.');
      $this->redirect('/employees');
      return;
    }

    if ($this->employeeNoExistsForAgency($agencyId, $employeeNo, $id)) {
      flash_set('error', 'Employee Number is already used by another manpower record in this agency.');
      $this->redirect('/employees');
      return;
    }

    if ($agencyEmployeeId !== '' && $this->agencyEmployeeIdExistsForAgency($agencyId, $agencyEmployeeId, $id)) {
      flash_set('error', 'Employee ID is already used by another manpower record in this agency.');
      $this->redirect('/employees');
      return;
    }

    $status = $this->normalizeStatus($_POST['status'] ?? ($emp['status'] ?? 'active'));
    $positionRate = $this->payrollPositionRateForAgency($agencyId, $position);
    if ($positionRate === null) {
      flash_set('error', 'Position/designation must match an active position for the selected agency.');
      $this->redirect('/employees');
      return;
    }

    $dailyRate = (float)($positionRate['daily_rate'] ?? 0);
    $hourlyRate = (float)($positionRate['hourly_rate'] ?? 0);

    $bioUidRaw = trim((string)(
      array_key_exists('biometrics_uid', $_POST)
        ? $_POST['biometrics_uid']
        : ($emp['biometrics_uid'] ?? '')
    ));
    $bioUid = ($bioUidRaw === '') ? null : $bioUidRaw;

    if ($bioUid !== null && $this->findBiometricConflictForAgency($agencyId, $bioUid, $id)) {
      flash_set('error', 'Biometrics UID is already used by an active employee in this building.');
      $this->redirect('/employees');
      return;
    }

    if ($bioUid !== null) {
      $st = DB::pdo()->prepare("SELECT id, status FROM employees WHERE agency_id=? AND biometrics_uid=? AND id<>? LIMIT 1");
      $st->execute([$agencyId, $bioUid, $id]);
      $row = $st->fetch();

      if ($row) {
        $rowStatus = (string)($row['status'] ?? '');
        if ($rowStatus === 'active') {
          flash_set('error', 'Biometrics UID is already used by an ACTIVE employee in this agency.');
          $this->redirect('/employees');
          return;
        }

        $st2 = DB::pdo()->prepare("UPDATE employees SET biometrics_uid=NULL WHERE id=?");
        $st2->execute([(int)$row['id']]);
        EmployeeBiometric::deleteByEmployee((int)$row['id']);
      }
    }

    $oldAgencyId = (int)($emp['agency_id'] ?? 0);
    $oldPosition = (string)($emp['position'] ?? '');
    $oldStatus = (string)($emp['status'] ?? 'active');
    $oldEmployeeNo = (string)($emp['employee_no'] ?? '');
    $oldAgencyEmployeeId = (string)($emp['agency_employee_id'] ?? '');
    $oldBioUid = trim((string)($emp['biometrics_uid'] ?? ''));
    $oldDailyRate = (float)($emp['daily_rate'] ?? 0);
    $oldHourlyRate = (float)($emp['hourly_rate'] ?? 0);

    Employee::update($id, [
      'agency_id' => $agencyId,
      'employee_no' => $employeeNo,
      'agency_employee_id' => $agencyEmployeeId,
      'first_name' => $first,
      'last_name' => $last,
      'position' => $position,
      'daily_rate' => $dailyRate,
      'hourly_rate' => $hourlyRate,
      'photo_path' => $emp['photo_path'] ?? null,
      'biometrics_uid' => $bioUid,
      'status' => $status,
    ]);
    EmployeeBiometric::syncEmployeeHomeDeviceMappings($id);

    $photoUploadSaved = false;
    if ($photoUpload !== null) {
      try {
        $storedPhotoPath = $this->storeEmployeePhotoUpload($id, $photoUpload, (string)($emp['photo_path'] ?? ''));
        Employee::updatePhotoPath($id, $storedPhotoPath);
        $photoUploadSaved = true;
      } catch (\Throwable $e) {
        $photoUploadSaved = false;
      }
    }

    $changes = [];

    if ($oldAgencyId !== $agencyId) {
      $changes[] = "Agency ID: {$oldAgencyId} -> {$agencyId}";
    }
    if ($oldPosition !== $position) {
      $changes[] = "Position: {$oldPosition} -> {$position}";
    }
    if ($oldStatus !== $status) {
      $changes[] = "Status: {$oldStatus} -> {$status}";
    }
    if ($oldEmployeeNo !== $employeeNo) {
      $changes[] = "Employee Number: {$oldEmployeeNo} -> {$employeeNo}";
    }
    if ($oldAgencyEmployeeId !== $agencyEmployeeId) {
      $changes[] = "Employee ID: " . ($oldAgencyEmployeeId !== '' ? $oldAgencyEmployeeId : 'N/A') . " -> " . ($agencyEmployeeId !== '' ? $agencyEmployeeId : 'N/A');
    }
    if ($oldBioUid !== (string)($bioUid ?? '')) {
      $changes[] = "Biometrics UID: " . ($oldBioUid !== '' ? $oldBioUid : 'NULL') . " -> " . ($bioUid ?? 'NULL');
    }
    if ((float)$oldDailyRate !== (float)$dailyRate) {
      $changes[] = "Daily Rate: {$oldDailyRate} -> {$dailyRate}";
    }
    if ((float)$oldHourlyRate !== (float)$hourlyRate) {
      $changes[] = "Hourly Rate: {$oldHourlyRate} -> {$hourlyRate}";
    }
    if ($photoUploadSaved) {
      $changes[] = "Photo: updated";
    }
    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Updated\n" .
        "System Record ID: {$id}\n" .
        "Employee Number: {$employeeNo}\n" .
        "Employee ID: " . ($agencyEmployeeId !== '' ? $agencyEmployeeId : 'N/A') . "\n" .
        "Name: {$first} {$last}\n" .
        "Agency ID: {$agencyId}\n" .
        (!empty($changes) ? implode("\n", $changes) : "No material field changes captured"),
    ]);

    $successMessage = 'Manpower updated successfully.';
    if ($photoUpload !== null) {
      $successMessage .= $photoUploadSaved
        ? ' Employee photo updated successfully.'
        : ' Employee photo could not be saved, so the previous image was kept.';
    }
    flash_set('success', $successMessage);
    $this->redirect('/employees');
  }

  public function storeEmployeeFile(): void {
    Auth::requireRole('admin','agency');

    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $employee = Employee::find($employeeId);
    if (!$employee) {
      flash_set('error', 'Employee not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    if (!$this->canManageAgency($u, (int)($employee['agency_id'] ?? 0))) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $fileUploadErrors = [];
    $fileUploads = $this->validatedEmployeeFileUploads($_FILES['employee_file'] ?? null, $fileUploadErrors);
    if (!empty($fileUploadErrors) || empty($fileUploads)) {
      flash_set('error', !empty($fileUploadErrors) ? implode(' ', $fileUploadErrors) : 'Please choose one or more 201 or employee documents to upload.');
      $this->redirect('/employees');
      return;
    }

    $storedNames = [];
    try {
      foreach ($fileUploads as $fileUpload) {
        $storedFilePath = $this->storeEmployeeFileUpload($employeeId, $fileUpload);
        $this->createEmployeeFileRecord(
          $employeeId,
          $storedFilePath,
          (string)($fileUpload['original_name'] ?? ''),
          (string)($fileUpload['extension'] ?? '')
        );
        $storedNames[] = (string)($fileUpload['original_name'] ?? basename(str_replace('\\', '/', $storedFilePath)));
      }
    } catch (\Throwable $e) {
      flash_set('error', 'One or more employee files could not be saved.');
      $this->redirect('/employees');
      return;
    }

    $displayName = trim((string)($employee['first_name'] ?? '') . ' ' . (string)($employee['last_name'] ?? ''));
    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'create',
      'description' =>
        "Employee File Uploaded\n" .
        "System Record ID: {$employeeId}\n" .
        "Employee Number: " . (string)($employee['employee_no'] ?? '') . "\n" .
        "Name: {$displayName}\n" .
        "Files: " . implode(', ', $storedNames),
    ]);

    $count = count($storedNames);
    flash_set('success', $count === 1 ? 'Employee file uploaded successfully.' : "{$count} employee files uploaded successfully.");
    $this->redirect('/employees');
  }

  /**
   * Finance/Admin dedicated manpower rate entry update.
   * Only updates daily_rate and hourly_rate.
   */
  public function updateRates(): void {
    Auth::requireRole('admin','finance');

    $id = (int)($_POST['id'] ?? 0);
    $emp = Employee::find($id);
    if (!$emp) {
      flash_set('error', 'Employee not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    $agencyId = (int)($emp['agency_id'] ?? 0);

    if (!$this->canManageAgencyRates($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $dailyRate = max(0, (float)($_POST['daily_rate'] ?? $emp['daily_rate'] ?? 0));
    $hourlyRate = max(0, (float)($_POST['hourly_rate'] ?? $emp['hourly_rate'] ?? 0));

    $first = (string)($emp['first_name'] ?? '');
    $last = (string)($emp['last_name'] ?? '');
    $employeeNo = (string)($emp['employee_no'] ?? '');

    $oldDailyRate = (float)($emp['daily_rate'] ?? 0);
    $oldHourlyRate = (float)($emp['hourly_rate'] ?? 0);

    Employee::update($id, [
      'agency_id' => $agencyId,
      'employee_no' => $employeeNo,
      'agency_employee_id' => $emp['agency_employee_id'] ?? null,
      'first_name' => $first,
      'last_name' => $last,
      'position' => (string)($emp['position'] ?? ''),
      'daily_rate' => $dailyRate,
      'hourly_rate' => $hourlyRate,
      'photo_path' => $emp['photo_path'] ?? null,
      'biometrics_uid' => $emp['biometrics_uid'] ?? null,
      'status' => (string)($emp['status'] ?? 'active'),
    ]);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Rate Updated\n" .
        "System Record ID: {$id}\n" .
        "Employee Number: {$employeeNo}\n" .
        "Name: {$first} {$last}\n" .
        "Agency ID: {$agencyId}\n" .
        "Daily Rate: {$oldDailyRate} -> {$dailyRate}\n" .
        "Hourly Rate: {$oldHourlyRate} -> {$hourlyRate}",
    ]);

    flash_set('success', 'Manpower rates updated successfully.');
    $this->redirect('/employees');
  }

  /**
   * Create a manpower/schedule proposal instead of directly applying live changes.
   *
   * Current employee table does not contain shift_start / shift_end / rest_days,
   * so proposal current values are left null/blank unless sourced elsewhere.
   */
  public function storeScheduleProposal(): void {
    Auth::requireRole('agency');

    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $employee = Employee::find($employeeId);

    if (!$employee) {
      flash_set('error', 'Employee not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    $agencyId = (int)($employee['agency_id'] ?? 0);

    if (!$this->canManageAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $proposalId = ManpowerScheduleProposal::create([
      'employee_id' => $employeeId,
      'agency_id' => $agencyId,
      'current_position' => $employee['position'] ?? null,
      'proposed_position' => $this->cleanText($_POST['proposed_position'] ?? ($employee['position'] ?? '')),
      'current_shift_start' => null,
      'proposed_shift_start' => $this->normalizeTimeOrNull($_POST['proposed_shift_start'] ?? null),
      'current_shift_end' => null,
      'proposed_shift_end' => $this->normalizeTimeOrNull($_POST['proposed_shift_end'] ?? null),
      'current_rest_days' => '',
      'proposed_rest_days' => $this->normalizeRestDays($_POST['proposed_rest_days'] ?? '0'),
      'effective_date' => $this->normalizeDateOrNull($_POST['effective_date'] ?? null),
      'reason' => $this->cleanNullableText($_POST['reason'] ?? null),
      'status' => 'draft',
      'requested_by' => (int)Auth::id(),
      'requested_at' => date('Y-m-d H:i:s'),
      'remarks' => null,
    ]);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'create',
      'description' =>
        "Manpower Schedule Proposal Created\n" .
        "Proposal ID: {$proposalId}\n" .
        "System Record ID: {$employeeId}\n" .
        "Employee Number: " . ($employee['employee_no'] ?? '') . "\n" .
        "Agency ID: {$agencyId}",
    ]);

    flash_set('success', 'Manpower schedule proposal created in draft status.');
    $this->redirect('/employees');
  }

  public function submitScheduleProposal(): void {
    Auth::requireRole('agency');

    $id = (int)($_POST['id'] ?? 0);
    $proposal = ManpowerScheduleProposal::find($id);

    if (!$proposal) {
      flash_set('error', 'Proposal not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    $agencyId = (int)($proposal['agency_id'] ?? 0);

    if (!$this->canManageAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $status = (string)($proposal['status'] ?? 'draft');
    if (!in_array($status, ['draft', 'rejected'], true)) {
      flash_set('error', 'Only draft or rejected proposals can be submitted.');
      $this->redirect('/employees');
      return;
    }

    ManpowerScheduleProposal::submit($id, (int)Auth::id());

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Schedule Proposal Submitted\n" .
        "Proposal ID: {$id}\n" .
        "System Record ID: " . (int)($proposal['employee_id'] ?? 0) . "\n" .
        "Agency ID: {$agencyId}",
    ]);

    $submittedAgency = Agency::find($agencyId);
    $submittedCategory = $submittedAgency ? strtolower(trim((string)($submittedAgency['category'] ?? 'housekeeping'))) : 'housekeeping';
    // Security proposals go only to the security head; housekeeping proposals go to operation and bu_head.
    $notifyRoles = $submittedCategory === 'security'
      ? ['agency', 'security_head']
      : ['agency', 'operation', 'bu_head'];

    $this->pushWorkflowNotification(
      $this->notificationRecipients($agencyId, $notifyRoles, [], [(int)($proposal['requested_by'] ?? 0), (int)Auth::id()]),
      'schedule_proposal_submitted',
      'Manpower Schedule Proposal Submitted',
      "Schedule proposal #{$id} was submitted for review.",
      '/employees'
    );

    flash_set('success', 'Manpower schedule proposal submitted for review.');
    $this->redirect('/employees');
  }

  public function approveScheduleProposal(): void {
    Auth::requireRole('operation','security_head');

    $id = (int)($_POST['id'] ?? 0);
    $proposal = ManpowerScheduleProposal::find($id);

    if (!$proposal) {
      flash_set('error', 'Proposal not found.');
      $this->redirect('/employees');
      return;
    }

    if ((string)($proposal['status'] ?? '') !== 'submitted') {
      flash_set('error', 'Only submitted proposals can be approved.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    $role = strtolower((string)($u['role'] ?? ''));
    $agency = Agency::find((int)($proposal['agency_id'] ?? 0));
    $agencyCategory = $agency ? strtolower(trim((string)($agency['category'] ?? 'housekeeping'))) : 'housekeeping';

    if ($role === 'operation' && $agencyCategory !== 'housekeeping') {
      flash_set('error', 'Operation can only approve proposals for housekeeping agencies.');
      $this->redirect('/employees');
      return;
    }

    if ($role === 'security_head' && $agencyCategory !== 'security') {
      flash_set('error', 'Security Head can only approve proposals for security agencies.');
      $this->redirect('/employees');
      return;
    }

    if (!$this->canViewAgencyScoped($u, (int)($proposal['agency_id'] ?? 0))) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);

    if ($agencyCategory === 'security') {
      // Security Head is the final approver for security agencies — no BU Head step.
      ManpowerScheduleProposal::finalApprove($id, (int)Auth::id(), $remarks);

      AuditLog::create([
        'user_id' => (int)Auth::id(),
        'action' => 'update',
        'description' =>
          "Manpower Schedule Proposal Approved (Security)\n" .
          "Proposal ID: {$id}\n" .
          "System Record ID: " . (int)($proposal['employee_id'] ?? 0) . "\n" .
          "Agency ID: " . (int)($proposal['agency_id'] ?? 0) . "\n" .
          "Approver Role: {$role}",
      ]);

      $this->pushWorkflowNotification(
        $this->notificationRecipients((int)($proposal['agency_id'] ?? 0), ['agency', 'operation'], [], [(int)($proposal['requested_by'] ?? 0), (int)Auth::id()]),
        'schedule_proposal_approved',
        'Schedule Proposal Approved',
        "Schedule proposal #{$id} was approved by the Security Head and applied to the employee record.",
        '/employees'
      );

      flash_set('success', 'Manpower schedule proposal approved and applied to employee record.');
    } else {
      // Housekeeping: first-level approval, forwarded to BU Head.
      ManpowerScheduleProposal::operationApprove($id, (int)Auth::id(), $remarks);

      AuditLog::create([
        'user_id' => (int)Auth::id(),
        'action' => 'update',
        'description' =>
          "Manpower Schedule Proposal First Approved\n" .
          "Proposal ID: {$id}\n" .
          "System Record ID: " . (int)($proposal['employee_id'] ?? 0) . "\n" .
          "Agency ID: " . (int)($proposal['agency_id'] ?? 0) . "\n" .
          "Approver Role: {$role}",
      ]);

      $this->pushWorkflowNotification(
        $this->notificationRecipients((int)($proposal['agency_id'] ?? 0), ['agency', 'bu_head'], [], [(int)($proposal['requested_by'] ?? 0), (int)Auth::id()]),
        'schedule_proposal_first_approved',
        'Schedule Proposal First Approved',
        "Schedule proposal #{$id} was approved and is now waiting for BU Head final approval.",
        '/employees'
      );

      flash_set('success', 'Schedule proposal approved and forwarded for BU Head final approval.');
    }

    $this->redirect('/employees');
  }

  public function finalApproveScheduleProposal(): void {
    Auth::requireRole('bu_head');

    $id = (int)($_POST['id'] ?? 0);
    $proposal = ManpowerScheduleProposal::find($id);

    if (!$proposal) {
      flash_set('error', 'Proposal not found.');
      $this->redirect('/employees');
      return;
    }

    if ((string)($proposal['status'] ?? '') !== 'operation_approved') {
      flash_set('error', 'Only operation-approved proposals can be final approved.');
      $this->redirect('/employees');
      return;
    }

    $agency = Agency::find((int)($proposal['agency_id'] ?? 0));
    $agencyCategory = $agency ? strtolower(trim((string)($agency['category'] ?? 'housekeeping'))) : 'housekeeping';
    if ($agencyCategory === 'security') {
      flash_set('error', 'Security agency proposals are approved directly by the Security Head.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    if (!$this->canViewAgencyScoped($u, (int)($proposal['agency_id'] ?? 0))) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);

    ManpowerScheduleProposal::finalApprove($id, (int)Auth::id(), $remarks);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Schedule Proposal Final Approved\n" .
        "Proposal ID: {$id}\n" .
        "System Record ID: " . (int)($proposal['employee_id'] ?? 0) . "\n" .
        "Agency ID: " . (int)($proposal['agency_id'] ?? 0),
    ]);

    $this->pushWorkflowNotification(
      $this->notificationRecipients((int)($proposal['agency_id'] ?? 0), ['agency', 'operation', 'security_head'], [], [(int)($proposal['requested_by'] ?? 0), (int)Auth::id()]),
      'schedule_proposal_approved',
      'Schedule Proposal Fully Approved',
      "Schedule proposal #{$id} was fully approved and applied to the employee record.",
      '/employees'
    );

    flash_set('success', 'Manpower schedule proposal fully approved and applied to employee record.');
    $this->redirect('/employees');
  }

  public function rejectScheduleProposal(): void {
    Auth::requireRole('operation','security_head','bu_head');

    $id = (int)($_POST['id'] ?? 0);
    $proposal = ManpowerScheduleProposal::find($id);

    if (!$proposal) {
      flash_set('error', 'Proposal not found.');
      $this->redirect('/employees');
      return;
    }

    $status = (string)($proposal['status'] ?? '');
    if (!in_array($status, ['submitted', 'operation_approved'], true)) {
      flash_set('error', 'Only submitted or operation-approved proposals can be rejected.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    $role = strtolower((string)($u['role'] ?? ''));
    $agency = Agency::find((int)($proposal['agency_id'] ?? 0));
    $agencyCategory = $agency ? strtolower(trim((string)($agency['category'] ?? 'housekeeping'))) : 'housekeeping';

    if ($role === 'operation' && $agencyCategory !== 'housekeeping') {
      flash_set('error', 'Operation can only reject proposals for housekeeping agencies.');
      $this->redirect('/employees');
      return;
    }

    if ($role === 'security_head' && $agencyCategory !== 'security') {
      flash_set('error', 'Security Head can only reject proposals for security agencies.');
      $this->redirect('/employees');
      return;
    }

    if (!$this->canViewAgencyScoped($u, (int)($proposal['agency_id'] ?? 0))) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);

    ManpowerScheduleProposal::reject($id, (int)Auth::id(), $remarks);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Schedule Proposal Rejected\n" .
        "Proposal ID: {$id}\n" .
        "System Record ID: " . (int)($proposal['employee_id'] ?? 0) . "\n" .
        "Agency ID: " . (int)($proposal['agency_id'] ?? 0) . "\n" .
        "Remarks: " . ($remarks ?? ''),
    ]);

    $this->pushWorkflowNotification(
      $this->notificationRecipients((int)($proposal['agency_id'] ?? 0), ['agency', 'operation', 'security_head', 'bu_head'], [], [(int)($proposal['requested_by'] ?? 0), (int)Auth::id()]),
      'schedule_proposal_rejected',
      'Manpower Schedule Proposal Rejected',
      "Schedule proposal #{$id} was rejected" . ($remarks ? " with remarks: {$remarks}" : '.') ,
      '/employees'
    );

    flash_set('success', 'Manpower schedule proposal rejected.');
    $this->redirect('/employees');
  }

  /**
   * Admin-only inactive action
   * - Sets employee status to inactive
   * - Clears biometrics_uid
   */
  public function deactivate(): void {
    Auth::requireRole('admin');

    $id = (int)($_POST['id'] ?? 0);
    $emp = Employee::find($id);
    if (!$emp) {
      flash_set('error', 'Employee not found.');
      $this->redirect('/employees');
      return;
    }

    Employee::deactivate($id);
    EmployeeBiometric::deleteByEmployee($id);

    $employeeNo = trim((string)($emp['employee_no'] ?? ''));
    $fullName = trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'deactivate',
      'description' =>
        "Manpower Deactivated\n" .
        "System Record ID: {$id}\n" .
        "Employee Number: {$employeeNo}\n" .
        "Name: {$fullName}\n" .
        "Biometrics UID: cleared",
    ]);

    flash_set('success', 'Employee / manpower record marked inactive.');
    $this->redirect('/employees');
  }

  public function approvePostingByOperation(): void {
    Auth::requireRole('admin','operation');

    $id = (int)($_POST['id'] ?? 0);
    $request = ManpowerPostingRequest::find($id);
    if (!$request) {
      flash_set('error', 'Posting request not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessPostingRequest($u, $request)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ((string)($request['status'] ?? '') !== 'pending_operation') {
      flash_set('error', 'Only requests pending Operation approval can be approved.');
      $this->redirect('/employees');
      return;
    }

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);
    $affectedRows = ManpowerPostingRequest::markOperationApproved($id, (int)Auth::id(), $remarks);
    if ($affectedRows !== 1) {
      flash_set('error', 'Manpower posting approval could not be completed for a single request. Please refresh and try again.');
      $this->redirect('/employees');
      return;
    }

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'update',
      'description' =>
        "Manpower Posting Approved by Operation\n" .
        "Request ID: {$id}\n" .
        "Agency ID: " . (int)($request['agency_id'] ?? 0),
    ]);

    $this->pushWorkflowNotification(
      $this->notificationRecipients((int)($request['agency_id'] ?? 0), ['agency', 'operation', 'bu_head'], ['admin'], [(int)($request['submitted_by'] ?? 0), (int)Auth::id()]),
      'manpower_posting_operation_approved',
      'Manpower Posting Approved by Operation',
      "Posting request #{$id} was approved by Operation and forwarded to BU Head.",
      '/employees'
    );

    flash_set('success', 'Manpower posting approved by Operation and forwarded to BU Head.');
    $this->redirect('/employees');
  }

  public function approvePostingByBuHead(): void {
    Auth::requireRole('admin','bu_head');

    $id = (int)($_POST['id'] ?? 0);
    $request = ManpowerPostingRequest::find($id);
    if (!$request) {
      flash_set('error', 'Posting request not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessPostingRequest($u, $request)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ((string)($request['status'] ?? '') !== 'pending_bu_head') {
      flash_set('error', 'Only requests pending BU Head approval can be approved.');
      $this->redirect('/employees');
      return;
    }

    $agencyId = (int)($request['agency_id'] ?? 0);
    $bioUid = trim((string)($request['biometrics_uid'] ?? ''));
    if ($bioUid !== '' && $this->findBiometricConflictForAgency($agencyId, $bioUid)) {
      flash_set('error', 'Biometrics UID is already used by an active employee in this building.');
      $this->redirect('/employees');
      return;
    }

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);
    $pdo = DB::pdo();
    $startedTransaction = false;

    try {
      if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $startedTransaction = true;
      }

      $employeeNo = Employee::nextEmployeeNo($agencyId);
      $employeeId = Employee::create([
        'agency_id' => $agencyId,
        'employee_no' => $employeeNo,
        'first_name' => (string)($request['first_name'] ?? ''),
        'last_name' => (string)($request['last_name'] ?? ''),
        'position' => (string)($request['position'] ?? ''),
        'daily_rate' => (float)($request['daily_rate'] ?? 0),
        'hourly_rate' => (float)($request['hourly_rate'] ?? 0),
        'biometrics_uid' => $bioUid !== '' ? $bioUid : null,
        'status' => 'active',
      ]);
      EmployeeBiometric::syncEmployeeHomeDeviceMappings($employeeId);

      $affectedRows = ManpowerPostingRequest::markBuHeadApproved($id, (int)Auth::id(), $employeeId, $remarks);
      if ($affectedRows !== 1) {
        throw new \RuntimeException('Posting request update did not affect exactly one row.');
      }

      if ($startedTransaction) {
        $pdo->commit();
      }
    } catch (\Throwable $e) {
      if ($startedTransaction && $pdo->inTransaction()) {
        $pdo->rollBack();
      }

      flash_set('error', 'Manpower posting final approval failed. No changes were saved.');
      $this->redirect('/employees');
      return;
    }

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action' => 'create',
      'description' =>
        "Manpower Posting Final Approved by BU Head\n" .
        "Request ID: {$id}\n" .
        "System Record ID: {$employeeId}\n" .
        "Employee Number: {$employeeNo}\n" .
        "Agency ID: {$agencyId}\n" .
        "System User: not created",
    ]);

    $this->pushWorkflowNotification(
      $this->notificationRecipients($agencyId, ['agency', 'operation', 'bu_head'], ['admin'], [(int)($request['submitted_by'] ?? 0), (int)Auth::id()]),
      'manpower_posting_approved',
      'Manpower Posting Final Approved',
      "Posting request #{$id} was fully approved and employee #{$employeeNo} was created.",
      '/employees'
    );

    flash_set('success', 'Manpower posting fully approved. Employee created successfully with no system user.');
    $this->redirect('/employees');
  }

  public function approvePostingBySecurityHead(): void {
    Auth::requireRole('admin','security_head');

    $id = (int)($_POST['id'] ?? 0);
    $request = ManpowerPostingRequest::find($id);
    if (!$request) {
      flash_set('error', 'Posting request not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessPostingRequest($u, $request)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ((string)($request['status'] ?? '') !== 'pending_security_head') {
      flash_set('error', 'Only requests pending Security Head approval can be approved here.');
      $this->redirect('/employees');
      return;
    }

    $agencyId = (int)($request['agency_id'] ?? 0);
    $bioUid   = trim((string)($request['biometrics_uid'] ?? ''));
    if ($bioUid !== '' && $this->findBiometricConflictForAgency($agencyId, $bioUid)) {
      flash_set('error', 'Biometrics UID is already used by an active employee in this building.');
      $this->redirect('/employees');
      return;
    }

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);
    $pdo = DB::pdo();
    $startedTransaction = false;

    try {
      if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $startedTransaction = true;
      }

      $employeeNo = Employee::nextEmployeeNo($agencyId);
      $employeeId = Employee::create([
        'agency_id'      => $agencyId,
        'employee_no'    => $employeeNo,
        'first_name'     => (string)($request['first_name'] ?? ''),
        'last_name'      => (string)($request['last_name'] ?? ''),
        'position'       => (string)($request['position'] ?? ''),
        'daily_rate'     => (float)($request['daily_rate'] ?? 0),
        'hourly_rate'    => (float)($request['hourly_rate'] ?? 0),
        'biometrics_uid' => $bioUid !== '' ? $bioUid : null,
        'status'         => 'active',
      ]);
      EmployeeBiometric::syncEmployeeHomeDeviceMappings($employeeId);

      $affectedRows = ManpowerPostingRequest::markSecurityHeadApproved($id, (int)Auth::id(), $employeeId, $remarks);
      if ($affectedRows !== 1) {
        throw new \RuntimeException('Posting request update did not affect exactly one row.');
      }

      if ($startedTransaction) {
        $pdo->commit();
      }
    } catch (\Throwable $e) {
      if ($startedTransaction && $pdo->inTransaction()) {
        $pdo->rollBack();
      }

      flash_set('error', 'Manpower posting approval failed. No changes were saved.');
      $this->redirect('/employees');
      return;
    }

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action'  => 'create',
      'description' =>
        "Manpower Posting Approved by Security Head\n" .
        "Request ID: {$id}\n" .
        "System Record ID: {$employeeId}\n" .
        "Employee Number: {$employeeNo}\n" .
        "Agency ID: {$agencyId}",
    ]);

    $this->pushWorkflowNotification(
      $this->notificationRecipients($agencyId, ['agency', 'security_head'], ['admin'], [(int)($request['submitted_by'] ?? 0), (int)Auth::id()]),
      'manpower_posting_approved',
      'Manpower Posting Approved',
      "Posting request #{$id} was approved by Security Head and employee #{$employeeNo} was created.",
      '/employees'
    );

    flash_set('success', 'Manpower posting approved by Security Head. Employee created successfully.');
    $this->redirect('/employees');
  }

  public function rejectPosting(): void {
    Auth::requireRole('admin','operation','bu_head','security_head');

    $id = (int)($_POST['id'] ?? 0);
    $request = ManpowerPostingRequest::find($id);
    if (!$request) {
      flash_set('error', 'Posting request not found.');
      $this->redirect('/employees');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessPostingRequest($u, $request)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $status = (string)($request['status'] ?? '');
    $role   = (string)($u['role'] ?? '');

    if ($role === 'operation' && $status !== 'pending_operation') {
      flash_set('error', 'Operation can reject only requests pending Operation approval.');
      $this->redirect('/employees');
      return;
    }
    if ($role === 'security_head' && $status !== 'pending_security_head') {
      flash_set('error', 'Security Head can reject only requests pending Security Head approval.');
      $this->redirect('/employees');
      return;
    }
    if ($role === 'bu_head' && $status !== 'pending_bu_head') {
      flash_set('error', 'BU Head can reject only requests pending BU Head approval.');
      $this->redirect('/employees');
      return;
    }

    $resolvedRole = $role;
    if ($role === 'admin') {
      $resolvedRole = match ($status) {
        'pending_security_head' => 'security_head',
        'pending_bu_head'       => 'bu_head',
        default                 => 'operation',
      };
    }

    $remarks = $this->cleanNullableText($_POST['remarks'] ?? null);
    ManpowerPostingRequest::reject($id, (int)Auth::id(), $resolvedRole, $remarks);

    AuditLog::create([
      'user_id' => (int)Auth::id(),
      'action'  => 'update',
      'description' =>
        "Manpower Posting Rejected\n" .
        "Request ID: {$id}\n" .
        "Agency ID: " . (int)($request['agency_id'] ?? 0) . "\n" .
        "Rejected by role: {$resolvedRole}\n" .
        "Remarks: " . ($remarks ?? ''),
    ]);

    $notifyRoles = $status === 'pending_security_head'
      ? ['agency', 'security_head']
      : ['agency', 'operation', 'bu_head'];

    $this->pushWorkflowNotification(
      $this->notificationRecipients((int)($request['agency_id'] ?? 0), $notifyRoles, ['admin'], [(int)($request['submitted_by'] ?? 0), (int)Auth::id()]),
      'manpower_posting_rejected',
      'Manpower Posting Rejected',
      "Posting request #{$id} was rejected" . ($remarks ? " with remarks: {$remarks}" : '.'),
      '/employees'
    );

    flash_set('success', 'Manpower posting request rejected.');
    $this->redirect('/employees');
  }

  private function resolveAgencyIdForWrite(array $user, int $postedAgencyId): int {
    if (($user['role'] ?? '') === 'agency') {
      return (int)($user['agency_id'] ?? 0);
    }
    return $postedAgencyId;
  }

  private function canManageAgency(array $user, int $agencyId): bool {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    return false;
  }

  private function canManageAgencyRates(array $user, int $agencyId): bool {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin') {
      return true;
    }

    if (!in_array($role, ['finance', 'finance_supervisor'], true)) {
      return false;
    }

    $agency = Agency::find($agencyId);
    if (!$agency) {
      return false;
    }

    $buildingIds = $this->userBuildingIds($user);
    return Agency::overlapsBuildings($agency, $buildingIds);
  }

  private function employeeNoExistsForAgency(int $agencyId, string $employeeNo, ?int $excludeEmployeeId = null): bool {
    $employeeNo = trim($employeeNo);
    if ($agencyId <= 0 || $employeeNo === '') {
      return false;
    }

    $sql = "SELECT id FROM employees WHERE agency_id = ? AND LOWER(employee_no) = LOWER(?)";
    $params = [$agencyId, $employeeNo];

    if ($excludeEmployeeId !== null && $excludeEmployeeId > 0) {
      $sql .= " AND id <> ?";
      $params[] = $excludeEmployeeId;
    }

    $sql .= " LIMIT 1";
    $st = DB::pdo()->prepare($sql);
    $st->execute($params);

    return (bool)$st->fetchColumn();
  }

  private function agencyEmployeeIdExistsForAgency(int $agencyId, string $agencyEmployeeId, ?int $excludeEmployeeId = null): bool {
    $agencyEmployeeId = trim($agencyEmployeeId);
    if ($agencyId <= 0 || $agencyEmployeeId === '') {
      return false;
    }

    $sql = "SELECT id FROM employees WHERE agency_id = ? AND LOWER(agency_employee_id) = LOWER(?)";
    $params = [$agencyId, $agencyEmployeeId];

    if ($excludeEmployeeId !== null && $excludeEmployeeId > 0) {
      $sql .= " AND id <> ?";
      $params[] = $excludeEmployeeId;
    }

    $sql .= " LIMIT 1";
    $st = DB::pdo()->prepare($sql);
    $st->execute($params);

    return (bool)$st->fetchColumn();
  }

  private function canAccessEmployeeRecord(array $user, array $employee): bool {
    $role = (string)($user['role'] ?? '');
    $empAgency = (int)($employee['agency_id'] ?? 0);

    if (in_array($role, ['admin', 'operation'], true)) {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $empAgency;
    }

    if (in_array($role, ['finance', 'bu_head', 'finance_supervisor', 'security_head'], true)) {
      return $this->canViewAgencyScoped($user, $empAgency);
    }

    return false;
  }

  private function canViewAgencyScoped(array $user, int $agencyId): bool {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin') {
      return true;
    }

    if ($role === 'operation') {
      $agency = Agency::find($agencyId);
      return $agency && strtolower(trim(($agency['category'] ?? 'housekeeping'))) === 'housekeeping';
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if (in_array($role, ['finance','bu_head','finance_supervisor','security_head'], true)) {
      $agency = Agency::find($agencyId);
      if (!$agency) {
        return false;
      }

      if ($role === 'security_head' && strtolower(trim(($agency['category'] ?? ''))) !== 'security') {
        return false;
      }

      if ($role === 'operation' && strtolower(trim(($agency['category'] ?? ''))) !== 'housekeeping') {
        return false;
      }

      $buildingIds = $this->userBuildingIds($user);
      return Agency::overlapsBuildings($agency, $buildingIds);
    }

    return false;
  }

  private function canAccessPostingRequest(array $user, array $request): bool {
    $agencyId = (int)($request['agency_id'] ?? 0);
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin') {
      return true;
    }

    if ($role === 'operation') {
      $agency = Agency::find($agencyId);
      return $agency && strtolower(trim(($agency['category'] ?? 'housekeeping'))) === 'housekeeping';
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if (in_array($role, ['bu_head', 'security_head'], true)) {
      return $this->canViewAgencyScoped($user, $agencyId);
    }

    return false;
  }

  private function agenciesForUser(array $user): array {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin') {
      return Agency::all();
    }

    if ($role === 'operation') {
      return array_values(array_filter(Agency::all(), static fn(array $a): bool => strtolower(trim(($a['category'] ?? 'housekeeping'))) === 'housekeeping'));
    }

    if ($role === 'agency') {
      $agencyId = (int)($user['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        return [];
      }
      $agency = Agency::find($agencyId);
      return $agency ? [$agency] : [];
    }

    if (in_array($role, ['finance','bu_head','finance_supervisor','security_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        return [];
      }

      $all = Agency::all();
      return array_values(array_filter($all, function ($agency) use ($buildingIds, $role) {
        if (!Agency::overlapsBuildings($agency, $buildingIds)) {
          return false;
        }
        if ($role === 'security_head') {
          return strtolower(trim(($agency['category'] ?? ''))) === 'security';
        }
        if ($role === 'operation') {
          return strtolower(trim(($agency['category'] ?? ''))) === 'housekeeping';
        }
        return true;
      }));
    }

    return [];
  }

  private function selectedAgencyFilter(array $user): ?int {
    $role = (string)($user['role'] ?? '');

    if ($role === 'agency') {
      $agencyId = (int)($user['agency_id'] ?? 0);
      return $agencyId > 0 ? $agencyId : null;
    }

    $agencyId = (int)($_GET['agency_id'] ?? 0);
    if ($agencyId <= 0) {
      return null;
    }

    if (!$this->canViewAgencyScoped($user, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    return $agencyId;
  }

  private function selectedEmployeeStatusFilter($value): ?string {
    $status = strtolower(trim((string)$value));
    return in_array($status, ['active', 'inactive'], true) ? $status : null;
  }

  private function visibleEmployeesForUser(array $user, ?int $agencyId, ?string $statusFilter): array {
    $role = (string)($user['role'] ?? '');

    if ($role === 'agency') {
      $rows = Employee::all((int)($user['agency_id'] ?? 0));
    } elseif ($agencyId !== null && $agencyId > 0) {
      $rows = Employee::all($agencyId);
    } elseif ($role === 'admin') {
      $rows = Employee::all();
    } elseif ($role === 'operation') {
      $rows = Employee::all();
    } elseif (in_array($role, ['finance', 'bu_head', 'finance_supervisor', 'security_head'], true)) {
      $visibleAgencyIds = array_map(
        static fn(array $agency): int => (int)($agency['id'] ?? 0),
        $this->agenciesForUser($user)
      );
      $visibleAgencyIds = array_values(array_filter($visibleAgencyIds, static fn(int $id): bool => $id > 0));

      if (empty($visibleAgencyIds)) {
        return [];
      }

      $rows = array_values(array_filter(
        Employee::all(),
        static fn(array $employee): bool => in_array((int)($employee['agency_id'] ?? 0), $visibleAgencyIds, true)
      ));
    } else {
      return [];
    }

    if ($statusFilter !== null) {
      $rows = array_values(array_filter($rows, static function (array $employee) use ($statusFilter): bool {
        return strtolower((string)($employee['status'] ?? '')) === $statusFilter;
      }));
    }

    return array_values($rows);
  }

  private function latestReleasedPayrollRunIdsByEmployee(array $employeeIds): array {
    $employeeIds = array_values(array_unique(array_filter(array_map('intval', $employeeIds), static fn(int $id): bool => $id > 0)));
    if (empty($employeeIds)) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
    $st = DB::pdo()->prepare("
      SELECT
        pi.employee_id,
        MAX(pr.id) AS payroll_run_id
      FROM payroll_items pi
      INNER JOIN payroll_runs pr ON pr.id = pi.payroll_run_id
      WHERE pr.status = 'treasury_released'
        AND pi.employee_id IN ($placeholders)
      GROUP BY pi.employee_id
    ");
    $st->execute($employeeIds);

    $rows = $st->fetchAll();
    $map = [];

    if (is_array($rows)) {
      foreach ($rows as $row) {
        if (!is_array($row)) {
          continue;
        }

        $employeeId = (int)($row['employee_id'] ?? 0);
        $runId = (int)($row['payroll_run_id'] ?? 0);
        if ($employeeId > 0 && $runId > 0) {
          $map[$employeeId] = $runId;
        }
      }
    }

    return $map;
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

  private function payrollPositionProfiles(?int $agencyId = null): array {
    DB::pdo()->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS agency_id INT NULL AFTER id
    ");

    DB::pdo()->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER multiplier_profile_id
    ");

    $sql = "
      SELECT
        agency_id,
        position_name,
        rates_description,
        monthly_salary,
        daily_rate,
        hourly_rate
      FROM payroll_positions
      WHERE is_active = 1
      ORDER BY position_name ASC
    ";
    $params = [];

    if ($agencyId !== null && $agencyId > 0) {
      $sql = str_replace('WHERE is_active = 1', 'WHERE is_active = 1 AND agency_id = ?', $sql);
      $params[] = $agencyId;
    }

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);

    $rows = $st ? $st->fetchAll() : [];
    $profiles = [];

    if (is_array($rows)) {
      foreach ($rows as $row) {
        if (!is_array($row)) {
          continue;
        }

        $name = trim((string)($row['position_name'] ?? ''));
        if ($name === '') {
          continue;
        }

        $profiles[] = [
          'agency_id' => (int)($row['agency_id'] ?? 0),
          'position_name' => $name,
          'rates_description' => (string)($row['rates_description'] ?? ''),
          'monthly_salary' => (float)($row['monthly_salary'] ?? 0),
          'daily_rate' => (float)($row['daily_rate'] ?? 0),
          'hourly_rate' => (float)($row['hourly_rate'] ?? 0),
        ];
      }
    }

    return $profiles;
  }

  private function payrollPositionRateMap(): array {
    $map = [];

    foreach ($this->payrollPositionProfiles() as $profile) {
      $agencyId = (int)($profile['agency_id'] ?? 0);
      $key = $this->normalizePositionLookupKey((string)($profile['position_name'] ?? ''));
      if ($agencyId <= 0 || $key === '') {
        continue;
      }

      if (!isset($map[$agencyId])) {
        $map[$agencyId] = [];
      }

      $map[$agencyId][$key] = [
        'daily_rate' => (float)($profile['daily_rate'] ?? 0),
        'hourly_rate' => (float)($profile['hourly_rate'] ?? 0),
      ];
    }

    return $map;
  }

  private function payrollPositionRateForAgency(int $agencyId, string $position): ?array {
    if ($agencyId <= 0) {
      return null;
    }

    $lookupKey = $this->normalizePositionLookupKey($position);
    if ($lookupKey === '') {
      return null;
    }

    foreach ($this->payrollPositionProfiles($agencyId) as $profile) {
      if ($this->normalizePositionLookupKey((string)($profile['position_name'] ?? '')) !== $lookupKey) {
        continue;
      }

      return [
        'daily_rate' => (float)($profile['daily_rate'] ?? 0),
        'hourly_rate' => (float)($profile['hourly_rate'] ?? 0),
      ];
    }

    return null;
  }

  private function normalizePositionLookupKey(string $position): string {
    $position = strtolower(trim($position));
    $position = preg_replace('/\s+/', ' ', $position) ?? '';
    return $position;
  }

  private function ensureEmployeeFilesTable(): void {
    DB::pdo()->exec("
      CREATE TABLE IF NOT EXISTS employee_files (
        id INT NOT NULL AUTO_INCREMENT,
        employee_id INT NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        original_name VARCHAR(255) DEFAULT NULL,
        file_type VARCHAR(50) DEFAULT NULL,
        uploaded_by INT DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_employee_files_employee (employee_id),
        KEY idx_employee_files_uploaded_by (uploaded_by)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");
  }

  private function employeeFilesByEmployeeIds(array $employeeIds): array {
    $employeeIds = array_values(array_unique(array_filter(array_map('intval', $employeeIds), static fn(int $id): bool => $id > 0)));
    if (empty($employeeIds)) {
      return [];
    }

    $this->ensureEmployeeFilesTable();

    $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
    $st = DB::pdo()->prepare("
      SELECT id, employee_id, file_path, original_name, file_type, uploaded_by, created_at
      FROM employee_files
      WHERE employee_id IN ({$placeholders})
      ORDER BY created_at DESC, id DESC
    ");
    $st->execute($employeeIds);

    $grouped = [];
    foreach ($st->fetchAll() as $row) {
      $employeeId = (int)($row['employee_id'] ?? 0);
      if ($employeeId <= 0) {
        continue;
      }
      if (!isset($grouped[$employeeId])) {
        $grouped[$employeeId] = [];
      }
      $grouped[$employeeId][] = $row;
    }

    return $grouped;
  }

  private function createEmployeeFileRecord(int $employeeId, string $filePath, string $originalName, string $fileType): void {
    $this->ensureEmployeeFilesTable();

    $st = DB::pdo()->prepare("
      INSERT INTO employee_files (employee_id, file_path, original_name, file_type, uploaded_by, created_at)
      VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $st->execute([
      $employeeId,
      $filePath,
      $originalName !== '' ? $originalName : basename(str_replace('\\', '/', $filePath)),
      $fileType !== '' ? $fileType : null,
      Auth::id() ? (int)Auth::id() : null,
    ]);
  }

  private function findBiometricConflictForAgency(
    int $agencyId,
    ?string $uid,
    ?int $excludeEmployeeId = null
  ): ?array {
    $uid = trim((string)$uid);
    if ($agencyId <= 0 || $uid === '') {
      return null;
    }

    $agency = Agency::find($agencyId);
    $buildingIds = $agency ? Agency::assignedBuildingIds($agency) : [];

    foreach ($buildingIds as $buildingId) {
      $conflict = Employee::findActiveByBuildingAndBiometricsUid($buildingId, $uid, $excludeEmployeeId);
      if ($conflict) {
        return $conflict;
      }
    }

    $existing = Employee::findActiveByAgencyAndBiometricsUid($agencyId, $uid);
    if (!$existing) {
      return null;
    }

    if ($excludeEmployeeId !== null && (int)($existing['id'] ?? 0) === $excludeEmployeeId) {
      return null;
    }

    return $existing;
  }

  private function validatedEmployeePhotoUpload($file, ?string &$error = null): ?array {
    $error = null;

    if (!is_array($file)) {
      return null;
    }

    $uploadError = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError === UPLOAD_ERR_NO_FILE) {
      return null;
    }

    if ($uploadError !== UPLOAD_ERR_OK) {
      $error = in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        ? 'Employee photo must be 5 MB or smaller.'
        : 'Employee photo upload failed. Please try again.';
      return null;
    }

    $tmpName = trim((string)($file['tmp_name'] ?? ''));
    $originalName = trim((string)($file['name'] ?? 'employee_photo'));
    $size = (int)($file['size'] ?? 0);

    if ($tmpName === '' || (!is_uploaded_file($tmpName) && !is_file($tmpName))) {
      $error = 'Employee photo upload failed because the temporary file is missing.';
      return null;
    }

    if ($size <= 0) {
      $error = 'Employee photo upload is empty.';
      return null;
    }

    if ($size > (5 * 1024 * 1024)) {
      $error = 'Employee photo must be 5 MB or smaller.';
      return null;
    }

    $ext = strtolower((string)pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = [
      'jpg' => 'jpg',
      'jpeg' => 'jpg',
      'png' => 'png',
      'gif' => 'gif',
      'webp' => 'webp',
    ];

    if (!isset($allowedExtensions[$ext])) {
      $error = 'Supported employee photo formats are JPG, PNG, GIF, and WEBP.';
      return null;
    }

    $mime = '';
    if (function_exists('finfo_open')) {
      $finfo = finfo_open(FILEINFO_MIME_TYPE);
      if ($finfo) {
        $mime = (string)finfo_file($finfo, $tmpName);
        finfo_close($finfo);
      }
    }

    $allowedMimes = [
      'image/jpeg',
      'image/pjpeg',
      'image/png',
      'image/gif',
      'image/webp',
    ];

    if ($mime !== '' && !in_array(strtolower($mime), $allowedMimes, true)) {
      $error = 'The uploaded employee photo is not a supported image file.';
      return null;
    }

    return [
      'tmp_name' => $tmpName,
      'extension' => $allowedExtensions[$ext],
    ];
  }

  private function validatedEmployeeFileUpload($file, ?string &$error = null): ?array {
    $error = null;

    if (!is_array($file)) {
      return null;
    }

    $uploadError = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError === UPLOAD_ERR_NO_FILE) {
      return null;
    }

    if ($uploadError !== UPLOAD_ERR_OK) {
      $error = 'Employee file upload failed. Please try again.';
      return null;
    }

    $tmpName = trim((string)($file['tmp_name'] ?? ''));
    $originalName = trim((string)($file['name'] ?? 'employee_file'));
    $size = (int)($file['size'] ?? 0);

    if ($tmpName === '' || (!is_uploaded_file($tmpName) && !is_file($tmpName))) {
      $error = 'Employee file upload failed because the temporary file is missing.';
      return null;
    }

    if ($size <= 0) {
      $error = 'Employee file upload is empty.';
      return null;
    }

    if ($size > (10 * 1024 * 1024)) {
      $error = 'Employee file must be 10 MB or smaller.';
      return null;
    }

    $ext = strtolower((string)pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = [
      'pdf' => 'pdf',
      'doc' => 'doc',
      'docx' => 'docx',
      'xls' => 'xls',
      'xlsx' => 'xlsx',
      'csv' => 'csv',
      'jpg' => 'jpg',
      'jpeg' => 'jpg',
      'png' => 'png',
      'webp' => 'webp',
    ];

    if (!isset($allowedExtensions[$ext])) {
      $error = 'Supported employee file formats are PDF, DOC, DOCX, XLS, XLSX, CSV, JPG, PNG, and WEBP.';
      return null;
    }

    return [
      'tmp_name' => $tmpName,
      'extension' => $allowedExtensions[$ext],
      'original_name' => $originalName,
    ];
  }

  private function validatedEmployeeFileUploads($files, array &$errors = []): array {
    $errors = [];

    if (!is_array($files)) {
      return [];
    }

    $normalizedFiles = [];
    if (is_array($files['name'] ?? null)) {
      $count = count($files['name']);
      for ($i = 0; $i < $count; $i++) {
        $normalizedFiles[] = [
          'name' => $files['name'][$i] ?? '',
          'type' => is_array($files['type'] ?? null) ? ($files['type'][$i] ?? '') : '',
          'tmp_name' => is_array($files['tmp_name'] ?? null) ? ($files['tmp_name'][$i] ?? '') : '',
          'error' => is_array($files['error'] ?? null) ? ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE,
          'size' => is_array($files['size'] ?? null) ? ($files['size'][$i] ?? 0) : 0,
        ];
      }
    } else {
      $normalizedFiles[] = $files;
    }

    $validUploads = [];
    foreach ($normalizedFiles as $file) {
      $uploadError = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
      if ($uploadError === UPLOAD_ERR_NO_FILE) {
        continue;
      }

      $error = null;
      $upload = $this->validatedEmployeeFileUpload($file, $error);
      if ($error !== null || $upload === null) {
        $name = trim((string)($file['name'] ?? 'Selected file'));
        $errors[] = ($name !== '' ? $name . ': ' : '') . ($error ?? 'File could not be validated.');
        continue;
      }

      $validUploads[] = $upload;
    }

    return $validUploads;
  }

  private function storeEmployeePhotoUpload(int $employeeId, array $upload, ?string $existingPhotoPath = null): string {
    $employeeId = (int)$employeeId;
    if ($employeeId <= 0) {
      throw new \RuntimeException('Employee photo cannot be saved without a valid employee ID.');
    }

    $tmpName = trim((string)($upload['tmp_name'] ?? ''));
    $extension = trim((string)($upload['extension'] ?? ''));
    if ($tmpName === '' || $extension === '') {
      throw new \RuntimeException('Employee photo upload data is incomplete.');
    }

    $dir = $this->employeePhotoUploadDir();
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
      throw new \RuntimeException('Employee photo directory could not be created.');
    }

    $filename = 'employee_' . $employeeId . '_' . str_replace('.', '', uniqid('', true)) . '.' . $extension;
    $destination = $dir . DIRECTORY_SEPARATOR . $filename;
    $moved = is_uploaded_file($tmpName)
      ? @move_uploaded_file($tmpName, $destination)
      : @rename($tmpName, $destination);

    if (!$moved) {
      throw new \RuntimeException('Employee photo could not be moved to storage.');
    }

    $photoPath = '/assets/uploads/employees/' . $filename;

    if ($existingPhotoPath !== null && trim($existingPhotoPath) !== '' && trim($existingPhotoPath) !== $photoPath) {
      $this->deleteEmployeePhotoFile($existingPhotoPath);
    }

    return $photoPath;
  }

  private function employeePhotoUploadDir(): string {
    return dirname(__DIR__, 2)
      . DIRECTORY_SEPARATOR . 'public'
      . DIRECTORY_SEPARATOR . 'assets'
      . DIRECTORY_SEPARATOR . 'uploads'
      . DIRECTORY_SEPARATOR . 'employees';
  }

  private function storeEmployeeFileUpload(int $employeeId, array $upload, ?string $existingFilePath = null): string {
    $employeeId = (int)$employeeId;
    if ($employeeId <= 0) {
      throw new \RuntimeException('Employee file cannot be saved without a valid employee ID.');
    }

    $tmpName = trim((string)($upload['tmp_name'] ?? ''));
    $extension = trim((string)($upload['extension'] ?? ''));
    if ($tmpName === '' || $extension === '') {
      throw new \RuntimeException('Employee file upload data is incomplete.');
    }

    $dir = $this->employeeFileUploadDir();
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
      throw new \RuntimeException('Employee file directory could not be created.');
    }

    $filename = 'employee_' . $employeeId . '_' . str_replace('.', '', uniqid('', true)) . '.' . $extension;
    $destination = $dir . DIRECTORY_SEPARATOR . $filename;
    $moved = is_uploaded_file($tmpName)
      ? @move_uploaded_file($tmpName, $destination)
      : @rename($tmpName, $destination);

    if (!$moved) {
      throw new \RuntimeException('Employee file could not be moved to storage.');
    }

    $filePath = '/assets/uploads/employees/files/' . $filename;

    if ($existingFilePath !== null && trim($existingFilePath) !== '' && trim($existingFilePath) !== $filePath) {
      $this->deleteEmployeeFile($existingFilePath);
    }

    return $filePath;
  }

  private function employeeFileUploadDir(): string {
    return $this->employeePhotoUploadDir() . DIRECTORY_SEPARATOR . 'files';
  }

  private function deleteEmployeePhotoFile(?string $photoPath): void {
    $path = $this->employeePhotoFilePath($photoPath);
    if ($path !== null && is_file($path)) {
      @unlink($path);
    }
  }

  private function deleteEmployeeFile(?string $filePath): void {
    $path = $this->employeeFilePath($filePath);
    if ($path !== null && is_file($path)) {
      @unlink($path);
    }
  }

  private function employeePhotoFilePath(?string $photoPath): ?string {
    $photoPath = trim((string)$photoPath);
    if ($photoPath === '') {
      return null;
    }

    $normalized = str_replace('\\', '/', $photoPath);
    $prefix = '/assets/uploads/employees/';
    if (!str_starts_with($normalized, $prefix)) {
      return null;
    }

    $fileName = basename($normalized);
    if ($fileName === '' || $fileName === '.' || $fileName === '..') {
      return null;
    }

    return $this->employeePhotoUploadDir() . DIRECTORY_SEPARATOR . $fileName;
  }

  private function employeeFilePath(?string $filePath): ?string {
    $filePath = trim((string)$filePath);
    if ($filePath === '') {
      return null;
    }

    $normalized = str_replace('\\', '/', $filePath);
    $prefix = '/assets/uploads/employees/files/';
    if (!str_starts_with($normalized, $prefix)) {
      return null;
    }

    $fileName = basename($normalized);
    if ($fileName === '' || $fileName === '.' || $fileName === '..') {
      return null;
    }

    return $this->employeeFileUploadDir() . DIRECTORY_SEPARATOR . $fileName;
  }

  private function cleanText(string $value): string {
    $value = trim($value);
    $value = preg_replace('/\s+/', ' ', $value);
    return (string)$value;
  }

  private function cleanNullableText($value): ?string {
    if ($value === null) {
      return null;
    }

    $value = $this->cleanText((string)$value);
    return $value === '' ? null : $value;
  }

  private function normalizeEmployeePhotoImportKey(string $employeeNo): string {
    $employeeNo = trim($employeeNo);
    $employeeNo = preg_replace('/\s+/', '', $employeeNo);
    return strtolower((string)$employeeNo);
  }

  private function normalizeStatus(string $status): string {
    $status = strtolower(trim($status));
    return in_array($status, ['active', 'inactive'], true) ? $status : 'active';
  }

  private function normalizeTime(string $value, string $default): string {
    $value = trim($value);
    if (preg_match('/^\d{2}:\d{2}$/', $value)) {
      return $value;
    }
    return $default;
  }

  private function normalizeTimeOrNull($value): ?string {
    if (!is_string($value)) {
      return null;
    }

    $value = trim($value);
    if ($value === '') {
      return null;
    }

    return preg_match('/^\d{2}:\d{2}$/', $value) ? $value : null;
  }

  private function normalizeDateOrNull($value): ?string {
    if (!is_string($value)) {
      return null;
    }

    $value = trim($value);
    if ($value === '') {
      return null;
    }

    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
  }

  private function normalizeRestDays($value): string {
    $days = (int)$value;
    if ($days < 0) {
      $days = 0;
    }
    if ($days > 6) {
      $days = 6;
    }
    return (string)$days;
  }

  private function agencyCategoryMap(): array {
    $map = [];
    $rows = DB::pdo()->query("SELECT id, category FROM agencies WHERE is_active = 1")->fetchAll();
    foreach ($rows as $row) {
      $map[(int)($row['id'] ?? 0)] = strtolower(trim((string)($row['category'] ?? 'housekeeping')));
    }
    return $map;
  }

  private function notificationRecipients(?int $agencyId, array $agencyRoles = [], array $globalRoles = [], array $extraUserIds = [], array $excludeUserIds = []): array {
    $excludeUserIds[] = (int)Auth::id();

    return Notification::recipientIds(
      $agencyRoles,
      $agencyId !== null ? (int)$agencyId : null,
      $globalRoles,
      $extraUserIds,
      $excludeUserIds
    );
  }

  private function pushWorkflowNotification(array $recipientIds, string $type, string $title, string $message, string $linkUrl = ''): void {
    Notification::notifyUsers($recipientIds, [
      'actor_user_id' => (int)Auth::id(),
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => $linkUrl,
    ]);
  }
}
