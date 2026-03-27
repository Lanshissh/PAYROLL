<?php
use App\Core\CSRF;
use App\Core\Response;

$u = current_user();
$run = $run ?? [];
$approval = $approval ?? [];
$items = $items ?? [];
$summary = $summary ?? [];

$status = (string)($run['status'] ?? 'draft');
$workflowStage = (string)($run['workflow_stage'] ?? 'draft');
$workflowLabel = (string)($run['workflow_label'] ?? ucfirst(str_replace('_', ' ', $workflowStage)));
$isReleased = $status === 'treasury_released';

$canSubmit =
  is_role('agency', 'admin') &&
  $status === 'draft';

$canFinanceApprove =
  is_role('finance', 'admin') &&
  $status === 'agency_submitted' &&
  !empty($approval['submitted_at']) &&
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

$workflowSteps = [
  [
    'key' => 'agency_submitted',
    'label' => 'Submitted by Agency',
    'time' => $approval['submitted_at'] ?? null,
  ],
  [
    'key' => 'finance_approved',
    'label' => 'Approved by Finance',
    'time' => $approval['finance_ack_at'] ?? null,
  ],
  [
    'key' => 'bu_head_approved',
    'label' => 'Approved by BU Head',
    'time' => $approval['bu_head_received_at'] ?? null,
  ],
  [
    'key' => 'treasury_released',
    'label' => 'Released by Treasury / Ready for Payment',
    'time' => $approval['finalized_at'] ?? null,
  ],
];

$stageOrder = [
  'draft' => 0,
  'agency_submitted' => 1,
  'finance_approved' => 2,
  'bu_head_approved' => 3,
  'treasury_released' => 4,
];

$currentStageRank = $stageOrder[$workflowStage] ?? 0;
?>
<h1>Payroll Run #<?= e((string)$run['id']) ?></h1>

<div class="grid grid-2">
  <div class="card">
    <h2>Details</h2>
    <div class="small">Agency: <b><?= e($run['agency_name'] ?? '-') ?></b></div>
    <div class="small">Building: <b><?= e($run['building_name'] ?? '-') ?></b></div>
    <div class="small">Cutoff: <b><?= e($run['cutoff_start'] ?? '-') ?> → <?= e($run['cutoff_end'] ?? '-') ?></b></div>
    <div class="small">System Status: <span class="badge"><?= e($status) ?></span></div>
    <div class="small">Workflow Stage: <span class="badge"><?= e($workflowLabel) ?></span></div>

    <div style="height:10px"></div>

    <div class="actions">
      <a class="btn" href="<?= e(Response::url('/payroll/export')) ?>?id=<?= e((string)$run['id']) ?>">Export CSV</a>
      <a class="btn" href="<?= e(Response::url('/payroll')) ?>">Back</a>
    </div>
  </div>

  <div class="card">
    <h2>Workflow</h2>

    <div class="small" style="margin-bottom:10px;">
      Current Stage: <b><?= e($workflowLabel) ?></b>
    </div>

    <div style="display:grid; gap:10px;">
      <div style="padding:10px 12px; border:1px solid #e5e7eb; border-radius:10px; background:<?= $workflowStage === 'draft' ? '#fff7ed' : '#f9fafb' ?>;">
        <div style="font-weight:700;">Draft</div>
        <div class="small">Payroll run created and prepared for agency submission</div>
      </div>

      <?php foreach ($workflowSteps as $index => $step): ?>
        <?php
          $rank = $index + 1;
          $isDone = !empty($step['time']);
          $isActive = $currentStageRank === $rank;
          $bg = $isDone ? '#ecfdf5' : ($isActive ? '#eff6ff' : '#f9fafb');
          $border = $isDone ? '#86efac' : ($isActive ? '#93c5fd' : '#e5e7eb');
        ?>
        <div style="padding:10px 12px; border:1px solid <?= e($border) ?>; border-radius:10px; background:<?= e($bg) ?>;">
          <div style="font-weight:700;"><?= e($step['label']) ?></div>
          <div class="small">
            <?= $isDone ? 'Completed: ' . e((string)$step['time']) : 'Waiting' ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div style="height:12px"></div>

    <div class="actions">
      <?php if ($canSubmit): ?>
        <form method="post" action="<?= e(Response::url('/payroll/submit')) ?>" data-confirm="Submit payroll voucher to Finance?">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
          <button class="btn primary" type="submit">Submit to Finance</button>
        </form>
      <?php endif; ?>

      <?php if ($canFinanceApprove): ?>
        <form method="post" action="<?= e(Response::url('/payroll/finance-approve')) ?>" data-confirm="Approve payroll in Finance?">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
          <button class="btn primary" type="submit">Approve (Finance)</button>
        </form>
      <?php endif; ?>

      <?php if ($canBuHeadApprove): ?>
        <form method="post" action="<?= e(Response::url('/payroll/bu-head-approve')) ?>" data-confirm="Approve payroll as BU Head?">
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

      <?php if (!$canSubmit && !$canFinanceApprove && !$canBuHeadApprove && !$canTreasuryRelease): ?>
        <div class="small" style="opacity:.85;">
          No workflow action available for your role at this stage.
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <h2>Agency Payroll Summary</h2>

  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:12px;">
    <div>
      <div class="small">Employees</div>
      <div style="font-size:22px; font-weight:700"><?= e((string)($summary['employees'] ?? count($items))) ?></div>
    </div>

    <div>
      <div class="small">Total Gross</div>
      <div style="font-size:22px; font-weight:800"><?= e(number_format((float)($summary['gross'] ?? 0), 2)) ?></div>
    </div>

    <div>
      <div class="small">Total Hours</div>
      <div style="font-size:22px; font-weight:700"><?= e(number_format((float)($summary['hours'] ?? 0), 2)) ?></div>
    </div>
  </div>

  <div style="height:12px"></div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:170px;">Component</th>
          <th style="width:180px;">Amount</th>
          <th style="min-width:200px;">Notes</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td data-label="Component">Base Pay</td>
          <td data-label="Amount"><b><?= e(number_format((float)($summary['base'] ?? 0), 2)) ?></b></td>
          <td data-label="Notes" class="small">Regular pay based on attendance</td>
        </tr>
        <tr>
          <td data-label="Component">Holiday Pay</td>
          <td data-label="Amount"><b><?= e(number_format((float)($summary['holiday'] ?? 0), 2)) ?></b></td>
          <td data-label="Notes" class="small">Includes holiday multipliers</td>
        </tr>
        <tr>
          <td data-label="Component">OT Pay</td>
          <td data-label="Amount"><b><?= e(number_format((float)($summary['ot_pay'] ?? 0), 2)) ?></b></td>
          <td data-label="Notes" class="small">Approved OT minutes: <?= e((string)($summary['ot_min'] ?? 0)) ?> min</td>
        </tr>
        <tr>
          <td data-label="Component">Night Differential</td>
          <td data-label="Amount"><b><?= e(number_format((float)($summary['nd_pay'] ?? 0), 2)) ?></b></td>
          <td data-label="Notes" class="small">ND minutes: <?= e((string)($summary['nd_min'] ?? 0)) ?> min</td>
        </tr>
        <tr>
          <td data-label="Component">Adjustments</td>
          <td data-label="Amount"><b><?= e(number_format((float)($summary['adjustments'] ?? 0), 2)) ?></b></td>
          <td data-label="Notes" class="small">Manual adjustments (positive/negative)</td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <th style="text-align:right">Grand Total</th>
          <th><?= e(number_format((float)($summary['gross'] ?? 0), 2)) ?></th>
          <th></th>
        </tr>
      </tfoot>
    </table>
  </div>

  <div class="small" style="margin-top:10px; opacity:.85">
    Quick stats: Days <?= e((string)($summary['days'] ?? 0)) ?> • Late <?= e((string)($summary['late_min'] ?? 0)) ?> min • Undertime <?= e((string)($summary['ut_min'] ?? 0)) ?> min
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <h2>Payroll Items</h2>

  <?php if (!$isReleased): ?>
    <div class="small" style="margin-bottom:12px; opacity:.85">
      Payslips become available only after Treasury releases this payroll run.
    </div>
  <?php endif; ?>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:110px;">Emp No</th>
          <th style="min-width:180px;">Name</th>
          <th style="width:80px;">Days</th>
          <th style="width:90px;">Hours</th>
          <th style="width:80px;">Late</th>
          <th style="width:70px;">UT</th>
          <th style="width:70px;">OT</th>
          <th style="width:70px;">ND</th>
          <th style="width:110px;">Base</th>
          <th style="width:110px;">Holiday</th>
          <th style="width:110px;">OT Pay</th>
          <th style="width:110px;">ND Pay</th>
          <th style="width:90px;">Adj</th>
          <th style="width:120px;">Gross</th>
          <th style="min-width:110px;">Action</th>
        </tr>
      </thead>

      <tbody>
        <?php $tot = 0.0; foreach ($items as $it): $tot += (float)($it['gross_pay'] ?? 0); ?>
          <tr>
            <td data-label="Emp No"><?= e($it['employee_no'] ?? '') ?></td>
            <td data-label="Name"><?= e(($it['last_name'] ?? '') . ', ' . ($it['first_name'] ?? '')) ?></td>
            <td data-label="Days"><?= e((string)($it['days_present'] ?? '0')) ?></td>
            <td data-label="Hours"><?= e((string)($it['hours_worked'] ?? '0')) ?></td>
            <td data-label="Late"><?= e((string)($it['late_minutes'] ?? '0')) ?></td>
            <td data-label="UT"><?= e((string)($it['ut_minutes'] ?? '0')) ?></td>
            <td data-label="OT"><?= e((string)($it['ot_minutes'] ?? '0')) ?></td>
            <td data-label="ND"><?= e((string)($it['nd_minutes'] ?? '0')) ?></td>
            <td data-label="Base"><?= e((string)($it['base_pay'] ?? '0')) ?></td>
            <td data-label="Holiday"><?= e((string)($it['holiday_pay'] ?? '0')) ?></td>
            <td data-label="OT Pay"><?= e((string)($it['ot_pay'] ?? '0')) ?></td>
            <td data-label="ND Pay"><?= e((string)($it['nd_pay'] ?? '0')) ?></td>
            <td data-label="Adj"><?= e((string)($it['adjustments'] ?? '0')) ?></td>
            <td data-label="Gross"><b><?= e((string)($it['gross_pay'] ?? '0')) ?></b></td>
            <td data-label="Action">
              <?php if ($isReleased): ?>
                <a class="btn" target="_blank" href="<?= e(Response::url('/payroll/payslip')) ?>?id=<?= e((string)$run['id']) ?>&emp=<?= e((string)($it['employee_id'] ?? 0)) ?>">Payslip</a>
              <?php else: ?>
                <span class="small">Not available yet</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>

      <tfoot>
        <tr>
          <th colspan="14" style="text-align:right">Total</th>
          <th><?= e(number_format($tot, 2)) ?></th>
        </tr>
      </tfoot>
    </table>
  </div>
</div>