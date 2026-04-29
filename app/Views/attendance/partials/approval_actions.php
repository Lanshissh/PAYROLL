<?php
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
      <button
        class="btn primary"
        type="button"
        data-open-modal="attendanceSubmitModal"
        data-attendance-submit-open
      >Submit Attendance</button>
    <?php endif; ?>

    <?php if (!empty($canApproveNow)): ?>
      <button
        class="btn primary"
        type="button"
        data-open-modal="attendanceReviewRemarksModal"
        data-attendance-review-action="<?= e(Response::url('/attendance/operation-approve')) ?>"
        data-attendance-review-agency-id="<?= e((string)($agencyId ?? '')) ?>"
        data-attendance-review-building-id="<?= e((string)($selectedBuildingId ?? '')) ?>"
        data-attendance-review-from="<?= e((string)($from ?? '')) ?>"
        data-attendance-review-to="<?= e((string)($to ?? '')) ?>"
        data-attendance-review-title="Approve Attendance"
        data-attendance-review-subtitle="Add approval remarks before sending this attendance sheet forward."
        data-attendance-review-placeholder="Add approval remarks, minimum 5 words."
        data-attendance-review-submit-label="Approve as BU Operation"
        data-attendance-review-tone="primary"
      >Approve as BU Operation</button>
    <?php endif; ?>

    <?php if (!empty($canFinalApproveNow)): ?>
      <button
        class="btn primary"
        type="button"
        data-open-modal="attendanceReviewRemarksModal"
        data-attendance-review-action="<?= e(Response::url('/attendance/bu-head-approve')) ?>"
        data-attendance-review-agency-id="<?= e((string)($agencyId ?? '')) ?>"
        data-attendance-review-building-id="<?= e((string)($selectedBuildingId ?? '')) ?>"
        data-attendance-review-from="<?= e((string)($from ?? '')) ?>"
        data-attendance-review-to="<?= e((string)($to ?? '')) ?>"
        data-attendance-review-title="Final Approve Attendance"
        data-attendance-review-subtitle="Add final approval remarks before clearing this period for payroll."
        data-attendance-review-placeholder="Add approval remarks, minimum 5 words."
        data-attendance-review-submit-label="Final Approve as BU Head"
        data-attendance-review-tone="primary"
      >Final Approve as BU Head</button>
    <?php endif; ?>

    <?php if (!empty($canRejectNow)): ?>
      <button
        class="btn danger"
        type="button"
        data-open-modal="attendanceReviewRemarksModal"
        data-attendance-review-action="<?= e(Response::url('/attendance/bu-head-reject')) ?>"
        data-attendance-review-agency-id="<?= e((string)($agencyId ?? '')) ?>"
        data-attendance-review-building-id="<?= e((string)($selectedBuildingId ?? '')) ?>"
        data-attendance-review-from="<?= e((string)($from ?? '')) ?>"
        data-attendance-review-to="<?= e((string)($to ?? '')) ?>"
        data-attendance-review-title="Reject Attendance"
        data-attendance-review-subtitle="Add rejection remarks before returning this attendance sheet to draft."
        data-attendance-review-placeholder="Add rejection remarks, minimum 5 words."
        data-attendance-review-submit-label="Reject / Return to Draft"
        data-attendance-review-tone="danger"
      >Reject / Return to Draft</button>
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
