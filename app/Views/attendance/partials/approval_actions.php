<?php
use App\Core\CSRF;
use App\Core\Response;

$attendanceSummary = $attendanceSummary ?? [];
$fmtHours = $fmtHours ?? static function (int $minutes): string {
  return number_format($minutes / 60, 2);
};
?>
<div class="attendance-section-title">
  <div>
    <h2 style="margin:0 0 6px;">Attendance Approval Actions</h2>
    <div class="small">Selected period summary for attendance approval workflow.</div>
  </div>
  <div class="actions" style="justify-content:flex-end;">
    <?php if (!empty($canSubmitNow)): ?>
      <form method="post" action="<?= e(Response::url('/attendance/submit')) ?>" data-confirm="Submit attendance to BU Operation?">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">
        <input type="hidden" name="from" value="<?= e((string)($from ?? '')) ?>">
        <input type="hidden" name="to" value="<?= e((string)($to ?? '')) ?>">
        <input type="hidden" name="return_to" value="attendance">
        <button class="btn primary" type="submit">Submit Attendance</button>
      </form>
    <?php endif; ?>

    <?php if (!empty($canApproveNow)): ?>
      <form method="post" action="<?= e(Response::url('/attendance/operator-approve')) ?>" data-confirm="Approve attendance as BU Operation?" style="display:grid; gap:8px; min-width:260px;">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">
        <input type="hidden" name="from" value="<?= e((string)($from ?? '')) ?>">
        <input type="hidden" name="to" value="<?= e((string)($to ?? '')) ?>">
        <input type="hidden" name="return_to" value="attendance">
        <textarea class="input" name="remarks" rows="2" placeholder="Add approval remarks, minimum 5 words." required></textarea>
        <button class="btn primary" type="submit">Approve as BU Operation</button>
      </form>
    <?php endif; ?>

    <?php if (!empty($canFinalApproveNow)): ?>
      <form method="post" action="<?= e(Response::url('/attendance/bu-head-approve')) ?>" data-confirm="Final approve attendance as BU Head?" style="display:grid; gap:8px; min-width:260px;">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">
        <input type="hidden" name="from" value="<?= e((string)($from ?? '')) ?>">
        <input type="hidden" name="to" value="<?= e((string)($to ?? '')) ?>">
        <input type="hidden" name="return_to" value="attendance">
        <textarea class="input" name="remarks" rows="2" placeholder="Add approval remarks, minimum 5 words." required></textarea>
        <button class="btn primary" type="submit">Final Approve as BU Head</button>
      </form>
    <?php endif; ?>

    <?php if (!empty($canRejectNow)): ?>
      <form method="post" action="<?= e(Response::url('/attendance/bu-head-reject')) ?>" data-confirm="Reject attendance and return it to draft for agency correction?" style="display:grid; gap:8px; min-width:260px;">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="agency_id" value="<?= e((string)($agencyId ?? '')) ?>">
        <input type="hidden" name="from" value="<?= e((string)($from ?? '')) ?>">
        <input type="hidden" name="to" value="<?= e((string)($to ?? '')) ?>">
        <input type="hidden" name="return_to" value="attendance">
        <textarea class="input" name="remarks" rows="2" placeholder="Add rejection remarks, minimum 5 words." required></textarea>
        <button class="btn danger" type="submit">Reject / Return to Draft</button>
      </form>
    <?php endif; ?>

    <?php if (empty($canSubmitNow) && empty($canApproveNow) && empty($canFinalApproveNow) && empty($canRejectNow)): ?>
      <span class="small" style="opacity:.85;">No attendance workflow action available for your role at this stage.</span>
    <?php endif; ?>
  </div>
</div>

<div class="attendance-period-bar" style="margin-bottom:12px;">
  <div>
    <div class="small">Selected Agency</div>
    <div style="font-weight:800; margin-top:2px;"><?= e($selectedAgencyName ?? '-') ?></div>
  </div>
  <div>
    <div class="small">Selected Period</div>
    <div style="font-weight:800; margin-top:2px;"><?= e($periodLabel ?? 'No period selected') ?></div>
  </div>
  <div>
    <div class="small">Workflow Stage</div>
    <div style="font-weight:800; margin-top:2px;"><?= e($attendanceWorkflowLabel ?? 'Draft') ?></div>
  </div>
</div>

<div class="attendance-metric-grid">
  <div class="attendance-metric-card">
    <div class="small">Timesheets</div>
    <strong><?= e((string)($attendanceSummary['rows_count'] ?? 0)) ?></strong>
  </div>

  <div class="attendance-metric-card">
    <div class="small">Employees</div>
    <strong><?= e((string)($attendanceSummary['employees_count'] ?? 0)) ?></strong>
  </div>

  <div class="attendance-metric-card">
    <div class="small">Worked Hours</div>
    <strong><?= e($fmtHours((int)($attendanceSummary['total_minutes_worked'] ?? 0))) ?></strong>
  </div>

  <div class="attendance-metric-card">
    <div class="small">Late Minutes</div>
    <strong><?= e((string)($attendanceSummary['total_minutes_late'] ?? 0)) ?></strong>
  </div>

  <div class="attendance-metric-card">
    <div class="small">UT Minutes</div>
    <strong><?= e((string)($attendanceSummary['total_minutes_ut'] ?? 0)) ?></strong>
  </div>

  <div class="attendance-metric-card">
    <div class="small">OT Minutes</div>
    <strong><?= e((string)($attendanceSummary['total_minutes_ot'] ?? 0)) ?></strong>
  </div>
</div>
