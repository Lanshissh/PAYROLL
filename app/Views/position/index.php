<?php
use App\Core\CSRF;
use App\Core\Response;

$profiles = isset($profiles) && is_array($profiles) ? $profiles : [];
$inactiveProfiles = isset($inactiveProfiles) && is_array($inactiveProfiles) ? $inactiveProfiles : [];
$multiplierProfiles = isset($multiplierProfiles) && is_array($multiplierProfiles) ? $multiplierProfiles : [];
$positionRequests = isset($positionRequests) && is_array($positionRequests) ? $positionRequests : [];
$agencies = isset($agencies) && is_array($agencies) ? $agencies : [];
$positionRecord = (isset($position) && is_array($position)) ? $position : null;
$isAgencyView = (isset($isAgencyView) && $isAgencyView) || (function_exists('is_role') && is_role('agency'));
$canInputPositions = function_exists('is_role') && is_role('finance');
$canApprovePositions = function_exists('is_role') && is_role('finance_supervisor');
$selectedAgencyId = isset($selectedAgencyId) && $selectedAgencyId !== null ? (int)$selectedAgencyId : null;
$rateYear = isset($rateYear) ? (int)$rateYear : (int)date('Y');
$annualWorkingDays = isset($annualWorkingDays) ? (int)$annualWorkingDays : 313;
$monthlyEquivalentDays = isset($monthlyEquivalentDays)
  ? (float)$monthlyEquivalentDays
  : $annualWorkingDays / 12.0;
$selectedAgencyName = '';
foreach ($agencies as $agencyRow) {
  if (is_array($agencyRow) && $selectedAgencyId !== null && (int)($agencyRow['id'] ?? 0) === $selectedAgencyId) {
    $selectedAgencyName = (string)($agencyRow['name'] ?? '');
    break;
  }
}

if (!function_exists('position_value')) {
  function position_value(?array $positionRecord, string $field): string {
    if ($positionRecord === null || !array_key_exists($field, $positionRecord) || $positionRecord[$field] === null) {
      return '';
    }
    return (string)$positionRecord[$field];
  }
}

if (!function_exists('position_request_action_label')) {
  function position_request_action_label(string $action): string {
    return match ($action) {
      'create' => 'New Position',
      'update' => 'Update',
      'delete', 'inactive' => 'Inactive',
      default => ucwords(str_replace('_', ' ', $action)),
    };
  }
}

if (!function_exists('position_status_label')) {
  function position_status_label(string $status): string {
    return ucwords(str_replace(['_', '-'], ' ', $status !== '' ? $status : 'pending'));
  }
}

if (!function_exists('position_shift_label')) {
  function position_shift_label($shiftType): string {
    return strtolower(trim((string)$shiftType)) === 'night' ? 'Night Shift' : 'Day Shift';
  }
}

if (!function_exists('position_work_rules')) {
  function position_work_rules(array $row): string {
    $rules = [];
    if (!empty($row['auto_deduct_unpaid_break'])) {
      $rules[] = '1-hour unpaid break';
    }
    if (!empty($row['compressed_workweek'])) {
      $rules[] = 'Compressed workweek';
    }
    return $rules !== [] ? implode(' / ', $rules) : 'Standard';
  }
}
?>

<style>
  @media (min-width: 701px){
    .position-actions-col{
      width:190px !important;
      text-align:center;
    }

    .position-actions-cell{
      width:190px;
      text-align:center;
      vertical-align:middle;
      white-space:nowrap;
    }

    .position-actions-cell .position-actions-row{
      justify-content:center;
      gap:6px;
      flex-wrap:nowrap;
    }

    .position-actions-cell .position-actions-row form{
      margin:0;
    }

    .position-actions-cell .btn{
      min-width:78px;
      min-height:34px;
      padding:0 8px;
      white-space:nowrap;
    }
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

  .position-work-rule-options{
    display:grid;
    gap:8px;
    margin-top:14px;
  }

  .position-work-rule-option{
    display:flex;
    align-items:flex-start;
    gap:10px;
    margin:0;
    padding:10px 12px;
    border:1px solid var(--line);
    border-radius:12px;
    background:#f8fafc;
    cursor:pointer;
  }

  .position-work-rule-option input{
    width:18px;
    height:18px;
    margin:1px 0 0;
    flex:0 0 auto;
  }

  .position-work-rule-option strong{
    display:block;
    margin-bottom:3px;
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

  .position-rejection-note{
    display:block;
    margin-top:6px;
    max-width:260px;
    color:#991b1b;
    font-size:12px;
    line-height:1.45;
    white-space:normal;
  }

  .position-rejection-note strong{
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

</style>

<?php if (!$isAgencyView): ?>
<div class="modal-overlay" id="positionAgencyFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="positionAgencyFilterTitle" data-modal-static="false">
  <div class="modal" tabindex="-1" style="max-width:560px;">
    <div class="modal-header">
      <div>
        <h3 class="modal-title" id="positionAgencyFilterTitle">Filter Positions</h3>
        <div class="small" style="margin-top:4px; opacity:.8;">Choose the agency scope for position/designation records.</div>
      </div>
      <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
    </div>

    <form method="get" action="<?= e(Response::url('/position')) ?>">
      <div class="modal-body">
        <label>Agency</label>
        <select class="input" name="agency_id">
          <option value="">All agencies</option>
          <?php foreach ($agencies as $agency): ?>
            <?php $agency = is_array($agency) ? $agency : []; ?>
            <option value="<?= e((string)($agency['id'] ?? '')) ?>" <?= $selectedAgencyId !== null && (int)$selectedAgencyId === (int)($agency['id'] ?? 0) ? 'selected' : '' ?>>
              <?= e((string)($agency['name'] ?? '')) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Apply Filter</button>
        <?php if ($selectedAgencyId !== null): ?>
          <a class="btn" href="<?= e(Response::url('/position')) ?>">Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($canInputPositions): ?>
  <div class="actions page-top-actions">
    <button class="btn primary" id="tourAddPositionBtn" type="button" data-open-modal="positionCreateModal">+ Add Position / Designation</button>
  </div>
<?php endif; ?>

<div class="card">
  <div class="table-wrap" id="tourPositionsTable">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:160px;">Agency</th>
          <th style="min-width:160px;">Position</th>
          <th style="min-width:120px;">Shift</th>
          <th style="min-width:180px;">Description</th>
          <th style="min-width:140px;">Multiplier</th>
          <th style="min-width:140px;">Monthly Salary</th>
          <th style="min-width:150px;">Annual Working Days</th>
          <th style="min-width:130px;">Regular Hours</th>
          <th style="min-width:190px;">Work Rules</th>
          <th style="min-width:120px;">Daily Rate</th>
          <th style="min-width:120px;">Hourly Rate</th>
          <th class="position-actions-col" style="text-align:center;">Actions</th>
        </tr>
      </thead>

      <tbody>
      <?php if (!empty($profiles)): ?>
        <?php foreach ($profiles as $profile): ?>
          <?php $profile = is_array($profile) ? $profile : []; ?>
          <tr>
            <td data-label="Agency"><?= e((string)($profile['agency_name'] ?? 'Unassigned')) ?></td>
            <td data-label="Position"><strong><?= e((string)($profile['position_name'] ?? '')) ?></strong></td>
            <td data-label="Shift"><?= e(position_shift_label($profile['shift_type'] ?? 'day')) ?></td>
            <td data-label="Description"><?= e((string)($profile['rates_description'] ?? '')) ?></td>
            <td data-label="Multiplier"><?= e((string)($profile['multiplier_name'] ?? '')) ?></td>
            <td data-label="Monthly Salary"><?= e(number_format((float)($profile['monthly_salary'] ?? 0), 2)) ?></td>
            <td data-label="Annual Working Days"><?= e((string)$annualWorkingDays) ?> (<?= e((string)$rateYear) ?>)</td>
            <td data-label="Regular Hours"><?= e(number_format((float)($profile['regular_hours_per_day'] ?? 8), 2)) ?></td>
            <td data-label="Work Rules"><?= e(position_work_rules($profile)) ?></td>
            <td data-label="Daily Rate"><?= e(number_format((float)($profile['daily_rate'] ?? 0), 2)) ?></td>
            <td data-label="Hourly Rate"><?= e(number_format((float)($profile['hourly_rate'] ?? 0), 2)) ?></td>
            <td data-label="Actions" class="position-actions-cell">
              <?php if ($canInputPositions): ?>
                <div class="actions row-actions position-actions-row">
                  <button
                    class="btn tour-edit-btn"
                    type="button"
                    data-open-modal="positionEditModal"
                    data-id="<?= e((string)($profile['id'] ?? '')) ?>"
                    data-agency-id="<?= e((string)($profile['agency_id'] ?? '')) ?>"
                    data-position-name="<?= e((string)($profile['position_name'] ?? '')) ?>"
                    data-shift-type="<?= e((string)($profile['shift_type'] ?? 'day')) ?>"
                    data-rates-description="<?= e((string)($profile['rates_description'] ?? '')) ?>"
                    data-multiplier-profile-id="<?= e((string)($profile['multiplier_profile_id'] ?? '')) ?>"
                    data-monthly-salary="<?= e((string)($profile['monthly_salary'] ?? '')) ?>"
                    data-monthly-no-of-days="<?= e((string)($profile['monthly_no_of_days'] ?? '')) ?>"
                    data-regular-hours-per-day="<?= e((string)($profile['regular_hours_per_day'] ?? '8')) ?>"
                    data-auto-deduct-unpaid-break="<?= !empty($profile['auto_deduct_unpaid_break']) ? '1' : '0' ?>"
                    data-compressed-workweek="<?= !empty($profile['compressed_workweek']) ? '1' : '0' ?>"
                    data-daily-rate="<?= e((string)($profile['daily_rate'] ?? '')) ?>"
                    data-hourly-rate="<?= e((string)($profile['hourly_rate'] ?? '')) ?>"
                  >Edit</button>

                  <form method="post" action="<?= e(Response::url('/position/inactive')) ?>" data-confirm="Submit inactive request for Finance Supervisor approval?">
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
          <td colspan="12" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No positions yet.</div>
            <div class="small" style="opacity:.8;">Select an agency, then create your first position / designation.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (!$isAgencyView): ?>
<div class="card" style="margin-top:14px;">
  <h2 style="margin-bottom:12px;">Inactive / Past Positions</h2>
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:160px;">Agency</th>
          <th style="min-width:160px;">Position</th>
          <th style="min-width:120px;">Shift</th>
          <th style="min-width:180px;">Description</th>
          <th style="min-width:140px;">Multiplier</th>
          <th style="min-width:140px;">Monthly Salary</th>
          <th style="min-width:150px;">Annual Working Days</th>
          <th style="min-width:130px;">Regular Hours</th>
          <th style="min-width:190px;">Work Rules</th>
          <th style="min-width:120px;">Daily Rate</th>
          <th style="min-width:120px;">Hourly Rate</th>
          <th style="min-width:150px;">Updated</th>
          <th style="min-width:110px;">Status</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($inactiveProfiles)): ?>
        <?php foreach ($inactiveProfiles as $profile): ?>
          <?php $profile = is_array($profile) ? $profile : []; ?>
          <tr>
            <td data-label="Agency"><?= e((string)($profile['agency_name'] ?? 'Unassigned')) ?></td>
            <td data-label="Position"><strong><?= e((string)($profile['position_name'] ?? '')) ?></strong></td>
            <td data-label="Shift"><?= e(position_shift_label($profile['shift_type'] ?? 'day')) ?></td>
            <td data-label="Description"><?= e((string)($profile['rates_description'] ?? '')) ?></td>
            <td data-label="Multiplier"><?= e((string)($profile['multiplier_name'] ?? '')) ?></td>
            <td data-label="Monthly Salary"><?= e(number_format((float)($profile['monthly_salary'] ?? 0), 2)) ?></td>
            <td data-label="Annual Working Days"><?= e((string)$annualWorkingDays) ?> (<?= e((string)$rateYear) ?>)</td>
            <td data-label="Regular Hours"><?= e(number_format((float)($profile['regular_hours_per_day'] ?? 8), 2)) ?></td>
            <td data-label="Work Rules"><?= e(position_work_rules($profile)) ?></td>
            <td data-label="Daily Rate"><?= e(number_format((float)($profile['daily_rate'] ?? 0), 2)) ?></td>
            <td data-label="Hourly Rate"><?= e(number_format((float)($profile['hourly_rate'] ?? 0), 2)) ?></td>
            <td data-label="Updated"><?= e((string)($profile['updated_at'] ?? $profile['created_at'] ?? '')) ?></td>
            <td data-label="Status"><span class="status-badge status-inactive">Inactive</span></td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="13" style="text-align:center; padding:24px;">
            <div style="font-weight:700; margin-bottom:6px;">No inactive position history yet.</div>
            <div class="small" style="opacity:.8;">Past position/designation versions will appear here after approved updates or inactive requests.</div>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if (!$isAgencyView): ?>
<div class="card" style="margin-top:14px;">
  <h2 style="margin-bottom:12px;">Position Approval Requests</h2>
  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:120px;">Action</th>
          <th style="min-width:160px;">Agency</th>
          <th style="min-width:170px;">Position</th>
          <th style="min-width:120px;">Shift</th>
          <th style="min-width:140px;">Multiplier</th>
          <th style="min-width:140px;">Monthly Salary</th>
          <th style="min-width:120px;">Daily Rate</th>
          <th style="min-width:130px;">Regular Hours</th>
          <th style="min-width:190px;">Work Rules</th>
          <th style="min-width:160px;">Submitted</th>
          <th style="min-width:110px;">Status</th>
          <th class="position-actions-col" style="text-align:center;">Review</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($positionRequests)): ?>
        <?php foreach ($positionRequests as $request): ?>
          <?php
            $request = is_array($request) ? $request : [];
            $status = strtolower((string)($request['status'] ?? 'pending'));
          ?>
          <tr>
            <td data-label="Action"><?= e(position_request_action_label((string)($request['action'] ?? ''))) ?></td>
            <td data-label="Agency"><?= e((string)($request['agency_name'] ?? 'Unassigned')) ?></td>
            <td data-label="Position"><strong><?= e((string)($request['position_name'] ?? '')) ?></strong></td>
            <td data-label="Shift"><?= e(position_shift_label($request['shift_type'] ?? 'day')) ?></td>
            <td data-label="Multiplier"><?= e((string)($request['multiplier_name'] ?? '-')) ?></td>
            <td data-label="Monthly Salary"><?= e(number_format((float)($request['monthly_salary'] ?? 0), 2)) ?></td>
            <td data-label="Daily Rate"><?= e(number_format((float)($request['daily_rate'] ?? 0), 2)) ?></td>
            <td data-label="Regular Hours"><?= e(number_format((float)($request['regular_hours_per_day'] ?? 8), 2)) ?></td>
            <td data-label="Work Rules"><?= e(position_work_rules($request)) ?></td>
            <td data-label="Submitted">
              <?= e((string)($request['submitted_by_name'] ?? 'Finance')) ?><br>
              <span class="small"><?= e((string)($request['submitted_at'] ?? '')) ?></span>
            </td>
            <td data-label="Status">
              <span class="status-badge status-<?= e($status) ?>"><?= e(position_status_label($status)) ?></span>
              <?php if ($status === 'rejected' && trim((string)($request['remarks'] ?? '')) !== ''): ?>
                <span class="position-rejection-note">
                  <strong>Reason:</strong>
                  <?= e((string)$request['remarks']) ?>
                </span>
              <?php elseif ($status === 'pending' && trim((string)($request['previous_rejection_reason'] ?? '')) !== ''): ?>
                <span class="position-rejection-note">
                  <strong>Previous reason:</strong>
                  <?= e((string)$request['previous_rejection_reason']) ?>
                </span>
              <?php endif; ?>
            </td>
            <td data-label="Review" class="position-actions-cell">
              <?php if ($status === 'pending' && $canApprovePositions): ?>
                <div class="actions row-actions position-actions-row">
                  <form method="post" action="<?= e(Response::url('/position/approve')) ?>" data-confirm="Approve this position change?">
                    <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string)($request['id'] ?? '')) ?>">
                    <button class="btn primary" type="submit">Approve</button>
                  </form>
                  <button
                    class="btn danger"
                    type="button"
                    data-open-modal="positionRejectModal"
                    data-request-id="<?= e((string)($request['id'] ?? '')) ?>"
                    data-position-name="<?= e((string)($request['position_name'] ?? '')) ?>"
                  >Reject</button>
                </div>
              <?php elseif ($status === 'rejected' && $canInputPositions && in_array((string)($request['action'] ?? ''), ['create', 'update'], true)): ?>
                <button
                  class="btn"
                  type="button"
                  data-open-modal="<?= ((int)($request['target_position_id'] ?? 0) > 0) ? 'positionEditModal' : 'positionCreateModal' ?>"
                  data-source-request-id="<?= e((string)($request['id'] ?? '')) ?>"
                  data-id="<?= e((string)($request['target_position_id'] ?? '')) ?>"
                  data-agency-id="<?= e((string)($request['agency_id'] ?? '')) ?>"
                  data-position-name="<?= e((string)($request['position_name'] ?? '')) ?>"
                  data-shift-type="<?= e((string)($request['shift_type'] ?? 'day')) ?>"
                  data-rates-description="<?= e((string)($request['rates_description'] ?? '')) ?>"
                  data-multiplier-profile-id="<?= e((string)($request['multiplier_profile_id'] ?? '')) ?>"
                  data-monthly-salary="<?= e((string)($request['monthly_salary'] ?? '')) ?>"
                  data-monthly-no-of-days="<?= e((string)($request['monthly_no_of_days'] ?? '')) ?>"
                  data-regular-hours-per-day="<?= e((string)($request['regular_hours_per_day'] ?? '8')) ?>"
                  data-auto-deduct-unpaid-break="<?= !empty($request['auto_deduct_unpaid_break']) ? '1' : '0' ?>"
                  data-compressed-workweek="<?= !empty($request['compressed_workweek']) ? '1' : '0' ?>"
                  data-daily-rate="<?= e((string)($request['daily_rate'] ?? '')) ?>"
                  data-hourly-rate="<?= e((string)($request['hourly_rate'] ?? '')) ?>"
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
          <td colspan="12" style="text-align:center; padding:24px;">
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

<?php if ($canInputPositions): ?>
<!-- CREATE MODAL -->
<div class="modal-overlay" id="positionCreateModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Add Position / Designation</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/position/save')) ?>" id="positionCreateForm">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" value="">
        <input type="hidden" name="source_request_id" id="create_source_request_id" value="">

        <label>Agency</label>
        <select class="input" name="agency_id" id="create_agency_id" required>
          <option value="">-- Select Agency --</option>
          <?php foreach ($agencies as $agency): ?>
            <?php $agency = is_array($agency) ? $agency : []; ?>
            <option value="<?= e((string)($agency['id'] ?? '')) ?>" <?= $selectedAgencyId !== null && (int)$selectedAgencyId === (int)($agency['id'] ?? 0) ? 'selected' : '' ?>>
              <?= e((string)($agency['name'] ?? '')) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label>Position / Designation</label>
        <input class="input" name="position_name" id="create_position_name" required>

        <label>Shift</label>
        <select class="input" name="shift_type" id="create_shift_type" required>
          <option value="day">Day Shift</option>
          <option value="night">Night Shift</option>
        </select>

        <label>Rates Description</label>
        <input class="input" name="rates_description" id="create_rates_description">

        <label>Multiplier Profile</label>
        <select class="input" name="multiplier_profile_id" id="create_multiplier_profile_id" required>
          <option value="">-- Select Multiplier Profile --</option>
          <?php foreach ($multiplierProfiles as $multiplier): ?>
            <?php $multiplier = is_array($multiplier) ? $multiplier : []; ?>
            <option value="<?= e((string)($multiplier['id'] ?? '')) ?>">
              <?= e((string)($multiplier['name'] ?? '')) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <div class="row">
          <div>
            <label>Monthly Salary</label>
            <input class="input" type="number" step="0.01" min="0" name="monthly_salary" id="create_monthly_salary" required>
          </div>
          <div>
            <label>Annual Working Days (<?= e((string)$rateYear) ?>)</label>
            <input class="input" type="number" value="<?= e((string)$annualWorkingDays) ?>" readonly>
            <input type="hidden" name="monthly_no_of_days" id="create_monthly_no_of_days" value="<?= e((string)$monthlyEquivalentDays) ?>">
          </div>
        </div>

        <div class="row">
          <div>
            <label>Daily Rate</label>
            <input class="input" type="number" step="0.01" min="0" name="daily_rate" id="create_daily_rate" readonly>
          </div>
          <div>
            <label>Regular Hours per Day</label>
            <input class="input" type="number" step="0.25" min="0.25" max="24" name="regular_hours_per_day" id="create_regular_hours_per_day" value="8" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Hourly Rate</label>
            <input class="input" type="number" step="0.01" min="0" name="hourly_rate" id="create_hourly_rate" readonly>
          </div>
          <div class="small" style="align-self:end; padding-bottom:12px;">Daily Rate = Monthly Salary &times; 12 &divide; <?= e((string)$annualWorkingDays) ?>. The divisor is 313 for a normal year and 314 for a leap year.</div>
        </div>

        <div class="position-work-rule-options">
          <input type="hidden" name="auto_deduct_unpaid_break" value="0">
          <label class="position-work-rule-option">
            <input type="checkbox" name="auto_deduct_unpaid_break" id="create_auto_deduct_unpaid_break" value="1">
            <span><strong>Automatically deduct 1-hour unpaid break</strong><span class="small">Applies only to a continuous scheduled shift longer than six hours. Short and split-duty schedules are not deducted again.</span></span>
          </label>

          <input type="hidden" name="compressed_workweek" value="0">
          <label class="position-work-rule-option">
            <input type="checkbox" name="compressed_workweek" id="create_compressed_workweek" value="1">
            <span><strong>Compressed workweek</strong><span class="small">Scheduled hours may exceed eight in a day while remaining regular within the approved 48-hour workweek. Time outside the schedule remains overtime.</span></span>
          </label>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Submit for Approval</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="positionEditModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Edit Position / Designation</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/position/save')) ?>" id="positionEditForm">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="edit_position_id" value="<?= e(position_value($positionRecord, 'id')) ?>">
        <input type="hidden" name="source_request_id" id="edit_source_request_id" value="">

        <label>Agency</label>
        <select class="input" name="agency_id" id="edit_agency_id" required>
          <option value="">-- Select Agency --</option>
          <?php foreach ($agencies as $agency): ?>
            <?php $agency = is_array($agency) ? $agency : []; ?>
            <option
              value="<?= e((string)($agency['id'] ?? '')) ?>"
              <?= (string)position_value($positionRecord, 'agency_id') === (string)($agency['id'] ?? '') ? 'selected' : '' ?>
            >
              <?= e((string)($agency['name'] ?? '')) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label>Position / Designation</label>
        <input class="input" name="position_name" id="edit_position_name" value="<?= e(position_value($positionRecord, 'position_name')) ?>" required>

        <label>Shift</label>
        <select class="input" name="shift_type" id="edit_shift_type" required>
          <option value="day" <?= position_value($positionRecord, 'shift_type') !== 'night' ? 'selected' : '' ?>>Day Shift</option>
          <option value="night" <?= position_value($positionRecord, 'shift_type') === 'night' ? 'selected' : '' ?>>Night Shift</option>
        </select>

        <label>Rates Description</label>
        <input class="input" name="rates_description" id="edit_rates_description" value="<?= e(position_value($positionRecord, 'rates_description')) ?>">

        <label>Multiplier Profile</label>
        <select class="input" name="multiplier_profile_id" id="edit_multiplier_profile_id" required>
          <option value="">-- Select Multiplier Profile --</option>
          <?php foreach ($multiplierProfiles as $multiplier): ?>
            <?php $multiplier = is_array($multiplier) ? $multiplier : []; ?>
            <option
              value="<?= e((string)($multiplier['id'] ?? '')) ?>"
              <?= (string)position_value($positionRecord, 'multiplier_profile_id') === (string)($multiplier['id'] ?? '') ? 'selected' : '' ?>
            >
              <?= e((string)($multiplier['name'] ?? '')) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <div class="row">
          <div>
            <label>Monthly Salary</label>
            <input class="input" type="number" step="0.01" min="0" name="monthly_salary" id="edit_monthly_salary" value="<?= e(position_value($positionRecord, 'monthly_salary')) ?>" required>
          </div>
          <div>
            <label>Annual Working Days (<?= e((string)$rateYear) ?>)</label>
            <input class="input" type="number" value="<?= e((string)$annualWorkingDays) ?>" readonly>
            <input type="hidden" name="monthly_no_of_days" id="edit_monthly_no_of_days" value="<?= e((string)$monthlyEquivalentDays) ?>">
          </div>
        </div>

        <div class="row">
          <div>
            <label>Daily Rate</label>
            <input class="input" type="number" step="0.01" min="0" name="daily_rate" id="edit_daily_rate" value="<?= e(position_value($positionRecord, 'daily_rate')) ?>" readonly>
          </div>
          <div>
            <label>Regular Hours per Day</label>
            <input class="input" type="number" step="0.25" min="0.25" max="24" name="regular_hours_per_day" id="edit_regular_hours_per_day" value="<?= e(position_value($positionRecord, 'regular_hours_per_day') !== '' ? position_value($positionRecord, 'regular_hours_per_day') : '8') ?>" required>
          </div>
        </div>

        <div class="row">
          <div>
            <label>Hourly Rate</label>
            <input class="input" type="number" step="0.01" min="0" name="hourly_rate" id="edit_hourly_rate" value="<?= e(position_value($positionRecord, 'hourly_rate')) ?>" readonly>
          </div>
          <div class="small" style="align-self:end; padding-bottom:12px;">Daily Rate = Monthly Salary &times; 12 &divide; <?= e((string)$annualWorkingDays) ?>. The divisor is 313 for a normal year and 314 for a leap year.</div>
        </div>

        <div class="position-work-rule-options">
          <input type="hidden" name="auto_deduct_unpaid_break" value="0">
          <label class="position-work-rule-option">
            <input type="checkbox" name="auto_deduct_unpaid_break" id="edit_auto_deduct_unpaid_break" value="1" <?= position_value($positionRecord, 'auto_deduct_unpaid_break') === '1' ? 'checked' : '' ?>>
            <span><strong>Automatically deduct 1-hour unpaid break</strong><span class="small">Applies only to a continuous scheduled shift longer than six hours. Short and split-duty schedules are not deducted again.</span></span>
          </label>

          <input type="hidden" name="compressed_workweek" value="0">
          <label class="position-work-rule-option">
            <input type="checkbox" name="compressed_workweek" id="edit_compressed_workweek" value="1" <?= position_value($positionRecord, 'compressed_workweek') === '1' ? 'checked' : '' ?>>
            <span><strong>Compressed workweek</strong><span class="small">Scheduled hours may exceed eight in a day while remaining regular within the approved 48-hour workweek. Time outside the schedule remains overtime.</span></span>
          </label>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btn primary" type="submit">Submit for Approval</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($canApprovePositions): ?>
<div class="modal-overlay" id="positionRejectModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal" tabindex="-1">
    <div class="modal-header">
      <h3 class="modal-title">Reject Position / Designation</h3>
      <button class="modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
    </div>

    <form method="post" action="<?= e(Response::url('/position/reject')) ?>">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <input type="hidden" name="id" id="reject_position_request_id" value="">

        <div class="small" id="reject_position_context" style="margin-bottom:10px; opacity:.8;"></div>

        <label>Reason for Rejection</label>
        <textarea class="input" name="remarks" id="reject_position_remarks" rows="4" required placeholder="Explain what Finance needs to correct before resubmitting."></textarea>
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

  function bindRateComputation(prefix){
    var annualWorkingDays = <?= json_encode($annualWorkingDays) ?>;
    var monthlySalary = document.getElementById(prefix + '_monthly_salary');
    var regularHours = document.getElementById(prefix + '_regular_hours_per_day');
    var dailyRate = document.getElementById(prefix + '_daily_rate');
    var hourlyRate = document.getElementById(prefix + '_hourly_rate');

    function computeRates() {
      if(!monthlySalary || !regularHours || !dailyRate || !hourlyRate) return;

      var salary = parseFloat(monthlySalary.value || '0');
      var hours = parseFloat(regularHours.value || '0');

      var daily = 0;
      var hourly = 0;

      if (salary > 0 && hours > 0) {
        daily = (salary * 12) / annualWorkingDays;
        hourly = daily / hours;
      }

      dailyRate.value = daily.toFixed(2);
      hourlyRate.value = hourly.toFixed(2);
    }

    if (monthlySalary && regularHours) {
      monthlySalary.addEventListener('input', computeRates);
      regularHours.addEventListener('input', computeRates);
      computeRates();
    }

    return computeRates;
  }

  var computeCreateRates = bindRateComputation('create');
  var computeEditRates = bindRateComputation('edit');

  function preventDuplicateSubmission(formId){
    var form = document.getElementById(formId);
    if(!form) return;

    form.addEventListener('submit', function(e){
      if(form.dataset.submitting === '1'){
        e.preventDefault();
        return;
      }

      form.dataset.submitting = '1';
      var submitButton = form.querySelector('button[type="submit"]');
      if(submitButton){
        submitButton.disabled = true;
        submitButton.textContent = 'Submitting...';
      }
    });
  }

  preventDuplicateSubmission('positionCreateForm');
  preventDuplicateSubmission('positionEditForm');

  moveApprovalCardUp('Position Approval Requests');
  setupCardPagination();

  document.addEventListener('click', function(e){
    var openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      var modalId = openBtn.getAttribute('data-open-modal');

      if(modalId === 'positionEditModal'){
        var idEl = document.getElementById('edit_position_id');
        var sourceRequestEl = document.getElementById('edit_source_request_id');
        var agencyEl = document.getElementById('edit_agency_id');
        var positionNameEl = document.getElementById('edit_position_name');
        var shiftTypeEl = document.getElementById('edit_shift_type');
        var ratesDescriptionEl = document.getElementById('edit_rates_description');
        var multiplierEl = document.getElementById('edit_multiplier_profile_id');
        var monthlySalaryEl = document.getElementById('edit_monthly_salary');
        var monthlyDaysEl = document.getElementById('edit_monthly_no_of_days');
        var regularHoursEl = document.getElementById('edit_regular_hours_per_day');
        var autoBreakEl = document.getElementById('edit_auto_deduct_unpaid_break');
        var compressedWorkweekEl = document.getElementById('edit_compressed_workweek');
        var dailyRateEl = document.getElementById('edit_daily_rate');
        var hourlyRateEl = document.getElementById('edit_hourly_rate');

        if(idEl) idEl.value = openBtn.getAttribute('data-id') || '';
        if(sourceRequestEl) sourceRequestEl.value = openBtn.getAttribute('data-source-request-id') || '';
        if(agencyEl) agencyEl.value = openBtn.getAttribute('data-agency-id') || '';
        if(positionNameEl) positionNameEl.value = openBtn.getAttribute('data-position-name') || '';
        if(shiftTypeEl) shiftTypeEl.value = openBtn.getAttribute('data-shift-type') || 'day';
        if(ratesDescriptionEl) ratesDescriptionEl.value = openBtn.getAttribute('data-rates-description') || '';
        if(multiplierEl) multiplierEl.value = openBtn.getAttribute('data-multiplier-profile-id') || '';
        if(monthlySalaryEl) monthlySalaryEl.value = openBtn.getAttribute('data-monthly-salary') || '';
        if(monthlyDaysEl) monthlyDaysEl.value = <?= json_encode((string)$monthlyEquivalentDays) ?>;
        if(regularHoursEl) regularHoursEl.value = openBtn.getAttribute('data-regular-hours-per-day') || '8';
        if(autoBreakEl) autoBreakEl.checked = openBtn.getAttribute('data-auto-deduct-unpaid-break') === '1';
        if(compressedWorkweekEl) compressedWorkweekEl.checked = openBtn.getAttribute('data-compressed-workweek') === '1';
        if(dailyRateEl) dailyRateEl.value = openBtn.getAttribute('data-daily-rate') || '0.00';
        if(hourlyRateEl) hourlyRateEl.value = openBtn.getAttribute('data-hourly-rate') || '0.00';

        if(typeof computeEditRates === 'function') computeEditRates();
      }

      if(modalId === 'positionCreateModal'){
        var createForm = document.getElementById('positionCreateForm');
        if(createForm) createForm.reset();
        var createSourceRequestEl = document.getElementById('create_source_request_id');
        var createAgencyEl = document.getElementById('create_agency_id');
        var createPositionNameEl = document.getElementById('create_position_name');
        var createShiftTypeEl = document.getElementById('create_shift_type');
        var createRatesDescriptionEl = document.getElementById('create_rates_description');
        var createMultiplierEl = document.getElementById('create_multiplier_profile_id');
        var createMonthlySalaryEl = document.getElementById('create_monthly_salary');
        var createMonthlyDaysEl = document.getElementById('create_monthly_no_of_days');
        var createRegularHoursEl = document.getElementById('create_regular_hours_per_day');
        var createAutoBreakEl = document.getElementById('create_auto_deduct_unpaid_break');
        var createCompressedWorkweekEl = document.getElementById('create_compressed_workweek');
        var createDailyRateEl = document.getElementById('create_daily_rate');
        var createHourlyRateEl = document.getElementById('create_hourly_rate');

        if(createSourceRequestEl) createSourceRequestEl.value = openBtn.getAttribute('data-source-request-id') || '';
        if(createAgencyEl && openBtn.hasAttribute('data-agency-id')){
          createAgencyEl.value = openBtn.getAttribute('data-agency-id') || '';
        }

        if(openBtn.hasAttribute('data-position-name')){
          if(createPositionNameEl) createPositionNameEl.value = openBtn.getAttribute('data-position-name') || '';
          if(createShiftTypeEl) createShiftTypeEl.value = openBtn.getAttribute('data-shift-type') || 'day';
          if(createRatesDescriptionEl) createRatesDescriptionEl.value = openBtn.getAttribute('data-rates-description') || '';
          if(createMultiplierEl) createMultiplierEl.value = openBtn.getAttribute('data-multiplier-profile-id') || '';
          if(createMonthlySalaryEl) createMonthlySalaryEl.value = openBtn.getAttribute('data-monthly-salary') || '';
          if(createMonthlyDaysEl) createMonthlyDaysEl.value = <?= json_encode((string)$monthlyEquivalentDays) ?>;
          if(createRegularHoursEl) createRegularHoursEl.value = openBtn.getAttribute('data-regular-hours-per-day') || '8';
          if(createAutoBreakEl) createAutoBreakEl.checked = openBtn.getAttribute('data-auto-deduct-unpaid-break') === '1';
          if(createCompressedWorkweekEl) createCompressedWorkweekEl.checked = openBtn.getAttribute('data-compressed-workweek') === '1';
          if(createDailyRateEl) createDailyRateEl.value = openBtn.getAttribute('data-daily-rate') || '0.00';
          if(createHourlyRateEl) createHourlyRateEl.value = openBtn.getAttribute('data-hourly-rate') || '0.00';
        }

        if(createShiftTypeEl && !createShiftTypeEl.value) createShiftTypeEl.value = 'day';

        if(createRegularHoursEl && !createRegularHoursEl.value) createRegularHoursEl.value = '8';

        if(typeof computeCreateRates === 'function') computeCreateRates();
      }

      if(modalId === 'positionRejectModal'){
        var rejectIdEl = document.getElementById('reject_position_request_id');
        var rejectRemarksEl = document.getElementById('reject_position_remarks');
        var rejectContextEl = document.getElementById('reject_position_context');
        var requestId = openBtn.getAttribute('data-request-id') || '';
        var positionName = openBtn.getAttribute('data-position-name') || 'this request';

        if(rejectIdEl) rejectIdEl.value = requestId;
        if(rejectRemarksEl) rejectRemarksEl.value = '';
        if(rejectContextEl) rejectContextEl.textContent = 'Rejecting: ' + positionName;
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
