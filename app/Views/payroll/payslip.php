<?php
use App\Core\Response;
use App\Core\Config;

$run  = $run ?? [];
$item = $item ?? [];

function peso($n): string {
  return '₱' . number_format((float)$n, 2);
}

$employeeName = trim(($item['last_name'] ?? '') . ', ' . ($item['first_name'] ?? ''));
$cutoff = trim(($run['cutoff_start'] ?? '') . ' → ' . ($run['cutoff_end'] ?? ''));

$earnings = [
  ['label' => 'Base Pay',       'value' => (float)($item['base_pay'] ?? 0)],
  ['label' => 'Holiday Pay',    'value' => (float)($item['holiday_pay'] ?? 0)],
  ['label' => 'Overtime Pay',   'value' => (float)($item['ot_pay'] ?? 0)],
  ['label' => 'Night Diff Pay', 'value' => (float)($item['nd_pay'] ?? 0)],
  ['label' => 'Adjustments',    'value' => (float)($item['adjustments'] ?? 0)],
];
$gross = (float)($item['gross_pay'] ?? 0);
?>

<div class="payslip-wrap">
  <div class="payslip-actions no-print">
    <a class="btn" href="<?= e(Response::url('/payroll/show')) ?>?id=<?= e((string)($run['id'] ?? 0)) ?>">Back to Payroll Run</a>
    <button class="btn primary" type="button" onclick="window.print()">Print</button>
  </div>

  <div class="payslip-paper">
    <div class="payslip-head">
      <div class="payslip-brand">
        <div class="payslip-title"><?= e(Config::get('app.name','Payroll')) ?></div>
        <div class="payslip-sub">Employee Payslip</div>
      </div>
      <div class="payslip-meta">
        <div><span class="muted">Payroll Run</span> <b>#<?= e((string)($run['id'] ?? '')) ?></b></div>
        <div><span class="muted">Cutoff</span> <b><?= e($cutoff) ?></b></div>
        <div><span class="muted">Generated</span> <b><?= e(date('Y-m-d H:i')) ?></b></div>
      </div>
    </div>

    <div class="payslip-grid">
      <div class="payslip-box">
        <div class="payslip-box-title">Employee</div>
        <div class="payslip-kv"><span class="k">Employee No</span><span class="v"><?= e($item['employee_no'] ?? '-') ?></span></div>
        <div class="payslip-kv"><span class="k">Name</span><span class="v"><?= e($employeeName) ?></span></div>
        <div class="payslip-kv"><span class="k">Position</span><span class="v"><?= e($item['position'] ?? '-') ?></span></div>
        <div class="payslip-kv"><span class="k">Agency</span><span class="v"><?= e($item['agency_name'] ?? ($run['agency_name'] ?? '-')) ?></span></div>
        <div class="payslip-kv"><span class="k">Building</span><span class="v"><?= e($item['building_name'] ?? ($run['building_name'] ?? '-')) ?></span></div>
      </div>

      <div class="payslip-box">
        <div class="payslip-box-title">Rates & Shift</div>
        <div class="payslip-kv"><span class="k">Daily Rate</span><span class="v"><?= e(peso($item['daily_rate'] ?? 0)) ?></span></div>
        <div class="payslip-kv"><span class="k">Hourly Rate</span><span class="v"><?= e(peso($item['hourly_rate'] ?? 0)) ?></span></div>
        <div class="payslip-kv"><span class="k">Shift</span><span class="v"><?= e(($item['shift_start'] ?? '-') . ' → ' . ($item['shift_end'] ?? '-')) ?></span></div>
      </div>

      <div class="payslip-box">
        <div class="payslip-box-title">Attendance Summary</div>
        <div class="payslip-kv"><span class="k">Days Present</span><span class="v"><?= e((string)($item['days_present'] ?? 0)) ?></span></div>
        <div class="payslip-kv"><span class="k">Hours Worked</span><span class="v"><?= e((string)($item['hours_worked'] ?? 0)) ?></span></div>
        <div class="payslip-kv"><span class="k">Late (min)</span><span class="v"><?= e((string)($item['late_minutes'] ?? 0)) ?></span></div>
        <div class="payslip-kv"><span class="k">Undertime (min)</span><span class="v"><?= e((string)($item['ut_minutes'] ?? 0)) ?></span></div>
        <div class="payslip-kv"><span class="k">Overtime (min)</span><span class="v"><?= e((string)($item['ot_minutes'] ?? 0)) ?></span></div>
        <div class="payslip-kv"><span class="k">Night Diff (min)</span><span class="v"><?= e((string)($item['nd_minutes'] ?? 0)) ?></span></div>
      </div>
    </div>

    <div class="payslip-split">
      <div class="payslip-box">
        <div class="payslip-box-title">Earnings</div>
        <table class="payslip-table">
          <thead>
            <tr>
              <th>Description</th>
              <th style="text-align:right;">Amount</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($earnings as $row): ?>
              <tr>
                <td><?= e($row['label']) ?></td>
                <td style="text-align:right;"><?= e(peso($row['value'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <th style="text-align:right;">Gross Pay</th>
              <th style="text-align:right;"><?= e(peso($gross)) ?></th>
            </tr>
          </tfoot>
        </table>

        <div class="payslip-note muted" style="margin-top:10px;">
          Note: No government deductions are included in this system.
        </div>
      </div>

      <div class="payslip-box">
        <div class="payslip-box-title">Acknowledgement</div>
        <div class="payslip-sign">
          <div class="line"></div>
          <div class="muted">Employee Signature</div>
        </div>
        <div class="payslip-sign">
          <div class="line"></div>
          <div class="muted">Authorized Signature</div>
        </div>
      </div>
    </div>

    <div class="payslip-footer muted">
      This payslip is system-generated from attendance and payroll computation.
    </div>
  </div>
</div>