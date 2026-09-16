<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\DB;
use App\Core\Response;
use App\Core\View;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Agency;
use App\Models\BiometricsDevice;
use App\Models\BiometricUidMigration;
use App\Models\Building;
use App\Models\ChangeDayOffRequest;
use App\Models\Employee;
use App\Models\EmployeeBiometric;
use App\Models\EmployeeSchedule;
use App\Models\Notification;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\RelieverPostingRequest;
use App\Models\Timesheet;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\PayrollCalculator;
use App\Services\CutoffPeriod;
use App\Services\TimesheetService;
use App\Services\ZK\ZKEnrollmentPushService;
use App\Services\ZK\ZKSdkUserAccessService;
use App\Services\ZK\ZKSdkUserDisplayService;
use App\Services\ZK\ZKService;

final class AttendanceController extends BaseController {
  private static bool $attendanceApprovalColumnsReady = false;
  private static ?bool $employeeRestDaysColumnAvailable = null;
  private array $scheduleImportEmployeeRowsCache = [];
  private array $scheduleImportEmployeeResultCache = [];
  private array $scheduleImportContextCache = [];
  private array $scheduleImportBuildingCache = [];
  private array $scheduleImportExistingScheduleCache = [];

  public function index(): void {
    $this->ensureAttendanceApprovalColumns();
    Auth::requireRole('admin','operation','agency','bu_head','security_head');

    $u = Auth::user();
    $data = $this->buildAttendanceIndexData($u);
    $currentCutoffRange = CutoffPeriod::currentRange();
    $attendanceFilterCount =
      (((($u['role'] ?? '') !== 'agency') && !empty($data['agencyId'])) ? 1 : 0) +
      (!empty($data['selectedBuildingId']) ? 1 : 0) +
      (((string)($data['from'] ?? '') !== $currentCutoffRange['from']) ? 1 : 0) +
      (((string)($data['to'] ?? '') !== $currentCutoffRange['to']) ? 1 : 0) +
      (((int)($_GET['biometric_device_id'] ?? 0) > 0) ? 1 : 0) +
      (!empty($data['selectedEmployeeId']) ? 1 : 0);
    $data['title'] = 'Attendance';
    $data['headerFilter'] = [
      'modal' => 'attendanceFilterModal',
      'label' => 'Filter',
      'active' => $attendanceFilterCount > 0,
      'count' => $attendanceFilterCount,
    ];
    $data['hideHeaderAgencyPicker'] = true;

    $this->view('attendance/index', $data);
  }

  public function logs(): void {
    Auth::requireRole('admin');

    $u = Auth::user();
    $currentCutoffRange = CutoffPeriod::currentRange();
    $from = CutoffPeriod::normalizeDate($_GET['from'] ?? '') ?? $currentCutoffRange['from'];
    $to = CutoffPeriod::normalizeCutoffEndDate($_GET['to'] ?? '') ?? $currentCutoffRange['to'];
    $role = (string)($u['role'] ?? '');

    if ($role === 'agency') {
      $agencyId = (int)($u['agency_id'] ?? 0);
    } else {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        $agencyId = null;
      }
    }

    if ($agencyId !== null && $agencyId > 0 && !$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $employeeId = (int)($_GET['employee_id'] ?? 0);
    if ($employeeId <= 0) {
      $employeeId = null;
    }

    $status = strtolower(trim((string)($_GET['status'] ?? 'all')));
    if (!in_array($status, ['all', 'valid', 'pending', 'unmapped', 'issue', 'review'], true)) {
      $status = 'all';
    }

    $search = trim((string)($_GET['q'] ?? ''));
    $agencies = $this->agenciesForUser($u);
    $buildings = Building::all();
    $buildingId = (int)($_GET['building_id'] ?? 0);
    if ($buildingId <= 0 || !array_filter($buildings, static fn(array $building): bool => (int)($building['id'] ?? 0) === $buildingId)) {
      $buildingId = null;
    }
    $employeeOptions = $this->attendanceLogEmployeeOptions($u, $agencyId);

    if ($employeeId !== null && !$this->attendanceLogEmployeeIsVisible($employeeOptions, $employeeId)) {
      $employeeId = null;
    }

    $limit = 1000;
    $logs = $this->attendanceLogRows($u, $from, $to, $agencyId, $buildingId, $employeeId, $status, $search, $limit);
    $summary = $this->attendanceLogSummary($logs);

    $filterCount =
      (($from !== $currentCutoffRange['from']) ? 1 : 0) +
      (($to !== $currentCutoffRange['to']) ? 1 : 0) +
      (($role !== 'agency' && $agencyId !== null) ? 1 : 0) +
      (($buildingId !== null) ? 1 : 0) +
      (($employeeId !== null) ? 1 : 0) +
      (($status !== 'all') ? 1 : 0) +
      (($search !== '') ? 1 : 0);

    $this->view('attendance/logs', [
      'title' => 'Attendance Logs',
      'logs' => $logs,
      'summary' => $summary,
      'from' => $from,
      'to' => $to,
      'agencies' => $agencies,
      'buildings' => $buildings,
      'employeeOptions' => $employeeOptions,
      'agencyId' => $agencyId,
      'buildingId' => $buildingId,
      'employeeId' => $employeeId,
      'status' => $status,
      'search' => $search,
      'limit' => $limit,
      'isAgencyView' => $role === 'agency',
      'hideHeaderAgencyPicker' => true,
      'headerFilter' => [
        'modal' => 'attendanceLogsFilterModal',
        'label' => 'Filter',
        'active' => $filterCount > 0,
        'count' => $filterCount,
      ],
    ]);
  }

  public function personnelDeployment(): void {
    Auth::requireRole('admin', 'operation', 'agency', 'bu_head', 'security_head');

    $currentCutoffRange = CutoffPeriod::currentRange();
    $data = $this->buildPersonnelDeploymentData(Auth::user(), $_GET);
    $filterCount =
      (!empty($data['agencyId']) ? 1 : 0) +
      (!empty($data['buildingId']) ? 1 : 0) +
      (trim((string)($data['positionName'] ?? '')) !== '' ? 1 : 0) +
      (((string)($data['from'] ?? '') !== (string)$currentCutoffRange['from']) ? 1 : 0) +
      (((string)($data['to'] ?? '') !== (string)$currentCutoffRange['to']) ? 1 : 0);

    $data['title'] = 'Personnel Deployment Report';
    $data['hideHeaderAgencyPicker'] = true;
    $data['headerFilter'] = [
      'modal' => 'personnelDeploymentFilterModal',
      'label' => 'Filter',
      'active' => $filterCount > 0,
      'count' => $filterCount,
    ];

    $this->view('attendance/personnel_deployment', $data);
  }

  public function exportPersonnelDeploymentExcel(): void {
    Auth::requireRole('admin', 'operation', 'agency', 'bu_head', 'security_head');

    $data = $this->buildPersonnelDeploymentData(Auth::user(), $_GET);
    if (empty($data['reportReady'])) {
      flash_set('error', (string)($data['selectionError'] ?? 'Select an agency, building, position, and valid date range before exporting.'));
      $query = http_build_query([
        'from' => (string)($data['from'] ?? ''),
        'to' => (string)($data['to'] ?? ''),
        'agency_id' => (int)($data['agencyId'] ?? 0),
        'building_id' => (int)($data['buildingId'] ?? 0),
        'position' => (string)($data['positionName'] ?? ''),
      ]);
      $this->redirect('/attendance/personnel-deployment' . ($query !== '' ? '?' . $query : ''));
      return;
    }

    if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
      http_response_code(500);
      echo 'Excel export requires PhpSpreadsheet.';
      return;
    }

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Personnel Deployment');
    $sheet->setShowGridlines(false);

    $sheet->mergeCells('A1:G1');
    $sheet->setCellValue('A1', 'PERSONNEL DEPLOYMENT REPORT');
    $sheet->mergeCells('A2:G2');
    $sheet->setCellValue('A2', 'DATE RANGE: ' . (string)$data['dateRangeLabel']);
    $sheet->mergeCells('A3:G3');
    $sheet->setCellValue('A3', 'BUILDING: ' . strtoupper((string)$data['buildingName']));
    $sheet->mergeCells('A4:G4');
    $sheet->setCellValue('A4', 'POSITION: ' . strtoupper((string)$data['positionName']));
    $sheet->mergeCells('A5:G5');
    $sheet->setCellValue('A5', 'AGENCY: ' . strtoupper((string)$data['agencyName']));

    $sheet->mergeCells('A7:A8');
    $sheet->setCellValue('A7', 'DATE');
    $sheet->mergeCells('B7:C7');
    $sheet->setCellValue('B7', 'ACTUAL ATTENDANCE');
    $sheet->mergeCells('D7:D8');
    $sheet->setCellValue('D7', 'SCHEDULE');
    $sheet->mergeCells('E7:E8');
    $sheet->setCellValue('E7', 'POSITION');
    $sheet->mergeCells('F7:F8');
    $sheet->setCellValue('F7', 'RELIEVER');
    $sheet->mergeCells('G7:G8');
    $sheet->setCellValue('G7', 'NAME OF THE EMPLOYEE ON DUTY');
    $sheet->setCellValue('B8', 'IN');
    $sheet->setCellValue('C8', 'OUT');

    $rowIndex = 9;
    foreach ((array)$data['rows'] as $row) {
      $workDate = trim((string)($row['work_date'] ?? ''));
      if ($workDate !== '') {
        $sheet->setCellValue('A' . $rowIndex, \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTimeImmutable($workDate)));
      }
      foreach (['B' => 'duty_in', 'C' => 'duty_out'] as $column => $field) {
        $time = trim((string)($row[$field] ?? ''));
        if ($time !== '') {
          $sheet->setCellValue(
            $column . $rowIndex,
            \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTimeImmutable('1970-01-01 ' . $time))
          );
        }
      }
      $sheet->setCellValueExplicit('D' . $rowIndex, (string)($row['schedule_label'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $sheet->setCellValueExplicit('E' . $rowIndex, (string)($row['position_display'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $sheet->setCellValueExplicit('F' . $rowIndex, (string)($row['reliever_display'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $sheet->setCellValueExplicit('G' . $rowIndex, strtoupper((string)($row['employee_on_duty'] ?? '')), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      $sheet->setCellValue('H' . $rowIndex, max(0, (int)($row['minutes'] ?? 0)));
      $rowIndex++;
    }

    $lastDataRow = max(8, $rowIndex - 1);
    $totalRow = $rowIndex;
    $sheet->setCellValue('A' . $totalRow, 'TOTAL');
    $sheet->mergeCells('B' . $totalRow . ':C' . $totalRow);
    $sheet->setCellValueExplicit(
      'B' . $totalRow,
      (string)($data['totalHoursLabel'] ?? '0 HOURS'),
      \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
    );

    $sheet->getStyle('A1:G1')->getFont()->setBold(true)->setSize(22);
    $sheet->getStyle('A2:G5')->getFont()->setSize(11);
    $sheet->getStyle('A1:G8')->getAlignment()
      ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
      ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
    $sheet->getStyle('A7:G8')->getFont()->setBold(true);
    $sheet->getStyle('A7:G' . $totalRow)->getBorders()->getAllBorders()
      ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
      ->getColor()->setRGB('111111');
    $sheet->getStyle('A9:G' . $totalRow)->getAlignment()
      ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
    $sheet->getStyle('A9:D' . $totalRow)->getAlignment()
      ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('G9:G' . max(9, $lastDataRow))->getAlignment()
      ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('A' . $totalRow . ':G' . $totalRow)->getFont()->setBold(true);
    $sheet->getStyle('A9:A' . max(9, $lastDataRow))->getNumberFormat()
      ->setFormatCode(!empty($data['singleMonthRange']) ? 'd' : 'mmm d, yyyy');
    $sheet->getStyle('B9:C' . max(9, $lastDataRow))->getNumberFormat()->setFormatCode('h:mm AM/PM');
    $sheet->getStyle('D9:G' . max(9, $lastDataRow))->getAlignment()->setWrapText(true);

    $sheet->getColumnDimension('A')->setWidth(11);
    $sheet->getColumnDimension('B')->setWidth(12);
    $sheet->getColumnDimension('C')->setWidth(12);
    $sheet->getColumnDimension('D')->setWidth(22);
    $sheet->getColumnDimension('E')->setWidth(23);
    $sheet->getColumnDimension('F')->setWidth(23);
    $sheet->getColumnDimension('G')->setWidth(32);
    $sheet->getColumnDimension('H')->setVisible(false);
    $sheet->getRowDimension(1)->setRowHeight(30);
    $sheet->getRowDimension(6)->setRowHeight(8);
    $sheet->getRowDimension(7)->setRowHeight(28);
    $sheet->getRowDimension(8)->setRowHeight(24);
    for ($i = 9; $i <= $totalRow; $i++) {
      $sheet->getRowDimension($i)->setRowHeight(30);
    }

    $sheet->freezePane('A9');
    $sheet->getPageSetup()
      ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
      ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
      ->setFitToWidth(1)
      ->setFitToHeight(0);
    $sheet->getPageMargins()->setTop(0.35)->setRight(0.35)->setBottom(0.35)->setLeft(0.35);
    $sheet->getPageSetup()->setPrintArea('A1:G' . $totalRow);
    $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(7, 8);

    $safeParts = array_filter([
      (string)$data['agencyName'],
      (string)$data['buildingName'],
      (string)$data['positionName'],
      (string)$data['from'],
      (string)$data['to'],
    ], static fn(string $value): bool => trim($value) !== '');
    $filename = preg_replace('/[^A-Za-z0-9._-]+/', '_', implode('_', $safeParts)) ?: 'personnel_deployment';
    $filename = 'personnel_deployment_' . trim($filename, '_') . '.xlsx';

    while (ob_get_level() > 0) {
      ob_end_clean();
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0, no-store, no-cache, must-revalidate');
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->setPreCalculateFormulas(true);
    $writer->save('php://output');
    $spreadsheet->disconnectWorksheets();
    exit;
  }

  private function buildPersonnelDeploymentData(array $user, array $input): array {
    $currentCutoffRange = CutoffPeriod::currentRange();
    $from = CutoffPeriod::normalizeDate($input['from'] ?? '') ?? $currentCutoffRange['from'];
    $to = CutoffPeriod::normalizeCutoffEndDate($input['to'] ?? '') ?? $currentCutoffRange['to'];
    $selectionError = '';

    $fromDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $from) ?: null;
    $toDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $to) ?: null;
    if (!$fromDate || !$toDate || $fromDate > $toDate) {
      $selectionError = 'Choose a valid date range.';
    } elseif ((int)$fromDate->diff($toDate)->days > 366) {
      $selectionError = 'The report date range cannot exceed 366 days.';
    }

    $agencies = $this->agenciesForUser($user);
    $agencyId = strtolower(trim((string)($user['role'] ?? ''))) === 'agency'
      ? (int)($user['agency_id'] ?? 0)
      : (int)($input['agency_id'] ?? 0);
    if ($agencyId <= 0 && count($agencies) === 1) {
      $agencyId = (int)($agencies[0]['id'] ?? 0);
    }
    if ($agencyId > 0 && !$this->canAccessSchedulingAgency($user, $agencyId)) {
      http_response_code(403);
      echo 'Forbidden';
      exit;
    }

    $buildingOptionsByAgency = $this->attendanceBuildingOptionsForAgencies($agencies);
    foreach ($buildingOptionsByAgency as $optionAgencyId => $options) {
      $buildingOptionsByAgency[$optionAgencyId] = array_values(array_filter(
        (array)$options,
        fn(array $option): bool => $this->canAccessAgencyBuilding($user, (int)$optionAgencyId, (int)($option['id'] ?? 0))
      ));
    }

    $buildingId = (int)($input['building_id'] ?? 0);
    $selectedBuildingOptions = $agencyId > 0 ? (array)($buildingOptionsByAgency[$agencyId] ?? []) : [];
    if ($buildingId <= 0 && count($selectedBuildingOptions) === 1) {
      $buildingId = (int)($selectedBuildingOptions[0]['id'] ?? 0);
    }
    if ($buildingId > 0 && ($agencyId <= 0 || !$this->canAccessAgencyBuilding($user, $agencyId, $buildingId))) {
      http_response_code(403);
      echo 'Forbidden';
      exit;
    }

    $visibleAgencyIds = array_values(array_filter(
      array_map(static fn(array $agency): int => (int)($agency['id'] ?? 0), $agencies),
      static fn(int $id): bool => $id > 0
    ));
    $positionOptionsByLocation = [];
    if ($selectionError === '' && $visibleAgencyIds !== []) {
      foreach (EmployeeSchedule::personnelDeploymentPositionOptions($visibleAgencyIds, $from, $to) as $option) {
        $optionAgencyId = (int)($option['agency_id'] ?? 0);
        $optionBuildingId = (int)($option['building_id'] ?? 0);
        $position = trim((string)($option['position_name'] ?? ''));
        if (
          $optionAgencyId <= 0
          || $optionBuildingId <= 0
          || $position === ''
          || !$this->canAccessAgencyBuilding($user, $optionAgencyId, $optionBuildingId)
        ) {
          continue;
        }
        $key = $optionAgencyId . '|' . $optionBuildingId;
        $positionOptionsByLocation[$key][$position] = $position;
      }
    }
    foreach ($positionOptionsByLocation as $key => $positions) {
      natcasesort($positions);
      $positionOptionsByLocation[$key] = array_values($positions);
    }

    $positionName = trim((string)($input['position'] ?? ''));
    $selectedPositionOptions = ($agencyId > 0 && $buildingId > 0)
      ? (array)($positionOptionsByLocation[$agencyId . '|' . $buildingId] ?? [])
      : [];
    if ($positionName !== '') {
      $canonicalPosition = '';
      foreach ($selectedPositionOptions as $option) {
        if (strcasecmp($option, $positionName) === 0) {
          $canonicalPosition = $option;
          break;
        }
      }
      if ($canonicalPosition !== '') {
        $positionName = $canonicalPosition;
      } elseif ($selectionError === '') {
        $selectionError = 'The selected position has no duty schedule for this agency, building, and date range.';
      }
    }

    if ($agencyId <= 0 && $selectionError === '') {
      $selectionError = 'Select an agency.';
    } elseif ($buildingId <= 0 && $selectionError === '') {
      $selectionError = 'Select a building.';
    } elseif ($positionName === '' && $selectionError === '') {
      $selectionError = 'Select a position.';
    }

    $agencyName = '';
    foreach ($agencies as $agency) {
      if ((int)($agency['id'] ?? 0) === $agencyId) {
        $agencyName = trim((string)($agency['name'] ?? ''));
        break;
      }
    }
    $buildingName = $this->attendanceBuildingNameFromOptions($buildingOptionsByAgency, $agencyId, $buildingId);

    $rows = [];
    $totalMinutes = 0;
    if ($selectionError === '' && $agencyId > 0 && $buildingId > 0 && $positionName !== '') {
      $rawRows = EmployeeSchedule::personnelDeploymentRows($agencyId, $buildingId, $from, $to, $positionName);
      $rowsByDate = [];
      foreach ($rawRows as $rawRow) {
        $workDate = trim((string)($rawRow['work_date'] ?? ''));
        if ($workDate !== '') {
          $rowsByDate[$workDate][] = $rawRow;
        }
      }

      for ($date = $fromDate; $date && $toDate && $date <= $toDate; $date = $date->modify('+1 day')) {
        $workDate = $date->format('Y-m-d');
        $dayRows = (array)($rowsByDate[$workDate] ?? []);
        if ($dayRows === []) {
          $rows[] = [
            'work_date' => $workDate,
            'duty_in' => '',
            'duty_out' => '',
            'duty_in_label' => '',
            'duty_out_label' => '',
            'schedule_label' => '',
            'position_display' => $positionName,
            'reliever_display' => '',
            'employee_on_duty' => 'NO PERSONNEL SCHEDULED',
            'is_vacant' => true,
            'minutes' => 0,
          ];
          continue;
        }

        foreach ($dayRows as $rawRow) {
          $scheduleIn = $this->normalizeImportTimeValue($rawRow['first_duty_in'] ?? null) ?? '';
          $scheduleOut = $this->normalizeImportTimeValue($rawRow['first_duty_out'] ?? null) ?? '';
          $actualInValue = trim((string)($rawRow['actual_duty_in'] ?? ''));
          $actualOutValue = trim((string)($rawRow['actual_duty_out'] ?? ''));
          $dutyIn = $this->normalizeImportTimeValue($actualInValue) ?? '';
          $dutyOut = $this->normalizeImportTimeValue($actualOutValue) ?? '';
          if (
            $actualInValue !== ''
            && $actualOutValue !== ''
            && strtotime($actualInValue) === strtotime($actualOutValue)
          ) {
            $dutyOut = '';
          }
          $isReliever = (int)($rawRow['is_reliever'] ?? 0) === 1;
          $validationStatus = strtolower(trim((string)($rawRow['actual_validation_status'] ?? '')));
          $isValidAttendance = $dutyOut !== ''
            && in_array($validationStatus, ['valid', 'ot_pending_approval'], true);
          $minutes = $isValidAttendance
            ? $this->personnelDeploymentScheduledMinutes(
              $workDate,
              $scheduleIn,
              $scheduleOut,
              $actualInValue,
              $actualOutValue
            )
            : 0;
          $totalMinutes += $minutes;

          $rows[] = [
            'work_date' => $workDate,
            'duty_in' => $dutyIn,
            'duty_out' => $dutyOut,
            'duty_in_label' => $this->personnelDeploymentTimeLabel($dutyIn),
            'duty_out_label' => $this->personnelDeploymentTimeLabel($dutyOut),
            'schedule_label' => $scheduleIn !== '' && $scheduleOut !== ''
              ? $this->personnelDeploymentTimeLabel($scheduleIn, true) . '-' . $this->personnelDeploymentTimeLabel($scheduleOut, true)
              : '',
            'position_display' => $isReliever ? '' : trim((string)($rawRow['position_name'] ?? $positionName)),
            'reliever_display' => $isReliever ? trim((string)($rawRow['reliever_position'] ?? 'Reliever')) : '',
            'employee_on_duty' => trim((string)($rawRow['employee_on_duty'] ?? '')),
            'is_vacant' => false,
            'minutes' => $minutes,
          ];
        }
      }
    }

    $singleMonthRange = $fromDate && $toDate && $fromDate->format('Y-m') === $toDate->format('Y-m');

    return [
      'agencies' => $agencies,
      'agencyId' => $agencyId > 0 ? $agencyId : null,
      'agencyName' => $agencyName,
      'buildingOptionsByAgency' => $buildingOptionsByAgency,
      'buildingId' => $buildingId,
      'buildingName' => $buildingName,
      'positionOptionsByLocation' => $positionOptionsByLocation,
      'positionOptions' => $selectedPositionOptions,
      'positionName' => $positionName,
      'from' => $from,
      'to' => $to,
      'dateRangeLabel' => ($fromDate ? $fromDate->format('m/d/Y') : $from) . ' to ' . ($toDate ? $toDate->format('m/d/Y') : $to),
      'singleMonthRange' => $singleMonthRange,
      'rows' => $rows,
      'totalMinutes' => $totalMinutes,
      'totalHoursLabel' => $this->personnelDeploymentHoursLabel($totalMinutes),
      'reportReady' => $selectionError === '',
      'selectionError' => $selectionError,
      'isAgencyView' => strtolower(trim((string)($user['role'] ?? ''))) === 'agency',
    ];
  }

  private function personnelDeploymentScheduledMinutes(
    string $workDate,
    string $scheduleIn,
    string $scheduleOut,
    string $actualIn,
    string $actualOut
  ): int {
    $workDate = trim($workDate);
    $scheduleIn = trim($scheduleIn);
    $scheduleOut = trim($scheduleOut);
    $actualIn = trim($actualIn);
    $actualOut = trim($actualOut);
    if ($workDate === '' || $scheduleIn === '' || $scheduleOut === '' || $actualIn === '' || $actualOut === '') {
      return 0;
    }

    $scheduleInTs = strtotime($workDate . ' ' . $scheduleIn);
    $scheduleOutTs = strtotime($workDate . ' ' . $scheduleOut);
    $actualInTs = strtotime($actualIn);
    $actualOutTs = strtotime($actualOut);
    if ($scheduleInTs === false || $scheduleOutTs === false || $actualInTs === false || $actualOutTs === false) {
      return 0;
    }
    if ($scheduleOutTs <= $scheduleInTs) {
      $scheduleOutTs += 86400;
    }
    if ($actualOutTs <= $actualInTs || $actualInTs > $scheduleInTs || $actualOutTs < $scheduleOutTs) {
      return 0;
    }

    return max(0, intdiv($scheduleOutTs - $scheduleInTs, 60));
  }

  private function personnelDeploymentTimeLabel(string $time, bool $compact = false): string {
    $time = trim($time);
    if ($time === '') {
      return '';
    }

    $ts = strtotime('1970-01-01 ' . $time);
    if ($ts === false) {
      return $time;
    }

    return date($compact ? 'g:iA' : 'g:i A', $ts);
  }

  private function personnelDeploymentHoursLabel(int $minutes): string {
    $minutes = max(0, $minutes);
    $hours = intdiv($minutes, 60);
    $remainingMinutes = $minutes % 60;
    $label = $hours . ' ' . ($hours === 1 ? 'HOUR' : 'HOURS');
    if ($remainingMinutes > 0) {
      $label .= ' ' . $remainingMinutes . ' ' . ($remainingMinutes === 1 ? 'MINUTE' : 'MINUTES');
    }

    return $label;
  }

  public function live(): void {
    $this->ensureAttendanceApprovalColumns();
    Auth::requireRole('admin','operation','agency','bu_head','security_head');

    $user = Auth::user();
    $this->releaseSessionLock();

    $data = $this->buildAttendanceIndexData($user);
    $liveStatusText = 'Last updated ' . date('M d, Y h:i:s A');

    Response::json([
      'sections' => $this->renderAttendanceLiveSections($data, $liveStatusText),
      'live_status_text' => $liveStatusText,
      'refreshed_at' => date(DATE_ATOM),
    ]);
  }

  public function autoSync(): void {
    Auth::requireRole('admin', 'operation', 'bu_head', 'security_head', 'agency');

    $u = Auth::user();
    $actorUserId = (int)(Auth::id() ?? 0);
    $currentCutoffRange = CutoffPeriod::currentRange();
    $from = CutoffPeriod::normalizeDate($_POST['from'] ?? '') ?? $currentCutoffRange['from'];
    $to = CutoffPeriod::normalizeCutoffEndDate($_POST['to'] ?? '') ?? $currentCutoffRange['to'];
    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $buildingId = (int)($_POST['building_id'] ?? 0);
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $preferredDeviceId = (int)($_POST['biometric_device_id'] ?? 0);

    if ($agencyId > 0 && !$this->canAccessAgency($u, $agencyId)) {
      Response::json([
        'ok' => false,
        'message' => 'Forbidden',
      ], 403);
    }

    if ($agencyId > 0 && $buildingId > 0 && !$this->canAccessAgencyBuilding($u, $agencyId, $buildingId)) {
      Response::json([
        'ok' => false,
        'message' => 'Invalid building for this agency.',
      ], 422);
    }

    $this->releaseSessionLock();
    // A browser may stop waiting when a device is slow. Continue the started
    // import so the next live refresh can render any punches already saved.
    @ignore_user_abort(true);

    $run = $this->runAttendanceRealtimeSyncForUser(
      $u,
      $agencyId > 0 ? $agencyId : null,
      $preferredDeviceId,
      $actorUserId
    );
    $stats = $run['stats'];
    $results = $run['results'];
    $liveStatusText = $this->attendanceRealtimeStatusText($stats);
    $data = $this->buildAttendanceIndexDataWithFilters(
      $u,
      $from,
      $to,
      $agencyId > 0 ? $agencyId : null,
      $buildingId > 0 ? $buildingId : null,
      $employeeId > 0 ? $employeeId : null
    );

    Response::json([
      'ok' => true,
      'message' => $liveStatusText,
      'stats' => $stats,
      'results' => $results,
      'sections' => $this->renderAttendanceLiveSections($data, $liveStatusText),
      'live_status_text' => $liveStatusText,
      'refreshed_at' => date(DATE_ATOM),
    ]);
  }

  public function realtimeHeartbeat(): void {
    Auth::requireRole('admin', 'operation', 'bu_head', 'security_head', 'agency');

    $user = Auth::user();
    $actorUserId = (int)(Auth::id() ?? 0);
    $this->releaseSessionLock();
    @ignore_user_abort(true);

    $run = $this->runAttendanceRealtimeSyncForUser(
      $user,
      null,
      0,
      $actorUserId
    );
    $message = $this->attendanceRealtimeStatusText($run['stats']);

    Response::json([
      'ok' => true,
      'message' => $message,
      'stats' => $run['stats'],
      'results' => $run['results'],
      'refreshed_at' => date(DATE_ATOM),
    ]);
  }

  public function syncAutomaticBiometricDutyNames(?int $userId = null): array {
    $summary = [
      'devices' => 0,
      'overridden' => 0,
      'restored' => 0,
      'failed' => 0,
      'skipped' => 0,
      'users_skipped' => 0,
    ];

    foreach (BiometricsDevice::all() as $device) {
      if ((int)($device['is_active'] ?? 0) !== 1) {
        continue;
      }

      $deviceId = (int)($device['id'] ?? 0);
      $buildingId = (int)($device['building_id'] ?? 0);
      $ip = trim((string)($device['ip_address'] ?? ''));
      $port = (int)($device['port'] ?? 4370);
      if (
        $deviceId <= 0
        || $buildingId <= 0
        || !filter_var($ip, FILTER_VALIDATE_IP)
        || $port <= 0
        || $port > 65535
      ) {
        $summary['skipped']++;
        continue;
      }

      $summary['devices']++;
      $result = $this->applyWrongBuildingDeviceNameWarningsForDevice($device, $userId);
      $summary['overridden'] += (int)($result['overridden'] ?? 0);
      $summary['restored'] += (int)($result['restored'] ?? 0);
      $summary['failed'] += (int)($result['failed'] ?? 0);
      $summary['users_skipped'] += (int)($result['skipped'] ?? 0);
    }

    return $summary;
  }

  private function runAttendanceRealtimeSyncForUser(
    array $u,
    ?int $agencyId,
    int $preferredDeviceId,
    int $userId
  ): array {
    $syncEnabled = $this->attendanceRealtimeSyncEnabled();
    $devices = $syncEnabled
      ? $this->attendanceAutoSyncDevices($u, $preferredDeviceId, $agencyId)
      : [];

    $stats = [
      'devices' => count($devices),
      'attempted' => 0,
      'skipped' => 0,
      'failed' => 0,
      'fetched' => 0,
      'inserted' => 0,
      'remapped' => 0,
      'duplicates' => 0,
      'unmapped' => 0,
      'no_schedule_rejected' => 0,
      'wrong_building_rejected' => 0,
      'wrong_building_lcd_alerts' => 0,
      'wrong_building_lcd_failures' => 0,
      'wrong_building_access_blocked' => 0,
      'wrong_building_access_restored' => 0,
      'wrong_building_access_failures' => 0,
      'wrong_building_name_overrides' => 0,
      'wrong_building_name_restores' => 0,
      'wrong_building_name_failures' => 0,
      'enrollment_push_attempted' => 0,
      'enrollment_push_skipped' => 0,
      'enrollment_push_failed' => 0,
      'enrollment_push_replicated' => 0,
      'enrollment_push_device_failures' => 0,
      'timesheet_agencies' => 0,
      'timesheet_employees' => 0,
      'timesheets_generated' => 0,
    ];
    $results = [];
    if (!$syncEnabled) {
      $results[] = [
        'status' => 'disabled',
        'message' => 'Automatic biometric attendance sync is disabled for this environment.',
      ];
      return [
        'stats' => $stats,
        'results' => $results,
      ];
    }
    $interval = $this->attendanceRealtimeSyncIntervalSeconds();
    $enrollmentPushInterval = $this->attendanceRealtimeEnrollmentPushIntervalSeconds();

    foreach ($devices as $device) {
      $deviceId = (int)($device['id'] ?? 0);
      $ip = trim((string)($device['ip_address'] ?? ''));
      $port = (int)($device['port'] ?? 4370);
      $deviceLabel = trim((string)($device['device_name'] ?? 'Biometrics Device'));

      if ($deviceId <= 0 || $ip === '' || !filter_var($ip, FILTER_VALIDATE_IP) || $port <= 0 || $port > 65535) {
        $stats['skipped']++;
        $results[] = [
          'device_id' => $deviceId,
          'device_name' => $deviceLabel,
          'status' => 'skipped',
          'message' => 'Device settings are incomplete.',
        ];
        continue;
      }

      $gate = $this->beginAttendanceRealtimeDeviceSync($deviceId, $interval);
      if (empty($gate['allowed'])) {
        $stats['skipped']++;
        $results[] = [
          'device_id' => $deviceId,
          'device_name' => $deviceLabel,
          'status' => 'skipped',
          'message' => (string)($gate['message'] ?? 'Device sync is already running.'),
          'next_check_seconds' => (int)($gate['next_check_seconds'] ?? $interval),
        ];
        continue;
      }

      $stats['attempted']++;

      try {
        // Store attendance before enrollment replication or device maintenance.
        // An offline target must never prevent a reachable device's punches
        // from reaching the attendance table.
        $sync = $this->importAttendanceDeviceLogs(
          $deviceId,
          $ip,
          $port,
          $userId,
          'Attendance Realtime Sync',
          false,
          false
        );

        $stats['fetched'] += (int)$sync['fetched'];
        $stats['inserted'] += (int)$sync['inserted'];
        $stats['remapped'] += (int)($sync['remapped'] ?? 0);
        $stats['duplicates'] += (int)$sync['duplicates'];
        $stats['unmapped'] += (int)$sync['unmapped'];
        $stats['no_schedule_rejected'] += (int)($sync['no_schedule_rejected'] ?? 0);
        $stats['wrong_building_rejected'] += (int)($sync['wrong_building_rejected'] ?? 0);
        $affectedRows = is_array($sync['affected_rows'] ?? null) ? $sync['affected_rows'] : [];
        $timesheetSync = $this->generateRealtimeTimesheetsForAffectedRows($affectedRows, $userId);
        $stats['timesheet_agencies'] += (int)($timesheetSync['agencies'] ?? 0);
        $stats['timesheet_employees'] += (int)($timesheetSync['employees'] ?? 0);
        $stats['timesheets_generated'] += (int)($timesheetSync['generated'] ?? 0);

        // Fingerprint/template replication can take several minutes on a K40
        // and must not hold the punch-import lock on every attendance heartbeat.
        // Keep it opt-in; punch collection remains fast and independent.
        $push = [
          'status' => 'skipped',
          'replicated_writes' => 0,
          'failed_writes' => 0,
          'device_failures' => 0,
          'message' => 'Automatic enrollment replication is disabled for attendance heartbeats.',
        ];
        if ($this->attendanceRealtimeEnrollmentPushEnabled()) {
          $push = $this->runAttendanceRealtimeEnrollmentPush(
            $device,
            $userId,
            $enrollmentPushInterval
          );
        }

        if (($push['status'] ?? '') === 'pushed') {
          $stats['enrollment_push_attempted']++;
          $stats['enrollment_push_replicated'] += (int)($push['replicated_writes'] ?? 0);
          $stats['enrollment_push_device_failures'] += (int)($push['device_failures'] ?? 0);
        } elseif (($push['status'] ?? '') === 'failed') {
          $stats['enrollment_push_attempted']++;
          $stats['enrollment_push_failed']++;
        } else {
          $stats['enrollment_push_skipped']++;
        }

        $accessBlocks = $this->applyWrongBuildingDeviceAccessBlocksForDevice(
          $device,
          $userId,
          ($push['status'] ?? '') === 'pushed'
        );
        $stats['wrong_building_access_blocked'] += (int)($accessBlocks['blocked'] ?? 0);
        $stats['wrong_building_access_restored'] += (int)($accessBlocks['restored'] ?? 0);
        $stats['wrong_building_access_failures'] += (int)($accessBlocks['failed'] ?? 0);
        $nameWarnings = $this->applyWrongBuildingDeviceNameWarningsForDevice($device, $userId);
        $stats['wrong_building_name_overrides'] += (int)($nameWarnings['overridden'] ?? 0);
        $stats['wrong_building_name_restores'] += (int)($nameWarnings['restored'] ?? 0);
        $stats['wrong_building_name_failures'] += (int)($nameWarnings['failed'] ?? 0);

        $lcdAlert = $this->showWrongBuildingLcdAlertForDevice($device, $affectedRows, $userId);
        $stats['wrong_building_lcd_alerts'] += (int)($lcdAlert['shown'] ?? 0);
        $stats['wrong_building_lcd_failures'] += (int)($lcdAlert['failed'] ?? 0);

        $results[] = [
          'device_id' => $deviceId,
          'device_name' => $deviceLabel,
          'status' => 'synced',
          'fetched' => (int)$sync['fetched'],
          'inserted' => (int)$sync['inserted'],
          'remapped' => (int)($sync['remapped'] ?? 0),
          'duplicates' => (int)$sync['duplicates'],
          'unmapped' => (int)$sync['unmapped'],
          'no_schedule_rejected' => (int)($sync['no_schedule_rejected'] ?? 0),
          'wrong_building_rejected' => (int)($sync['wrong_building_rejected'] ?? 0),
          'wrong_building_access_blocked' => (int)($accessBlocks['blocked'] ?? 0),
          'wrong_building_access_restored' => (int)($accessBlocks['restored'] ?? 0),
          'wrong_building_access_failures' => (int)($accessBlocks['failed'] ?? 0),
          'wrong_building_name_overrides' => (int)($nameWarnings['overridden'] ?? 0),
          'wrong_building_name_restores' => (int)($nameWarnings['restored'] ?? 0),
          'wrong_building_name_failures' => (int)($nameWarnings['failed'] ?? 0),
          'enrollment_push_status' => (string)($push['status'] ?? 'skipped'),
          'enrollment_push_replicated' => (int)($push['replicated_writes'] ?? 0),
          'enrollment_push_device_failures' => (int)($push['device_failures'] ?? 0),
          'timesheets_generated' => (int)($timesheetSync['generated'] ?? 0),
          'wrong_building_lcd_alerts' => (int)($lcdAlert['shown'] ?? 0),
          'wrong_building_lcd_failures' => (int)($lcdAlert['failed'] ?? 0),
          'latest_log_time' => $sync['latest_log_time'],
        ];

        $this->finishAttendanceRealtimeDeviceSync($gate, true);
      } catch (\Throwable $e) {
        $stats['failed']++;
        $debug = filter_var($_ENV['APP_DEBUG'] ?? '0', FILTER_VALIDATE_BOOLEAN);
        $results[] = [
          'device_id' => $deviceId,
          'device_name' => $deviceLabel,
          'status' => 'failed',
          'message' => $debug && $e->getMessage() !== ''
            ? $e->getMessage()
            : 'Unable to connect to the ZKTeco device.',
        ];

        $this->finishAttendanceRealtimeDeviceSync($gate, false);
      }
    }

    return [
      'stats' => $stats,
      'results' => $results,
    ];
  }

  private function attendanceLogEmployeeOptions(array $user, ?int $agencyId): array {
    $role = (string)($user['role'] ?? '');
    $where = [];
    $params = [];

    if ($role === 'agency') {
      $userAgencyId = (int)($user['agency_id'] ?? 0);
      if ($userAgencyId <= 0) {
        return [];
      }
      $where[] = 'e.agency_id = ?';
      $params[] = $userAgencyId;
    } elseif ($agencyId !== null && $agencyId > 0) {
      $where[] = 'e.agency_id = ?';
      $params[] = $agencyId;
    } elseif ($role !== 'admin') {
      $visibleAgencyIds = array_values(array_filter(array_map(static function ($agency): int {
        return (int)($agency['id'] ?? 0);
      }, $this->agenciesForUser($user)), static fn(int $id): bool => $id > 0));

      if (empty($visibleAgencyIds)) {
        return [];
      }

      $where[] = 'e.agency_id IN (' . implode(',', array_fill(0, count($visibleAgencyIds), '?')) . ')';
      array_push($params, ...$visibleAgencyIds);
    }

    $sql = "
      SELECT e.id, e.employee_no, e.first_name, e.last_name, e.agency_id, a.name AS agency_name
      FROM employees e
      LEFT JOIN agencies a ON a.id = e.agency_id
    ";

    if (!empty($where)) {
      $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= " ORDER BY e.last_name ASC, e.first_name ASC, e.employee_no ASC";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  /**
   * Builds synthetic "absent" log rows for scheduled employee/work-date
   * combinations that have no matching biometric punches at all. Without
   * this, an employee who never punched in for a scheduled shift simply has
   * no attendance_logs row and disappears from the Recent Logs list instead
   * of showing up as absent.
   */
  private function attendanceAbsentLogRows(array $logs, array $attendanceSchedules): array {
    if (empty($attendanceSchedules)) {
      return [];
    }

    $coveredKeys = [];
    foreach ($logs as $log) {
      $employeeNo = trim((string)($log['employee_no'] ?? ''));
      if ($employeeNo === '') {
        continue;
      }
      $workDate = trim((string)($log['schedule_work_date'] ?? ''));
      if ($workDate === '') {
        $workDate = substr((string)($log['log_time'] ?? ''), 0, 10);
      }
      if ($workDate === '') {
        continue;
      }
      $coveredKeys[$employeeNo . '|' . $workDate] = true;
    }

    $today = date('Y-m-d');
    $absentRows = [];
    foreach ($attendanceSchedules as $schedule) {
      $employeeNo = trim((string)($schedule['employee_no'] ?? ''));
      $workDate = trim((string)($schedule['work_date'] ?? ''));
      if ($employeeNo === '' || $workDate === '' || $workDate > $today) {
        continue;
      }

      $hasAnyDuty = trim((string)($schedule['first_duty_in'] ?? '')) !== ''
        || trim((string)($schedule['second_duty_in'] ?? '')) !== ''
        || trim((string)($schedule['overtime_in'] ?? '')) !== '';
      if (!$hasAnyDuty) {
        continue;
      }

      $key = $employeeNo . '|' . $workDate;
      if (isset($coveredKeys[$key])) {
        continue;
      }
      // Guard against duplicate schedule rows for the same employee/date.
      $coveredKeys[$key] = true;

      $absentRows[] = [
        'id' => null,
        'biometrics_uid' => null,
        'log_time' => null,
        'device_name' => null,
        'device_ip' => null,
        'device_building_name' => null,
        'scheduled_building_name' => null,
        'first_name' => $schedule['first_name'] ?? '',
        'last_name' => $schedule['last_name'] ?? '',
        'employee_no' => $employeeNo,
        'employee_id' => $schedule['employee_id'] ?? null,
        'agency_id' => $schedule['agency_id'] ?? null,
        'validation_status' => 'absent',
        'timesheet_validation_status' => 'absent',
        'daily_log_times' => '',
        'sched_first_duty_in' => $schedule['first_duty_in'] ?? null,
        'sched_first_duty_out' => $schedule['first_duty_out'] ?? null,
        'sched_second_duty_in' => $schedule['second_duty_in'] ?? null,
        'sched_second_duty_out' => $schedule['second_duty_out'] ?? null,
        'sched_overtime_in' => $schedule['overtime_in'] ?? null,
        'sched_overtime_out' => $schedule['overtime_out'] ?? null,
        'schedule_work_date' => $workDate,
      ];
    }

    return $absentRows;
  }

  private function attendanceLogEmployeeIsVisible(array $employeeOptions, int $employeeId): bool {
    foreach ($employeeOptions as $employee) {
      if ((int)($employee['id'] ?? 0) === $employeeId) {
        return true;
      }
    }

    return false;
  }

  private function attendanceLogRows(array $user, string $from, string $to, ?int $agencyId, ?int $buildingId, ?int $employeeId, string $status, string $search, int $limit): array {
    $role = (string)($user['role'] ?? '');
    $where = [
      'al.log_time >= ?',
      'al.log_time <= ?',
    ];
    $params = [
      $from . ' 00:00:00',
      $to . ' 23:59:59',
    ];

    if ($role === 'agency') {
      $userAgencyId = (int)($user['agency_id'] ?? 0);
      if ($userAgencyId <= 0) {
        return [];
      }
      $where[] = 'COALESCE(e.agency_id, em.agency_id) = ?';
      $params[] = $userAgencyId;
    } elseif ($agencyId !== null && $agencyId > 0) {
      $where[] = 'COALESCE(e.agency_id, em.agency_id) = ?';
      $params[] = $agencyId;
    } elseif ($role !== 'admin') {
      $visibleAgencyIds = array_values(array_filter(array_map(static function ($agency): int {
        return (int)($agency['id'] ?? 0);
      }, $this->agenciesForUser($user)), static fn(int $id): bool => $id > 0));

      if (empty($visibleAgencyIds)) {
        return [];
      }

      $where[] = 'COALESCE(e.agency_id, em.agency_id) IN (' . implode(',', array_fill(0, count($visibleAgencyIds), '?')) . ')';
      array_push($params, ...$visibleAgencyIds);

      $buildingIds = $this->userBuildingIds($user);
      if (!empty($buildingIds)) {
        $where[] = 'COALESCE(al.scheduled_building_id, al.device_building_id, bd.building_id) IN (' . implode(',', array_fill(0, count($buildingIds), '?')) . ')';
        array_push($params, ...$buildingIds);
      }
    }

    if ($buildingId !== null && $buildingId > 0) {
      $where[] = 'COALESCE(al.scheduled_building_id, al.device_building_id, bd.building_id) = ?';
      $params[] = $buildingId;
    }

    if ($employeeId !== null && $employeeId > 0) {
      $where[] = 'COALESCE(e.id, em.id) = ?';
      $params[] = $employeeId;
    }

    if ($status === 'valid') {
      $where[] = "al.validation_status = 'valid'";
    } elseif ($status === 'pending') {
      $where[] = "(al.validation_status = 'pending' OR al.validation_status = '')";
    } elseif ($status === 'unmapped') {
      $where[] = "al.validation_status = 'unmapped_uid'";
    } elseif ($status === 'issue') {
      $where[] = "(al.validation_status IN ('unmapped_uid', 'wrong_building', 'no_schedule', 'invalid') OR al.validation_status LIKE 'invalid%' OR al.validation_status LIKE 'wrong%')";
    } elseif ($status === 'review') {
      $where[] = "al.validation_status IN ('ot_pending_approval', 'needs_review', 'review')";
    }

    if ($search !== '') {
      $needle = '%' . $search . '%';
      $where[] = '(al.biometrics_uid LIKE ? OR al.device_ip LIKE ? OR bd.device_name LIKE ? OR bd.ip_address LIKE ?)';
      array_push($params, $needle, $needle, $needle, $needle);
    }

    $limit = max(50, min(2000, $limit));
    $sql = "
      SELECT
        al.id,
        al.biometrics_uid,
        al.log_time,
        al.device_ip,
        al.device_id,
        al.device_building_id,
        al.scheduled_building_id,
        al.employee_id,
        al.validation_status,
        al.validation_reason,
        al.created_at,
        bd.device_name,
        bd.ip_address AS saved_device_ip,
        dbuild.name AS device_building_name,
        sbuild.name AS scheduled_building_name,
        COALESCE(e.id, em.id) AS resolved_employee_id,
        COALESCE(e.employee_no, em.employee_no) AS employee_no,
        COALESCE(e.first_name, em.first_name) AS first_name,
        COALESCE(e.last_name, em.last_name) AS last_name,
        COALESCE(e.agency_id, em.agency_id) AS agency_id,
        a.name AS agency_name
      FROM attendance_logs al
      LEFT JOIN biometrics_devices bd ON bd.id = al.device_id
      LEFT JOIN buildings dbuild ON dbuild.id = COALESCE(al.device_building_id, bd.building_id)
      LEFT JOIN buildings sbuild ON sbuild.id = al.scheduled_building_id
      LEFT JOIN employees e ON e.id = al.employee_id
      LEFT JOIN employee_biometrics eb
        ON e.id IS NULL
       AND al.device_id IS NOT NULL
       AND eb.device_id = al.device_id
       AND eb.biometrics_uid = al.biometrics_uid
       AND eb.is_active = 1
      LEFT JOIN employees em ON em.id = eb.employee_id
      LEFT JOIN agencies a ON a.id = COALESCE(e.agency_id, em.agency_id)
      WHERE " . implode(' AND ', $where) . "
      ORDER BY al.log_time DESC, al.id DESC
      LIMIT {$limit}
    ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  private function attendanceLogSummary(array $logs): array {
    $summary = [
      'total' => count($logs),
      'mapped' => 0,
      'valid' => 0,
      'needs_review' => 0,
    ];

    foreach ($logs as $row) {
      $employeeId = (int)($row['resolved_employee_id'] ?? $row['employee_id'] ?? 0);
      $status = strtolower(trim((string)($row['validation_status'] ?? 'pending')));

      if ($employeeId > 0) {
        $summary['mapped']++;
      }
      if ($status === 'valid') {
        $summary['valid']++;
      } elseif ($status !== 'pending' && $status !== '') {
        $summary['needs_review']++;
      }
    }

    return $summary;
  }

  private function buildAttendanceIndexData(array $u): array {
    $agencyId = null;
    $buildingIds = $this->userBuildingIds($u);
    $selectedBuildingId = 0;

    $currentCutoffRange = CutoffPeriod::currentRange();
    $from = CutoffPeriod::normalizeDate($_GET['from'] ?? '') ?? $currentCutoffRange['from'];
    $to = CutoffPeriod::normalizeCutoffEndDate($_GET['to'] ?? '') ?? $currentCutoffRange['to'];

    if (($u['role'] ?? '') === 'agency') {
      $agencyId = (int)($u['agency_id'] ?? 0);
    } else {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        $agencyId = null;
      }
    }

    if ($agencyId !== null && $agencyId > 0 && !$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $agencies = $this->agenciesForUser($u);
    $attendanceEmployeeOptions = $this->attendanceLogEmployeeOptions($u, null);
    $selectedEmployeeId = (int)($_GET['employee_id'] ?? 0);
    if (
      $selectedEmployeeId <= 0
      || !$this->attendanceLogEmployeeIsVisible($attendanceEmployeeOptions, $selectedEmployeeId)
    ) {
      $selectedEmployeeId = 0;
    }
    $pendingAttendanceApprovals = in_array((string)($u['role'] ?? ''), ['admin', 'operation', 'bu_head', 'security_head'], true)
      ? $this->pendingAttendanceApprovalsForUser($u)
      : [];
    if (($u['role'] ?? '') !== 'agency' && ($agencyId === null || $agencyId <= 0)) {
      $pendingAttendanceApproval = $pendingAttendanceApprovals[0] ?? null;
      if (is_array($pendingAttendanceApproval)) {
        $pendingAgencyId = (int)($pendingAttendanceApproval['agency_id'] ?? 0);
        $pendingBuildingId = (int)($pendingAttendanceApproval['building_id'] ?? 0);
        $pendingFrom = CutoffPeriod::normalizeDate($pendingAttendanceApproval['period_start'] ?? '') ?? '';
        $pendingTo = CutoffPeriod::normalizeCutoffEndDate($pendingAttendanceApproval['period_end'] ?? '') ?? '';

        if ($pendingAgencyId > 0 && $pendingFrom !== '' && $pendingTo !== '' && $this->canAccessAgency($u, $pendingAgencyId)) {
          $agencyId = $pendingAgencyId;
          $from = $pendingFrom;
          $to = $pendingTo;
          if ($pendingBuildingId > 0 && $this->canAccessAgencyBuilding($u, $pendingAgencyId, $pendingBuildingId)) {
            $selectedBuildingId = $pendingBuildingId;
          }
        }
      }
    }

    if ($selectedEmployeeId > 0 && $agencyId !== null && $agencyId > 0) {
      $selectedEmployeeMatchesAgency = false;
      foreach ($attendanceEmployeeOptions as $employeeOption) {
        if (
          (int)($employeeOption['id'] ?? 0) === $selectedEmployeeId
          && (int)($employeeOption['agency_id'] ?? 0) === $agencyId
        ) {
          $selectedEmployeeMatchesAgency = true;
          break;
        }
      }
      if (!$selectedEmployeeMatchesAgency) {
        $selectedEmployeeId = 0;
      }
    }

    $attendanceBuildingOptions = $this->attendanceBuildingOptionsForAgencies($agencies);

    if ($agencyId !== null && $agencyId > 0) {
      $requestedBuildingId = (int)($_GET['building_id'] ?? 0);
      if ($requestedBuildingId > 0) {
        $selectedBuildingId = $this->normalizeAttendanceBuildingId($u, $agencyId, $requestedBuildingId);
      } elseif ($selectedBuildingId > 0 && !$this->canAccessAgencyBuilding($u, $agencyId, $selectedBuildingId)) {
        $selectedBuildingId = 0;
      }
      if ($selectedBuildingId <= 0) {
        $selectedBuildingId = $this->autoSelectedAttendanceApprovalBuildingId($u, $agencyId, $from, $to);
      }
      if ($selectedBuildingId <= 0) {
        $accessibleAgencyBuildingIds = $this->accessibleAttendanceBuildingIdsForAgency($u, $agencyId);
        if (count($accessibleAgencyBuildingIds) === 1) {
          $selectedBuildingId = (int)$accessibleAgencyBuildingIds[0];
        }
      }
    }

    $logBuildingIds = $buildingIds;
    if ($agencyId) {
      if ($selectedBuildingId > 0) {
        $logBuildingIds = [$selectedBuildingId];
      } elseif (in_array((string)($u['role'] ?? ''), ['operation', 'bu_head', 'security_head'], true)) {
        $logBuildingIds = $this->accessibleAttendanceBuildingIdsForAgency($u, $agencyId);
      } else {
        $logBuildingIds = [];
      }
    }

    $logs = AttendanceLog::range(
      $from,
      $to,
      $agencyId,
      $agencyId ? $logBuildingIds : $buildingIds,
      $selectedEmployeeId > 0 ? $selectedEmployeeId : null
    );

    $biometricsDevices = $this->biometricsDevicesForUser($u);
    $attendanceApproval = null;
    $timesheets = [];
    $attendanceSchedules = [];
    $scheduleSummary = [
      'total_rows' => 0,
      'total_employees' => 0,
    ];
    $attendanceSummary = [
      'rows_count' => 0,
      'employees_count' => 0,
      'total_minutes_worked' => 0,
      'total_minutes_late' => 0,
      'total_minutes_ut' => 0,
      'total_minutes_ot' => 0,
      'total_minutes_nd' => 0,
    ];

    if ($agencyId) {
      $attendanceApproval = $this->findAttendanceApproval($agencyId, $from, $to, $selectedBuildingId > 0 ? $selectedBuildingId : null);
      $attendanceSchedules = EmployeeSchedule::all(
        $agencyId,
        $from,
        $to,
        $selectedEmployeeId > 0 ? $selectedEmployeeId : null,
        $selectedBuildingId > 0 ? $selectedBuildingId : null
      );
      $scheduleSummary = EmployeeSchedule::scheduleSummaryByAgency($agencyId, $from, $to, $selectedBuildingId > 0 ? $selectedBuildingId : null);
      $attendanceSummary = Timesheet::summaryByAgencyRange($agencyId, $from, $to, $selectedBuildingId > 0 ? $selectedBuildingId : null);
      $timesheets = Timesheet::rangeForAgencyWithEmployee($agencyId, $from, $to, $selectedBuildingId > 0 ? $selectedBuildingId : null);
      $logs = array_merge($logs, $this->attendanceAbsentLogRows($logs, $attendanceSchedules));
    }

    $useTwoStepWorkflow = false;

    $data = [
      'logs' => $logs,
      'timesheets' => $timesheets,
      'attendanceSchedules' => $attendanceSchedules,
      'from' => $from,
      'to' => $to,
      'agencies' => $agencies,
      'attendanceBuildingOptions' => $attendanceBuildingOptions,
      'biometricsDevices' => $biometricsDevices,
      'employeeOptions' => $attendanceEmployeeOptions,
      'selectedEmployeeId' => $selectedEmployeeId,
      'agencyId' => $agencyId,
      'selectedBuildingId' => $selectedBuildingId,
      'selectedBuildingName' => $this->attendanceBuildingNameFromOptions($attendanceBuildingOptions, (int)($agencyId ?? 0), $selectedBuildingId),
      'scheduleSummary' => $scheduleSummary,
      'attendanceApproval' => $attendanceApproval,
      'attendanceUsesTwoStepWorkflow' => $useTwoStepWorkflow,
      'attendanceWorkflowStage' => $this->attendanceWorkflowStage($attendanceApproval, $useTwoStepWorkflow),
      'attendanceWorkflowLabel' => $this->attendanceWorkflowLabel($attendanceApproval, $useTwoStepWorkflow),
      'attendanceSummary' => $attendanceSummary,
      'pendingAttendanceApprovals' => $pendingAttendanceApprovals,
    ];

    return array_merge($data, $this->attendanceViewMeta($u, $data));
  }

  private function attendanceViewMeta(array $u, array $data): array {
    $agencies = $data['agencies'] ?? [];
    $agencyId = $data['agencyId'] ?? null;
    $attendanceApproval = $data['attendanceApproval'] ?? null;
    $attendanceWorkflowStage = (string)($data['attendanceWorkflowStage'] ?? 'draft');
    $attendanceSummary = $data['attendanceSummary'] ?? [];
    $scheduleSummary = $data['scheduleSummary'] ?? [];
    $from = (string)($data['from'] ?? '');
    $to = (string)($data['to'] ?? '');
    $selectedBuildingId = (int)($data['selectedBuildingId'] ?? 0);
    $selectedBuildingName = trim((string)($data['selectedBuildingName'] ?? ''));
    $useTwoStepWorkflow = (bool)($data['attendanceUsesTwoStepWorkflow'] ?? false);
    $hasSelectedBuilding = $selectedBuildingId > 0;

    $selectedAgencyCategory = '';
    foreach ($agencies as $agency) {
      if ((string)$agencyId === (string)($agency['id'] ?? '')) {
        $selectedAgencyCategory = strtolower(trim((string)($agency['category'] ?? '')));
        break;
      }
    }

    $canSubmitAttendance = $this->userHasAnyRole($u, 'agency');
    $canOperationApproveAttendance =
      $this->userHasAnyRole($u, 'operation') &&
      $selectedAgencyCategory === 'housekeeping';
    $canSecurityHeadApproveAttendance =
      $this->userHasAnyRole($u, 'security_head') &&
      $selectedAgencyCategory === 'security';

    $canSubmitNow =
      $canSubmitAttendance &&
      !empty($agencyId) &&
      $attendanceWorkflowStage === 'draft' &&
      (int)($attendanceSummary['rows_count'] ?? 0) > 0;

    $canApproveNow =
      $canOperationApproveAttendance &&
      !empty($agencyId) &&
      $hasSelectedBuilding &&
      $attendanceWorkflowStage === 'agency_submitted';

    $canFinalApproveNow =
      $canSecurityHeadApproveAttendance &&
      !empty($agencyId) &&
      $hasSelectedBuilding &&
      $attendanceWorkflowStage === 'agency_submitted';

    $canRejectNow =
      !empty($agencyId) &&
      $hasSelectedBuilding &&
      (
        ($canOperationApproveAttendance && $attendanceWorkflowStage === 'agency_submitted') ||
        ($canSecurityHeadApproveAttendance && $attendanceWorkflowStage === 'agency_submitted')
      );

    $workflowSteps = [
      [
        'key' => 'draft',
        'label' => 'Draft / Generated',
        'time' => $attendanceApproval['generated_at'] ?? null,
      ],
      [
        'key' => 'agency_submitted',
        'label' => 'Submitted by Agency',
        'time' => $attendanceApproval['submitted_at'] ?? null,
      ],
      [
        'key' => 'bu_head_approved',
        'label' => 'Approved / Ready for Billing',
        'time' => $attendanceApproval['bu_head_approved_at'] ?? ($attendanceApproval['operation_approved_at'] ?? null),
      ],
    ];

    $stageOrder = [
      'draft' => 1,
      'agency_submitted' => 2,
      'bu_head_approved' => 3,
    ];

    $selectedAgencyName = '-';
    foreach ($agencies as $agency) {
      if ((string)$agencyId === (string)($agency['id'] ?? '')) {
        $selectedAgencyName = (string)($agency['name'] ?? '-');
        if ($selectedBuildingId > 0 && $selectedBuildingName !== '') {
          $selectedAgencyName .= ' (' . $selectedBuildingName . ')';
        } elseif (!empty($agency['building_name'])) {
          $selectedAgencyName .= ' (' . (string)($agency['building_name'] ?? '') . ')';
        }
        break;
      }
    }

    return [
      'canSubmitNow' => $canSubmitNow,
      'canApproveNow' => $canApproveNow,
      'canFinalApproveNow' => $canFinalApproveNow,
      'canRejectNow' => $canRejectNow,
      'workflowSteps' => $workflowSteps,
      'stageOrder' => $stageOrder,
      'currentStageRank' => $stageOrder[$attendanceWorkflowStage] ?? 1,
      'selectedAgencyName' => $selectedAgencyName,
      'selectedBuildingName' => $selectedBuildingName,
      'periodLabel' => trim($from) !== '' && trim($to) !== ''
        ? date('M d, Y', strtotime($from)) . ' to ' . date('M d, Y', strtotime($to))
        : 'No period selected',
      'fmtHours' => static function (int $minutes): string {
        return number_format($minutes / 60, 2);
      },
      'fmtDate' => static function (?string $date): string {
        if (!$date) {
          return '-';
        }
        $ts = strtotime($date);
        return $ts ? date('M d, Y', $ts) : $date;
      },
      'fmtDateTime' => static function (?string $value): string {
        if (!$value) {
          return '-';
        }
        $ts = strtotime($value);
        return $ts ? date('M d, Y h:i A', $ts) : $value;
      },
      'fmtTime' => static function (?string $value): string {
        if (!$value) {
          return '-';
        }
        $ts = strtotime($value);
        return $ts ? date('h:i A', $ts) : $value;
      },
    ];
  }

  private function renderAttendanceLiveSections(array $viewData, string $liveStatusText): array {
    $partialData = array_merge($viewData, [
      'standaloneLayout' => true,
      'liveStatusText' => $liveStatusText,
    ]);

    return [
      'selectedPeriod' => View::capture('attendance/partials/selected_period', $partialData),
      'workflowStatus' => View::capture('attendance/partials/workflow_status', $partialData),
      'approvalDashboard' => View::capture('attendance/partials/attendance_approval_dashboard', $partialData),
      'approvalActions' => View::capture('attendance/partials/approval_actions', $partialData),
      'attendanceSheet' => View::capture('attendance/partials/attendance_sheet', $partialData),
      'recentLogs' => View::capture('attendance/partials/recent_logs', $partialData),
    ];
  }

  private function userHasAnyRole(array $user, string ...$roles): bool {
    $role = strtolower(trim((string)($user['role'] ?? '')));
    $allowed = array_map(static fn(string $item): string => strtolower(trim($item)), $roles);
    return in_array($role, $allowed, true);
  }

  /**
   * Separate Scheduling page
   * Agency manages daily employee scheduling here.
   */
  public function scheduling(): void {
    $this->ensureAttendanceApprovalColumns();
    Auth::requireRole('admin', 'agency', 'operation', 'bu_head', 'security_head');

    $u = Auth::user();
    $isScheduleReviewer = in_array((string)($u['role'] ?? ''), ['operation', 'bu_head', 'security_head'], true);
    $hasExplicitAgencyFilter = array_key_exists('agency_id', $_GET);
    $hasExplicitEmployeeFilter = array_key_exists('employee_id', $_GET);
    $hasExplicitBuildingFilter = array_key_exists('building_id', $_GET);
    $hasExplicitFromFilter = array_key_exists('from', $_GET);
    $hasExplicitToFilter = array_key_exists('to', $_GET);
    $hasExplicitDateFilter = $hasExplicitFromFilter || $hasExplicitToFilter;
    $hasExplicitSchedulingFilter =
      $hasExplicitAgencyFilter
      || $hasExplicitEmployeeFilter
      || $hasExplicitBuildingFilter
      || $hasExplicitDateFilter;
    $agencyId = null;
    $employeeId = (int)($_GET['employee_id'] ?? 0);
    if ($employeeId <= 0) {
      $employeeId = null;
    }
    $from = trim((string)($_GET['from'] ?? ''));
    $to = trim((string)($_GET['to'] ?? ''));
    $hasSelectedScheduleRange = $from !== '' && $to !== '';
    $selectedScheduleBuildingId = 0;
    $pendingScheduleApprovals = $isScheduleReviewer ? $this->pendingSchedulingApprovalsForUser($u) : [];
    $autoSelectedPendingApproval = false;
    $autoSelectedAgency = false;
    $autoSelectedAgencyName = '';
    $autoSelectedSchedulePeriod = false;
    $autoSelectedSchedulePeriodMessage = '';

    if (($u['role'] ?? '') === 'agency') {
      $agencyId = (int)($u['agency_id'] ?? 0);
    } else {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        $agencyId = null;
      }
    }

    $agencies = $this->agenciesForUser($u);
    if (($u['role'] ?? '') !== 'agency' && !$hasExplicitAgencyFilter && ($agencyId === null || $agencyId <= 0) && count($agencies) === 1) {
      $onlyAgency = $agencies[0];
      $agencyId = (int)($onlyAgency['id'] ?? 0) ?: null;
      $autoSelectedAgency = $agencyId !== null && $agencyId > 0;
      $autoSelectedAgencyName = trim((string)($onlyAgency['name'] ?? ''));
      if ($autoSelectedAgency && !empty($onlyAgency['building_name'])) {
        $autoSelectedAgencyName .= ' (' . (string)($onlyAgency['building_name'] ?? '') . ')';
      }
    }

    if ($agencyId !== null && $agencyId > 0 && !$this->canAccessSchedulingAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ($agencyId !== null && $agencyId > 0 && $hasExplicitBuildingFilter) {
      $requestedScheduleBuildingId = (int)($_GET['building_id'] ?? 0);
      if ($requestedScheduleBuildingId > 0) {
        if (!$this->canReviewScheduleAgencyBuilding($u, $agencyId, $requestedScheduleBuildingId)) {
          http_response_code(403);
          echo "Forbidden";
          exit;
        }
        $selectedScheduleBuildingId = $requestedScheduleBuildingId;
      }
    }

    if ($isScheduleReviewer && $agencyId !== null && $agencyId > 0 && !empty($pendingScheduleApprovals)) {
      $matchingPendingApproval = $this->matchingPendingScheduleApprovalForSelection(
        $pendingScheduleApprovals,
        $agencyId,
        $from,
        $to,
        $selectedScheduleBuildingId > 0 ? $selectedScheduleBuildingId : null
      );

      if ($matchingPendingApproval) {
        $pendingFrom = trim((string)($matchingPendingApproval['period_start'] ?? ''));
        $pendingTo = trim((string)($matchingPendingApproval['period_end'] ?? ''));
        $pendingBuildingId = ($pendingFrom !== '' && $pendingTo !== '')
          ? $this->autoSelectedAttendanceApprovalBuildingId($u, $agencyId, $pendingFrom, $pendingTo, true)
          : 0;

        if (
          !$hasExplicitBuildingFilter
          && $pendingBuildingId > 0
        ) {
          $selectedScheduleBuildingId = $pendingBuildingId;
        }

        if ($pendingFrom !== '' && $pendingTo !== '' && ($from !== $pendingFrom || $to !== $pendingTo)) {
          $from = $pendingFrom;
          $to = $pendingTo;
          $hasSelectedScheduleRange = true;
          $autoSelectedPendingApproval = true;
          $autoSelectedSchedulePeriod = true;
          $autoSelectedSchedulePeriodMessage = "A submitted schedule period is waiting for review, so {$pendingFrom} to {$pendingTo} was loaded.";
        }
      }
    }

    if ($agencyId !== null && $agencyId > 0 && $selectedScheduleBuildingId <= 0) {
      if ($isScheduleReviewer && $hasSelectedScheduleRange) {
        $autoReviewBuildingId = $this->autoSelectedAttendanceApprovalBuildingId($u, $agencyId, $from, $to, true);
        if ($autoReviewBuildingId > 0) {
          $selectedScheduleBuildingId = $autoReviewBuildingId;
        }
      } elseif (!$isScheduleReviewer) {
        $selectedAccessibleBuildingIds = $this->accessibleAttendanceBuildingIdsForAgency($u, $agencyId);
        if (count($selectedAccessibleBuildingIds) === 1) {
          $selectedScheduleBuildingId = (int)$selectedAccessibleBuildingIds[0];
        }
      }
    }

    $viewerAgencyIds = array_values(array_unique(array_filter(
      array_map(static fn(array $agency): int => (int)($agency['id'] ?? 0), $agencies),
      static fn(int $agencyId): bool => $agencyId > 0
    )));
    $agenciesById = [];
    foreach ($agencies as $agencyRow) {
      $agencyRowId = (int)($agencyRow['id'] ?? 0);
      if ($agencyRowId > 0) {
        $agenciesById[$agencyRowId] = $agencyRow;
      }
    }
    $viewerSchedules = $viewerAgencyIds !== []
      ? EmployeeSchedule::allForAgencies($viewerAgencyIds, $from, $to)
      : [];
    if ($agencyId !== null && $agencyId > 0 && $selectedScheduleBuildingId > 0) {
      $viewerSchedules = array_values(array_filter($viewerSchedules, static function (array $row) use ($agencyId, $selectedScheduleBuildingId): bool {
        return (int)($row['agency_id'] ?? 0) !== $agencyId || (int)($row['building_id'] ?? 0) === $selectedScheduleBuildingId;
      }));
    }
    $viewerWorkflowLabels = [];
    $viewerWorkflowStages = [];
    foreach ($viewerAgencyIds as $viewerAgencyId) {
      if ($hasSelectedScheduleRange) {
        $viewerBuildingId = 0;
        if ($agencyId !== null && $viewerAgencyId === (int)$agencyId && $selectedScheduleBuildingId > 0) {
          $viewerBuildingId = $selectedScheduleBuildingId;
        } else {
          $viewerBuildingIds = $this->accessibleAttendanceBuildingIdsForAgency($u, $viewerAgencyId);
          $viewerBuildingId = count($viewerBuildingIds) === 1 ? (int)$viewerBuildingIds[0] : 0;
        }
        $viewerApproval = $this->findAttendanceApproval($viewerAgencyId, $from, $to, $viewerBuildingId > 0 ? $viewerBuildingId : null, 'schedule');
        $viewerWorkflowStages[$viewerAgencyId] = $this->scheduleWorkflowStage($viewerApproval, $agenciesById[$viewerAgencyId] ?? null);
        $viewerWorkflowLabels[$viewerAgencyId] = $this->scheduleWorkflowLabel($viewerApproval, $agenciesById[$viewerAgencyId] ?? null);
      } else {
        $viewerWorkflowStages[$viewerAgencyId] = 'all_dates';
        $viewerWorkflowLabels[$viewerAgencyId] = 'Select dates for workflow';
      }
    }
    $scheduleApprovalBuildingFilter = $isScheduleReviewer
      ? null
      : ($selectedScheduleBuildingId > 0 ? $selectedScheduleBuildingId : null);
    $scheduleApprovalPeriods = $this->scheduleApprovalPeriodsForUser(
      $u,
      $agencies,
      $agencyId,
      $scheduleApprovalBuildingFilter
    );
    $employees = [];
    $schedules = [];
    $scheduleSummary = [
      'total_rows' => 0,
      'total_employees' => 0,
    ];
    $selectedEmployeeName = 'All employees';
    $attendanceApproval = null;
    $attendanceSummary = [
      'rows_count' => 0,
      'employees_count' => 0,
      'total_minutes_worked' => 0,
      'total_minutes_late' => 0,
      'total_minutes_ut' => 0,
      'total_minutes_ot' => 0,
      'total_minutes_nd' => 0,
    ];

    if ($agencyId !== null && $agencyId > 0) {
      if ($selectedScheduleBuildingId <= 0) {
        if ($isScheduleReviewer && $hasSelectedScheduleRange) {
          $autoReviewBuildingId = $this->autoSelectedAttendanceApprovalBuildingId($u, $agencyId, $from, $to, true);
          if ($autoReviewBuildingId > 0) {
            $selectedScheduleBuildingId = $autoReviewBuildingId;
          }
        } elseif (!$isScheduleReviewer) {
          $selectedAccessibleBuildingIds = $this->accessibleAttendanceBuildingIdsForAgency($u, $agencyId);
          if (count($selectedAccessibleBuildingIds) === 1) {
            $selectedScheduleBuildingId = (int)$selectedAccessibleBuildingIds[0];
          }
        }
      }

      $employees = EmployeeSchedule::employeesForAgency($agencyId);
      $employeeMap = [];
      foreach ($employees as $employeeRow) {
        $employeeMap[(int)($employeeRow['id'] ?? 0)] = $employeeRow;
      }

      if ($employeeId !== null && !isset($employeeMap[$employeeId])) {
        $employeeId = null;
      }

      if ($employeeId !== null && isset($employeeMap[$employeeId])) {
        $employeeRow = $employeeMap[$employeeId];
        $employeeName = trim((string)($employeeRow['last_name'] ?? '') . ', ' . (string)($employeeRow['first_name'] ?? ''));
        $selectedEmployeeName = $employeeName !== ', ' ? $employeeName : ((string)($employeeRow['employee_no'] ?? 'Employee'));
        if ($employeeName !== ', ' && !empty($employeeRow['employee_no'])) {
          $selectedEmployeeName .= ' (' . (string)$employeeRow['employee_no'] . ')';
        }
      }

      $schedules = EmployeeSchedule::all($agencyId, $from, $to, $employeeId, $selectedScheduleBuildingId > 0 ? $selectedScheduleBuildingId : null);
      $scheduleSummary = EmployeeSchedule::scheduleSummaryByAgency($agencyId, $from, $to, $selectedScheduleBuildingId > 0 ? $selectedScheduleBuildingId : null);
      if ($hasSelectedScheduleRange) {
        $attendanceApproval = $this->findAttendanceApproval($agencyId, $from, $to, $selectedScheduleBuildingId > 0 ? $selectedScheduleBuildingId : null, 'schedule');
        if ($attendanceApproval === null && $selectedScheduleBuildingId <= 0) {
          foreach ($scheduleApprovalPeriods as $approvalPeriod) {
            if (
              (int)($approvalPeriod['agency_id'] ?? 0) === $agencyId &&
              (string)($approvalPeriod['period_start'] ?? '') === $from &&
              (string)($approvalPeriod['period_end'] ?? '') === $to
            ) {
              $attendanceApproval = $approvalPeriod;
              break;
            }
          }
        }
        $attendanceSummary = Timesheet::summaryByAgencyRange($agencyId, $from, $to, $selectedScheduleBuildingId > 0 ? $selectedScheduleBuildingId : null);
      }
    } else {
      $employeeId = null;
    }
    $schedulingFilterCount =
      (((($u['role'] ?? '') !== 'agency') && $hasExplicitAgencyFilter && $agencyId !== null && $agencyId > 0) ? 1 : 0) +
      ($hasExplicitEmployeeFilter && $employeeId !== null && $employeeId > 0 ? 1 : 0) +
      ($hasExplicitBuildingFilter && $selectedScheduleBuildingId > 0 ? 1 : 0) +
      ($hasExplicitFromFilter ? 1 : 0) +
      ($hasExplicitToFilter ? 1 : 0);

    $this->view('timekeeping/index', [
      'title' => 'Manpower Posting Schedule',
      'headerFilter' => [
        'modal' => 'schedulingFilterModal',
        'label' => 'Filter',
        'active' => $schedulingFilterCount > 0,
        'count' => $schedulingFilterCount,
      ],
      'hideHeaderAgencyPicker' => true,
      'agencies' => $agencies,
      'agencyId' => $agencyId,
      'employeeId' => $employeeId,
      'selectedScheduleBuildingId' => $selectedScheduleBuildingId,
      'selectedEmployeeName' => $selectedEmployeeName,
      'from' => $from,
      'to' => $to,
      'hasScheduleDateRange' => $hasSelectedScheduleRange,
      'employees' => $employees,
      'schedulePositionProfiles' => $this->schedulePositionProfilesForAgency($agencyId),
      'schedules' => $schedules,
      'scheduleSummary' => $scheduleSummary,
      'attendanceApproval' => $attendanceApproval,
      'attendanceWorkflowStage' => $hasSelectedScheduleRange
        ? $this->scheduleWorkflowStage($attendanceApproval, $agencyId !== null ? ($agenciesById[(int)$agencyId] ?? null) : null)
        : 'all_dates',
      'attendanceWorkflowLabel' => $hasSelectedScheduleRange
        ? $this->scheduleWorkflowLabel($attendanceApproval, $agencyId !== null ? ($agenciesById[(int)$agencyId] ?? null) : null)
        : 'Select dates for workflow',
      'attendanceSummary' => $attendanceSummary,
      'pendingScheduleApprovals' => $pendingScheduleApprovals,
      'autoSelectedPendingApproval' => $autoSelectedPendingApproval,
      'autoSelectedSchedulePeriod' => $autoSelectedSchedulePeriod,
      'autoSelectedSchedulePeriodMessage' => $autoSelectedSchedulePeriodMessage,
      'viewerSchedules' => $viewerSchedules,
      'viewerWorkflowStages' => $viewerWorkflowStages,
      'viewerWorkflowLabels' => $viewerWorkflowLabels,
      'scheduleApprovalPeriods' => $scheduleApprovalPeriods,
    ]);
  }

  public function schedulingStream(): void {
    $this->ensureAttendanceApprovalColumns();
    Auth::requireRole('admin', 'agency', 'operation', 'bu_head', 'security_head');

    $user = Auth::user();
    $input = $_GET;

    $this->streamLiveEvent(
      'scheduling',
      fn() => $this->schedulingLiveState($user, $input),
      fn() => [
        'ok' => true,
        'live_status_text' => 'Scheduling updated at ' . date('M d, Y h:i:s A') . '.',
        'refreshed_at' => date(DATE_ATOM),
      ]
    );
  }

  private function schedulingLiveState(array $user, array $input): array {
    $agencies = $this->agenciesForUser($user);
    $agencyIds = array_values(array_unique(array_filter(
      array_map(static fn(array $agency): int => (int)($agency['id'] ?? 0), $agencies),
      static fn(int $agencyId): bool => $agencyId > 0
    )));

    $requestedAgencyId = (int)($input['agency_id'] ?? 0);
    if (($user['role'] ?? '') === 'agency') {
      $requestedAgencyId = (int)($user['agency_id'] ?? 0);
    }

    if ($requestedAgencyId > 0) {
      if (!$this->canAccessSchedulingAgency($user, $requestedAgencyId)) {
        return [
          'forbidden' => 1,
          'ts' => time(),
        ];
      }

      $agencyIds = [$requestedAgencyId];
    }

    if ($agencyIds === []) {
      return [
        'agencies' => 0,
        'schedule_rows' => 0,
        'approvals' => 0,
      ];
    }

    EmployeeSchedule::ensureSchema();

    $from = trim((string)($input['from'] ?? ''));
    $to = trim((string)($input['to'] ?? ''));
    if ($from !== '' && $to !== '' && $from > $to) {
      [$from, $to] = [$to, $from];
    }

    $buildingId = (int)($input['building_id'] ?? 0);
    if ($buildingId > 0 && $requestedAgencyId > 0 && !$this->canReviewScheduleAgencyBuilding($user, $requestedAgencyId, $buildingId)) {
      $buildingId = 0;
    }

    $agencyPlaceholders = implode(',', array_fill(0, count($agencyIds), '?'));
    $scheduleParams = $agencyIds;
    $scheduleSql = "
      SELECT
        COUNT(*) AS total_rows,
        COUNT(DISTINCT employee_id) AS total_employees,
        COALESCE(MAX(UNIX_TIMESTAMP(COALESCE(updated_at, created_at))), 0) AS latest_ts,
        COALESCE(SUM(CRC32(CONCAT_WS('|',
          id,
          agency_id,
          COALESCE(building_id, ''),
          employee_id,
          work_date,
          COALESCE(pc_from, ''),
          COALESCE(pc_to, ''),
          COALESCE(first_duty_in, ''),
          COALESCE(first_duty_out, ''),
          COALESCE(second_duty_in, ''),
          COALESCE(second_duty_out, ''),
          COALESCE(overtime_in, ''),
          COALESCE(overtime_out, ''),
          COALESCE(remarks, ''),
          COALESCE(updated_at, ''),
          COALESCE(created_at, '')
        ))), 0) AS content_sig
      FROM employee_schedules
      WHERE agency_id IN ($agencyPlaceholders)
    ";

    if ($from !== '') {
      $scheduleSql .= " AND work_date >= ? ";
      $scheduleParams[] = $from;
    }

    if ($to !== '') {
      $scheduleSql .= " AND work_date <= ? ";
      $scheduleParams[] = $to;
    }

    if ($buildingId > 0) {
      $scheduleSql .= " AND building_id = ? ";
      $scheduleParams[] = $buildingId;
    }

    $scheduleStmt = DB::pdo()->prepare($scheduleSql);
    $scheduleStmt->execute($scheduleParams);
    $scheduleState = $scheduleStmt->fetch() ?: [];

    $approvalParams = $agencyIds;
    $approvalSql = "
      SELECT
        COUNT(*) AS total_rows,
        COALESCE(SUM(CASE WHEN status = 'agency_submitted' AND operation_approved_at IS NULL THEN 1 ELSE 0 END), 0) AS submitted_count,
        0 AS operation_count,
        COALESCE(SUM(CASE WHEN status = 'bu_head_approved' OR bu_head_approved_at IS NOT NULL OR operation_approved_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS approved_count,
        COALESCE(MAX(UNIX_TIMESTAMP(COALESCE(updated_at, bu_head_approved_at, operation_approved_at, submitted_at, generated_at, created_at))), 0) AS latest_ts,
        COALESCE(SUM(CRC32(CONCAT_WS('|',
          id,
          agency_id,
          COALESCE(building_id, ''),
          period_start,
          period_end,
          status,
          COALESCE(generated_at, ''),
          COALESCE(submitted_at, ''),
          COALESCE(operation_approved_at, ''),
          COALESCE(bu_head_approved_at, ''),
          COALESCE(updated_at, ''),
          COALESCE(created_at, '')
        ))), 0) AS content_sig
      FROM attendance_approvals
      WHERE agency_id IN ($agencyPlaceholders)
        AND workflow_type = 'schedule'
    ";

    if ($from !== '' && $to !== '') {
      $approvalSql .= " AND period_start <= ? AND period_end >= ? ";
      $approvalParams[] = $to;
      $approvalParams[] = $from;
    } elseif ($from !== '') {
      $approvalSql .= " AND period_end >= ? ";
      $approvalParams[] = $from;
    } elseif ($to !== '') {
      $approvalSql .= " AND period_start <= ? ";
      $approvalParams[] = $to;
    }

    if ($buildingId > 0) {
      $approvalSql .= " AND (building_id = 0 OR building_id = ?) ";
      $approvalParams[] = $buildingId;
    }

    $approvalStmt = DB::pdo()->prepare($approvalSql);
    $approvalStmt->execute($approvalParams);
    $approvalState = $approvalStmt->fetch() ?: [];

    return [
      'agency_ids' => $agencyIds,
      'from' => $from,
      'to' => $to,
      'building_id' => $buildingId,
      'schedule_rows' => (int)($scheduleState['total_rows'] ?? 0),
      'schedule_employees' => (int)($scheduleState['total_employees'] ?? 0),
      'schedule_latest_ts' => (int)($scheduleState['latest_ts'] ?? 0),
      'schedule_content_sig' => (string)($scheduleState['content_sig'] ?? '0'),
      'approval_rows' => (int)($approvalState['total_rows'] ?? 0),
      'submitted_count' => (int)($approvalState['submitted_count'] ?? 0),
      'operation_count' => (int)($approvalState['operation_count'] ?? 0),
      'approved_count' => (int)($approvalState['approved_count'] ?? 0),
      'approval_latest_ts' => (int)($approvalState['latest_ts'] ?? 0),
      'approval_content_sig' => (string)($approvalState['content_sig'] ?? '0'),
    ];
  }

  /**
   * Create new daily schedule row
   */
  public function storeScheduling(): void {
    Auth::requireRole('agency');

    $u = Auth::user();
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $workDate = trim((string)($_POST['work_date'] ?? ''));
    $pcFrom = trim((string)($_POST['pc_from'] ?? ''));
    $pcTo = trim((string)($_POST['pc_to'] ?? ''));

    if ($employeeId <= 0) {
      flash_set('error', 'Employee is required.');
      $this->redirect('/timekeeping');
      return;
    }

    if ($workDate === '') {
      flash_set('error', 'Date is required.');
      $this->redirect('/timekeeping');
      return;
    }

    $ctx = $this->findEmployeeScheduleContext($employeeId);
    if (!$ctx) {
      flash_set('error', 'Employee schedule context not found.');
      $this->redirect('/timekeeping');
      return;
    }

    $agencyId = (int)($ctx['agency_id'] ?? 0);
    $buildingId = (int)($ctx['building_id'] ?? 0);

    if (!$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $workDateNorm = CutoffPeriod::normalizeDate($workDate) ?? $this->normalizeImportDateValue($workDate);
    $pcFromNorm = $pcFrom !== ''
      ? (CutoffPeriod::normalizeDate($pcFrom) ?? $this->normalizeImportDateValue($pcFrom))
      : null;
    $pcToNorm = $pcTo !== ''
      ? (CutoffPeriod::normalizeCutoffEndDate($pcTo) ?? $this->normalizeImportDateValue($pcTo))
      : null;

    if ($workDateNorm === null) {
      flash_set('error', 'Date is invalid.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$agencyId));
      return;
    }

    if (($pcFrom !== '' && $pcFromNorm === null) || ($pcTo !== '' && $pcToNorm === null)) {
      flash_set('error', 'PC From and PC To must be valid calendar dates.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$agencyId));
      return;
    }

    if ($pcFromNorm !== null && $pcToNorm !== null && ($workDateNorm < $pcFromNorm || $workDateNorm > $pcToNorm)) {
      flash_set('error', 'Date must be within PC From and PC To.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$agencyId));
      return;
    }

    $lockFrom = $pcFromNorm ?? $workDateNorm;
    $lockTo = $pcToNorm ?? $workDateNorm;
    $lockMessage = $this->agencyScheduleEditLockMessage($u, $agencyId, $lockFrom, $lockTo, $buildingId > 0 ? $buildingId : null);
    if ($lockMessage !== null) {
      flash_set('error', $lockMessage);
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$agencyId).'&from='.urlencode($workDateNorm).'&to='.urlencode($workDateNorm));
      return;
    }

    $existing = EmployeeSchedule::findByEmployeeDate($employeeId, $workDateNorm);
    if ($existing) {
      flash_set('error', 'A schedule already exists for this employee on the selected date.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$agencyId).'&from='.urlencode($workDateNorm).'&to='.urlencode($workDateNorm));
      return;
    }

    $effectiveWorkDate = $workDateNorm;
    $positionName = trim((string)($_POST['position_name'] ?? ''));
    $positionRates = $this->resolveSchedulePositionRates($agencyId, $positionName, $effectiveWorkDate);
    if ($positionRates === null) {
      flash_set('error', 'Select an active schedule position with configured rates.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$agencyId));
      return;
    }
    $firstDutyIn = $this->normalizeImportTimeValue($_POST['first_duty_in'] ?? null);
    $firstDutyOut = $this->normalizeImportTimeValue($_POST['first_duty_out'] ?? null);
    $secondDutyIn = $this->normalizeImportTimeValue($_POST['second_duty_in'] ?? null);
    $secondDutyOut = $this->normalizeImportTimeValue($_POST['second_duty_out'] ?? null);
    $overtimeIn = $this->normalizeImportTimeValue($_POST['overtime_in'] ?? null);
    $overtimeOut = $this->normalizeImportTimeValue($_POST['overtime_out'] ?? null);
    $remarks = trim((string)($_POST['remarks'] ?? ''));

    $payload = [
      'agency_id' => $agencyId,
      'building_id' => $buildingId > 0 ? $buildingId : null,
      'employee_id' => $employeeId,
      'position_id' => $positionRates['position_id'],
      'position_name' => $positionRates['position_name'],
      'daily_rate' => $positionRates['daily_rate'],
      'hourly_rate' => $positionRates['hourly_rate'],
      'pc_from' => $pcFromNorm,
      'pc_to' => $pcToNorm,
      'work_date' => $effectiveWorkDate,
      'first_duty_in' => $firstDutyIn,
      'first_duty_out' => $firstDutyOut,
      'second_duty_in' => $secondDutyIn,
      'second_duty_out' => $secondDutyOut,
      'overtime_in' => $overtimeIn,
      'overtime_out' => $overtimeOut,
      'remarks' => $remarks,
    ];

    $limitError = $this->dutyScheduleLimitError($effectiveWorkDate, $payload);
    if ($limitError !== null) {
      flash_set('error', $limitError);
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$agencyId).'&from='.urlencode($effectiveWorkDate).'&to='.urlencode($effectiveWorkDate));
      return;
    }

    $newId = EmployeeSchedule::create($payload);

    $otRequestId = OvertimeRequest::syncFromScheduleImport(
      $employeeId,
      $agencyId,
      $effectiveWorkDate,
      $overtimeIn,
      $overtimeOut,
      'Imported from scheduling template'
    );
    $hasScheduleOtForReview = $otRequestId > 0 && $overtimeIn !== null && $overtimeOut !== null;
    if ($hasScheduleOtForReview) {
      $this->notifyScheduleOvertimePendingReview($agencyId, 1, $effectiveWorkDate, $effectiveWorkDate);
    }

    $resetApprovalCount = $this->resetOverlappingScheduleApprovalPeriods(
      $agencyId,
      $effectiveWorkDate,
      $effectiveWorkDate,
      (int)Auth::id(),
      $buildingId > 0 ? $buildingId : null
    );
    $biometricRefresh = $this->refreshBiometricDutyAccessForScheduleChange(
      $agencyId,
      [$buildingId],
      $effectiveWorkDate,
      $effectiveWorkDate,
      (int)Auth::id()
    );

    AuditLog::log(
      (int)Auth::id(),
      'Employee Scheduling Created',
      "Schedule ID: {$newId}\nAgency ID: {$agencyId}\nBuilding ID: {$buildingId}\nEmployee ID: {$employeeId}\nWork Date: {$effectiveWorkDate}\nPC From: {$pcFrom}\nPC To: {$pcTo}\nRemarks: " . ($remarks !== '' ? $remarks : '-') . "\nSchedule OT Request ID: " . ($hasScheduleOtForReview ? $otRequestId : 0) . "\nApproval Periods Reset: {$resetApprovalCount}\n" . $this->biometricDutyRefreshAuditSummary($biometricRefresh)
    );

    $message = 'Schedule created successfully.';
    if ($hasScheduleOtForReview) {
      $message .= ' Schedule OT was routed to BU Head review.';
    }
    if ($resetApprovalCount > 0) {
      $message .= ' Overlapping schedule approval periods were returned to draft.';
    }
    $message .= $this->biometricDutyRefreshFlashMessage($biometricRefresh);
    flash_set('success', $message);
    $this->redirect('/timekeeping');
  }

  /**
   * Bulk import scheduling template.
   * Template columns are mapped by header names for flexibility.
   */
  public function downloadSchedulingTemplate(): void {
      Auth::requireRole('admin', 'agency');

      $u = Auth::user();
      $agencyId = 0;
      if (($u['role'] ?? '') === 'agency') {
          $agencyId = (int)($u['agency_id'] ?? 0);
      } else {
          $agencyId = (int)($_GET['agency_id'] ?? 0);
      }

      if ($agencyId > 0 && !$this->canAccessAgency($u, $agencyId)) {
          http_response_code(403);
          echo 'Forbidden';
          exit;
      }

      $templatePath = dirname(__DIR__, 2) . '/public/assets/templates/timekeeping_schedule_template.xlsx';
      $ioFactoryClass = '\\PhpOffice\\PhpSpreadsheet\\IOFactory';
      if (!class_exists($ioFactoryClass)) {
          flash_set('error', 'Template download requires PhpSpreadsheet.');
          $this->redirect('/timekeeping' . ($agencyId > 0 ? '?agency_id=' . urlencode((string)$agencyId) : ''));
          return;
      }

      $spreadsheet = $ioFactoryClass::load($templatePath);
      $employees = $agencyId > 0 ? EmployeeSchedule::employeesForAgency($agencyId) : [];
      $positions = $agencyId > 0 ? $this->schedulePositionProfilesForAgency($agencyId) : [];
      $scheduleHeaders = [
          'Employee ID',
          'Employee Name',
          'Position',
          'Agency',
          'Building',
          'PC From',
          'PC To',
          'Date',
          'In',
          'Out',
          'In',
          'Out',
          'In',
          'Out',
          'Posting',
      ];
      $templateDateValue = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTimeImmutable('2026-01-01'));
      $templatePcToValue = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTimeImmutable('2026-01-15'));
      $employeeDisplayName = static function (array $employee): string {
          $employeeName = trim((string)($employee['last_name'] ?? '') . ', ' . (string)($employee['first_name'] ?? ''));
          if ($employeeName === ',' || $employeeName === '') {
              $employeeName = trim((string)($employee['first_name'] ?? '') . ' ' . (string)($employee['last_name'] ?? ''));
          }
          return $employeeName;
      };

      $mainSheet = $spreadsheet->getActiveSheet();
      $mainSheet->setTitle('Schedule Template');
      $highestRow = max(1, (int)$mainSheet->getHighestDataRow());
      if ($highestRow > 1) {
          $mainSheet->removeRow(2, $highestRow - 1);
      }

      foreach ($scheduleHeaders as $index => $header) {
          $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . '1';
          $mainSheet->setCellValueExplicit($cell, $header, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      }

      $sampleRow = [
          'SAMPLE001',
          'Juan Dela Cruz',
          'Sample Position',
          'Sample Agency',
          'Sample Building',
          $templateDateValue,
          $templatePcToValue,
          $templateDateValue,
          '08:00',
          '12:00',
          '13:00',
          '17:00',
          '',
          '',
          'Example only - replace or delete before import',
      ];
      foreach ($sampleRow as $index => $value) {
          $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . '2';
          if ($index >= 5 && $index <= 7) {
              $mainSheet->setCellValue($cell, $value);
          } else {
              $mainSheet->setCellValueExplicit($cell, (string)$value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
          }
      }

      $rowNumber = 3;
      foreach ($employees as $employee) {
          $values = [
              (string)($employee['employee_no'] ?? ''),
              $employeeDisplayName($employee),
              (string)($employee['position'] ?? ''),
              (string)($employee['agency_name'] ?? ''),
              (string)($employee['building_name'] ?? ''),
          ];

          foreach ($values as $index => $value) {
              $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . $rowNumber;
              $mainSheet->setCellValueExplicit($cell, $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
          }
          $mainSheet->setCellValue('H' . $rowNumber, $templateDateValue);
          $rowNumber++;
      }

      $lastScheduleColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($scheduleHeaders));
      $mainSheet->getStyle('A1:' . $lastScheduleColumn . '1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
      $mainSheet->getStyle('A1:' . $lastScheduleColumn . '1')->getFill()
          ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
          ->getStartColor()->setRGB('1D4ED8');
      $mainSheet->freezePane('A2');
      $mainSheet->setAutoFilter('A1:' . $lastScheduleColumn . '1');
      $mainSheet->getStyle('F2:H' . max(2, $rowNumber - 1))
          ->getNumberFormat()
          ->setFormatCode('m/d/yyyy');
      $mainSheet->getStyle('I2:N2')
          ->getNumberFormat()
          ->setFormatCode('hh:mm');
      for ($columnIndex = 1; $columnIndex <= count($scheduleHeaders); $columnIndex++) {
          $column = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex);
          $mainSheet->getColumnDimension($column)->setAutoSize(true);
      }

      $employeeSheet = $spreadsheet->getSheetByName('Employees');
      if ($employeeSheet !== null) {
          $spreadsheet->removeSheetByIndex($spreadsheet->getIndex($employeeSheet));
      }

      $employeeSheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Employees');
      $spreadsheet->addSheet($employeeSheet);

      $headers = ['Employee ID', 'Employee Name', 'Position', 'Agency', 'Building'];
      foreach ($headers as $index => $header) {
          $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . '1';
          $employeeSheet->setCellValueExplicit($cell, $header, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      }

      $rowNumber = 2;
      foreach ($employees as $employee) {
          $values = [
              (string)($employee['employee_no'] ?? ''),
              $employeeDisplayName($employee),
              (string)($employee['position'] ?? ''),
              (string)($employee['agency_name'] ?? ''),
              (string)($employee['building_name'] ?? ''),
          ];

          foreach ($values as $index => $value) {
              $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . $rowNumber;
              $employeeSheet->setCellValueExplicit($cell, $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
          }
          $rowNumber++;
      }

      $employeeSheet->getStyle('A1:E1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
      $employeeSheet->getStyle('A1:E1')->getFill()
          ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
          ->getStartColor()->setRGB('1D4ED8');
      $employeeSheet->freezePane('A2');
      $employeeSheet->setAutoFilter('A1:E1');
      foreach (range('A', 'E') as $column) {
          $employeeSheet->getColumnDimension($column)->setAutoSize(true);
      }

      $positionSheet = $spreadsheet->getSheetByName('Positions');
      if ($positionSheet !== null) {
          $spreadsheet->removeSheetByIndex($spreadsheet->getIndex($positionSheet));
      }

      $positionSheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Positions');
      $spreadsheet->addSheet($positionSheet);

      $positionHeaders = ['Position Name', 'Shift', 'Monthly Salary', 'Regular Hours per Day'];
      foreach ($positionHeaders as $index => $header) {
          $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . '1';
          $positionSheet->setCellValueExplicit($cell, $header, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      }

      $positionRow = 2;
      foreach ($positions as $position) {
          $shiftType = strtolower(trim((string)($position['shift_type'] ?? 'day')));
          $positionSheet->setCellValueExplicit('A' . $positionRow, (string)($position['position_name'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
          $positionSheet->setCellValueExplicit('B' . $positionRow, $shiftType === 'night' ? 'Night Shift' : 'Day Shift', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
          $positionSheet->setCellValue('C' . $positionRow, (float)($position['monthly_salary'] ?? 0));
          $positionSheet->setCellValue('D' . $positionRow, (float)($position['regular_hours_per_day'] ?? 8));
          $positionRow++;
      }

      $positionSheet->getStyle('A1:D1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
      $positionSheet->getStyle('A1:D1')->getFill()
          ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
          ->getStartColor()->setRGB('1D4ED8');
      $positionSheet->getStyle('C2:C' . max(2, $positionRow - 1))
          ->getNumberFormat()
          ->setFormatCode('#,##0.00');
      $positionSheet->getStyle('D2:D' . max(2, $positionRow - 1))
          ->getNumberFormat()
          ->setFormatCode('0.00');
      $positionSheet->freezePane('A2');
      $positionSheet->setAutoFilter('A1:D1');
      foreach (range('A', 'D') as $column) {
          $positionSheet->getColumnDimension($column)->setAutoSize(true);
      }

      $spreadsheet->setActiveSheetIndex(0);

      while (ob_get_level() > 0) {
          ob_end_clean();
      }

      header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
      header('Content-Disposition: attachment; filename="timekeeping_schedule_template.xlsx"');
      header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
      header('Pragma: no-cache');
      header('Expires: 0');

      $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
      $writer->save('php://output');
      $spreadsheet->disconnectWorksheets();
      exit;
  }

/**
 * Bulk import scheduling template.
 * Template columns are mapped by header names for flexibility.
 */
  public function importScheduling(): void {
      Auth::requireRole('agency');
      @set_time_limit(0);

      $u = Auth::user();
      $agencyIdFilter = null;

      if (($u['role'] ?? '') === 'agency') {
          $agencyIdFilter = (int)($u['agency_id'] ?? 0);
      } else {
          $postedAgencyId = (int)($_POST['agency_id'] ?? 0);
          if ($postedAgencyId > 0) {
              $agencyIdFilter = $postedAgencyId;
          }
      }

      if (($u['role'] ?? '') !== 'agency' && ($agencyIdFilter === null || $agencyIdFilter <= 0)) {
          flash_set('error', 'Please select an agency before importing schedules.');
          $this->redirect('/timekeeping');
          return;
      }

      $uploads = $this->normalizeScheduleImportUploads($_FILES['schedule_import_file'] ?? null);

      if (empty($uploads)) {
          flash_set('error', 'Please upload a valid import file.');
          $this->redirect('/timekeeping' . ($agencyIdFilter ? '?agency_id=' . urlencode((string)$agencyIdFilter) : ''));
          return;
      }

      $created = 0;
      $updated = 0;
      $skipped = 0;
      $warnings = [];
      $errors = [];
      $skippedReasons = []; // for debugging
      $firstWorkDate = null;
      $lastWorkDate = null;
      $overtimeApprovalCount = 0;
      $firstImportedOtWorkDate = null;
      $lastImportedOtWorkDate = null;
      $importedOtAgencyId = 0;
      $importedScheduleBuildingIds = [];
      $otProcessedDetails = [];
      $resetApprovalCount = 0;
      $approvedDayOffSwapsApplied = 0;
      $importedFileNames = [];
      $checkedImportPeriods = [];
      $this->resetScheduleImportCaches();

      foreach ($uploads as $upload) {
          $tmpName = (string)($upload['tmp_name'] ?? '');
          $originalName = (string)($upload['name'] ?? 'schedule_import');
          $ext = strtolower((string)pathinfo($originalName, PATHINFO_EXTENSION));

          if (!in_array($ext, ['csv', 'xlsx', 'xls'], true)) {
              $errors[] = "File {$originalName}: Supported import formats are CSV, XLSX, and XLS.";
              $skipped++;
              continue;
          }

          try {
              $rows = $this->readSchedulingImportRows($tmpName, $ext);
          } catch (\Throwable $e) {
              $errors[] = "File {$originalName}: Unable to read import file. " . $e->getMessage();
              $skipped++;
              continue;
          }

          if (count($rows) <= 1) {
              $errors[] = "File {$originalName}: The import file is empty or has no data rows.";
              $skipped++;
              continue;
          }

          $importedFileNames[] = $originalName;

          // Map column indexes from header row
          $header = $rows[0];
          $colMap = $this->buildColumnMap($header);

      for ($index = 1; $index < count($rows); $index++) {
          $row = $rows[$index];
          $lineNo = $index + 1; // 1-based row number in Excel

          // Get values using column map
          $employeeCell = $this->getColumnValue($row, $colMap, 'employee');
          $positionCell = $this->getColumnValue($row, $colMap, 'position');
          $dateCell = $this->getColumnValue($row, $colMap, 'date');
          $firstDutyInCell = $this->getColumnValue($row, $colMap, 'in', 0);

          // Skip completely empty rows
          if ($this->isSchedulingImportRowEmpty($row)) {
              continue;
          }

          // Skip sub-header rows (those with duty labels and no valid date)
          $employeeTrim = trim((string)$employeeCell);
          $dateTrim = trim((string)$dateCell);
          $dutyLabelCheck = trim((string)$firstDutyInCell);
          if ($employeeTrim === '' && $dateTrim === '' && stripos($dutyLabelCheck, 'duty') !== false) {
              continue;
          }

          // Also skip rows that look like sub-header but have partial data
          if ($dateTrim === '' && !empty($dutyLabelCheck) && stripos($dutyLabelCheck, 'duty') !== false) {
              continue;
          }

          // If employee is empty but date exists? Skip as invalid.
          if ($employeeTrim === '') {
              $skippedReasons[] = "Row {$lineNo}: Employee column empty.";
              $errors[] = "Row {$lineNo}: Employee is required.";
              $skipped++;
              continue;
          }

          $employee = $this->findEmployeeForScheduleImport($employeeTrim, $agencyIdFilter);
          if (!$employee) {
              $skippedReasons[] = "Row {$lineNo}: Employee '{$employeeTrim}' not found.";
              $errors[] = "Row {$lineNo}: Employee '{$employeeTrim}' was not found.";
              $skipped++;
              continue;
          }

          $employeeId = (int)($employee['id'] ?? 0);
          $ctx = $this->findEmployeeScheduleContext($employeeId);
          if (!$ctx) {
              $skippedReasons[] = "Row {$lineNo}: Employee context not found for '{$employeeTrim}'.";
              $errors[] = "Row {$lineNo}: Employee schedule context not found for '{$employeeTrim}'.";
              $skipped++;
              continue;
          }

          $agencyId = (int)($ctx['agency_id'] ?? 0);
          $buildingId = (int)($ctx['building_id'] ?? 0);

          if ($agencyIdFilter && $agencyId !== $agencyIdFilter) {
              $skippedReasons[] = "Row {$lineNo}: Employee agency mismatch.";
              $errors[] = "Row {$lineNo}: Employee '{$employeeTrim}' does not belong to the selected agency.";
              $skipped++;
              continue;
          }

          if (!$this->canAccessAgency($u, $agencyId)) {
              $skippedReasons[] = "Row {$lineNo}: Access denied to agency {$agencyId}.";
              $errors[] = "Row {$lineNo}: You do not have access to import schedules for '{$employeeTrim}'.";
              $skipped++;
              continue;
          }

          // Normalize remaining fields
          $agencyCell = $this->getColumnValue($row, $colMap, 'agency');
          $buildingCell = $this->getColumnValue($row, $colMap, 'building');
          $pcFromCell = $this->getColumnValue($row, $colMap, 'pc from');
          $pcToCell = $this->getColumnValue($row, $colMap, 'pc to');
          $firstDutyOutCell = $this->getColumnValue($row, $colMap, 'out', 0);
          $secondDutyInCell = $this->getColumnValue($row, $colMap, 'in', 1);
          $secondDutyOutCell = $this->getColumnValue($row, $colMap, 'out', 1);
          $overtimeInCell = $this->getColumnValue($row, $colMap, 'in', 2);
          $overtimeOutCell = $this->getColumnValue($row, $colMap, 'out', 2);
          $remarksCell = $this->getColumnValue($row, $colMap, 'remarks');

          $pcFrom = $this->normalizeImportDateValue($pcFromCell);
          $pcTo = CutoffPeriod::normalizeCutoffEndDate($pcToCell) ?? $this->normalizeImportDateValue($pcToCell);
          $workDate = $this->normalizeImportDateValue($dateCell);

          if ($workDate === null) {
              $cellValuePreview = is_scalar($dateCell) ? (string)$dateCell : gettype($dateCell);
              $skippedReasons[] = "Row {$lineNo}: Invalid date value '{$cellValuePreview}'.";
              $errors[] = "Row {$lineNo}: Date is required and must be a valid date. (Value: '{$cellValuePreview}')";
              $skipped++;
              continue;
          }

          if (($pcFrom === null) !== ($pcTo === null)) {
              $message = "PC From and PC To must both contain valid dates.";
              $skippedReasons[] = "Row {$lineNo}: {$message}";
              $errors[] = "Row {$lineNo}: {$message}";
              $skipped++;
              continue;
          }

          if ($pcFrom !== null && $pcTo !== null && $pcFrom > $pcTo) {
              $message = "PC To {$pcTo} is before PC From {$pcFrom}. Correct the PC To date before importing.";
              $skippedReasons[] = "Row {$lineNo}: {$message}";
              $errors[] = "Row {$lineNo}: {$message}";
              $skipped++;
              continue;
          }

          if ($pcFrom !== null && $pcTo !== null && ($workDate < $pcFrom || $workDate > $pcTo)) {
              $message = "Duty Date {$workDate} must be within PC From {$pcFrom} and PC To {$pcTo}.";
              $skippedReasons[] = "Row {$lineNo}: {$message}";
              $errors[] = "Row {$lineNo}: {$message}";
              $skipped++;
              continue;
          }

          if ($agencyCell !== '' && strcasecmp(trim((string)($ctx['agency_name'] ?? '')), $agencyCell) !== 0) {
              $skippedReasons[] = "Row {$lineNo}: Agency name mismatch.";
              $errors[] = "Row {$lineNo}: Agency '{$agencyCell}' does not match employee agency '" . (string)($ctx['agency_name'] ?? '') . "'.";
              $skipped++;
              continue;
          }

          $scheduleBuildingId = $buildingId > 0 ? $buildingId : null;
          $scheduleBuildingName = trim((string)($ctx['building_name'] ?? ''));

          if ($buildingCell !== '') {
              $importBuilding = $this->findBuildingForScheduleImport($buildingCell);
              if (!$importBuilding) {
                  $skippedReasons[] = "Row {$lineNo}: Building '{$buildingCell}' not found.";
                  $errors[] = "Row {$lineNo}: Building '{$buildingCell}' was not found.";
                  $skipped++;
                  continue;
              }

              $scheduleBuildingId = (int)($importBuilding['id'] ?? 0);
              $scheduleBuildingName = trim((string)($importBuilding['name'] ?? $buildingCell));

              if ($scheduleBuildingName !== '' && strcasecmp(trim((string)($ctx['building_name'] ?? '')), $scheduleBuildingName) !== 0) {
                  $warnings[] = "Row {$lineNo}: Imported schedule building '{$scheduleBuildingName}' differs from employee home building '" . (string)($ctx['building_name'] ?? '') . "'.";
              }
          }

          $lockFrom = $pcFrom ?? $workDate;
          $lockTo = $pcTo ?? $workDate;
          $lockMessage = $this->agencyScheduleEditLockMessage($u, $agencyId, $lockFrom, $lockTo, ($scheduleBuildingId ?? 0) > 0 ? (int)$scheduleBuildingId : null);
          if ($lockMessage !== null) {
              $skippedReasons[] = "Row {$lineNo}: {$lockMessage}";
              $errors[] = "Row {$lineNo}: {$lockMessage}";
              $skipped++;
              continue;
          }

          $periodFrom = $pcFrom ?? $workDate;
          $periodTo = $pcTo ?? $workDate;
          if ($periodFrom > $periodTo) {
              [$periodFrom, $periodTo] = [$periodTo, $periodFrom];
          }

          $periodBuildingId = ($scheduleBuildingId ?? 0) > 0 ? (int)$scheduleBuildingId : null;
          $periodKey = $agencyId . '|' . (int)($periodBuildingId ?? 0) . '|' . $periodFrom . '|' . $periodTo;
          if (!isset($checkedImportPeriods[$periodKey])) {
              $overlap = $this->findOverlappingSchedulePeriod($agencyId, $periodFrom, $periodTo, $periodBuildingId);
              if ($overlap !== null) {
                  $message = $this->scheduleImportOverlapMessage($periodFrom, $periodTo, $overlap);
                  flash_set('error', "Import failed. Row {$lineNo}: {$message}");
                  $this->redirect('/timekeeping' . ($agencyIdFilter ? '?agency_id=' . urlencode((string)$agencyIdFilter) : ''));
                  return;
              }

              $checkedImportPeriods[$periodKey] = true;
          }

          $overtimeIn = $this->normalizeImportTimeValue($overtimeInCell);
          $overtimeOut = $this->normalizeImportTimeValue($overtimeOutCell);
          $firstDutyIn = $this->normalizeImportTimeValue($firstDutyInCell);
          $firstDutyOut = $this->normalizeImportTimeValue($firstDutyOutCell);
          $secondDutyIn = $this->normalizeImportTimeValue($secondDutyInCell);
          $secondDutyOut = $this->normalizeImportTimeValue($secondDutyOutCell);
          $remarks = trim((string)($remarksCell ?? ''));
          $positionName = trim((string)$positionCell);
          $positionRates = $positionName !== ''
              ? $this->resolveSchedulePositionRates($agencyId, $positionName, $workDate)
              : null;

          if ($positionName !== '' && $positionRates === null) {
              $errors[] = "Row {$lineNo}: Position '{$positionName}' does not have an active rate profile for this agency.";
              $skipped++;
              continue;
          }

          $payload = [
              'agency_id' => $agencyId,
              'building_id' => $scheduleBuildingId > 0 ? $scheduleBuildingId : null,
              'employee_id' => $employeeId,
              'position_id' => $positionRates['position_id'] ?? null,
              'position_name' => $positionRates['position_name'] ?? null,
              'daily_rate' => $positionRates['daily_rate'] ?? null,
              'hourly_rate' => $positionRates['hourly_rate'] ?? null,
              'pc_from' => $pcFrom,
              'pc_to' => $pcTo,
              'work_date' => $workDate,
              'first_duty_in' => $firstDutyIn,
              'first_duty_out' => $firstDutyOut,
              'second_duty_in' => $secondDutyIn,
              'second_duty_out' => $secondDutyOut,
              'overtime_in' => $overtimeIn,
              'overtime_out' => $overtimeOut,
              'remarks' => $remarks,
          ];

          $existing = $this->findExistingScheduleForImport($employeeId, $workDate);

          if ($existing) {
              $isOvertimeOnlyImportRow =
                  $firstDutyIn === null &&
                  $firstDutyOut === null &&
                  $secondDutyIn === null &&
                  $secondDutyOut === null &&
                  $overtimeIn !== null &&
                  $overtimeOut !== null;

              if ($isOvertimeOnlyImportRow) {
                  $payload['position_id'] = $existing['position_id'] ?? null;
                  $payload['position_name'] = $existing['position_name'] ?? ($existing['position'] ?? null);
                  $payload['daily_rate'] = $existing['daily_rate'] ?? null;
                  $payload['hourly_rate'] = $existing['hourly_rate'] ?? null;
                  $payload['first_duty_in'] = $existing['first_duty_in'] ?? null;
                  $payload['first_duty_out'] = $existing['first_duty_out'] ?? null;
                  $payload['second_duty_in'] = $existing['second_duty_in'] ?? null;
                  $payload['second_duty_out'] = $existing['second_duty_out'] ?? null;
                  $payload['pc_from'] = $payload['pc_from'] ?? ($existing['pc_from'] ?? null);
                  $payload['pc_to'] = $payload['pc_to'] ?? ($existing['pc_to'] ?? null);
                  if ($remarks === '') {
                      $payload['remarks'] = $existing['remarks'] ?? null;
                  }
              }
          }

          if (trim((string)($payload['position_name'] ?? '')) === '') {
              $errors[] = "Row {$lineNo}: Position is required and must match an active payroll position.";
              $skipped++;
              continue;
          }

          $limitError = $this->dutyScheduleLimitError($workDate, $payload);
          if ($limitError !== null) {
              $skippedReasons[] = "Row {$lineNo}: {$limitError}";
              $errors[] = "Row {$lineNo}: {$limitError}";
              $skipped++;
              continue;
          }

          if ($existing) {
              EmployeeSchedule::update((int)$existing['id'], $payload);
              $this->rememberExistingScheduleForImport($employeeId, $workDate, $payload + ['id' => (int)$existing['id']]);
              $updated++;
          } else {
              $newScheduleId = EmployeeSchedule::create($payload);
              $this->rememberExistingScheduleForImport($employeeId, $workDate, $payload + ['id' => $newScheduleId]);
              $created++;
          }

          if (($scheduleBuildingId ?? 0) > 0) {
              $importedScheduleBuildingIds[(int)$scheduleBuildingId] = (int)$scheduleBuildingId;
          }

          $hadExistingOvertime = $existing
              && (
                  trim((string)($existing['overtime_in'] ?? '')) !== ''
                  || trim((string)($existing['overtime_out'] ?? '')) !== ''
              );
          $shouldSyncImportedOt = ($overtimeIn !== null && $overtimeOut !== null) || $hadExistingOvertime;
          $otRequestId = 0;
          if ($shouldSyncImportedOt) {
              // Keep imported OT rows in sync with the latest schedule template.
              $otRequestId = OvertimeRequest::syncFromScheduleImport(
                  $employeeId,
                  $agencyId,
                  $workDate,
                  $overtimeIn,
                  $overtimeOut,
                  'Imported from scheduling template'
              );
          }

          if ($overtimeIn !== null && $overtimeOut !== null) {
              if ($otRequestId > 0) {
                  $overtimeApprovalCount++;
                  $importedOtAgencyId = $agencyId;
                  if ($firstImportedOtWorkDate === null || $workDate < $firstImportedOtWorkDate) {
                      $firstImportedOtWorkDate = $workDate;
                  }
                  if ($lastImportedOtWorkDate === null || $workDate > $lastImportedOtWorkDate) {
                      $lastImportedOtWorkDate = $workDate;
                  }
                  $otProcessedDetails[] = "Row {$lineNo} ({$workDate}): OT request #{$otRequestId}";
              } else {
                  $otProcessedDetails[] = "Row {$lineNo} ({$workDate}): OT not created (minutes zero or error)";
              }
          }

          if ($firstWorkDate === null || $workDate < $firstWorkDate) {
              $firstWorkDate = $workDate;
          }
          if ($lastWorkDate === null || $workDate > $lastWorkDate) {
              $lastWorkDate = $workDate;
          }
      }
      }

      if ($agencyIdFilter !== null && $agencyIdFilter > 0 && $firstWorkDate !== null && $lastWorkDate !== null && ($created > 0 || $updated > 0)) {
          $approvedDayOffSwapsApplied = ChangeDayOffRequest::applyApprovedForAgencyRange(
              $agencyIdFilter,
              $firstWorkDate,
              $lastWorkDate
          );
      }

      // Build detailed audit description with skipped reasons for debugging
      $auditFileLabel = empty($importedFileNames) ? '-' : implode(', ', $importedFileNames);
      $auditDesc = "Files: {$auditFileLabel}\nCreated: {$created}\nUpdated: {$updated}\nSkipped: {$skipped}\nImported OT Rows Synced: {$overtimeApprovalCount}\nAgency Filter: " . ($agencyIdFilter ?: 'ALL') . "\nFrom Date: " . ($firstWorkDate ?? '-') . "\nTo Date: " . ($lastWorkDate ?? '-');
      if (!empty($skippedReasons)) {
          $auditDesc .= "\n--- Skipped Rows Detail ---\n" . implode("\n", $skippedReasons);
      }
      if (!empty($warnings)) {
          $auditDesc .= "\n--- Warnings ---\n" . implode("\n", $warnings);
      }
      if (!empty($otProcessedDetails)) {
          $auditDesc .= "\n--- OT Details ---\n" . implode("\n", $otProcessedDetails);
      }

      if ($agencyIdFilter !== null && $agencyIdFilter > 0 && $firstWorkDate !== null && $lastWorkDate !== null && ($created > 0 || $updated > 0)) {
          $resetBuildingIds = array_values($importedScheduleBuildingIds);
          if ($resetBuildingIds === []) {
              $resetApprovalCount = $this->resetOverlappingScheduleApprovalPeriods(
                  $agencyIdFilter,
                  $firstWorkDate,
                  $lastWorkDate,
                  (int)Auth::id()
              );
          } else {
              foreach ($resetBuildingIds as $resetBuildingId) {
                  $resetApprovalCount += $this->resetOverlappingScheduleApprovalPeriods(
                      $agencyIdFilter,
                      $firstWorkDate,
                      $lastWorkDate,
                      (int)Auth::id(),
                      (int)$resetBuildingId
                  );
              }
          }
      }

      $auditDesc .= "\nApproval Periods Reset: {$resetApprovalCount}";
      $auditDesc .= "\nApproved Day-Off Swaps Reapplied: {$approvedDayOffSwapsApplied}";
      $biometricRefresh = $this->refreshBiometricDutyAccessForScheduleChange(
          (int)($agencyIdFilter ?? 0),
          array_values($importedScheduleBuildingIds),
          $firstWorkDate,
          $lastWorkDate,
          (int)Auth::id()
      );
      $auditDesc .= "\n" . $this->biometricDutyRefreshAuditSummary($biometricRefresh);

      AuditLog::log((int)Auth::id(), 'Employee Scheduling Imported', $auditDesc);

      if ($created === 0 && $updated === 0 && !empty($errors)) {
          flash_set('error', 'Import failed. ' . $errors[0]);
          $this->redirect('/timekeeping' . ($agencyIdFilter ? '?agency_id=' . urlencode((string)$agencyIdFilter) : ''));
          return;
      }

      if ($agencyIdFilter !== null && $agencyIdFilter > 0 && $firstWorkDate !== null && $lastWorkDate !== null && ($created > 0 || $updated > 0)) {
          $approvalBuildingIds = array_values($importedScheduleBuildingIds);
          if ($approvalBuildingIds === []) {
              $this->upsertAttendanceApprovalGenerated($agencyIdFilter, $firstWorkDate, $lastWorkDate, (int)Auth::id(), true, null, 'schedule');
          } else {
              foreach ($approvalBuildingIds as $approvalBuildingId) {
                  $this->upsertAttendanceApprovalGenerated(
                      $agencyIdFilter,
                      $firstWorkDate,
                      $lastWorkDate,
                      (int)Auth::id(),
                      true,
                      (int)$approvalBuildingId,
                      'schedule'
                  );
              }
          }
      }

      if ($overtimeApprovalCount > 0 && $importedOtAgencyId > 0) {
          $this->notifyScheduleOvertimePendingReview(
              $importedOtAgencyId,
              $overtimeApprovalCount,
              $firstImportedOtWorkDate,
              $lastImportedOtWorkDate
          );
      }

      $message = "Import completed. Created {$created}, updated {$updated}, skipped {$skipped}, imported OT rows synced {$overtimeApprovalCount}.";
      if ($agencyIdFilter !== null && $agencyIdFilter > 0 && $firstWorkDate !== null && $lastWorkDate !== null && ($created > 0 || $updated > 0)) {
          $message .= " Approval draft refreshed for {$firstWorkDate} to {$lastWorkDate}. Use the Approval Workflow section below to submit, approve, or reject this period.";
          if ($resetApprovalCount > 0) {
              $message .= " Overlapping schedule approval periods reset to draft: {$resetApprovalCount}.";
          }
          if ($approvedDayOffSwapsApplied > 0) {
              $message .= " Approved day-off swaps reapplied: {$approvedDayOffSwapsApplied}.";
          }
          $message .= $this->biometricDutyRefreshFlashMessage($biometricRefresh);
      }
      if (!empty($warnings)) {
          $message .= " Warnings: " . count($warnings);
      }
      if (!empty($errors)) {
          $message .= ' First skipped row: ' . $errors[0];
      }

      flash_set('success', $message);
      $this->redirect('/timekeeping');
  }

  private function normalizeScheduleImportUploads($fileInput): array {
      if (!is_array($fileInput)) {
          return [];
      }

      $names = $fileInput['name'] ?? null;
      $tmpNames = $fileInput['tmp_name'] ?? null;
      $errors = $fileInput['error'] ?? null;
      $sizes = $fileInput['size'] ?? null;

      if (is_array($names)) {
          $uploads = [];
          foreach ($names as $index => $name) {
              $error = (int)($errors[$index] ?? UPLOAD_ERR_NO_FILE);
              if ($error === UPLOAD_ERR_NO_FILE) {
                  continue;
              }

              $uploads[] = [
                  'name' => (string)$name,
                  'tmp_name' => (string)($tmpNames[$index] ?? ''),
                  'error' => $error,
                  'size' => (int)($sizes[$index] ?? 0),
              ];
          }

          return array_values(array_filter($uploads, static function (array $upload): bool {
              return (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
                  && (string)($upload['tmp_name'] ?? '') !== '';
          }));
      }

      if ((int)($fileInput['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
          return [];
      }

      return [(array)$fileInput];
  }

  private function notifyScheduleOvertimePendingReview(int $agencyId, int $requestCount, ?string $from, ?string $to): void {
      if ($agencyId <= 0 || $requestCount <= 0) {
          return;
      }

      $dateLabel = 'the imported schedule period';
      if ($from !== null && $from !== '' && $to !== null && $to !== '') {
          $dateLabel = $from === $to ? $from : ($from . ' to ' . $to);
      } elseif ($from !== null && $from !== '') {
          $dateLabel = $from;
      } elseif ($to !== null && $to !== '') {
          $dateLabel = $to;
      }

      $countLabel = $requestCount === 1
          ? '1 schedule-based overtime request'
          : $requestCount . ' schedule-based overtime requests';
      $verb = $requestCount === 1 ? 'is' : 'are';

      $linkUrl = '/attendance/overtime?status=pending_bu_head&agency_id=' . urlencode((string)$agencyId);
      if ($from !== null && $from !== '') {
          $linkUrl .= '&from=' . urlencode($from);
      }
      if ($to !== null && $to !== '') {
          $linkUrl .= '&to=' . urlencode($to);
      }

      $this->pushWorkflowNotification(
          $this->notificationRecipients($agencyId, ['agency', 'bu_head'], ['admin'], [(int)Auth::id()]),
          'overtime_schedule_routed',
          'Scheduled Overtime Waiting for Review',
          $countLabel . ' for ' . $dateLabel . ' ' . $verb . ' waiting for BU Head review.',
          $linkUrl
      );
  }

  /**
   * Build a mapping of column names to indexes based on header row.
   */
  private function schedulePositionProfilesForAgency(?int $agencyId): array {
    $agencyId = (int)($agencyId ?? 0);
    if ($agencyId <= 0) {
      return [];
    }

    DB::pdo()->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS shift_type VARCHAR(10) NOT NULL DEFAULT 'day' AFTER position_name
    ");

    DB::pdo()->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS regular_hours_per_day DECIMAL(5,2) NOT NULL DEFAULT 8.00 AFTER monthly_no_of_days
    ");

    $st = DB::pdo()->prepare("
      SELECT
        id,
        position_name,
        shift_type,
        monthly_salary,
        regular_hours_per_day,
        daily_rate,
        hourly_rate
      FROM payroll_positions
      WHERE is_active = 1
        AND (agency_id = ? OR agency_id IS NULL)
      ORDER BY CASE WHEN agency_id = ? THEN 0 ELSE 1 END, position_name ASC, id DESC
    ");
    $st->execute([$agencyId, $agencyId]);

    $seen = [];
    $profiles = [];
    foreach ($st->fetchAll() as $row) {
      $key = strtolower(trim((string)($row['position_name'] ?? '')));
      if ($key === '' || isset($seen[$key])) {
        continue;
      }
      $seen[$key] = true;
      $profiles[] = $row;
    }

    return $profiles;
  }

  private function resolveSchedulePositionRates(
    int $agencyId,
    string $positionName,
    ?string $effectiveDate = null
  ): ?array {
    $agencyId = (int)$agencyId;
    $positionName = trim($positionName);
    if ($agencyId <= 0 || $positionName === '') {
      return null;
    }

    $rates = PayrollCalculator::getRatesForPosition($positionName, $agencyId, $effectiveDate);
    if (!$rates || (int)($rates['position_id'] ?? 0) <= 0) {
      return null;
    }

    return [
      'position_id' => (int)$rates['position_id'],
      'position_name' => (string)$rates['position_name'],
      'daily_rate' => max(0.0, (float)($rates['daily_rate'] ?? 0)),
      'hourly_rate' => max(0.0, (float)($rates['hourly_rate'] ?? 0)),
    ];
  }

  private function buildColumnMap(array $headerRow): array {
    $map = [
      'employee' => null,
      'position' => null,
      'agency' => null,
      'building' => null,
      'pc from' => null,
      'pc to' => null,
      'date' => null,
      'remarks' => null,
      'in' => [],   // multiple 'In' columns
      'out' => [],  // multiple 'Out' columns
    ];

    foreach ($headerRow as $idx => $colName) {
      $colName = trim((string)$colName);
      $lower = strtolower($colName);

      if (
        str_contains($lower, 'employee id')
        || str_contains($lower, 'employee no')
        || str_contains($lower, 'employee number')
      ) {
        $map['employee'] = $idx;
      } elseif (str_contains($lower, 'employee') && $map['employee'] === null) {
        $map['employee'] = $idx;
      } elseif (str_contains($lower, 'position') || str_contains($lower, 'designation')) {
        $map['position'] = $idx;
      } elseif (str_contains($lower, 'agency')) {
        $map['agency'] = $idx;
      } elseif (str_contains($lower, 'building')) {
        $map['building'] = $idx;
      } elseif (str_contains($lower, 'pc from') || $lower === 'pc from') {
        $map['pc from'] = $idx;
      } elseif (str_contains($lower, 'pc to') || $lower === 'pc to') {
        $map['pc to'] = $idx;
      } elseif ($lower === 'date' || str_contains($lower, 'date')) {
        $map['date'] = $idx;
      } elseif (str_contains($lower, 'posting') || str_contains($lower, 'remark') || str_contains($lower, 'note')) {
        $map['remarks'] = $idx;
      } elseif ($lower === 'in' || str_starts_with($lower, 'in')) {
        $map['in'][] = $idx;
      } elseif ($lower === 'out' || str_starts_with($lower, 'out')) {
        $map['out'][] = $idx;
      }
    }

    // Fallback to fixed positions if mapping fails
    if ($map['employee'] === null) $map['employee'] = 0;
    if ($map['position'] === null) $map['position'] = 2;
    if ($map['agency'] === null) $map['agency'] = 3;
    if ($map['building'] === null) $map['building'] = 4;
    if ($map['pc from'] === null) $map['pc from'] = 5;
    if ($map['pc to'] === null) $map['pc to'] = 6;
    if ($map['date'] === null) $map['date'] = 7;
    if ($map['remarks'] === null) $map['remarks'] = 14;
    if (empty($map['in'])) $map['in'] = [8, 10, 12];
    if (empty($map['out'])) $map['out'] = [9, 11, 13];

    // Sort to ensure correct order
    sort($map['in']);
    sort($map['out']);

    return $map;
  }

  private function getColumnValue(array $row, array $map, string $key, ?int $occurrence = null) {
    if ($occurrence !== null) {
      $idx = $map[$key][$occurrence] ?? null;
    } else {
      $idx = $map[$key] ?? null;
    }
    if ($idx === null) return null;
    return $row[$idx] ?? null;
  }

  /**
   * Update existing daily schedule row
   */
  public function updateScheduling(): void {
    Auth::requireRole('agency');

    $u = Auth::user();
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid schedule.');
      $this->redirect('/timekeeping');
      return;
    }

    $row = EmployeeSchedule::find($id);
    if (!$row) {
      flash_set('error', 'Schedule not found.');
      $this->redirect('/timekeeping');
      return;
    }

    $oldAgencyId = (int)($row['agency_id'] ?? 0);
    $oldBuildingId = (int)($row['building_id'] ?? 0);
    $oldEmployeeId = (int)($row['employee_id'] ?? 0);
    $oldWorkDate = trim((string)($row['work_date'] ?? ''));
    $oldOvertimeIn = $this->normalizeImportTimeValue($row['overtime_in'] ?? null);
    $oldOvertimeOut = $this->normalizeImportTimeValue($row['overtime_out'] ?? null);
    $oldImportedOt = OvertimeRequest::findImportedScheduleRequest($oldEmployeeId, $oldAgencyId, $oldWorkDate);
    $agencyId = (int)($row['agency_id'] ?? 0);
    if (!$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $employeeId = (int)($_POST['employee_id'] ?? ($row['employee_id'] ?? 0));
    $workDate = trim((string)($_POST['work_date'] ?? ($row['work_date'] ?? '')));

    if ($employeeId <= 0 || $workDate === '') {
      flash_set('error', 'Employee and date are required.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$agencyId));
      return;
    }

    $ctx = $this->findEmployeeScheduleContext($employeeId);
    if (!$ctx) {
      flash_set('error', 'Employee schedule context not found.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$agencyId));
      return;
    }

    $newAgencyId = (int)($ctx['agency_id'] ?? 0);
    $buildingId = (int)($row['building_id'] ?? 0);
    if ($buildingId <= 0) {
      $buildingId = (int)($ctx['building_id'] ?? 0);
    }

    if (!$this->canAccessAgency($u, $newAgencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $pcFrom = trim((string)($_POST['pc_from'] ?? ($row['pc_from'] ?? '')));
    $pcTo = trim((string)($_POST['pc_to'] ?? ($row['pc_to'] ?? '')));

    $pcFromNorm = $pcFrom !== '' ? (CutoffPeriod::normalizeDate($pcFrom) ?? $this->normalizeImportDateValue($pcFrom)) : null;
    $pcToNorm = $pcTo !== '' ? (CutoffPeriod::normalizeCutoffEndDate($pcTo) ?? $this->normalizeImportDateValue($pcTo)) : null;
    $workDateNorm = CutoffPeriod::normalizeDate($workDate) ?? $this->normalizeImportDateValue($workDate);

    if ($workDateNorm === null) {
      flash_set('error', 'Date is invalid.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$newAgencyId));
      return;
    }

    if (($pcFrom !== '' && $pcFromNorm === null) || ($pcTo !== '' && $pcToNorm === null)) {
      flash_set('error', 'PC From and PC To must be valid calendar dates.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$newAgencyId));
      return;
    }

    if ($pcFromNorm !== null && $pcToNorm !== null && ($workDateNorm < $pcFromNorm || $workDateNorm > $pcToNorm)) {
      flash_set('error', 'Date must be within PC From and PC To.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$newAgencyId));
      return;
    }

    $oldPcFrom = trim((string)($row['pc_from'] ?? ''));
    $oldPcTo = trim((string)($row['pc_to'] ?? ''));
    $oldLockFrom = $oldPcFrom !== '' ? $oldPcFrom : $oldWorkDate;
    $oldLockTo = $oldPcTo !== '' ? $oldPcTo : $oldWorkDate;
    $oldLockMessage = $this->agencyScheduleEditLockMessage($u, $oldAgencyId, $oldLockFrom, $oldLockTo, $oldBuildingId > 0 ? $oldBuildingId : null);
    if ($oldLockMessage !== null) {
      flash_set('error', $oldLockMessage);
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$oldAgencyId).'&from='.urlencode($oldWorkDate).'&to='.urlencode($oldWorkDate));
      return;
    }

    $newLockFrom = $pcFromNorm ?? $workDateNorm;
    $newLockTo = $pcToNorm ?? $workDateNorm;
    $newLockMessage = $this->agencyScheduleEditLockMessage($u, $newAgencyId, $newLockFrom, $newLockTo, $buildingId > 0 ? $buildingId : null);
    if ($newLockMessage !== null) {
      flash_set('error', $newLockMessage);
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$newAgencyId).'&from='.urlencode($workDateNorm).'&to='.urlencode($workDateNorm));
      return;
    }

    $existing = EmployeeSchedule::findByEmployeeDate($employeeId, $workDateNorm);
    if ($existing && (int)($existing['id'] ?? 0) !== $id) {
      flash_set('error', 'Another schedule already exists for this employee on the selected date.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$newAgencyId).'&from='.urlencode($workDateNorm).'&to='.urlencode($workDateNorm));
      return;
    }

    $positionName = trim((string)($_POST['position_name'] ?? ($row['position_name'] ?? $row['position'] ?? '')));
    $positionRates = $this->resolveSchedulePositionRates($newAgencyId, $positionName, $workDateNorm);
    if ($positionRates === null) {
      flash_set('error', 'Select an active schedule position with configured rates.');
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$newAgencyId));
      return;
    }

    $firstDutyIn = $this->normalizeImportTimeValue($_POST['first_duty_in'] ?? ($row['first_duty_in'] ?? null));
    $firstDutyOut = $this->normalizeImportTimeValue($_POST['first_duty_out'] ?? ($row['first_duty_out'] ?? null));
    $secondDutyIn = $this->normalizeImportTimeValue($_POST['second_duty_in'] ?? ($row['second_duty_in'] ?? null));
    $secondDutyOut = $this->normalizeImportTimeValue($_POST['second_duty_out'] ?? ($row['second_duty_out'] ?? null));
    $overtimeIn = $this->normalizeImportTimeValue($_POST['overtime_in'] ?? ($row['overtime_in'] ?? null));
    $overtimeOut = $this->normalizeImportTimeValue($_POST['overtime_out'] ?? ($row['overtime_out'] ?? null));
    $remarks = trim((string)($_POST['remarks'] ?? ($row['remarks'] ?? '')));

    $payload = [
      'agency_id' => $newAgencyId,
      'building_id' => $buildingId > 0 ? $buildingId : null,
      'employee_id' => $employeeId,
      'position_id' => $positionRates['position_id'],
      'position_name' => $positionRates['position_name'],
      'daily_rate' => $positionRates['daily_rate'],
      'hourly_rate' => $positionRates['hourly_rate'],
      'pc_from' => $pcFromNorm,
      'pc_to' => $pcToNorm,
      'work_date' => $workDateNorm,
      'first_duty_in' => $firstDutyIn,
      'first_duty_out' => $firstDutyOut,
      'second_duty_in' => $secondDutyIn,
      'second_duty_out' => $secondDutyOut,
      'overtime_in' => $overtimeIn,
      'overtime_out' => $overtimeOut,
      'remarks' => $remarks,
    ];

    $limitError = $this->dutyScheduleLimitError($workDateNorm, $payload);
    if ($limitError !== null) {
      flash_set('error', $limitError);
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$newAgencyId).'&from='.urlencode($workDateNorm).'&to='.urlencode($workDateNorm));
      return;
    }

    EmployeeSchedule::update($id, $payload);

    $scheduleScopeChanged = $oldEmployeeId !== $employeeId
      || $oldAgencyId !== $newAgencyId
      || $oldWorkDate !== $workDateNorm;

    if ($scheduleScopeChanged && $oldImportedOt) {
      OvertimeRequest::syncFromScheduleImport(
        $oldEmployeeId,
        $oldAgencyId,
        $oldWorkDate,
        null,
        null,
        'Imported from scheduling template'
      );
    }

    $otRequestId = OvertimeRequest::syncFromScheduleImport(
      $employeeId,
      $newAgencyId,
      $workDateNorm,
      $overtimeIn,
      $overtimeOut,
      'Imported from scheduling template'
    );

    $shouldNotifyScheduleOt = $otRequestId > 0
      && $overtimeIn !== null
      && $overtimeOut !== null
      && (
        $oldImportedOt === null
        || $scheduleScopeChanged
        || $oldOvertimeIn !== $overtimeIn
        || $oldOvertimeOut !== $overtimeOut
        || (string)($oldImportedOt['status'] ?? '') !== 'pending_bu_head'
      );
    if ($shouldNotifyScheduleOt) {
      $this->notifyScheduleOvertimePendingReview($newAgencyId, 1, $workDateNorm, $workDateNorm);
    }

    $removedScheduleOt = $oldImportedOt !== null
      && $otRequestId <= 0
      && ($overtimeIn === null || $overtimeOut === null);

    $resetApprovalCount = $this->resetOverlappingScheduleApprovalPeriods(
      $oldAgencyId,
      $oldWorkDate,
      $oldWorkDate,
      (int)Auth::id(),
      $oldBuildingId > 0 ? $oldBuildingId : null
    );
    if ($newAgencyId !== $oldAgencyId || $workDateNorm !== $oldWorkDate || $buildingId !== $oldBuildingId) {
      $resetApprovalCount += $this->resetOverlappingScheduleApprovalPeriods(
        $newAgencyId,
        $workDateNorm,
        $workDateNorm,
        (int)Auth::id(),
        $buildingId > 0 ? $buildingId : null
      );
    }
    $oldBiometricRefresh = $this->refreshBiometricDutyAccessForScheduleChange(
      $oldAgencyId,
      [$oldBuildingId],
      $oldWorkDate,
      $oldWorkDate,
      (int)Auth::id()
    );
    $newBiometricRefresh = ($newAgencyId !== $oldAgencyId || $workDateNorm !== $oldWorkDate || $buildingId !== $oldBuildingId)
      ? $this->refreshBiometricDutyAccessForScheduleChange(
        $newAgencyId,
        [$buildingId],
        $workDateNorm,
        $workDateNorm,
        (int)Auth::id()
      )
      : $this->emptyBiometricDutyRefreshSummary();
    $biometricRefresh = $this->mergeBiometricDutyRefreshSummaries($oldBiometricRefresh, $newBiometricRefresh);

    AuditLog::log(
      (int)Auth::id(),
      'Employee Scheduling Updated',
      "Schedule ID: {$id}\nAgency ID: {$newAgencyId}\nBuilding ID: {$buildingId}\nEmployee ID: {$employeeId}\nWork Date: {$workDateNorm}\nPC From: " . ($pcFromNorm ?? '') . "\nPC To: " . ($pcToNorm ?? '') . "\nRemarks: " . ($remarks !== '' ? $remarks : '-') . "\nSchedule OT Request ID: " . ($otRequestId > 0 ? $otRequestId : 0) . "\nApproval Periods Reset: {$resetApprovalCount}\n" . $this->biometricDutyRefreshAuditSummary($biometricRefresh)
    );

    $message = 'Schedule updated successfully.';
    if ($shouldNotifyScheduleOt) {
      $message .= ' Schedule OT was routed to BU Head review.';
    } elseif ($removedScheduleOt) {
      $message .= ' Linked schedule OT request was removed from the review queue.';
    }
    if ($resetApprovalCount > 0) {
      $message .= ' Overlapping schedule approval periods were returned to draft.';
    }
    $message .= $this->biometricDutyRefreshFlashMessage($biometricRefresh);
    flash_set('success', $message);
    $this->redirect('/timekeeping');
  }

  public function updateSchedulePcPeriod(): void {
    Auth::requireRole('agency');

    $u = Auth::user();
    $ids = $_POST['schedule_ids'] ?? [];
    if (!is_array($ids)) {
      $ids = [$ids];
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
    if ($ids === []) {
      flash_set('error', 'No schedule rows were selected for PC period update.');
      $this->redirect('/timekeeping');
      return;
    }

    $pcFromRaw = trim((string)($_POST['pc_from'] ?? ''));
    $pcToRaw = trim((string)($_POST['pc_to'] ?? ''));
    $pcFrom = $pcFromRaw !== '' ? (CutoffPeriod::normalizeDate($pcFromRaw) ?? $this->normalizeImportDateValue($pcFromRaw)) : null;
    $pcTo = $pcToRaw !== '' ? (CutoffPeriod::normalizeCutoffEndDate($pcToRaw) ?? $this->normalizeImportDateValue($pcToRaw)) : null;

    if ($pcFrom === null || $pcTo === null) {
      flash_set('error', 'PC From and PC To are required and must be valid dates.');
      $this->redirect('/timekeeping');
      return;
    }

    if ($pcTo < $pcFrom) {
      flash_set('error', 'PC To cannot be earlier than PC From.');
      $this->redirect('/timekeeping');
      return;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = DB::pdo()->prepare("
      SELECT es.*, a.category AS agency_category
      FROM employee_schedules es
      JOIN agencies a ON a.id = es.agency_id
      WHERE es.id IN ({$placeholders})
      ORDER BY es.work_date ASC, es.id ASC
    ");
    $st->execute($ids);
    $rows = $st->fetchAll();

    if (count($rows) !== count($ids)) {
      flash_set('error', 'Some selected schedule rows were not found. Please refresh and try again.');
      $this->redirect('/timekeeping');
      return;
    }

    $agencyIds = [];
    $buildingIds = [];
    $firstDate = null;
    $lastDate = null;
    foreach ($rows as $row) {
      $rowAgencyId = (int)($row['agency_id'] ?? 0);
      $rowBuildingId = (int)($row['building_id'] ?? 0);
      $workDate = trim((string)($row['work_date'] ?? ''));

      if (!$this->canAccessAgency($u, $rowAgencyId)) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
      }

      if ($workDate === '' || $workDate < $pcFrom || $workDate > $pcTo) {
        flash_set('error', "Cannot update PC period. Schedule date {$workDate} must be inside {$pcFrom} to {$pcTo}.");
        $this->redirect('/timekeeping?agency_id=' . urlencode((string)$rowAgencyId));
        return;
      }

      $oldPcFrom = trim((string)($row['pc_from'] ?? ''));
      $oldPcTo = trim((string)($row['pc_to'] ?? ''));
      $oldScopeFrom = $oldPcFrom !== '' ? $oldPcFrom : $workDate;
      $oldScopeTo = $oldPcTo !== '' ? $oldPcTo : $workDate;
      $approval = $this->findAttendanceApproval($rowAgencyId, $oldScopeFrom, $oldScopeTo, $rowBuildingId > 0 ? $rowBuildingId : null, 'schedule');
      if ($this->scheduleWorkflowStage($approval, ['category' => (string)($row['agency_category'] ?? '')]) !== 'draft') {
        flash_set('error', 'Only draft schedule periods can be edited in bulk.');
        $this->redirect('/timekeeping?agency_id=' . urlencode((string)$rowAgencyId));
        return;
      }

      $newLockMessage = $this->agencyScheduleEditLockMessage($u, $rowAgencyId, $pcFrom, $pcTo, $rowBuildingId > 0 ? $rowBuildingId : null);
      if ($newLockMessage !== null) {
        flash_set('error', $newLockMessage);
        $this->redirect('/timekeeping?agency_id=' . urlencode((string)$rowAgencyId));
        return;
      }

      $agencyIds[$rowAgencyId] = $rowAgencyId;
      if ($rowBuildingId > 0) {
        $buildingIds[$rowBuildingId] = $rowBuildingId;
      }
      if ($firstDate === null || $workDate < $firstDate) {
        $firstDate = $workDate;
      }
      if ($lastDate === null || $workDate > $lastDate) {
        $lastDate = $workDate;
      }
    }

    $params = array_merge([$pcFrom, $pcTo], $ids);
    $update = DB::pdo()->prepare("
      UPDATE employee_schedules
      SET pc_from = ?, pc_to = ?, updated_at = NOW()
      WHERE id IN ({$placeholders})
    ");
    $update->execute($params);

    AuditLog::log(
      (int)Auth::id(),
      'Schedule PC Period Updated',
      "Rows: " . count($ids) . "\nAgency IDs: " . implode(', ', array_keys($agencyIds)) . "\nBuilding IDs: " . ($buildingIds ? implode(', ', array_keys($buildingIds)) : '-') . "\nPC From: {$pcFrom}\nPC To: {$pcTo}"
    );

    $message = 'PC period updated for ' . count($ids) . ' schedule row(s).';
    if (count($agencyIds) > 1) {
      $message .= ' Multiple agencies were included.';
    }
    flash_set('success', $message);
    $this->redirect('/timekeeping');
  }

  /**
   * Remove schedule row
   */
  public function deleteScheduling(): void {
    Auth::requireRole('agency');

    $u = Auth::user();
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
      flash_set('error', 'Invalid schedule.');
      $this->redirect('/timekeeping');
      return;
    }

    $row = EmployeeSchedule::find($id);
    if (!$row) {
      flash_set('error', 'Schedule not found.');
      $this->redirect('/timekeeping');
      return;
    }

    $agencyId = (int)($row['agency_id'] ?? 0);
    $employeeId = (int)($row['employee_id'] ?? 0);
    $workDate = (string)($row['work_date'] ?? date('Y-m-d'));
    $linkedImportedOt = OvertimeRequest::findImportedScheduleRequest($employeeId, $agencyId, $workDate);

    if (!$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $pcFrom = trim((string)($row['pc_from'] ?? ''));
    $pcTo = trim((string)($row['pc_to'] ?? ''));
    $lockFrom = $pcFrom !== '' ? $pcFrom : $workDate;
    $lockTo = $pcTo !== '' ? $pcTo : $workDate;
    $lockMessage = $this->agencyScheduleEditLockMessage($u, $agencyId, $lockFrom, $lockTo, (int)($row['building_id'] ?? 0) > 0 ? (int)($row['building_id'] ?? 0) : null);
    if ($lockMessage !== null) {
      flash_set('error', $lockMessage);
      $this->redirect('/timekeeping?agency_id='.urlencode((string)$agencyId).'&from='.urlencode($workDate).'&to='.urlencode($workDate));
      return;
    }

    if ($linkedImportedOt) {
      OvertimeRequest::syncFromScheduleImport(
        $employeeId,
        $agencyId,
        $workDate,
        null,
        null,
        'Imported from scheduling template'
      );
    }

    EmployeeSchedule::delete($id);

    $resetApprovalCount = $this->resetOverlappingScheduleApprovalPeriods(
      $agencyId,
      $workDate,
      $workDate,
      (int)Auth::id(),
      (int)($row['building_id'] ?? 0) > 0 ? (int)($row['building_id'] ?? 0) : null
    );
    $biometricRefresh = $this->refreshBiometricDutyAccessForScheduleChange(
      $agencyId,
      [(int)($row['building_id'] ?? 0)],
      $workDate,
      $workDate,
      (int)Auth::id()
    );

    AuditLog::log(
      (int)Auth::id(),
      'Employee Scheduling Removed',
      "Schedule ID: {$id}\nAgency ID: {$agencyId}\nEmployee ID: {$employeeId}\nWork Date: {$workDate}\nLinked Schedule OT Removed: " . ($linkedImportedOt ? 'yes' : 'no') . "\nApproval Periods Reset: {$resetApprovalCount}\n" . $this->biometricDutyRefreshAuditSummary($biometricRefresh)
    );

    $message = 'Schedule removed successfully.';
    if ($linkedImportedOt) {
      $message .= ' Linked schedule OT request was removed from the review queue.';
    }
    if ($resetApprovalCount > 0) {
      $message .= ' Overlapping schedule approval periods were returned to draft.';
    }
    $message .= $this->biometricDutyRefreshFlashMessage($biometricRefresh);
    flash_set('success', $message);
    $this->redirect('/timekeeping');
  }

  public function sync(): void {
    Auth::requireRole('admin', 'operation', 'bu_head', 'security_head', 'agency');

    $deviceId = (int)($_POST['biometric_device_id'] ?? 0);
    $ip = trim((string)($_POST['device_ip'] ?? ''));
    $port = (int)($_POST['device_port'] ?? 4370);

    $currentCutoffRange = CutoffPeriod::currentRange();
    $from = CutoffPeriod::normalizeDate($_POST['from'] ?? '') ?? $currentCutoffRange['from'];
    $to = CutoffPeriod::normalizeCutoffEndDate($_POST['to'] ?? '') ?? $currentCutoffRange['to'];
    $agencyId = (int)($_POST['agency_id'] ?? 0);

    $redirect = '/attendance?from='.urlencode($from).'&to='.urlencode($to);
    if ($agencyId > 0) {
      $redirect .= '&agency_id='.urlencode((string)$agencyId);
    }

    $u = Auth::user();
    $device = null;
    if ($deviceId > 0) {
      $device = BiometricsDevice::find($deviceId);
      if (!$device || !$this->canAccessBiometricsDevice($u, $device)) {
        flash_set('error', 'Selected biometrics device is not available.');
        $this->redirect($redirect);
        return;
      }

      $ip = trim((string)($device['ip_address'] ?? ''));
      $port = (int)($device['port'] ?? 4370);
    }

    if ($ip === '') {
      flash_set('error','Please select a biometrics device or enter the device IP address.');
      $this->redirect($redirect);
      return;
    }

    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
      flash_set('error','Invalid device IP address.');
      $this->redirect($redirect);
      return;
    }

    if ($port <= 0 || $port > 65535) {
      flash_set('error','Invalid device port.');
      $this->redirect($redirect);
      return;
    }

    if ($deviceId <= 0) {
      $device = BiometricsDevice::findByNetworkAddress($ip, $port);
      if ($device) {
        if (!$this->canAccessBiometricsDevice($u, $device)) {
          flash_set('error', 'Selected biometrics device is not available.');
          $this->redirect($redirect);
          return;
        }

        $deviceId = (int)($device['id'] ?? 0);
      } elseif (($u['role'] ?? '') !== 'admin') {
        flash_set('error', 'Please use a saved biometrics device for syncing.');
        $this->redirect($redirect);
        return;
      }
    }

    $accessBlocks = is_array($device)
      ? $this->applyWrongBuildingDeviceAccessBlocksForDevice($device, (int)Auth::id(), true)
      : [
        'blocked' => 0,
        'restored' => 0,
        'failed' => 0,
      ];
    $nameWarnings = is_array($device)
      ? $this->applyWrongBuildingDeviceNameWarningsForDevice($device, (int)Auth::id())
      : [
        'overridden' => 0,
        'restored' => 0,
        'failed' => 0,
      ];

    try {
      $result = $this->importAttendanceDeviceLogs(
        $deviceId,
        $ip,
        $port,
        (int)Auth::id(),
        'Attendance Sync',
        true
      );
    } catch (\Throwable $e) {
      $debug = filter_var($_ENV['APP_DEBUG'] ?? '0', FILTER_VALIDATE_BOOLEAN);
      $friendly = 'Unable to connect to the ZKTeco device. Please check the IP address, port, power, and network connection.';

      if ($debug) {
        $detail = $e->getMessage();
        if ($detail === '') {
          $detail = get_class($e);
        }
        $friendly .= ' Debug: ' . $detail;
      }

      flash_set('error', $friendly);
      $this->redirect($redirect);
      return;
    }

    $affectedRows = is_array($result['affected_rows'] ?? null) ? $result['affected_rows'] : [];
    $timesheetSync = $this->generateRealtimeTimesheetsForAffectedRows($affectedRows, (int)Auth::id());
    $lcdAlert = is_array($device) ? $this->showWrongBuildingLcdAlertForDevice($device, $affectedRows, (int)Auth::id()) : [
      'shown' => 0,
      'failed' => 0,
    ];

    $message = (string)$result['message'];
    if ((int)($timesheetSync['generated'] ?? 0) > 0) {
      $message .= ' Realtime timesheets refreshed: ' . (int)$timesheetSync['generated'] . '.';
    }
    if ((int)($lcdAlert['shown'] ?? 0) > 0) {
      $message .= ' Wrong-building warning sent to the K40 screen.';
    }
    if ((int)($accessBlocks['blocked'] ?? 0) > 0) {
      $message .= ' K40 wrong-building/no-duty access blocked: ' . (int)$accessBlocks['blocked'] . '.';
    }
    if ((int)($accessBlocks['restored'] ?? 0) > 0) {
      $message .= ' K40 access restored: ' . (int)$accessBlocks['restored'] . '.';
    }
    if ((int)($nameWarnings['overridden'] ?? 0) > 0) {
      $message .= ' Device warning names applied: ' . (int)$nameWarnings['overridden'] . '.';
    }
    if ((int)($nameWarnings['restored'] ?? 0) > 0) {
      $message .= ' Device names restored: ' . (int)$nameWarnings['restored'] . '.';
    }

    flash_set('success', $message);
    $this->redirect($redirect);
  }

  private function importAttendanceDeviceLogs(
    int $deviceId,
    string $ip,
    int $port,
    int $userId,
    string $auditAction,
    bool $auditNoChange,
    bool $auditFailures = true
  ): array {
    try {
      $timeout = str_contains($auditAction, 'Realtime')
        ? max(20, min(60, (int)($_ENV['ATTENDANCE_REALTIME_DEVICE_TIMEOUT'] ?? 20)))
        : null;
      $syncData = ZKService::fetchSyncData($ip, $port, $timeout);
    } catch (\Throwable $e) {
      $detail = $e->getMessage();
      if ($detail === '') {
        $detail = get_class($e);
      }

      if ($auditFailures) {
        AuditLog::log(
          $userId,
          $auditAction . ' Failed',
          "Device: {$ip}:{$port}\nError: {$detail}"
        );
      }

      throw $e;
    }

    $logs = $syncData['logs'] ?? [];
    $deviceTime = $syncData['device_time'] ?? null;
    $clockDriftMinutes = $syncData['clock_drift_minutes'] ?? null;
    $latestLogTime = $syncData['latest_log_time'] ?? null;

    if (!is_array($logs)) {
      $logs = [];
    }

    $rows = [];
    $uidMigrations = $deviceId > 0 ? BiometricUidMigration::forDevice($deviceId) : [];
    $unmapped = 0;
    foreach ($logs as $l) {
      if (!isset($l['uid'], $l['time'])) {
        continue;
      }

      $rawUid = trim((string)$l['uid']);
      $effectiveUid = BiometricUidMigration::translate($uidMigrations, $rawUid, (string)$l['time']);
      if ($effectiveUid !== '') {
        $l['uid'] = $effectiveUid;
      }

      $employeeId = EmployeeBiometric::resolveEmployeeIdForDevice($deviceId > 0 ? $deviceId : null, (string)$l['uid']);
      if ($employeeId === null && !empty($l['user_id'])) {
        $employeeId = EmployeeBiometric::resolveEmployeeIdForDevice($deviceId > 0 ? $deviceId : null, (string)$l['user_id']);
      }
      if ($employeeId === null) {
        $unmapped++;
      }

      $rows[] = [
        'biometrics_uid' => $l['uid'],
        'record_uid' => $l['record_uid'] ?? $l['uid'],
        'user_id' => $l['user_id'] ?? null,
        'log_time' => $l['time'],
        'device_ip' => $ip,
        'device_id' => $deviceId > 0 ? $deviceId : null,
        'employee_id' => $employeeId,
      ];
    }

    $fetched = count($rows);
    // Store raw device punches first. Schedule and building validation happens during
    // timesheet generation so Recent Logs can still show fresh imports immediately.
    $noScheduleRejected = 0;
    $wrongBuildingRejected = 0;
    $accepted = count($rows);
    $remapResult = $accepted > 0 ? AttendanceLog::remapDeviceRecordUidsDetailed($rows) : ['remapped' => 0, 'affected' => []];
    $insertResult = $accepted > 0 ? AttendanceLog::insertManyDetailed($rows) : ['inserted' => 0, 'affected' => []];
    $remapped = (int)($remapResult['remapped'] ?? 0);
    $inserted = (int)($insertResult['inserted'] ?? 0);
    $affectedRows = $this->mergeAttendanceAffectedRows(
      is_array($remapResult['affected'] ?? null) ? $remapResult['affected'] : [],
      is_array($insertResult['affected'] ?? null) ? $insertResult['affected'] : []
    );
    $duplicates = max(0, $accepted - $inserted);
    $serverTime = date('Y-m-d H:i:s');
    $clockDriftLabel = $clockDriftMinutes === null
      ? 'unknown'
      : ($clockDriftMinutes === 0 ? '0' : (string)$clockDriftMinutes);

    if ($fetched === 0) {
      $message = 'Sync completed. No new logs were found from the device.'
        . ' Device time: ' . ($deviceTime ?? 'unknown')
        . '. Server time: ' . $serverTime
        . '. Clock drift (minutes): ' . $clockDriftLabel
        . '. Latest device log: ' . ($latestLogTime ?? 'none') . '.';
    } else {
      $message = "Sync completed. Fetched {$fetched} logs, inserted {$inserted} new logs, skipped {$duplicates} duplicate/existing logs."
        . " Remapped existing logs: {$remapped}."
        . " Unmapped UIDs: {$unmapped}."
        . " Schedule/building validation refreshes affected timesheets in realtime."
        . ' Device time: ' . ($deviceTime ?? 'unknown')
        . '. Server time: ' . $serverTime
        . '. Clock drift (minutes): ' . $clockDriftLabel
        . '. Latest device log: ' . ($latestLogTime ?? 'none') . '.';
    }

    if ($auditNoChange || $inserted > 0) {
      AuditLog::log(
        $userId,
        $auditAction,
        "Device: {$ip}:{$port}\nDevice ID: " . ($deviceId > 0 ? $deviceId : 'unregistered') . "\nFetched: {$fetched}\nInserted: {$inserted}\nRemapped Existing: {$remapped}\nDuplicates/Skipped: {$duplicates}\nUnmapped UIDs: {$unmapped}\nValidation: realtime timesheet refresh\nDevice Time: ".($deviceTime ?? 'unknown')."\nServer Time: {$serverTime}\nClock Drift Minutes: {$clockDriftLabel}\nLatest Device Log: ".($latestLogTime ?? 'none')
      );
    }

    return [
      'device_id' => $deviceId > 0 ? $deviceId : null,
      'device_ip' => $ip,
      'port' => $port,
      'fetched' => $fetched,
      'inserted' => $inserted,
      'remapped' => $remapped,
      'duplicates' => $duplicates,
      'unmapped' => $unmapped,
      'no_schedule_rejected' => $noScheduleRejected,
      'wrong_building_rejected' => $wrongBuildingRejected,
      'affected_rows' => $affectedRows,
      'device_time' => $deviceTime,
      'server_time' => $serverTime,
      'clock_drift_minutes' => $clockDriftMinutes,
      'clock_drift_label' => $clockDriftLabel,
      'latest_log_time' => $latestLogTime,
      'message' => $message,
    ];
  }

  private function mergeAttendanceAffectedRows(array ...$groups): array {
    $merged = [];

    foreach ($groups as $rows) {
      foreach ($rows as $row) {
        if (!is_array($row)) {
          continue;
        }

        $employeeId = (int)($row['employee_id'] ?? 0);
        $workDate = trim((string)($row['work_date'] ?? ''));
        if ($employeeId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
          continue;
        }

        $merged[$employeeId . '|' . $workDate] = [
          'employee_id' => $employeeId,
          'work_date' => $workDate,
        ];
      }
    }

    return array_values($merged);
  }

  private function generateRealtimeTimesheetsForAffectedRows(array $affectedRows, int $userId): array {
    $employeeDates = [];
    $employeeIds = [];

    foreach ($affectedRows as $row) {
      if (!is_array($row)) {
        continue;
      }

      $employeeId = (int)($row['employee_id'] ?? 0);
      $workDate = trim((string)($row['work_date'] ?? ''));
      if ($employeeId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
        continue;
      }

      $employeeIds[$employeeId] = $employeeId;
      foreach ($this->attendanceCandidateScheduleDates($workDate) as $candidateDate) {
        $employeeDates[$employeeId][$candidateDate] = $candidateDate;
      }
    }

    if (empty($employeeIds)) {
      return [
        'agencies' => 0,
        'employees' => 0,
        'generated' => 0,
      ];
    }

    $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
    $st = DB::pdo()->prepare("SELECT id, agency_id FROM employees WHERE id IN ($placeholders)");
    $st->execute(array_values($employeeIds));

    $employeeAgencies = [];
    foreach ($st->fetchAll() as $employee) {
      $employeeId = (int)($employee['id'] ?? 0);
      $agencyId = (int)($employee['agency_id'] ?? 0);
      if ($employeeId > 0 && $agencyId > 0) {
        $employeeAgencies[$employeeId] = $agencyId;
      }
    }

    $ranges = [];
    $employeesByAgency = [];
    foreach ($employeeDates as $employeeId => $dates) {
      $agencyId = (int)($employeeAgencies[$employeeId] ?? 0);
      if ($agencyId <= 0 || empty($dates)) {
        continue;
      }

      $dates = array_values($dates);
      sort($dates);
      $from = $dates[0];
      $to = $dates[count($dates) - 1];

      if (!isset($ranges[$agencyId])) {
        $ranges[$agencyId] = [
          'from' => $from,
          'to' => $to,
        ];
      } else {
        if ($from < $ranges[$agencyId]['from']) {
          $ranges[$agencyId]['from'] = $from;
        }
        if ($to > $ranges[$agencyId]['to']) {
          $ranges[$agencyId]['to'] = $to;
        }
      }

      $employeesByAgency[$agencyId][$employeeId] = true;
    }

    $summary = [
      'agencies' => 0,
      'employees' => 0,
      'generated' => 0,
    ];
    $auditLines = [];

    foreach ($ranges as $agencyId => $range) {
      $from = (string)($range['from'] ?? '');
      $to = (string)($range['to'] ?? '');
      if ($from === '' || $to === '') {
        continue;
      }

      $result = TimesheetService::generateForAgency((int)$agencyId, $from, $to);
      $this->upsertAttendanceApprovalGenerated((int)$agencyId, $from, $to, $userId);

      $generated = (int)($result['generated'] ?? 0);
      $employees = (int)($result['employees'] ?? count($employeesByAgency[$agencyId] ?? []));
      $summary['agencies']++;
      $summary['employees'] += $employees;
      $summary['generated'] += $generated;

      $auditLines[] = "Agency ID: {$agencyId}\nRange: {$from} to {$to}\nGenerated: {$generated}\nEmployees: {$employees}";
    }

    if ($auditLines !== [] && $summary['generated'] > 0) {
      AuditLog::log(
        $userId,
        'Attendance Realtime Timesheets Generated',
        implode("\n\n", $auditLines)
      );
    }

    return $summary;
  }

  private function refreshBiometricDutyAccessForScheduleChange(
    int $agencyId,
    array $buildingIds,
    ?string $from,
    ?string $to,
    int $userId
  ): array {
    $summary = $this->emptyBiometricDutyRefreshSummary();

    if ($agencyId <= 0 || !$this->scheduleRangeTouchesBiometricDutyWindow($from, $to)) {
      $summary['skipped']++;
      return $summary;
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), static function (int $id): bool {
      return $id > 0;
    })));

    if ($buildingIds === []) {
      $agency = Agency::find($agencyId);
      $buildingIds = $agency ? Agency::assignedBuildingIds($agency) : [];
    }

    $seenDeviceIds = [];
    foreach ($buildingIds as $buildingId) {
      try {
        $devices = BiometricsDevice::activeByBuilding((int)$buildingId);
      } catch (\Throwable $e) {
        $summary['failed']++;
        AuditLog::log(
          $userId,
          'Attendance K40 Duty Refresh Failed',
          "Agency ID: {$agencyId}\nBuilding ID: {$buildingId}\nError: " . ($e->getMessage() !== '' ? $e->getMessage() : get_class($e))
        );
        continue;
      }

      foreach ($devices as $device) {
        $deviceId = (int)($device['id'] ?? 0);
        if ($deviceId <= 0 || isset($seenDeviceIds[$deviceId])) {
          continue;
        }
        $seenDeviceIds[$deviceId] = true;

        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP) || $port <= 0 || $port > 65535) {
          $summary['skipped']++;
          continue;
        }

        $summary['devices']++;
        $accessBlocks = $this->applyWrongBuildingDeviceAccessBlocksForDevice($device, $userId, true);
        $nameWarnings = $this->applyWrongBuildingDeviceNameWarningsForDevice($device, $userId);

        $summary['blocked'] += (int)($accessBlocks['blocked'] ?? 0);
        $summary['restored'] += (int)($accessBlocks['restored'] ?? 0);
        $summary['failed'] += (int)($accessBlocks['failed'] ?? 0);
        $summary['name_overridden'] += (int)($nameWarnings['overridden'] ?? 0);
        $summary['name_restored'] += (int)($nameWarnings['restored'] ?? 0);
        $summary['failed'] += (int)($nameWarnings['failed'] ?? 0);
      }
    }

    return $summary;
  }

  private function emptyBiometricDutyRefreshSummary(): array {
    return [
      'devices' => 0,
      'blocked' => 0,
      'restored' => 0,
      'name_overridden' => 0,
      'name_restored' => 0,
      'failed' => 0,
      'skipped' => 0,
    ];
  }

  private function mergeBiometricDutyRefreshSummaries(array ...$summaries): array {
    $merged = $this->emptyBiometricDutyRefreshSummary();
    foreach ($summaries as $summary) {
      foreach ($merged as $key => $value) {
        $merged[$key] = (int)$merged[$key] + (int)($summary[$key] ?? 0);
      }
    }

    return $merged;
  }

  private function scheduleRangeTouchesBiometricDutyWindow(?string $from, ?string $to): bool {
    $from = trim((string)$from);
    $to = trim((string)$to);
    if ($from === '' || $to === '') {
      return true;
    }

    $fromTs = strtotime($from . ' 00:00:00');
    $toTs = strtotime($to . ' 23:59:59');
    if ($fromTs === false || $toTs === false) {
      return true;
    }

    if ($fromTs > $toTs) {
      [$fromTs, $toTs] = [$toTs, $fromTs];
    }

    $liveFromTs = strtotime(date('Y-m-d 00:00:00', strtotime('-1 day')));
    $liveToTs = strtotime(date('Y-m-d 23:59:59', strtotime('+1 day')));

    return $fromTs <= $liveToTs && $toTs >= $liveFromTs;
  }

  private function biometricDutyRefreshFlashMessage(array $summary): string {
    $devices = (int)($summary['devices'] ?? 0);
    if ($devices <= 0 && (int)($summary['failed'] ?? 0) <= 0) {
      return '';
    }

    $parts = [];
    if ($devices > 0) {
      $parts[] = $devices . ' device(s) checked';
    }
    if ((int)($summary['restored'] ?? 0) > 0) {
      $parts[] = (int)$summary['restored'] . ' access restored';
    }
    if ((int)($summary['name_restored'] ?? 0) > 0) {
      $parts[] = (int)$summary['name_restored'] . ' name(s) restored';
    }
    if ((int)($summary['blocked'] ?? 0) > 0) {
      $parts[] = (int)$summary['blocked'] . ' no-duty/wrong-building block(s) applied';
    }
    if ((int)($summary['name_overridden'] ?? 0) > 0) {
      $parts[] = (int)$summary['name_overridden'] . ' warning name(s) applied';
    }
    if ((int)($summary['failed'] ?? 0) > 0) {
      $parts[] = (int)$summary['failed'] . ' device action(s) failed';
    }

    return $parts !== [] ? ' K40 duty access refreshed: ' . implode(', ', $parts) . '.' : '';
  }

  private function biometricDutyRefreshAuditSummary(array $summary): string {
    return "K40 Duty Devices Checked: " . (int)($summary['devices'] ?? 0)
      . "\nK40 Duty Access Blocked: " . (int)($summary['blocked'] ?? 0)
      . "\nK40 Duty Access Restored: " . (int)($summary['restored'] ?? 0)
      . "\nK40 Warning Names Applied: " . (int)($summary['name_overridden'] ?? 0)
      . "\nK40 Names Restored: " . (int)($summary['name_restored'] ?? 0)
      . "\nK40 Duty Refresh Failed Actions: " . (int)($summary['failed'] ?? 0)
      . "\nK40 Duty Refresh Skipped: " . (int)($summary['skipped'] ?? 0);
  }

  private function applyWrongBuildingDeviceAccessBlocksForDevice(array $device, int $userId = 0, bool $forceReapply = false): array {
    $deviceId = (int)($device['id'] ?? 0);
    $deviceBuildingId = (int)($device['building_id'] ?? 0);
    $summary = [
      'blocked' => 0,
      'restored' => 0,
      'failed' => 0,
    ];

    if ($deviceId <= 0 || $deviceBuildingId <= 0) {
      return $summary;
    }

    // The ZKTeco SDK helper is Windows-only. On Linux/web servers, skip the
    // optional device-side template enforcement instead of generating one
    // failure audit row per biometric user on every realtime sync.
    if (!ZKSdkUserAccessService::templateActionsAvailable()) {
      return $summary;
    }

    $statePath = $this->wrongBuildingAccessBlockStatePath($deviceId);
    $state = $this->readWrongBuildingAccessBlockState($statePath);
    $blocked = is_array($state['blocked'] ?? null) ? $state['blocked'] : [];
    $desired = [];
    $now = time();
    $lastReappliedAt = (int)($state['last_reapplied_at'] ?? 0);
    $forceReapply = $forceReapply
      || $lastReappliedAt <= 0
      || ($now - $lastReappliedAt) >= $this->wrongBuildingAccessBlockReapplySeconds();

    if ($this->wrongBuildingAccessBlocksEnabled()) {
      foreach ($this->wrongBuildingNameWarningCandidatesForDevice(
        $deviceId,
        $deviceBuildingId,
        $this->wrongBuildingAccessBlocksIncludeNoDuty()
      ) as $candidate) {
        $deviceUserId = trim((string)($candidate['biometrics_uid'] ?? ''));
        if ($deviceUserId === '') {
          continue;
        }

        $desired[$deviceUserId] = $candidate;
      }
    }

    foreach ($desired as $deviceUserId => $candidate) {
      $existing = is_array($blocked[$deviceUserId] ?? null) ? $blocked[$deviceUserId] : [];
      $reason = (string)($candidate['reason'] ?? 'blocked');
      if (
        !$forceReapply
        && trim((string)($existing['reason'] ?? '')) === $reason
        && trim((string)($existing['template_backup_path'] ?? '')) !== ''
      ) {
        continue;
      }

      try {
        $backupPath = trim((string)($existing['template_backup_path'] ?? ''));
        if ($backupPath === '') {
          $backupPath = (string)$this->wrongBuildingTemplateBackupPath($deviceId, $deviceUserId);
        }

        if ($backupPath === '') {
          throw new \RuntimeException('Unable to resolve template backup path.');
        }

        $result = ZKSdkUserAccessService::blockTemplates($device, $deviceUserId, $backupPath);

        $blocked[$deviceUserId] = [
          'employee_id' => (int)($candidate['employee_id'] ?? 0),
          'employee_no' => (string)($candidate['employee_no'] ?? ''),
          'template_backup_path' => $backupPath,
          'templates' => (int)($result['templates'] ?? 0),
          'deleted' => (int)($result['deleted'] ?? 0),
          'enabled' => !empty($result['enabled']),
          'profile_ok' => !empty($result['profile_ok']),
          'reason' => $reason,
          'scheduled_building_name' => (string)($candidate['scheduled_building_name'] ?? ''),
          'updated_at' => $now,
        ];
        $deletedTemplates = (int)($result['deleted'] ?? 0);
        $foundTemplates = (int)($result['templates'] ?? 0);
        if ($deletedTemplates > 0) {
          $summary['blocked'] += $deletedTemplates;
        } elseif ($foundTemplates > 0) {
          $summary['blocked']++;
        } elseif (!empty($result['profile_ok'])) {
          $summary['blocked']++;
        }

        AuditLog::log(
          $userId,
          'Attendance K40 Access Blocked',
          "Device ID: {$deviceId}\nEmployee ID: " . (int)($candidate['employee_id'] ?? 0) . "\nEmployee No: " . (string)($candidate['employee_no'] ?? '-') . "\nDevice User ID: {$deviceUserId}\nReason: {$reason}\nScheduled Building: " . (string)($candidate['scheduled_building_name'] ?? '-') . "\nProfile Disabled: " . (!empty($result['profile_ok']) ? 'yes' : 'no') . "\nTemplate Backups: " . (int)($result['templates'] ?? 0) . "\nTemplates Deleted: " . (int)($result['deleted'] ?? 0) . "\nBackup: {$backupPath}"
        );
      } catch (\Throwable $e) {
        $summary['failed']++;
        AuditLog::log(
          $userId,
          'Attendance K40 Access Block Failed',
          "Device ID: {$deviceId}\nDevice User ID: {$deviceUserId}\nReason: {$reason}\nError: " . ($e->getMessage() !== '' ? $e->getMessage() : get_class($e))
        );
      }
    }

    foreach ($blocked as $deviceUserId => $block) {
      $deviceUserId = trim((string)$deviceUserId);
      if ($deviceUserId === '' || isset($desired[$deviceUserId])) {
        continue;
      }

      try {
        $backupPath = trim((string)($block['template_backup_path'] ?? ''));
        if ($backupPath === '') {
          $backupPath = (string)$this->wrongBuildingTemplateBackupPath($deviceId, $deviceUserId);
        }

        if ($backupPath === '') {
          throw new \RuntimeException('Unable to resolve template backup path.');
        }

        $result = ZKSdkUserAccessService::restoreTemplates($device, $deviceUserId, $backupPath);
        unset($blocked[$deviceUserId]);
        $restoredTemplates = (int)($result['restored'] ?? 0);
        if ($restoredTemplates > 0) {
          $summary['restored'] += $restoredTemplates;
        } else {
          $summary['restored']++;
        }

        AuditLog::log(
          $userId,
          'Attendance K40 Access Restored',
          "Device ID: {$deviceId}\nEmployee ID: " . (int)($block['employee_id'] ?? 0) . "\nDevice User ID: {$deviceUserId}\nTemplates Restored: " . (int)($result['restored'] ?? 0) . "\nPrevious Reason: " . (string)($block['reason'] ?? '-') . "\nBackup: {$backupPath}"
        );
      } catch (\Throwable $e) {
        $summary['failed']++;
        AuditLog::log(
          $userId,
          'Attendance K40 Access Restore Failed',
          "Device ID: {$deviceId}\nDevice User ID: {$deviceUserId}\nError: " . ($e->getMessage() !== '' ? $e->getMessage() : get_class($e))
        );
      }
    }

    // Failed offline pushes should retry on the next sync, not wait for the reapply interval.
    $lastSuccessfulReapplyAt = $forceReapply && (int)$summary['failed'] === 0
      ? $now
      : $lastReappliedAt;

    $this->writeWrongBuildingAccessBlockState($statePath, [
      'device_id' => $deviceId,
      'updated_at' => $now,
      'last_reapplied_at' => $lastSuccessfulReapplyAt,
      'blocked' => $blocked,
    ]);

    return $summary;
  }

  private function applyWrongBuildingDeviceNameWarningsForDevice(array $device, ?int $userId = null): array {
    $deviceId = (int)($device['id'] ?? 0);
    $deviceBuildingId = (int)($device['building_id'] ?? 0);
    $summary = [
      'overridden' => 0,
      'restored' => 0,
      'failed' => 0,
      'skipped' => 0,
    ];

    if ($deviceId <= 0 || $deviceBuildingId <= 0) {
      return $summary;
    }

    // Attendance validation remains active even when this optional Windows
    // SDK helper is unavailable. Avoid repeated per-user audit failures.
    if (!ZKSdkUserDisplayService::available()) {
      return $summary;
    }

    $statePath = $this->wrongBuildingNameWarningStatePath($deviceId);
    $lockHandle = $statePath !== null ? @fopen($statePath . '.lock', 'c') : false;
    if (is_resource($lockHandle) && !@flock($lockHandle, LOCK_EX | LOCK_NB)) {
      @fclose($lockHandle);
      return $summary;
    }

    try {
      $state = $this->readWrongBuildingNameWarningState($statePath);
      $overrides = is_array($state['overrides'] ?? null) ? $state['overrides'] : [];
      $normalNames = is_array($state['normal_names'] ?? null) ? $state['normal_names'] : [];
      $missingNames = is_array($state['missing_names'] ?? null) ? $state['missing_names'] : [];
      $desired = [];
      $allowed = [];
      $changes = [];
      $now = time();
      $lastFailedAt = (int)($state['last_failed_at'] ?? 0);
      if (
        $lastFailedAt > 0
        && ($now - $lastFailedAt) < $this->wrongBuildingNameFailureRetrySeconds()
      ) {
        $summary['skipped']++;
        return $summary;
      }

      if ($this->wrongBuildingWarningNamesEnabled()) {
        foreach ($this->wrongBuildingNameWarningCandidatesForDevice(
          $deviceId,
          $deviceBuildingId,
          null,
          true
        ) as $candidate) {
          $deviceUserId = trim((string)($candidate['biometrics_uid'] ?? ''));
          $displayName = trim((string)($candidate['display_name'] ?? ''));
          if ($deviceUserId === '' || $displayName === '') {
            continue;
          }

          if ((string)($candidate['reason'] ?? '') === 'allowed') {
            $allowed[$deviceUserId] = $candidate;
          } else {
            $desired[$deviceUserId] = $candidate;
            unset($normalNames[$deviceUserId]);
          }
        }
      }

      foreach ($desired as $deviceUserId => $candidate) {
        $lastMissingAt = (int)($missingNames[$deviceUserId]['updated_at'] ?? 0);
        if (
          $lastMissingAt > 0
          && ($now - $lastMissingAt) < $this->wrongBuildingNameMissingRetrySeconds()
        ) {
          $summary['skipped']++;
          continue;
        }

        $displayName = $this->formatK40DisplayName((string)($candidate['display_name'] ?? ''));
        if ($displayName === '') {
          continue;
        }

        $existing = is_array($overrides[$deviceUserId] ?? null) ? $overrides[$deviceUserId] : [];
        $lastUpdatedAt = (int)($existing['updated_at'] ?? 0);
        $reapplyDue = $lastUpdatedAt <= 0
          || ($now - $lastUpdatedAt) >= $this->wrongBuildingNameWarningReapplySeconds();
        if (
          trim((string)($existing['display_name'] ?? '')) === $displayName
          && trim((string)($existing['original_name'] ?? '')) !== ''
          && !$reapplyDue
        ) {
          continue;
        }

        $originalName = $this->formatK40DisplayName((string)($existing['original_name'] ?? ''));
        if ($originalName === '') {
          $originalName = $this->formatK40DisplayName((string)($candidate['original_name'] ?? ''));
        }

        $changes[$deviceUserId] = [
          'operation' => 'override',
          'display_name' => $displayName,
          'original_name' => $originalName,
          'candidate' => $candidate,
        ];
      }

      foreach ($allowed as $deviceUserId => $candidate) {
        $lastMissingAt = (int)($missingNames[$deviceUserId]['updated_at'] ?? 0);
        if (
          $lastMissingAt > 0
          && ($now - $lastMissingAt) < $this->wrongBuildingNameMissingRetrySeconds()
        ) {
          $summary['skipped']++;
          continue;
        }

        $displayName = $this->formatK40DisplayName((string)($candidate['display_name'] ?? ''));
        if ($displayName === '') {
          continue;
        }

        $existingNormal = is_array($normalNames[$deviceUserId] ?? null)
          ? $normalNames[$deviceUserId]
          : [];
        $lastUpdatedAt = (int)($existingNormal['updated_at'] ?? 0);
        $reapplyDue = $lastUpdatedAt <= 0
          || ($now - $lastUpdatedAt) >= $this->wrongBuildingNameWarningReapplySeconds();
        if (
          !isset($overrides[$deviceUserId])
          && trim((string)($existingNormal['display_name'] ?? '')) === $displayName
          && !$reapplyDue
        ) {
          continue;
        }

        $changes[$deviceUserId] = [
          'operation' => 'allow',
          'display_name' => $displayName,
          'candidate' => $candidate,
          'override' => is_array($overrides[$deviceUserId] ?? null)
            ? $overrides[$deviceUserId]
            : [],
        ];
      }

      foreach ($overrides as $deviceUserId => $override) {
        $deviceUserId = trim((string)$deviceUserId);
        if ($deviceUserId === '' || isset($desired[$deviceUserId]) || isset($allowed[$deviceUserId])) {
          continue;
        }

        // The employee is no longer mapped to this terminal. Older versions
        // mapped every employee to every active device, so their saved
        // "original_name" may belong to another agency/building. Never write
        // that stale name back to the device: doing so can relabel an existing
        // fingerprint as the wrong employee. Forget only the local warning
        // state and leave the terminal profile untouched.
        unset($overrides[$deviceUserId], $normalNames[$deviceUserId], $missingNames[$deviceUserId]);
        $summary['skipped']++;
      }

      $updates = [];
      $loggedFailures = [];
      $firstFailureError = '';
      foreach ($changes as $deviceUserId => $change) {
        $updates[] = [
          'device_user_id' => $deviceUserId,
          'display_name' => (string)($change['display_name'] ?? ''),
        ];
      }

      try {
        $results = ZKSdkUserDisplayService::setDisplayNames($device, $updates);
      } catch (\Throwable $e) {
        $results = [];
        $error = $e->getMessage() !== '' ? $e->getMessage() : get_class($e);
        foreach ($changes as $deviceUserId => $change) {
          $results[$deviceUserId] = [
            'ok' => false,
            'error' => $error,
          ];
        }
      }

      foreach ($changes as $deviceUserId => $change) {
        $item = is_array($results[$deviceUserId] ?? null) ? $results[$deviceUserId] : [];
        $operation = (string)($change['operation'] ?? '');
        $displayName = (string)($change['display_name'] ?? '');
        if (empty($item['ok'])) {
          $summary['failed']++;
          $error = trim((string)($item['error'] ?? 'The terminal did not return an update result.'));
          if ($firstFailureError === '') {
            $firstFailureError = $error;
          }
          $failureKey = $operation . '|' . $error;
          if (!isset($loggedFailures[$failureKey])) {
            $loggedFailures[$failureKey] = true;
            AuditLog::log(
              $userId,
              $operation === 'restore'
                ? 'Attendance K40 Name Restore Failed'
                : 'Attendance K40 Warning Name Failed',
              "Device ID: {$deviceId}\nDevice User ID: {$deviceUserId}\nDisplay Name: {$displayName}\nError: {$error}"
            );
          }
          continue;
        }

        if (!empty($item['skipped'])) {
          $summary['skipped']++;
          $missingNames[$deviceUserId] = [
            'updated_at' => $now,
            'message' => trim((string)($item['message'] ?? 'Device user is not enrolled on this terminal.')),
          ];
          continue;
        }

        unset($missingNames[$deviceUserId]);

        if ($operation === 'restore' || $operation === 'allow') {
          $override = is_array($change['override'] ?? null) ? $change['override'] : [];
          unset($overrides[$deviceUserId]);
          if ($operation === 'allow') {
            $normalNames[$deviceUserId] = [
              'employee_id' => (int)(($change['candidate']['employee_id'] ?? 0)),
              'display_name' => $displayName,
              'updated_at' => $now,
            ];
          } else {
            unset($normalNames[$deviceUserId]);
          }
          $summary['restored']++;

          AuditLog::log(
            $userId,
            'Attendance K40 Name Restored',
            "Device ID: {$deviceId}\nEmployee ID: " . (int)($override['employee_id'] ?? ($change['candidate']['employee_id'] ?? 0)) . "\nDevice User ID: {$deviceUserId}\nRestored Name: {$displayName}\nPrevious Warning: " . (string)($override['display_name'] ?? '-')
          );
          continue;
        }

        $candidate = is_array($change['candidate'] ?? null) ? $change['candidate'] : [];
        $result = is_array($item['result'] ?? null) ? $item['result'] : [];
        $originalName = $this->formatK40DisplayName((string)($change['original_name'] ?? ''));
        if ($originalName === '') {
          $originalName = $this->formatK40DisplayName((string)($result['original_name'] ?? ''));
        }
        if ($originalName === '' || $originalName === $displayName) {
          $originalName = $this->formatK40DisplayName((string)($candidate['original_name'] ?? $deviceUserId));
        }

        $overrides[$deviceUserId] = [
          'employee_id' => (int)($candidate['employee_id'] ?? 0),
          'employee_no' => (string)($candidate['employee_no'] ?? ''),
          'original_name' => $originalName !== '' ? $originalName : $deviceUserId,
          'display_name' => $displayName,
          'reason' => (string)($candidate['reason'] ?? 'warning'),
          'scheduled_building_name' => (string)($candidate['scheduled_building_name'] ?? ''),
          'updated_at' => $now,
        ];
        unset($normalNames[$deviceUserId]);
        $summary['overridden']++;

        AuditLog::log(
          $userId,
          'Attendance K40 Warning Name Applied',
          "Device ID: {$deviceId}\nEmployee ID: " . (int)($candidate['employee_id'] ?? 0) . "\nEmployee No: " . (string)($candidate['employee_no'] ?? '-') . "\nDevice User ID: {$deviceUserId}\nWarning Name: {$displayName}\nOriginal Name: " . ($originalName !== '' ? $originalName : '-') . "\nReason: " . (string)($candidate['reason'] ?? 'warning') . "\nScheduled Building: " . (string)($candidate['scheduled_building_name'] ?? '-')
        );
      }

      $this->writeWrongBuildingNameWarningState($statePath, [
        'device_id' => $deviceId,
        'updated_at' => $now,
        'overrides' => $overrides,
        'normal_names' => $normalNames,
        'missing_names' => $missingNames,
        'last_failed_at' => $summary['failed'] > 0 ? $now : 0,
        'last_failure' => $summary['failed'] > 0 ? $firstFailureError : '',
      ]);

      return $summary;
    } finally {
      if (is_resource($lockHandle)) {
        @flock($lockHandle, LOCK_UN);
        @fclose($lockHandle);
      }
    }
  }

  private function wrongBuildingNameWarningCandidatesForDevice(
    int $deviceId,
    int $deviceBuildingId,
    ?bool $includeNoDuty = null,
    bool $includeAllowed = false
  ): array {
    if ($deviceId <= 0 || $deviceBuildingId <= 0) {
      return [];
    }

    $includeNoDuty = $includeNoDuty ?? $this->wrongBuildingWarningNamesIncludeNoDuty();

    $from = date('Y-m-d', strtotime('-1 day'));
    $to = date('Y-m-d', strtotime('+1 day'));

    Agency::ensureBuildingPivotTable();

    $st = DB::pdo()->prepare("
      SELECT
        eb.employee_id,
        eb.biometrics_uid,
        e.employee_no,
        e.first_name,
        e.last_name,
        es.work_date,
        es.building_id AS scheduled_building_id,
        es.first_duty_in,
        es.first_duty_out,
        es.second_duty_in,
        es.second_duty_out,
        es.overtime_in,
        es.overtime_out,
        b.name AS scheduled_building_name
      FROM employee_biometrics eb
      JOIN employees e ON e.id = eb.employee_id
      JOIN biometrics_devices bd
        ON bd.id = eb.device_id
       AND bd.building_id = ?
      JOIN agency_buildings ab
        ON ab.agency_id = e.agency_id
       AND ab.building_id = bd.building_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = eb.employee_id
       AND es.work_date BETWEEN ? AND ?
       AND (
          (es.first_duty_in IS NOT NULL AND es.first_duty_out IS NOT NULL)
          OR (es.second_duty_in IS NOT NULL AND es.second_duty_out IS NOT NULL)
          OR (es.overtime_in IS NOT NULL AND es.overtime_out IS NOT NULL)
          OR (es.first_duty_in IS NOT NULL AND es.second_duty_out IS NOT NULL)
       )
      LEFT JOIN buildings b ON b.id = es.building_id
      WHERE eb.device_id = ?
        AND eb.is_active = 1
        AND e.status = 'active'
      ORDER BY e.last_name ASC, e.first_name ASC, es.work_date ASC
      LIMIT 1000
    ");
    $st->execute([$deviceBuildingId, $from, $to, $deviceId]);

    $beforeMinutes = $this->biometricDutyAccessBeforeMinutes();
    $afterMinutes = $this->biometricDutyAccessAfterMinutes();
    $now = time();
    $employees = [];

    foreach ($st->fetchAll() as $row) {
      $employeeId = (int)($row['employee_id'] ?? 0);
      $deviceUserId = trim((string)($row['biometrics_uid'] ?? ''));
      if ($employeeId <= 0 || $deviceUserId === '') {
        continue;
      }

      if (!isset($employees[$employeeId])) {
        $employees[$employeeId] = [
          'employee_id' => $employeeId,
          'biometrics_uid' => $deviceUserId,
          'employee_no' => (string)($row['employee_no'] ?? ''),
          'first_name' => (string)($row['first_name'] ?? ''),
          'last_name' => (string)($row['last_name'] ?? ''),
          'schedules' => [],
        ];
      }

      if (trim((string)($row['work_date'] ?? '')) !== '') {
        $employees[$employeeId]['schedules'][] = $row;
      }
    }

    $candidates = [];
    foreach ($employees as $employee) {
      $matchingSchedules = [];
      foreach ($employee['schedules'] as $schedule) {
        $window = $this->attendanceScheduleWindow($schedule, $beforeMinutes, $afterMinutes);
        if ($window === null) {
          continue;
        }

        if ($now >= (int)$window['start'] && $now <= (int)$window['end']) {
          $matchingSchedules[] = $schedule;
        }
      }

      // Device display names communicate the employee's approved posting for
      // the day, not whether the current minute is inside the punch window.
      // Keep the real name for anyone with duty today; punch imports continue
      // to enforce the exact schedule window separately.
      if ($matchingSchedules === []) {
        $today = date('Y-m-d');
        foreach ($employee['schedules'] as $schedule) {
          if ((string)($schedule['work_date'] ?? '') === $today) {
            $matchingSchedules[] = $schedule;
          }
        }
      }

      $originalName = $this->employeeDeviceDisplayName($employee);

      if ($matchingSchedules === []) {
        if ($includeNoDuty) {
          $candidates[] = array_merge($employee, [
            'display_name' => $this->wrongBuildingBlockedDisplayName('no_duty'),
            'original_name' => $originalName,
            'reason' => 'no_duty',
            'scheduled_building_name' => '',
          ]);
        }
        continue;
      }

      $allowedHere = false;
      $scheduledBuildingName = '';
      foreach ($matchingSchedules as $schedule) {
        $scheduledBuildingId = (int)($schedule['scheduled_building_id'] ?? 0);
        if ($scheduledBuildingId <= 0 || $scheduledBuildingId === $deviceBuildingId) {
          $allowedHere = true;
          break;
        }

        if ($scheduledBuildingName === '') {
          $scheduledBuildingName = trim((string)($schedule['scheduled_building_name'] ?? ''));
        }
      }

      if ($allowedHere) {
        if ($includeAllowed) {
          $candidates[] = array_merge($employee, [
            'display_name' => $originalName,
            'original_name' => $originalName,
            'reason' => 'allowed',
            'scheduled_building_name' => '',
          ]);
        }
        continue;
      }

      $candidates[] = array_merge($employee, [
        'display_name' => $this->wrongBuildingBlockedDisplayName('wrong_building'),
        'original_name' => $originalName,
        'reason' => 'wrong_building',
        'scheduled_building_name' => $scheduledBuildingName,
      ]);
    }

    return $candidates;
  }

  private function employeeDeviceDisplayName(array $employee): string {
    $name = trim((string)($employee['first_name'] ?? '') . ' ' . (string)($employee['last_name'] ?? ''));
    if ($name === '') {
      $name = trim((string)($employee['employee_no'] ?? ''));
    }
    if ($name === '') {
      $name = trim((string)($employee['biometrics_uid'] ?? ''));
    }

    return $this->formatK40DisplayName($name);
  }

  private function formatK40DisplayName(string $name): string {
    $name = preg_replace('/[^\x20-\x7E]/', '', trim($name)) ?? '';
    $name = str_replace(['"', '%', '!', '^'], '', $name);
    $name = preg_replace('/\s+/', ' ', $name) ?? '';

    return substr($name, 0, 24);
  }

  private function wrongBuildingBlockedDisplayName(string $reason): string {
    $envKey = $reason === 'no_duty'
      ? 'ZK_NO_DUTY_DISPLAY_NAME'
      : 'ZK_WRONG_BUILDING_DISPLAY_NAME';
    $fallback = $reason === 'no_duty'
      ? 'NO DUTY'
      : 'NO BUILDING';

    $name = trim((string)($_ENV[$envKey] ?? $fallback));
    $name = $this->formatK40DisplayName($name);

    return $name !== '' ? $name : $fallback;
  }

  private function wrongBuildingWarningNamesIncludeNoDuty(): bool {
    return filter_var($_ENV['ZK_WARNING_NAME_NO_DUTY'] ?? '0', FILTER_VALIDATE_BOOLEAN);
  }

  private function wrongBuildingWarningNamesEnabled(): bool {
    return filter_var($_ENV['ZK_WARNING_NAME_WARNINGS'] ?? '0', FILTER_VALIDATE_BOOLEAN);
  }

  private function wrongBuildingNameWarningReapplySeconds(): int {
    $seconds = (int)($_ENV['ZK_WARNING_NAME_REAPPLY_SECONDS'] ?? 1800);
    if ($seconds < 30) {
      return 30;
    }

    if ($seconds > 3600) {
      return 3600;
    }

    return $seconds;
  }

  private function wrongBuildingNameMissingRetrySeconds(): int {
    $seconds = (int)($_ENV['ZK_WARNING_NAME_MISSING_RETRY_SECONDS'] ?? 300);
    return max(60, min($seconds, 3600));
  }

  private function wrongBuildingNameFailureRetrySeconds(): int {
    $seconds = (int)($_ENV['ZK_WARNING_NAME_FAILURE_RETRY_SECONDS'] ?? 120);
    return max(30, min($seconds, 1800));
  }

  private function wrongBuildingAccessBlocksEnabled(): bool {
    // Server-side punch validation is the source of truth. Destructive device
    // template changes are opt-in because restoration requires device uptime.
    return filter_var($_ENV['ZK_WRONG_BUILDING_BLOCK_ACCESS'] ?? '0', FILTER_VALIDATE_BOOLEAN);
  }

  private function wrongBuildingAccessBlocksIncludeNoDuty(): bool {
    // No-duty template removal is opt-in. Removing a fingerprint while a
    // terminal is reachable cannot be safely reversed if it later goes offline.
    return filter_var($_ENV['ZK_NO_DUTY_BLOCK_ACCESS'] ?? '0', FILTER_VALIDATE_BOOLEAN);
  }

  private function wrongBuildingAccessBlockReapplySeconds(): int {
    $seconds = (int)($_ENV['ZK_WRONG_BUILDING_BLOCK_REAPPLY_SECONDS'] ?? 120);
    if ($seconds < 30) {
      return 30;
    }

    if ($seconds > 1800) {
      return 1800;
    }

    return $seconds;
  }

  private function biometricDutyAccessBeforeMinutes(): int {
    $minutes = (int)($_ENV['ZK_DUTY_ACCESS_BEFORE_MINUTES'] ?? 20);
    if ($minutes < 0) {
      return 0;
    }

    if ($minutes > 240) {
      return 240;
    }

    return $minutes;
  }

  private function biometricDutyAccessAfterMinutes(): int {
    // Device access should follow the live duty window, not the wider attendance review grace period.
    $minutes = (int)($_ENV['ZK_DUTY_ACCESS_AFTER_MINUTES'] ?? 0);
    if ($minutes < 0) {
      return 0;
    }

    if ($minutes > 720) {
      return 720;
    }

    return $minutes;
  }

  private function wrongBuildingNameWarningStatePath(int $deviceId): ?string {
    $dir = $this->wrongBuildingRealtimeStateDir();
    return $dir !== null ? $dir . '/wrong_building_name_device_' . $deviceId . '.json' : null;
  }

  private function wrongBuildingAccessBlockStatePath(int $deviceId): ?string {
    $dir = $this->wrongBuildingRealtimeStateDir();
    return $dir !== null ? $dir . '/wrong_building_access_device_' . $deviceId . '.json' : null;
  }

  private function wrongBuildingTemplateBackupPath(int $deviceId, string $deviceUserId): ?string {
    $dir = $this->wrongBuildingRealtimeStateDir();
    if ($dir === null || $deviceId <= 0) {
      return null;
    }

    $safeUserId = preg_replace('/[^a-z0-9_\\-]/i', '_', trim($deviceUserId)) ?: '';
    if ($safeUserId === '') {
      return null;
    }

    return $dir . '/wrong_building_template_device_' . $deviceId . '_user_' . $safeUserId . '.json';
  }

  private function readWrongBuildingAccessBlockState(?string $path): array {
    if ($path === null || !is_file($path)) {
      return [];
    }

    $raw = @file_get_contents($path);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;

    return is_array($decoded) ? $decoded : [];
  }

  private function writeWrongBuildingAccessBlockState(?string $path, array $state): void {
    if ($path === null) {
      return;
    }

    @file_put_contents($path, json_encode($state, JSON_UNESCAPED_SLASHES));
  }

  private function readWrongBuildingNameWarningState(?string $path): array {
    if ($path === null || !is_file($path)) {
      return [];
    }

    $raw = @file_get_contents($path);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;

    return is_array($decoded) ? $decoded : [];
  }

  private function writeWrongBuildingNameWarningState(?string $path, array $state): void {
    if ($path === null) {
      return;
    }

    @file_put_contents($path, json_encode($state, JSON_UNESCAPED_SLASHES));
  }

  private function showWrongBuildingLcdAlertForDevice(array $device, array $affectedRows, int $userId = 0): array {
    $deviceId = (int)($device['id'] ?? 0);
    if ($deviceId <= 0) {
      return [
        'shown' => 0,
        'failed' => 0,
      ];
    }

    $log = $this->latestWrongBuildingLogForLcdAlert($deviceId, $affectedRows);
    if (!$log) {
      return [
        'shown' => 0,
        'failed' => 0,
      ];
    }

    $logId = (int)($log['id'] ?? 0);
    if ($this->wrongBuildingLcdAlertAlreadySent($deviceId, $logId)) {
      return [
        'shown' => 0,
        'failed' => 0,
        'log_id' => $logId,
      ];
    }

    $scheduledBuilding = trim((string)($log['scheduled_building_name'] ?? ''));
    $deviceBuilding = trim((string)($log['device_building_name'] ?? ''));
    $employeeNo = trim((string)($log['employee_no'] ?? ''));
    $lines = ['WRONG BUILDING'];
    $goToLine = $scheduledBuilding !== '' ? 'GO TO ' . strtoupper($scheduledBuilding) : 'CHECK SCHEDULE';
    $lines[] = $goToLine;

    try {
      ZKService::writeLcdMessage($device, $lines);
      $this->rememberWrongBuildingLcdAlert($deviceId, $logId);

      AuditLog::log(
        $userId,
        'Attendance Wrong Building LCD Alert',
        "Device ID: {$deviceId}\nDevice Building: " . ($deviceBuilding !== '' ? $deviceBuilding : '-') . "\nScheduled Building: " . ($scheduledBuilding !== '' ? $scheduledBuilding : '-') . "\nEmployee No: " . ($employeeNo !== '' ? $employeeNo : '-') . "\nLog ID: " . (int)($log['id'] ?? 0)
      );

      return [
        'shown' => 1,
        'failed' => 0,
        'log_id' => $logId,
      ];
    } catch (\Throwable $e) {
      AuditLog::log(
        $userId,
        'Attendance Wrong Building LCD Alert Failed',
        "Device ID: {$deviceId}\nError: " . ($e->getMessage() !== '' ? $e->getMessage() : get_class($e))
      );

      return [
        'shown' => 0,
        'failed' => 1,
        'log_id' => $logId,
      ];
    }
  }

  private function latestWrongBuildingLogForLcdAlert(int $deviceId, array $affectedRows): ?array {
    $employeeIds = [];
    $dates = [];

    foreach ($affectedRows as $row) {
      if (!is_array($row)) {
        continue;
      }

      $employeeId = (int)($row['employee_id'] ?? 0);
      $workDate = trim((string)($row['work_date'] ?? ''));
      if ($employeeId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
        continue;
      }

      $employeeIds[$employeeId] = $employeeId;
      foreach ($this->attendanceCandidateScheduleDates($workDate) as $candidateDate) {
        $dates[$candidateDate] = $candidateDate;
      }
    }

    if ($deviceId <= 0) {
      return null;
    }

    if (empty($employeeIds) || empty($dates)) {
      $st = DB::pdo()->prepare("
        SELECT
          al.id,
          al.employee_id,
          al.log_time,
          al.biometrics_uid,
          al.validation_reason,
          e.employee_no,
          e.first_name,
          e.last_name,
          sbuild.name AS scheduled_building_name,
          COALESCE(dbuild.name, bdbuild.name) AS device_building_name
        FROM attendance_logs al
        LEFT JOIN employees e ON e.id = al.employee_id
        LEFT JOIN buildings sbuild ON sbuild.id = al.scheduled_building_id
        LEFT JOIN buildings dbuild ON dbuild.id = al.device_building_id
        LEFT JOIN biometrics_devices bd ON bd.id = al.device_id
        LEFT JOIN buildings bdbuild ON bdbuild.id = bd.building_id
        WHERE al.device_id = ?
          AND al.validation_status = 'wrong_building'
          AND al.created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
        ORDER BY al.log_time DESC, al.id DESC
        LIMIT 1
      ");
      $st->execute([$deviceId]);
      $row = $st->fetch();

      return $row ?: null;
    }

    $employeePlaceholders = implode(',', array_fill(0, count($employeeIds), '?'));
    $datePlaceholders = implode(',', array_fill(0, count($dates), '?'));
    $params = array_merge([$deviceId], array_values($employeeIds), array_values($dates));

    $st = DB::pdo()->prepare("
      SELECT
        al.id,
        al.employee_id,
        al.log_time,
        al.biometrics_uid,
        al.validation_reason,
        e.employee_no,
        e.first_name,
        e.last_name,
        sbuild.name AS scheduled_building_name,
        COALESCE(dbuild.name, bdbuild.name) AS device_building_name
      FROM attendance_logs al
      LEFT JOIN employees e ON e.id = al.employee_id
      LEFT JOIN buildings sbuild ON sbuild.id = al.scheduled_building_id
      LEFT JOIN buildings dbuild ON dbuild.id = al.device_building_id
      LEFT JOIN biometrics_devices bd ON bd.id = al.device_id
      LEFT JOIN buildings bdbuild ON bdbuild.id = bd.building_id
      WHERE al.device_id = ?
        AND al.employee_id IN ($employeePlaceholders)
        AND DATE(al.log_time) IN ($datePlaceholders)
        AND al.validation_status = 'wrong_building'
        AND al.created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
      ORDER BY al.log_time DESC, al.id DESC
      LIMIT 1
    ");
    $st->execute($params);
    $row = $st->fetch();

    return $row ?: null;
  }

  private function wrongBuildingLcdAlertAlreadySent(int $deviceId, int $logId): bool {
    if ($deviceId <= 0 || $logId <= 0) {
      return false;
    }

    $path = $this->wrongBuildingLcdAlertStatePath($deviceId);
    if ($path === null || !is_file($path)) {
      return false;
    }

    $raw = @file_get_contents($path);
    $state = is_string($raw) ? json_decode($raw, true) : null;

    if (!is_array($state) || (int)($state['last_log_id'] ?? 0) !== $logId) {
      return false;
    }

    $sentAt = (int)($state['sent_at'] ?? 0);
    return $sentAt > 0 && (time() - $sentAt) < 300;
  }

  private function rememberWrongBuildingLcdAlert(int $deviceId, int $logId): void {
    if ($deviceId <= 0 || $logId <= 0) {
      return;
    }

    $path = $this->wrongBuildingLcdAlertStatePath($deviceId);
    if ($path === null) {
      return;
    }

    @file_put_contents($path, json_encode([
      'last_log_id' => $logId,
      'sent_at' => time(),
    ], JSON_UNESCAPED_SLASHES));
  }

  private function wrongBuildingLcdAlertStatePath(int $deviceId): ?string {
    $dir = $this->wrongBuildingRealtimeStateDir();
    return $dir !== null ? $dir . '/wrong_building_lcd_device_' . $deviceId . '.json' : null;
  }

  private function wrongBuildingRealtimeStateDir(): ?string {
    $dir = dirname(__DIR__) . '/storage/realtime_sync';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
      return null;
    }

    return $dir;
  }

  // Keep biometric imports aligned with the schedule source of truth before raw logs are accepted.
  private function filterAttendanceRowsWithApprovedSchedules(array $rows): array {
    if (empty($rows)) {
      return [
        'rows' => [],
        'no_schedule_rejected' => 0,
        'wrong_building_rejected' => 0,
      ];
    }

    $employeeIds = [];
    $workDates = [];
    $rowScheduleContexts = [];
    $deviceBuildingIds = $this->attendanceDeviceBuildingIdsForRows($rows);

    foreach ($rows as $index => $row) {
      $employeeId = (int)($row['employee_id'] ?? 0);
      if ($employeeId <= 0) {
        continue;
      }

      $workDate = $this->attendanceWorkDateFromLogTime($row['log_time'] ?? null);
      if ($workDate === null) {
        continue;
      }

      $employeeIds[$employeeId] = $employeeId;
      $candidateDates = $this->attendanceCandidateScheduleDates($workDate);
      foreach ($candidateDates as $candidateDate) {
        $workDates[$candidateDate] = $candidateDate;
      }

      $logTs = strtotime((string)($row['log_time'] ?? ''));
      if ($logTs === false) {
        continue;
      }

      $rowScheduleContexts[$index] = [
        'employee_id' => $employeeId,
        'work_date' => $workDate,
        'log_ts' => $logTs,
        'candidate_dates' => $candidateDates,
        'device_building_id' => $this->attendanceDeviceBuildingIdForRow($row, $deviceBuildingIds),
      ];
    }

    if (empty($rowScheduleContexts)) {
      return [
        'rows' => $rows,
        'no_schedule_rejected' => 0,
        'wrong_building_rejected' => 0,
      ];
    }

    $schedulesByEmployee = $this->attendanceApprovedScheduleRows(
      array_values($employeeIds),
      array_values($workDates)
    );

    $acceptedRows = [];
    $noScheduleRejected = 0;
    $wrongBuildingRejected = 0;

    foreach ($rows as $index => $row) {
      $context = $rowScheduleContexts[$index] ?? null;
      if ($context === null) {
        $acceptedRows[] = $row;
        continue;
      }

      $employeeId = (int)$context['employee_id'];
      $workDate = (string)($context['work_date'] ?? '');
      $logTs = (int)$context['log_ts'];
      $deviceBuildingId = isset($context['device_building_id']) ? (int)$context['device_building_id'] : null;
      $directSchedules = $workDate !== ''
        ? ($schedulesByEmployee[$employeeId][$workDate] ?? [])
        : [];
      $matchedDirectSchedules = $this->attendanceSchedulesMatchingLogTime($logTs, $directSchedules);

      if (!empty($matchedDirectSchedules) && $this->attendanceSchedulesAllowDeviceBuilding($matchedDirectSchedules, $deviceBuildingId)) {
        $acceptedRows[] = $row;
        continue;
      }

      $candidateSchedules = [];
      foreach (($context['candidate_dates'] ?? []) as $candidateDate) {
        if ($candidateDate === $workDate) {
          continue;
        }

        foreach (($schedulesByEmployee[$employeeId][$candidateDate] ?? []) as $schedule) {
          $candidateSchedules[] = $schedule;
        }
      }

      $matchedCandidateSchedules = $this->attendanceSchedulesMatchingLogTime($logTs, $candidateSchedules);
      if (!empty($matchedCandidateSchedules) && $this->attendanceSchedulesAllowDeviceBuilding($matchedCandidateSchedules, $deviceBuildingId)) {
        $acceptedRows[] = $row;
        continue;
      }

      if (!empty($directSchedules) || !empty($matchedCandidateSchedules)) {
        $wrongBuildingRejected++;
        continue;
      }

      $noScheduleRejected++;
    }

    return [
      'rows' => $acceptedRows,
      'no_schedule_rejected' => $noScheduleRejected,
      'wrong_building_rejected' => $wrongBuildingRejected,
    ];
  }

  private function attendanceApprovedScheduleRows(array $employeeIds, array $workDates): array {
    $employeeIds = array_values(array_unique(array_filter(array_map('intval', $employeeIds), static fn(int $id): bool => $id > 0)));
    $workDates = array_values(array_unique(array_filter(array_map('strval', $workDates), static fn(string $date): bool => $date !== '')));

    if (empty($employeeIds) || empty($workDates)) {
      return [];
    }

    $employeePlaceholders = implode(',', array_fill(0, count($employeeIds), '?'));
    $datePlaceholders = implode(',', array_fill(0, count($workDates), '?'));
    $params = array_merge($employeeIds, $workDates);

    $st = DB::pdo()->prepare("
      SELECT
        employee_id,
        building_id,
        work_date,
        first_duty_in,
        first_duty_out,
        second_duty_in,
        second_duty_out,
        overtime_in,
        overtime_out
      FROM employee_schedules
      WHERE employee_id IN ($employeePlaceholders)
        AND work_date IN ($datePlaceholders)
        AND (
          (first_duty_in IS NOT NULL AND first_duty_out IS NOT NULL)
          OR (second_duty_in IS NOT NULL AND second_duty_out IS NOT NULL)
          OR (overtime_in IS NOT NULL AND overtime_out IS NOT NULL)
          OR (first_duty_in IS NOT NULL AND second_duty_out IS NOT NULL)
        )
    ");
    $st->execute($params);

    $schedulesByEmployee = [];
    foreach ($st->fetchAll() as $row) {
      $employeeId = (int)($row['employee_id'] ?? 0);
      $workDate = (string)($row['work_date'] ?? '');
      if ($employeeId > 0 && $workDate !== '') {
        $schedulesByEmployee[$employeeId][$workDate][] = $row;
      }
    }

    return $schedulesByEmployee;
  }

  private function attendanceSchedulesMatchingLogTime(int $logTs, array $schedules): array {
    if ($logTs <= 0 || empty($schedules)) {
      return [];
    }

    $attendanceCfg = Config::get('payroll.attendance', []);
    $beforeMinutes = max(0, (int)($attendanceCfg['in_window_before_minutes'] ?? 240));
    $afterMinutes = max(0, (int)($attendanceCfg['out_window_after_minutes'] ?? 240));
    $matches = [];

    foreach ($schedules as $schedule) {
      $window = $this->attendanceScheduleWindow($schedule, $beforeMinutes, $afterMinutes);
      if ($window === null) {
        continue;
      }

      if ($logTs >= $window['start'] && $logTs <= $window['end']) {
        $matches[] = $schedule;
      }
    }

    return $matches;
  }

  private function attendanceSchedulesAllowDeviceBuilding(array $schedules, ?int $deviceBuildingId): bool {
    foreach ($schedules as $schedule) {
      $scheduledBuildingId = (int)($schedule['building_id'] ?? 0);
      if ($scheduledBuildingId <= 0) {
        return true;
      }

      if ($deviceBuildingId !== null && $deviceBuildingId > 0 && $scheduledBuildingId === $deviceBuildingId) {
        return true;
      }
    }

    return false;
  }

  private function attendanceDeviceBuildingIdsForRows(array $rows): array {
    $deviceIds = array_values(array_unique(array_filter(array_map(
      static fn(array $row): int => (int)($row['device_id'] ?? 0),
      $rows
    ), static fn(int $id): bool => $id > 0)));

    if (empty($deviceIds)) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($deviceIds), '?'));
    $st = DB::pdo()->prepare("SELECT id, building_id FROM biometrics_devices WHERE id IN ($placeholders)");
    $st->execute($deviceIds);

    $map = [];
    foreach ($st->fetchAll() as $row) {
      $deviceId = (int)($row['id'] ?? 0);
      $buildingId = (int)($row['building_id'] ?? 0);
      if ($deviceId > 0 && $buildingId > 0) {
        $map[$deviceId] = $buildingId;
      }
    }

    return $map;
  }

  private function attendanceDeviceBuildingIdForRow(array $row, array $deviceBuildingIds): ?int {
    $deviceId = (int)($row['device_id'] ?? 0);
    if ($deviceId <= 0) {
      return null;
    }

    return !empty($deviceBuildingIds[$deviceId]) ? (int)$deviceBuildingIds[$deviceId] : null;
  }

  private function attendanceScheduleWindow(array $schedule, int $beforeMinutes, int $afterMinutes): ?array {
    $workDate = (string)($schedule['work_date'] ?? '');
    if ($workDate === '') {
      return null;
    }

    $regularSegments = [];
    $firstIn = (string)($schedule['first_duty_in'] ?? '');
    $firstOut = (string)($schedule['first_duty_out'] ?? '');
    $secondIn = (string)($schedule['second_duty_in'] ?? '');
    $secondOut = (string)($schedule['second_duty_out'] ?? '');
    $usesSplitOvernightDuty = trim($firstIn) !== ''
      && trim($firstOut) === ''
      && trim($secondIn) === ''
      && trim($secondOut) !== '';

    if ($usesSplitOvernightDuty) {
      $segment = $this->attendanceScheduleSegment($workDate, $firstIn, $secondOut);
      if ($segment !== null) {
        $regularSegments[] = $segment;
      }
    }

    $pairs = [
      ['first_duty_in', 'first_duty_out'],
      ['second_duty_in', 'second_duty_out'],
    ];

    foreach ($pairs as $pair) {
      if ($usesSplitOvernightDuty && in_array($pair[0], ['first_duty_in', 'second_duty_in'], true)) {
        continue;
      }

      $segment = $this->attendanceScheduleSegment(
        $workDate,
        (string)($schedule[$pair[0]] ?? ''),
        (string)($schedule[$pair[1]] ?? '')
      );

      if ($segment !== null) {
        $regularSegments[] = $segment;
      }
    }

    $segments = $regularSegments;
    $overtimeSegment = $this->attendanceScheduleSegment(
      $workDate,
      (string)($schedule['overtime_in'] ?? ''),
      (string)($schedule['overtime_out'] ?? '')
    );

    if ($overtimeSegment !== null) {
      if (!empty($regularSegments)) {
        usort($regularSegments, static fn(array $a, array $b): int => (int)$a['start'] <=> (int)$b['start']);
        $firstRegularStart = (int)($regularSegments[0]['start'] ?? 0);
        $lastRegularEnd = max(array_map(static fn(array $row): int => (int)($row['end'] ?? 0), $regularSegments));
        $dayEnd = strtotime($workDate . ' 23:59:59');

        if (
          $firstRegularStart > 0
          && $lastRegularEnd > 0
          && $dayEnd !== false
          && $lastRegularEnd > $dayEnd
          && (int)$overtimeSegment['start'] < $firstRegularStart
        ) {
          $overtimeSegment['start'] += 86400;
          $overtimeSegment['end'] += 86400;
        }
      }

      $segments[] = $overtimeSegment;
    }

    if (empty($segments)) {
      return null;
    }

    return [
      'start' => min(array_column($segments, 'start')) - ($beforeMinutes * 60),
      'end' => max(array_column($segments, 'end')) + ($afterMinutes * 60),
    ];
  }

  private function attendanceScheduleSegment(string $workDate, string $startTime, string $endTime): ?array {
    $startTime = trim($startTime);
    $endTime = trim($endTime);
    if ($startTime === '' || $endTime === '') {
      return null;
    }

    $startTs = strtotime($workDate . ' ' . $startTime);
    $endTs = strtotime($workDate . ' ' . $endTime);
    if ($startTs === false || $endTs === false) {
      return null;
    }

    if ($endTs <= $startTs) {
      $endTs = strtotime('+1 day', $endTs);
      if ($endTs === false) {
        return null;
      }
    }

    return [
      'start' => $startTs,
      'end' => $endTs,
    ];
  }

  private function dutyScheduleLimitError(string $workDate, array $schedule): ?string {
    $maxDutyMinutes = $this->maxDutyMinutes();
    if ($maxDutyMinutes <= 0) {
      return null;
    }

    $dutyMinutes = $this->dutyScheduleMinutes($workDate, $schedule);
    if ($dutyMinutes <= $maxDutyMinutes) {
      return null;
    }

    return 'Duty schedule cannot exceed ' . $this->maxDutyHoursLabel() . ' hours per day.';
  }

  private function dutyScheduleMinutes(string $workDate, array $schedule): int {
    $workDate = $this->normalizeImportDateValue($workDate) ?? $workDate;
    $firstIn = $this->normalizeImportTimeValue($schedule['first_duty_in'] ?? null);
    $firstOut = $this->normalizeImportTimeValue($schedule['first_duty_out'] ?? null);
    $secondIn = $this->normalizeImportTimeValue($schedule['second_duty_in'] ?? null);
    $secondOut = $this->normalizeImportTimeValue($schedule['second_duty_out'] ?? null);
    $overtimeIn = $this->normalizeImportTimeValue($schedule['overtime_in'] ?? null);
    $overtimeOut = $this->normalizeImportTimeValue($schedule['overtime_out'] ?? null);

    $minutes = 0;
    if ($firstIn !== null && $firstOut === null && $secondIn === null && $secondOut !== null) {
      $minutes += $this->dutySegmentMinutes($workDate, $firstIn, $secondOut);
    } else {
      $minutes += $this->dutySegmentMinutes($workDate, $firstIn, $firstOut);
      $minutes += $this->dutySegmentMinutes($workDate, $secondIn, $secondOut);
    }

    $minutes += $this->dutySegmentMinutes($workDate, $overtimeIn, $overtimeOut);

    return $minutes;
  }

  private function dutySegmentMinutes(string $workDate, ?string $startTime, ?string $endTime): int {
    if ($startTime === null || $endTime === null) {
      return 0;
    }

    $startTs = strtotime($workDate . ' ' . $startTime . ':00');
    $endTs = strtotime($workDate . ' ' . $endTime . ':00');
    if ($startTs === false || $endTs === false) {
      return 0;
    }

    if ($endTs <= $startTs) {
      $endTs = strtotime('+1 day', $endTs);
    }

    if ($endTs === false || $endTs <= $startTs) {
      return 0;
    }

    return max(0, (int)round(($endTs - $startTs) / 60));
  }

  private function maxDutyMinutes(): int {
    $hours = (float)Config::get('payroll.period.max_duty_hours', 16);
    return $hours > 0 ? (int)round($hours * 60) : 0;
  }

  private function maxDutyHoursLabel(): string {
    $hours = (float)Config::get('payroll.period.max_duty_hours', 16);
    return rtrim(rtrim(number_format($hours, 2, '.', ''), '0'), '.');
  }

  private function attendanceCandidateScheduleDates(string $workDate): array {
    $ts = strtotime($workDate . ' 00:00:00');
    if ($ts === false) {
      return [$workDate];
    }

    return [
      date('Y-m-d', strtotime('-1 day', $ts)),
      date('Y-m-d', $ts),
      date('Y-m-d', strtotime('+1 day', $ts)),
    ];
  }

  private function attendanceWorkDateFromLogTime($value): ?string {
    $value = trim((string)$value);
    if ($value === '') {
      return null;
    }

    $ts = strtotime(str_replace('/', '-', $value));
    return $ts !== false ? date('Y-m-d', $ts) : null;
  }

  private function attendanceAutoSyncDevices(array $user, int $preferredDeviceId, ?int $agencyId): array {
    if ($preferredDeviceId > 0) {
      $device = BiometricsDevice::find($preferredDeviceId);
      if (!$device || !$this->canAccessBiometricsDevice($user, $device) || (int)($device['is_active'] ?? 0) !== 1) {
        return [];
      }

      return [$device];
    }

    $devices = $this->biometricsDevicesForUser($user);

    if ($agencyId !== null && $agencyId > 0) {
      $agency = Agency::find($agencyId);
      $agencyBuildingIds = $agency ? Agency::assignedBuildingIds($agency) : [];
      $devices = array_values(array_filter($devices, static function (array $device) use ($agencyBuildingIds): bool {
        $buildingId = (int)($device['building_id'] ?? 0);
        return $buildingId > 0 && in_array($buildingId, $agencyBuildingIds, true);
      }));
    }

    return array_values(array_filter($devices, static function (array $device): bool {
      $ip = trim((string)($device['ip_address'] ?? ''));
      $port = (int)($device['port'] ?? 4370);

      return (int)($device['is_active'] ?? 0) === 1
        && $ip !== ''
        && filter_var($ip, FILTER_VALIDATE_IP)
        && $port > 0
        && $port <= 65535;
    }));
  }

  private function attendanceRealtimeSyncIntervalSeconds(): int {
    $seconds = (int)($_ENV['ATTENDANCE_REALTIME_SYNC_INTERVAL'] ?? 10);

    if ($seconds < 5) {
      return 5;
    }

    if ($seconds > 300) {
      return 300;
    }

    return $seconds;
  }

  private function attendanceRealtimeEnrollmentPushIntervalSeconds(): int {
    $seconds = (int)($_ENV['ATTENDANCE_REALTIME_ENROLLMENT_PUSH_INTERVAL'] ?? 300);

    if ($seconds < 60) {
      return 60;
    }

    if ($seconds > 3600) {
      return 3600;
    }

    return $seconds;
  }

  private function attendanceRealtimeSyncEnabled(): bool {
    return filter_var(
      $_ENV['ATTENDANCE_REALTIME_SYNC_ENABLED'] ?? '1',
      FILTER_VALIDATE_BOOLEAN
    );
  }

  private function attendanceRealtimeEnrollmentPushEnabled(): bool {
    return filter_var(
      $_ENV['ATTENDANCE_REALTIME_ENROLLMENT_PUSH_ENABLED'] ?? '0',
      FILTER_VALIDATE_BOOLEAN
    );
  }

  private function runAttendanceRealtimeEnrollmentPush(array $device, int $userId, int $interval): array {
    $buildingId = (int)($device['building_id'] ?? 0);
    if ($buildingId <= 0) {
      return [
        'status' => 'skipped',
        'message' => 'Device has no assigned building.',
      ];
    }

    $sourceDevice = $this->attendanceEnrollmentDeviceForBuilding($buildingId);
    if (!$sourceDevice) {
      return [
        'status' => 'skipped',
        'message' => 'No active enrollment device found for this building.',
      ];
    }

    $sourceDeviceId = (int)($sourceDevice['id'] ?? 0);
    $gate = $this->beginAttendanceRealtimeBuildingTask(
      $sourceDeviceId > 0 ? $sourceDeviceId : $buildingId,
      'enrollment_push_source',
      $interval,
      'Enrollment push is already running.',
      'Enrollment push was checked moments ago.'
    );

    if (empty($gate['allowed'])) {
      return [
        'status' => 'skipped',
        'message' => (string)($gate['message'] ?? 'Enrollment push was checked moments ago.'),
        'next_check_seconds' => (int)($gate['next_check_seconds'] ?? $interval),
      ];
    }

    try {
      $result = ZKEnrollmentPushService::pushBuildingEnrollments($sourceDevice);

      $replicated = (int)($result['replicated_writes'] ?? 0);
      $failed = (int)($result['failed_writes'] ?? 0);
      $deviceFailures = (int)($result['device_failures'] ?? 0);

      // Automatic enrollment checks run continuously. Audit only actual
      // successful replication; routine offline-device failures are returned
      // in realtime status without filling the audit table.
      if ($replicated > 0) {
        AuditLog::log(
          $userId,
          'Attendance Realtime Enrollment Push',
          "Scope: All active devices\nBuilding ID: {$buildingId}\nSource Device ID: {$sourceDeviceId}\nReplicated Writes: {$replicated}\nFailed Writes: {$failed}\nDevice Failures: {$deviceFailures}\nMessage: " . (string)($result['message'] ?? '')
        );
      }

      $this->finishAttendanceRealtimeTask($gate, $failed <= 0 && $deviceFailures <= 0);

      return [
        'status' => 'pushed',
        'replicated_writes' => $replicated,
        'failed_writes' => $failed,
        'device_failures' => $deviceFailures,
        'eligible_users' => (int)($result['eligible_users'] ?? 0),
        'target_devices' => (int)($result['target_devices'] ?? 0),
        'message' => (string)($result['message'] ?? ''),
      ];
    } catch (\Throwable $e) {
      // Respect the configured enrollment-push interval after a connectivity
      // failure. Immediate retry on every heartbeat previously created large
      // volumes of identical timeout audit rows.
      $this->finishAttendanceRealtimeTask($gate, true);

      return [
        'status' => 'failed',
        'replicated_writes' => 0,
        'failed_writes' => 0,
        'device_failures' => 1,
        'message' => $e->getMessage(),
      ];
    }
  }

  private function attendanceEnrollmentDeviceForBuilding(int $buildingId): ?array {
    $fallback = null;

    foreach (BiometricsDevice::activeByBuilding($buildingId) as $device) {
      if ((int)($device['is_enrollment_device'] ?? 0) === 1) {
        return $device;
      }
    }

    foreach (BiometricsDevice::all() as $device) {
      if ((int)($device['is_enrollment_device'] ?? 0) !== 1 || (int)($device['is_active'] ?? 0) !== 1) {
        continue;
      }

      if ($fallback === null) {
        $fallback = $device;
      }
    }

    return $fallback;
  }

  private function beginAttendanceRealtimeBuildingTask(
    int $buildingId,
    string $task,
    int $interval,
    string $runningMessage,
    string $recentMessage
  ): array {
    $buildingId = (int)$buildingId;
    $safeTask = preg_replace('/[^a-z0-9_\\-]/i', '_', $task) ?: 'task';
    $startedAt = time();
    $dir = dirname(__DIR__) . '/storage/realtime_sync';

    if ($buildingId <= 0 || (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir))) {
      return [
        'allowed' => true,
        'started_at' => $startedAt,
      ];
    }

    $statePath = $dir . '/' . $safeTask . '_building_' . $buildingId . '.json';
    $lockPath = $dir . '/' . $safeTask . '_building_' . $buildingId . '.lock';
    $lock = @fopen($lockPath, 'c+');

    if (!$lock) {
      return [
        'allowed' => true,
        'state_path' => $statePath,
        'started_at' => $startedAt,
      ];
    }

    if (!@flock($lock, LOCK_EX | LOCK_NB)) {
      @fclose($lock);
      return [
        'allowed' => false,
        'message' => $runningMessage,
        'next_check_seconds' => $interval,
      ];
    }

    $lastSyncAt = 0;
    $lastStatus = '';
    if (is_file($statePath)) {
      $raw = @file_get_contents($statePath);
      $state = is_string($raw) ? json_decode($raw, true) : null;
      if (is_array($state)) {
        $lastSyncAt = max(
          (int)($state['last_started_at'] ?? 0),
          (int)($state['last_finished_at'] ?? 0)
        );
        $lastStatus = strtolower(trim((string)($state['last_status'] ?? '')));
      }
    }

    $elapsed = $lastSyncAt > 0 ? ($startedAt - $lastSyncAt) : $interval;
    if ($lastSyncAt > 0 && $elapsed < $interval && $lastStatus !== 'failed') {
      @flock($lock, LOCK_UN);
      @fclose($lock);

      return [
        'allowed' => false,
        'message' => $recentMessage,
        'next_check_seconds' => max(1, $interval - $elapsed),
      ];
    }

    @file_put_contents($statePath, json_encode([
      'last_started_at' => $startedAt,
      'last_finished_at' => null,
      'last_status' => 'running',
      'building_id' => $buildingId,
      'task' => $safeTask,
    ], JSON_UNESCAPED_SLASHES));

    return [
      'allowed' => true,
      'lock' => $lock,
      'state_path' => $statePath,
      'started_at' => $startedAt,
    ];
  }

  private function finishAttendanceRealtimeTask(array $gate, bool $ok): void {
    if (!empty($gate['state_path'])) {
      @file_put_contents((string)$gate['state_path'], json_encode([
        'last_started_at' => (int)($gate['started_at'] ?? time()),
        'last_finished_at' => time(),
        'last_status' => $ok ? 'ok' : 'failed',
      ], JSON_UNESCAPED_SLASHES));
    }

    if (isset($gate['lock']) && is_resource($gate['lock'])) {
      @flock($gate['lock'], LOCK_UN);
      @fclose($gate['lock']);
    }
  }

  private function beginAttendanceRealtimeDeviceSync(int $deviceId, int $interval): array {
    $startedAt = time();
    $dir = dirname(__DIR__) . '/storage/realtime_sync';

    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
      return [
        'allowed' => true,
        'started_at' => $startedAt,
      ];
    }

    $statePath = $dir . '/device_' . $deviceId . '.json';
    $lockPath = $dir . '/device_' . $deviceId . '.lock';
    $lock = @fopen($lockPath, 'c+');

    if (!$lock) {
      return [
        'allowed' => true,
        'state_path' => $statePath,
        'started_at' => $startedAt,
      ];
    }

    if (!@flock($lock, LOCK_EX | LOCK_NB)) {
      @fclose($lock);
      return [
        'allowed' => false,
        'message' => 'Device sync is already running.',
        'next_check_seconds' => $interval,
      ];
    }

    $lastSyncAt = 0;
    $lastStatus = '';
    if (is_file($statePath)) {
      $raw = @file_get_contents($statePath);
      $state = is_string($raw) ? json_decode($raw, true) : null;
      if (is_array($state)) {
        $lastSyncAt = max(
          (int)($state['last_started_at'] ?? 0),
          (int)($state['last_finished_at'] ?? 0)
        );
        $lastStatus = strtolower(trim((string)($state['last_status'] ?? '')));
        if ($lastStatus === 'running') {
          $lastStatus = strtolower(trim((string)($state['previous_status'] ?? '')));
        }
      }
    }

    $elapsed = $lastSyncAt > 0 ? ($startedAt - $lastSyncAt) : $interval;
    if ($lastSyncAt > 0 && $elapsed < $interval) {
      @flock($lock, LOCK_UN);
      @fclose($lock);

      return [
        'allowed' => false,
        'message' => 'Device was checked moments ago.',
        'next_check_seconds' => max(1, $interval - $elapsed),
      ];
    }

    @file_put_contents($statePath, json_encode([
      'last_started_at' => $startedAt,
      'last_finished_at' => null,
      'last_status' => 'running',
      'previous_status' => $lastStatus,
    ], JSON_UNESCAPED_SLASHES));

    return [
      'allowed' => true,
      'lock' => $lock,
      'state_path' => $statePath,
      'started_at' => $startedAt,
    ];
  }

  private function finishAttendanceRealtimeDeviceSync(array $gate, bool $ok): void {
    if (!empty($gate['state_path'])) {
      @file_put_contents((string)$gate['state_path'], json_encode([
        'last_started_at' => (int)($gate['started_at'] ?? time()),
        'last_finished_at' => time(),
        'last_status' => $ok ? 'ok' : 'failed',
      ], JSON_UNESCAPED_SLASHES));
    }

    if (isset($gate['lock']) && is_resource($gate['lock'])) {
      @flock($gate['lock'], LOCK_UN);
      @fclose($gate['lock']);
    }
  }

  private function attendanceRealtimeStatusText(array $stats): string {
    $checkedAt = date('M d, Y h:i:s A');
    $rejectedSummary = $this->attendanceRealtimeRejectedSummary($stats);
    $pushSummary = $this->attendanceRealtimeEnrollmentPushSummary($stats);
    $timesheetSummary = $this->attendanceRealtimeTimesheetSummary($stats);
    $lcdSummary = $this->attendanceRealtimeLcdAlertSummary($stats);
    $accessSummary = $this->attendanceRealtimeAccessBlockSummary($stats);
    $nameSummary = $this->attendanceRealtimeNameWarningSummary($stats);

    if ((int)$stats['devices'] <= 0) {
      return 'Realtime sync waiting for an active saved biometrics device.';
    }

    if ((int)$stats['inserted'] > 0) {
      $message = 'Realtime synced ' . (int)$stats['inserted'] . ' new log(s)';
      if ($rejectedSummary !== '') {
        $message .= ' and rejected ' . $rejectedSummary;
      }
      if ($pushSummary !== '') {
        $message .= '. ' . $pushSummary;
      }
      if ($timesheetSummary !== '') {
        $message .= '. ' . $timesheetSummary;
      }
      if ($lcdSummary !== '') {
        $message .= '. ' . $lcdSummary;
      }
      if ($accessSummary !== '') {
        $message .= '. ' . $accessSummary;
      }
      if ($nameSummary !== '') {
        $message .= '. ' . $nameSummary;
      }
      return $message . ' at ' . $checkedAt . '.';
    }

    if ((int)($stats['remapped'] ?? 0) > 0) {
      $message = 'Realtime remapped ' . (int)$stats['remapped'] . ' existing log(s)';
      if ($rejectedSummary !== '') {
        $message .= ' and rejected ' . $rejectedSummary;
      }
      if ($pushSummary !== '') {
        $message .= '. ' . $pushSummary;
      }
      if ($timesheetSummary !== '') {
        $message .= '. ' . $timesheetSummary;
      }
      if ($lcdSummary !== '') {
        $message .= '. ' . $lcdSummary;
      }
      if ($accessSummary !== '') {
        $message .= '. ' . $accessSummary;
      }
      if ($nameSummary !== '') {
        $message .= '. ' . $nameSummary;
      }
      return $message . ' at ' . $checkedAt . '.';
    }

    if ($rejectedSummary !== '') {
      $message = 'Realtime rejected ' . $rejectedSummary;
      if ($pushSummary !== '') {
        $message .= '. ' . $pushSummary;
      }
      if ($timesheetSummary !== '') {
        $message .= '. ' . $timesheetSummary;
      }
      if ($lcdSummary !== '') {
        $message .= '. ' . $lcdSummary;
      }
      if ($accessSummary !== '') {
        $message .= '. ' . $accessSummary;
      }
      if ($nameSummary !== '') {
        $message .= '. ' . $nameSummary;
      }
      return $message . ' at ' . $checkedAt . '.';
    }

    if ($timesheetSummary !== '') {
      $message = $timesheetSummary;
      if ($pushSummary !== '') {
        $message .= '. ' . $pushSummary;
      }
      if ($lcdSummary !== '') {
        $message .= '. ' . $lcdSummary;
      }
      if ($accessSummary !== '') {
        $message .= '. ' . $accessSummary;
      }
      if ($nameSummary !== '') {
        $message .= '. ' . $nameSummary;
      }
      return $message . ' at ' . $checkedAt . '.';
    }

    if ($pushSummary !== '') {
      $message = $pushSummary;
      if ($lcdSummary !== '') {
        $message .= '. ' . $lcdSummary;
      }
      if ($accessSummary !== '') {
        $message .= '. ' . $accessSummary;
      }
      if ($nameSummary !== '') {
        $message .= '. ' . $nameSummary;
      }
      return $message . ' at ' . $checkedAt . '.';
    }

    if ($lcdSummary !== '') {
      $message = $lcdSummary;
      if ($accessSummary !== '') {
        $message .= '. ' . $accessSummary;
      }
      if ($nameSummary !== '') {
        $message .= '. ' . $nameSummary;
      }
      return $message . ' at ' . $checkedAt . '.';
    }

    if ($accessSummary !== '') {
      $message = $accessSummary;
      if ($nameSummary !== '') {
        $message .= '. ' . $nameSummary;
      }
      return $message . ' at ' . $checkedAt . '.';
    }

    if ($nameSummary !== '') {
      return $nameSummary . ' at ' . $checkedAt . '.';
    }

    if ((int)$stats['attempted'] > 0 && (int)$stats['failed'] >= (int)$stats['attempted']) {
      return 'Realtime sync could not reach the device. Retrying...';
    }

    if ((int)$stats['attempted'] > 0) {
      return 'Realtime checked at ' . $checkedAt . '. No new logs.';
    }

    return 'Realtime sync active. Next device check soon.';
  }

  private function attendanceRealtimeRejectedSummary(array $stats): string {
    $parts = [];
    $noSchedule = (int)($stats['no_schedule_rejected'] ?? 0);
    $wrongBuilding = (int)($stats['wrong_building_rejected'] ?? 0);

    if ($noSchedule > 0) {
      $parts[] = $noSchedule . ' unscheduled log(s)';
    }

    if ($wrongBuilding > 0) {
      $parts[] = $wrongBuilding . ' wrong-building log(s)';
    }

    return implode(' and ', $parts);
  }

  private function attendanceRealtimeEnrollmentPushSummary(array $stats): string {
    $replicated = (int)($stats['enrollment_push_replicated'] ?? 0);
    $failed = (int)($stats['enrollment_push_failed'] ?? 0);
    $deviceFailures = (int)($stats['enrollment_push_device_failures'] ?? 0);

    if ($replicated > 0) {
      return 'Auto-pushed ' . $replicated . ' enrollment write(s)';
    }

    if ($failed > 0 || $deviceFailures > 0) {
      return 'Auto-push could not reach one or more enrollment devices';
    }

    return '';
  }

  private function attendanceRealtimeTimesheetSummary(array $stats): string {
    $generated = (int)($stats['timesheets_generated'] ?? 0);
    if ($generated <= 0) {
      return '';
    }

    $agencies = (int)($stats['timesheet_agencies'] ?? 0);
    return 'Realtime refreshed ' . $generated . ' timesheet row(s)'
      . ($agencies > 0 ? ' across ' . $agencies . ' agenc' . ($agencies === 1 ? 'y' : 'ies') : '');
  }

  private function attendanceRealtimeLcdAlertSummary(array $stats): string {
    $shown = (int)($stats['wrong_building_lcd_alerts'] ?? 0);
    $failed = (int)($stats['wrong_building_lcd_failures'] ?? 0);

    if ($shown > 0) {
      return 'Sent ' . $shown . ' wrong-building K40 screen alert(s)';
    }

    if ($failed > 0) {
      return 'Could not send wrong-building K40 screen alert';
    }

    return '';
  }

  private function attendanceRealtimeAccessBlockSummary(array $stats): string {
    $blocked = (int)($stats['wrong_building_access_blocked'] ?? 0);
    $restored = (int)($stats['wrong_building_access_restored'] ?? 0);
    $failed = (int)($stats['wrong_building_access_failures'] ?? 0);
    $parts = [];

    if ($blocked > 0) {
      $parts[] = 'blocked ' . $blocked . ' wrong-building/no-duty K40 user(s)';
    }

    if ($restored > 0) {
      $parts[] = 'restored ' . $restored . ' K40 user access record(s)';
    }

    if ($failed > 0) {
      $parts[] = 'could not update ' . $failed . ' K40 access action(s)';
    }

    return implode(', ', $parts);
  }

  private function attendanceRealtimeNameWarningSummary(array $stats): string {
    $overridden = (int)($stats['wrong_building_name_overrides'] ?? 0);
    $restored = (int)($stats['wrong_building_name_restores'] ?? 0);
    $failed = (int)($stats['wrong_building_name_failures'] ?? 0);
    $parts = [];

    if ($overridden > 0) {
      $parts[] = 'applied ' . $overridden . ' K40 warning name(s)';
    }

    if ($restored > 0) {
      $parts[] = 'restored ' . $restored . ' K40 name(s)';
    }

    if ($failed > 0) {
      $parts[] = 'could not update ' . $failed . ' K40 warning name(s)';
    }

    return implode(', ', $parts);
  }

  private function buildAttendanceIndexDataWithFilters(
    array $u,
    string $from,
    string $to,
    ?int $agencyId,
    ?int $buildingId = null,
    ?int $employeeId = null
  ): array {
    $oldGet = $_GET;

    $_GET['from'] = $from;
    $_GET['to'] = $to;
    if ($agencyId !== null && $agencyId > 0) {
      $_GET['agency_id'] = (string)$agencyId;
    } else {
      unset($_GET['agency_id']);
    }
    if ($buildingId !== null && $buildingId > 0) {
      $_GET['building_id'] = (string)$buildingId;
    } else {
      unset($_GET['building_id']);
    }
    if ($employeeId !== null && $employeeId > 0) {
      $_GET['employee_id'] = (string)$employeeId;
    } else {
      unset($_GET['employee_id']);
    }

    try {
      return $this->buildAttendanceIndexData($u);
    } finally {
      $_GET = $oldGet;
    }
  }

  public function generateTimesheets(): void {
    Auth::requireRole('operation','agency');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $buildingId = (int)($_POST['building_id'] ?? 0);
    $currentCutoffRange = CutoffPeriod::currentRange();
    $from = CutoffPeriod::normalizeDate($_POST['from'] ?? '') ?? $currentCutoffRange['from'];
    $to = CutoffPeriod::normalizeCutoffEndDate($_POST['to'] ?? '') ?? $currentCutoffRange['to'];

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

    if ($buildingId > 0 && !$this->canAccessAgencyBuilding($u, $agencyId, $buildingId)) {
      flash_set('error', 'Please select a valid building for this agency.');
      $this->redirect('/attendance?from='.urlencode($from).'&to='.urlencode($to).'&agency_id='.urlencode((string)$agencyId));
      return;
    }

    $scopedBuildingId = $buildingId > 0 ? $buildingId : null;
    $res = TimesheetService::generateForAgency($agencyId, $from, $to);

    $this->upsertAttendanceApprovalGenerated($agencyId, $from, $to, (int)Auth::id(), false, $scopedBuildingId);

    AuditLog::log((int)Auth::id(), 'Timesheets Refreshed', "Agency ID: {$agencyId}\nBuilding ID: " . ($buildingId > 0 ? (string)$buildingId : 'ALL') . "\nRange: {$from} to {$to}\nGenerated: {$res['generated']}\nEmployees: {$res['employees']}");

    $approval = $this->findAttendanceApproval($agencyId, $from, $to, $scopedBuildingId);
    $stage = $this->attendanceWorkflowStage($approval, $this->approvalUsesTwoStepWorkflow($agencyId, $from, $to, $scopedBuildingId));
    flash_set('success', $this->attendanceRefreshMessage((int)$res['generated'], (int)$res['employees'], $stage));
    $redirect = '/attendance?from='.urlencode($from).'&to='.urlencode($to).'&agency_id='.urlencode((string)$agencyId);
    if ($buildingId > 0) {
      $redirect .= '&building_id=' . urlencode((string)$buildingId);
    }
    $this->redirect($redirect);
  }

  public function submitAttendance(): void {
    $this->ensureAttendanceApprovalColumns();
    Auth::requireRole('agency');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $buildingId = (int)($_POST['building_id'] ?? 0);
    $currentCutoffRange = CutoffPeriod::currentRange();
    $from = CutoffPeriod::normalizeDate($_POST['from'] ?? '') ?? $currentCutoffRange['from'];
    $to = CutoffPeriod::normalizeCutoffEndDate($_POST['to'] ?? '') ?? $currentCutoffRange['to'];
    $redirect = $this->attendanceWorkflowRedirectPath($agencyId, $from, $to, $buildingId);

    if ($agencyId <= 0) {
      flash_set('error', 'Select agency.');
      $this->redirect('/attendance');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ($buildingId <= 0) {
      $accessibleBuildingIds = $this->accessibleAttendanceBuildingIdsForAgency($u, $agencyId);
      if (count($accessibleBuildingIds) === 1) {
        $buildingId = (int)$accessibleBuildingIds[0];
        $redirect = $this->attendanceWorkflowRedirectPath($agencyId, $from, $to, $buildingId);
      }
    }

    if ($buildingId > 0 && !$this->canAccessAgencyBuilding($u, $agencyId, $buildingId)) {
      flash_set('error', 'Please select a valid building for this agency.');
      $this->redirect($this->attendanceWorkflowRedirectPath($agencyId, $from, $to));
      return;
    }

    if ($buildingId <= 0) {
      flash_set('error', 'Select the building attendance to submit.');
      $this->redirect($redirect);
      return;
    }

    $scopedBuildingId = $buildingId > 0 ? $buildingId : null;
    $timesheetCount = Timesheet::countByAgencyRange($agencyId, $from, $to, $scopedBuildingId);
    $scheduleSummary = EmployeeSchedule::scheduleSummaryByAgency($agencyId, $from, $to, $scopedBuildingId);
    $scheduleCount = (int)($scheduleSummary['total_rows'] ?? 0);
    $returnTo = strtolower(trim((string)($_POST['return_to'] ?? 'attendance')));
    $useTwoStepWorkflow = $returnTo === 'timekeeping';

    if (($useTwoStepWorkflow && $scheduleCount <= 0) || (!$useTwoStepWorkflow && $timesheetCount <= 0)) {
      $recordType = $useTwoStepWorkflow ? 'schedule rows' : 'timesheets';
      flash_set('error', $buildingId > 0
        ? "No {$recordType} found for this agency, building, and date range."
        : "No {$recordType} found for this agency and date range.");
      $this->redirect($redirect);
      return;
    }

    $workflowType = $useTwoStepWorkflow ? 'schedule' : 'attendance';

    if ($workflowType === 'attendance' && $to > date('Y-m-d')) {
      flash_set('error', 'Attendance cannot be submitted for future dates. Select an end date of today or earlier.');
      $this->redirect($redirect);
      return;
    }

    $approval = $this->findAttendanceApproval($agencyId, $from, $to, $buildingId, $workflowType);
    $stage = $this->attendanceWorkflowStage($approval, $useTwoStepWorkflow);

    if ($stage !== 'draft') {
      flash_set('error', $this->attendanceSubmitBlockedMessage($stage));
      $this->redirect($redirect);
      return;
    }

    if ($workflowType === 'attendance') {
      $overlappingApproval = $this->findOverlappingLockedAttendanceApproval($agencyId, $from, $to, $buildingId);
      if ($overlappingApproval !== null) {
        $existingFrom = trim((string)($overlappingApproval['period_start'] ?? ''));
        $existingTo = trim((string)($overlappingApproval['period_end'] ?? ''));
        flash_set('error', "This attendance overlaps the already submitted period {$existingFrom} to {$existingTo}. Return or remove that submission before submitting another overlapping period.");
        $this->redirect($redirect);
        return;
      }
    }

    $this->markAttendanceSubmitted($agencyId, $from, $to, (int)Auth::id(), $buildingId, $workflowType);

    AuditLog::log((int)Auth::id(), 'Attendance Submitted by Agency',
      "Agency ID: {$agencyId}\nBuilding ID: " . ($buildingId > 0 ? (string)$buildingId : 'ALL') . "\nRange: {$from} to {$to}\nTimesheets: {$timesheetCount}\nSchedule Rows: {$scheduleCount}"
    );

    $notificationTitle = $useTwoStepWorkflow ? 'Schedule Period Submitted' : 'Attendance Submitted';
    $notificationMessage = $useTwoStepWorkflow
      ? "Agency #{$agencyId}, building #{$buildingId}, schedule period {$from} to {$to} was submitted for BU Operation review."
      : "Attendance for agency #{$agencyId}, building #{$buildingId}, from {$from} to {$to} was submitted for review.";

    $this->pushWorkflowNotification(
      $this->notificationRecipients($agencyId, ['agency'], ['admin', 'operation'], [(int)Auth::id()]),
      'attendance_submitted',
      $notificationTitle,
      $notificationMessage,
      $this->attendanceWorkflowNotificationPath($useTwoStepWorkflow ? '/timekeeping' : '/attendance', $agencyId, $from, $to, $buildingId)
    );

    flash_set('success', 'Attendance submitted by agency to BU Operation for approval.');
    $returnTo = strtolower(trim((string)($_POST['return_to'] ?? 'attendance')));
    $this->redirect($returnTo === 'timekeeping' ? '/timekeeping' : $redirect);
  }

  public function approveAttendanceByOperation(): void {
    $this->ensureAttendanceApprovalColumns();
    Auth::requireRole('operation');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $buildingId = (int)($_POST['building_id'] ?? 0);
    $currentCutoffRange = CutoffPeriod::currentRange();
    $from = CutoffPeriod::normalizeDate($_POST['from'] ?? '') ?? $currentCutoffRange['from'];
    $to = CutoffPeriod::normalizeCutoffEndDate($_POST['to'] ?? '') ?? $currentCutoffRange['to'];
    $remarks = $this->normalizeDecisionRemarks((string)($_POST['remarks'] ?? ''));
    $redirect = $this->attendanceWorkflowRedirectPath($agencyId, $from, $to, $buildingId);
    $returnTo = strtolower(trim((string)($_POST['return_to'] ?? 'attendance')));
    $isSchedulePeriod = $returnTo === 'timekeeping';

    if ($agencyId <= 0) {
      flash_set('error', 'Select agency.');
      $this->redirect('/attendance');
      return;
    }

    $u = Auth::user();
    $canAccessApprovalAgency = $isSchedulePeriod
      ? $this->canAccessSchedulingAgency($u, $agencyId)
      : $this->canAccessAgency($u, $agencyId);
    if (!$canAccessApprovalAgency) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $agency = Agency::find($agencyId);
    if (!$agency || strtolower(trim(($agency['category'] ?? ''))) !== 'housekeeping') {
      flash_set('error', 'BU Operation can only approve housekeeping agency attendance.');
      $this->redirect($redirect);
      return;
    }

    if ($buildingId <= 0) {
      $buildingId = $this->autoSelectedAttendanceApprovalBuildingId($u, $agencyId, $from, $to, $isSchedulePeriod);
      if ($buildingId > 0) {
        $redirect = $this->attendanceWorkflowRedirectPath($agencyId, $from, $to, $buildingId);
      }
    }

    $canReviewApprovalBuilding = $isSchedulePeriod
      ? $this->canReviewScheduleAgencyBuilding($u, $agencyId, $buildingId)
      : $this->canReviewAgencyBuilding($u, $agencyId, $buildingId);
    if ($buildingId <= 0 || !$canReviewApprovalBuilding) {
      flash_set('error', 'Select a valid building attendance to approve.');
      $this->redirect($redirect);
      return;
    }

    $workflowType = $isSchedulePeriod ? 'schedule' : 'attendance';
    $approval = $this->findAttendanceApproval($agencyId, $from, $to, $buildingId, $workflowType);
    $stage = $isSchedulePeriod
      ? $this->scheduleWorkflowStage($approval, $agency)
      : $this->attendanceWorkflowStage($approval, false);

    if ($stage !== 'agency_submitted') {
      flash_set('error', 'BU Operation can approve only submitted attendance.');
      $this->redirect($redirect);
      return;
    }

    if (!$this->hasMinimumDecisionRemarkWords($remarks)) {
      flash_set('error', 'Approval remarks must contain at least 5 words.');
      $this->redirect($redirect);
      return;
    }

    $reviewerId = (int)Auth::id();
    $this->markAttendanceOperationApproved($agencyId, $from, $to, $reviewerId, $remarks, $buildingId, $workflowType);

    AuditLog::log((int)Auth::id(), 'Attendance Approved by BU Operation',
      "Agency ID: {$agencyId}\nBuilding ID: {$buildingId}\nRange: {$from} to {$to}\nRemarks: {$remarks}"
    );

    if ($isSchedulePeriod) {
      $this->pushWorkflowNotification(
        $this->notificationRecipients($agencyId, ['agency'], ['admin', 'bu_head'], [(int)Auth::id()]),
        'schedule_operation_approved',
        'Schedule Period Waiting for BU Head',
        "Schedule period for agency #{$agencyId}, building #{$buildingId}, from {$from} to {$to} was approved by BU Operation and is waiting for BU Head final approval.",
        '/timekeeping?agency_id=' . urlencode((string)$agencyId) . '&building_id=' . urlencode((string)$buildingId) . '&from=' . urlencode($from) . '&to=' . urlencode($to)
      );

      flash_set('success', 'Schedule period approved by BU Operation. Forwarded to BU Head for final approval.');
    } else {
      $this->pushWorkflowNotification(
        $this->notificationRecipients($agencyId, ['agency', 'finance'], ['admin'], [(int)Auth::id()]),
        'attendance_operation_approved',
        'Attendance Approved by BU Operation',
        "Attendance for agency #{$agencyId}, building #{$buildingId}, from {$from} to {$to} was approved by BU Operation and is ready for billing preparation.",
        '/attendance?agency_id=' . urlencode((string)$agencyId) . '&building_id=' . urlencode((string)$buildingId) . '&from=' . urlencode($from) . '&to=' . urlencode($to)
      );

      flash_set('success', 'Attendance approved by BU Operation and ready for billing preparation.');
    }
    $this->redirect($redirect);
  }

  public function approveAttendanceByBuHead(): void {
    $this->ensureAttendanceApprovalColumns();
    Auth::requireRole('bu_head', 'security_head');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $buildingId = (int)($_POST['building_id'] ?? 0);
    $currentCutoffRange = CutoffPeriod::currentRange();
    $from = CutoffPeriod::normalizeDate($_POST['from'] ?? '') ?? $currentCutoffRange['from'];
    $to = CutoffPeriod::normalizeCutoffEndDate($_POST['to'] ?? '') ?? $currentCutoffRange['to'];
    $remarks = $this->normalizeDecisionRemarks((string)($_POST['remarks'] ?? ''));
    $redirect = $this->attendanceWorkflowRedirectPath($agencyId, $from, $to, $buildingId);
    $returnTo = strtolower(trim((string)($_POST['return_to'] ?? 'attendance')));
    $isSchedulePeriod = $returnTo === 'timekeeping';

    if ($agencyId <= 0) {
      flash_set('error', 'Select agency.');
      $this->redirect('/attendance');
      return;
    }

    $u = Auth::user();
    $role = strtolower(trim((string)($u['role'] ?? '')));

    $canAccessApprovalAgency = $isSchedulePeriod
      ? $this->canAccessSchedulingAgency($u, $agencyId)
      : $this->canAccessAgency($u, $agencyId);
    if (!$canAccessApprovalAgency) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $agency = Agency::find($agencyId);
    $agencyCategory = strtolower(trim((string)($agency['category'] ?? '')));

    if (!$agency) {
      flash_set('error', 'Agency not found.');
      $this->redirect($redirect);
      return;
    }

    if ($role === 'bu_head' && (!$isSchedulePeriod || !in_array($agencyCategory, ['housekeeping', 'security'], true))) {
      flash_set('error', 'BU Head can final approve only housekeeping or security schedule periods.');
      $this->redirect($redirect);
      return;
    }

    if ($role === 'security_head' && $agencyCategory !== 'security') {
      flash_set('error', 'Security Head can approve only security agency schedule or attendance.');
      $this->redirect($redirect);
      return;
    }

    if ($buildingId <= 0) {
      $buildingId = $this->autoSelectedAttendanceApprovalBuildingId($u, $agencyId, $from, $to, $isSchedulePeriod);
      if ($buildingId > 0) {
        $redirect = $this->attendanceWorkflowRedirectPath($agencyId, $from, $to, $buildingId);
      }
    }

    $canReviewApprovalBuilding = $isSchedulePeriod
      ? $this->canReviewScheduleAgencyBuilding($u, $agencyId, $buildingId)
      : $this->canReviewAgencyBuilding($u, $agencyId, $buildingId);
    if ($buildingId <= 0 || !$canReviewApprovalBuilding) {
      flash_set('error', 'Select a valid building attendance to approve.');
      $this->redirect($redirect);
      return;
    }

    $workflowType = $isSchedulePeriod ? 'schedule' : 'attendance';
    $approval = $this->findAttendanceApproval($agencyId, $from, $to, $buildingId, $workflowType);

    $stage = $isSchedulePeriod
      ? $this->scheduleWorkflowStage($approval, $agency)
      : $this->attendanceWorkflowStage($approval, false);
    $requiredStage = $role === 'bu_head' ? 'operation_approved' : 'agency_submitted';
    if ($stage !== $requiredStage) {
      flash_set('error', $role === 'bu_head'
        ? 'BU Head can final approve only schedule periods already approved by BU Operation or Security Head.'
        : 'Security Head can approve only submitted security attendance or schedule periods.');
      $this->redirect($redirect);
      return;
    }

    if (!$this->hasMinimumDecisionRemarkWords($remarks)) {
      flash_set('error', 'Approval remarks must contain at least 5 words.');
      $this->redirect($redirect);
      return;
    }

    $reviewerId = (int)Auth::id();

    if ($isSchedulePeriod && $role === 'security_head') {
      $this->markAttendanceOperationApproved($agencyId, $from, $to, $reviewerId, $remarks, $buildingId, $workflowType);

      AuditLog::log($reviewerId, 'Schedule Approved by Security Head',
        "Agency ID: {$agencyId}\nBuilding ID: {$buildingId}\nRange: {$from} to {$to}\nForwarded To: BU Head\nRemarks: {$remarks}"
      );

      $this->pushWorkflowNotification(
        $this->notificationRecipients($agencyId, ['agency'], ['admin', 'bu_head'], [$reviewerId]),
        'schedule_security_approved',
        'Security Schedule Waiting for BU Head',
        "Security schedule period for agency #{$agencyId}, building #{$buildingId}, from {$from} to {$to} was approved by Security Head and is waiting for BU Head final approval.",
        '/timekeeping?agency_id=' . urlencode((string)$agencyId) . '&building_id=' . urlencode((string)$buildingId) . '&from=' . urlencode($from) . '&to=' . urlencode($to)
      );

      flash_set('success', 'Security schedule period approved by Security Head and forwarded to BU Head for final approval.');
      $this->redirect($redirect);
      return;
    }

    $approvedImportedOt = 0;
    $refreshedScheduleTimesheets = 0;

    // Attendance must be stamped approved after all payroll-affecting OT
    // synchronization. Otherwise the freshness check sees newer timesheets and
    // immediately hides this approved period from payroll voucher creation.
    if (!$isSchedulePeriod) {
      $approvedImportedOt = OvertimeRequest::approveImportedScheduleRange(
        $agencyId,
        $from,
        $to,
        $reviewerId,
        'Approved with schedule period. ' . $remarks,
        $buildingId
      );
    }

    $this->markAttendanceBuHeadApproved($agencyId, $from, $to, $reviewerId, $remarks, $buildingId, $workflowType);

    if ($isSchedulePeriod) {
      $approvedImportedOt = OvertimeRequest::approveImportedScheduleRange(
        $agencyId,
        $from,
        $to,
        $reviewerId,
        'Approved with schedule period. ' . $remarks,
        $buildingId
      );

      // Punches can arrive before a schedule completes final approval. Rebuild
      // the period now so stale no_schedule results immediately inherit the
      // newly approved duties instead of waiting for a manual refresh.
      $timesheetResult = TimesheetService::generateForAgency($agencyId, $from, $to);
      $refreshedScheduleTimesheets = (int)($timesheetResult['generated'] ?? 0);
    }

    $auditTitle = $role === 'bu_head' ? 'Schedule Approved by BU Head' : 'Attendance Approved by Security Head';
    AuditLog::log((int)Auth::id(), $auditTitle,
      "Agency ID: {$agencyId}\nBuilding ID: {$buildingId}\nRange: {$from} to {$to}\nImported OT Auto-Approved: {$approvedImportedOt}\nTimesheets Refreshed: {$refreshedScheduleTimesheets}\nRemarks: {$remarks}"
    );

    if ($isSchedulePeriod) {
      $this->pushWorkflowNotification(
        $this->notificationRecipients($agencyId, ['agency', 'finance'], ['admin'], [(int)Auth::id()]),
        'schedule_approved',
        'Schedule Period Approved',
        "Schedule period for agency #{$agencyId}, building #{$buildingId}, from {$from} to {$to} is final approved and ready for billing preparation.",
        '/timekeeping?agency_id=' . urlencode((string)$agencyId) . '&building_id=' . urlencode((string)$buildingId) . '&from=' . urlencode($from) . '&to=' . urlencode($to)
      );
      $message = 'Schedule period final approved by BU Head and ready for billing preparation.';
      if ($refreshedScheduleTimesheets > 0) {
        $message .= " Attendance refreshed: {$refreshedScheduleTimesheets}.";
      }
    } else {
      $this->pushWorkflowNotification(
        $this->notificationRecipients($agencyId, ['agency', 'finance'], ['admin'], [(int)Auth::id()]),
        'attendance_approved',
        'Attendance Approved',
        "Attendance for agency #{$agencyId}, building #{$buildingId}, from {$from} to {$to} is approved by Security Head and ready for billing preparation.",
        '/attendance?agency_id=' . urlencode((string)$agencyId) . '&building_id=' . urlencode((string)$buildingId) . '&from=' . urlencode($from) . '&to=' . urlencode($to)
      );
      $message = 'Attendance approved by Security Head and ready for billing preparation.';
    }

    if ($approvedImportedOt > 0) {
      $message .= " Imported schedule OT auto-approved: {$approvedImportedOt}.";
    }
    flash_set('success', $message);
    $this->redirect($redirect);
  }

  public function rejectAttendance(): void {
    $this->ensureAttendanceApprovalColumns();
    Auth::requireRole('operation', 'bu_head', 'security_head');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $buildingId = (int)($_POST['building_id'] ?? 0);
    $currentCutoffRange = CutoffPeriod::currentRange();
    $from = CutoffPeriod::normalizeDate($_POST['from'] ?? '') ?? $currentCutoffRange['from'];
    $to = CutoffPeriod::normalizeCutoffEndDate($_POST['to'] ?? '') ?? $currentCutoffRange['to'];
    $remarks = $this->normalizeDecisionRemarks((string)($_POST['remarks'] ?? ''));
    $redirect = $this->attendanceWorkflowRedirectPath($agencyId, $from, $to, $buildingId);
    $returnTo = strtolower(trim((string)($_POST['return_to'] ?? 'attendance')));
    $isSchedulePeriod = $returnTo === 'timekeeping';

    if ($agencyId <= 0) {
      flash_set('error', 'Select agency.');
      $this->redirect('/attendance');
      return;
    }

    $u = Auth::user();
    $canAccessApprovalAgency = $isSchedulePeriod
      ? $this->canAccessSchedulingAgency($u, $agencyId)
      : $this->canAccessAgency($u, $agencyId);
    if (!$canAccessApprovalAgency) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $role = strtolower(trim((string)($u['role'] ?? '')));
    $agency = Agency::find($agencyId);
    if (!$agency) {
      flash_set('error', 'Agency not found.');
      $this->redirect($redirect);
      return;
    }
    $agencyCategory = strtolower(trim(($agency['category'] ?? 'housekeeping')));
    if (($role === 'operation' && $agencyCategory !== 'housekeeping')
        || ($role === 'bu_head' && (!$isSchedulePeriod || !in_array($agencyCategory, ['housekeeping', 'security'], true)))
        || ($role === 'security_head' && $agencyCategory !== 'security')) {
      flash_set('error', 'You are not allowed to reject this agency period.');
      $this->redirect($redirect);
      return;
    }

    if ($buildingId <= 0) {
      $buildingId = $this->autoSelectedAttendanceApprovalBuildingId($u, $agencyId, $from, $to, $isSchedulePeriod);
      if ($buildingId > 0) {
        $redirect = $this->attendanceWorkflowRedirectPath($agencyId, $from, $to, $buildingId);
      }
    }

    $canReviewApprovalBuilding = $isSchedulePeriod
      ? $this->canReviewScheduleAgencyBuilding($u, $agencyId, $buildingId)
      : $this->canReviewAgencyBuilding($u, $agencyId, $buildingId);
    if ($buildingId <= 0 || !$canReviewApprovalBuilding) {
      flash_set('error', 'Select a valid building attendance to reject.');
      $this->redirect($redirect);
      return;
    }

    $workflowType = $isSchedulePeriod ? 'schedule' : 'attendance';
    $approval = $this->findAttendanceApproval($agencyId, $from, $to, $buildingId, $workflowType);

    $stage = $isSchedulePeriod
      ? $this->scheduleWorkflowStage($approval, $agency)
      : $this->attendanceWorkflowStage($approval, false);
    $rejectableStages = $role === 'bu_head' ? ['operation_approved'] : ['agency_submitted'];
    if (!in_array($stage, $rejectableStages, true)) {
      flash_set('error', $isSchedulePeriod
        ? 'You can reject only schedule periods currently waiting for your review.'
        : 'You can reject only submitted attendance.');
      $this->redirect($redirect);
      return;
    }

    if (!$this->hasMinimumDecisionRemarkWords($remarks)) {
      flash_set('error', 'Rejection remarks must contain at least 5 words.');
      $this->redirect($redirect);
      return;
    }

    $this->markAttendanceRejectedToDraft($agencyId, $from, $to, (int)Auth::id(), $remarks, $buildingId, $workflowType);

    $roleLabel = match($role) {
      'bu_head' => 'BU Head',
      'security_head' => 'Security Head',
      default => 'BU Operation',
    };
    $periodLabel = $isSchedulePeriod ? 'Schedule period' : 'Attendance';
    $periodPath = $isSchedulePeriod ? '/timekeeping' : '/attendance';

    AuditLog::log((int)Auth::id(), "{$periodLabel} Rejected by {$roleLabel}",
      "Agency ID: {$agencyId}\nBuilding ID: {$buildingId}\nRange: {$from} to {$to}\nRemarks: {$remarks}"
    );

    $this->pushWorkflowNotification(
      $this->notificationRecipients($agencyId, ['agency'], ['admin'], [(int)Auth::id()]),
      $isSchedulePeriod ? 'schedule_rejected' : 'attendance_rejected',
      "{$periodLabel} Rejected",
      "{$periodLabel} for agency #{$agencyId}, building #{$buildingId}, from {$from} to {$to} was rejected by {$roleLabel} and returned to draft.",
      $periodPath . '?agency_id=' . urlencode((string)$agencyId) . '&building_id=' . urlencode((string)$buildingId) . '&from=' . urlencode($from) . '&to=' . urlencode($to)
    );

    flash_set('success', "{$periodLabel} rejected by {$roleLabel} and returned to draft for agency correction.");
    $this->redirect($redirect);
  }

  public function overtime(): void {
    Auth::requireRole('admin','agency','bu_head','security_head');

    $data = $this->buildOvertimeData(Auth::user(), $_GET);
    $data['headerFilter'] = [
      'modal' => 'overtimeFilterModal',
      'label' => 'Filter',
      'active' => $this->requestFilterCount($data, true) > 0,
      'count' => $this->requestFilterCount($data, true),
    ];
    $data['hideHeaderAgencyPicker'] = true;

    $this->view('attendance/overtime', $data);
  }

  public function overtimeLive(): void {
    Auth::requireRole('admin','agency','bu_head','security_head');

    Response::json($this->overtimeLivePayload(Auth::user(), $_POST));
  }

  public function overtimeStream(): void {
    Auth::requireRole('admin','agency','bu_head','security_head');

    $user = Auth::user();
    $input = $_GET;
    $scope = $this->requestQueueScope($user, $input);

    $this->streamLiveEvent(
      'overtime',
      fn() => OvertimeRequest::liveState($scope['scopeOpts'], $scope['status']),
      fn() => $this->overtimeLivePayload($user, $input),
      function () use ($user, $scope): void {
        $this->syncOvertimeRealtimeScope(
          $user,
          $scope['agencyId'],
          $scope['buildingIds'],
          $scope['from'],
          $scope['to']
        );
      },
      5
    );
  }

  public function syncOvertime(): void {
    Auth::requireRole('bu_head');

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $currentCutoffRange = CutoffPeriod::currentRange();
    $from = CutoffPeriod::normalizeDate($_POST['from'] ?? '') ?? $currentCutoffRange['from'];
    $to = CutoffPeriod::normalizeCutoffEndDate($_POST['to'] ?? '') ?? $currentCutoffRange['to'];

    if ($agencyId <= 0) {
      flash_set('error','Select agency.');
      $this->redirect('/attendance/overtime');
      return;
    }

    $u = Auth::user();
    if (!$this->canAccessWorkforceRequestAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    $synced = OvertimeRequest::syncAgencyRange($agencyId, $from, $to);

    AuditLog::log((int)Auth::id(), 'Overtime Synced', "Agency ID: {$agencyId}\nRange: {$from} to {$to}\nSynced: {$synced}");

    flash_set('success', "OT synced from timesheets and routed to BU Head: {$synced}");
    $this->redirect('/attendance/overtime?from='.urlencode($from).'&to='.urlencode($to).'&status=pending_bu_head&agency_id='.urlencode((string)$agencyId));
  }

  private function syncOvertimeRealtimeScope(array $user, ?int $agencyId, array $buildingIds, string $from, string $to): bool {
    $role = (string)($user['role'] ?? '');

    if (!in_array($role, ['bu_head'], true)) {
      return false;
    }

    if (trim($from) === '' || trim($to) === '') {
      return false;
    }

    if ($agencyId !== null && $agencyId > 0) {
      OvertimeRequest::syncAgencyRange($agencyId, $from, $to);
      return true;
    }

    if ($buildingIds !== []) {
      OvertimeRequest::syncBuildingRange($buildingIds, $from, $to);
      return true;
    }

    return false;
  }

  public function submitOvertime(): void {
    Auth::requireRole('agency');

    $u = Auth::user();

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $workDate = trim((string)($_POST['work_date'] ?? ''));
    $startTime = trim((string)($_POST['start_time'] ?? ''));
    $endTime = trim((string)($_POST['end_time'] ?? ''));
    $reason = trim((string)($_POST['reason'] ?? ''));
    $from = trim((string)($_POST['from'] ?? ''));
    $to = trim((string)($_POST['to'] ?? ''));

    $agencyId = (int)($u['agency_id'] ?? 0);

    if ($workDate !== '' && $from !== '') {
      if ($from > $workDate) {
        $from = $workDate;
      }
    }

    if ($workDate !== '' && $to !== '') {
      if ($to < $workDate) {
        $to = $workDate;
      }
    }

    $redirect = '/attendance/overtime?status=pending_bu_head';
    if ($from !== '') {
      $redirect .= '&from='.urlencode($from);
    }
    if ($to !== '') {
      $redirect .= '&to='.urlencode($to);
    }
    if ($agencyId <= 0) {
      flash_set('error', 'Select agency.');
      $this->redirect('/attendance/overtime');
      return;
    }

    if (!$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ($employeeId <= 0) {
      flash_set('error', 'Select employee.');
      $this->redirect($redirect);
      return;
    }

    if ($workDate === '') {
      flash_set('error', 'Work date is required.');
      $this->redirect($redirect);
      return;
    }

    if ($startTime === '' || $endTime === '') {
      flash_set('error', 'Start and end time are required.');
      $this->redirect($redirect);
      return;
    }

    if ($startTime === $endTime) {
      flash_set('error', 'Start and end time cannot be the same.');
      $this->redirect($redirect);
      return;
    }

    if ($reason === '') {
      flash_set('error', 'Reason is required.');
      $this->redirect($redirect);
      return;
    }

    $employee = $this->findEmployeeForAgency($employeeId, $agencyId);
    if (!$employee) {
      flash_set('error', 'Employee not found for this agency.');
      $this->redirect($redirect);
      return;
    }

    $existing = OvertimeRequest::findByEmployeeDate($employeeId, $workDate);
    if ($existing && (int)($existing['timesheet_id'] ?? 0) > 0) {
      flash_set('error', 'An OT request already exists for this employee and work date from attendance data.');
      $this->redirect($redirect);
      return;
    }

    $newId = OvertimeRequest::createEmployeeRequest([
      'employee_id' => $employeeId,
      'work_date' => $workDate,
      'start_time' => $startTime,
      'end_time' => $endTime,
      'reason' => $reason,
    ]);

    if ($newId <= 0) {
      flash_set('error', 'Unable to create OT request. Check the entered time range and try again.');
      $this->redirect($redirect);
      return;
    }

    AuditLog::log((int)Auth::id(), 'Overtime Requested',
      "OT ID: {$newId}\nAgency ID: {$agencyId}\nEmployee ID: {$employeeId}\nEmployee: {$employee['employee_name']}\nDate: {$workDate}\nStart Time: {$startTime}\nEnd Time: {$endTime}\nReason: {$reason}"
    );

    $this->pushWorkflowNotification(
      $this->notificationRecipients($agencyId, ['agency', 'bu_head'], ['admin'], [(int)Auth::id()]),
      'overtime_requested',
      'Overtime Request Submitted',
      "{$employee['employee_name']} has a new overtime request for {$workDate}.",
      '/attendance/overtime?status=pending_bu_head&agency_id=' . urlencode((string)$agencyId)
    );

    flash_set('success', 'OT request saved and routed to BU Head.');
    $this->redirect($redirect);
  }

  public function reviewOvertime(): void {
    Auth::requireRole('agency','bu_head');

    $u = Auth::user();

    $id = (int)($_POST['id'] ?? 0);
    $action = trim($_POST['action'] ?? '');
    $remarks = $this->normalizeDecisionRemarks((string)($_POST['remarks'] ?? ''));

    $from = trim((string)($_POST['from'] ?? ''));
    $to = trim((string)($_POST['to'] ?? ''));
    $status = $_POST['status'] ?? '';
    $agencyIdParam = $_POST['agency_id'] ?? '';
    $buildOvertimeRedirect = function (?string $targetStatus = null) use ($status, $from, $to, $agencyIdParam, $u): string {
      $redirectStatus = $targetStatus ?? (string)$status;
      $url = '/attendance/overtime?status='.urlencode($redirectStatus);
      if ($from !== '') {
        $url .= '&from='.urlencode($from);
      }
      if ($to !== '') {
        $url .= '&to='.urlencode($to);
      }
      if ($u['role'] !== 'agency' && $agencyIdParam !== '') {
        $url .= '&agency_id='.urlencode((string)$agencyIdParam);
      }

      return $url;
    };
    $redir = $buildOvertimeRedirect();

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

    if ($u['role'] === 'bu_head' && !$this->canAccessWorkforceRequestAgency($u, (int)$row['agency_id'])) {
      flash_set('error','Not allowed.');
      $this->redirect('/attendance/overtime');
      return;
    }

    $currentStatus = (string)($row['status'] ?? 'pending_bu_head');

    if ($action === 'submit') {
      if (!in_array($u['role'], ['agency'], true)) {
        flash_set('error','Only agency can submit OT to BU Head.');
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

      $this->pushWorkflowNotification(
        $this->notificationRecipients((int)($row['agency_id'] ?? 0), ['agency', 'bu_head'], ['admin'], [(int)Auth::id()]),
        'overtime_submitted',
        'Overtime Routed to BU Head',
        "Overtime request #{$id} for {$row['work_date']} is now waiting for BU Head review.",
        '/attendance/overtime?status=pending_bu_head&agency_id=' . urlencode((string)($row['agency_id'] ?? 0))
      );

      flash_set('success','OT submitted to BU Head.');
      $redir = $buildOvertimeRedirect('pending_bu_head');
    } elseif ($action === 'approve') {
      if ($u['role'] !== 'bu_head') {
        flash_set('error','Only BU Head can approve OT.');
        $this->redirect('/attendance/overtime');
        return;
      }

      if (!$this->hasMinimumDecisionRemarkWords($remarks)) {
        flash_set('error', 'Approval remarks must contain at least 5 words.');
        $this->redirect($redir);
        return;
      }

      if (!EmployeeSchedule::hasDutySchedule((int)($row['employee_id'] ?? 0), (string)($row['work_date'] ?? ''), (int)($row['agency_id'] ?? 0))) {
        flash_set('error', 'Cannot approve overtime because the employee has no scheduled duty on this date.');
        $this->redirect($redir);
        return;
      }

      if (!OvertimeRequest::approve($id, (int)Auth::id(), $remarks)) {
        flash_set('error', 'Cannot approve overtime because the employee has no scheduled duty on this date.');
        $this->redirect($redir);
        return;
      }

      $approvalSync = $this->syncApprovedOvertimeToAttendanceAndPayroll($row, (int)Auth::id());

      AuditLog::log((int)Auth::id(), 'Overtime Approved',
        "OT ID: {$id}\nTimesheet ID: {$row['timesheet_id']}\nEmployee ID: {$row['employee_id']}\nDate: {$row['work_date']}\nMinutes OT: {$row['minutes_ot']}\nAttendance Regenerated: " . (int)($approvalSync['timesheets_generated'] ?? 0) . "\nBilling Runs Adjusted: " . (int)($approvalSync['payroll_runs_adjusted'] ?? 0) . "\nRemarks: {$remarks}"
      );

      $this->pushWorkflowNotification(
        $this->notificationRecipients((int)($row['agency_id'] ?? 0), ['agency', 'bu_head'], ['admin', 'finance'], [(int)Auth::id()]),
        'overtime_approved',
        'Overtime Approved',
        "Overtime request #{$id} for {$row['work_date']} was approved and can move into billing.",
        '/attendance/overtime?status=approved&agency_id=' . urlencode((string)($row['agency_id'] ?? 0))
      );

      flash_set('success','OT approved by BU Head for billing and moved to the Approved list.' . $this->overtimeApprovalSyncFlashMessage($approvalSync));
      $redir = $buildOvertimeRedirect('approved');
    } else {
      if ($u['role'] !== 'bu_head') {
        flash_set('error','Only BU Head can decline OT.');
        $this->redirect('/attendance/overtime');
        return;
      }

      if (!$this->hasMinimumDecisionRemarkWords($remarks)) {
        flash_set('error', 'Decline remarks must contain at least 5 words.');
        $this->redirect($redir);
        return;
      }

      OvertimeRequest::decline($id, (int)Auth::id(), $remarks);

      AuditLog::log((int)Auth::id(), 'Overtime Declined',
        "OT ID: {$id}\nTimesheet ID: {$row['timesheet_id']}\nEmployee ID: {$row['employee_id']}\nDate: {$row['work_date']}\nMinutes OT: {$row['minutes_ot']}\nRemarks: {$remarks}"
      );

      $this->pushWorkflowNotification(
        $this->notificationRecipients((int)($row['agency_id'] ?? 0), ['agency', 'bu_head'], ['admin'], [(int)Auth::id()]),
        'overtime_declined',
        'Overtime Declined',
        "Overtime request #{$id} for {$row['work_date']} was declined.",
        '/attendance/overtime?status=declined&agency_id=' . urlencode((string)($row['agency_id'] ?? 0))
      );

      flash_set('success','OT declined by BU Head.');
      $redir = $buildOvertimeRedirect('declined');
    }

    $this->redirect($redir);
  }

  private function syncApprovedOvertimeToAttendanceAndPayroll(array $overtimeRow, int $actorId): array {
    $agencyId = (int)($overtimeRow['agency_id'] ?? 0);
    $workDate = trim((string)($overtimeRow['work_date'] ?? ''));
    $summary = [
      'timesheets_generated' => 0,
      'overtime_synced' => 0,
      'payroll_runs_adjusted' => 0,
      'payroll_runs_released' => 0,
      'errors' => 0,
    ];

    if ($agencyId <= 0 || $workDate === '') {
      $summary['errors']++;
      return $summary;
    }

    try {
      $timesheetResult = TimesheetService::generateForAgency($agencyId, $workDate, $workDate);
      $summary['timesheets_generated'] = (int)($timesheetResult['generated'] ?? 0);
      $summary['overtime_synced'] = (int)($timesheetResult['overtime_synced'] ?? 0);
    } catch (\Throwable $e) {
      $summary['errors']++;
      AuditLog::log(
        $actorId,
        'Approved Overtime Attendance Refresh Failed',
        "OT ID: " . (int)($overtimeRow['id'] ?? 0) . "\nAgency ID: {$agencyId}\nDate: {$workDate}\nError: " . ($e->getMessage() !== '' ? $e->getMessage() : get_class($e))
      );
      return $summary;
    }

    try {
      $buildingId = $this->overtimeApprovalBuildingId($overtimeRow);
      $payrollSummary = $this->refreshOpenPayrollRunsForOvertime($agencyId, $buildingId, $workDate, $actorId);
      foreach ($payrollSummary as $key => $value) {
        $summary[$key] = (int)($summary[$key] ?? 0) + (int)$value;
      }
    } catch (\Throwable $e) {
      $summary['errors']++;
      AuditLog::log(
        $actorId,
        'Approved Overtime Billing Refresh Failed',
        "OT ID: " . (int)($overtimeRow['id'] ?? 0) . "\nAgency ID: {$agencyId}\nDate: {$workDate}\nError: " . ($e->getMessage() !== '' ? $e->getMessage() : get_class($e))
      );
    }

    return $summary;
  }

  private function overtimeApprovalBuildingId(array $overtimeRow): int {
    $timesheetId = (int)($overtimeRow['timesheet_id'] ?? 0);
    if ($timesheetId > 0) {
      $st = DB::pdo()->prepare("SELECT building_id FROM timesheets WHERE id = ? LIMIT 1");
      $st->execute([$timesheetId]);
      $buildingId = (int)($st->fetchColumn() ?: 0);
      if ($buildingId > 0) {
        return $buildingId;
      }
    }

    $employeeId = (int)($overtimeRow['employee_id'] ?? 0);
    $workDate = trim((string)($overtimeRow['work_date'] ?? ''));
    if ($employeeId > 0 && $workDate !== '') {
      $st = DB::pdo()->prepare("
        SELECT building_id
        FROM employee_schedules
        WHERE employee_id = ?
          AND work_date = ?
        LIMIT 1
      ");
      $st->execute([$employeeId, $workDate]);
      $buildingId = (int)($st->fetchColumn() ?: 0);
      if ($buildingId > 0) {
        return $buildingId;
      }
    }

    return 0;
  }

  private function refreshOpenPayrollRunsForOvertime(int $agencyId, int $buildingId, string $workDate, int $actorId): array {
    $summary = [
      'payroll_runs_adjusted' => 0,
      'payroll_runs_released' => 0,
      'errors' => 0,
    ];

    if ($agencyId <= 0 || trim($workDate) === '') {
      $summary['errors']++;
      return $summary;
    }

    PayrollRun::ensureBuildingScopeSchema();

    $releasedSql = "
      SELECT COUNT(*)
      FROM payroll_runs pr
      WHERE pr.agency_id = ?
        AND pr.cutoff_start <= ?
        AND pr.cutoff_end >= ?
        AND pr.status = 'treasury_released'
    ";
    $releasedParams = [$agencyId, $workDate, $workDate];
    if ($buildingId > 0) {
      $releasedSql .= " AND pr.building_id = ? ";
      $releasedParams[] = $buildingId;
    }
    $releasedSt = DB::pdo()->prepare($releasedSql);
    $releasedSt->execute($releasedParams);
    $summary['payroll_runs_released'] = (int)($releasedSt->fetchColumn() ?: 0);

    return $summary;
  }

  private function overtimeApprovalSyncFlashMessage(array $summary): string {
    $parts = [];

    if ((int)($summary['timesheets_generated'] ?? 0) > 0 || (int)($summary['overtime_synced'] ?? 0) > 0) {
      $parts[] = 'attendance was refreshed and marked valid for the approved OT';
    }

    if ((int)($summary['payroll_runs_adjusted'] ?? 0) > 0) {
      $parts[] = (int)$summary['payroll_runs_adjusted'] . ' billing voucher(s) adjusted';
    }

    if ((int)($summary['payroll_runs_released'] ?? 0) > 0) {
      $parts[] = (int)$summary['payroll_runs_released'] . ' released billing voucher(s) left unchanged';
    }

    if ((int)($summary['errors'] ?? 0) > 0) {
      $parts[] = (int)$summary['errors'] . ' refresh issue(s) logged';
    }

    return $parts === [] ? '' : ' ' . ucfirst(implode('; ', $parts)) . '.';
  }

  private function buildOvertimeData(array $user, array $input = [], bool $runRealtimeSync = false): array {
    $scope = $this->requestQueueScope($user, $input);
    $from = $scope['from'];
    $to = $scope['to'];
    $status = $scope['status'];
    $agencyId = $scope['agencyId'];
    $buildingIds = $scope['buildingIds'];
    $role = $scope['role'];
    $scopeOpts = $scope['scopeOpts'];
    $listOpts = $scope['listOpts'];

    $autoSyncActive = $this->syncOvertimeRealtimeScope($user, $agencyId, $buildingIds, $from, $to);

    if ($runRealtimeSync) {
      $liveStatusText = $autoSyncActive
        ? 'Overtime queue auto-synced and updated at ' . date('M d, Y h:i:s A') . '.'
        : 'Overtime request list updated at ' . date('M d, Y h:i:s A') . '.';
    } else {
      $liveStatusText = $autoSyncActive
        ? 'Overtime queue auto-syncs and updates live for the current scope.'
        : 'Overtime request list updates live when requests change.';
    }

    $employees = [];
    if ($role === 'agency') {
      $employees = $this->overtimeEmployeesForUser($user, $agencyId);
    }

    return [
      'title' => $role === 'agency' ? 'Overtime Request' : 'Overtime Approval',
      'rows' => OvertimeRequest::list($listOpts),
      'statusCounts' => OvertimeRequest::statusCounts($scopeOpts),
      'from' => $from,
      'to' => $to,
      'status' => $status,
      'agencies' => $this->agenciesForUser($user),
      'agencyId' => $agencyId,
      'employees' => $employees,
      'liveStatusText' => $liveStatusText,
    ];
  }

  private function renderOvertimeLiveSections(array $viewData): array {
    return [
      'summary' => View::capture('attendance/partials/overtime_summary', array_merge($viewData, [
        'standaloneLayout' => true,
      ])),
      'browser' => View::capture('attendance/partials/overtime_browser', array_merge($viewData, [
        'standaloneLayout' => true,
      ])),
      'table' => View::capture('attendance/partials/overtime_table', array_merge($viewData, [
        'standaloneLayout' => true,
      ])),
    ];
  }

  private function requestFilterCount(array $data, bool $includeDateRange): int {
    $count = 0;
    $role = (string)(Auth::user()['role'] ?? '');

    if (trim((string)($data['status'] ?? '')) !== '') {
      $count++;
    }

    if ($role !== 'agency' && (int)($data['agencyId'] ?? 0) > 0) {
      $count++;
    }

    if ($includeDateRange) {
      if (trim((string)($data['from'] ?? '')) !== '') {
        $count++;
      }

      if (trim((string)($data['to'] ?? '')) !== '') {
        $count++;
      }
    }

    return $count;
  }

  public function reliever(): void {
    Auth::requireRole('admin','agency','bu_head','security_head');

    $data = $this->buildRelieverData(Auth::user(), $_GET);
    $data['headerFilter'] = [
      'modal' => 'relieverFilterModal',
      'label' => 'Filter',
      'active' => $this->requestFilterCount($data, true) > 0,
      'count' => $this->requestFilterCount($data, true),
    ];
    $data['hideHeaderAgencyPicker'] = true;

    $this->view('attendance/reliever', $data);
  }

  public function relieverLive(): void {
    Auth::requireRole('admin','agency','bu_head','security_head');

    Response::json($this->relieverLivePayload(Auth::user(), $_POST));
  }

  public function relieverStream(): void {
    Auth::requireRole('admin','agency','bu_head','security_head');

    $user = Auth::user();
    $input = $_GET;
    $scope = $this->requestQueueScope($user, $input);

    $this->streamLiveEvent(
      'reliever',
      fn() => RelieverPostingRequest::liveState($scope['scopeOpts'], $scope['status']),
      fn() => $this->relieverLivePayload($user, $input)
    );
  }

  private function buildRelieverData(array $user, array $input = [], bool $runRealtimeSync = false): array {
    $scope = $this->requestQueueScope($user, $input);
    $from = $scope['from'];
    $to = $scope['to'];
    $status = $scope['status'];
    $agencyId = $scope['agencyId'];
    $role = $scope['role'];
    $scopeOpts = $scope['scopeOpts'];
    $listOpts = $scope['listOpts'];

    $rows = [];
    if (class_exists(RelieverPostingRequest::class) && method_exists(RelieverPostingRequest::class, 'list')) {
      $rows = RelieverPostingRequest::list($listOpts);
      if (!is_array($rows)) {
        $rows = [];
      }
    }

    $employees = [];
    if (in_array($role, ['admin','agency'], true)) {
      $employees = $this->relieverEmployeesForUser($user, $agencyId);
    }

    return [
      'title' => $role === 'agency' ? 'Reliever Posting Request' : 'Reliever Approval',
      'rows' => $rows,
      'statusCounts' => RelieverPostingRequest::statusCounts($scopeOpts),
      'from' => $from,
      'to' => $to,
      'status' => $status,
      'agencies' => $this->agenciesForUser($user),
      'agencyId' => $agencyId,
      'employees' => $employees,
      'liveStatusText' => $runRealtimeSync
        ? 'Reliever request list updated at ' . date('M d, Y h:i:s A') . '.'
        : 'Reliever request list updates live when requests change.',
    ];
  }

  private function renderRelieverLiveSections(array $viewData): array {
    return [
      'summary' => View::capture('attendance/partials/reliever_summary', array_merge($viewData, [
        'standaloneLayout' => true,
      ])),
      'browser' => View::capture('attendance/partials/reliever_browser', array_merge($viewData, [
        'standaloneLayout' => true,
      ])),
      'table' => View::capture('attendance/partials/reliever_table', array_merge($viewData, [
        'standaloneLayout' => true,
      ])),
    ];
  }

  public function submitReliever(): void {
    Auth::requireRole('agency');

    $u = Auth::user();

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $relieverEmployeeId = (int)($_POST['reliever_employee_id'] ?? 0);
    $dutyDate = trim((string)($_POST['duty_date'] ?? ''));
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $status = $_POST['status'] ?? 'pending';
    $from = trim((string)($_POST['from'] ?? ''));
    $to = trim((string)($_POST['to'] ?? ''));

    if ($u['role'] === 'agency') {
      $agencyId = (int)($u['agency_id'] ?? 0);
    }

    if ($dutyDate !== '' && $from !== '' && $from > $dutyDate) {
      $from = $dutyDate;
    }

    if ($dutyDate !== '' && $to !== '' && $to < $dutyDate) {
      $to = $dutyDate;
    }

    $buildRelieverRedirect = function (?string $targetStatus = null) use ($status, $agencyId, $from, $to): string {
      $query = [
        'status' => $targetStatus ?? (string)$status,
      ];

      if ($from !== '') {
        $query['from'] = $from;
      }

      if ($to !== '') {
        $query['to'] = $to;
      }

      if ($agencyId > 0) {
        $query['agency_id'] = (string)$agencyId;
      }

      return '/attendance/reliever?' . http_build_query($query);
    };

    if ($agencyId <= 0) {
      flash_set('error', 'Select agency.');
      $this->redirect('/attendance/reliever');
      return;
    }

    if (!$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ($employeeId <= 0) {
      flash_set('error', 'Select employee.');
      $this->redirect($buildRelieverRedirect());
      return;
    }

    if ($dutyDate === '') {
      flash_set('error', 'Duty date is required.');
      $this->redirect($buildRelieverRedirect());
      return;
    }

    if ($relieverEmployeeId <= 0) {
      flash_set('error', 'Select reliever employee.');
      $this->redirect($buildRelieverRedirect());
      return;
    }

    if ($relieverEmployeeId === $employeeId) {
      flash_set('error', 'Reliever employee must be different from the covered employee.');
      $this->redirect($buildRelieverRedirect());
      return;
    }

    $employee = $this->findEmployeeForAgency($employeeId, $agencyId);
    if (!$employee) {
      flash_set('error', 'Employee not found for this agency.');
      $this->redirect($buildRelieverRedirect());
      return;
    }

    $relieverEmployee = $this->findEmployeeForAgency($relieverEmployeeId, $agencyId);
    if (!$relieverEmployee) {
      flash_set('error', 'Reliever employee not found for this agency.');
      $this->redirect($buildRelieverRedirect());
      return;
    }

    if (EmployeeSchedule::hasAnySchedule($relieverEmployeeId, $dutyDate)) {
      flash_set('error', 'Selected reliever employee already has a duty schedule on this date.');
      $this->redirect($buildRelieverRedirect());
      return;
    }

    $relieverName = trim((string)($relieverEmployee['employee_name'] ?? ''));
    $relieverEmployeeNo = trim((string)($relieverEmployee['employee_no'] ?? ''));
    if ($relieverName === '') {
      $relieverName = $relieverEmployeeNo !== '' ? $relieverEmployeeNo : ('Employee #' . $relieverEmployeeId);
    }
    $relieverContact = $relieverEmployeeNo !== '' ? $relieverEmployeeNo : ('Employee ID ' . $relieverEmployeeId);

    if (!EmployeeSchedule::hasDutySchedule($employeeId, $dutyDate)) {
      flash_set('error', 'This employee has no scheduled duty on the selected date. Create or import the schedule first before filing a reliever request.');
      $this->redirect($buildRelieverRedirect());
      return;
    }

    $newId = RelieverPostingRequest::createEmployeeRequest([
      'agency_id' => $agencyId,
      'employee_id' => $employeeId,
      'reliever_employee_id' => $relieverEmployeeId,
      'duty_date' => $dutyDate,
      'reliever_name' => $relieverName,
      'reliever_contact' => $relieverContact,
      'reason' => $remarks,
    ]);

    if ($newId <= 0) {
      flash_set('error', 'Unable to submit the reliever request.');
      $this->redirect($buildRelieverRedirect());
      return;
    }

    AuditLog::log((int)Auth::id(), 'Reliever Posting Requested',
      "Request ID: {$newId}\nAgency ID: {$agencyId}\nEmployee ID: {$employeeId}\nEmployee: {$employee['employee_name']}\nDuty Date: {$dutyDate}\nReliever Employee ID: {$relieverEmployeeId}\nReliever Employee No: " . ($relieverEmployeeNo !== '' ? $relieverEmployeeNo : '-') . "\nReliever Name: {$relieverName}\nRemarks: {$remarks}"
    );

    $this->pushWorkflowNotification(
      $this->notificationRecipients($agencyId, ['agency', 'bu_head'], ['admin'], [(int)Auth::id()]),
      'reliever_requested',
      'Reliever Request Submitted',
      "{$employee['employee_name']} has a reliever posting request for {$dutyDate}.",
      '/attendance/reliever?status=pending&agency_id=' . urlencode((string)$agencyId)
    );

    flash_set('success', 'Reliever posting request submitted for approval.');
    $this->redirect($buildRelieverRedirect('pending'));
  }

  public function reviewReliever(): void {
    Auth::requireRole('bu_head');

    $u = Auth::user();

    $id = (int)($_POST['id'] ?? 0);
    $action = trim((string)($_POST['action'] ?? ''));
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $status = $_POST['status'] ?? 'pending';
    $agencyIdParam = $_POST['agency_id'] ?? '';
    $from = trim((string)($_POST['from'] ?? ''));
    $to = trim((string)($_POST['to'] ?? ''));
    $redir = '/attendance/reliever?status='.urlencode($status);
    if ($from !== '') {
      $redir .= '&from='.urlencode($from);
    }
    if ($to !== '') {
      $redir .= '&to='.urlencode($to);
    }
    if ($agencyIdParam !== '') {
      $redir .= '&agency_id='.urlencode((string)$agencyIdParam);
    }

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

    if (!$this->canAccessWorkforceRequestAgency($u, (int)$row['agency_id'])) {
      flash_set('error', 'Not allowed.');
      $this->redirect('/attendance/reliever');
      return;
    }

    $currentStatus = (string)($row['status'] ?? 'pending');
    if ($currentStatus !== 'pending') {
      flash_set('error', 'This request was already reviewed.');
      $this->redirect($redir);
      return;
    }

    $remarks = $this->normalizeDecisionRemarks($remarks);
    if (!$this->hasMinimumDecisionRemarkWords($remarks)) {
      flash_set('error', ($action === 'approve' ? 'Approval' : 'Decline') . ' remarks must contain at least 5 words.');
      $this->redirect($redir);
      return;
    }

    if ($action === 'approve') {
      if (!EmployeeSchedule::hasDutySchedule((int)$row['employee_id'], (string)($row['duty_date'] ?? ''))) {
        flash_set('error', 'The employee no longer has a scheduled duty on this date. Update scheduling first before approving this reliever request.');
        $this->redirect($redir);
        return;
      }

      $relieverEmployeeId = (int)($row['reliever_employee_id'] ?? 0);
      if ($relieverEmployeeId > 0) {
        if ($relieverEmployeeId === (int)$row['employee_id']) {
          flash_set('error', 'Reliever employee must be different from the covered employee.');
          $this->redirect($redir);
          return;
        }

        if (!$this->findEmployeeForAgency($relieverEmployeeId, (int)$row['agency_id'])) {
          flash_set('error', 'Reliever employee no longer belongs to this agency.');
          $this->redirect($redir);
          return;
        }

        if (EmployeeSchedule::hasAnySchedule($relieverEmployeeId, (string)($row['duty_date'] ?? ''))) {
          flash_set('error', 'The selected reliever employee already has a duty schedule on this date.');
          $this->redirect($redir);
          return;
        }
      }

      if (method_exists(RelieverPostingRequest::class, 'approve')) {
        RelieverPostingRequest::approve($id, (int)Auth::id(), $remarks);
      }

      AuditLog::log((int)Auth::id(), 'Reliever Posting Approved',
        "Request ID: {$id}\nEmployee ID: {$row['employee_id']}\nReliever Name: {$row['reliever_name']}\nReliever Contact: {$row['reliever_contact']}\nDuty Date: {$row['duty_date']}\nRemarks: {$remarks}"
      );

      $this->pushWorkflowNotification(
        $this->notificationRecipients((int)($row['agency_id'] ?? 0), ['agency', 'bu_head'], ['admin'], [(int)Auth::id()]),
        'reliever_approved',
        'Reliever Request Approved',
        "Reliever request #{$id} for {$row['duty_date']} was approved.",
        '/attendance/reliever?status=approved&agency_id=' . urlencode((string)($row['agency_id'] ?? 0))
      );

      $biometricRefresh = $this->refreshBiometricDutyAccessForScheduleChange(
        (int)($row['agency_id'] ?? 0),
        [],
        (string)($row['duty_date'] ?? ''),
        (string)($row['duty_date'] ?? ''),
        (int)Auth::id()
      );
      flash_set('success', 'Reliever posting request approved and timekeeping was updated.' . $this->biometricDutyRefreshFlashMessage($biometricRefresh));
    } else {
      if (method_exists(RelieverPostingRequest::class, 'decline')) {
        RelieverPostingRequest::decline($id, (int)Auth::id(), $remarks);
      }

      AuditLog::log((int)Auth::id(), 'Reliever Posting Declined',
        "Request ID: {$id}\nEmployee ID: {$row['employee_id']}\nReliever Name: {$row['reliever_name']}\nReliever Contact: {$row['reliever_contact']}\nDuty Date: {$row['duty_date']}\nRemarks: {$remarks}"
      );

      $this->pushWorkflowNotification(
        $this->notificationRecipients((int)($row['agency_id'] ?? 0), ['agency', 'bu_head'], ['admin'], [(int)Auth::id()]),
        'reliever_declined',
        'Reliever Request Declined',
        "Reliever request #{$id} for {$row['duty_date']} was declined.",
        '/attendance/reliever?status=declined&agency_id=' . urlencode((string)($row['agency_id'] ?? 0))
      );

      flash_set('success', 'Reliever posting request declined.');
    }

    $this->redirect($redir);
  }

  public function dayoff(): void {
    Auth::requireRole('admin','agency','bu_head','security_head');

    $data = $this->buildDayoffData(Auth::user(), $_GET);
    $data['headerFilter'] = [
      'modal' => 'dayoffFilterModal',
      'label' => 'Filter',
      'active' => $this->requestFilterCount($data, true) > 0,
      'count' => $this->requestFilterCount($data, true),
    ];
    $data['hideHeaderAgencyPicker'] = true;

    $this->view('attendance/dayoff', $data);
  }

  public function dayoffLive(): void {
    Auth::requireRole('admin','agency','bu_head','security_head');

    Response::json($this->dayoffLivePayload(Auth::user(), $_POST));
  }

  public function dayoffStream(): void {
    Auth::requireRole('admin','agency','bu_head','security_head');

    $user = Auth::user();
    $input = $_GET;
    $scope = $this->requestQueueScope($user, $input);

    $this->streamLiveEvent(
      'dayoff',
      fn() => ChangeDayOffRequest::liveState($scope['scopeOpts'], $scope['status']),
      fn() => $this->dayoffLivePayload($user, $input)
    );
  }

  private function buildDayoffData(array $user, array $input = [], bool $runRealtimeSync = false): array {
    $scope = $this->requestQueueScope($user, $input);
    $from = $scope['from'];
    $to = $scope['to'];
    $status = $scope['status'];
    $agencyId = $scope['agencyId'];
    $role = $scope['role'];
    $scopeOpts = $scope['scopeOpts'];
    $listOpts = $scope['listOpts'];

    $rows = [];
    if (class_exists(ChangeDayOffRequest::class) && method_exists(ChangeDayOffRequest::class, 'list')) {
      $rows = ChangeDayOffRequest::list($listOpts);
      if (!is_array($rows)) {
        $rows = [];
      }
    }

    $employees = [];
    if (in_array($role, ['admin','agency'], true)) {
      $employees = $this->dayOffEmployeesForUser($user, $agencyId);
    }

    return [
      'title' => $role === 'agency' ? 'Change Day-off Request' : 'Change Day-off Approval',
      'rows' => $rows,
      'statusCounts' => ChangeDayOffRequest::statusCounts($scopeOpts),
      'from' => $from,
      'to' => $to,
      'status' => $status,
      'agencies' => $this->agenciesForUser($user),
      'agencyId' => $agencyId,
      'employees' => $employees,
      'liveStatusText' => $runRealtimeSync
        ? 'Day-off request list updated at ' . date('M d, Y h:i:s A') . '.'
        : 'Day-off request list updates live when requests change.',
    ];
  }

  private function renderDayoffLiveSections(array $viewData): array {
    return [
      'summary' => View::capture('attendance/partials/dayoff_summary', array_merge($viewData, [
        'standaloneLayout' => true,
      ])),
      'browser' => View::capture('attendance/partials/dayoff_browser', array_merge($viewData, [
        'standaloneLayout' => true,
      ])),
      'table' => View::capture('attendance/partials/dayoff_table', array_merge($viewData, [
        'standaloneLayout' => true,
      ])),
    ];
  }

  private function overtimeLivePayload(array $user, array $input): array {
    $data = $this->buildOvertimeData($user, $input, true);

    return [
      'ok' => true,
      'sections' => $this->renderOvertimeLiveSections($data),
      'live_status_text' => (string)($data['liveStatusText'] ?? ''),
      'refreshed_at' => date(DATE_ATOM),
    ];
  }

  private function relieverLivePayload(array $user, array $input): array {
    $data = $this->buildRelieverData($user, $input, true);

    return [
      'ok' => true,
      'sections' => $this->renderRelieverLiveSections($data),
      'live_status_text' => (string)($data['liveStatusText'] ?? ''),
      'refreshed_at' => date(DATE_ATOM),
    ];
  }

  private function dayoffLivePayload(array $user, array $input): array {
    $data = $this->buildDayoffData($user, $input, true);

    return [
      'ok' => true,
      'sections' => $this->renderDayoffLiveSections($data),
      'live_status_text' => (string)($data['liveStatusText'] ?? ''),
      'refreshed_at' => date(DATE_ATOM),
    ];
  }

  private function requestQueueScope(array $user, array $input): array {
    $from = trim((string)($input['from'] ?? ''));
    $to = trim((string)($input['to'] ?? ''));
    $status = array_key_exists('status', $input)
      ? trim((string)$input['status'])
      : '';

    $requestedAgencyId = (int)($input['agency_id'] ?? 0);
    $agencyId = null;
    $buildingIds = [];
    $role = (string)($user['role'] ?? '');

    if ($role === 'agency') {
      $agencyId = (int)($user['agency_id'] ?? 0);
    } elseif ($requestedAgencyId > 0) {
      if (!$this->canAccessWorkforceRequestAgency($user, $requestedAgencyId)) {
        http_response_code(403);
        echo "Forbidden";
        exit;
      }

      $agencyId = $requestedAgencyId;
    } elseif ($role !== 'admin') {
      $buildingIds = $this->userBuildingIds($user);
    }

    $scopeOpts = [];

    if ($from !== '') {
      $scopeOpts['from'] = $from;
    }

    if ($to !== '') {
      $scopeOpts['to'] = $to;
    }

    if ($agencyId !== null && $agencyId > 0) {
      $scopeOpts['agency_id'] = $agencyId;
    } elseif ($buildingIds !== []) {
      $scopeOpts['building_ids'] = $buildingIds;
    }

    $listOpts = $scopeOpts;
    if ($status !== '') {
      $listOpts['status'] = $status;
    }

    return [
      'from' => $from,
      'to' => $to,
      'status' => $status,
      'agencyId' => $agencyId,
      'buildingIds' => $buildingIds,
      'role' => $role,
      'scopeOpts' => $scopeOpts,
      'listOpts' => $listOpts,
    ];
  }

  private function streamLiveEvent(
    string $event,
    callable $stateLoader,
    callable $payloadLoader,
    ?callable $tick = null,
    int $tickIntervalSeconds = 0
  ): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
      session_write_close();
    }

    @set_time_limit(0);
    @ignore_user_abort(true);
    @ini_set('output_buffering', 'off');
    @ini_set('zlib.output_compression', '0');
    @ini_set('implicit_flush', '1');

    if (function_exists('apache_setenv')) {
      @apache_setenv('no-gzip', '1');
    }

    while (ob_get_level() > 0) {
      @ob_end_clean();
    }

    header('Content-Type: text/event-stream; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Connection: keep-alive');
    header('X-Accel-Buffering: no');

    echo "retry: 5000\n\n";
    $this->flushStream();

    $startedAt = time();
    $lastSignature = '';
    $lastHeartbeatAt = 0;
    $lastTickAt = 0;

    while (!connection_aborted() && (time() - $startedAt) < 30) {
      if ($tick !== null && ($lastTickAt === 0 || (time() - $lastTickAt) >= $tickIntervalSeconds)) {
        $tick();
        $lastTickAt = time();
      }

      $state = $stateLoader();
      $signature = sha1(json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');

      if ($signature !== $lastSignature) {
        $payload = $payloadLoader();
        if (is_array($payload)) {
          $payload['meta']['signature'] = $signature;
          $this->sendLiveStreamEvent($event, $payload);
          $lastSignature = $signature;
          $lastHeartbeatAt = time();
        }
      } elseif ((time() - $lastHeartbeatAt) >= 15) {
        echo ": ping\n\n";
        $this->flushStream();
        $lastHeartbeatAt = time();
      }

      sleep(1);
    }

    exit;
  }

  private function sendLiveStreamEvent(string $event, array $payload): void {
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
      return;
    }

    echo 'event: ' . $event . "\n";
    foreach (explode("\n", $json) as $line) {
      echo 'data: ' . $line . "\n";
    }
    echo "\n";

    $this->flushStream();
  }

  private function flushStream(): void {
    @flush();
    if (function_exists('ob_flush')) {
      @ob_flush();
    }
    @flush();
  }

  public function submitDayoff(): void {
    Auth::requireRole('agency');

    $u = Auth::user();

    $agencyId = (int)($_POST['agency_id'] ?? 0);
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $currentRestDate = CutoffPeriod::normalizeDate($_POST['current_rest_date'] ?? '') ?? '';
    $requestedRestDays = trim((string)($_POST['requested_rest_days'] ?? ''));
    $effectiveDate = CutoffPeriod::normalizeDate($_POST['effective_date'] ?? '') ?? '';
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $status = $_POST['status'] ?? 'pending';
    $from = trim((string)($_POST['from'] ?? ''));
    $to = trim((string)($_POST['to'] ?? ''));

    if ($u['role'] === 'agency') {
      $agencyId = (int)($u['agency_id'] ?? 0);
    }

    if ($effectiveDate !== '' && $from !== '' && $from > $effectiveDate) {
      $from = $effectiveDate;
    }

    if ($effectiveDate !== '' && $to !== '' && $to < $effectiveDate) {
      $to = $effectiveDate;
    }

    $buildDayoffRedirect = function (?string $targetStatus = null) use ($status, $agencyId, $from, $to): string {
      $query = [
        'status' => $targetStatus ?? (string)$status,
      ];

      if ($from !== '') {
        $query['from'] = $from;
      }

      if ($to !== '') {
        $query['to'] = $to;
      }

      if ($agencyId > 0) {
        $query['agency_id'] = (string)$agencyId;
      }

      return '/attendance/dayoff?' . http_build_query($query);
    };

    if ($agencyId <= 0) {
      flash_set('error', 'Select agency.');
      $this->redirect('/attendance/dayoff');
      return;
    }

    if (!$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo "Forbidden";
      exit;
    }

    if ($employeeId <= 0) {
      flash_set('error', 'Select employee.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    if ($currentRestDate === '') {
      flash_set('error', 'Choose which current rest day should move to duty.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    if ($effectiveDate === '') {
      flash_set('error', 'New day-off date is required.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    $minimumDayOffDate = $this->dayOffRequestMinimumDate();
    if ($currentRestDate < $minimumDayOffDate) {
      flash_set('error', 'Only current or future rest days can be moved.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    if ($effectiveDate < $minimumDayOffDate) {
      flash_set('error', 'The new day-off date cannot be in the past.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    if ($currentRestDate === $effectiveDate) {
      flash_set('error', 'The current rest day and the new day-off date must be different.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    $employee = $this->findEmployeeScheduleForAgency($employeeId, $agencyId);
    if (!$employee) {
      flash_set('error', 'Employee not found for this agency.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    $restDayData = $this->resolveEmployeeCurrentRestDateData(
      $employeeId,
      $agencyId,
      (string)($employee['rest_days'] ?? '')
    );
    $availableRestDates = $this->filterDayOffRequestRestDates(
      is_array($restDayData['dates'] ?? null) ? $restDayData['dates'] : []
    );

    if (empty($availableRestDates)) {
      flash_set('error', 'No current rest day is available in the employee timekeeping schedule yet.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    if (!in_array($currentRestDate, $availableRestDates, true)) {
      flash_set('error', 'The selected current rest day is no longer available in the employee schedule.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    if (in_array($effectiveDate, $availableRestDates, true)) {
      flash_set('error', 'The selected new day-off date is already a rest day in timekeeping.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    if (!EmployeeSchedule::hasDutySchedule($employeeId, $effectiveDate)) {
      flash_set('error', 'The selected new day-off date has no duty schedule to swap yet.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    $currentRestDays = $this->formatEmployeeRestDateLabel($currentRestDate);
    if ($currentRestDays === '') {
      flash_set('error', 'The selected current rest day is invalid.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    if ($requestedRestDays === '') {
      $requestedRestDays = $this->formatEmployeeRestDateLabel($effectiveDate);
    }

    if ($requestedRestDays === '') {
      flash_set('error', 'The selected new day-off date is invalid.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    $newId = ChangeDayOffRequest::createEmployeeRequest([
      'agency_id' => $agencyId,
      'employee_id' => $employeeId,
      'current_rest_days' => $currentRestDays,
      'current_rest_date' => $currentRestDate,
      'requested_rest_days' => $requestedRestDays,
      'effective_date' => $effectiveDate,
      'reason' => $remarks,
    ]);

    if ($newId <= 0) {
      flash_set('error', 'Unable to submit the day-off change request.');
      $this->redirect($buildDayoffRedirect());
      return;
    }

    AuditLog::log((int)Auth::id(), 'Change Day-Off Requested',
      "Request ID: {$newId}\nAgency ID: {$agencyId}\nEmployee ID: {$employeeId}\nEmployee: {$employee['employee_name']}\nRest Day To Move: {$currentRestDays}\nNew Day-Off: {$requestedRestDays}\nNew Day-Off Date: {$effectiveDate}\nReason: {$remarks}"
    );

    $this->pushWorkflowNotification(
      $this->notificationRecipients($agencyId, ['agency', 'bu_head'], ['admin'], [(int)Auth::id()]),
      'dayoff_requested',
      'Change Day-off Submitted',
      "{$employee['employee_name']} requested a day-off swap from {$currentRestDays} to {$requestedRestDays}.",
      '/attendance/dayoff?status=pending&agency_id=' . urlencode((string)$agencyId)
    );

    flash_set('success', 'Day-off swap request submitted for approval.');
    $this->redirect($buildDayoffRedirect('pending'));
  }

  public function reviewDayoff(): void {
    Auth::requireRole('bu_head');

    $u = Auth::user();

    $id = (int)($_POST['id'] ?? 0);
    $action = trim((string)($_POST['action'] ?? ''));
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $status = $_POST['status'] ?? 'pending';
    $agencyIdParam = $_POST['agency_id'] ?? '';
    $from = trim((string)($_POST['from'] ?? ''));
    $to = trim((string)($_POST['to'] ?? ''));
    $redir = '/attendance/dayoff?status='.urlencode($status);
    if ($from !== '') {
      $redir .= '&from='.urlencode($from);
    }
    if ($to !== '') {
      $redir .= '&to='.urlencode($to);
    }
    if ($agencyIdParam !== '') {
      $redir .= '&agency_id='.urlencode((string)$agencyIdParam);
    }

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

    if (!$this->canAccessWorkforceRequestAgency($u, (int)$row['agency_id'])) {
      flash_set('error', 'Not allowed.');
      $this->redirect('/attendance/dayoff');
      return;
    }

    $currentStatus = (string)($row['status'] ?? 'pending');
    if ($currentStatus !== 'pending') {
      flash_set('error', 'This request was already reviewed.');
      $this->redirect($redir);
      return;
    }

    $remarks = $this->normalizeDecisionRemarks($remarks);
    if (!$this->hasMinimumDecisionRemarkWords($remarks)) {
      flash_set('error', ($action === 'approve' ? 'Approval' : 'Decline') . ' remarks must contain at least 5 words.');
      $this->redirect($redir);
      return;
    }

    if ($action === 'approve') {
      if (method_exists(ChangeDayOffRequest::class, 'approve')) {
        ChangeDayOffRequest::approve($id, (int)Auth::id(), $remarks);
      }

      AuditLog::log((int)Auth::id(), 'Change Day-Off Approved',
        "Request ID: {$id}\nEmployee ID: {$row['employee_id']}\nRest Day To Move: {$row['current_rest_days']}\nNew Day-Off: {$row['requested_rest_days']}\nNew Day-Off Date: {$row['effective_date']}\nReview Remarks: {$remarks}"
      );

      $this->pushWorkflowNotification(
        $this->notificationRecipients((int)($row['agency_id'] ?? 0), ['agency', 'bu_head'], ['admin'], [(int)Auth::id()]),
        'dayoff_approved',
        'Change Day-off Approved',
        "Day-off swap request #{$id} was approved for {$row['requested_rest_days']}.",
        '/attendance/dayoff?status=approved&agency_id=' . urlencode((string)($row['agency_id'] ?? 0))
      );

      $currentRestDate = trim((string)($row['current_rest_date'] ?? ''));
      $effectiveDate = trim((string)($row['effective_date'] ?? ''));
      $biometricRefresh = $this->refreshBiometricDutyAccessForScheduleChange(
        (int)($row['agency_id'] ?? 0),
        [],
        $currentRestDate !== '' ? $currentRestDate : $effectiveDate,
        $effectiveDate,
        (int)Auth::id()
      );
      flash_set('success', 'Day-off swap request approved and the employee schedule was updated.' . $this->biometricDutyRefreshFlashMessage($biometricRefresh));
    } else {
      if (method_exists(ChangeDayOffRequest::class, 'decline')) {
        ChangeDayOffRequest::decline($id, (int)Auth::id(), $remarks);
      }

      AuditLog::log((int)Auth::id(), 'Change Day-Off Declined',
        "Request ID: {$id}\nEmployee ID: {$row['employee_id']}\nRest Day To Move: {$row['current_rest_days']}\nNew Day-Off: {$row['requested_rest_days']}\nNew Day-Off Date: {$row['effective_date']}\nReview Remarks: {$remarks}"
      );

      $this->pushWorkflowNotification(
        $this->notificationRecipients((int)($row['agency_id'] ?? 0), ['agency', 'bu_head'], ['admin'], [(int)Auth::id()]),
        'dayoff_declined',
        'Change Day-off Declined',
        "Day-off change request #{$id} for {$row['effective_date']} was declined.",
        '/attendance/dayoff?status=declined&agency_id=' . urlencode((string)($row['agency_id'] ?? 0))
      );

      flash_set('success', 'Change day-off request declined.');
    }

    $this->redirect($redir);
  }

  private function userBuildingIds(array $user): array {
    $ids = $user['building_ids'] ?? [];

    if (!is_array($ids) || empty($ids)) {
      $csv = trim((string)($user['building_ids_csv'] ?? ''));
      $ids = $csv !== '' ? explode(',', $csv) : [];
    }

    $userId = (int)($user['id'] ?? 0);
    if ($userId > 0) {
      try {
        $storedBuildingIds = User::buildingIds($userId);
        if (!empty($storedBuildingIds)) {
          $ids = array_merge((array)$ids, $storedBuildingIds);
        }
      } catch (\Throwable $e) {
        // Keep the session/fallback building scope if the optional pivot table is unavailable.
      }
    }

    if (!is_array($ids) || empty($ids)) {
      $single = (int)($user['building_id'] ?? 0);
      $ids = $single > 0 ? [$single] : [];
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
    sort($ids);

    return $ids;
  }

  private function normalizeAttendanceBuildingId(array $user, int $agencyId, int $buildingId): int {
    if ($agencyId <= 0 || $buildingId <= 0) {
      return 0;
    }

    return $this->canAccessAgencyBuilding($user, $agencyId, $buildingId) ? $buildingId : 0;
  }

  private function accessibleAttendanceBuildingIdsForAgency(array $user, int $agencyId): array {
    if ($agencyId <= 0) {
      return [];
    }

    $agency = Agency::find($agencyId);
    if (!$agency) {
      return [];
    }

    $agencyBuildingIds = Agency::assignedBuildingIds($agency);
    $role = (string)($user['role'] ?? '');

    if (in_array($role, ['admin', 'agency'], true)) {
      return $agencyBuildingIds;
    }

    if (in_array($role, ['operation', 'bu_head', 'security_head'], true)) {
      $userBuildingIds = $this->userBuildingIds($user);
      return array_values(array_intersect($agencyBuildingIds, $userBuildingIds));
    }

    return [];
  }

  private function reviewableAttendanceBuildingIdsForAgency(array $user, int $agencyId): array {
    if ($agencyId <= 0) {
      return [];
    }

    $agency = Agency::find($agencyId);
    if (!$agency) {
      return [];
    }

    $role = (string)($user['role'] ?? '');
    if (in_array($role, ['admin', 'agency'], true)) {
      return Agency::assignedBuildingIds($agency);
    }

    if (in_array($role, ['operation', 'bu_head', 'security_head'], true) && $this->canAccessAgency($user, $agencyId)) {
      return Agency::assignedBuildingIds($agency);
    }

    return [];
  }

  private function canReviewAgencyBuilding(array $user, int $agencyId, int $buildingId): bool {
    if ($agencyId <= 0 || $buildingId <= 0) {
      return false;
    }

    return in_array($buildingId, $this->reviewableAttendanceBuildingIdsForAgency($user, $agencyId), true);
  }

  private function canReviewScheduleAgencyBuilding(array $user, int $agencyId, int $buildingId): bool {
    if ($agencyId <= 0 || $buildingId <= 0 || !$this->canAccessSchedulingAgency($user, $agencyId)) {
      return false;
    }

    $agency = Agency::find($agencyId);
    if (!$agency || !Agency::usesBuilding($agency, $buildingId)) {
      return false;
    }

    $role = strtolower(trim((string)($user['role'] ?? '')));
    if (in_array($role, ['admin', 'agency'], true)) {
      return true;
    }

    return in_array($buildingId, $this->userBuildingIds($user), true);
  }

  private function autoSelectedAttendanceApprovalBuildingId(array $user, int $agencyId, string $from, string $to, bool $isSchedulePeriod = false): int {
    $reviewableBuildingIds = $isSchedulePeriod
      ? array_values(array_filter(
          Agency::assignedBuildingIds(Agency::find($agencyId) ?: []),
          fn(int $buildingId): bool => $this->canReviewScheduleAgencyBuilding($user, $agencyId, $buildingId)
        ))
      : $this->reviewableAttendanceBuildingIdsForAgency($user, $agencyId);
    if (empty($reviewableBuildingIds) || trim($from) === '' || trim($to) === '') {
      return 0;
    }

    $role = strtolower(trim((string)($user['role'] ?? '')));
    $approvalCondition = match ($role) {
      'operation' => "aa.status = 'agency_submitted' AND aa.operation_approved_at IS NULL",
      'bu_head' => "aa.status = 'agency_submitted' AND aa.operation_approved_at IS NOT NULL AND aa.bu_head_approved_at IS NULL",
      'security_head' => "aa.status = 'agency_submitted' AND aa.operation_approved_at IS NULL AND aa.bu_head_approved_at IS NULL",
      'admin' => "aa.status <> 'draft'",
      default => '',
    };
    $workflowType = $isSchedulePeriod ? 'schedule' : 'attendance';

    if ($approvalCondition === '') {
      return 0;
    }

    $placeholders = implode(',', array_fill(0, count($reviewableBuildingIds), '?'));
    $st = DB::pdo()->prepare("
      SELECT DISTINCT aa.building_id
      FROM attendance_approvals aa
      WHERE aa.agency_id = ?
        AND aa.workflow_type = ?
        AND aa.period_start = ?
        AND aa.period_end = ?
        AND aa.building_id IN ($placeholders)
        AND {$approvalCondition}
      ORDER BY aa.building_id ASC
    ");
    $st->execute(array_merge([$agencyId, $workflowType, $from, $to], $reviewableBuildingIds));

    $buildingIds = array_values(array_unique(array_filter(
      array_map(static fn($value): int => (int)$value, array_column($st->fetchAll(), 'building_id')),
      static fn(int $buildingId): bool => $buildingId > 0
    )));

    return count($buildingIds) === 1 ? (int)$buildingIds[0] : 0;
  }

  private function canAccessAgencyBuilding(array $user, int $agencyId, int $buildingId): bool {
    if ($agencyId <= 0 || $buildingId <= 0) {
      return false;
    }

    $agency = Agency::find($agencyId);
    if (!$agency || !Agency::usesBuilding($agency, $buildingId)) {
      return false;
    }

    $role = (string)($user['role'] ?? '');
    if ($role === 'admin') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if (in_array($role, ['operation', 'bu_head', 'security_head'], true)) {
      return in_array($buildingId, $this->userBuildingIds($user), true);
    }

    return false;
  }

  private function attendanceBuildingOptionsForAgencies(array $agencies): array {
    $buildingMap = [];
    foreach (Building::all() as $building) {
      $id = (int)($building['id'] ?? 0);
      if ($id > 0) {
        $buildingMap[$id] = $building;
      }
    }

    $optionsByAgency = [];
    foreach ($agencies as $agency) {
      $agencyId = (int)($agency['id'] ?? 0);
      if ($agencyId <= 0) {
        continue;
      }

      $options = [];
      foreach (Agency::assignedBuildingIds($agency) as $buildingId) {
        $building = $buildingMap[$buildingId] ?? null;
        $label = $building
          ? trim((string)($building['name'] ?? ''))
          : '';
        $code = $building
          ? trim((string)($building['building_code'] ?? ''))
          : '';

        if ($label === '' && $code !== '') {
          $label = $code;
        }
        if ($label === '') {
          $label = 'Building #' . $buildingId;
        }

        $options[] = [
          'id' => $buildingId,
          'name' => $label,
        ];
      }

      $optionsByAgency[$agencyId] = $options;
    }

    return $optionsByAgency;
  }

  private function attendanceBuildingNameFromOptions(array $optionsByAgency, int $agencyId, int $buildingId): string {
    if ($agencyId <= 0 || $buildingId <= 0) {
      return '';
    }

    foreach (($optionsByAgency[$agencyId] ?? []) as $option) {
      if ((int)($option['id'] ?? 0) === $buildingId) {
        return (string)($option['name'] ?? '');
      }
    }

    return '';
  }

  private function canAccessAgency(array $user, int $agencyId): bool {
    $role = $user['role'] ?? '';

    if ($role === 'admin') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if (!in_array($role, ['operation', 'bu_head', 'security_head'], true)) {
      return false;
    }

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
    if ($role === 'bu_head' && strtolower(trim(($agency['category'] ?? ''))) !== 'housekeeping') {
      return false;
    }

    $buildingIds = $this->userBuildingIds($user);
    return Agency::overlapsBuildings($agency, $buildingIds);
  }

  private function canAccessSchedulingAgency(array $user, int $agencyId): bool {
    $role = strtolower(trim((string)($user['role'] ?? '')));
    if ($role !== 'bu_head') {
      return $this->canAccessAgency($user, $agencyId);
    }

    $agency = Agency::find($agencyId);
    if (!$agency || !in_array(strtolower(trim((string)($agency['category'] ?? ''))), ['housekeeping', 'security'], true)) {
      return false;
    }

    return Agency::overlapsBuildings($agency, $this->userBuildingIds($user));
  }

  private function canAccessWorkforceRequestAgency(array $user, int $agencyId): bool {
    $role = strtolower(trim((string)($user['role'] ?? '')));
    if ($role !== 'bu_head') {
      return $this->canAccessAgency($user, $agencyId);
    }

    $agency = Agency::find($agencyId);
    if (!$agency || !in_array(strtolower(trim((string)($agency['category'] ?? ''))), ['housekeeping', 'security'], true)) {
      return false;
    }

    return Agency::overlapsBuildings($agency, $this->userBuildingIds($user));
  }

  private function agenciesForUser(array $user): array {
    $role = $user['role'] ?? '';

    if ($role === 'admin') {
      return Agency::all();
    }

    if ($role === 'agency') {
      $agencyId = (int)($user['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        return [];
      }
      $agency = Agency::find($agencyId);
      return $agency ? [$agency] : [];
    }

    if (in_array($role, ['operation','bu_head','security_head'], true)) {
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

  private function pendingSchedulingApprovalsForUser(array $user): array {
    $this->ensureAttendanceApprovalColumns();

    $role = strtolower(trim((string)($user['role'] ?? '')));
    if (!in_array($role, ['operation', 'bu_head', 'security_head'], true)) {
      return [];
    }

    $agencies = $this->agenciesForUser($user);
    $agencyIds = array_values(array_unique(array_filter(
      array_map(static fn(array $agency): int => (int)($agency['id'] ?? 0), $agencies),
      static fn(int $agencyId): bool => $agencyId > 0
    )));

    if (empty($agencyIds)) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($agencyIds), '?'));
    $approvalCondition = match ($role) {
      'operation' => 'aa.operation_approved_at IS NULL',
      'bu_head' => 'aa.operation_approved_at IS NOT NULL AND aa.bu_head_approved_at IS NULL',
      'security_head' => 'aa.operation_approved_at IS NULL AND aa.bu_head_approved_at IS NULL',
      default => '1 = 0',
    };
    $st = DB::pdo()->prepare("
      SELECT
        aa.*,
        COALESCE(NULLIF(aa.building_id, 0), a.building_id) AS approval_building_id,
        a.name AS agency_name,
        a.category AS category,
        b.name AS building_name
      FROM attendance_approvals aa
      JOIN agencies a ON a.id = aa.agency_id
      LEFT JOIN buildings b ON b.id = COALESCE(NULLIF(aa.building_id, 0), a.building_id)
      WHERE aa.status = 'agency_submitted'
        AND aa.workflow_type = 'schedule'
        AND aa.agency_id IN ($placeholders)
        AND {$approvalCondition}
      ORDER BY
        COALESCE(aa.operation_approved_at, aa.submitted_at, aa.updated_at, aa.created_at) DESC,
        aa.operation_approved_at DESC,
        aa.submitted_at DESC,
        aa.updated_at DESC,
        aa.created_at DESC
    ");
    $st->execute($agencyIds);

    $uniqueApprovals = [];
    foreach ($st->fetchAll() as $row) {
      $agencyId = (int)($row['agency_id'] ?? 0);
      $buildingId = (int)($row['approval_building_id'] ?? ($row['building_id'] ?? 0));
      $periodStart = (string)($row['period_start'] ?? '');
      $periodEnd = (string)($row['period_end'] ?? '');
      if ($agencyId <= 0 || $periodStart === '' || $periodEnd === '') {
        continue;
      }

      $key = $agencyId . '|' . $buildingId . '|' . $periodStart . '|' . $periodEnd;
      if (isset($uniqueApprovals[$key])) {
        continue;
      }

      $scheduleSummary = EmployeeSchedule::scheduleSummaryByAgency($agencyId, $periodStart, $periodEnd, $buildingId > 0 ? $buildingId : null);
      $scheduleRows = (int)($scheduleSummary['total_rows'] ?? 0);
      if ($scheduleRows <= 0) {
        continue;
      }

      if (!$this->schedulePeriodExists($agencyId, $periodStart, $periodEnd, $buildingId > 0 ? $buildingId : null)) {
        continue;
      }

      $row['building_id'] = $buildingId;
      $row['schedule_rows'] = $scheduleRows;
      $uniqueApprovals[$key] = $row;
    }

    return array_values($uniqueApprovals);
  }

  private function pendingAttendanceApprovalsForUser(array $user): array {
    $this->ensureAttendanceApprovalColumns();

    $role = strtolower(trim((string)($user['role'] ?? '')));
    if (!in_array($role, ['admin', 'operation', 'bu_head', 'security_head'], true)) {
      return [];
    }

    $agencies = $this->agenciesForUser($user);
    $agencyIds = array_values(array_unique(array_filter(
      array_map(static fn(array $agency): int => (int)($agency['id'] ?? 0), $agencies),
      static fn(int $agencyId): bool => $agencyId > 0
    )));

    if (empty($agencyIds)) {
      return [];
    }

    $params = $agencyIds;
    $agencyPlaceholders = implode(',', array_fill(0, count($agencyIds), '?'));
    $buildingSql = '';

    if (in_array($role, ['operation', 'bu_head', 'security_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        return [];
      }

      $buildingPlaceholders = implode(',', array_fill(0, count($buildingIds), '?'));
      $buildingSql = " AND COALESCE(NULLIF(aa.building_id, 0), a.building_id) IN ($buildingPlaceholders)";
      $params = array_merge($params, $buildingIds);
    }

    $approvalCondition = match ($role) {
      'bu_head' => 'aa.operation_approved_at IS NOT NULL AND aa.bu_head_approved_at IS NULL',
      'security_head' => 'aa.bu_head_approved_at IS NULL',
      default => 'aa.operation_approved_at IS NULL',
    };

    $st = DB::pdo()->prepare("
      SELECT
        aa.*,
        COALESCE(NULLIF(aa.building_id, 0), a.building_id) AS approval_building_id,
        a.name AS agency_name,
        a.category AS category,
        b.name AS building_name
      FROM attendance_approvals aa
      JOIN agencies a ON a.id = aa.agency_id
      LEFT JOIN buildings b ON b.id = COALESCE(NULLIF(aa.building_id, 0), a.building_id)
      WHERE aa.status = 'agency_submitted'
        AND aa.workflow_type = 'attendance'
        AND aa.agency_id IN ($agencyPlaceholders)
        {$buildingSql}
        AND {$approvalCondition}
      ORDER BY
        COALESCE(aa.operation_approved_at, aa.submitted_at, aa.updated_at, aa.created_at) DESC,
        aa.operation_approved_at DESC,
        aa.submitted_at DESC,
        aa.updated_at DESC,
        aa.created_at DESC
    ");
    $st->execute($params);

    $uniqueApprovals = [];
    foreach ($st->fetchAll() as $row) {
      $agencyId = (int)($row['agency_id'] ?? 0);
      $buildingId = (int)($row['approval_building_id'] ?? ($row['building_id'] ?? 0));
      $periodStart = (string)($row['period_start'] ?? '');
      $periodEnd = (string)($row['period_end'] ?? '');
      if ($agencyId <= 0 || $periodStart === '' || $periodEnd === '') {
        continue;
      }

      $key = $agencyId . '|' . $buildingId . '|' . $periodStart . '|' . $periodEnd;
      if (isset($uniqueApprovals[$key])) {
        continue;
      }

      $scheduleSummary = EmployeeSchedule::scheduleSummaryByAgency($agencyId, $periodStart, $periodEnd, $buildingId > 0 ? $buildingId : null);
      $attendanceSummary = Timesheet::summaryByAgencyRange($agencyId, $periodStart, $periodEnd, $buildingId > 0 ? $buildingId : null);
      $scheduleRows = (int)($scheduleSummary['total_rows'] ?? 0);
      $timesheetRows = (int)($attendanceSummary['rows_count'] ?? 0);
      if ($timesheetRows <= 0) {
        continue;
      }

      $row['building_id'] = $buildingId;
      $row['schedule_rows'] = $scheduleRows;
      $row['timesheet_rows'] = $timesheetRows;
      $uniqueApprovals[$key] = $row;
    }

    return array_values($uniqueApprovals);
  }

  private function scheduleApprovalPeriodsForUser(array $user, array $agencies, ?int $selectedAgencyId = null, ?int $selectedBuildingId = null): array {
    $this->ensureAttendanceApprovalColumns();

    $agencyIds = array_values(array_unique(array_filter(
      array_map(static fn(array $agency): int => (int)($agency['id'] ?? 0), $agencies),
      static fn(int $agencyId): bool => $agencyId > 0
    )));

    $selectedAgencyId = max(0, (int)($selectedAgencyId ?? 0));
    if ($selectedAgencyId > 0) {
      if (!in_array($selectedAgencyId, $agencyIds, true)) {
        return [];
      }
      $agencyIds = [$selectedAgencyId];
    }

    if (empty($agencyIds)) {
      return [];
    }

    $role = strtolower(trim((string)($user['role'] ?? '')));
    $buildingIds = [];
    if (in_array($role, ['operation', 'bu_head', 'security_head'], true)) {
      if (empty($this->userBuildingIds($user))) {
        return [];
      }
    }

    $selectedBuildingId = max(0, (int)($selectedBuildingId ?? 0));
    if ($selectedBuildingId > 0) {
      $buildingIds = [$selectedBuildingId];
    }

    $agencyPlaceholders = implode(',', array_fill(0, count($agencyIds), '?'));
    $params = $agencyIds;
    $buildingSql = '';

    if (!empty($buildingIds)) {
      $buildingPlaceholders = implode(',', array_fill(0, count($buildingIds), '?'));
      $buildingSql = " AND (aa.building_id = 0 OR aa.building_id IN ($buildingPlaceholders))";
      $params = array_merge($params, $buildingIds);
    }

    $st = DB::pdo()->prepare("
      SELECT
        aa.*,
        COALESCE(NULLIF(aa.building_id, 0), a.building_id) AS approval_building_id,
        a.name AS agency_name,
        a.category AS category,
        b.name AS building_name,
        final_reviewer.name AS reviewed_by_name,
        approval_reviewer.name AS final_approved_by_name,
        operation_reviewer.name AS operation_approved_by_name
      FROM attendance_approvals aa
      JOIN agencies a ON a.id = aa.agency_id
      LEFT JOIN buildings b ON b.id = COALESCE(NULLIF(aa.building_id, 0), a.building_id)
      LEFT JOIN users final_reviewer ON final_reviewer.id = aa.reviewed_by
      LEFT JOIN users approval_reviewer ON approval_reviewer.id = aa.bu_head_approved_by
      LEFT JOIN users operation_reviewer ON operation_reviewer.id = aa.operation_approved_by
      WHERE aa.agency_id IN ($agencyPlaceholders)
        AND aa.workflow_type = 'schedule'
        {$buildingSql}
      ORDER BY
        aa.period_end DESC,
        aa.period_start DESC,
        CASE WHEN aa.building_id > 0 THEN 1 ELSE 0 END DESC,
        CASE
          WHEN aa.status = 'bu_head_approved' OR aa.bu_head_approved_at IS NOT NULL THEN 4
          WHEN aa.operation_approved_at IS NOT NULL THEN 3
          WHEN aa.status = 'agency_submitted' OR aa.submitted_at IS NOT NULL THEN 2
          ELSE 1
        END DESC,
        COALESCE(aa.bu_head_approved_at, aa.operation_approved_at, aa.submitted_at, aa.generated_at, aa.updated_at, aa.created_at) DESC,
        aa.id DESC
    ");
    $st->execute($params);

    $periods = [];
    foreach ($st->fetchAll() as $row) {
      $agencyId = (int)($row['agency_id'] ?? 0);
      $rawApprovalBuildingId = (int)($row['building_id'] ?? 0);
      $buildingId = $rawApprovalBuildingId > 0
        ? $rawApprovalBuildingId
        : ($selectedBuildingId > 0 ? $selectedBuildingId : 0);
      $periodStart = trim((string)($row['period_start'] ?? ''));
      $periodEnd = trim((string)($row['period_end'] ?? ''));

      if ($agencyId <= 0 || $periodStart === '' || $periodEnd === '') {
        continue;
      }

      if ($periodStart > $periodEnd) {
        [$periodStart, $periodEnd] = [$periodEnd, $periodStart];
      }

      if ($buildingId > 0) {
        if (!$this->canReviewScheduleAgencyBuilding($user, $agencyId, $buildingId)) {
          continue;
        }
      } elseif (!$this->canAccessSchedulingAgency($user, $agencyId)) {
        continue;
      }

      $scheduleSummary = EmployeeSchedule::scheduleSummaryByAgency(
        $agencyId,
        $periodStart,
        $periodEnd,
        $buildingId > 0 ? $buildingId : null
      );
      $scheduleRows = (int)($scheduleSummary['total_rows'] ?? 0);
      if ($scheduleRows <= 0) {
        continue;
      }

      if (!$this->schedulePeriodExists($agencyId, $periodStart, $periodEnd, $buildingId > 0 ? $buildingId : null)) {
        continue;
      }

      if ($buildingId > 0 && (int)($row['approval_building_id'] ?? 0) !== $buildingId) {
        $building = Building::find($buildingId);
        if ($building) {
          $row['building_name'] = (string)($building['name'] ?? $row['building_name'] ?? '');
        }
      } elseif ($rawApprovalBuildingId <= 0 && $selectedBuildingId <= 0) {
        $row['building_name'] = 'All buildings';
      }

      $key = $agencyId . '|' . $buildingId . '|' . $periodStart . '|' . $periodEnd;
      if (isset($periods[$key])) {
        continue;
      }

      $row['building_id'] = $buildingId;
      $row['period_start'] = $periodStart;
      $row['period_end'] = $periodEnd;
      $row['workflow_stage'] = $this->scheduleWorkflowStage($row, $row);
      $row['workflow_label'] = $this->scheduleWorkflowLabel($row, $row);
      $row['schedule_rows'] = $scheduleRows;
      $row['schedule_employees'] = (int)($scheduleSummary['total_employees'] ?? 0);
      $periods[$key] = $row;
    }

    $scheduleParams = $agencyIds;
    $scheduleBuildingSql = '';
    if (!empty($buildingIds)) {
      $scheduleBuildingPlaceholders = implode(',', array_fill(0, count($buildingIds), '?'));
      $scheduleBuildingSql = " AND es.building_id IN ($scheduleBuildingPlaceholders)";
      $scheduleParams = array_merge($scheduleParams, $buildingIds);
    }

    $scheduleSt = DB::pdo()->prepare("
      SELECT
        es.agency_id,
        es.building_id,
        a.name AS agency_name,
        a.category AS category,
        b.name AS building_name,
        CASE
          WHEN es.pc_from IS NULL OR es.pc_from = '' THEN MIN(es.work_date)
          ELSE es.pc_from
        END AS period_start,
        CASE
          WHEN es.pc_to IS NULL OR es.pc_to = '' THEN MAX(es.work_date)
          ELSE es.pc_to
        END AS period_end,
        COUNT(*) AS schedule_rows,
        COUNT(DISTINCT es.employee_id) AS schedule_employees
      FROM employee_schedules es
      JOIN agencies a ON a.id = es.agency_id
      LEFT JOIN buildings b ON b.id = es.building_id
      WHERE es.agency_id IN ($agencyPlaceholders)
        {$scheduleBuildingSql}
      GROUP BY es.agency_id, es.building_id, es.pc_from, es.pc_to
      ORDER BY
        period_end DESC,
        period_start DESC,
        es.building_id ASC
    ");
    $scheduleSt->execute($scheduleParams);

    foreach ($scheduleSt->fetchAll() as $row) {
      $agencyId = (int)($row['agency_id'] ?? 0);
      $buildingId = (int)($row['building_id'] ?? 0);
      $periodStart = trim((string)($row['period_start'] ?? ''));
      $periodEnd = trim((string)($row['period_end'] ?? ''));
      $scheduleRows = (int)($row['schedule_rows'] ?? 0);

      if ($agencyId <= 0 || $periodStart === '' || $periodEnd === '' || $scheduleRows <= 0) {
        continue;
      }

      if ($periodStart > $periodEnd) {
        [$periodStart, $periodEnd] = [$periodEnd, $periodStart];
      }

      if ($buildingId > 0) {
        if (!$this->canReviewAgencyBuilding($user, $agencyId, $buildingId)) {
          continue;
        }
      } elseif (!$this->canAccessAgency($user, $agencyId)) {
        continue;
      }

      $key = $agencyId . '|' . $buildingId . '|' . $periodStart . '|' . $periodEnd;
      if (isset($periods[$key])) {
        continue;
      }

      $row['id'] = 0;
      $row['period_start'] = $periodStart;
      $row['period_end'] = $periodEnd;
      $row['status'] = 'draft';
      $row['generated_by'] = null;
      $row['generated_at'] = null;
      $row['submitted_by'] = null;
      $row['submitted_at'] = null;
      $row['operation_approved_by'] = null;
      $row['operation_approved_at'] = null;
      $row['bu_head_approved_by'] = null;
      $row['bu_head_approved_at'] = null;
      $row['workflow_stage'] = 'draft';
      $row['workflow_label'] = $this->scheduleWorkflowLabel($row, $row);
      $row['schedule_rows'] = $scheduleRows;
      $row['schedule_employees'] = (int)($row['schedule_employees'] ?? 0);
      $periods[$key] = $row;
    }

    return array_values($periods);
  }

  private function schedulePeriodExists(int $agencyId, string $from, string $to, ?int $buildingId = null): bool {
    $agencyId = (int)$agencyId;
    $from = trim($from);
    $to = trim($to);
    $scopeBuildingId = max(0, (int)($buildingId ?? 0));

    if ($agencyId <= 0 || $from === '' || $to === '') {
      return false;
    }

    if ($from > $to) {
      [$from, $to] = [$to, $from];
    }

    $buildingSql = '';
    $params = [$agencyId];
    if ($scopeBuildingId > 0) {
      $buildingSql = ' AND es.building_id = ?';
      $params[] = $scopeBuildingId;
    }

    $params[] = $from;
    $params[] = $to;

    $st = DB::pdo()->prepare("
      SELECT 1
      FROM (
        SELECT
          CASE
            WHEN es.pc_from IS NULL OR es.pc_from = '' THEN MIN(es.work_date)
            ELSE es.pc_from
          END AS period_start,
          CASE
            WHEN es.pc_to IS NULL OR es.pc_to = '' THEN MAX(es.work_date)
            ELSE es.pc_to
          END AS period_end,
          COUNT(*) AS schedule_rows
        FROM employee_schedules es
        WHERE es.agency_id = ?
          {$buildingSql}
        GROUP BY es.agency_id, es.building_id, es.pc_from, es.pc_to
      ) schedule_periods
      WHERE schedule_periods.period_start = ?
        AND schedule_periods.period_end = ?
        AND schedule_periods.schedule_rows > 0
      LIMIT 1
    ");
    $st->execute($params);

    return (bool)$st->fetchColumn();
  }

  private function findOverlappingSchedulePeriod(int $agencyId, string $from, string $to, ?int $buildingId = null): ?array {
    $agencyId = (int)$agencyId;
    $from = trim($from);
    $to = trim($to);
    $scopeBuildingId = max(0, (int)($buildingId ?? 0));

    if ($agencyId <= 0 || $from === '' || $to === '') {
      return null;
    }

    if ($from > $to) {
      [$from, $to] = [$to, $from];
    }

    $buildingSql = '';
    $params = [$agencyId];
    if ($scopeBuildingId > 0) {
      $buildingSql = ' AND es.building_id = ?';
      $params[] = $scopeBuildingId;
    }

    $params[] = $to;
    $params[] = $from;

    $st = DB::pdo()->prepare("
      SELECT
        schedule_periods.*,
        a.name AS agency_name,
        b.name AS building_name
      FROM (
        SELECT
          es.agency_id,
          COALESCE(es.building_id, 0) AS building_id,
          CASE
            WHEN es.pc_from IS NULL OR es.pc_from = '' THEN MIN(es.work_date)
            ELSE es.pc_from
          END AS period_start,
          CASE
            WHEN es.pc_to IS NULL OR es.pc_to = '' THEN MAX(es.work_date)
            ELSE es.pc_to
          END AS period_end,
          COUNT(*) AS schedule_rows
        FROM employee_schedules es
        WHERE es.agency_id = ?
          {$buildingSql}
        GROUP BY es.agency_id, COALESCE(es.building_id, 0), es.pc_from, es.pc_to
      ) schedule_periods
      JOIN agencies a ON a.id = schedule_periods.agency_id
      LEFT JOIN buildings b ON b.id = NULLIF(schedule_periods.building_id, 0)
      WHERE schedule_periods.period_start <= ?
        AND schedule_periods.period_end >= ?
        AND schedule_periods.schedule_rows > 0
      ORDER BY schedule_periods.period_start DESC, schedule_periods.period_end DESC
      LIMIT 1
    ");
    $st->execute($params);
    $row = $st->fetch();

    return is_array($row) ? $row : null;
  }

  private function scheduleImportOverlapMessage(string $from, string $to, array $overlap): string {
    $existingFrom = trim((string)($overlap['period_start'] ?? ''));
    $existingTo = trim((string)($overlap['period_end'] ?? ''));
    $agencyName = trim((string)($overlap['agency_name'] ?? 'this agency'));
    $buildingName = trim((string)($overlap['building_name'] ?? ''));

    return "The uploaded PC period {$from} to {$to} overlaps an existing uploaded schedule for {$agencyName}"
      . ($buildingName !== '' ? " ({$buildingName})" : '')
      . " covering {$existingFrom} to {$existingTo}. Delete or revise the existing period before uploading another schedule.";
  }

  private function matchingPendingScheduleApprovalForSelection(array $approvals, int $agencyId, string $from, string $to, ?int $buildingId = null): ?array {
    $agencyId = (int)$agencyId;
    if ($agencyId <= 0) {
      return null;
    }

    $buildingId = max(0, (int)($buildingId ?? 0));
    $from = trim($from);
    $to = trim($to);
    if ($from !== '' && $to !== '' && $from > $to) {
      [$from, $to] = [$to, $from];
    }

    foreach ($approvals as $approval) {
      if ((int)($approval['agency_id'] ?? 0) !== $agencyId) {
        continue;
      }

      if ($buildingId > 0 && (int)($approval['building_id'] ?? 0) !== $buildingId) {
        continue;
      }

      $periodStart = trim((string)($approval['period_start'] ?? ''));
      $periodEnd = trim((string)($approval['period_end'] ?? ''));
      if ($periodStart === '' || $periodEnd === '') {
        continue;
      }

      if ($periodStart > $periodEnd) {
        [$periodStart, $periodEnd] = [$periodEnd, $periodStart];
      }

      if ($from === '' || $to === '') {
        return $approval;
      }

      if ($periodStart <= $to && $periodEnd >= $from) {
        return $approval;
      }
    }

    return null;
  }

  private function latestSchedulingPeriodForAgency(int $agencyId): ?array {
    if ($agencyId <= 0) {
      return null;
    }

    $st = DB::pdo()->prepare("
      SELECT *
      FROM attendance_approvals
      WHERE agency_id = ?
        AND workflow_type = 'schedule'
      ORDER BY
        COALESCE(bu_head_approved_at, operation_approved_at, submitted_at, generated_at, updated_at, created_at) DESC,
        period_end DESC,
        period_start DESC,
        id DESC
    ");
    $st->execute([$agencyId]);

    foreach ($st->fetchAll() as $approval) {
      $from = trim((string)($approval['period_start'] ?? ''));
      $to = trim((string)($approval['period_end'] ?? ''));
      if ($from === '' || $to === '') {
        continue;
      }

      $summary = EmployeeSchedule::scheduleSummaryByAgency($agencyId, $from, $to);
      if ((int)($summary['total_rows'] ?? 0) <= 0) {
        continue;
      }

      return [
        'from' => $from,
        'to' => $to,
        'source' => 'approval',
        'workflow_label' => $this->attendanceWorkflowLabel($approval, true),
      ];
    }

    $st = DB::pdo()->prepare("
      SELECT id, work_date, pc_from, pc_to
      FROM employee_schedules
      WHERE agency_id = ?
      ORDER BY COALESCE(updated_at, created_at) DESC, work_date DESC, id DESC
      LIMIT 1
    ");
    $st->execute([$agencyId]);
    $latestSchedule = $st->fetch();
    if (!$latestSchedule) {
      return null;
    }

    $workDate = trim((string)($latestSchedule['work_date'] ?? ''));
    $pcFrom = trim((string)($latestSchedule['pc_from'] ?? ''));
    $pcTo = trim((string)($latestSchedule['pc_to'] ?? ''));

    if ($workDate === '') {
      return null;
    }

    if ($pcFrom !== '' || $pcTo !== '') {
      $from = $pcFrom !== '' ? $pcFrom : $workDate;
      $to = $pcTo !== '' ? $pcTo : $workDate;
      if ($from > $to) {
        [$from, $to] = [$to, $from];
      }

      $summary = EmployeeSchedule::scheduleSummaryByAgency($agencyId, $from, $to);
      if ((int)($summary['total_rows'] ?? 0) > 0) {
        return [
          'from' => $from,
          'to' => $to,
          'source' => 'schedule_pc',
          'workflow_label' => '',
        ];
      }
    }

    return [
      'from' => $workDate,
      'to' => $workDate,
      'source' => 'schedule_day',
      'workflow_label' => '',
    ];
  }

  private function latestSchedulingPeriodFromEmployeeRows(int $employeeId, int $agencyId): ?array {
    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;

    if ($employeeId <= 0 || $agencyId <= 0) {
      return null;
    }

    $st = DB::pdo()->prepare("
      SELECT work_date, pc_from, pc_to
      FROM employee_schedules
      WHERE employee_id = ?
        AND agency_id = ?
      ORDER BY
        COALESCE(pc_to, work_date) DESC,
        COALESCE(updated_at, created_at) DESC,
        work_date DESC,
        id DESC
      LIMIT 1
    ");
    $st->execute([$employeeId, $agencyId]);
    $row = $st->fetch();

    if (!$row) {
      return null;
    }

    $workDate = trim((string)($row['work_date'] ?? ''));
    $from = trim((string)($row['pc_from'] ?? ''));
    $to = trim((string)($row['pc_to'] ?? ''));

    if ($workDate === '') {
      return null;
    }

    if ($from === '') {
      $from = $workDate;
    }

    if ($to === '') {
      $to = $workDate;
    }

    if ($from > $to) {
      [$from, $to] = [$to, $from];
    }

    return [
      'from' => $from,
      'to' => $to,
    ];
  }

  private function schedulingAutoSelectionMessage(array $period): string {
    $from = trim((string)($period['from'] ?? ''));
    $to = trim((string)($period['to'] ?? ''));
    if ($from === '' || $to === '') {
      return 'No date range was selected, so the latest schedule period was loaded automatically. Use Filter to switch periods.';
    }

    $rangeLabel = $this->schedulingDateRangeLabel($from, $to);
    $workflowLabel = trim((string)($period['workflow_label'] ?? ''));

    $message = 'No date range was selected, so the latest schedule period was loaded automatically: ' . $rangeLabel;
    if ($workflowLabel !== '') {
      $message .= ' (' . $workflowLabel . ')';
    }

    return $message . '. Use Filter to switch periods.';
  }

  private function schedulingDateRangeLabel(string $from, string $to): string {
    $fromTs = strtotime($from);
    $toTs = strtotime($to);

    if ($fromTs && $toTs) {
      return date('M d, Y', $fromTs) . ' to ' . date('M d, Y', $toTs);
    }

    return trim($from . ' to ' . $to);
  }

  private function biometricsDevicesForUser(array $user): array {
    $role = (string)($user['role'] ?? '');
    $all = BiometricsDevice::all();
    usort($all, static function (array $a, array $b): int {
      $aEnroll = (int)($a['is_enrollment_device'] ?? 0);
      $bEnroll = (int)($b['is_enrollment_device'] ?? 0);
      if ($aEnroll !== $bEnroll) {
        return $aEnroll <=> $bEnroll;
      }

      return (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0);
    });

    if ($role === 'admin') {
      return $all;
    }

    if (in_array($role, ['operation', 'bu_head', 'security_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if ($buildingIds === []) {
        return [];
      }

      return array_values(array_filter($all, function ($device) use ($buildingIds) {
        $buildingId = (int)($device['building_id'] ?? 0);
        return $buildingId > 0 && in_array($buildingId, $buildingIds, true);
      }));
    }

    if ($role === 'agency') {
      $agencyId = (int)($user['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        return [];
      }

      $agencies = Agency::all();
      $agencyBuildingIds = [];
      foreach ($agencies as $agency) {
        if ((int)($agency['id'] ?? 0) === $agencyId) {
          $agencyBuildingIds = Agency::assignedBuildingIds($agency);
          break;
        }
      }

      if ($agencyBuildingIds === []) {
        return [];
      }

      return array_values(array_filter($all, function ($device) use ($agencyBuildingIds) {
        return in_array((int)($device['building_id'] ?? 0), $agencyBuildingIds, true);
      }));
    }

    return [];
  }

  private function canAccessBiometricsDevice(array $user, array $device): bool {
    $deviceBuildingId = (int)($device['building_id'] ?? 0);
    if ($deviceBuildingId <= 0) {
      return false;
    }

    $role = (string)($user['role'] ?? '');
    if ($role === 'admin') {
      return true;
    }

    if (in_array($role, ['operation', 'bu_head', 'security_head'], true)) {
      return in_array($deviceBuildingId, $this->userBuildingIds($user), true);
    }

    if ($role === 'agency') {
      $agencyId = (int)($user['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        return false;
      }

      foreach (Agency::all() as $agency) {
        if ((int)($agency['id'] ?? 0) === $agencyId) {
          return Agency::usesBuilding($agency, $deviceBuildingId);
        }
      }
    }

    return false;
  }

  private function relieverEmployeesForUser(array $user, ?int $agencyId): array {
    if ($agencyId === null || $agencyId <= 0) {
      return [];
    }

    if (!$this->canAccessAgency($user, $agencyId)) {
      return [];
    }

    $st = DB::pdo()->prepare("
      SELECT
        e.id,
        e.employee_no,
        CONCAT(TRIM(COALESCE(e.first_name, '')), ' ', TRIM(COALESCE(e.last_name, ''))) AS employee_name
      FROM employees e
      WHERE e.agency_id = ?
        AND (e.status IS NULL OR e.status = '' OR e.status = 'active')
      ORDER BY e.first_name ASC, e.last_name ASC, e.id ASC
    ");
    $st->execute([$agencyId]);

    $rows = $st->fetchAll();
    return is_array($rows) ? $rows : [];
  }

  private function dayOffEmployeesForUser(array $user, ?int $agencyId): array {
    if ($agencyId === null || $agencyId <= 0) {
      return [];
    }

    if (!$this->canAccessAgency($user, $agencyId)) {
      return [];
    }

    $st = DB::pdo()->prepare("
      SELECT
        e.id,
        e.employee_no,
        " . $this->effectiveEmployeeRestDaysSelectSql('e') . ",
        CONCAT(TRIM(COALESCE(e.first_name, '')), ' ', TRIM(COALESCE(e.last_name, ''))) AS employee_name
      FROM employees e
      WHERE e.agency_id = ?
        AND (e.status IS NULL OR e.status = '' OR e.status = 'active')
      ORDER BY e.first_name ASC, e.last_name ASC, e.id ASC
    ");
    $st->execute([$agencyId]);

    $rows = $st->fetchAll();
    if (!is_array($rows)) {
      return [];
    }

    foreach ($rows as &$row) {
      $restDayData = $this->resolveEmployeeCurrentRestDateData(
        (int)($row['id'] ?? 0),
        $agencyId,
        (string)($row['rest_days'] ?? '')
      );
      $row['rest_days'] = (string)($restDayData['summary'] ?? '');
      $row['rest_date_options'] = $this->buildEmployeeRestDateOptions(
        is_array($restDayData['dates'] ?? null) ? $restDayData['dates'] : []
      );
    }
    unset($row);

    return is_array($rows) ? $rows : [];
  }

  private function overtimeEmployeesForUser(array $user, ?int $agencyId): array {
    return $this->relieverEmployeesForUser($user, $agencyId);
  }

  private function findEmployeeForAgency(int $employeeId, int $agencyId): ?array {
    $st = DB::pdo()->prepare("
      SELECT
        e.id,
        e.agency_id,
        e.employee_no,
        CONCAT(TRIM(COALESCE(e.first_name, '')), ' ', TRIM(COALESCE(e.last_name, ''))) AS employee_name
      FROM employees e
      WHERE e.id = ?
        AND e.agency_id = ?
      LIMIT 1
    ");
    $st->execute([$employeeId, $agencyId]);
    $row = $st->fetch();

    if ($row) {
      $restDayData = $this->resolveEmployeeCurrentRestDateData(
        (int)($row['id'] ?? 0),
        $agencyId,
        (string)($row['rest_days'] ?? '')
      );
      $row['rest_days'] = (string)($restDayData['summary'] ?? '');
      $row['rest_date_options'] = $this->buildEmployeeRestDateOptions(
        is_array($restDayData['dates'] ?? null) ? $restDayData['dates'] : []
      );
    }

    return $row ?: null;
  }

  private function findEmployeeScheduleForAgency(int $employeeId, int $agencyId): ?array {
    $st = DB::pdo()->prepare("
      SELECT
        e.id,
        e.agency_id,
        e.employee_no,
        " . $this->effectiveEmployeeRestDaysSelectSql('e') . ",
        CONCAT(TRIM(COALESCE(e.first_name, '')), ' ', TRIM(COALESCE(e.last_name, ''))) AS employee_name
      FROM employees e
      WHERE e.id = ?
        AND e.agency_id = ?
      LIMIT 1
    ");
    $st->execute([$employeeId, $agencyId]);
    $row = $st->fetch();

    if ($row) {
      $restDayData = $this->resolveEmployeeCurrentRestDateData(
        (int)($row['id'] ?? 0),
        $agencyId,
        (string)($row['rest_days'] ?? '')
      );
      $row['rest_days'] = (string)($restDayData['summary'] ?? '');
      $row['rest_date_options'] = $this->buildEmployeeRestDateOptions(
        is_array($restDayData['dates'] ?? null) ? $restDayData['dates'] : []
      );
    }

    return $row ?: null;
  }

  private function findEmployeeScheduleContext(int $employeeId): ?array {
    if ($employeeId <= 0) {
      return null;
    }

    if (array_key_exists($employeeId, $this->scheduleImportContextCache)) {
      return $this->scheduleImportContextCache[$employeeId];
    }

    $st = DB::pdo()->prepare("
      SELECT
        e.id,
        e.agency_id,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        a.category AS agency_category,
        a.building_id,
        b.name AS building_name
      FROM employees e
      JOIN agencies a ON a.id = e.agency_id
      LEFT JOIN buildings b ON b.id = a.building_id
      WHERE e.id = ?
      LIMIT 1
    ");
    $st->execute([$employeeId]);
    $row = $st->fetch();

    $this->scheduleImportContextCache[$employeeId] = $row ?: null;
    return $this->scheduleImportContextCache[$employeeId];
  }

  private function agencyScheduleEditLockMessage(array $user, int $agencyId, string $from, string $to, ?int $buildingId = null): ?string {
    $approval = $this->findOverlappingLockedScheduleApproval($agencyId, $from, $to, $buildingId);
    if (!$approval) {
      return null;
    }

    $label = $this->scheduleWorkflowLabel($approval, $approval);
    $lockedFrom = trim((string)($approval['period_start'] ?? ''));
    $lockedTo = trim((string)($approval['period_end'] ?? ''));
    $lockedPeriod = $lockedFrom !== '' && $lockedTo !== ''
      ? " {$lockedFrom} to {$lockedTo}"
      : '';

    return "Uploaded PC period {$from} to {$to} overlaps the {$label} schedule period{$lockedPeriod}. Submitted or approved schedules cannot be edited unless the period is returned to draft.";
  }

  private function findOverlappingLockedScheduleApproval(int $agencyId, string $from, string $to, ?int $buildingId = null): ?array {
    $this->ensureAttendanceApprovalColumns();

    $from = trim($from);
    $to = trim($to);
    if ($agencyId <= 0 || $from === '' || $to === '') {
      return null;
    }

    if ($from > $to) {
      [$from, $to] = [$to, $from];
    }

    $scopeBuildingId = max(0, (int)($buildingId ?? 0));
    $st = DB::pdo()->prepare("
      SELECT aa.*, a.category
      FROM attendance_approvals aa
      LEFT JOIN agencies a ON a.id = aa.agency_id
      WHERE aa.agency_id = ?
        AND aa.workflow_type = 'schedule'
        AND aa.building_id = ?
        AND aa.period_start <= ?
        AND aa.period_end >= ?
        AND (
          aa.status <> 'draft'
          OR aa.submitted_at IS NOT NULL
          OR aa.operation_approved_at IS NOT NULL
          OR aa.bu_head_approved_at IS NOT NULL
        )
      ORDER BY
        CASE
          WHEN aa.status = 'bu_head_approved' OR aa.bu_head_approved_at IS NOT NULL THEN 4
          WHEN aa.operation_approved_at IS NOT NULL THEN 3
          WHEN aa.status = 'agency_submitted' OR aa.submitted_at IS NOT NULL THEN 2
          ELSE 1
        END DESC,
        COALESCE(aa.bu_head_approved_at, aa.operation_approved_at, aa.submitted_at, aa.updated_at, aa.created_at) DESC
      LIMIT 1
    ");
    $st->execute([$agencyId, $scopeBuildingId, $to, $from]);
    $row = $st->fetch();

    return $row ?: null;
  }

  private function findAttendanceApproval(int $agencyId, string $from, string $to, ?int $buildingId = null, string $workflowType = 'attendance'): ?array {
    $this->ensureAttendanceApprovalColumns();

    $scopeBuildingId = max(0, (int)($buildingId ?? 0));
    $workflowType = $workflowType === 'schedule' ? 'schedule' : 'attendance';

    $st = DB::pdo()->prepare("
      SELECT aa.*,
        submitter.name AS submitted_by_name,
        operation_reviewer.name AS operation_approved_by_name,
        bu_head_reviewer.name AS bu_head_approved_by_name,
        final_reviewer.name AS reviewed_by_name
      FROM attendance_approvals aa
      LEFT JOIN users submitter ON submitter.id = aa.submitted_by
      LEFT JOIN users operation_reviewer ON operation_reviewer.id = aa.operation_approved_by
      LEFT JOIN users bu_head_reviewer ON bu_head_reviewer.id = aa.bu_head_approved_by
      LEFT JOIN users final_reviewer ON final_reviewer.id = aa.reviewed_by
      WHERE aa.agency_id = ?
        AND aa.building_id = ?
        AND aa.period_start = ?
        AND aa.period_end = ?
        AND aa.workflow_type = ?
      ORDER BY
        CASE aa.status
          WHEN 'bu_head_approved' THEN 3
          WHEN 'agency_submitted' THEN 2
          ELSE 1
        END DESC,
        COALESCE(aa.bu_head_approved_at, aa.operation_approved_at, aa.submitted_at, aa.reviewed_at, aa.generated_at, aa.updated_at, aa.created_at) DESC,
        aa.operation_approved_at DESC,
        aa.submitted_at DESC,
        aa.reviewed_at DESC,
        aa.generated_at DESC,
        aa.updated_at DESC,
        aa.created_at DESC
      LIMIT 1
    ");
    $st->execute([$agencyId, $scopeBuildingId, $from, $to, $workflowType]);
    $row = $st->fetch();
    return $row ?: null;
  }

  private function findOverlappingLockedAttendanceApproval(int $agencyId, string $from, string $to, ?int $buildingId = null): ?array {
    $this->ensureAttendanceApprovalColumns();

    $from = trim($from);
    $to = trim($to);
    if ($agencyId <= 0 || $from === '' || $to === '') {
      return null;
    }

    if ($from > $to) {
      [$from, $to] = [$to, $from];
    }

    $scopeBuildingId = max(0, (int)($buildingId ?? 0));
    $st = DB::pdo()->prepare("
      SELECT aa.*
      FROM attendance_approvals aa
      WHERE aa.agency_id = ?
        AND aa.building_id = ?
        AND aa.workflow_type = 'attendance'
        AND aa.period_start <= ?
        AND aa.period_end >= ?
        AND NOT (aa.period_start = ? AND aa.period_end = ?)
        AND (
          aa.status <> 'draft'
          OR aa.submitted_at IS NOT NULL
          OR aa.operation_approved_at IS NOT NULL
          OR aa.bu_head_approved_at IS NOT NULL
        )
      ORDER BY
        CASE
          WHEN aa.status = 'bu_head_approved' OR aa.bu_head_approved_at IS NOT NULL THEN 4
          WHEN aa.operation_approved_at IS NOT NULL THEN 3
          WHEN aa.status = 'agency_submitted' OR aa.submitted_at IS NOT NULL THEN 2
          ELSE 1
        END DESC,
        COALESCE(aa.bu_head_approved_at, aa.operation_approved_at, aa.submitted_at, aa.updated_at, aa.created_at) DESC
      LIMIT 1
    ");
    $st->execute([$agencyId, $scopeBuildingId, $to, $from, $from, $to]);
    $row = $st->fetch();

    return $row ?: null;
  }

  private function employeeRestDaysColumnAvailable(): bool {
    if (self::$employeeRestDaysColumnAvailable !== null) {
      return self::$employeeRestDaysColumnAvailable;
    }

    try {
      $st = DB::pdo()->query("SHOW COLUMNS FROM employees LIKE 'rest_days'");
      self::$employeeRestDaysColumnAvailable = (bool)($st && $st->fetch());
    } catch (\Throwable $e) {
      self::$employeeRestDaysColumnAvailable = false;
    }

    return self::$employeeRestDaysColumnAvailable;
  }

  private function employeeRestDaysSelectSql(string $alias = 'e'): string {
    return $this->employeeRestDaysValueSql($alias) . " AS rest_days";
  }

  private function employeeRestDaysValueSql(string $alias = 'e'): string {
    return $this->employeeRestDaysColumnAvailable()
      ? $alias . ".rest_days"
      : "NULL";
  }

  private function effectiveEmployeeRestDaysSelectSql(string $alias = 'e'): string {
    return "COALESCE(" . $this->latestApprovedRestDaysSql($alias) . ", " . $this->employeeRestDaysValueSql($alias) . ") AS rest_days";
  }

  private function latestApprovedRestDaysSql(string $alias = 'e'): string {
    return "(
      SELECT cdr.requested_rest_days
      FROM change_dayoff_requests cdr
      WHERE cdr.employee_id = " . $alias . ".id
        AND cdr.agency_id = " . $alias . ".agency_id
        AND cdr.status = 'approved'
      ORDER BY
        cdr.effective_date DESC,
        COALESCE(cdr.reviewed_at, cdr.updated_at, cdr.created_at) DESC,
        cdr.id DESC
      LIMIT 1
    )";
  }

  private function resolveEmployeeCurrentRestDateData(int $employeeId, int $agencyId, ?string $fallbackRestDays = null): array {
    if ($employeeId <= 0 || $agencyId <= 0) {
      return [
        'summary' => trim((string)($fallbackRestDays ?? '')),
        'dates' => [],
      ];
    }

    $period = $this->latestSchedulingPeriodForEmployee($employeeId, $agencyId);
    if ($period) {
      $restDates = $this->employeeScheduleRestDatesForPeriod(
        $employeeId,
        $agencyId,
        (string)($period['from'] ?? ''),
        (string)($period['to'] ?? '')
      );

      if (!empty($restDates)) {
        return [
          'summary' => $this->formatEmployeeRestDaysFromSchedule($restDates),
          'dates' => array_values(array_unique($restDates)),
        ];
      }
    }

    $employeePeriod = $this->latestSchedulingPeriodFromEmployeeRows($employeeId, $agencyId);
    if ($employeePeriod) {
      $restDates = $this->employeeScheduleRestDatesForPeriod(
        $employeeId,
        $agencyId,
        (string)($employeePeriod['from'] ?? ''),
        (string)($employeePeriod['to'] ?? '')
      );

      if (!empty($restDates)) {
        return [
          'summary' => $this->formatEmployeeRestDaysFromSchedule($restDates),
          'dates' => array_values(array_unique($restDates)),
        ];
      }
    }

    return [
      'summary' => trim((string)($fallbackRestDays ?? '')),
      'dates' => [],
    ];
  }

  private function resolveEmployeeCurrentRestDays(int $employeeId, int $agencyId, ?string $fallbackRestDays = null): string {
    $restDayData = $this->resolveEmployeeCurrentRestDateData($employeeId, $agencyId, $fallbackRestDays);
    return (string)($restDayData['summary'] ?? '');
  }

  private function latestSchedulingPeriodForEmployee(int $employeeId, int $agencyId): ?array {
    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;

    if ($employeeId <= 0 || $agencyId <= 0) {
      return null;
    }

    $agencyPeriod = $this->latestSchedulingPeriodForAgency($agencyId);
    if ($agencyPeriod) {
      $from = trim((string)($agencyPeriod['from'] ?? ''));
      $to = trim((string)($agencyPeriod['to'] ?? ''));

      if ($from !== '' && $to !== '') {
        $st = DB::pdo()->prepare("
          SELECT 1
          FROM employee_schedules
          WHERE employee_id = ?
            AND agency_id = ?
            AND work_date BETWEEN ? AND ?
          LIMIT 1
        ");
        $st->execute([$employeeId, $agencyId, $from, $to]);

        if ($st->fetchColumn()) {
          return [
            'from' => $from,
            'to' => $to,
          ];
        }
      }
    }

    $st = DB::pdo()->prepare("
      SELECT work_date, pc_from, pc_to
      FROM employee_schedules
      WHERE employee_id = ?
        AND agency_id = ?
      ORDER BY
        COALESCE(pc_to, work_date) DESC,
        COALESCE(updated_at, created_at) DESC,
        work_date DESC,
        id DESC
      LIMIT 1
    ");
    $st->execute([$employeeId, $agencyId]);
    $row = $st->fetch();

    if (!$row) {
      return null;
    }

    $workDate = trim((string)($row['work_date'] ?? ''));
    $from = trim((string)($row['pc_from'] ?? ''));
    $to = trim((string)($row['pc_to'] ?? ''));

    if ($workDate === '') {
      return null;
    }

    if ($from === '') {
      $from = $workDate;
    }

    if ($to === '') {
      $to = $workDate;
    }

    if ($from > $to) {
      [$from, $to] = [$to, $from];
    }

    return [
      'from' => $from,
      'to' => $to,
    ];
  }

  private function employeeScheduleRestDatesForPeriod(int $employeeId, int $agencyId, string $from, string $to): array {
    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;
    $from = trim($from);
    $to = trim($to);

    if ($employeeId <= 0 || $agencyId <= 0 || $from === '' || $to === '') {
      return [];
    }

    if ($from > $to) {
      [$from, $to] = [$to, $from];
    }

    $st = DB::pdo()->prepare("
      SELECT
        work_date,
        first_duty_in,
        first_duty_out,
        second_duty_in,
        second_duty_out,
        overtime_in,
        overtime_out
      FROM employee_schedules
      WHERE employee_id = ?
        AND agency_id = ?
        AND work_date BETWEEN ? AND ?
      ORDER BY work_date ASC, id ASC
    ");
    $st->execute([$employeeId, $agencyId, $from, $to]);

    $dateHasDuty = [];
    foreach ($st->fetchAll() as $row) {
      $workDate = trim((string)($row['work_date'] ?? ''));
      if ($workDate !== '') {
        $dateHasDuty[$workDate] = ($dateHasDuty[$workDate] ?? false)
          || !$this->scheduleRowRepresentsRestDay($row);
      }
    }

    // Schedule imports normally omit a row entirely for a day off. Explicit
    // blank-duty rows are also valid rest days after an approved swap. Walk
    // the complete PC period so both representations appear in the request
    // selector.
    $start = new \DateTimeImmutable($from);
    $end = new \DateTimeImmutable($to);
    $dates = [];
    for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
      $workDate = $date->format('Y-m-d');
      if (!($dateHasDuty[$workDate] ?? false)) {
        $dates[] = $workDate;
      }
    }

    return $dates;
  }

  private function scheduleRowRepresentsRestDay(array $row): bool {
    $fields = [
      'first_duty_in',
      'first_duty_out',
      'second_duty_in',
      'second_duty_out',
      'overtime_in',
      'overtime_out',
    ];

    foreach ($fields as $field) {
      if (trim((string)($row[$field] ?? '')) !== '') {
        return false;
      }
    }

    return true;
  }

  private function formatEmployeeRestDaysFromSchedule(array $restDates): string {
    if (empty($restDates)) {
      return '';
    }

    $labels = [];
    foreach (array_slice(array_values(array_unique($restDates)), 0, 6) as $date) {
      $labels[] = $this->formatEmployeeRestDateLabel((string)$date);
    }

    $remaining = count($restDates) - count($labels);
    if ($remaining > 0) {
      $labels[] = '+' . $remaining . ' more';
    }

    return implode(', ', $labels);
  }

  private function buildEmployeeRestDateOptions(array $restDates): array {
    $options = [];

    foreach ($this->filterDayOffRequestRestDates($restDates) as $date) {
      $date = trim((string)$date);
      if ($date === '') {
        continue;
      }

      $label = $this->formatEmployeeRestDateLabel($date);
      if ($label === '') {
        continue;
      }

      $options[] = [
        'value' => $date,
        'label' => $label,
      ];
    }

    return $options;
  }

  private function filterDayOffRequestRestDates(array $restDates): array {
    $minimumDate = $this->dayOffRequestMinimumDate();
    $filtered = [];

    foreach (array_values(array_unique($restDates)) as $date) {
      $date = CutoffPeriod::normalizeDate($date) ?? '';
      if ($date === '' || $date < $minimumDate) {
        continue;
      }

      $filtered[] = $date;
    }

    sort($filtered);

    return $filtered;
  }

  private function dayOffRequestMinimumDate(): string {
    return date('Y-m-d');
  }

  private function formatEmployeeRestDateLabel(string $date): string {
    $date = trim($date);
    if ($date === '') {
      return '';
    }

    $ts = strtotime($date);
    if ($ts === false) {
      return '';
    }

    return date('M d, Y', $ts) . ' (' . date('D', $ts) . ')';
  }

  private function dayOffWeekdayLabelFromDate(string $date): string {
    $date = trim($date);
    if ($date === '') {
      return '';
    }

    $ts = strtotime($date);
    if ($ts === false) {
      return '';
    }

    return date('D', $ts);
  }

  private function resetOverlappingScheduleApprovalPeriods(int $agencyId, string $from, string $to, ?int $userId = null, ?int $buildingId = null): int {
    $this->ensureAttendanceApprovalColumns();

    $from = trim($from);
    $to = trim($to);
    if ($agencyId <= 0 || $from === '' || $to === '') {
      return 0;
    }

    if ($from > $to) {
      [$from, $to] = [$to, $from];
    }

    $reviewerId = ($userId ?? 0) > 0 ? (int)$userId : null;
    $scopeBuildingId = max(0, (int)($buildingId ?? 0));
    $st = DB::pdo()->prepare("
      UPDATE attendance_approvals
      SET
        status = 'draft',
        generated_by = COALESCE(?, generated_by),
        generated_at = CASE
          WHEN ? IS NULL THEN generated_at
          ELSE NOW()
        END,
        submitted_by = NULL,
        submitted_at = NULL,
        operation_approved_by = NULL,
        operation_approved_at = NULL,
        bu_head_approved_by = NULL,
        bu_head_approved_at = NULL,
        operation_approval_remarks = NULL,
        final_approval_remarks = NULL,
        updated_at = NOW()
      WHERE agency_id = ?
        AND building_id = ?
        AND workflow_type = 'schedule'
        AND period_start <= ?
        AND period_end >= ?
        AND (
          status <> 'draft'
          OR submitted_by IS NOT NULL
          OR submitted_at IS NOT NULL
          OR operation_approved_by IS NOT NULL
          OR operation_approved_at IS NOT NULL
          OR bu_head_approved_by IS NOT NULL
          OR bu_head_approved_at IS NOT NULL
        )
    ");
    $st->execute([$reviewerId, $reviewerId, $agencyId, $scopeBuildingId, $to, $from]);

    return (int)$st->rowCount();
  }

  private function upsertAttendanceApprovalGenerated(int $agencyId, string $from, string $to, int $userId, bool $resetWorkflow = false, ?int $buildingId = null, string $workflowType = 'attendance'): void {
    $this->ensureAttendanceApprovalColumns();
    $scopeBuildingId = max(0, (int)($buildingId ?? 0));
    $workflowType = $workflowType === 'schedule' ? 'schedule' : 'attendance';

    if ($resetWorkflow) {
      $st = DB::pdo()->prepare("
        INSERT INTO attendance_approvals
          (agency_id, building_id, workflow_type, period_start, period_end, status, generated_by, generated_at, created_at, updated_at)
        VALUES
          (?, ?, ?, ?, ?, 'draft', ?, NOW(), NOW(), NOW())
        ON DUPLICATE KEY UPDATE
          generated_by = VALUES(generated_by),
          generated_at = VALUES(generated_at),
          submitted_by = NULL,
          submitted_at = NULL,
          operation_approved_by = NULL,
          operation_approved_at = NULL,
          bu_head_approved_by = NULL,
          bu_head_approved_at = NULL,
          operation_approval_remarks = NULL,
          final_approval_remarks = NULL,
          updated_at = NOW(),
          status = 'draft'
      ");
      $st->execute([$agencyId, $scopeBuildingId, $workflowType, $from, $to, $userId]);
      return;
    }

    $st = DB::pdo()->prepare("
      INSERT INTO attendance_approvals
        (agency_id, building_id, workflow_type, period_start, period_end, status, generated_by, generated_at, created_at, updated_at)
      VALUES
        (?, ?, ?, ?, ?, 'draft', ?, NOW(), NOW(), NOW())
      ON DUPLICATE KEY UPDATE
        generated_by = COALESCE(generated_by, VALUES(generated_by)),
        generated_at = COALESCE(generated_at, VALUES(generated_at)),
        updated_at = NOW(),
        status = CASE
      WHEN status = 'bu_head_approved' THEN status
      WHEN status = 'agency_submitted' THEN status
      ELSE 'draft'
        END
    ");
    $st->execute([$agencyId, $scopeBuildingId, $workflowType, $from, $to, $userId]);
  }

  private function markAttendanceSubmitted(int $agencyId, string $from, string $to, int $userId, ?int $buildingId = null, string $workflowType = 'attendance'): void {
    $scopeBuildingId = max(0, (int)($buildingId ?? 0));
    $workflowType = $workflowType === 'schedule' ? 'schedule' : 'attendance';

    $st = DB::pdo()->prepare("
      INSERT INTO attendance_approvals
        (agency_id, building_id, workflow_type, period_start, period_end, status, submitted_by, submitted_at, created_at, updated_at)
      VALUES
        (?, ?, ?, ?, ?, 'agency_submitted', ?, NOW(), NOW(), NOW())
      ON DUPLICATE KEY UPDATE
        status = 'agency_submitted',
        submitted_by = VALUES(submitted_by),
        submitted_at = VALUES(submitted_at),
        operation_approved_by = NULL,
        operation_approved_at = NULL,
        bu_head_approved_by = NULL,
        bu_head_approved_at = NULL,
        operation_approval_remarks = NULL,
        final_approval_remarks = NULL,
        updated_at = NOW()
    ");
    $st->execute([$agencyId, $scopeBuildingId, $workflowType, $from, $to, $userId]);
  }

  private function markAttendanceOperationApproved(int $agencyId, string $from, string $to, int $userId, string $remarks, ?int $buildingId = null, string $workflowType = 'attendance'): void {
    $scopeBuildingId = max(0, (int)($buildingId ?? 0));
    $workflowType = $workflowType === 'schedule' ? 'schedule' : 'attendance';

    $st = DB::pdo()->prepare("
      INSERT INTO attendance_approvals
        (
          agency_id,
          building_id,
          workflow_type,
          period_start,
          period_end,
          status,
          operation_approved_by,
          operation_approved_at,
          operation_approval_remarks,
          created_at,
          updated_at
        )
      VALUES
        (?, ?, ?, ?, ?, 'agency_submitted', ?, NOW(), ?, NOW(), NOW())
      ON DUPLICATE KEY UPDATE
        status = 'agency_submitted',
        operation_approved_by = VALUES(operation_approved_by),
        operation_approved_at = VALUES(operation_approved_at),
        operation_approval_remarks = VALUES(operation_approval_remarks),
        bu_head_approved_by = NULL,
        bu_head_approved_at = NULL,
        final_approval_remarks = NULL,
        updated_at = NOW()
    ");
    $st->execute([$agencyId, $scopeBuildingId, $workflowType, $from, $to, $userId, $remarks]);
  }

  private function markAttendanceBuHeadApproved(int $agencyId, string $from, string $to, int $userId, string $remarks, ?int $buildingId = null, string $workflowType = 'attendance'): void {
    $scopeBuildingId = max(0, (int)($buildingId ?? 0));
    $workflowType = $workflowType === 'schedule' ? 'schedule' : 'attendance';

    $st = DB::pdo()->prepare("
      INSERT INTO attendance_approvals
      (
        agency_id,
        building_id,
        workflow_type,
        period_start,
        period_end,
        status,
        bu_head_approved_by,
        bu_head_approved_at,
        final_approval_remarks,
        created_at,
        updated_at
      )
      VALUES
      (?, ?, ?, ?, ?, 'bu_head_approved', ?, NOW(), ?, NOW(), NOW())
      ON DUPLICATE KEY UPDATE
      status = 'bu_head_approved',
      bu_head_approved_by = VALUES(bu_head_approved_by),
      bu_head_approved_at = VALUES(bu_head_approved_at),
      final_approval_remarks = VALUES(final_approval_remarks),
      operation_approved_by = COALESCE(operation_approved_by, VALUES(bu_head_approved_by)),
      operation_approved_at = COALESCE(operation_approved_at, VALUES(bu_head_approved_at)),
      updated_at = NOW()
    ");
    $st->execute([$agencyId, $scopeBuildingId, $workflowType, $from, $to, $userId, $remarks]);
  }

  private function markAttendanceRejectedToDraft(int $agencyId, string $from, string $to, int $userId, string $remarks, ?int $buildingId = null, string $workflowType = 'attendance'): void {
    $scopeBuildingId = max(0, (int)($buildingId ?? 0));
    $workflowType = $workflowType === 'schedule' ? 'schedule' : 'attendance';

    $st = DB::pdo()->prepare("
      INSERT INTO attendance_approvals
        (agency_id, building_id, workflow_type, period_start, period_end, status, reviewed_by, reviewed_at, remarks, created_at, updated_at)
      VALUES
        (?, ?, ?, ?, ?, 'draft', ?, NOW(), ?, NOW(), NOW())
      ON DUPLICATE KEY UPDATE
        status = 'draft',
        submitted_by = NULL,
        submitted_at = NULL,
        operation_approved_by = NULL,
        operation_approved_at = NULL,
        bu_head_approved_by = NULL,
        bu_head_approved_at = NULL,
        operation_approval_remarks = NULL,
        final_approval_remarks = NULL,
        reviewed_by = VALUES(reviewed_by),
        reviewed_at = VALUES(reviewed_at),
        remarks = VALUES(remarks),
        updated_at = NOW()
    ");
    $st->execute([$agencyId, $scopeBuildingId, $workflowType, $from, $to, $userId, $remarks]);
  }

  private function attendanceWorkflowStage(?array $approval, bool $useTwoStepWorkflow = false): string {
    if (!$approval) {
      return 'draft';
    }

    $status = strtolower(trim((string)($approval['status'] ?? '')));
    if (in_array($status, ['draft', 'agency_submitted', 'bu_head_approved'], true)) {
      if ($status === 'agency_submitted' && !empty($approval['operation_approved_at'])) {
        return 'bu_head_approved';
      }
      return $status;
    }

    if (!empty($approval['bu_head_approved_at'])) {
      return 'bu_head_approved';
    }

    if (!empty($approval['operation_approved_at'])) {
      return 'bu_head_approved';
    }

    if (!empty($approval['submitted_at'])) {
      return 'agency_submitted';
    }

    return 'draft';
  }

  private function attendanceWorkflowLabel(?array $approval, bool $useTwoStepWorkflow = false): string {
    return match ($this->attendanceWorkflowStage($approval, $useTwoStepWorkflow)) {
      'agency_submitted' => 'Submitted by Agency',
      'operation_approved' => 'Approved / Ready for Billing',
      'bu_head_approved' => 'Approved / Ready for Billing',
      default => 'Draft',
    };
  }

  private function scheduleWorkflowStage(?array $approval, ?array $agency = null): string {
    if (!$approval) {
      return 'draft';
    }

    $status = strtolower(trim((string)($approval['status'] ?? '')));
    if ($status === 'draft') {
      return 'draft';
    }

    if (!empty($approval['bu_head_approved_at']) || $status === 'bu_head_approved') {
      return 'bu_head_approved';
    }

    if (!empty($approval['operation_approved_at'])) {
      return 'operation_approved';
    }

    if ($status === 'agency_submitted' || !empty($approval['submitted_at'])) {
      return 'agency_submitted';
    }

    return 'draft';
  }

  private function scheduleWorkflowLabel(?array $approval, ?array $agency = null): string {
    $category = strtolower(trim((string)($agency['category'] ?? $approval['category'] ?? '')));

    return match ($this->scheduleWorkflowStage($approval, $agency)) {
      'agency_submitted' => $category === 'security'
        ? 'Submitted by Agency / Waiting for Security Head'
        : 'Submitted by Agency / Waiting for BU Operation',
      'operation_approved' => $category === 'security'
        ? 'Approved by Security Head / Waiting for BU Head'
        : 'Approved by BU Operation / Waiting for BU Head',
      'bu_head_approved' => 'Approved / Ready for Billing',
      default => 'Draft',
    };
  }

  private function attendanceRefreshMessage(int $generated, int $employees, string $stage): string {
    $message = "Timesheets refreshed: {$generated} (employees: {$employees}).";

    return match ($stage) {
      'agency_submitted' => $message . ' This attendance is already submitted and waiting for BU Operation review.',
      'operation_approved' => $message . ' This attendance is already approved and ready for billing, so it cannot be submitted again.',
      'bu_head_approved' => $message . ' This attendance is already approved and ready for billing, so it cannot be submitted again.',
      default => $message . ' Agency may now submit attendance to BU Operation for approval. Use the Overtime Request page when OT needs to be routed for review.',
    };
  }

  private function attendanceSubmitBlockedMessage(string $stage): string {
    return match ($stage) {
      'agency_submitted' => 'This attendance was already submitted and is waiting for BU Operation review.',
      'operation_approved' => 'This attendance period is already approved and ready for billing. Only draft attendance can be submitted.',
      'bu_head_approved' => 'This attendance period is already approved and ready for billing. Only draft attendance can be submitted.',
      default => 'Only draft attendance can be submitted.',
    };
  }

  private function scheduleSummaryUsesTwoStepWorkflow(array $scheduleSummary): bool {
    return false;
  }

  private function approvalUsesTwoStepWorkflow(int $agencyId, string $from, string $to, ?int $buildingId = null): bool {
    return false;
  }

  private function approvalUsesTwoStepWorkflowForRequest(int $agencyId, string $from, string $to, ?int $buildingId = null): bool {
    return false;
  }

  private function normalizeDecisionRemarks(string $remarks): string {
    $normalized = preg_replace('/\s+/u', ' ', trim($remarks));
    return is_string($normalized) ? trim($normalized) : trim($remarks);
  }

  private function hasMinimumDecisionRemarkWords(string $remarks, int $minimumWords = 5): bool {
    if ($minimumWords <= 0) {
      return true;
    }

    $matchCount = preg_match_all('/[\p{L}\p{N}]+(?:[\'â€™-][\p{L}\p{N}]+)*/u', $remarks, $matches);
    if ($matchCount === false) {
      return false;
    }

    return $matchCount >= $minimumWords;
  }

  public static function ensureAttendanceApprovalColumns(): void {
    if (self::$attendanceApprovalColumnsReady) {
      return;
    }

    $pdo = DB::pdo();
    $columns = [
      'building_id' => "ALTER TABLE attendance_approvals ADD COLUMN building_id int(11) NOT NULL DEFAULT 0 AFTER agency_id",
      'workflow_type' => "ALTER TABLE attendance_approvals ADD COLUMN workflow_type varchar(20) NOT NULL DEFAULT 'attendance' AFTER building_id",
      'operation_approved_by' => "ALTER TABLE attendance_approvals ADD COLUMN operation_approved_by int(11) DEFAULT NULL AFTER submitted_at",
      'operation_approved_at' => "ALTER TABLE attendance_approvals ADD COLUMN operation_approved_at datetime DEFAULT NULL AFTER operation_approved_by",
      'reviewed_by' => "ALTER TABLE attendance_approvals ADD COLUMN reviewed_by int(11) DEFAULT NULL AFTER bu_head_approved_at",
      'reviewed_at' => "ALTER TABLE attendance_approvals ADD COLUMN reviewed_at datetime DEFAULT NULL AFTER reviewed_by",
      'remarks' => "ALTER TABLE attendance_approvals ADD COLUMN remarks text DEFAULT NULL AFTER reviewed_at",
      'operation_approval_remarks' => "ALTER TABLE attendance_approvals ADD COLUMN operation_approval_remarks text DEFAULT NULL AFTER remarks",
      'final_approval_remarks' => "ALTER TABLE attendance_approvals ADD COLUMN final_approval_remarks text DEFAULT NULL AFTER operation_approval_remarks",
    ];

    foreach ($columns as $column => $sql) {
      $st = $pdo->prepare("SHOW COLUMNS FROM attendance_approvals LIKE ?");
      $st->execute([$column]);
      if (!$st->fetch()) {
        $pdo->exec($sql);
      }
    }

    $legacyPrefix = 'oper' . 'ator';
    $legacyColumns = [
      $legacyPrefix . '_approved_by' => 'operation_approved_by',
      $legacyPrefix . '_approved_at' => 'operation_approved_at',
    ];

    foreach ($legacyColumns as $legacyColumn => $currentColumn) {
      $st = $pdo->prepare("SHOW COLUMNS FROM attendance_approvals LIKE ?");
      $st->execute([$legacyColumn]);
      if (!$st->fetch()) {
        continue;
      }

      $pdo->exec("
        UPDATE attendance_approvals
        SET {$currentColumn} = COALESCE({$currentColumn}, {$legacyColumn})
        WHERE {$currentColumn} IS NULL
          AND {$legacyColumn} IS NOT NULL
      ");
    }

    $pdo->exec("
      UPDATE attendance_approvals aa
      JOIN agencies a ON a.id = aa.agency_id
      LEFT JOIN attendance_approvals scoped
        ON scoped.agency_id = aa.agency_id
       AND scoped.building_id = a.building_id
       AND scoped.workflow_type = aa.workflow_type
       AND scoped.period_start = aa.period_start
       AND scoped.period_end = aa.period_end
       AND scoped.id <> aa.id
      SET aa.building_id = a.building_id
      WHERE aa.building_id = 0
        AND a.building_id > 0
        AND scoped.id IS NULL
    ");

    $indexExists = static function (string $indexName) use ($pdo): bool {
      $st = $pdo->prepare("SHOW INDEX FROM attendance_approvals WHERE Key_name = ?");
      $st->execute([$indexName]);
      return (bool)$st->fetch();
    };

    if ($indexExists('uniq_attendance_approvals_scope')) {
      $pdo->exec("ALTER TABLE attendance_approvals DROP INDEX uniq_attendance_approvals_scope");
    }

    if (!$indexExists('uniq_attendance_approvals_workflow_scope')) {
      $pdo->exec("
        ALTER TABLE attendance_approvals
        ADD UNIQUE KEY uniq_attendance_approvals_workflow_scope (agency_id, building_id, workflow_type, period_start, period_end)
      ");
    }

    if ($indexExists('uniq_attendance_approvals_period')) {
      $pdo->exec("ALTER TABLE attendance_approvals DROP INDEX uniq_attendance_approvals_period");
    }

    $pdo->exec("
      CREATE TABLE IF NOT EXISTS app_migrations (
        migration_key varchar(190) NOT NULL PRIMARY KEY,
        applied_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $workflowMigrationKey = 'separate_schedule_attendance_approvals_v2';
    $workflowMigration = $pdo->prepare("SELECT 1 FROM app_migrations WHERE migration_key = ? LIMIT 1");
    $workflowMigration->execute([$workflowMigrationKey]);

    if (!$workflowMigration->fetchColumn()) {
      $pdo->exec("
        INSERT INTO attendance_approvals (
          agency_id, building_id, workflow_type, period_start, period_end, status,
          generated_by, generated_at, submitted_by, submitted_at,
          operation_approved_by, operation_approved_at,
          bu_head_approved_by, bu_head_approved_at,
          reviewed_by, reviewed_at, remarks,
          operation_approval_remarks, final_approval_remarks,
          created_at, updated_at
        )
        SELECT
          legacy.agency_id, legacy.building_id, 'schedule', legacy.period_start, legacy.period_end, legacy.status,
          legacy.generated_by, legacy.generated_at, legacy.submitted_by, legacy.submitted_at,
          legacy.operation_approved_by, legacy.operation_approved_at,
          legacy.bu_head_approved_by, legacy.bu_head_approved_at,
          legacy.reviewed_by, legacy.reviewed_at, legacy.remarks,
          legacy.operation_approval_remarks, legacy.final_approval_remarks,
          legacy.created_at, legacy.updated_at
        FROM attendance_approvals legacy
        WHERE legacy.workflow_type = 'attendance'
          AND EXISTS (
            SELECT 1
            FROM employee_schedules es
            WHERE es.agency_id = legacy.agency_id
              AND (legacy.building_id = 0 OR es.building_id = legacy.building_id)
              AND COALESCE(es.pc_from, es.work_date) = legacy.period_start
              AND COALESCE(es.pc_to, es.work_date) = legacy.period_end
          )
        ON DUPLICATE KEY UPDATE workflow_type = VALUES(workflow_type)
      ");

      $pdo->exec("
        DELETE legacy
        FROM attendance_approvals legacy
        WHERE legacy.workflow_type = 'attendance'
          AND EXISTS (
            SELECT 1
            FROM employee_schedules es
            WHERE es.agency_id = legacy.agency_id
              AND (legacy.building_id = 0 OR es.building_id = legacy.building_id)
              AND es.work_date BETWEEN legacy.period_start AND legacy.period_end
          )
          AND NOT EXISTS (
            SELECT 1
            FROM timesheets t
            JOIN employees e ON e.id = t.employee_id
            WHERE e.agency_id = legacy.agency_id
              AND (legacy.building_id = 0 OR COALESCE(t.building_id, 0) = legacy.building_id)
              AND t.work_date BETWEEN legacy.period_start AND legacy.period_end
          )
      ");

      $recordWorkflowMigration = $pdo->prepare("INSERT INTO app_migrations (migration_key, applied_at) VALUES (?, NOW())");
      $recordWorkflowMigration->execute([$workflowMigrationKey]);
    }

    $indexColumns = [
      'idx_attendance_approvals_building' => 'building_id',
      'idx_attendance_approvals_operation_approved_by' => 'operation_approved_by',
    ];

    foreach ($indexColumns as $indexName => $columnName) {
      if (!$indexExists($indexName)) {
        $pdo->exec("ALTER TABLE attendance_approvals ADD KEY {$indexName} ({$columnName})");
      }
    }

    self::$attendanceApprovalColumnsReady = true;
  }

  private function attendanceWorkflowRedirectPath(int $agencyId, string $from, string $to, ?int $buildingId = null): string {
    $returnTo = strtolower(trim((string)($_POST['return_to'] ?? 'attendance')));
    if ($returnTo === 'timekeeping') {
      return '/timekeeping';
    }

    $basePath = '/attendance';
    $buildingId = $buildingId ?? (int)($_POST['building_id'] ?? 0);

    $path = $basePath
      . '?from=' . urlencode($from)
      . '&to=' . urlencode($to)
      . '&agency_id=' . urlencode((string)$agencyId);

    if ($buildingId > 0) {
      $path .= '&building_id=' . urlencode((string)$buildingId);
    }

    return $path;
  }

  private function attendanceWorkflowNotificationPath(string $basePath, int $agencyId, string $from, string $to, ?int $buildingId = null): string {
    $basePath = '/' . trim($basePath, '/');
    if (!in_array($basePath, ['/attendance', '/timekeeping'], true)) {
      $basePath = '/attendance';
    }

    $path = $basePath . '?agency_id=' . urlencode((string)$agencyId);

    if (($buildingId ?? 0) > 0) {
      $path .= '&building_id=' . urlencode((string)((int)$buildingId));
    }

    $path .= '&from=' . urlencode($from) . '&to=' . urlencode($to);

    return $path;
  }

  private function readSchedulingImportRows(string $tmpName, string $ext): array {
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

  private function isSchedulingImportRowEmpty(array $row): bool {
    foreach ($row as $cell) {
      if (trim((string)$cell) !== '') {
        return false;
      }
    }
    return true;
  }

  private function resetScheduleImportCaches(): void {
    $this->scheduleImportEmployeeRowsCache = [];
    $this->scheduleImportEmployeeResultCache = [];
    $this->scheduleImportContextCache = [];
    $this->scheduleImportBuildingCache = [];
    $this->scheduleImportExistingScheduleCache = [];
  }

  private function findBuildingForScheduleImport(string $buildingCell): ?array {
    $buildingCell = trim($buildingCell);
    if ($buildingCell === '') {
      return null;
    }

    $cacheKey = strtolower($buildingCell);
    if (!array_key_exists($cacheKey, $this->scheduleImportBuildingCache)) {
      $this->scheduleImportBuildingCache[$cacheKey] = Building::findByNameOrCode($buildingCell);
    }

    return $this->scheduleImportBuildingCache[$cacheKey];
  }

  private function findExistingScheduleForImport(int $employeeId, string $workDate): ?array {
    $cacheKey = $employeeId . '|' . $workDate;
    if (!array_key_exists($cacheKey, $this->scheduleImportExistingScheduleCache)) {
      $this->scheduleImportExistingScheduleCache[$cacheKey] = EmployeeSchedule::findByEmployeeDate($employeeId, $workDate);
    }

    return $this->scheduleImportExistingScheduleCache[$cacheKey];
  }

  private function rememberExistingScheduleForImport(int $employeeId, string $workDate, array $schedule): void {
    $this->scheduleImportExistingScheduleCache[$employeeId . '|' . $workDate] = $schedule;
  }

  private function findEmployeeForScheduleImport(string $employeeCell, ?int $agencyId = null): ?array {
    $employeeCell = trim(preg_replace('/\s+/', ' ', $employeeCell));
    if ($employeeCell === '') {
      return null;
    }

    $agencyKey = $agencyId !== null && $agencyId > 0 ? (string)$agencyId : 'all';
    $resultKey = $agencyKey . '|' . strtolower($employeeCell);
    if (array_key_exists($resultKey, $this->scheduleImportEmployeeResultCache)) {
      return $this->scheduleImportEmployeeResultCache[$resultKey];
    }

    if (array_key_exists($agencyKey, $this->scheduleImportEmployeeRowsCache)) {
      $rows = $this->scheduleImportEmployeeRowsCache[$agencyKey];
    } else {
      $sql = "
        SELECT
          e.id,
          e.employee_no,
          e.first_name,
          e.last_name,
          e.agency_id,
          CONCAT(TRIM(COALESCE(e.first_name, '')), ' ', TRIM(COALESCE(e.last_name, ''))) AS employee_name
        FROM employees e
        WHERE (e.status IS NULL OR e.status = '' OR e.status = 'active')
      ";
      $params = [];

      if ($agencyId !== null && $agencyId > 0) {
        $sql .= " AND e.agency_id = ? ";
        $params[] = $agencyId;
      }

      $sql .= " ORDER BY e.id ASC ";

      $st = DB::pdo()->prepare($sql);
      $st->execute($params);
      $rows = $st->fetchAll();
      $this->scheduleImportEmployeeRowsCache[$agencyKey] = $rows;
    }

    if (!$rows) {
      $this->scheduleImportEmployeeResultCache[$resultKey] = null;
      return null;
    }

    $exactMatches = [];
    $normalizedMatches = [];
    $containsMatches = [];

    $normalizedInput = $this->normalizeScheduleImportEmployeeKey($employeeCell);
    $normalizedInputEmployeeNo = $this->normalizeScheduleImportEmployeeNumber($employeeCell);

    foreach ($rows as $row) {
      $variants = $this->scheduleImportEmployeeVariants($row);
      $rowId = (int)($row['id'] ?? 0);
      if ($rowId <= 0) {
        continue;
      }

      foreach ($variants as $variant) {
        if ($variant === '') {
          continue;
        }

        if (strcasecmp($variant, $employeeCell) === 0) {
          $exactMatches[$rowId] = $row;
          continue;
        }

        if (
          $normalizedInputEmployeeNo !== ''
          && $this->normalizeScheduleImportEmployeeNumber((string)($row['employee_no'] ?? '')) === $normalizedInputEmployeeNo
        ) {
          $exactMatches[$rowId] = $row;
          continue;
        }

        if ($normalizedInput !== '' && $this->normalizeScheduleImportEmployeeKey($variant) === $normalizedInput) {
          $normalizedMatches[$rowId] = $row;
          continue;
        }

        $normalizedVariant = $this->normalizeScheduleImportEmployeeKey($variant);
        if (
          $normalizedInput !== ''
          && $normalizedVariant !== ''
          && (str_contains($normalizedInput, $normalizedVariant) || str_contains($normalizedVariant, $normalizedInput))
        ) {
          $containsMatches[$rowId] = $row;
        }
      }
    }

    if (count($exactMatches) === 1) {
      $this->scheduleImportEmployeeResultCache[$resultKey] = array_values($exactMatches)[0];
      return $this->scheduleImportEmployeeResultCache[$resultKey];
    }

    if (count($normalizedMatches) === 1) {
      $this->scheduleImportEmployeeResultCache[$resultKey] = array_values($normalizedMatches)[0];
      return $this->scheduleImportEmployeeResultCache[$resultKey];
    }

    if (count($containsMatches) === 1) {
      $this->scheduleImportEmployeeResultCache[$resultKey] = array_values($containsMatches)[0];
      return $this->scheduleImportEmployeeResultCache[$resultKey];
    }

    $this->scheduleImportEmployeeResultCache[$resultKey] = null;
    return null;
  }

  private function scheduleImportEmployeeVariants(array $row): array {
    $employeeNo = trim((string)($row['employee_no'] ?? ''));
    $firstName = trim((string)($row['first_name'] ?? ''));
    $lastName = trim((string)($row['last_name'] ?? ''));
    $variants = [
      $employeeNo,
      trim($firstName . ' ' . $lastName),
      trim($lastName . ', ' . $firstName),
      trim($lastName . ' ' . $firstName),
    ];

    return array_values(array_unique(array_filter(
      array_map(static fn(string $value): string => trim(preg_replace('/\s+/', ' ', $value)), $variants),
      static fn(string $value): bool => $value !== ''
    )));
  }

  private function normalizeScheduleImportEmployeeKey(string $value): string {
    $value = strtolower(trim($value));
    if ($value === '') {
      return '';
    }

    $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
    $value = preg_replace('/\s+/', ' ', (string)$value);

    return trim((string)$value);
  }

  private function normalizeScheduleImportEmployeeNumber(string $value): string {
    $value = strtoupper(trim($value));
    if ($value === '') {
      return '';
    }

    return preg_replace('/[^A-Z0-9]+/', '', $value) ?? '';
  }

  /**
   * Normalize any date-like input (Excel serial, text, DateTime object) into Y-m-d.
   */
  private function normalizeImportDateValue($value): ?string {
      if ($value === null || $value === '') {
          return null;
      }

      // If it's already a string in Y-m-d format, validate it strictly.
      if (is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
          $year = (int)$m[1];
          $month = (int)$m[2];
          $day = (int)$m[3];
          return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
      }

      // Handle PhpSpreadsheet RichText or other objects that may be returned
      if (is_object($value) && method_exists($value, '__toString')) {
          $value = (string)$value;
      }

      // Handle Excel serial number (float/int)
      if (is_numeric($value)) {
          $numeric = (float)$value;
          // Excel dates are typically > 25569 (1970-01-01) and < 100000 (year 2173)
          if ($numeric > 25569 && $numeric < 100000) {
              // Unix timestamp = (Excel serial - 25569) * 86400
              $timestamp = (int)round(($numeric - 25569) * 86400);
              return gmdate('Y-m-d', $timestamp);
          }
          // Might be a unix timestamp already (e.g., from CSV export)
          if ($numeric > 1000000000 && $numeric < 2000000000) {
              return date('Y-m-d', (int)$numeric);
          }
      }

      // Clean string input
      $value = trim((string)$value);
      if ($value === '') {
          return null;
      }

      // Remove time part if present (e.g., "2026-04-01 00:00:00")
      if (strpos($value, ' ') !== false) {
          $parts = explode(' ', $value);
          $value = $parts[0];
      }

      // Try common separators: slash, dash, dot
      $separator = null;
      if (strpos($value, '/') !== false) {
          $separator = '/';
      } elseif (strpos($value, '-') !== false) {
          $separator = '-';
      } elseif (strpos($value, '.') !== false) {
          $separator = '.';
      }

      if ($separator !== null) {
          $parts = explode($separator, $value);
          if (count($parts) === 3) {
              $p1 = (int)$parts[0];
              $p2 = (int)$parts[1];
              $p3 = (int)$parts[2];
              $hasRecognizedYear = ($p1 >= 1900 && $p1 <= 2100) || ($p3 >= 1900 && $p3 <= 2100);

              // Case 1: yyyy-mm-dd (p1 has 4 digits)
              if ($p1 >= 1900 && $p1 <= 2100) {
                  if (checkdate($p2, $p3, $p1)) {
                      return sprintf('%04d-%02d-%02d', $p1, $p2, $p3);
                  }
              }
              // Case 2: dd-mm-yyyy or mm-dd-yyyy
              if ($p3 >= 1900 && $p3 <= 2100) {
                  // Try mm-dd-yyyy (month first)
                  if (checkdate($p1, $p2, $p3)) {
                      return sprintf('%04d-%02d-%02d', $p3, $p1, $p2);
                  }
                  // Try dd-mm-yyyy (day first)
                  if (checkdate($p2, $p1, $p3)) {
                      return sprintf('%04d-%02d-%02d', $p3, $p2, $p1);
                  }
              }

              if ($hasRecognizedYear) {
                  return null;
              }
          }
      }

      // Try strtotime as fallback
      $ts = strtotime(str_replace('/', '-', $value));
      if ($ts !== false && $ts > 0) {
          return date('Y-m-d', $ts);
      }

      // Try parsing with DateTime to catch more formats
      try {
          $dt = new \DateTime($value);
          return $dt->format('Y-m-d');
      } catch (\Throwable $e) {
          // fall through
      }

      return null;
  }

  private function normalizeImportTimeValue($value): ?string {
    if ($value === null) {
      return null;
    }

    if (is_numeric($value)) {
      $numeric = (float)$value;
      if ($numeric >= 0 && $numeric < 1) {
        $seconds = (int)round($numeric * 86400);
        $hours = (int)floor($seconds / 3600);
        $minutes = (int)floor(($seconds % 3600) / 60);
        return sprintf('%02d:%02d', $hours, $minutes);
      }
      $value = (string)$value;
    }

    $value = trim((string)$value);
    if ($value === '') {
      return null;
    }

    // Remove extra seconds if present (e.g., "19:00:00")
    if (preg_match('/^(\d{1,2}:\d{2}):\d{2}$/', $value, $m)) {
      $value = $m[1];
    }

    if (preg_match('/^\d{1,2}:\d{2}$/', $value)) {
      [$h, $m] = array_map('intval', explode(':', $value));
      if ($h >= 0 && $h <= 23 && $m >= 0 && $m <= 59) {
        return sprintf('%02d:%02d', $h, $m);
      }
    }

    $ts = strtotime($value);
    if ($ts === false) {
      return null;
    }

    return date('H:i', $ts);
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
