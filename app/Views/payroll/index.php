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
  .billing-run-row{
    cursor:pointer;
  }

  .billing-run-row:focus-visible{
    outline:2px solid #2563eb;
    outline-offset:-2px;
  }

  .billing-run-id-col{
    width:118px !important;
  }

  .billing-run-id-cell{
    white-space:nowrap;
    word-break:normal !important;
  }

  .billing-run-id-cell strong{
    white-space:nowrap;
  }

  .billing-top-actions{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    flex-wrap:wrap;
    margin-bottom:14px;
  }

  .billing-summary-modal .modal{
    max-width:920px;
    border-radius:20px;
  }

  .billing-summary-grid{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:14px;
  }

  .billing-summary-card{
    padding:18px;
    border:1px solid #e5e7eb;
    border-radius:16px;
    background:#fff;
    box-shadow:0 12px 26px rgba(15,23,42,.06);
    min-width:0;
  }

  .billing-summary-value{
    font-size:30px;
    font-weight:900;
    line-height:1.1;
    margin-top:8px;
  }

  .billing-help-fab{
    position:fixed;
    right:24px;
    bottom:24px;
    z-index:9000;
    width:52px;
    height:52px;
    border-radius:999px;
    border:1px solid #bfdbfe;
    background:#2563eb;
    color:#fff;
    display:grid;
    place-items:center;
    font-size:24px;
    line-height:1;
    font-weight:900;
    box-shadow:0 18px 34px rgba(37,99,235,.28);
    cursor:pointer;
    transition:transform .16s ease, box-shadow .16s ease, background .16s ease;
  }

  .billing-help-fab:hover,
  .billing-help-fab:focus-visible{
    transform:translateY(-2px);
    box-shadow:0 22px 42px rgba(37,99,235,.34);
    background:#1d4ed8;
    outline:none;
  }

  .billing-help-modal .modal{
    max-width:980px;
    border-radius:20px;
  }

  .billing-help-modal .modal-header{
    align-items:flex-start;
  }

  .billing-help-modal .modal-title{
    font-size:22px;
    font-weight:900;
  }

  .billing-help-section{
    display:grid;
    gap:12px;
  }

  .billing-help-section + .billing-help-section{
    margin-top:24px;
    padding-top:22px;
    border-top:1px solid rgba(15,23,42,.10);
  }

  .billing-workflow-chip{
    padding:8px 12px;
    border-radius:999px;
    background:#eff6ff;
    border:1px solid #bfdbfe;
  }

  .billing-workflow-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(170px,1fr));
    gap:10px;
  }

  .billing-workflow-step{
    padding:12px;
    border:1px solid #e5e7eb;
    border-radius:12px;
    background:#f9fafb;
  }

  .billing-workflow-step.is-final{
    border-color:#86efac;
    background:#ecfdf5;
  }

  .billing-rules-list{
    opacity:.9;
    line-height:1.7;
  }

  html[data-theme="dark"] .billing-workflow-chip,
  html[data-theme="dark"] .billing-workflow-step,
  html[data-theme="dark"] .billing-summary-card{
    background:#141b26 !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .billing-workflow-step.is-final{
    background:rgba(74,222,128,.14) !important;
    border-color:rgba(74,222,128,.32) !important;
  }

  html[data-theme="dark"] .billing-help-section + .billing-help-section{
    border-color:#2b3546 !important;
  }

  @media (min-width: 701px){
    .billing-run-row:hover td{
      background:var(--table-row-hover);
    }
  }

  @media (max-width: 700px){
    .billing-top-actions{
      justify-content:stretch;
    }

    .billing-top-actions .btn{
      width:100%;
      justify-content:center;
    }

    .billing-summary-grid{
      grid-template-columns:1fr;
    }

    .billing-help-fab{
      right:18px;
      bottom:18px;
    }
  }
</style>

<div class="actions page-top-actions billing-top-actions">
  <button class="btn" type="button" data-open-modal="billingSummaryModal">Billing summary</button>
  <?php if (is_role('agency')): ?>
    <button class="btn primary" type="button" data-open-modal="billingCreateModal">+ Create Billing Statement</button>
  <?php endif; ?>
</div>

<div class="modal-overlay billing-summary-modal" id="billingSummaryModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title">Billing summary</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Voucher totals and workflow progress at a glance.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close billing summary">&times;</button>
    </div>

    <div class="modal-body">
      <div class="billing-summary-grid">
        <div class="billing-summary-card">
          <div class="small" style="opacity:.8;">Total Billing Statements</div>
          <div class="billing-summary-value"><?= e((string)$totalRuns) ?></div>
          <div class="small" style="margin-top:8px;">All billing runs visible to your role.</div>
        </div>

        <div class="billing-summary-card">
          <div class="small" style="opacity:.8;">Draft</div>
          <div class="billing-summary-value"><?= e((string)$draftRuns) ?></div>
          <div class="small" style="margin-top:8px;">Waiting for agency submission.</div>
        </div>

        <div class="billing-summary-card">
          <div class="small" style="opacity:.8;">In Progress</div>
          <div class="billing-summary-value"><?= e((string)$inProgressRuns) ?></div>
          <div class="small" style="margin-top:8px;">Inside approval workflow.</div>
        </div>

        <div class="billing-summary-card">
          <div class="small" style="opacity:.8;">Released</div>
          <div class="billing-summary-value"><?= e((string)$releasedRuns) ?></div>
          <div class="small" style="margin-top:8px;">Ready for payment processing.</div>
        </div>
      </div>
    </div>
  </div>
</div>

<button class="billing-help-fab" type="button" data-open-modal="billingHelpModal" aria-label="Show billing guide" title="Billing guide">?</button>

<div class="modal-overlay billing-help-modal" id="billingHelpModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title">Billing guide</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Workflow guide and voucher creation rules in one place.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close billing guide">&times;</button>
    </div>

    <div class="modal-body">
      <div class="billing-help-section">
        <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
          <div>
            <h2 style="margin-bottom:8px;">Workflow Guide</h2>
            <div class="small" style="opacity:.9;">
              Billing statement creation depends on attendance that is already approved for billing.
            </div>
          </div>

          <div class="small billing-workflow-chip">
            Attendance Approved &rarr; Draft &rarr; Agency &rarr; BU Finance &rarr; BU Head &rarr; BU Treasury
          </div>
        </div>

        <div class="billing-workflow-grid">
          <div class="billing-workflow-step">
            <div style="font-weight:700; margin-bottom:4px;">1. Attendance Approved</div>
            <div class="small">Attendance must already be approved for billing before voucher creation.</div>
          </div>

          <div class="billing-workflow-step">
            <div style="font-weight:700; margin-bottom:4px;">2. Draft Voucher</div>
            <div class="small">Agency creates billing from approved attendance and approved overtime.</div>
          </div>

          <div class="billing-workflow-step">
            <div style="font-weight:700; margin-bottom:4px;">3. Agency Submission</div>
            <div class="small">Agency submits the draft voucher into the approval workflow.</div>
          </div>

          <div class="billing-workflow-step">
            <div style="font-weight:700; margin-bottom:4px;">4. BU Finance Review</div>
            <div class="small">BU Finance checks figures and approves the submitted billing statement.</div>
          </div>

          <div class="billing-workflow-step">
            <div style="font-weight:700; margin-bottom:4px;">5. BU Head Approval</div>
            <div class="small">BU Head gives final approval after BU Finance checking.</div>
          </div>

          <div class="billing-workflow-step is-final">
            <div style="font-weight:700; margin-bottom:4px;">6. BU Treasury Release</div>
            <div class="small">BU Treasury receives the approved voucher, prepares payment, and releases it.</div>
          </div>
        </div>
      </div>

      <div class="billing-help-section">
        <h2 style="margin-bottom:8px;">Creation Rules</h2>
        <div class="small billing-rules-list">
          &bull; One billing statement per agency, building, and cutoff only.<br>
          &bull; Attendance for the selected cutoff must already be <b>approved for billing</b>.<br>
          &bull; The system uses <b>approved overtime only</b> when building billing items.<br>
          &bull; Multipliers must already be saved in the <b>Multipliers</b> page before creating a statement.<br>
          &bull; Empty billing statements are blocked automatically.<br>
          &bull; Only <b>Agency</b> and <b>Admin</b> can create billing statements.
        </div>
      </div>
    </div>
  </div>
</div>
<div class="card">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; margin-bottom:12px;">
    <div>
      <h2 style="margin-bottom:6px;">Billing Statement List</h2>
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
          <th class="billing-run-id-col">ID</th>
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
          <tr class="billing-run-row" tabindex="0" role="link" data-href="<?= e($voucherUrl) ?>" aria-label="Open voucher <?= e($payrollVoucherDisplayId($r['id'] ?? 0)) ?>">
            <td data-label="ID" class="billing-run-id-cell"><strong><?= e($payrollVoucherDisplayId($r['id'] ?? 0)) ?></strong></td>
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
            <div style="font-weight:700; margin-bottom:6px;">No billing statements found.</div>
            <div class="small" style="opacity:.8;">Create a billing statement after attendance has been approved for billing.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (is_role('agency')): ?>
<div class="modal-overlay" id="billingCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Create Billing Statement</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/payroll/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="attendance_approval_id" id="billing_create_attendance_approval_id" value="">

        <label>Ready Attendance</label>
        <select class="input" id="billing_ready_attendance_period" <?= empty($readyPayrollAttendancePeriods) ? 'disabled' : '' ?>>
          <option value="" selected><?= empty($readyPayrollAttendancePeriods) ? 'No ready attendance for billing' : '-- Select ready attendance --' ?></option>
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
          Approved attendance periods without an existing billing voucher appear here.
        </div>

        <label>Agency</label>
        <input type="hidden" name="agency_id" id="billing_create_agency_id_hidden" value="<?= e($currentAgencyId > 0 ? (string)$currentAgencyId : '') ?>">
        <select class="input" id="billing_create_agency_id" disabled required>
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

        <div class="small" style="opacity:.8; margin-top:6px;">
          Agency is locked to the selected ready attendance.
        </div>

        <label>Building</label>
        <input type="hidden" name="building_id" id="billing_create_building_id_hidden" value="">
        <select class="input" id="billing_create_building_id" disabled required>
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
            <input type="hidden" name="cutoff_start" id="billing_create_cutoff_start_hidden" value="">
            <input class="input" type="date" id="billing_create_cutoff_start" value="<?= e($defaultCutoffStart) ?>" disabled required>
          </div>
          <div>
            <label>Cutoff End</label>
            <input type="hidden" name="cutoff_end" id="billing_create_cutoff_end_hidden" value="">
            <input class="input" type="date" id="billing_create_cutoff_end" value="<?= e($defaultCutoffEnd) ?>" disabled required>
          </div>
        </div>

        <div style="margin-top:12px; padding:12px; border:1px solid #fde68a; background:#fffbeb; border-radius:10px;">
          <div style="font-weight:700; margin-bottom:4px;">Validation before creation</div>
          <div class="small" style="opacity:.9;">
            The system will only create a billing voucher if attendance for the selected agency, building, and cutoff is already
            <b>approved for billing</b>. Duplicate billing runs for the same agency, building, and cutoff are blocked, empty billing results are blocked,
            pending overtime, reliever, and change day-off requests must be cleared, and billing rates must already be saved for the selected agency.
          </div>
        </div>

        <div style="margin-top:12px; padding:12px; border:1px solid #dbeafe; background:#eff6ff; border-radius:10px;">
          <div style="font-weight:700; margin-bottom:4px;">Workflow reminder</div>
          <div class="small" style="opacity:.9;">
            Agency creates draft voucher → Agency submission → BU Finance approval → BU Head approval → BU Treasury release
          </div>
        </div>

        <div class="small" style="opacity:.8; margin-top:10px">
          This will generate billing items based on approved attendance, approved overtime, approved reliever/day-off schedule changes, and the saved billing rates for the selected agency and building.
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

    var billingRow = e.target.closest('.billing-run-row[data-href]');
    if(billingRow){
      window.location.href = billingRow.getAttribute('data-href');
      return;
    }
  });

  document.addEventListener('keydown', function(e){
    var billingRow = e.target.closest('.billing-run-row[data-href]');
    if(!billingRow) return;

    if(e.key === 'Enter' || e.key === ' '){
      e.preventDefault();
      window.location.href = billingRow.getAttribute('data-href');
    }
  });

  var billingBuildingOptions = <?= json_encode($payrollBuildingOptions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}' ?>;
  var readyBillingAttendancePeriods = <?= json_encode($readyPayrollAttendancePeriods, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]' ?>;
  var readyAttendanceSelect = document.getElementById('billing_ready_attendance_period');
  var attendanceApprovalHiddenInput = document.getElementById('billing_create_attendance_approval_id');
  var agencySelect = document.getElementById('billing_create_agency_id');
  var agencyHiddenInput = document.getElementById('billing_create_agency_id_hidden');
  var buildingSelect = document.getElementById('billing_create_building_id');
  var buildingHiddenInput = document.getElementById('billing_create_building_id_hidden');
  var cutoffStartInput = document.getElementById('billing_create_cutoff_start');
  var cutoffStartHiddenInput = document.getElementById('billing_create_cutoff_start_hidden');
  var cutoffEndInput = document.getElementById('billing_create_cutoff_end');
  var cutoffEndHiddenInput = document.getElementById('billing_create_cutoff_end_hidden');
  var createVoucherButton = document.querySelector('#billingCreateModal .modal-actions button[type="submit"]');

  function syncBillingBuildingOptions(){
    if(!agencySelect || !buildingSelect) return;

    var agencyId = agencySelect.value || '';
    var options = billingBuildingOptions[agencyId] || [];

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

    if(options.length === 1){
      buildingSelect.value = String(options[0].id || '');
    }
    buildingSelect.disabled = true;
  }

  if(agencySelect && buildingSelect){
    syncBillingBuildingOptions();
  }

  function setCreateVoucherEnabled(enabled){
    if(createVoucherButton){
      createVoucherButton.disabled = !enabled;
    }
  }

  function clearReadyBillingAttendancePeriod(){
    if(attendanceApprovalHiddenInput) attendanceApprovalHiddenInput.value = '';
    if(agencyHiddenInput) agencyHiddenInput.value = '';
    if(buildingHiddenInput) buildingHiddenInput.value = '';
    if(cutoffStartHiddenInput) cutoffStartHiddenInput.value = '';
    if(cutoffEndHiddenInput) cutoffEndHiddenInput.value = '';
    setCreateVoucherEnabled(false);
  }

  function applyReadyBillingAttendancePeriod(){
    if(!readyAttendanceSelect) return;

    var index = readyAttendanceSelect.value;
    if(index === ''){
      clearReadyBillingAttendancePeriod();
      return;
    }

    var period = readyBillingAttendancePeriods[Number(index)];
    if(!period){
      clearReadyBillingAttendancePeriod();
      return;
    }

    if(attendanceApprovalHiddenInput){
      attendanceApprovalHiddenInput.value = String(period.approval_id || '');
    }

    if(agencySelect){
      agencySelect.value = String(period.agency_id || '');
      syncBillingBuildingOptions();
    }
    if(agencyHiddenInput){
      agencyHiddenInput.value = String(period.agency_id || '');
    }

    if(buildingSelect){
      buildingSelect.value = String(period.building_id || '');
    }
    if(buildingHiddenInput){
      buildingHiddenInput.value = String(period.building_id || '');
    }

    if(cutoffStartInput){
      cutoffStartInput.value = period.period_start || '';
    }
    if(cutoffStartHiddenInput){
      cutoffStartHiddenInput.value = period.period_start || '';
    }

    if(cutoffEndInput){
      cutoffEndInput.value = period.period_end || '';
    }
    if(cutoffEndHiddenInput){
      cutoffEndHiddenInput.value = period.period_end || '';
    }

    setCreateVoucherEnabled(Boolean(
      period.agency_id &&
      period.building_id &&
      period.period_start &&
      period.period_end &&
      period.approval_id
    ));
  }

  clearReadyBillingAttendancePeriod();
  if(readyAttendanceSelect){
    readyAttendanceSelect.addEventListener('change', applyReadyBillingAttendancePeriod);
    if(readyBillingAttendancePeriods.length === 1){
      readyAttendanceSelect.value = '0';
      applyReadyBillingAttendancePeriod();
    }
  }

})();
</script>
