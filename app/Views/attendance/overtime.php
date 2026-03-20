<?php
use App\Core\CSRF;
use App\Core\Response;
?>
<h1>Overtime Approvals</h1>

<div class="grid grid-2">
  <div class="card">
    <h2>Filter</h2>
    <form method="get" action="<?= e(Response::url('/attendance/overtime')) ?>">
      <?php if (is_role('admin','operator','finance')): ?>
        <label>Agency</label>
        <select class="input" name="agency_id">
          <option value="">-- all agencies --</option>
          <?php foreach (($agencies ?? []) as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ((string)($agencyId ?? '') === (string)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?> (<?= e($a['building_name'] ?? '') ?>)
            </option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>

      <div class="row">
        <div>
          <label>From</label>
          <input class="input" type="date" name="from" value="<?= e($from) ?>">
        </div>
        <div>
          <label>To</label>
          <input class="input" type="date" name="to" value="<?= e($to) ?>">
        </div>
      </div>

      <label>Status</label>
      <select class="input" name="status">
        <option value="pending"  <?= ($status==='pending')  ? 'selected' : '' ?>>Pending</option>
        <option value="approved" <?= ($status==='approved') ? 'selected' : '' ?>>Approved</option>
        <option value="declined" <?= ($status==='declined') ? 'selected' : '' ?>>Declined</option>
        <option value=""         <?= ($status==='' || $status===null) ? 'selected' : '' ?>>All</option>
      </select>

      <div style="height:10px"></div>
      <button class="btn primary" type="submit">Apply</button>
      <a class="btn" href="<?= e(Response::url('/attendance')) ?>" style="margin-left:8px;">Back</a>
    </form>
  </div>

  <div class="card">
    <h2>How it works (Flow B)</h2>
    <div class="small">
      OT is computed from timesheets (actual rendered OT). Agency approves/declines for payment.
      Payroll counts <b>approved</b> OT only.
    </div>

    <div style="height:10px"></div>

    <?php if (is_role('admin','operator')): ?>
      <h2 style="margin-top:0;">Sync OT From Timesheets</h2>
      <div class="small muted">
        This creates/updates pending OT requests based on <code>timesheets.minutes_ot</code>.
      </div>
      <div style="height:10px"></div>

      <form method="post" action="<?= e(Response::url('/attendance/overtime/sync')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <label>Agency</label>
        <select class="input" name="agency_id" required>
          <option value="">-- select --</option>
          <?php foreach (App\Models\Agency::all() as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ((string)($agencyId ?? '') === (string)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?> (<?= e($a['building_name'] ?? '') ?>)
            </option>
          <?php endforeach; ?>
        </select>

        <div class="row">
          <div>
            <label>From</label>
            <input class="input" type="date" name="from" value="<?= e($from) ?>">
          </div>
          <div>
            <label>To</label>
            <input class="input" type="date" name="to" value="<?= e($to) ?>">
          </div>
        </div>

        <div style="height:10px"></div>
        <button class="btn primary" type="submit">Sync OT</button>
      </form>
    <?php else: ?>
      <div class="small muted">
        Only Admin/Operator can sync OT rows. Agency just reviews approvals.
      </div>
    <?php endif; ?>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="row" style="align-items:center;">
    <div>
      <h2 style="margin:0;">Overtime Requests</h2>
      <div class="small">
        Showing up to 500 records. OT is payable only when <b>Approved</b>.
      </div>
    </div>
    <div style="text-align:right;">
      <form method="get" action="<?= e(Response::url('/attendance/overtime')) ?>">
        <?php if (is_role('admin','operator','finance') && !empty($agencyId)): ?>
          <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
        <?php endif; ?>
        <input type="hidden" name="from" value="<?= e($from) ?>">
        <input type="hidden" name="to" value="<?= e($to) ?>">
        <input type="hidden" name="status" value="<?= e((string)$status) ?>">
        <button class="btn" type="submit">Refresh</button>
      </form>
    </div>
  </div>

  <div class="small muted" style="margin-top:10px;">
    Tip: If a correction changes OT after approval, it will be marked <b>Needs Recheck</b>.
  </div>

  <div style="height:10px"></div>

  <table class="table">
    <thead>
      <tr>
        <th>Date</th>
        <th>Employee</th>
        <th>Employee No</th>
        <th style="text-align:right;">Rendered OT (min)</th>
        <th style="text-align:right;">Approved (min)</th>
        <th>Status</th>
        <th>Needs Recheck</th>
        <th style="width:340px;">Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr>
          <td colspan="8" class="small muted">No records found for the selected filters.</td>
        </tr>
      <?php endif; ?>

      <?php foreach (($rows ?? []) as $r): ?>
        <?php
          $st = $r['status'] ?? 'pending';
          $badgeStyle = 'display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;';
          if ($st === 'approved') $badgeStyle .= 'background:#e7f7ed;color:#0f5132;';
          elseif ($st === 'declined') $badgeStyle .= 'background:#fdecea;color:#842029;';
          else $badgeStyle .= 'background:#fff3cd;color:#664d03;';
          $needs = (int)($r['needs_recheck'] ?? 0) === 1;
          $canReview = is_role('admin','agency');
          $isPending = ($st === 'pending');
          $canShowButtons = $canReview && ($isPending || $needs);
        ?>
        <tr>
          <td><?= e($r['work_date']) ?></td>
          <td><?= e(trim(($r['last_name'] ?? '').', '.($r['first_name'] ?? ''))) ?></td>
          <td><?= e($r['employee_no'] ?? '-') ?></td>
          <td style="text-align:right;"><?= e((string)($r['minutes_ot'] ?? 0)) ?></td>
          <td style="text-align:right;"><?= e((string)($r['approved_minutes'] ?? 0)) ?></td>
          <td><span style="<?= e($badgeStyle) ?>"><?= e(ucfirst($st)) ?></span></td>
          <td>
            <?php if ($needs): ?>
              <span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;background:#e8f0fe;color:#1a73e8;">
                Yes
              </span>
            <?php else: ?>
              <span class="small muted">No</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($canShowButtons): ?>
              <form method="post" action="<?= e(Response::url('/attendance/overtime/review')) ?>" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
                <input type="hidden" name="id" value="<?= e((string)$r['id']) ?>">

                <!-- keep filters for redirect -->
                <input type="hidden" name="from" value="<?= e($from) ?>">
                <input type="hidden" name="to" value="<?= e($to) ?>">
                <input type="hidden" name="status" value="<?= e((string)$status) ?>">
                <?php if (is_role('admin') && !empty($agencyId)): ?>
                  <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
                <?php endif; ?>

                <input class="input" name="remarks" placeholder="Remarks (optional)" style="min-width:160px;flex:1;">

                <button class="btn primary" type="submit" name="action" value="approve">
                  Approve
                </button>
                <button class="btn" type="submit" name="action" value="decline">
                  Decline
                </button>
              </form>
              <?php if ($needs): ?>
                <div class="small muted" style="margin-top:6px;">
                  OT changed after approval. Please review again.
                </div>
              <?php endif; ?>
            <?php else: ?>
              <div class="small muted">
                <?php if (is_role('finance','operator')): ?>
                  View only.
                <?php else: ?>
                  No action.
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>