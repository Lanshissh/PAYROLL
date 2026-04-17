<?php
use App\Core\CSRF;
use App\Core\Response;

$u = current_user();
$run = $run ?? [];
$approval = $approval ?? [];
$items = $items ?? [];
$summary = $summary ?? [];
$workflowTimeline = $workflowTimeline ?? [];
$nextActionLabel = $nextActionLabel ?? '';

$status = (string)($run['status'] ?? 'draft');
$workflowStage = (string)($run['workflow_stage'] ?? 'draft');
$workflowLabel = (string)($run['workflow_label'] ?? ucfirst(str_replace('_', ' ', $workflowStage)));
$isReleased = $status === 'treasury_released';

$canSubmit =
  is_role('agency', 'admin') &&
  $status === 'draft';

$canOperatorApprove =
  is_role('operator', 'admin') &&
  $status === 'agency_submitted' &&
  !empty($approval['submitted_at']) &&
  empty($approval['operator_approved_at']);

$canFinanceApprove =
  is_role('finance', 'admin') &&
  $status === 'operator_approved' &&
  !empty($approval['operator_approved_at']) &&
  empty($approval['finance_ack_at']);

$canBuHeadApprove =
  is_role('bu_head', 'admin') &&
  $status === 'finance_approved' &&
  !empty($approval['finance_ack_at']) &&
  empty($approval['bu_head_received_at']);

$canTreasuryRelease =
  is_role('treasury', 'admin') &&
  $status === 'bu_head_approved' &&
  !empty($approval['bu_head_received_at']) &&
  empty($approval['finalized_at']);

$stageOrder = [
  'draft' => 0,
  'agency_submitted' => 1,
  'operator_approved' => 2,
  'finance_approved' => 3,
  'bu_head_approved' => 4,
  'treasury_released' => 5,
];

$stagePercentMap = [
  'draft' => 8,
  'agency_submitted' => 24,
  'operator_approved' => 42,
  'finance_approved' => 60,
  'bu_head_approved' => 80,
  'treasury_released' => 100,
];

$currentStageRank = $stageOrder[$workflowStage] ?? 0;
$currentStagePercent = $stagePercentMap[$workflowStage] ?? 8;

$fmt = static function ($value): string {
  return number_format((float)$value, 2);
};

$employeeCount = (int)($summary['employees'] ?? count($items));
$totalAmount = (float)($summary['total_amount'] ?? 0);
$totalGross = (float)($summary['gross'] ?? 0);
$totalHours = (float)($summary['hours'] ?? 0);
$totalDays = (int)($summary['days'] ?? 0);
$totalLate = (int)($summary['late_min'] ?? 0);
$totalUT = (int)($summary['ut_min'] ?? 0);
$totalOT = (int)($summary['ot_min'] ?? 0);
$totalND = (int)($summary['nd_min'] ?? 0);

$hasWorkflowAction =
  $canSubmit ||
  $canOperatorApprove ||
  $canFinanceApprove ||
  $canBuHeadApprove ||
  $canTreasuryRelease;

$canViewPayslips = false;
if (function_exists('is_role')) {
  $canViewPayslips = is_role('admin', 'finance');
}
?>

<h1>Payroll Voucher #<?= e((string)$run['id']) ?></h1>

<div class="card" style="margin-bottom:14px;">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <div class="small" style="opacity:.8;">Agency: <b><?= e($run['agency_name'] ?? '-') ?></b></div>
      <div class="small" style="opacity:.8;">Building: <b><?= e($run['building_name'] ?? '-') ?></b></div>
      <div class="small" style="opacity:.8;">Cutoff: <b><?= e($run['cutoff_start'] ?? '-') ?> → <?= e($run['cutoff_end'] ?? '-') ?></b></div>
      <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
        <span class="badge"><?= e($status) ?></span>
        <span class="badge"><?= e($workflowLabel) ?></span>
      </div>
    </div>

    <div style="min-width:260px; flex:1; max-width:420px;">
      <div class="small" style="margin-bottom:6px;">Workflow Progress</div>
      <div style="height:10px; background:#eef2f7; border-radius:999px; overflow:hidden;">
        <div style="height:100%; width:<?= e((string)$currentStagePercent) ?>%; background:#2563eb;"></div>
      </div>
      <div class="small" style="margin-top:8px;">
        <?= e((string)$currentStagePercent) ?>% complete • Next Action:
        <b><?= e($nextActionLabel !== '' ? $nextActionLabel : '—') ?></b>
      </div>
    </div>
  </div>

  <div style="height:12px"></div>

  <?php if ($isReleased): ?>
    <div style="padding:12px; border:1px solid #86efac; background:#ecfdf5; border-radius:10px;">
      <div style="font-weight:700; margin-bottom:4px;">Treasury Released</div>
      <div class="small">This payroll voucher has already been released by Treasury. Payslips are now available for the covered employees.</div>
    </div>
  <?php else: ?>
    <div style="padding:12px; border:1px solid #bfdbfe; background:#eff6ff; border-radius:10px;">
      <div style="font-weight:700; margin-bottom:4px;">Voucher In Workflow</div>
      <div class="small">This payroll voucher is still moving through the approval chain and payslips will only be available after Treasury release.</div>
    </div>
  <?php endif; ?>

  <div style="height:12px"></div>

  <div class="actions">
    <a class="btn" target="_blank" href="<?= e(Response::url('/payroll/export-pdf')) ?>?id=<?= e((string)$run['id']) ?>">Export PDF</a>
    <a class="btn" href="<?= e(Response::url('/payroll/export')) ?>?id=<?= e((string)$run['id']) ?>">Export CSV</a>
    <a class="btn" href="<?= e(Response::url('/payroll')) ?>">Back</a>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2>Approval Workflow</h2>

    <div class="small" style="margin-bottom:10px;">
      Current Stage: <b><?= e($workflowLabel) ?></b>
    </div>

    <div style="display:grid; gap:10px;">
      <?php foreach ($workflowTimeline as $index => $step): ?>
        <?php
          $rank = $stageOrder[$step['key']] ?? $index;
          $isDone = !empty($step['done']);
          $isActive = $currentStageRank === $rank;
          $bg = $isDone ? '#ecfdf5' : ($isActive ? '#eff6ff' : '#f9fafb');
          $border = $isDone ? '#86efac' : ($isActive ? '#93c5fd' : '#e5e7eb');
        ?>
        <div style="padding:10px 12px; border:1px solid <?= e($border) ?>; border-radius:10px; background:<?= e($bg) ?>;">
          <div style="font-weight:700;"><?= e($step['label']) ?></div>
          <div class="small">
            <?php if (!empty($step['time'])): ?>
              Completed: <?= e((string)$step['time']) ?>
            <?php elseif ($isActive): ?>
              Current stage
            <?php else: ?>
              Waiting
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h2>Available Action</h2>

    <?php if ($hasWorkflowAction): ?>
      <div class="small" style="margin-bottom:12px; opacity:.85;">
        Only the correct role at the correct workflow stage can continue this payroll voucher.
      </div>

      <div class="actions">
        <?php if ($canSubmit): ?>
          <form method="post" action="<?= e(Response::url('/payroll/submit')) ?>" data-confirm="Submit payroll voucher to Operator?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn primary" type="submit">Submit to Operator</button>
          </form>
        <?php endif; ?>

        <?php if ($canOperatorApprove): ?>
          <form method="post" action="<?= e(Response::url('/payroll/operator-approve')) ?>" data-confirm="Approve payroll voucher as Operator?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn primary" type="submit">Approve (Operator)</button>
          </form>
        <?php endif; ?>

        <?php if ($canFinanceApprove): ?>
          <form method="post" action="<?= e(Response::url('/payroll/finance-approve')) ?>" data-confirm="Approve payroll voucher in Finance?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn primary" type="submit">Approve (Finance)</button>
          </form>
        <?php endif; ?>

        <?php if ($canBuHeadApprove): ?>
          <form method="post" action="<?= e(Response::url('/payroll/bu-head-approve')) ?>" data-confirm="Approve payroll voucher as BU Head?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn primary" type="submit">Approve (BU Head)</button>
          </form>
        <?php endif; ?>

        <?php if ($canTreasuryRelease): ?>
          <form method="post" action="<?= e(Response::url('/payroll/treasury-release')) ?>" data-confirm="Release payroll for payment as Treasury?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn danger" type="submit">Release Payment (Treasury)</button>
          </form>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div style="padding:12px; border:1px solid #e5e7eb; background:#f9fafb; border-radius:10px;">
        <div style="font-weight:700; margin-bottom:4px;">No Available Action</div>
        <div class="small" style="opacity:.85;">
          No workflow action is available for your role at this stage.
        </div>
      </div>
    <?php endif; ?>

    <div style="height:12px"></div>

    <div class="small" style="opacity:.85;">
      Workflow order: Draft → Agency Submission → Operator Approval → Finance Approval → BU Head Approval → Treasury Release
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <h2>Agency Payroll Summary</h2>

  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:12px;">
    <div>
      <div class="small">Employees</div>
      <div style="font-size:22px; font-weight:700"><?= e((string)$employeeCount) ?></div>
    </div>

    <div>
      <div class="small">Total Amount</div>
      <div style="font-size:22px; font-weight:800"><?= e($fmt($totalAmount)) ?></div>
    </div>

    <div>
      <div class="small">Total Gross</div>
      <div style="font-size:22px; font-weight:800"><?= e($fmt($totalGross)) ?></div>
    </div>

    <div>
      <div class="small">Total Hours</div>
      <div style="font-size:22px; font-weight:700"><?= e($fmt($totalHours)) ?></div>
    </div>
  </div>

  <div style="height:12px"></div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:190px;">Component</th>
          <th style="width:180px;">Amount</th>
          <th style="min-width:220px;">Notes</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td data-label="Component">Regular Pay</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Regular hours computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Pay</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Regular OT minutes: <?= e((string)$totalOT) ?> min total</td>
        </tr>
        <tr>
          <td data-label="Component">Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_holiday_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Regular holiday base computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_holiday_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Holiday OT computation</td>
        </tr>
        <tr>
          <td data-label="Component">Special Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['special_holiday_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Special holiday base computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Special Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['special_holiday_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Special holiday OT computation</td>
        </tr>
        <tr>
          <td data-label="Component">Sunday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['sunday_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Rest day / Sunday base computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Sunday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['sunday_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Rest day / Sunday OT computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Night Differential</td>
          <td data-label="Amount"><b><?= e($fmt($summary['night_diff_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">ND minutes: <?= e((string)$totalND) ?> min</td>
        </tr>
        <tr>
          <td data-label="Component">Subtotal</td>
          <td data-label="Amount"><b><?= e($fmt($summary['subtotal_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Sum of all payroll components before fee and adjustments</td>
        </tr>
        <tr>
          <td data-label="Component">Agency Fee</td>
          <td data-label="Amount"><b><?= e($fmt($summary['admin_fee'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Subtotal multiplied by agency rate</td>
        </tr>
        <tr>
          <td data-label="Component">VAT</td>
          <td data-label="Amount"><b><?= e($fmt($summary['vat_amount'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Agency fee multiplied by VAT rate</td>
        </tr>
        <tr>
          <td data-label="Component">Withholding Tax</td>
          <td data-label="Amount"><b><?= e($fmt($summary['withholding_tax'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Agency fee multiplied by withholding tax rate</td>
        </tr>
        <tr>
          <td data-label="Component">Total Amount</td>
          <td data-label="Amount"><b><?= e($fmt($summary['total_amount'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Subtotal + agency fee + VAT - withholding tax</td>
        </tr>
        <tr>
          <td data-label="Component">Adjustments</td>
          <td data-label="Amount"><b><?= e($fmt($summary['adjustments'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Late and undertime deductions / manual adjustments</td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <th style="text-align:right">Grand Total</th>
          <th><?= e($fmt($summary['gross'] ?? 0)) ?></th>
          <th></th>
        </tr>
      </tfoot>
    </table>
  </div>

  <div class="small" style="margin-top:10px; opacity:.85">
    Quick stats: Days <?= e((string)$totalDays) ?> • Late <?= e((string)$totalLate) ?> min • Undertime <?= e((string)$totalUT) ?> min
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; margin-bottom:12px;">
    <div>
      <h2 style="margin-bottom:6px;">Payroll Items</h2>
      <?php if (!$isReleased): ?>
        <div class="small" style="opacity:.85">
          Payslips become available only after Treasury releases this payroll run.
        </div>
      <?php else: ?>
        <div class="small" style="opacity:.85">
          Payslips are available because Treasury already released this payroll run.
        </div>
      <?php endif; ?>
    </div>

    <div class="small" style="opacity:.8;">
      Employees: <?= e((string)$employeeCount) ?> • OT <?= e((string)$totalOT) ?> min • ND <?= e((string)$totalND) ?> min
    </div>
  </div>

  <?php if (empty($items)): ?>
    <div style="padding:20px; text-align:center; border:1px dashed #d1d5db; border-radius:12px; background:#f9fafb;">
      <div style="font-weight:700; margin-bottom:6px;">No payroll items found.</div>
      <div class="small" style="opacity:.85;">This voucher currently has no employee payroll rows.</div>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table responsive-table">
        <thead>
          <tr>
            <th style="min-width:110px;">Emp No</th>
            <th style="min-width:180px;">Name</th>
            <th style="width:70px;">Days</th>
            <th style="width:80px;">Hours</th>
            <th style="width:70px;">Late</th>
            <th style="width:70px;">UT</th>
            <th style="width:70px;">OT</th>
            <th style="width:70px;">ND</th>
            <th style="width:110px;">Regular</th>
            <th style="width:110px;">OT</th>
            <th style="width:110px;">Holiday</th>
            <th style="width:110px;">OT Holiday</th>
            <th style="width:120px;">Special Holiday</th>
            <th style="width:130px;">OT Special Holiday</th>
            <th style="width:100px;">Sunday</th>
            <th style="width:110px;">OT Sunday</th>
            <th style="width:100px;">OT ND</th>
            <th style="width:110px;">Subtotal</th>
            <th style="width:100px;">Agency Fee</th>
            <th style="width:90px;">VAT</th>
            <th style="width:120px;">Withholding</th>
            <th style="width:120px;">Total Amount</th>
            <th style="width:90px;">Adj</th>
            <th style="width:120px;">Gross</th>
            <th style="min-width:110px;">Action</th>
          </tr>
        </thead>

        <tbody>
          <?php
            $totSubtotal = 0.0;
            $totAdminFee = 0.0;
            $totAmount = 0.0;
            $totGross = 0.0;
          ?>
          <?php foreach ($items as $it): ?>
            <?php
            $totSubtotal += (float)($it['subtotal_pay'] ?? 0);
            $totAdminFee += (float)($it['admin_fee'] ?? 0);
            $totVat = ($totVat ?? 0) + (float)($it['vat_amount'] ?? 0);
            $totWithholding = ($totWithholding ?? 0) + (float)($it['withholding_tax'] ?? 0);
            $totAmount += (float)($it['total_amount'] ?? 0);
            $totGross += (float)($it['gross_pay'] ?? 0);
            ?>
            <tr>
              <td data-label="Emp No"><?= e($it['employee_no'] ?? '') ?></td>
              <td data-label="Name"><?= e(($it['last_name'] ?? '') . ', ' . ($it['first_name'] ?? '')) ?></td>
              <td data-label="Days"><?= e((string)($it['days_present'] ?? '0')) ?></td>
              <td data-label="Hours"><?= e($fmt($it['hours_worked'] ?? 0)) ?></td>
              <td data-label="Late"><?= e((string)($it['late_minutes'] ?? '0')) ?></td>
              <td data-label="UT"><?= e((string)($it['ut_minutes'] ?? '0')) ?></td>
              <td data-label="OT"><?= e((string)($it['ot_minutes'] ?? '0')) ?></td>
              <td data-label="ND"><?= e((string)($it['nd_minutes'] ?? '0')) ?></td>

              <td data-label="Regular"><?= e($fmt($it['regular_pay'] ?? 0)) ?></td>
              <td data-label="OT"><?= e($fmt($it['regular_ot_pay'] ?? 0)) ?></td>
              <td data-label="Holiday"><?= e($fmt($it['regular_holiday_pay'] ?? 0)) ?></td>
              <td data-label="OT Holiday"><?= e($fmt($it['regular_holiday_ot_pay'] ?? 0)) ?></td>
              <td data-label="Special Holiday"><?= e($fmt($it['special_holiday_pay'] ?? 0)) ?></td>
              <td data-label="OT Special Holiday"><?= e($fmt($it['special_holiday_ot_pay'] ?? 0)) ?></td>
              <td data-label="Sunday"><?= e($fmt($it['sunday_pay'] ?? 0)) ?></td>
              <td data-label="OT Sunday"><?= e($fmt($it['sunday_ot_pay'] ?? 0)) ?></td>
              <td data-label="OT ND"><?= e($fmt($it['night_diff_pay'] ?? 0)) ?></td>
              <td data-label="Subtotal"><?= e($fmt($it['subtotal_pay'] ?? 0)) ?></td>
              <td data-label="Agency Fee"><?= e($fmt($it['admin_fee'] ?? 0)) ?></td>
              <td data-label="VAT"><?= e($fmt($it['vat_amount'] ?? 0)) ?></td>
              <td data-label="Withholding"><?= e($fmt($it['withholding_tax'] ?? 0)) ?></td>
              <td data-label="Total Amount"><?= e($fmt($it['total_amount'] ?? 0)) ?></td>
              <td data-label="Adj"><?= e($fmt($it['adjustments'] ?? 0)) ?></td>
              <td data-label="Gross"><b><?= e($fmt($it['gross_pay'] ?? 0)) ?></b></td>

              <td data-label="Action">
                <?php if ($isReleased && $canViewPayslips): ?>
                  <a class="btn" target="_blank" href="<?= e(Response::url('/payroll/payslip')) ?>?id=<?= e((string)$run['id']) ?>&emp=<?= e((string)($it['employee_id'] ?? 0)) ?>">Payslip</a>
                <?php elseif ($isReleased): ?>
                  <span class="small">Admin/Finance only</span>
                <?php else: ?>
                  <span class="small">Not available yet</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>

        <tfoot>
          <tr>
            <th colspan="17" style="text-align:right">Totals</th>
            <th><?= e($fmt($totSubtotal)) ?></th>
            <th><?= e($fmt($totAdminFee)) ?></th>
            <th><?= e($fmt($totVat ?? 0)) ?></th>
            <th><?= e($fmt($totWithholding ?? 0)) ?></th>
            <th><?= e($fmt($totAmount)) ?></th>
            <th></th>
            <th><?= e($fmt($totGross)) ?></th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>
