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

  .payroll-top-actions{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    flex-wrap:wrap;
    margin-bottom:14px;
  }

  .payroll-summary-modal .modal{
    max-width:920px;
    border-radius:20px;
  }

  .payroll-summary-grid{
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:14px;
  }

  .payroll-summary-card{
    padding:18px;
    border:1px solid #e5e7eb;
    border-radius:16px;
    background:#fff;
    box-shadow:0 12px 26px rgba(15,23,42,.06);
    min-width:0;
  }

  .payroll-summary-value{
    font-size:30px;
    font-weight:900;
    line-height:1.1;
    margin-top:8px;
  }

  .payroll-help-fab{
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

  .payroll-help-fab:hover,
  .payroll-help-fab:focus-visible{
    transform:translateY(-2px);
    box-shadow:0 22px 42px rgba(37,99,235,.34);
    background:#1d4ed8;
    outline:none;
  }

  .payroll-help-modal .modal{
    max-width:980px;
    border-radius:20px;
  }

  .payroll-help-modal .modal-header{
    align-items:flex-start;
  }

  .payroll-help-modal .modal-title{
    font-size:22px;
    font-weight:900;
  }

  .payroll-help-section{
    display:grid;
    gap:12px;
  }

  .payroll-help-section + .payroll-help-section{
    margin-top:24px;
    padding-top:22px;
    border-top:1px solid rgba(15,23,42,.10);
  }

  .payroll-workflow-chip{
    padding:8px 12px;
    border-radius:999px;
    background:#eff6ff;
    border:1px solid #bfdbfe;
  }

  .payroll-workflow-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(170px,1fr));
    gap:10px;
  }

  .payroll-workflow-step{
    padding:12px;
    border:1px solid #e5e7eb;
    border-radius:12px;
    background:#f9fafb;
  }

  .payroll-workflow-step.is-final{
    border-color:#86efac;
    background:#ecfdf5;
  }

  .payroll-rules-list{
    opacity:.9;
    line-height:1.7;
  }

  html[data-theme="dark"] .payroll-workflow-chip,
  html[data-theme="dark"] .payroll-workflow-step,
  html[data-theme="dark"] .payroll-summary-card{
    background:#141b26 !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .payroll-workflow-step.is-final{
    background:rgba(74,222,128,.14) !important;
    border-color:rgba(74,222,128,.32) !important;
  }

  html[data-theme="dark"] .payroll-help-section + .payroll-help-section{
    border-color:#2b3546 !important;
  }

  @media (min-width: 701px){
    .payroll-run-row:hover td{
      background:var(--table-row-hover);
    }
  }

  @media (max-width: 700px){
    .payroll-top-actions{
      justify-content:stretch;
    }

    .payroll-top-actions .btn{
      width:100%;
      justify-content:center;
    }

    .payroll-summary-grid{
      grid-template-columns:1fr;
    }

    .payroll-help-fab{
      right:18px;
      bottom:18px;
    }
  }
</style>

<div class="actions page-top-actions payroll-top-actions">
  <button class="btn" type="button" data-open-modal="payrollSummaryModal">Payroll summary</button>
  <?php if (is_role('admin','agency')): ?>
    <button class="btn primary" type="button" data-open-modal="payrollCreateModal">+ Create Payroll Voucher</button>
  <?php endif; ?>
</div>

<div class="modal-overlay payroll-summary-modal" id="payrollSummaryModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title">Payroll summary</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Voucher totals and workflow progress at a glance.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close payroll summary">&times;</button>
    </div>

    <div class="modal-body">
      <div class="payroll-summary-grid">
        <div class="payroll-summary-card">
          <div class="small" style="opacity:.8;">Total Payroll Vouchers</div>
          <div class="payroll-summary-value"><?= e((string)$totalRuns) ?></div>
          <div class="small" style="margin-top:8px;">All payroll runs visible to your role.</div>
        </div>

        <div class="payroll-summary-card">
          <div class="small" style="opacity:.8;">Draft</div>
          <div class="payroll-summary-value"><?= e((string)$draftRuns) ?></div>
          <div class="small" style="margin-top:8px;">Waiting for agency submission.</div>
        </div>

        <div class="payroll-summary-card">
          <div class="small" style="opacity:.8;">In Progress</div>
          <div class="payroll-summary-value"><?= e((string)$inProgressRuns) ?></div>
          <div class="small" style="margin-top:8px;">Inside approval workflow.</div>
        </div>

        <div class="payroll-summary-card">
          <div class="small" style="opacity:.8;">Released</div>
          <div class="payroll-summary-value"><?= e((string)$releasedRuns) ?></div>
          <div class="small" style="margin-top:8px;">Ready for payment / payslip access.</div>
        </div>
      </div>
    </div>
  </div>
</div>

<button class="payroll-help-fab" type="button" data-open-modal="payrollHelpModal" aria-label="Show payroll guide" title="Payroll guide">?</button>

<div class="modal-overlay payroll-help-modal" id="payrollHelpModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title">Payroll guide</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Workflow guide and voucher creation rules in one place.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close payroll guide">&times;</button>
    </div>

    <div class="modal-body">
      <div class="payroll-help-section">
        <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
          <div>
            <h2 style="margin-bottom:8px;">Workflow Guide</h2>
            <div class="small" style="opacity:.9;">
              Payroll voucher creation depends on attendance that is already approved for payroll.
            </div>
          </div>

          <div class="small payroll-workflow-chip">
            Attendance Approved &rarr; Draft &rarr; Agency &rarr; BU Finance &rarr; BU Head &rarr; BU Treasury
          </div>
        </div>

        <div class="payroll-workflow-grid">
          <div class="payroll-workflow-step">
            <div style="font-weight:700; margin-bottom:4px;">1. Attendance Approved</div>
            <div class="small">Attendance must already be approved for payroll before voucher creation.</div>
          </div>

          <div class="payroll-workflow-step">
            <div style="font-weight:700; margin-bottom:4px;">2. Draft Voucher</div>
            <div class="small">Agency creates payroll from approved attendance and approved overtime.</div>
          </div>

          <div class="payroll-workflow-step">
            <div style="font-weight:700; margin-bottom:4px;">3. Agency Submission</div>
            <div class="small">Agency submits the draft voucher into the approval workflow.</div>
          </div>

          <div class="payroll-workflow-step">
            <div style="font-weight:700; margin-bottom:4px;">4. BU Finance Review</div>
            <div class="small">BU Finance checks figures and approves the submitted payroll voucher.</div>
          </div>

          <div class="payroll-workflow-step">
            <div style="font-weight:700; margin-bottom:4px;">5. BU Head Approval</div>
            <div class="small">BU Head gives final approval after BU Finance checking.</div>
          </div>

          <div class="payroll-workflow-step is-final">
            <div style="font-weight:700; margin-bottom:4px;">6. BU Treasury Release</div>
            <div class="small">BU Treasury receives the approved voucher, prepares payment, and releases it.</div>
          </div>
        </div>
      </div>

      <div class="payroll-help-section">
        <h2 style="margin-bottom:8px;">Creation Rules</h2>
        <div class="small payroll-rules-list">
          &bull; One payroll voucher per agency, building, and cutoff only.<br>
          &bull; Attendance for the selected cutoff must already be <b>approved for payroll</b>.<br>
          &bull; The system uses <b>approved overtime only</b> when building payroll items.<br>
          &bull; Payroll rates must already be saved in the <b>Payroll Rates</b> page before creating a voucher.<br>
          &bull; Empty payroll vouchers are blocked automatically.<br>
          &bull; Only <b>Agency</b> and <b>Admin</b> can create payroll vouchers.
        </div>
      </div>
    </div>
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
            <div class="small" style="opacity:.8;">Create a payroll voucher after attendance has been approved for payroll.</div>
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
        <input type="hidden" name="attendance_approval_id" id="payroll_create_attendance_approval_id" value="">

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
        <input type="hidden" name="agency_id" id="payroll_create_agency_id_hidden" value="<?= e($currentAgencyId > 0 ? (string)$currentAgencyId : '') ?>">
        <select class="input" id="payroll_create_agency_id" disabled required>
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
        <input type="hidden" name="building_id" id="payroll_create_building_id_hidden" value="">
        <select class="input" id="payroll_create_building_id" disabled required>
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
            <input type="hidden" name="cutoff_start" id="payroll_create_cutoff_start_hidden" value="">
            <input class="input" type="date" id="payroll_create_cutoff_start" value="<?= e($defaultCutoffStart) ?>" disabled required>
          </div>
          <div>
            <label>Cutoff End</label>
            <input type="hidden" name="cutoff_end" id="payroll_create_cutoff_end_hidden" value="">
            <input class="input" type="date" id="payroll_create_cutoff_end" value="<?= e($defaultCutoffEnd) ?>" disabled required>
          </div>
        </div>

        <div style="margin-top:12px; padding:12px; border:1px solid #fde68a; background:#fffbeb; border-radius:10px;">
          <div style="font-weight:700; margin-bottom:4px;">Validation before creation</div>
          <div class="small" style="opacity:.9;">
            The system will only create a payroll voucher if attendance for the selected agency, building, and cutoff is already
            <b>approved for payroll</b>. Duplicate payroll runs for the same agency, building, and cutoff are blocked, empty payroll results are blocked,
            pending overtime, reliever, and change day-off requests must be cleared, and payroll rates must already be saved for the selected agency.
          </div>
        </div>

        <div style="margin-top:12px; padding:12px; border:1px solid #dbeafe; background:#eff6ff; border-radius:10px;">
          <div style="font-weight:700; margin-bottom:4px;">Workflow reminder</div>
          <div class="small" style="opacity:.9;">
            Agency creates draft voucher → Agency submission → BU Finance approval → BU Head approval → BU Treasury release
          </div>
        </div>

        <div class="small" style="opacity:.8; margin-top:10px">
          This will generate payroll items based on approved attendance, approved overtime, approved reliever/day-off schedule changes, and the saved payroll rates for the selected agency and building.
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
  var attendanceApprovalHiddenInput = document.getElementById('payroll_create_attendance_approval_id');
  var agencySelect = document.getElementById('payroll_create_agency_id');
  var agencyHiddenInput = document.getElementById('payroll_create_agency_id_hidden');
  var buildingSelect = document.getElementById('payroll_create_building_id');
  var buildingHiddenInput = document.getElementById('payroll_create_building_id_hidden');
  var cutoffStartInput = document.getElementById('payroll_create_cutoff_start');
  var cutoffStartHiddenInput = document.getElementById('payroll_create_cutoff_start_hidden');
  var cutoffEndInput = document.getElementById('payroll_create_cutoff_end');
  var cutoffEndHiddenInput = document.getElementById('payroll_create_cutoff_end_hidden');
  var createVoucherButton = document.querySelector('#payrollCreateModal .modal-actions button[type="submit"]');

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

    if(options.length === 1){
      buildingSelect.value = String(options[0].id || '');
    }
    buildingSelect.disabled = true;
  }

  if(agencySelect && buildingSelect){
    syncPayrollBuildingOptions();
  }

  function setCreateVoucherEnabled(enabled){
    if(createVoucherButton){
      createVoucherButton.disabled = !enabled;
    }
  }

  function clearReadyPayrollAttendancePeriod(){
    if(attendanceApprovalHiddenInput) attendanceApprovalHiddenInput.value = '';
    if(agencyHiddenInput) agencyHiddenInput.value = '';
    if(buildingHiddenInput) buildingHiddenInput.value = '';
    if(cutoffStartHiddenInput) cutoffStartHiddenInput.value = '';
    if(cutoffEndHiddenInput) cutoffEndHiddenInput.value = '';
    setCreateVoucherEnabled(false);
  }

  function applyReadyPayrollAttendancePeriod(){
    if(!readyAttendanceSelect) return;

    var index = readyAttendanceSelect.value;
    if(index === ''){
      clearReadyPayrollAttendancePeriod();
      return;
    }

    var period = readyPayrollAttendancePeriods[Number(index)];
    if(!period){
      clearReadyPayrollAttendancePeriod();
      return;
    }

    if(attendanceApprovalHiddenInput){
      attendanceApprovalHiddenInput.value = String(period.approval_id || '');
    }

    if(agencySelect){
      agencySelect.value = String(period.agency_id || '');
      syncPayrollBuildingOptions();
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

  clearReadyPayrollAttendancePeriod();
  if(readyAttendanceSelect){
    readyAttendanceSelect.addEventListener('change', applyReadyPayrollAttendancePeriod);
    if(readyPayrollAttendancePeriods.length === 1){
      readyAttendanceSelect.value = '0';
      applyReadyPayrollAttendancePeriod();
    }
  }

})();
</script>
