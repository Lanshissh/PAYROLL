<?php
use App\Core\CSRF;
use App\Core\Response;

$u = current_user();
$agencies = $agencies ?? [];
$runs = $runs ?? [];
$payrollBuildingOptions = $payrollBuildingOptions ?? [];
$readyPayrollAttendancePeriods = $readyPayrollAttendancePeriods ?? [];
$currentCutoffRange = $currentCutoffRange ?? [];
$defaultCutoffStart = (string)($currentCutoffRange['from'] ?? date('Y-m-01'));
$defaultCutoffEnd = (string)($currentCutoffRange['to'] ?? date('Y-m-d'));

$currentAgencyId = null;
if (($u['role'] ?? '') === 'agency') {
  $currentAgencyId = (int)($u['agency_id'] ?? 0);
}

$payrollVoucherDisplayId = static function ($id): string {
  return 'PYRL-' . str_pad((string)max(0, (int)$id), 3, '0', STR_PAD_LEFT);
};

function payroll_stage_badge_class(string $stage): string {
  return match ($stage) {
    'draft' => 'badge',
    'agency_submitted' => 'badge',
    'operation_approved' => 'badge',
    'finance_approved' => 'badge',
    'bu_head_approved' => 'badge',
    'treasury_released' => 'badge success',
    default => 'badge',
  };
}

function payroll_stage_rank(string $stage): int {
  return match ($stage) {
    'draft' => 0,
    'agency_submitted' => 1,
    'finance_approved' => 2,
    'bu_head_approved' => 3,
    'treasury_released' => 4,
    'operation_approved' => 1,
    default => 0,
  };
}

function payroll_stage_percent(string $stage): int {
  return match (payroll_stage_rank($stage)) {
    0 => 10,
    1 => 32,
    2 => 58,
    3 => 80,
    4 => 100,
    default => 8,
  };
}

$totalRuns = count($runs);
$draftRuns = 0;
$inProgressRuns = 0;
$releasedRuns = 0;

foreach ($runs as $runItem) {
  $stage = (string)($runItem['workflow_stage'] ?? ($runItem['status'] ?? 'draft'));
  if ($stage === 'draft') {
    $draftRuns++;
  } elseif ($stage === 'treasury_released') {
    $releasedRuns++;
  } else {
    $inProgressRuns++;
  }
}
?>

<style>
  .payroll-run-row{
    cursor:pointer;
  }

  .payroll-run-row:focus-visible{
    outline:2px solid #2563eb;
    outline-offset:-2px;
  }

  .payroll-run-id-col{
    width:118px !important;
  }

  .payroll-run-id-cell{
    white-space:nowrap;
    word-break:normal !important;
  }

  .payroll-run-id-cell strong{
    white-space:nowrap;
  }

  @media (min-width: 701px){
    .payroll-run-row:hover td{
      background:var(--table-row-hover);
    }
  }
</style>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:14px; margin-bottom:14px;">
  <div class="card">
    <div class="small" style="opacity:.8;">Total Payroll Vouchers</div>
    <div style="font-size:28px; font-weight:800; line-height:1.1; margin-top:6px;"><?= e((string)$totalRuns) ?></div>
    <div class="small" style="margin-top:8px;">All payroll runs visible to your role.</div>
  </div>

  <div class="card">
    <div class="small" style="opacity:.8;">Draft</div>
    <div style="font-size:28px; font-weight:800; line-height:1.1; margin-top:6px;"><?= e((string)$draftRuns) ?></div>
    <div class="small" style="margin-top:8px;">Waiting for agency submission.</div>
  </div>

  <div class="card">
    <div class="small" style="opacity:.8;">In Progress</div>
    <div style="font-size:28px; font-weight:800; line-height:1.1; margin-top:6px;"><?= e((string)$inProgressRuns) ?></div>
    <div class="small" style="margin-top:8px;">Inside approval workflow.</div>
  </div>

  <div class="card">
    <div class="small" style="opacity:.8;">Released</div>
    <div style="font-size:28px; font-weight:800; line-height:1.1; margin-top:6px;"><?= e((string)$releasedRuns) ?></div>
    <div class="small" style="margin-top:8px;">Ready for payment / payslip access.</div>
  </div>
</div>

<?php if (is_role('admin','agency') || is_role('admin','finance','bu_head','finance_supervisor','security_head')): ?>
  <div class="actions page-top-actions" style="margin-bottom:14px; display:flex; gap:10px; flex-wrap:wrap;">
    <?php if (is_role('admin','agency')): ?>
      <button class="btn primary" type="button" data-open-modal="payrollCreateModal">+ Create Payroll Voucher</button>
    <?php endif; ?>
    <?php if (is_role('admin','finance','bu_head','finance_supervisor','security_head')): ?>
      <a class="btn" href="<?= e(Response::url('/rates')) ?>">Manage Payroll Rates</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="card" style="margin-bottom:14px;">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <h2 style="margin-bottom:8px;">Workflow Guide</h2>
      <div class="small" style="opacity:.9;">
        Payroll voucher creation depends on attendance that is already approved by BU Operation.
      </div>
    </div>

    <div class="small" style="padding:8px 12px; border-radius:999px; background:#eff6ff; border:1px solid #bfdbfe;">
      Attendance Approved → Draft → Agency → BU Finance → BU Head → BU Treasury
    </div>
  </div>

  <div style="height:12px"></div>

  <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:10px;">
    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:12px; background:#f9fafb;">
      <div style="font-weight:700; margin-bottom:4px;">1. Attendance Approved</div>
      <div class="small">Attendance must already be approved by BU Operation before voucher creation.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:12px; background:#f9fafb;">
      <div style="font-weight:700; margin-bottom:4px;">2. Draft Voucher</div>
      <div class="small">Agency creates payroll from approved attendance and approved overtime.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:12px; background:#f9fafb;">
      <div style="font-weight:700; margin-bottom:4px;">3. Agency Submission</div>
      <div class="small">Agency submits the draft voucher into the approval workflow.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:12px; background:#f9fafb;">
      <div style="font-weight:700; margin-bottom:4px;">4. BU Finance Review</div>
      <div class="small">BU Finance checks figures and approves the submitted payroll voucher.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:12px; background:#f9fafb;">
      <div style="font-weight:700; margin-bottom:4px;">5. BU Head Approval</div>
      <div class="small">BU Head gives final approval after BU Finance checking.</div>
    </div>

    <div style="padding:12px; border:1px solid #86efac; border-radius:12px; background:#ecfdf5;">
      <div style="font-weight:700; margin-bottom:4px;">6. BU Treasury Release</div>
      <div class="small">BU Treasury receives the approved voucher, prepares payment, and releases it.</div>
    </div>
  </div>
</div>

<div class="card" style="margin-bottom:14px;">
  <h2 style="margin-bottom:8px;">Creation Rules</h2>
  <div class="small" style="opacity:.9; line-height:1.7;">
    • One payroll voucher per agency, building, and cutoff only.<br>
    • Attendance for the selected cutoff must already be <b>approved by BU Operation</b>.<br>
    • The system uses <b>approved overtime only</b> when building payroll items.<br>
    • Payroll rates must already be saved in the <b>Payroll Rates</b> page before creating a voucher.<br>
    • Empty payroll vouchers are blocked automatically.<br>
    • Only <b>Agency</b> and <b>Admin</b> can create payroll vouchers.
  </div>
</div>

<div class="card">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; margin-bottom:12px;">
    <div>
      <h2 style="margin-bottom:6px;">Payroll Voucher List</h2>
      <div class="small" style="opacity:.85;">
        View voucher progress, current workflow stage, and next action. Click any voucher row to open it.
      </div>
    </div>

    <div class="small" style="opacity:.8;">
      Visible records are filtered by your role and assigned agency/building access.
    </div>
  </div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th class="payroll-run-id-col">ID</th>
          <th style="min-width:180px;">Agency</th>
          <th style="min-width:170px;">Building</th>
          <th style="min-width:220px;">Cutoff</th>
          <th style="min-width:150px;">System Status</th>
          <th style="min-width:210px;">Workflow Stage</th>
          <th style="min-width:220px;">Next Action</th>
        </tr>
      </thead>

      <tbody>
      <?php if (!empty($runs)): ?>
        <?php foreach ($runs as $r): ?>
          <?php
            $status = (string)($r['status'] ?? 'draft');
            $workflowStage = (string)($r['workflow_stage'] ?? $status);
            $workflowLabel = (string)($r['workflow_label'] ?? ucfirst(str_replace('_', ' ', $workflowStage)));
            $nextActionLabel = (string)($r['next_action_label'] ?? '');

            if ($nextActionLabel === '') {
              $nextActionLabel = match ($workflowStage) {
                'draft' => 'Submit by Agency',
                'agency_submitted' => 'Approve by BU Finance',
                'finance_approved' => 'Approve by BU Head',
                'bu_head_approved' => 'Release by BU Treasury',
                'operation_approved' => 'Approve by BU Finance',
                'treasury_released' => 'Completed',
                default => '—',
              };
            }

            $progressPercent = payroll_stage_percent($workflowStage);
            $voucherUrl = Response::url('/payroll/show') . '?id=' . urlencode((string)($r['id'] ?? 0));
          ?>
          <tr class="payroll-run-row" tabindex="0" role="link" data-href="<?= e($voucherUrl) ?>" aria-label="Open voucher <?= e($payrollVoucherDisplayId($r['id'] ?? 0)) ?>">
            <td data-label="ID" class="payroll-run-id-cell"><strong><?= e($payrollVoucherDisplayId($r['id'] ?? 0)) ?></strong></td>
            <td data-label="Agency"><?= e($r['agency_name'] ?? '') ?></td>
            <td data-label="Building"><?= e($r['building_name'] ?? '') ?></td>
            <td data-label="Cutoff"><?= e(($r['cutoff_start'] ?? '') . ' → ' . ($r['cutoff_end'] ?? '')) ?></td>
            <td data-label="System Status">
              <span class="badge"><?= e($status) ?></span>
            </td>
            <td data-label="Workflow Stage">
              <div style="display:grid; gap:8px;">
                <span class="<?= e(payroll_stage_badge_class($workflowStage)) ?>"><?= e($workflowLabel) ?></span>
                <div style="height:8px; background:#eef2f7; border-radius:999px; overflow:hidden;">
                  <div style="height:100%; width:<?= e((string)$progressPercent) ?>%; background:#2563eb;"></div>
                </div>
                <div class="small" style="opacity:.75;"><?= e((string)$progressPercent) ?>% workflow complete</div>
              </div>
            </td>
            <td data-label="Next Action">
              <span class="small"><?= e($nextActionLabel) ?></span>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No payroll vouchers found.</div>
            <div class="small" style="opacity:.8;">Create a payroll voucher after attendance has been approved by BU Operation.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (is_role('admin','agency')): ?>
<div class="modal-overlay" id="payrollCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Create Payroll Voucher</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/payroll/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Ready Attendance</label>
        <select class="input" id="payroll_ready_attendance_period" <?= empty($readyPayrollAttendancePeriods) ? 'disabled' : '' ?>>
          <option value="" selected><?= empty($readyPayrollAttendancePeriods) ? 'No ready attendance for payroll' : '-- Select ready attendance --' ?></option>
          <?php foreach ($readyPayrollAttendancePeriods as $periodIndex => $period): ?>
            <?php
              $periodAgencyName = (string)($period['agency_name'] ?? 'Agency');
              $periodBuildingName = (string)($period['building_name'] ?? 'Building');
              $periodStart = (string)($period['period_start'] ?? '');
              $periodEnd = (string)($period['period_end'] ?? '');
              $periodStartLabel = $periodStart !== '' ? date('M d, Y', strtotime($periodStart)) : '-';
              $periodEndLabel = $periodEnd !== '' ? date('M d, Y', strtotime($periodEnd)) : '-';
            ?>
            <option value="<?= e((string)$periodIndex) ?>">
              <?= e($periodAgencyName . ' - ' . $periodBuildingName . ' - ' . $periodStartLabel . ' to ' . $periodEndLabel) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="small" style="opacity:.8; margin-top:6px;">
          Approved attendance periods without an existing payroll voucher appear here.
        </div>

        <label>Agency</label>
        <select class="input" name="agency_id" id="payroll_create_agency_id" required <?= is_role('agency') ? 'disabled' : '' ?>>
          <option value="" <?= !is_role('agency') ? 'selected' : '' ?> disabled>-- Select Agency --</option>
          <?php foreach ($agencies as $a): ?>
            <?php
              $agencyOptionId = (int)($a['id'] ?? 0);
              $selected = $currentAgencyId > 0 && $currentAgencyId === $agencyOptionId;
            ?>
            <option value="<?= e((string)$agencyOptionId) ?>" <?= $selected ? 'selected' : '' ?>>
              <?= e($a['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <?php if (is_role('agency') && $currentAgencyId > 0): ?>
          <input type="hidden" name="agency_id" value="<?= e((string)$currentAgencyId) ?>">
          <div class="small" style="opacity:.8; margin-top:6px;">
            Your agency is preselected automatically.
          </div>
        <?php endif; ?>

        <label>Building</label>
        <select class="input" name="building_id" id="payroll_create_building_id" required>
          <option value="" selected disabled>-- Select Building --</option>
          <?php foreach ((array)($payrollBuildingOptions[$currentAgencyId] ?? []) as $buildingOption): ?>
            <option value="<?= e((string)($buildingOption['id'] ?? '')) ?>">
              <?= e($buildingOption['name'] ?? '') ?>
            </option>
          <?php endforeach; ?>
        </select>

        <div class="grid grid-2">
          <div>
            <label>Cutoff Start</label>
            <input class="input" type="date" name="cutoff_start" id="payroll_create_cutoff_start" value="<?= e($defaultCutoffStart) ?>" required>
          </div>
          <div>
            <label>Cutoff End</label>
            <input class="input" type="date" name="cutoff_end" id="payroll_create_cutoff_end" value="<?= e($defaultCutoffEnd) ?>" required>
          </div>
        </div>

        <div style="margin-top:12px; padding:12px; border:1px solid #fde68a; background:#fffbeb; border-radius:10px;">
          <div style="font-weight:700; margin-bottom:4px;">Validation before creation</div>
          <div class="small" style="opacity:.9;">
            The system will only create a payroll voucher if attendance for the selected agency, building, and cutoff is already
            <b>approved by BU Operation</b>. Duplicate payroll runs for the same agency, building, and cutoff are blocked, empty payroll results are blocked,
            and payroll rates must already be saved for the selected agency.
          </div>
        </div>

        <div style="margin-top:12px; padding:12px; border:1px solid #dbeafe; background:#eff6ff; border-radius:10px;">
          <div style="font-weight:700; margin-bottom:4px;">Workflow reminder</div>
          <div class="small" style="opacity:.9;">
            Agency creates draft voucher → Agency submission → BU Finance approval → BU Head approval → BU Treasury release
          </div>
        </div>

        <div class="small" style="opacity:.8; margin-top:10px">
          This will generate payroll items based on approved attendance, approved overtime, and the saved payroll rates for the selected agency and building.
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Create Voucher</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
(function(){
  function openModal(id){
    var overlay = document.getElementById(id);
    if(!overlay) return;
    overlay.classList.add('is-open');
    overlay.setAttribute('aria-hidden','false');
    var first = overlay.querySelector('input,select,textarea,button:not([disabled])');
    if(first) setTimeout(function(){ first.focus(); }, 0);
  }

  function closeModal(overlay){
    if(!overlay) return;
    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden','true');
  }

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      openModal(openBtn.getAttribute('data-open-modal'));
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }

    var payrollRow = e.target.closest('.payroll-run-row[data-href]');
    if(payrollRow){
      window.location.href = payrollRow.getAttribute('data-href');
      return;
    }
  });

  document.addEventListener('keydown', function(e){
    var payrollRow = e.target.closest('.payroll-run-row[data-href]');
    if(!payrollRow) return;

    if(e.key === 'Enter' || e.key === ' '){
      e.preventDefault();
      window.location.href = payrollRow.getAttribute('data-href');
    }
  });

  var payrollBuildingOptions = <?= json_encode($payrollBuildingOptions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}' ?>;
  var readyPayrollAttendancePeriods = <?= json_encode($readyPayrollAttendancePeriods, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]' ?>;
  var readyAttendanceSelect = document.getElementById('payroll_ready_attendance_period');
  var agencySelect = document.getElementById('payroll_create_agency_id');
  var buildingSelect = document.getElementById('payroll_create_building_id');
  var cutoffStartInput = document.getElementById('payroll_create_cutoff_start');
  var cutoffEndInput = document.getElementById('payroll_create_cutoff_end');

  function syncPayrollBuildingOptions(){
    if(!agencySelect || !buildingSelect) return;

    var agencyId = agencySelect.value || '';
    var options = payrollBuildingOptions[agencyId] || [];

    buildingSelect.innerHTML = '';

    var placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.disabled = true;
    placeholder.selected = true;
    placeholder.textContent = options.length ? '-- Select Building --' : 'No buildings available';
    buildingSelect.appendChild(placeholder);

    options.forEach(function(option){
      var item = document.createElement('option');
      item.value = String(option.id || '');
      item.textContent = option.name || ('Building #' + item.value);
      buildingSelect.appendChild(item);
    });

    buildingSelect.disabled = options.length === 0;
    if(options.length === 1){
      buildingSelect.value = String(options[0].id || '');
    }
  }

  if(agencySelect && buildingSelect){
    agencySelect.addEventListener('change', syncPayrollBuildingOptions);
    syncPayrollBuildingOptions();
  }

  function applyReadyPayrollAttendancePeriod(){
    if(!readyAttendanceSelect) return;

    var index = readyAttendanceSelect.value;
    if(index === '') return;

    var period = readyPayrollAttendancePeriods[Number(index)];
    if(!period) return;

    if(agencySelect){
      agencySelect.value = String(period.agency_id || '');
      syncPayrollBuildingOptions();
    }

    if(buildingSelect){
      buildingSelect.value = String(period.building_id || '');
    }

    if(cutoffStartInput){
      cutoffStartInput.value = period.period_start || '';
    }

    if(cutoffEndInput){
      cutoffEndInput.value = period.period_end || '';
    }
  }

  if(readyAttendanceSelect){
    readyAttendanceSelect.addEventListener('change', applyReadyPayrollAttendancePeriod);
    if(readyPayrollAttendancePeriods.length === 1){
      readyAttendanceSelect.value = '0';
      applyReadyPayrollAttendancePeriod();
    }
  }

})();
</script>
