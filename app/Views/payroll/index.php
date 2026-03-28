<?php
use App\Core\CSRF;
use App\Core\Response;

$u = current_user();
$agencies = $agencies ?? [];
$runs = $runs ?? [];

function payroll_stage_badge_class(string $stage): string {
  return match ($stage) {
    'draft' => 'badge',
    'agency_submitted' => 'badge',
    'operator_approved' => 'badge',
    'finance_approved' => 'badge',
    'bu_head_approved' => 'badge',
    'treasury_released' => 'badge success',
    default => 'badge',
  };
}
?>
<h1>Payroll</h1>

<?php if (is_role('admin','operator','agency')): ?>
  <div class="actions page-top-actions">
    <button class="btn primary" type="button" data-open-modal="payrollCreateModal">+ Create Payroll Run</button>
  </div>
<?php endif; ?>

<div class="card" style="margin-bottom:14px;">
  <h2 style="margin-bottom:8px;">Payroll Process</h2>
  <div class="small" style="margin-bottom:12px; opacity:.9;">
    Payroll follows this workflow and now depends on approved attendance before draft creation:
  </div>

  <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px;">
    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#f9fafb;">
      <div style="font-weight:700;">1. Attendance Approved</div>
      <div class="small">Attendance for the selected agency and cutoff must already be approved by Operator.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#f9fafb;">
      <div style="font-weight:700;">2. Draft Payroll Run</div>
      <div class="small">Create payroll from the approved attendance period.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#f9fafb;">
      <div style="font-weight:700;">3. Agency Submission</div>
      <div class="small">Agency submits the payroll voucher for workflow processing.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#f9fafb;">
      <div style="font-weight:700;">4. Operator Approval</div>
      <div class="small">Operator checks the payroll voucher and approves it.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#f9fafb;">
      <div style="font-weight:700;">5. Finance Approval</div>
      <div class="small">Finance reviews and approves the payroll voucher.</div>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#f9fafb;">
      <div style="font-weight:700;">6. BU Head Approval</div>
      <div class="small">BU Head gives final payroll approval before release.</div>
    </div>

    <div style="padding:12px; border:1px solid #86efac; border-radius:10px; background:#ecfdf5;">
      <div style="font-weight:700;">7. Treasury Release</div>
      <div class="small">Treasury releases the payroll and payment becomes ready.</div>
    </div>
  </div>
</div>

<div class="card">
  <div class="small" style="margin-bottom:12px; opacity:.85;">
    Workflow: Draft → Submitted by Agency → Approved by Operator → Approved by Finance → Approved by BU Head → Released by Treasury / Ready for Payment
  </div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="width:80px;">ID</th>
          <th style="min-width:180px;">Agency</th>
          <th style="min-width:180px;">Building</th>
          <th style="min-width:220px;">Cutoff</th>
          <th style="min-width:170px;">System Status</th>
          <th style="min-width:220px;">Workflow Stage</th>
          <th style="width:180px;">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php if (!empty($runs)): ?>
        <?php foreach ($runs as $r): ?>
          <?php
            $status = (string)($r['status'] ?? 'draft');
            $workflowStage = (string)($r['workflow_stage'] ?? $status);
            $workflowLabel = (string)($r['workflow_label'] ?? ucfirst(str_replace('_', ' ', $workflowStage)));
          ?>
          <tr>
            <td data-label="ID"><?= e((string)$r['id']) ?></td>
            <td data-label="Agency"><?= e($r['agency_name'] ?? '') ?></td>
            <td data-label="Building"><?= e($r['building_name'] ?? '') ?></td>
            <td data-label="Cutoff"><?= e(($r['cutoff_start'] ?? '') . ' → ' . ($r['cutoff_end'] ?? '')) ?></td>
            <td data-label="System Status">
              <span class="badge"><?= e($status) ?></span>
            </td>
            <td data-label="Workflow Stage">
              <span class="<?= e(payroll_stage_badge_class($workflowStage)) ?>"><?= e($workflowLabel) ?></span>
            </td>
            <td data-label="Actions" class="actions row-actions">
              <a class="btn" href="<?= e(Response::url('/payroll/show')) ?>?id=<?= e((string)$r['id']) ?>">View</a>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="7" style="text-align:center; padding:20px;">
            <span class="small">No payroll runs found.</span>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (is_role('admin','operator','agency')): ?>
<div class="modal-overlay" id="payrollCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Create Payroll Run</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/payroll/store')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Agency</label>
        <select class="input" name="agency_id" required>
          <option value="" disabled selected>-- Select Agency --</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>"><?= e($a['name']) ?></option>
          <?php endforeach; ?>
        </select>

        <div class="grid grid-2">
          <div>
            <label>Cutoff Start</label>
            <input class="input" type="date" name="cutoff_start" required>
          </div>
          <div>
            <label>Cutoff End</label>
            <input class="input" type="date" name="cutoff_end" required>
          </div>
        </div>

        <div style="margin-top:12px; padding:12px; border:1px solid #fde68a; background:#fffbeb; border-radius:10px;">
          <div style="font-weight:700; margin-bottom:4px;">Before creating payroll</div>
          <div class="small" style="opacity:.9;">
            Payroll can be created only if attendance for the selected agency and cutoff is already
            <b>approved by Operator</b>. If attendance is still in Draft or only Submitted by Agency,
            payroll creation will be blocked and you will be redirected to Attendance.
          </div>
        </div>

        <div class="small" style="opacity:.8; margin-top:10px">
          This creates a draft payroll voucher from approved attendance. Agency submits it, Operator approves it, Finance reviews it, BU Head gives final approval, and Treasury releases payment.
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn" type="button" data-close-modal>Cancel</button>
        <button class="btn primary" type="submit">Create</button>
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
    var first = overlay.querySelector('input,select,textarea,button');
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

    if(e.target.classList.contains('modal-overlay')){
      closeModal(e.target);
      return;
    }
  });

  document.addEventListener('keydown', function(e){
    if(e.key === 'Escape'){
      document.querySelectorAll('.modal-overlay.is-open').forEach(function(overlay){
        closeModal(overlay);
      });
    }
  });
})();
</script>