<?php
use App\Core\CSRF;
use App\Core\Response;

$rateProfiles = isset($rateProfiles) && is_array($rateProfiles) ? $rateProfiles : [];
$inactiveRateProfiles = isset($inactiveRateProfiles) && is_array($inactiveRateProfiles) ? $inactiveRateProfiles : [];
$rateRequests = isset($rateRequests) && is_array($rateRequests) ? $rateRequests : [];
$rateSettings = (isset($rateSettings) && is_array($rateSettings)) ? $rateSettings : null;
$isAgencyView = (isset($isAgencyView) && $isAgencyView) || (function_exists('is_role') && is_role('agency'));
$canInputRates = function_exists('is_role') && is_role('finance');
$canApproveRates = function_exists('is_role') && is_role('finance_supervisor');
$rateStatusFilter = strtolower(trim((string)($rateStatusFilter ?? 'all')));
if (!in_array($rateStatusFilter, ['all', 'active', 'pending', 'rejected', 'inactive'], true)) {
  $rateStatusFilter = 'all';
}
$showRateActive = in_array($rateStatusFilter, ['all', 'active'], true);
$showRateInactive = !$isAgencyView && in_array($rateStatusFilter, ['all', 'inactive'], true);
$showRateRequests = !$isAgencyView && in_array($rateStatusFilter, ['all', 'pending', 'rejected'], true);

if (!function_exists('rate_value')) {
  function rate_value(?array $rateSettings, string $field): string {
    if ($rateSettings === null || !array_key_exists($field, $rateSettings) || $rateSettings[$field] === null) {
      return '';
    }
    return (string)$rateSettings[$field];
  }
}

if (!function_exists('rate_request_action_label')) {
  function rate_request_action_label(string $action): string {
    return match ($action) {
      'create' => 'New Profile',
      'update' => 'Update',
      'delete', 'inactive' => 'Inactive',
      default => ucwords(str_replace('_', ' ', $action)),
    };
  }
}

if (!function_exists('rate_status_label')) {
  function rate_status_label(string $status): string {
    return ucwords(str_replace(['_', '-'], ' ', $status !== '' ? $status : 'pending'));
  }
}
?>
<style>
  .rate-actions-col{
    width:240px;
    text-align:center;
  }

  .rate-actions-cell{
    white-space:nowrap;
  }

  .rate-actions-cell .row-actions{
    justify-content:center;
    gap:6px;
    flex-wrap:wrap;
  }

  .rate-actions-cell form{
    margin:0;
  }

  .rate-actions-cell .btn{
    min-width:78px;
    min-height:34px;
    padding:0 8px;
    white-space:nowrap;
  }

  .status-badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-height:28px;
    padding:0 10px;
    border-radius:999px;
    font-weight:800;
    font-size:12px;
    border:1px solid #dbeafe;
    background:#eff6ff;
    color:#1d4ed8;
  }

  .status-approved{
    border-color:#bbf7d0;
    background:#f0fdf4;
    color:#15803d;
  }

  .status-rejected{
    border-color:#fecaca;
    background:#fff5f5;
    color:#b91c1c;
  }

  .status-pending{
    border-color:#fde68a;
    background:#fffbeb;
    color:#b45309;
  }

  .status-inactive{
    border-color:#cbd5e1;
    background:#f8fafc;
    color:#64748b;
  }

  .rate-rejection-note{
    display:block;
    margin-top:6px;
    max-width:260px;
    color:#991b1b;
    font-size:12px;
    line-height:1.45;
    white-space:normal;
  }

  .rate-rejection-note strong{
    display:block;
    margin-bottom:2px;
  }

  .card-pagination{
    display:flex;
    align-items:center;
    justify-content:flex-end;
    gap:10px;
    padding-top:12px;
    flex-wrap:wrap;
  }

  .card-pagination .btn{
    min-width:78px;
    min-height:34px;
    padding:0 12px;
  }

  .card-pagination .btn:disabled{
    opacity:.48;
    cursor:not-allowed;
    transform:none;
  }

  .card-pagination-status{
    color:#64748b;
    font-size:13px;
    font-weight:700;
  }

  .approval-workflow{
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:10px;
    margin:0 0 14px;
  }

  .approval-step{
    border:1px solid #dbeafe;
    background:#f8fbff;
    border-radius:8px;
    padding:12px 14px;
  }

  .approval-step strong{
    display:block;
    margin-bottom:4px;
  }

  .rate-help-fab{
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

  .rate-help-fab:hover,
  .rate-help-fab:focus-visible{
    transform:translateY(-2px);
    box-shadow:0 22px 42px rgba(37,99,235,.34);
    background:#1d4ed8;
    outline:none;
  }

  .rate-guide-modal .modal{
    max-width:980px;
    border-radius:20px;
  }

  .rate-guide-modal .modal-header{
    align-items:flex-start;
  }

  .rate-guide-modal .modal-title{
    font-size:22px;
    font-weight:900;
  }

  .rate-guide-section{
    display:grid;
    gap:12px;
  }

  .rate-guide-chip{
    padding:8px 12px;
    border-radius:999px;
    background:#eff6ff;
    border:1px solid #bfdbfe;
  }

  .rate-guide-modal .approval-workflow{
    margin-bottom:0;
  }

  html[data-theme="dark"] .rate-guide-chip,
  html[data-theme="dark"] .approval-step{
    background:#141b26 !important;
    border-color:#2b3546 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .rate-guide-section + .rate-guide-section{
    border-color:#2b3546 !important;
  }

  @media (max-width: 720px){
    .approval-workflow{
      grid-template-columns:1fr;
    }

    .rate-help-fab{
      right:18px;
      bottom:18px;
    }

    .rate-actions-cell .row-actions{
      justify-content:flex-start;
    }

    .rate-actions-cell .btn,
    .rate-actions-cell form{
      width:100%;
    }
  }
</style>

<div class="modal-overlay" id="rateFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="rateFilterTitle" data-modal-static="false">
  <div class="modal" tabindex="-1" style="max-width:560px;">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="rateFilterTitle">Filter Multipliers</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Show active, pending, rejected, or inactive multiplier records.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close multiplier filters">&times;</button>
    </div>

    <form method="get" action="<?= e(Response::url('/rates')) ?>">
      <div class="modal-body">
        <label>Status</label>
        <select class="input" name="status">
          <option value="all" <?= $rateStatusFilter === 'all' ? 'selected' : '' ?>>All records</option>
          <option value="active" <?= $rateStatusFilter === 'active' ? 'selected' : '' ?>>Active only</option>
          <?php if (!$isAgencyView): ?>
            <option value="pending" <?= $rateStatusFilter === 'pending' ? 'selected' : '' ?>>Pending approval</option>
            <option value="rejected" <?= $rateStatusFilter === 'rejected' ? 'selected' : '' ?>>Rejected requests</option>
            <option value="inactive" <?= $rateStatusFilter === 'inactive' ? 'selected' : '' ?>>Inactive history</option>
          <?php endif; ?>
        </select>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Apply Filter</button>
        <?php if ($rateStatusFilter !== 'all'): ?>
          <a class="btn" href="<?= e(Response::url('/rates')) ?>">Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php if (!$isAgencyView): ?>
<button class="rate-help-fab" type="button" data-open-modal="rateGuideModal" aria-label="Show rate multiplier guide" title="Rate multiplier guide">?</button>

<div class="modal-overlay rate-guide-modal" id="rateGuideModal" role="dialog" aria-modal="true" aria-hidden="true" data-modal-static="false">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <div>
        <h3 class="modal-title">Rate Multipliers</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Finance submits multiplier changes. BU Head approval applies them to payroll.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close rate multiplier guide">&times;</button>
    </div>

    <div class="modal-body">
      <div class="rate-guide-section">
        <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
          <div>
            <h2 style="margin-bottom:8px;">Rate Multipliers</h2>
            <div class="small" style="opacity:.9;">
              Finance submits multiplier changes. BU Head approval applies them to payroll.
            </div>
          </div>

          <div class="small rate-guide-chip">
            Finance Input + BU Head Approval
          </div>
        </div>

        <div class="approval-workflow" aria-label="Multiplier approval workflow">
          <div class="approval-step">
            <strong>1. Finance Input</strong>
            <span class="small">Create, update, or inactive request.</span>
          </div>
          <div class="approval-step">
            <strong>2. BU Head Review</strong>
            <span class="small">Approve or reject pending request.</span>
          </div>
          <div class="approval-step">
            <strong>3. Active Multiplier</strong>
            <span class="small">Approved multiplier is applied to payroll.</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($canInputRates): ?>
  <div class="actions page-top-actions">
    <button class="btn primary" id="tourAddRateBtn" type="button" data-open-modal="rateCreateModal">+ Add Multiplier</button>
  </div>
<?php endif; ?>

<?php if ($showRateActive): ?>
<div class="card">
  <h2 style="margin-bottom:12px;">Active Multipliers</h2>
  <div class="table-wrap" id="tourRatesTable">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:160px;">Name</th>
          <th style="min-width:100px;">Regular</th>
          <th style="min-width:100px;">OT</th>
          <th style="min-width:100px;">Holiday</th>
          <th style="min-width:100px;">Sunday</th>
          <th style="min-width:100px;">ND</th>
          <th style="min-width:110px;">Status</th>
          <th class="rate-actions-col" style="text-align:center;">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($rateProfiles)): ?>
        <?php foreach ($rateProfiles as $profile): ?>
          <?php $profile = is_array($profile) ? $profile : []; ?>
          <tr>
            <td data-label="Name"><strong><?= e((string)($profile['name'] ?? '')) ?></strong></td>
            <td data-label="Regular"><?= e((string)($profile['regular'] ?? '')) ?></td>
            <td data-label="OT"><?= e((string)($profile['regular_ot'] ?? '')) ?></td>
            <td data-label="Holiday"><?= e((string)($profile['holiday'] ?? '')) ?></td>
            <td data-label="Sunday"><?= e((string)($profile['sunday'] ?? '')) ?></td>
            <td data-label="ND"><?= e((string)($profile['ot_night_diff'] ?? '')) ?></td>
            <td data-label="Status"><span class="status-badge status-approved">Active</span></td>
            <td data-label="Actions" class="rate-actions-cell">
              <?php if ($canInputRates): ?>
                <div class="actions row-actions">
                  <button
                    class="btn tour-edit-btn"
                    type="button"
                    data-open-modal="rateEditModal"
                    data-id="<?= e((string)($profile['id'] ?? '')) ?>"
                    data-name="<?= e((string)($profile['name'] ?? '')) ?>"
                    data-description="<?= e((string)($profile['description'] ?? '')) ?>"
                    data-regular="<?= e((string)($profile['regular'] ?? '')) ?>"
                    data-regular-ot="<?= e((string)($profile['regular_ot'] ?? '')) ?>"
                    data-holiday="<?= e((string)($profile['holiday'] ?? '')) ?>"
                    data-holiday-ot="<?= e((string)($profile['holiday_ot'] ?? '')) ?>"
                    data-special-holiday="<?= e((string)($profile['special_holiday'] ?? '')) ?>"
                    data-special-holiday-ot="<?= e((string)($profile['special_holiday_ot'] ?? '')) ?>"
                    data-sunday="<?= e((string)($profile['sunday'] ?? '')) ?>"
                    data-sunday-ot="<?= e((string)($profile['sunday_ot'] ?? '')) ?>"
                    data-ot-night-diff="<?= e((string)($profile['ot_night_diff'] ?? '')) ?>"
                  >Edit</button>

                  <form method="post" action="<?= e(Response::url('/rates/inactive')) ?>" data-confirm="Submit inactive request for BU Head approval?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)($profile['id'] ?? '')) ?>">
                    <button class="btn danger" type="submit">Inactive</button>
                  </form>
                </div>
              <?php else: ?>
                <span class="small">View only</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="8" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No multiplier records yet.</div>
            <div class="small" style="opacity:.8;">Finance can submit the first payroll rate multiplier.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($showRateInactive): ?>
<div class="card" style="margin-top:14px;">
  <h2 style="margin-bottom:12px;">Inactive / Past Multipliers</h2>
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:160px;">Name</th>
          <th style="min-width:100px;">Regular</th>
          <th style="min-width:100px;">OT</th>
          <th style="min-width:100px;">Holiday</th>
          <th style="min-width:100px;">Sunday</th>
          <th style="min-width:100px;">ND</th>
          <th style="min-width:150px;">Updated</th>
          <th style="min-width:110px;">Status</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($inactiveRateProfiles)): ?>
        <?php foreach ($inactiveRateProfiles as $profile): ?>
          <?php $profile = is_array($profile) ? $profile : []; ?>
          <tr>
            <td data-label="Name"><strong><?= e((string)($profile['name'] ?? '')) ?></strong></td>
            <td data-label="Regular"><?= e((string)($profile['regular'] ?? '')) ?></td>
            <td data-label="OT"><?= e((string)($profile['regular_ot'] ?? '')) ?></td>
            <td data-label="Holiday"><?= e((string)($profile['holiday'] ?? '')) ?></td>
            <td data-label="Sunday"><?= e((string)($profile['sunday'] ?? '')) ?></td>
            <td data-label="ND"><?= e((string)($profile['ot_night_diff'] ?? '')) ?></td>
            <td data-label="Updated"><?= e((string)($profile['updated_at'] ?? $profile['created_at'] ?? '')) ?></td>
            <td data-label="Status"><span class="status-badge status-inactive">Inactive</span></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="8" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No inactive multiplier history yet.</div>
            <div class="small" style="opacity:.8;">Past versions will appear here after approved updates or inactive requests.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($showRateRequests): ?>
<div class="card" style="margin-top:14px;">
  <h2 style="margin-bottom:12px;">Multiplier Approval Requests</h2>
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:120px;">Action</th>
          <th style="min-width:160px;">Name</th>
          <th style="min-width:90px;">Regular</th>
          <th style="min-width:90px;">OT</th>
          <th style="min-width:90px;">Holiday</th>
          <th style="min-width:90px;">Sunday</th>
          <th style="min-width:90px;">ND</th>
          <th style="min-width:160px;">Submitted</th>
          <th style="min-width:110px;">Status</th>
          <th class="rate-actions-col" style="text-align:center;">Review</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($rateRequests)): ?>
        <?php foreach ($rateRequests as $request): ?>
          <?php
            $request = is_array($request) ? $request : [];
            $status = strtolower((string)($request['status'] ?? 'pending'));
          ?>
          <tr>
            <td data-label="Action"><?= e(rate_request_action_label((string)($request['action'] ?? ''))) ?></td>
            <td data-label="Name"><strong><?= e((string)($request['name'] ?? '')) ?></strong></td>
            <td data-label="Regular"><?= e((string)($request['regular'] ?? '')) ?></td>
            <td data-label="OT"><?= e((string)($request['regular_ot'] ?? '')) ?></td>
            <td data-label="Holiday"><?= e((string)($request['holiday'] ?? '')) ?></td>
            <td data-label="Sunday"><?= e((string)($request['sunday'] ?? '')) ?></td>
            <td data-label="ND"><?= e((string)($request['ot_night_diff'] ?? '')) ?></td>
            <td data-label="Submitted">
              <?= e((string)($request['submitted_by_name'] ?? 'Finance')) ?><br>
              <span class="small"><?= e((string)($request['submitted_at'] ?? '')) ?></span>
            </td>
            <td data-label="Status">
              <span class="status-badge status-<?= e($status) ?>"><?= e(rate_status_label($status)) ?></span>
              <?php if ($status === 'rejected' && trim((string)($request['remarks'] ?? '')) !== ''): ?>
                <span class="rate-rejection-note">
                  <strong>Reason:</strong>
                  <?= e((string)$request['remarks']) ?>
                </span>
              <?php endif; ?>
            </td>
            <td data-label="Review" class="rate-actions-cell">
              <?php if ($status === 'pending' && $canApproveRates): ?>
                <div class="actions row-actions">
                  <form method="post" action="<?= e(Response::url('/rates/approve')) ?>" data-confirm="Approve this multiplier change?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)($request['id'] ?? '')) ?>">
                    <button class="btn primary" type="submit">Approve</button>
                  </form>
                  <button
                    class="btn danger"
                    type="button"
                    data-open-modal="rateRejectModal"
                    data-request-id="<?= e((string)($request['id'] ?? '')) ?>"
                    data-name="<?= e((string)($request['name'] ?? '')) ?>"
                  >Reject</button>
                </div>
              <?php elseif ($status === 'rejected' && $canInputRates && in_array((string)($request['action'] ?? ''), ['create', 'update'], true)): ?>
                <button
                  class="btn"
                  type="button"
                  data-open-modal="<?= ((int)($request['target_profile_id'] ?? 0) > 0) ? 'rateEditModal' : 'rateCreateModal' ?>"
                  data-source-request-id="<?= e((string)($request['id'] ?? '')) ?>"
                  data-id="<?= e((string)($request['target_profile_id'] ?? '')) ?>"
                  data-name="<?= e((string)($request['name'] ?? '')) ?>"
                  data-description="<?= e((string)($request['description'] ?? '')) ?>"
                  data-regular="<?= e((string)($request['regular'] ?? '')) ?>"
                  data-regular-ot="<?= e((string)($request['regular_ot'] ?? '')) ?>"
                  data-holiday="<?= e((string)($request['holiday'] ?? '')) ?>"
                  data-holiday-ot="<?= e((string)($request['holiday_ot'] ?? '')) ?>"
                  data-special-holiday="<?= e((string)($request['special_holiday'] ?? '')) ?>"
                  data-special-holiday-ot="<?= e((string)($request['special_holiday_ot'] ?? '')) ?>"
                  data-sunday="<?= e((string)($request['sunday'] ?? '')) ?>"
                  data-sunday-ot="<?= e((string)($request['sunday_ot'] ?? '')) ?>"
                  data-ot-night-diff="<?= e((string)($request['ot_night_diff'] ?? '')) ?>"
                >Edit &amp; Resubmit</button>
              <?php elseif (!empty($request['reviewed_by_name'])): ?>
                <?= e((string)$request['reviewed_by_name']) ?><br>
                <span class="small"><?= e((string)($request['reviewed_at'] ?? '')) ?></span>
              <?php else: ?>
                <span class="small">Waiting</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="10" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No approval requests.</div>
            <div class="small" style="opacity:.8;">Finance submissions will appear here for Finance Supervisor review.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($canInputRates): ?>
  <div class="modal-overlay" id="rateCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <h3 class="modal-title">Add Multiplier</h3>
        <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
      </div>

      <form method="post" action="<?= e(Response::url('/rates/save')) ?>">
        <div class="modal-body">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" value="">
          <input type="hidden" name="source_request_id" id="create_rate_source_request_id" value="">

          <label>Multiplier Name</label>
          <input class="input" name="name" id="create_rate_name" required>

          <label>Description</label>
          <input class="input" name="description" id="create_rate_description">

          <div class="row">
            <div>
              <label>Regular</label>
              <input class="input" type="number" step="0.0001" name="regular" id="create_rate_regular" required>
            </div>
            <div>
              <label>Regular OT</label>
              <input class="input" type="number" step="0.0001" name="regular_ot" id="create_rate_regular_ot" required>
            </div>
          </div>

          <div class="row">
            <div>
              <label>Holiday</label>
              <input class="input" type="number" step="0.0001" name="holiday" id="create_rate_holiday" required>
            </div>
            <div>
              <label>Holiday OT</label>
              <input class="input" type="number" step="0.0001" name="holiday_ot" id="create_rate_holiday_ot" required>
            </div>
          </div>

          <div class="row">
            <div>
              <label>Special Holiday</label>
              <input class="input" type="number" step="0.0001" name="special_holiday" id="create_rate_special_holiday" required>
            </div>
            <div>
              <label>Special Holiday OT</label>
              <input class="input" type="number" step="0.0001" name="special_holiday_ot" id="create_rate_special_holiday_ot" required>
            </div>
          </div>

          <div class="row">
            <div>
              <label>Sunday</label>
              <input class="input" type="number" step="0.0001" name="sunday" id="create_rate_sunday" required>
            </div>
            <div>
              <label>Sunday OT</label>
              <input class="input" type="number" step="0.0001" name="sunday_ot" id="create_rate_sunday_ot" required>
            </div>
          </div>

          <div class="row">
            <div>
              <label>Night Diff</label>
              <input class="input" type="number" step="0.0001" name="ot_night_diff" id="create_rate_ot_night_diff" required>
            </div>
          </div>
        </div>

        <div class="modal-actions">
          <button class="btn primary" type="submit">Submit for Approval</button>
        </div>
      </form>
    </div>
  </div>

  <div class="modal-overlay" id="rateEditModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <h3 class="modal-title">Edit Multiplier</h3>
        <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
      </div>

      <form method="post" action="<?= e(Response::url('/rates/save')) ?>">
        <div class="modal-body">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" id="edit_rate_id" value="<?= e(rate_value($rateSettings, 'id')) ?>">
          <input type="hidden" name="source_request_id" id="edit_rate_source_request_id" value="">

          <label>Multiplier Name</label>
          <input class="input" name="name" id="edit_rate_name" value="<?= e(rate_value($rateSettings, 'name')) ?>" required>

          <label>Description</label>
          <input class="input" name="description" id="edit_rate_description" value="<?= e(rate_value($rateSettings, 'description')) ?>">

          <div class="row">
            <div>
              <label>Regular</label>
              <input class="input" type="number" step="0.0001" name="regular" id="edit_rate_regular" value="<?= e(rate_value($rateSettings, 'regular')) ?>" required>
            </div>
            <div>
              <label>Regular OT</label>
              <input class="input" type="number" step="0.0001" name="regular_ot" id="edit_rate_regular_ot" value="<?= e(rate_value($rateSettings, 'regular_ot')) ?>" required>
            </div>
          </div>

          <div class="row">
            <div>
              <label>Holiday</label>
              <input class="input" type="number" step="0.0001" name="holiday" id="edit_rate_holiday" value="<?= e(rate_value($rateSettings, 'holiday')) ?>" required>
            </div>
            <div>
              <label>Holiday OT</label>
              <input class="input" type="number" step="0.0001" name="holiday_ot" id="edit_rate_holiday_ot" value="<?= e(rate_value($rateSettings, 'holiday_ot')) ?>" required>
            </div>
          </div>

          <div class="row">
            <div>
              <label>Special Holiday</label>
              <input class="input" type="number" step="0.0001" name="special_holiday" id="edit_rate_special_holiday" value="<?= e(rate_value($rateSettings, 'special_holiday')) ?>" required>
            </div>
            <div>
              <label>Special Holiday OT</label>
              <input class="input" type="number" step="0.0001" name="special_holiday_ot" id="edit_rate_special_holiday_ot" value="<?= e(rate_value($rateSettings, 'special_holiday_ot')) ?>" required>
            </div>
          </div>

          <div class="row">
            <div>
              <label>Sunday</label>
              <input class="input" type="number" step="0.0001" name="sunday" id="edit_rate_sunday" value="<?= e(rate_value($rateSettings, 'sunday')) ?>" required>
            </div>
            <div>
              <label>Sunday OT</label>
              <input class="input" type="number" step="0.0001" name="sunday_ot" id="edit_rate_sunday_ot" value="<?= e(rate_value($rateSettings, 'sunday_ot')) ?>" required>
            </div>
          </div>

          <div class="row">
            <div>
              <label>Night Diff</label>
              <input class="input" type="number" step="0.0001" name="ot_night_diff" id="edit_rate_ot_night_diff" value="<?= e(rate_value($rateSettings, 'ot_night_diff')) ?>" required>
            </div>
          </div>
        </div>

        <div class="modal-actions">
          <button class="btn primary" type="submit">Submit for Approval</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php if ($canApproveRates): ?>
  <div class="modal-overlay" id="rateRejectModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <h3 class="modal-title">Reject Rate Multiplier</h3>
        <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
      </div>

      <form method="post" action="<?= e(Response::url('/rates/reject')) ?>">
        <div class="modal-body">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" id="reject_rate_request_id" value="">

          <div class="small" id="reject_rate_context" style="margin-bottom:10px; opacity:.8;"></div>

          <label>Reason for Rejection</label>
          <textarea class="input" name="remarks" id="reject_rate_remarks" rows="4" required placeholder="Explain what Finance needs to correct before resubmitting."></textarea>
        </div>

        <div class="modal-actions">
          <button class="btn danger" type="submit">Reject Request</button>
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
    overlay.setAttribute('aria-hidden', 'false');
    var first = overlay.querySelector('input, select, textarea, button');
    if(first) setTimeout(function(){ first.focus(); }, 0);
  }

  function closeModal(overlay){
    if(!overlay) return;
    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
  }

  function moveApprovalCardUp(title){
    var cards = Array.prototype.slice.call(document.querySelectorAll('.card'));
    var approvalCard = cards.find(function(card){
      var heading = card.querySelector('h2');
      return heading && heading.textContent.trim() === title;
    });
    var firstCard = cards[0];

    if(approvalCard && firstCard && approvalCard !== firstCard){
      firstCard.parentNode.insertBefore(approvalCard, firstCard);
    }
  }

  function setupCardPagination(){
    var perPage = 5;

    document.querySelectorAll('.card .table-wrap table').forEach(function(table){
      var tbody = table.querySelector('tbody');
      if(!tbody || table.dataset.paginated === '1') return;

      var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
      if(rows.length <= perPage) return;

      table.dataset.paginated = '1';
      var page = 1;
      var pages = Math.ceil(rows.length / perPage);
      var footer = document.createElement('div');
      footer.className = 'card-pagination';
      footer.innerHTML = '<span class="card-pagination-status"></span><button class="btn" type="button" data-page-prev>Prev</button><button class="btn" type="button" data-page-next>Next</button>';

      var wrap = table.closest('.table-wrap');
      if(wrap) wrap.insertAdjacentElement('afterend', footer);

      var status = footer.querySelector('.card-pagination-status');
      var prev = footer.querySelector('[data-page-prev]');
      var next = footer.querySelector('[data-page-next]');

      function render(){
        var start = (page - 1) * perPage;
        var end = start + perPage;
        rows.forEach(function(row, index){
          row.style.display = index >= start && index < end ? '' : 'none';
        });
        status.textContent = 'Page ' + page + ' of ' + pages + ' - ' + rows.length + ' rows';
        prev.disabled = page <= 1;
        next.disabled = page >= pages;
      }

      prev.addEventListener('click', function(){
        if(page > 1){
          page -= 1;
          render();
        }
      });

      next.addEventListener('click', function(){
        if(page < pages){
          page += 1;
          render();
        }
      });

      render();
    });
  }

  moveApprovalCardUp('Multiplier Approval Requests');
  setupCardPagination();

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'rateEditModal'){
        var idEl = document.getElementById('edit_rate_id');
        var sourceRequestEl = document.getElementById('edit_rate_source_request_id');
        var nameEl = document.getElementById('edit_rate_name');
        var descriptionEl = document.getElementById('edit_rate_description');
        var regularEl = document.getElementById('edit_rate_regular');
        var regularOtEl = document.getElementById('edit_rate_regular_ot');
        var holidayEl = document.getElementById('edit_rate_holiday');
        var holidayOtEl = document.getElementById('edit_rate_holiday_ot');
        var specialHolidayEl = document.getElementById('edit_rate_special_holiday');
        var specialHolidayOtEl = document.getElementById('edit_rate_special_holiday_ot');
        var sundayEl = document.getElementById('edit_rate_sunday');
        var sundayOtEl = document.getElementById('edit_rate_sunday_ot');
        var otNightDiffEl = document.getElementById('edit_rate_ot_night_diff');

        if(idEl) idEl.value = openBtn.getAttribute('data-id') || '';
        if(sourceRequestEl) sourceRequestEl.value = openBtn.getAttribute('data-source-request-id') || '';
        if(nameEl) nameEl.value = openBtn.getAttribute('data-name') || '';
        if(descriptionEl) descriptionEl.value = openBtn.getAttribute('data-description') || '';
        if(regularEl) regularEl.value = openBtn.getAttribute('data-regular') || '';
        if(regularOtEl) regularOtEl.value = openBtn.getAttribute('data-regular-ot') || '';
        if(holidayEl) holidayEl.value = openBtn.getAttribute('data-holiday') || '';
        if(holidayOtEl) holidayOtEl.value = openBtn.getAttribute('data-holiday-ot') || '';
        if(specialHolidayEl) specialHolidayEl.value = openBtn.getAttribute('data-special-holiday') || '';
        if(specialHolidayOtEl) specialHolidayOtEl.value = openBtn.getAttribute('data-special-holiday-ot') || '';
        if(sundayEl) sundayEl.value = openBtn.getAttribute('data-sunday') || '';
        if(sundayOtEl) sundayOtEl.value = openBtn.getAttribute('data-sunday-ot') || '';
        if(otNightDiffEl) otNightDiffEl.value = openBtn.getAttribute('data-ot-night-diff') || '';
      }

      if(modalId === 'rateCreateModal'){
        var createForm = document.querySelector('#rateCreateModal form');
        if(createForm) createForm.reset();
        var createSourceRequestEl = document.getElementById('create_rate_source_request_id');
        var createNameEl = document.getElementById('create_rate_name');
        var createDescriptionEl = document.getElementById('create_rate_description');
        var createRegularEl = document.getElementById('create_rate_regular');
        var createRegularOtEl = document.getElementById('create_rate_regular_ot');
        var createHolidayEl = document.getElementById('create_rate_holiday');
        var createHolidayOtEl = document.getElementById('create_rate_holiday_ot');
        var createSpecialHolidayEl = document.getElementById('create_rate_special_holiday');
        var createSpecialHolidayOtEl = document.getElementById('create_rate_special_holiday_ot');
        var createSundayEl = document.getElementById('create_rate_sunday');
        var createSundayOtEl = document.getElementById('create_rate_sunday_ot');
        var createOtNightDiffEl = document.getElementById('create_rate_ot_night_diff');

        if(createSourceRequestEl) createSourceRequestEl.value = openBtn.getAttribute('data-source-request-id') || '';
        if(openBtn.hasAttribute('data-name')){
          if(createNameEl) createNameEl.value = openBtn.getAttribute('data-name') || '';
          if(createDescriptionEl) createDescriptionEl.value = openBtn.getAttribute('data-description') || '';
          if(createRegularEl) createRegularEl.value = openBtn.getAttribute('data-regular') || '';
          if(createRegularOtEl) createRegularOtEl.value = openBtn.getAttribute('data-regular-ot') || '';
          if(createHolidayEl) createHolidayEl.value = openBtn.getAttribute('data-holiday') || '';
          if(createHolidayOtEl) createHolidayOtEl.value = openBtn.getAttribute('data-holiday-ot') || '';
          if(createSpecialHolidayEl) createSpecialHolidayEl.value = openBtn.getAttribute('data-special-holiday') || '';
          if(createSpecialHolidayOtEl) createSpecialHolidayOtEl.value = openBtn.getAttribute('data-special-holiday-ot') || '';
          if(createSundayEl) createSundayEl.value = openBtn.getAttribute('data-sunday') || '';
          if(createSundayOtEl) createSundayOtEl.value = openBtn.getAttribute('data-sunday-ot') || '';
          if(createOtNightDiffEl) createOtNightDiffEl.value = openBtn.getAttribute('data-ot-night-diff') || '';
        }
      }

      if(modalId === 'rateRejectModal'){
        var rejectIdEl = document.getElementById('reject_rate_request_id');
        var rejectRemarksEl = document.getElementById('reject_rate_remarks');
        var rejectContextEl = document.getElementById('reject_rate_context');
        var requestId = openBtn.getAttribute('data-request-id') || '';
        var rateName = openBtn.getAttribute('data-name') || 'this request';

        if(rejectIdEl) rejectIdEl.value = requestId;
        if(rejectRemarksEl) rejectRemarksEl.value = '';
        if(rejectContextEl) rejectContextEl.textContent = 'Rejecting: ' + rateName;
      }

      openModal(modalId);
      return;
    }

    if(e.target.matches('[data-close-modal]')){
      closeModal(e.target.closest('.modal-overlay'));
      return;
    }
  });
})();
</script>
