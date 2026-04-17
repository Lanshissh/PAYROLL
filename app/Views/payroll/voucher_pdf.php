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

$status = (string)($run['status'] ?? 'draft');
$workflowLabel = (string)($run['workflow_label'] ?? ucfirst(str_replace('_', ' ', (string)($run['workflow_stage'] ?? 'draft'))));
$runId = (int)($run['id'] ?? 0);
$employeeCount = (int)($summary['employees'] ?? count($items));
$generatedAt = date('Y-m-d H:i');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e('Payroll Voucher #' . (string)$runId . ' PDF') ?></title>
  <style>
    @page{
      size: legal landscape;
      margin: 10mm;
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

    .badge-row{
      display:flex;
      gap:8px;
      flex-wrap:wrap;
      margin-top:10px;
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

    .grid{
      display:grid;
      grid-template-columns:repeat(4, minmax(0, 1fr));
      gap:12px;
      margin-bottom:18px;
    }

    .stat{
      padding:12px 14px;
      border:1px solid #e2e8f0;
      border-radius:12px;
      background:#f8fafc;
    }

    .stat .label{
      font-size:12px;
      text-transform:uppercase;
      letter-spacing:.06em;
      color:#64748b;
      font-weight:700;
    }

    .stat .value{
      margin-top:6px;
      font-size:22px;
      font-weight:800;
    }

    .section{
      margin-top:18px;
    }

    .section h2{
      margin:0 0 10px;
      font-size:18px;
    }

    .timeline{
      display:grid;
      grid-template-columns:repeat(auto-fit, minmax(160px, 1fr));
      gap:10px;
      margin-bottom:18px;
    }

    .timeline-step{
      padding:10px 12px;
      border:1px solid #dbeafe;
      border-radius:10px;
      background:#f8fbff;
    }

    .timeline-step.done{
      border-color:#86efac;
      background:#ecfdf5;
    }

    .timeline-step.active{
      border-color:#93c5fd;
      background:#eff6ff;
    }

    .timeline-step .title{
      font-size:13px;
      font-weight:700;
      margin-bottom:4px;
    }

    .timeline-step .time{
      font-size:12px;
      color:#475569;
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
      body{
        background:#ffffff;
      }

      .no-print{
        display:none !important;
      }

      .page{
        padding:0;
      }

      .sheet{
        border:none;
        border-radius:0;
        padding:0;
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
          <div class="badge-row">
            <span class="badge"><?= e($status) ?></span>
            <span class="badge"><?= e($workflowLabel) ?></span>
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

      <div class="timeline">
        <?php foreach ($workflowTimeline as $step): ?>
          <?php
            $stepClass = !empty($step['done']) ? 'timeline-step done' : 'timeline-step';
            if (($step['key'] ?? '') === ($run['workflow_stage'] ?? '')) {
              $stepClass .= ' active';
            }
          ?>
          <div class="<?= e($stepClass) ?>">
            <div class="title"><?= e((string)($step['label'] ?? 'Step')) ?></div>
            <div class="time">
              <?php if (!empty($step['time'])): ?>
                <?= e((string)$step['time']) ?>
              <?php elseif (($step['key'] ?? '') === ($run['workflow_stage'] ?? '')): ?>
                Current stage
              <?php else: ?>
                Waiting
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="grid">
        <div class="stat">
          <div class="label">Total Amount</div>
          <div class="value"><?= e(voucher_money($summary['total_amount'] ?? 0)) ?></div>
        </div>
        <div class="stat">
          <div class="label">Gross</div>
          <div class="value"><?= e(voucher_money($summary['gross'] ?? 0)) ?></div>
        </div>
        <div class="stat">
          <div class="label">Hours</div>
          <div class="value"><?= e(voucher_money($summary['hours'] ?? 0)) ?></div>
        </div>
        <div class="stat">
          <div class="label">Days</div>
          <div class="value"><?= e((string)($summary['days'] ?? 0)) ?></div>
        </div>
      </div>

      <div class="section">
        <h2>Payroll Breakdown Summary</h2>
        <table>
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

      <div class="section">
        <h2>Payroll Items</h2>
        <table>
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
                <tr>
                  <td><?= e((string)($item['employee_no'] ?? '')) ?></td>
                  <td><?= e(trim((string)($item['last_name'] ?? '') . ', ' . (string)($item['first_name'] ?? ''))) ?></td>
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
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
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
