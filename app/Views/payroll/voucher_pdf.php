<?php
use App\Core\Response;

$run = $run ?? [];
$items = $items ?? [];
$summary = $summary ?? [];
$workflowTimeline = $workflowTimeline ?? [];
$nextActionLabel = (string)($nextActionLabel ?? '');

if (!function_exists('voucher_money')) {
  function voucher_money($value): string {
    return number_format((float)$value, 2);
  }
}

if (!function_exists('voucher_date_columns')) {
  function voucher_date_columns(string $from, string $to): array {
    $fromTs = strtotime($from);
    $toTs = strtotime($to);
    if ($fromTs === false || $toTs === false) {
      return [];
    }

    if ($fromTs > $toTs) {
      [$fromTs, $toTs] = [$toTs, $fromTs];
    }

    $days = [];
    $cursor = $fromTs;
    while ($cursor <= $toTs && count($days) < 31) {
      $days[] = [
        'date' => date('Y-m-d', $cursor),
        'day' => date('j', $cursor),
      ];

      $cursor = strtotime('+1 day', $cursor);
      if ($cursor === false) {
        break;
      }
    }

    return $days;
  }
}

if (!function_exists('voucher_dtr_hours')) {
  function voucher_dtr_hours(int $minutes): string {
    if ($minutes <= 0) {
      return '';
    }

    $hours = $minutes / 60;
    return abs($hours - round($hours)) < 0.01
      ? (string)((int)round($hours))
      : rtrim(rtrim(number_format($hours, 2, '.', ''), '0'), '.');
  }
}

if (!function_exists('voucher_calculation_data')) {
  function voucher_calculation_data(array $item): array {
    $value = $item['calculation_data'] ?? null;
    if (is_array($value)) {
      return $value;
    }
    if (!is_string($value) || trim($value) === '') {
      return [];
    }

    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : [];
  }
}

if (!function_exists('voucher_formula_hours')) {
  function voucher_formula_hours(int $minutes): string {
    return rtrim(rtrim(number_format(max(0, $minutes) / 60.0, 2, '.', ''), '0'), '.');
  }
}

$status = (string)($run['status'] ?? 'draft');
$workflowLabel = (string)($run['workflow_label'] ?? ucfirst(str_replace('_', ' ', (string)($run['workflow_stage'] ?? 'draft'))));
$runId = (int)($run['id'] ?? 0);
$employeeCount = (int)($summary['employees'] ?? count($items));
$generatedAt = date('Y-m-d H:i');
$attendanceDateColumns = voucher_date_columns((string)($run['cutoff_start'] ?? ''), (string)($run['cutoff_end'] ?? ''));
$attendanceEmployees = [];
foreach ($items as $item) {
  $employeeKey = (string)((int)($item['employee_id'] ?? 0));
  if ($employeeKey === '0') {
    $employeeKey = strtolower((string)($item['employee_no'] ?? '') . '|' . (string)($item['last_name'] ?? '') . '|' . (string)($item['first_name'] ?? ''));
  }

  if (!isset($attendanceEmployees[$employeeKey])) {
    $attendanceEmployees[$employeeKey] = [
      'employee_no' => (string)($item['employee_no'] ?? ''),
      'employee_name' => trim((string)($item['last_name'] ?? '') . ', ' . (string)($item['first_name'] ?? '')),
      'days' => [],
      'total_minutes' => 0,
    ];
  }

  $attendanceRows = is_array($item['attendance_time_rows'] ?? null) ? $item['attendance_time_rows'] : [];
  foreach ($attendanceRows as $attendanceRow) {
    $dateKey = (string)($attendanceRow['date'] ?? '');
    if ($dateKey === '') {
      continue;
    }

    $minutesWorked = (int)($attendanceRow['minutes_worked'] ?? 0);
    $attendanceEmployees[$employeeKey]['days'][$dateKey] = [
      'in' => (string)($attendanceRow['in'] ?? ''),
      'out' => (string)($attendanceRow['out'] ?? ''),
      'total' => (string)($attendanceRow['total'] ?? voucher_dtr_hours($minutesWorked)),
    ];
    $attendanceEmployees[$employeeKey]['total_minutes'] += $minutesWorked;
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e('Payroll Voucher #' . (string)$runId . ' PDF') ?></title>
  <style>
    @page{
      size: A4 landscape;
      margin: 12mm;
    }

    *{ box-sizing:border-box; }

    body{
      margin:0;
      font-family: Arial, Helvetica, sans-serif;
      color:#0f172a;
      background:#f8fafc;
    }

    .page{
      max-width:100%;
      margin:0 auto;
      padding:20px;
    }

    .toolbar{
      display:flex;
      justify-content:space-between;
      align-items:center;
      gap:12px;
      margin-bottom:18px;
      padding:12px 16px;
      border:1px solid #cbd5e1;
      border-radius:12px;
      background:#ffffff;
    }

    .toolbar-actions{
      display:flex;
      gap:10px;
      flex-wrap:wrap;
    }

    .btn{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      min-height:38px;
      padding:0 14px;
      border-radius:8px;
      border:1px solid #cbd5e1;
      background:#ffffff;
      color:#0f172a;
      text-decoration:none;
      font-size:14px;
      font-weight:700;
      cursor:pointer;
    }

    .btn.primary{
      border-color:#1d4ed8;
      background:#1d4ed8;
      color:#ffffff;
    }

    .sheet{
      background:#ffffff;
      border:1px solid #cbd5e1;
      border-radius:14px;
      padding:18px;
    }

    .hero{
      display:flex;
      justify-content:space-between;
      gap:18px;
      align-items:flex-start;
      margin-bottom:18px;
    }

    .hero h1{
      margin:0 0 8px;
      font-size:28px;
      line-height:1.1;
    }

    .meta{
      display:grid;
      gap:4px;
      font-size:13px;
      color:#334155;
    }

    .meta strong{
      color:#0f172a;
    }

    .side-card{
      min-width:260px;
      padding:14px 16px;
      border:1px solid #dbeafe;
      border-radius:12px;
      background:#f8fbff;
    }

    .side-card .label{
      font-size:12px;
      text-transform:uppercase;
      letter-spacing:.08em;
      color:#64748b;
      font-weight:700;
    }

    .side-card .value{
      margin-top:4px;
      font-size:24px;
      font-weight:800;
    }

    .section{
      margin-top:18px;
    }

    .section h2{
      margin:0 0 10px;
      font-size:18px;
    }

    table{
      width:100%;
      border-collapse:collapse;
    }

    th, td{
      border:1px solid #cbd5e1;
      padding:7px 8px;
      text-align:left;
      vertical-align:top;
      font-size:11px;
    }

    th{
      background:#eff6ff;
      font-size:11px;
      text-transform:uppercase;
      letter-spacing:.04em;
    }

    td.num, th.num{
      text-align:right;
      white-space:nowrap;
      font-variant-numeric:tabular-nums;
    }

    .voucher-position{
      display:block;
      margin-top:3px;
      color:#475569;
      font-size:9px;
      font-weight:700;
    }

    .voucher-computation-cell{
      padding:7px 10px;
      background:#f8fafc;
      color:#334155;
      font-size:9px;
      line-height:1.45;
    }

    .voucher-computation-grid{
      display:grid;
      grid-template-columns:repeat(2, minmax(0, 1fr));
      gap:3px 16px;
    }

    .voucher-computation-title{
      grid-column:1 / -1;
      color:#0f172a;
      font-weight:800;
      margin-bottom:2px;
    }

    .voucher-attendance-wrap{
      overflow-x:auto;
    }

    .voucher-attendance{
      min-width:1120px;
      table-layout:fixed;
      border:2px solid #111111;
      background:#ffffff;
    }

    .voucher-attendance th,
    .voucher-attendance td{
      border:2px solid #111111;
      padding:4px 4px;
      color:#111111;
      background:#ffffff;
      text-align:center;
      vertical-align:middle;
      font-size:10px;
      line-height:1.12;
      letter-spacing:0;
    }

    .voucher-attendance th{
      font-weight:900;
      text-transform:uppercase;
    }

    .voucher-attendance .yellow{
      background:#fff35a;
    }

    .voucher-attendance-name{
      width:170px;
      text-align:left !important;
      font-weight:900;
      text-transform:uppercase;
    }

    .voucher-attendance-label{
      width:42px;
      font-weight:900;
      text-transform:uppercase;
    }

    .voucher-attendance-day{
      width:58px;
    }

    .voucher-attendance-total{
      width:68px;
      font-weight:900;
    }

    .note{
      margin-top:10px;
      font-size:12px;
      color:#475569;
    }

    .footer-note{
      margin-top:18px;
      font-size:11px;
      color:#64748b;
      text-align:center;
    }

    @media print{
      html,
      body{
        width:100%;
        max-width:100%;
        min-height:0;
        overflow:visible;
        background:#ffffff;
        -webkit-print-color-adjust:exact;
        print-color-adjust:exact;
      }

      .no-print{
        display:none !important;
      }

      .page{
        width:auto;
        max-width:none;
        margin:0;
        padding:0;
        overflow:visible;
      }

      .sheet{
        width:100%;
        max-width:100%;
        border:none;
        border-radius:0;
        padding:0;
        overflow:visible;
      }

      .hero{
        margin-bottom:6mm;
        gap:8mm;
        padding-left:7mm;
        padding-right:7mm;
      }

      .hero h1{
        margin-bottom:2mm;
        font-size:20px;
      }

      .meta{
        gap:1mm;
        font-size:10px;
      }

      .side-card{
        min-width:48mm;
        padding:3mm 4mm;
        border-radius:2mm;
      }

      .side-card .value{
        font-size:16px;
      }

      .section{
        margin-top:5mm;
        padding-left:7mm;
        padding-right:7mm;
      }

      .section h2{
        margin-bottom:2.5mm;
        font-size:14px;
      }

      table{
        width:100%;
        max-width:100%;
        table-layout:fixed;
      }

      thead{
        display:table-header-group;
      }

      tfoot{
        display:table-footer-group;
      }

      tr,
      td,
      th{
        break-inside:avoid;
        page-break-inside:avoid;
      }

      th,
      td{
        padding:1.2mm .9mm;
        font-size:7px;
        line-height:1.12;
        overflow-wrap:anywhere;
      }

      th{
        font-size:6.7px;
        letter-spacing:0;
      }

      .payroll-items-table th:nth-child(1){ width:7%; }
      .payroll-items-table th:nth-child(2){ width:12%; }
      .payroll-items-table th:nth-child(3),
      .payroll-items-table th:nth-child(4),
      .payroll-items-table th:nth-child(5),
      .payroll-items-table th:nth-child(6){ width:5%; }
      .payroll-items-table th:nth-child(7),
      .payroll-items-table th:nth-child(8),
      .payroll-items-table th:nth-child(9),
      .payroll-items-table th:nth-child(10),
      .payroll-items-table th:nth-child(11),
      .payroll-items-table th:nth-child(12),
      .payroll-items-table th:nth-child(13){ width:8.7%; }

      .attendance-section,
      .summary-section{
        break-before:page;
        page-break-before:always;
        margin-top:0;
      }

      .voucher-attendance-wrap{
        width:100%;
        max-width:100%;
        overflow:visible;
      }

      .voucher-attendance{
        width:100%;
        min-width:0;
        table-layout:fixed;
      }

      .voucher-attendance th,
      .voucher-attendance td{
        height:6mm;
        padding:.7mm .3mm;
        font-size:5.8px;
        line-height:1.05;
        overflow-wrap:normal;
      }

      .voucher-attendance-name{
        width:26mm;
      }

      .voucher-attendance-label{
        width:7mm;
      }

      .voucher-attendance-day{
        width:auto;
      }

      .voucher-attendance-total{
        width:11mm;
      }

      .summary-table th,
      .summary-table td{
        padding:1.25mm 1.8mm;
        font-size:8px;
      }

      .note{
        margin-top:2.5mm;
        font-size:8px;
      }

      .footer-note{
        margin-top:4mm;
        padding-left:7mm;
        padding-right:7mm;
        font-size:7px;
      }
    }
  </style>
</head>
<body>
  <div class="page">
    <div class="toolbar no-print">
      <div>
        <div style="font-weight:700; margin-bottom:2px;">Payroll Voucher PDF Export</div>
        <div style="font-size:12px; color:#475569;">This opens the browser print dialog. Choose "Save as PDF".</div>
      </div>
      <div class="toolbar-actions">
        <a class="btn" href="<?= e(Response::url('/payroll/show')) ?>?id=<?= e((string)$runId) ?>">Back to Voucher</a>
        <button class="btn primary" type="button" onclick="window.print()">Print / Save PDF</button>
      </div>
    </div>

    <div class="sheet">
      <div class="hero">
        <div>
          <div style="font-size:12px; text-transform:uppercase; letter-spacing:.12em; color:#64748b; font-weight:700;">Payroll Document</div>
          <h1>Payroll Voucher #<?= e((string)$runId) ?></h1>
          <div class="meta">
            <div>Agency: <strong><?= e((string)($run['agency_name'] ?? '-')) ?></strong></div>
            <div>Building: <strong><?= e((string)($run['building_name'] ?? '-')) ?></strong></div>
            <div>Cutoff: <strong><?= e((string)($run['cutoff_start'] ?? '-')) ?> to <?= e((string)($run['cutoff_end'] ?? '-')) ?></strong></div>
            <div>Next Action: <strong><?= e($nextActionLabel !== '' ? $nextActionLabel : '-') ?></strong></div>
          </div>
        </div>

        <div class="side-card">
          <div class="label">Generated</div>
          <div class="value"><?= e($generatedAt) ?></div>
          <div style="height:10px;"></div>
          <div class="label">Employees</div>
          <div style="font-size:18px; font-weight:800; margin-top:4px;"><?= e((string)$employeeCount) ?></div>
        </div>
      </div>

      <div class="section">
        <h2>Payroll Items</h2>
        <table class="payroll-items-table">
          <thead>
            <tr>
              <th>Emp No</th>
              <th>Name</th>
              <th class="num">Days</th>
              <th class="num">Hours</th>
              <th class="num">OT</th>
              <th class="num">ND</th>
              <th class="num">Subtotal</th>
              <th class="num">Agency Fee</th>
              <th class="num">VAT</th>
              <th class="num">Withholding</th>
              <th class="num">Total Amount</th>
              <th class="num">Adj</th>
              <th class="num">Gross</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($items)): ?>
              <tr>
                <td colspan="13">No payroll items found for this voucher.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($items as $item): ?>
                <?php
                  $calculationData = voucher_calculation_data($item);
                  $positionCalculations = is_array($calculationData['positions'] ?? null)
                    ? $calculationData['positions']
                    : [];
                  $finalComponents = is_array($calculationData['final_components'] ?? null)
                    ? $calculationData['final_components']
                    : [];
                  $singlePositionCalculation = count($positionCalculations) === 1
                    ? $positionCalculations[0]
                    : null;
                  $displayPosition = trim((string)($item['position_name'] ?? ''));
                  if ($displayPosition === '') {
                    $displayPosition = trim((string)($item['position'] ?? ''));
                  }
                ?>
                <tr>
                  <td><?= e((string)($item['employee_no'] ?? '')) ?></td>
                  <td>
                    <?= e(trim((string)($item['last_name'] ?? '') . ', ' . (string)($item['first_name'] ?? ''))) ?>
                    <?php if ($displayPosition !== ''): ?>
                      <span class="voucher-position"><?= e($displayPosition) ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="num"><?= e((string)($item['days_present'] ?? 0)) ?></td>
                  <td class="num"><?= e(voucher_money($item['hours_worked'] ?? 0)) ?></td>
                  <td class="num"><?= e((string)($item['ot_minutes'] ?? 0)) ?></td>
                  <td class="num"><?= e((string)($item['nd_minutes'] ?? 0)) ?></td>
                  <td class="num"><?= e(voucher_money($item['subtotal_pay'] ?? 0)) ?></td>
                  <td class="num"><?= e(voucher_money($item['admin_fee'] ?? 0)) ?></td>
                  <td class="num"><?= e(voucher_money($item['vat_amount'] ?? 0)) ?></td>
                  <td class="num"><?= e(voucher_money($item['withholding_tax'] ?? 0)) ?></td>
                  <td class="num"><?= e(voucher_money($item['total_amount'] ?? 0)) ?></td>
                  <td class="num"><?= e(voucher_money($item['adjustments'] ?? 0)) ?></td>
                  <td class="num"><?= e(voucher_money($item['gross_pay'] ?? 0)) ?></td>
                </tr>
                <?php if ($positionCalculations !== []): ?>
                  <tr>
                    <td colspan="13" class="voucher-computation-cell">
                      <div class="voucher-computation-grid">
                        <div class="voucher-computation-title">Position and employee computation</div>
                        <?php foreach ($positionCalculations as $positionCalculation): ?>
                          <?php
                            $positionLabel = trim((string)($positionCalculation['position_name'] ?? 'Position rate'));
                            $monthlySalary = (float)($positionCalculation['monthly_salary'] ?? 0);
                            $annualWorkingDays = (int)($positionCalculation['annual_working_days'] ?? 0);
                            $dailyRate = (float)($positionCalculation['daily_rate'] ?? 0);
                            $hourlyRate = (float)($positionCalculation['hourly_rate'] ?? 0);
                            $regularHoursPerDay = (float)($positionCalculation['regular_hours_per_day'] ?? 0);
                          ?>
                          <div><strong><?= e($positionLabel) ?></strong>: Daily <?= e(voucher_money($monthlySalary)) ?> &times; 12 &divide; <?= e((string)$annualWorkingDays) ?> = <?= e(voucher_money($dailyRate)) ?></div>
                          <div>Hourly <?= e(voucher_money($dailyRate)) ?> &divide; <?= e(rtrim(rtrim(number_format($regularHoursPerDay, 2, '.', ''), '0'), '.')) ?> = <?= e(number_format($hourlyRate, 4)) ?></div>
                        <?php endforeach; ?>

                        <?php
                          $componentLabels = [
                            'regular' => 'Regular',
                            'regular_ot' => 'Regular OT',
                            'holiday' => 'Regular Holiday',
                            'holiday_ot' => 'Holiday OT',
                            'special_holiday' => 'Special Holiday',
                            'special_holiday_ot' => 'Special Holiday OT',
                            'sunday' => 'Sunday / Rest Day',
                            'sunday_ot' => 'Sunday OT',
                            'night_diff' => 'Night Differential',
                          ];
                        ?>
                        <?php foreach ($componentLabels as $componentKey => $componentLabel): ?>
                          <?php
                            $component = is_array($finalComponents[$componentKey] ?? null) ? $finalComponents[$componentKey] : [];
                            $minutes = (int)($component['minutes'] ?? 0);
                            $pay = (float)($component['pay'] ?? 0);
                            if ($minutes <= 0 && abs($pay) < 0.005) {
                              continue;
                            }
                            $basisComponent = is_array($singlePositionCalculation['components'][$componentKey] ?? null)
                              ? $singlePositionCalculation['components'][$componentKey]
                              : [];
                            $multiplier = (float)($basisComponent['multiplier'] ?? 0);
                          ?>
                          <div>
                            <?= e($componentLabel) ?>:
                            <?php if ($componentKey === 'regular' && !empty($singlePositionCalculation['uses_monthly_salary_basis'])): ?>
                              monthly basis less <?= e((string)($singlePositionCalculation['absent_days'] ?? 0)) ?> absence day(s)
                            <?php elseif ($componentKey === 'regular' && !empty($singlePositionCalculation['uses_semimonthly_day_factor'])): ?>
                              <?= e(rtrim(rtrim(number_format((float)($singlePositionCalculation['semimonthly_day_factor'] ?? 0), 2, '.', ''), '0'), '.')) ?> days &times; <?= e(voucher_money($singlePositionCalculation['daily_rate'] ?? 0)) ?> &times; <?= e(number_format($multiplier, 4)) ?>
                            <?php elseif ($singlePositionCalculation !== null && $componentKey !== 'night_diff'): ?>
                              <?= e(voucher_formula_hours($minutes)) ?> hrs &times; <?= e(number_format((float)($singlePositionCalculation['hourly_rate'] ?? 0), 4)) ?> &times; <?= e(number_format($multiplier, 4)) ?>
                            <?php else: ?>
                              <?= e(voucher_formula_hours($minutes)) ?> hrs
                            <?php endif; ?>
                            = <strong><?= e(voucher_money($pay)) ?></strong>
                          </div>
                        <?php endforeach; ?>
                        <div><strong>Gross:</strong> Subtotal <?= e(voucher_money($item['subtotal_pay'] ?? 0)) ?> + Fee <?= e(voucher_money($item['admin_fee'] ?? 0)) ?> + VAT <?= e(voucher_money($item['vat_amount'] ?? 0)) ?> - Withholding <?= e(voucher_money($item['withholding_tax'] ?? 0)) ?> + Adjustments <?= e(voucher_money($item['adjustments'] ?? 0)) ?> = <?= e(voucher_money($item['gross_pay'] ?? 0)) ?></div>
                      </div>
                    </td>
                  </tr>
                <?php endif; ?>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="section attendance-section">
        <h2>Attendance Time Record</h2>
        <?php if ($attendanceDateColumns !== [] && $attendanceEmployees !== []): ?>
          <div class="voucher-attendance-wrap">
            <table class="voucher-attendance">
              <thead>
                <tr>
                  <th class="yellow" colspan="2">Covered Payroll Period</th>
                  <th class="yellow" colspan="<?= e((string)count($attendanceDateColumns)) ?>">
                    <?= e((string)($run['cutoff_start'] ?? '-')) ?> to <?= e((string)($run['cutoff_end'] ?? '-')) ?>
                  </th>
                  <th class="yellow">Total<br>Hours</th>
                </tr>
                <tr>
                  <th class="voucher-attendance-name">Name of Personnel</th>
                  <th class="voucher-attendance-label"></th>
                  <?php foreach ($attendanceDateColumns as $index => $day): ?>
                    <th class="voucher-attendance-day yellow"><?= e((string)($index + 1)) ?></th>
                  <?php endforeach; ?>
                  <th class="voucher-attendance-total" rowspan="2">Hours</th>
                </tr>
                <tr>
                  <th class="voucher-attendance-name">(Last Name, Given Name)</th>
                  <th class="voucher-attendance-label"></th>
                  <?php foreach ($attendanceDateColumns as $day): ?>
                    <th class="voucher-attendance-day"><?= e((string)($day['day'] ?? '')) ?></th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($attendanceEmployees as $employee): ?>
                  <?php $employeeDays = is_array($employee['days'] ?? null) ? $employee['days'] : []; ?>
                  <?php foreach (['in' => 'IN', 'out' => 'OUT', 'total' => 'TOTAL'] as $rowKey => $rowLabel): ?>
                    <tr>
                      <?php if ($rowKey === 'in'): ?>
                        <td class="voucher-attendance-name" rowspan="3">
                          <?= e((string)($employee['employee_name'] ?? '')) ?>
                        </td>
                      <?php endif; ?>
                      <td class="voucher-attendance-label"><?= e($rowLabel) ?></td>
                      <?php foreach ($attendanceDateColumns as $day): ?>
                        <?php $dateKey = (string)($day['date'] ?? ''); ?>
                        <td><?= e((string)($employeeDays[$dateKey][$rowKey] ?? '')) ?></td>
                      <?php endforeach; ?>
                      <?php if ($rowKey === 'in'): ?>
                        <td class="voucher-attendance-total" rowspan="3">
                          <?= e(voucher_dtr_hours((int)($employee['total_minutes'] ?? 0))) ?>
                        </td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="note">No attendance times found for this voucher.</div>
        <?php endif; ?>
      </div>

      <div class="section summary-section">
        <h2>Payroll Breakdown Summary</h2>
        <table class="summary-table">
          <thead>
            <tr>
              <th>Component</th>
              <th class="num">Amount</th>
              <th>Notes</th>
            </tr>
          </thead>
          <tbody>
            <tr><td>Regular Pay</td><td class="num"><?= e(voucher_money($summary['regular_pay'] ?? 0)) ?></td><td>Regular hours computation</td></tr>
            <tr><td>OT Pay</td><td class="num"><?= e(voucher_money($summary['regular_ot_pay'] ?? 0)) ?></td><td>Overtime pay component</td></tr>
            <tr><td>Holiday</td><td class="num"><?= e(voucher_money($summary['regular_holiday_pay'] ?? 0)) ?></td><td>Regular holiday base</td></tr>
            <tr><td>OT Holiday</td><td class="num"><?= e(voucher_money($summary['regular_holiday_ot_pay'] ?? 0)) ?></td><td>Holiday overtime</td></tr>
            <tr><td>Special Holiday</td><td class="num"><?= e(voucher_money($summary['special_holiday_pay'] ?? 0)) ?></td><td>Special holiday base</td></tr>
            <tr><td>OT Special Holiday</td><td class="num"><?= e(voucher_money($summary['special_holiday_ot_pay'] ?? 0)) ?></td><td>Special holiday overtime</td></tr>
            <tr><td>Sunday</td><td class="num"><?= e(voucher_money($summary['sunday_pay'] ?? 0)) ?></td><td>Rest day / Sunday base</td></tr>
            <tr><td>OT Sunday</td><td class="num"><?= e(voucher_money($summary['sunday_ot_pay'] ?? 0)) ?></td><td>Rest day / Sunday overtime</td></tr>
            <tr><td>Night Differential</td><td class="num"><?= e(voucher_money($summary['night_diff_pay'] ?? 0)) ?></td><td>Night differential component</td></tr>
            <tr><td>Subtotal</td><td class="num"><?= e(voucher_money($summary['subtotal_pay'] ?? 0)) ?></td><td>Before fee and tax</td></tr>
            <tr><td>Agency Fee</td><td class="num"><?= e(voucher_money($summary['admin_fee'] ?? 0)) ?></td><td>Based on agency rate</td></tr>
            <tr><td>VAT</td><td class="num"><?= e(voucher_money($summary['vat_amount'] ?? 0)) ?></td><td>Applied to agency fee</td></tr>
            <tr><td>Withholding Tax</td><td class="num"><?= e(voucher_money($summary['withholding_tax'] ?? 0)) ?></td><td>Applied to agency fee</td></tr>
            <tr><td>Total Amount</td><td class="num"><?= e(voucher_money($summary['total_amount'] ?? 0)) ?></td><td>Subtotal + fee + VAT - withholding</td></tr>
            <tr><td>Adjustments</td><td class="num"><?= e(voucher_money($summary['adjustments'] ?? 0)) ?></td><td>Late, undertime, and manual adjustments</td></tr>
          </tbody>
          <tfoot>
            <tr>
              <th>Grand Total</th>
              <th class="num"><?= e(voucher_money($summary['gross'] ?? 0)) ?></th>
              <th></th>
            </tr>
          </tfoot>
        </table>
        <div class="note">
          Quick stats: Late <?= e((string)($summary['late_min'] ?? 0)) ?> min, Undertime <?= e((string)($summary['ut_min'] ?? 0)) ?> min, OT <?= e((string)($summary['ot_min'] ?? 0)) ?> min, ND <?= e((string)($summary['nd_min'] ?? 0)) ?> min.
        </div>
      </div>

      <div class="footer-note">
        System-generated payroll voucher export. Use the browser print dialog to save this document as PDF.
      </div>
    </div>
  </div>

  <script>
    window.addEventListener('load', function () {
      setTimeout(function () {
        window.print();
      }, 250);
    });
  </script>
</body>
</html>
