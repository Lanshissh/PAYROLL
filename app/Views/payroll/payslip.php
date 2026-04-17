<?php
use App\Core\Response;
use App\Core\Config;

$run  = $run ?? [];
$item = $item ?? [];

if (!function_exists('peso')) {
  function peso($n): string {
    return '₱' . number_format((float)$n, 2);
  }
}

$employeeName = trim(($item['last_name'] ?? '') . ', ' . ($item['first_name'] ?? ''));
$cutoff = trim(($run['cutoff_start'] ?? '') . ' → ' . ($run['cutoff_end'] ?? ''));

$earnings = [
  ['label' => 'Regular Pay',            'value' => (float)($item['regular_pay'] ?? 0)],
  ['label' => 'OT Pay',                 'value' => (float)($item['regular_ot_pay'] ?? 0)],
  ['label' => 'Holiday',                'value' => (float)($item['regular_holiday_pay'] ?? 0)],
  ['label' => 'OT Holiday',             'value' => (float)($item['regular_holiday_ot_pay'] ?? 0)],
  ['label' => 'Special Holiday',        'value' => (float)($item['special_holiday_pay'] ?? 0)],
  ['label' => 'OT Special Holiday',     'value' => (float)($item['special_holiday_ot_pay'] ?? 0)],
  ['label' => 'Sunday',                 'value' => (float)($item['sunday_pay'] ?? 0)],
  ['label' => 'OT Sunday',              'value' => (float)($item['sunday_ot_pay'] ?? 0)],
  ['label' => 'Night Differential',     'value' => (float)($item['night_diff_pay'] ?? 0)],
];

$subtotal = (float)($item['subtotal_pay'] ?? 0);
$adminFee = (float)($item['admin_fee'] ?? 0);
$vatAmount = (float)($item['vat_amount'] ?? 0);
$withholdingTax = (float)($item['withholding_tax'] ?? 0);
$totalAmount = (float)($item['total_amount'] ?? 0);
$adjustments = (float)($item['adjustments'] ?? 0);
$gross = (float)($item['gross_pay'] ?? 0);

$dailyRate = (float)($item['daily_rate'] ?? 0);
$hourlyRate = (float)($item['hourly_rate'] ?? 0);
$daysPresent = (int)($item['days_present'] ?? 0);
$hoursWorked = (float)($item['hours_worked'] ?? 0);
$lateMinutes = (int)($item['late_minutes'] ?? 0);
$utMinutes = (int)($item['ut_minutes'] ?? 0);
$otMinutes = (int)($item['ot_minutes'] ?? 0);
$ndMinutes = (int)($item['nd_minutes'] ?? 0);

$appName = (string)Config::get('app.name', 'Payroll');
$runId = (int)($run['id'] ?? 0);
$agencyName = (string)($item['agency_name'] ?? ($run['agency_name'] ?? '-'));
$buildingName = (string)($item['building_name'] ?? ($run['building_name'] ?? '-'));
$position = (string)($item['position'] ?? '-');
$employeeNo = (string)($item['employee_no'] ?? '-');
$shiftStart = trim((string)($item['shift_start'] ?? ''));
$shiftEnd = trim((string)($item['shift_end'] ?? ''));
$shiftLabel = ($shiftStart !== '' && $shiftEnd !== '')
  ? ($shiftStart . ' → ' . $shiftEnd)
  : 'Based on posted schedule';
?>

<div class="payslip-wrap">
  <div class="payslip-actions no-print">
    <a class="btn" href="<?= e(Response::url('/payroll/show')) ?>?id=<?= e((string)$runId) ?>">Back to Payroll Voucher</a>
    <button class="btn primary" type="button" onclick="window.print()">Print Payslip</button>
  </div>

  <div class="payslip-paper">
    <div class="payslip-hero" style="display:flex; justify-content:space-between; gap:18px; flex-wrap:wrap; margin-bottom:18px; padding:18px; border:1px solid #dbeafe; background:linear-gradient(135deg,#eff6ff 0%,#f8fafc 100%); border-radius:16px;">
      <div>
        <div style="font-size:12px; letter-spacing:.12em; text-transform:uppercase; color:#64748b; font-weight:700;">Payroll Document</div>
        <div style="font-size:30px; font-weight:800; line-height:1.1; margin-top:4px;"><?= e($appName) ?></div>
        <div style="font-size:16px; color:#334155; margin-top:6px;">Generated Payslip</div>
        <div class="small" style="margin-top:8px; opacity:.85;">System-generated from approved payroll voucher records.</div>
      </div>

      <div style="min-width:260px;">
        <div class="card" style="padding:14px; border-radius:14px;">
          <div class="small" style="opacity:.8;">Payroll Run</div>
          <div style="font-size:24px; font-weight:800; margin-top:2px;">#<?= e((string)$runId) ?></div>

          <div style="height:10px;"></div>

          <div class="small" style="opacity:.8;">Cutoff</div>
          <div style="font-weight:700; margin-top:2px;"><?= e($cutoff) ?></div>

          <div style="height:10px;"></div>

          <div class="small" style="opacity:.8;">Generated</div>
          <div style="font-weight:700; margin-top:2px;"><?= e(date('Y-m-d H:i')) ?></div>
        </div>
      </div>
    </div>

    <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:14px; margin-bottom:16px;">
      <div class="card">
        <h3 style="margin-bottom:10px;">Manpower Information</h3>
        <div class="small" style="display:grid; gap:8px;">
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Employee No</span><b><?= e($employeeNo) ?></b></div>
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Name</span><b><?= e($employeeName) ?></b></div>
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Position</span><b><?= e($position) ?></b></div>
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Agency</span><b><?= e($agencyName) ?></b></div>
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Building</span><b><?= e($buildingName) ?></b></div>
        </div>
      </div>

      <div class="card">
        <h3 style="margin-bottom:10px;">Rate & Shift Details</h3>
        <div class="small" style="display:grid; gap:8px;">
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Daily Rate</span><b><?= e(peso($dailyRate)) ?></b></div>
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Hourly Rate</span><b><?= e(peso($hourlyRate)) ?></b></div>
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Shift</span><b><?= e($shiftLabel) ?></b></div>
        </div>
      </div>

      <div class="card">
        <h3 style="margin-bottom:10px;">Attendance Summary</h3>
        <div class="small" style="display:grid; gap:8px;">
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Days Present</span><b><?= e((string)$daysPresent) ?></b></div>
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Hours Worked</span><b><?= e(number_format($hoursWorked, 2)) ?></b></div>
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Late Minutes</span><b><?= e((string)$lateMinutes) ?></b></div>
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Undertime Minutes</span><b><?= e((string)$utMinutes) ?></b></div>
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Overtime Minutes</span><b><?= e((string)$otMinutes) ?></b></div>
          <div style="display:flex; justify-content:space-between; gap:10px;"><span>Night Diff Minutes</span><b><?= e((string)$ndMinutes) ?></b></div>
        </div>
      </div>
    </div>

    <div class="grid" style="grid-template-columns:minmax(0,2fr) minmax(280px,1fr); gap:16px;">
      <div class="card">
        <h3 style="margin-bottom:12px;">Payroll Breakdown</h3>

        <div class="table-wrap">
          <table class="payslip-table">
            <colgroup>
              <col>
              <col style="width:160px;">
            </colgroup>
            <thead>
              <tr>
                <th>Description</th>
                <th style="text-align:right; white-space:nowrap;">Amount</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($earnings as $row): ?>
                <tr>
                  <td><?= e($row['label']) ?></td>
                  <td style="text-align:right; white-space:nowrap;"><?= e(peso($row['value'])) ?></td>
                </tr>
              <?php endforeach; ?>

              <tr>
                <td><b>Subtotal</b></td>
                <td style="text-align:right; white-space:nowrap;"><b><?= e(peso($subtotal)) ?></b></td>
              </tr>
              <tr>
                <td>Agency Fee</td>
                <td style="text-align:right; white-space:nowrap;"><?= e(peso($adminFee)) ?></td>
              </tr>
              <tr>
                <td>VAT</td>
                <td style="text-align:right; white-space:nowrap;"><?= e(peso($vatAmount)) ?></td>
              </tr>
              <tr>
                <td>Withholding Tax</td>
                <td style="text-align:right; white-space:nowrap;"><?= e(peso($withholdingTax)) ?></td>
              </tr>
              <tr>
                <td><b>Total Amount</b></td>
                <td style="text-align:right; white-space:nowrap;"><b><?= e(peso($totalAmount)) ?></b></td>
              </tr>
              <tr>
                <td>Adjustments</td>
                <td style="text-align:right; white-space:nowrap;"><?= e(peso($adjustments)) ?></td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <th style="text-align:right;">Gross Pay</th>
                <th style="text-align:right; white-space:nowrap;"><?= e(peso($gross)) ?></th>
              </tr>
            </tfoot>
          </table>
        </div>

        <div class="small" style="margin-top:10px; opacity:.8;">
          Note: This payslip reflects the payroll voucher values currently stored in the system. Government deductions are not yet included here.
        </div>
      </div>

      <div style="display:grid; gap:16px;">
        <div class="card" style="border:1px solid #bfdbfe; background:#eff6ff;">
          <div class="small" style="text-transform:uppercase; letter-spacing:.08em; color:#64748b; font-weight:700;">Take Home Summary</div>
          <div style="font-size:32px; font-weight:900; line-height:1.1; margin-top:6px;"><?= e(peso($gross)) ?></div>
          <div class="small" style="margin-top:8px; color:#334155;">Final gross amount for this payroll cutoff.</div>
        </div>

        <div class="card">
          <h3 style="margin-bottom:12px;">Acknowledgement</h3>

          <div style="height:20px;"></div>

          <div style="margin-bottom:28px;">
            <div style="border-bottom:1px solid #111827; height:32px;"></div>
            <div class="small" style="margin-top:6px; opacity:.8;">Received By</div>
          </div>

          <div>
            <div style="border-bottom:1px solid #111827; height:32px;"></div>
            <div class="small" style="margin-top:6px; opacity:.8;">Authorized Signature</div>
          </div>
        </div>

        <div class="card">
          <h3 style="margin-bottom:8px;">Reference</h3>
          <div class="small" style="display:grid; gap:8px; opacity:.85;">
            <div>Payroll Run: <b>#<?= e((string)$runId) ?></b></div>
            <div>Agency: <b><?= e($agencyName) ?></b></div>
            <div>Building: <b><?= e($buildingName) ?></b></div>
            <div>Cutoff: <b><?= e($cutoff) ?></b></div>
          </div>
        </div>
      </div>
    </div>

    <div class="small muted" style="margin-top:18px; text-align:center; opacity:.8;">
      This payslip is system-generated from attendance, overtime approval, and payroll voucher computation.
    </div>
  </div>
</div>
