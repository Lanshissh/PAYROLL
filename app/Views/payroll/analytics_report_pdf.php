<?php
use App\Core\Response;

/**
 * View expects: $report (array), $reportFilters (array).
 * Resolve through get_defined_vars() so static analyzers do not flag undefined view variables.
 */
$__viewVars = get_defined_vars();
$report = is_array($__viewVars['report'] ?? null) ? $__viewVars['report'] : [];
$reportFilters = is_array($__viewVars['reportFilters'] ?? null) ? $__viewVars['reportFilters'] : [];
unset($__viewVars);

$columns = is_array($report['columns'] ?? null) ? $report['columns'] : [];

$rows = is_array($report['rows'] ?? null) ? $report['rows'] : [];
$summary = is_array($report['summary'] ?? null) ? $report['summary'] : [];
$employeeAttendanceSheet = is_array($report['employee_attendance_sheet'] ?? null) ? $report['employee_attendance_sheet'] : [];
$attendanceDtrSummary = is_array($report['attendance_dtr_summary'] ?? null) ? $report['attendance_dtr_summary'] : [];
$showEmployeeAttendanceSheet = $employeeAttendanceSheet !== []
  && (string)($report['key'] ?? '') === 'attendance_employee'
  && !empty($reportFilters['employee_id']);
$showAttendanceDtrSummary = $attendanceDtrSummary !== []
  && (string)($report['key'] ?? '') === 'attendance_employee'
  && empty($reportFilters['employee_id']);
$sheetFromTs = strtotime((string)($reportFilters['from'] ?? ''));
$sheetToTs = strtotime((string)($reportFilters['to'] ?? ''));
$sheetDateRange = ($sheetFromTs !== false ? date('m/d/Y', $sheetFromTs) : (string)($reportFilters['from'] ?? ''))
  . ' to '
  . ($sheetToTs !== false ? date('m/d/Y', $sheetToTs) : (string)($reportFilters['to'] ?? ''));
$generatedAt = date('M d, Y h:i A', strtotime((string)($report['generated_at'] ?? 'now')));
$queryString = trim((string)($_SERVER['QUERY_STRING'] ?? ''));
$backUrl = Response::url('/payroll/analytics') . ($queryString !== '' ? '?' . $queryString : '');
$autoPrint = (int)($_GET['auto_print'] ?? 0) === 1;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e((string)($report['title'] ?? 'Analytics Report')) ?> PDF View</title>
  <style>
    @page{
      size: A4 <?= $showEmployeeAttendanceSheet ? 'portrait' : 'landscape' ?>;
      margin: <?= $showEmployeeAttendanceSheet ? '8mm' : ($showAttendanceDtrSummary ? '7mm' : '10mm') ?>;
    }

    *{ box-sizing:border-box; }

    body{
      margin:0;
      font-family: Arial, Helvetica, sans-serif;
      background:#f8fafc;
      color:#0f172a;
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

    .toolbar-copy{
      display:grid;
      gap:4px;
      color:#475569;
      font-size:13px;
    }

    .toolbar-copy strong{
      color:#0f172a;
      font-size:15px;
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
      border:1px solid #cbd5e1;
      border-radius:16px;
      background:#ffffff;
      padding:18px;
    }

    .hero{
      display:flex;
      justify-content:space-between;
      align-items:flex-start;
      gap:18px;
      flex-wrap:wrap;
      margin-bottom:18px;
    }

    .hero h1{
      margin:0 0 10px;
      font-size:28px;
      line-height:1.1;
    }

    .hero p{
      margin:0;
      max-width:880px;
      color:#475569;
      line-height:1.7;
    }

    .badge{
      display:inline-flex;
      align-items:center;
      min-height:28px;
      padding:0 10px;
      border-radius:999px;
      border:1px solid #bfdbfe;
      background:#eff6ff;
      color:#1d4ed8;
      font-size:12px;
      font-weight:700;
      text-transform:uppercase;
      letter-spacing:.04em;
      margin-bottom:10px;
    }

    .hero-side{
      display:grid;
      gap:10px;
      min-width:260px;
    }

    .hero-pill{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      min-height:42px;
      padding:0 14px;
      border-radius:999px;
      border:1px solid #bfdbfe;
      background:#eff6ff;
      color:#1d4ed8;
      font-size:14px;
      font-weight:700;
      white-space:nowrap;
    }

    .summary-grid{
      display:grid;
      grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));
      gap:12px;
      margin-bottom:14px;
    }

    .summary-card{
      padding:14px 16px;
      border:1px solid #dbeafe;
      border-radius:14px;
      background:#f8fbff;
    }

    .summary-card .label{
      color:#64748b;
      font-size:12px;
      font-weight:700;
      text-transform:uppercase;
      letter-spacing:.05em;
    }

    .summary-card .value{
      margin-top:6px;
      color:#0f172a;
      font-size:22px;
      font-weight:800;
      line-height:1.15;
    }

    .scope-row{
      display:flex;
      flex-wrap:wrap;
      gap:10px;
      margin-bottom:14px;
    }

    .scope-pill{
      display:inline-flex;
      align-items:center;
      gap:6px;
      padding:10px 14px;
      border-radius:999px;
      border:1px solid #cbd5e1;
      background:#ffffff;
      color:#334155;
      font-size:13px;
    }

    .scope-pill strong{
      color:#0f172a;
    }

    .note{
      margin:0 0 14px;
      color:#475569;
      line-height:1.7;
    }

    .table-wrap{
      overflow:hidden;
      border:1px solid #dbeafe;
      border-radius:16px;
    }

    table{
      width:100%;
      border-collapse:collapse;
    }

    th, td{
      padding:12px 14px;
      border-bottom:1px solid #dbeafe;
      text-align:left;
      vertical-align:top;
      font-size:13px;
    }

    th{
      background:#f8fbff;
      color:#475f7f;
      font-size:12px;
      font-weight:800;
      text-transform:uppercase;
      letter-spacing:.05em;
    }

    tbody tr:nth-child(even) td{
      background:#fbfdff;
    }

    tbody tr:last-child td{
      border-bottom:0;
    }

    .empty{
      padding:28px 16px;
      border:1px dashed #cbd5e1;
      border-radius:14px;
      background:#f8fafc;
      text-align:center;
      color:#64748b;
      line-height:1.7;
    }

    .attendance-report-sheet{
      width:100%;
      max-width:760px;
      margin:0 auto;
      background:#ffffff;
      color:#111111;
      font-family:Arial, Helvetica, sans-serif;
    }

    .attendance-report-title{
      margin:0;
      text-align:center;
      color:#000000;
      font-size:32px;
      line-height:1;
      font-weight:900;
      letter-spacing:0;
      text-transform:uppercase;
    }

    .attendance-report-meta{
      margin:6px 0 18px;
      display:grid;
      gap:2px;
      text-align:center;
      color:#000000;
      font-size:16px;
      line-height:1.15;
      font-weight:800;
      text-transform:uppercase;
    }

    .attendance-report-table{
      width:100%;
      border-collapse:collapse;
      table-layout:fixed;
      border:2px solid #111111;
      background:#ffffff;
    }

    .attendance-report-table th,
    .attendance-report-table td{
      height:48px;
      padding:8px 6px;
      border:2px solid #111111;
      color:#111111;
      background:#ffffff;
      text-align:center;
      vertical-align:middle;
      font-size:14px;
      line-height:1.15;
    }

    .attendance-report-table th{
      font-weight:900;
      text-transform:uppercase;
    }

    .attendance-report-table .date-col{
      width:64px;
      font-weight:900;
    }

    .attendance-report-table tfoot td{
      font-weight:900;
    }

    .attendance-report-table tfoot td:not(:first-child){
      font-weight:500;
    }

    .attendance-report-table tfoot .attendance-grand-total{
      height:auto;
      padding:10px;
      background:#f4f7fb;
      font-weight:900;
      text-align:right;
    }

    .attendance-grand-total span{
      margin-left:6px;
      color:#475569;
      font-size:11px;
      font-weight:700;
    }

    .attendance-dtr-summary{
      width:100%;
      background:#ffffff;
      color:#111111;
      font-family:Arial, Helvetica, sans-serif;
    }

    .attendance-dtr-head{
      display:grid;
      grid-template-columns:1.3fr 1.2fr;
      gap:8px;
      align-items:end;
      margin-bottom:4px;
      color:#111111;
    }

    .attendance-dtr-brand{
      font-size:22px;
      font-weight:900;
      letter-spacing:.02em;
      text-transform:uppercase;
    }

    .attendance-dtr-post{
      text-align:center;
      font-size:13px;
      font-weight:800;
      text-transform:uppercase;
    }

    .attendance-dtr-title{
      text-align:center;
      font-size:14px;
      font-weight:900;
      text-transform:uppercase;
    }

    .attendance-dtr-table{
      width:100%;
      border-collapse:collapse;
      table-layout:fixed;
      border:2px solid #111111;
      background:#ffffff;
    }

    .attendance-dtr-table th,
    .attendance-dtr-table td{
      border:2px solid #111111;
      padding:3px 3px;
      color:#111111;
      background:#ffffff;
      text-align:center;
      vertical-align:middle;
      font-size:9px;
      line-height:1.1;
    }

    .attendance-dtr-table th{
      font-weight:900;
      text-transform:uppercase;
    }

    .attendance-dtr-table .yellow{
      background:#fff35a;
    }

    .attendance-dtr-name{
      width:180px;
      text-align:left !important;
      font-size:10px !important;
      font-weight:900;
      text-transform:uppercase;
    }

    .attendance-dtr-label{
      width:34px;
      font-size:8px !important;
      font-weight:800;
      text-transform:uppercase;
    }

    .attendance-dtr-day{
      width:38px;
    }

    .attendance-dtr-total{
      width:58px;
      font-weight:900;
    }

    @media print{
      html,
      body{
        width:100%;
        min-height:0;
        background:#ffffff;
        -webkit-print-color-adjust:exact;
        print-color-adjust:exact;
      }

      .page{
        width:auto;
        max-width:none;
        margin:0;
        padding:0;
      }

      .toolbar{
        display:none;
      }

      .sheet{
        border:0;
        border-radius:0;
        padding:0;
      }

      thead{
        display:table-header-group;
      }

      tfoot{
        display:table-footer-group;
      }

      tr,
      th,
      td{
        break-inside:avoid;
        page-break-inside:avoid;
      }

      <?php if ($showEmployeeAttendanceSheet): ?>
        .hero,
        .summary-grid,
        .scope-row,
        .note{
          display:none;
        }

        .attendance-report-sheet{
          width:100%;
          max-width:194mm;
          padding-top:10mm;
        }

        .attendance-report-title{
          font-size:24px;
          line-height:1;
        }

        .attendance-report-meta{
          margin:4px 0 8px;
          gap:1px;
          font-size:11px;
          line-height:1.1;
        }

        .attendance-report-table th,
        .attendance-report-table td{
          height:9.5mm;
          padding:1.4mm 1mm;
          border-width:1.5px;
          font-size:10.5px;
          line-height:1.05;
        }

        .attendance-report-table .date-col{
          width:14mm;
        }

        .attendance-report-table tfoot .attendance-grand-total{
          height:auto;
          padding:2.5mm;
          font-size:10.5px;
        }

        .attendance-grand-total span{
          font-size:9px;
        }
      <?php endif; ?>

      <?php if ($showAttendanceDtrSummary): ?>
        .hero,
        .summary-grid,
        .scope-row,
        .note{
          display:none;
        }
      <?php endif; ?>
    }
  </style>
</head>
<body>
  <div class="page">
    <div class="toolbar">
      <div class="toolbar-copy">
        <strong>PDF / Print View</strong>
        <span>Choose <strong>Save as PDF</strong> in the browser print destination, then click Save.</span>
      </div>
      <div class="toolbar-actions">
        <a class="btn" href="<?= e($backUrl) ?>">Back to Analytics</a>
        <button class="btn primary" type="button" onclick="window.print()">Open Save PDF Dialog</button>
      </div>
    </div>

    <div class="sheet">
      <div class="hero">
        <div>
          <div class="badge"><?= e((string)($report['category'] ?? 'Reports')) ?> Report</div>
          <h1><?= e((string)($report['title'] ?? 'Analytics Report')) ?></h1>
          <p><?= e((string)($report['description'] ?? '')) ?></p>
        </div>
        <div class="hero-side">
          <div class="hero-pill"><?= e((string)($report['supports'] ?? 'Standard scope')) ?></div>
          <div class="hero-pill">Generated <?= e($generatedAt) ?></div>
        </div>
      </div>

      <?php if ($summary !== []): ?>
        <div class="summary-grid">
          <?php foreach ($summary as $metric): ?>
            <div class="summary-card">
              <div class="label"><?= e((string)($metric['label'] ?? 'Metric')) ?></div>
              <div class="value"><?= e((string)($metric['value'] ?? '0')) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="scope-row">
        <?php if ((string)($report['key'] ?? '') === 'payroll_voucher'): ?>
          <span class="scope-pill"><strong>Cutoff</strong> <?= e((string)($reportFilters['from'] ?? '')) ?></span>
        <?php else: ?>
          <span class="scope-pill"><strong>Date</strong> <?= e((string)($reportFilters['from'] ?? '') . ' to ' . (string)($reportFilters['to'] ?? '')) ?></span>
        <?php endif; ?>
        <span class="scope-pill"><strong>Agency</strong> <?= e((string)($reportFilters['agency_name'] ?? 'All visible agencies')) ?></span>
        <span class="scope-pill"><strong>Building</strong> <?= e((string)($reportFilters['building_name'] ?? 'All visible buildings')) ?></span>
        <span class="scope-pill"><strong>Employee</strong> <?= e((string)($reportFilters['employee_name'] ?? 'All visible employees')) ?></span>
      </div>

      <?php if (!empty($report['preview_note'])): ?>
        <p class="note"><?= e((string)$report['preview_note']) ?></p>
      <?php endif; ?>

      <?php if ($showAttendanceDtrSummary): ?>
        <?php
          $dtrDays = is_array($attendanceDtrSummary['days'] ?? null) ? $attendanceDtrSummary['days'] : [];
          $dtrEmployees = is_array($attendanceDtrSummary['employees'] ?? null) ? $attendanceDtrSummary['employees'] : [];
        ?>
        <?php if ($dtrDays !== [] && $dtrEmployees !== []): ?>
          <div class="attendance-dtr-summary">
            <div class="attendance-dtr-head">
              <div>
                <div class="attendance-dtr-brand"><?= e(strtoupper((string)($reportFilters['agency_name'] ?? 'Agency'))) ?></div>
                <div>Daily Time Record Summary</div>
              </div>
              <div class="attendance-dtr-post">Post / Detachment: <?= e((string)($attendanceDtrSummary['post_label'] ?? '')) ?></div>
            </div>
            <div class="attendance-dtr-title">Daily Time Record Summary</div>

            <table class="attendance-dtr-table">
              <thead>
                <tr>
                  <th class="yellow" colspan="2">Covered for the period month of:</th>
                  <th class="yellow" colspan="<?= e((string)count($dtrDays)) ?>"><?= e((string)($attendanceDtrSummary['period_label'] ?? '')) ?></th>
                  <th class="yellow">Duty Hours<br>Shift:<br><?= e((string)($attendanceDtrSummary['shift_label'] ?? '')) ?></th>
                </tr>
                <tr>
                  <th class="attendance-dtr-name">Name of Personnel</th>
                  <th class="attendance-dtr-label"></th>
                  <?php foreach ($dtrDays as $index => $day): ?>
                    <th class="attendance-dtr-day yellow"><?= e((string)($index + 1)) ?></th>
                  <?php endforeach; ?>
                  <th class="attendance-dtr-total" rowspan="2">Total<br>Hours</th>
                </tr>
                <tr>
                  <th class="attendance-dtr-name">(Last Name, Given Name, M.I.)</th>
                  <th class="attendance-dtr-label"></th>
                  <?php foreach ($dtrDays as $day): ?>
                    <th class="attendance-dtr-day"><?= e((string)($day['day'] ?? '')) ?></th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($dtrEmployees as $employee): ?>
                  <?php $employeeDays = is_array($employee['days'] ?? null) ? $employee['days'] : []; ?>
                  <?php foreach (['in' => 'IN', 'out' => 'OUT', 'total' => 'TOTAL', 'sgd' => 'SGD'] as $rowKey => $rowLabel): ?>
                    <tr>
                      <?php if ($rowKey === 'in'): ?>
                        <td class="attendance-dtr-name" rowspan="4"><?= e((string)($employee['employee_name'] ?? '')) ?></td>
                      <?php endif; ?>
                      <td class="attendance-dtr-label"><?= e($rowLabel) ?></td>
                      <?php foreach ($dtrDays as $day): ?>
                        <?php $dateKey = (string)($day['date'] ?? ''); ?>
                        <td><?= e($rowKey === 'sgd' ? '' : (string)($employeeDays[$dateKey][$rowKey] ?? '')) ?></td>
                      <?php endforeach; ?>
                      <?php if ($rowKey === 'in'): ?>
                        <td class="attendance-dtr-total" rowspan="4"><?= e((string)($employee['total_hours'] ?? '')) ?></td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="empty"><?= e((string)($report['empty_message'] ?? 'No rows matched the selected filters.')) ?></div>
        <?php endif; ?>
      <?php elseif ($showEmployeeAttendanceSheet): ?>
        <?php
          $sheetRows = is_array($employeeAttendanceSheet['rows'] ?? null) ? $employeeAttendanceSheet['rows'] : [];
          $sheetTotals = is_array($employeeAttendanceSheet['totals'] ?? null) ? $employeeAttendanceSheet['totals'] : [];
        ?>
        <?php if ($sheetRows !== []): ?>
          <div class="attendance-report-sheet">
            <h1 class="attendance-report-title">Attendance Report</h1>
            <div class="attendance-report-meta">
              <div>Date Range: <?= e($sheetDateRange) ?></div>
              <div>Employee: <?= e(strtoupper((string)($reportFilters['employee_name'] ?? 'Selected employee'))) ?></div>
              <div>Agency: <?= e((string)($reportFilters['agency_name'] ?? 'Selected agency')) ?></div>
              <div>Building: <?= e((string)($reportFilters['building_name'] ?? 'Selected building')) ?></div>
            </div>

            <table class="attendance-report-table">
              <thead>
                <tr>
                  <th class="date-col">Date</th>
                  <th colspan="2">1st Duty</th>
                  <th colspan="2">2nd Duty</th>
                  <th colspan="2">3rd Duty</th>
                </tr>
                <tr>
                  <th></th>
                  <th>In</th>
                  <th>Out</th>
                  <th>In</th>
                  <th>Out</th>
                  <th>In</th>
                  <th>Out</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($sheetRows as $sheetRow): ?>
                  <tr>
                    <td class="date-col"><?= e((string)($sheetRow['date_day'] ?? '-')) ?></td>
                    <td><?= e((string)($sheetRow['first_in'] ?? '-')) ?></td>
                    <td><?= e((string)($sheetRow['first_out'] ?? '-')) ?></td>
                    <td><?= e((string)($sheetRow['second_in'] ?? '-')) ?></td>
                    <td><?= e((string)($sheetRow['second_out'] ?? '-')) ?></td>
                    <td><?= e((string)($sheetRow['third_in'] ?? '-')) ?></td>
                    <td><?= e((string)($sheetRow['third_out'] ?? '-')) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <td>Total</td>
                  <td colspan="2"><?= e((string)($sheetTotals['first_duty'] ?? '')) ?></td>
                  <td colspan="2"><?= e((string)($sheetTotals['second_duty'] ?? '')) ?></td>
                  <td colspan="2"><?= e((string)($sheetTotals['third_duty'] ?? '')) ?></td>
                </tr>
                <tr>
                  <td colspan="7" class="attendance-grand-total">
                    Grand Total: <?= e((string)($sheetTotals['grand_total'] ?? '0 MIN')) ?>
                    <span>(<?= e((string)($sheetTotals['grand_total_decimal'] ?? '0.00 DECIMAL HRS')) ?>)</span>
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>
        <?php else: ?>
          <div class="empty"><?= e((string)($report['empty_message'] ?? 'No rows matched the selected filters.')) ?></div>
        <?php endif; ?>
      <?php elseif ($rows !== [] && $columns !== []): ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <?php foreach ($columns as $column): ?>
                  <th><?= e((string)($column['label'] ?? 'Column')) ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <tr>
                  <?php foreach ($columns as $column): ?>
                    <?php $columnKey = (string)($column['key'] ?? ''); ?>
                    <td><?= e((string)($row[$columnKey] ?? '-')) ?></td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty"><?= e((string)($report['empty_message'] ?? 'No rows matched the selected filters.')) ?></div>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($autoPrint): ?>
    <script>
      window.addEventListener('load', function(){
        setTimeout(function(){ window.print(); }, 350);
      });
    </script>
  <?php endif; ?>
</body>
</html>
