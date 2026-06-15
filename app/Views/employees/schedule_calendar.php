<?php
use App\Core\Auth;
use App\Core\Response;

$u = Auth::user();
$role = strtolower((string)($u['role'] ?? ''));
$lockedAgencyId = $lockedAgencyId ?? null;
$agencies = $agencies ?? [];
$employees = $employees ?? [];
$activeEmployees = is_array($activeEmployees ?? null) ? $activeEmployees : [];
$selectedEmployee = $selectedEmployee ?? null;
$year = $year ?? (int)date('Y');
$month = $month ?? (int)date('n');
$weeks = $weeks ?? [];
$prevYear = $prevYear ?? $year;
$prevMonth = $prevMonth ?? $month;
$nextYear = $nextYear ?? $year;
$nextMonth = $nextMonth ?? $month;

$selectedAgencyId = null;
if ($lockedAgencyId !== null && $lockedAgencyId !== '') {
  $selectedAgencyId = (int)$lockedAgencyId;
} else {
  $selectedAgencyId = (int)($_GET['agency_id'] ?? 0);
  if ($selectedAgencyId <= 0) {
    $selectedAgencyId = null;
  }
}

$showAgencyFilter = in_array($role, ['finance', 'bu_head', 'finance_supervisor', 'security_head'], true);
$employeeId = (int)($_GET['employee_id'] ?? 0);

$monthLabel = date('F Y', strtotime(sprintf('%04d-%02d-01', $year, $month)));

function schedule_cal_query(int $y, int $m, int $empId, ?int $agencyId): string {
  $q = [
    'year' => $y,
    'month' => $m,
    'employee_id' => $empId,
  ];
  if ($agencyId !== null && $agencyId > 0) {
    $q['agency_id'] = $agencyId;
  }
  return http_build_query($q);
}

$baseQuery = schedule_cal_query($year, $month, $employeeId, $selectedAgencyId);
$prevQ = schedule_cal_query($prevYear, $prevMonth, $employeeId, $selectedAgencyId);
$nextQ = schedule_cal_query($nextYear, $nextMonth, $employeeId, $selectedAgencyId);

$weekdayLabels = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
?>
<style>
  .sched-cal-wrap{ max-width:980px; }
  .sched-cal-head{
    display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px;
  }
  .sched-cal-nav{ display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
  .sched-cal-grid{
    display:grid; grid-template-columns: repeat(7, 1fr); gap:6px;
  }
  .sched-cal-dow{
    font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#64748b; text-align:center; padding:6px 4px;
  }
  .sched-cal-cell{
    min-height:72px; border-radius:10px; border:1px solid #e2e8f0; background:#fff; padding:8px; position:relative;
    font-size:13px;
  }
  .sched-cal-cell.pad{ background:transparent; border-color:transparent; min-height:0; }
  .sched-cal-cell.today{ outline:2px solid #002faa; outline-offset:-1px; }
  .sched-cal-cell.rest{ background:#f1f5f9; color:#64748b; }
  .sched-cal-cell.work{ background:#eff6ff; border-color:#bfdbfe; }
  .sched-cal-cell.team{ background:#f0fdf4; border-color:#bbf7d0; }
  .sched-cal-daynum{ font-weight:800; font-size:15px; color:#0f172a; }
  .sched-cal-cell.rest .sched-cal-daynum{ color:#64748b; }
  .sched-cal-sub{ margin-top:4px; font-size:11px; font-weight:600; line-height:1.35; color:#475569; }
  .sched-legend{ display:flex; flex-wrap:wrap; gap:12px 20px; margin:12px 0 16px; font-size:13px; color:#475569; }
  .sched-legend span{ display:inline-flex; align-items:center; gap:8px; }
  .sched-dot{ width:12px; height:12px; border-radius:4px; border:1px solid #e2e8f0; }
</style>

<h1>Schedule calendar</h1>

<p class="small" style="margin-top:-6px; margin-bottom:14px; color:#64748b; max-width:720px;">
  Work and rest days follow each employee’s <strong>Rest days</strong> setting (0 = Sunday through 6 = Saturday, same as payroll timesheets).
  Team view shows how many <strong>active</strong> employees are scheduled to work each day.
</p>

<div class="actions" style="margin-bottom:14px;">
  <a class="btn" href="<?= e(Response::url('/employees') . ($selectedAgencyId ? '?agency_id=' . (int)$selectedAgencyId : '')) ?>">Back to employees</a>
</div>

<?php if ($showAgencyFilter): ?>
  <div class="card" style="margin-bottom:14px;">
    <form method="get" action="<?= e(Response::url('/employees/schedule')) ?>" style="display:flex; gap:12px; align-items:end; flex-wrap:wrap;">
      <input type="hidden" name="year" value="<?= e((string)$year) ?>">
      <input type="hidden" name="month" value="<?= e((string)$month) ?>">
      <input type="hidden" name="employee_id" value="<?= e((string)$employeeId) ?>">
      <div style="min-width:260px;">
        <label>Agency</label>
        <select class="input" name="agency_id">
          <option value="">— Select agency —</option>
          <?php foreach ($agencies as $a): ?>
            <option value="<?= e((string)$a['id']) ?>" <?= ((string)$selectedAgencyId === (string)$a['id']) ? 'selected' : '' ?>>
              <?= e($a['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn primary" type="submit">Apply Filter</button>
    </form>
  </div>
<?php endif; ?>

<?php if ($showAgencyFilter && !$selectedAgencyId): ?>
  <div class="card">
    <div class="small">Select an agency to load the schedule calendar.</div>
  </div>
<?php elseif ($employees === []): ?>
  <div class="card">
    <div class="small">No employees found for this scope.</div>
  </div>
<?php else: ?>

  <div class="card sched-cal-wrap">
    <form method="get" action="<?= e(Response::url('/employees/schedule')) ?>" class="sched-cal-head">
      <?php if ($selectedAgencyId): ?>
        <input type="hidden" name="agency_id" value="<?= e((string)$selectedAgencyId) ?>">
      <?php endif; ?>

      <div class="sched-cal-nav">
        <a class="btn" href="<?= e(Response::url('/employees/schedule') . '?' . $prevQ) ?>" aria-label="Previous month">←</a>
        <strong style="font-size:18px;"><?= e($monthLabel) ?></strong>
        <a class="btn" href="<?= e(Response::url('/employees/schedule') . '?' . $nextQ) ?>" aria-label="Next month">→</a>
        <a class="btn" href="<?= e(Response::url('/employees/schedule') . '?' . schedule_cal_query((int)date('Y'), (int)date('n'), $employeeId, $selectedAgencyId)) ?>">Today</a>
      </div>

      <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:end;">
        <div>
          <label for="sched_employee_id">View</label>
          <select class="input" name="employee_id" id="sched_employee_id" style="min-width:220px;">
            <option value="0">Team — active staff on duty per day</option>
            <?php foreach ($employees as $e): ?>
              <?php
                $nm = trim(($e['last_name'] ?? '') . ', ' . ($e['first_name'] ?? ''));
                $eno = trim((string)($e['employee_no'] ?? ''));
                $label = $eno !== '' ? ($eno . ' — ' . $nm) : $nm;
                $st = strtolower((string)($e['status'] ?? ''));
                if ($st === 'inactive') {
                  $label .= ' (inactive)';
                }
              ?>
              <option value="<?= e((string)$e['id']) ?>" <?= ((string)$employeeId === (string)$e['id']) ? 'selected' : '' ?>>
                <?= e($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <input type="hidden" name="year" value="<?= e((string)$year) ?>">
        <input type="hidden" name="month" value="<?= e((string)$month) ?>">
        <button class="btn primary" type="submit">Apply Filter</button>
      </div>
    </form>

    <?php if ($selectedEmployee): ?>
      <div class="small" style="margin-bottom:10px;">
        Shift: <strong><?= e((string)($selectedEmployee['shift_start'] ?? '—')) ?></strong>
        – <strong><?= e((string)($selectedEmployee['shift_end'] ?? '—')) ?></strong>
        · Rest days: <strong><?= e((string)($selectedEmployee['rest_days'] ?? '—')) ?></strong>
        · <?= e(trim(($selectedEmployee['last_name'] ?? '') . ', ' . ($selectedEmployee['first_name'] ?? ''))) ?>
      </div>
      <div class="sched-legend">
        <span><span class="sched-dot" style="background:#eff6ff;border-color:#bfdbfe;"></span> Scheduled work day</span>
        <span><span class="sched-dot" style="background:#f1f5f9;border-color:#e2e8f0;"></span> Rest day</span>
      </div>
    <?php else: ?>
      <div class="small" style="margin-bottom:10px;">
        Active employees in scope: <strong><?= e((string)count($activeEmployees)) ?></strong>
      </div>
      <div class="sched-legend">
        <span><span class="sched-dot" style="background:#f0fdf4;border-color:#bbf7d0;"></span> Headcount on duty (active staff not on rest)</span>
      </div>
    <?php endif; ?>

    <div class="sched-cal-grid" role="grid" aria-label="Schedule month">
      <?php foreach ($weekdayLabels as $wd): ?>
        <div class="sched-cal-dow"><?= e($wd) ?></div>
      <?php endforeach; ?>

      <?php foreach ($weeks as $row): ?>
        <?php foreach ($row as $cell): ?>
          <?php if (($cell['kind'] ?? '') === 'pad'): ?>
            <div class="sched-cal-cell pad" aria-hidden="true"></div>
          <?php else: ?>
            <?php
              $isTeam = $selectedEmployee === null;
              $isRest = !empty($cell['isRest']);
$wc = $cell['workCount'] ?? null;
$wcInt = is_int($wc) ? $wc : (is_numeric($wc) ? (int)$wc : 0);

              $classes = ['sched-cal-cell'];
              if (!empty($cell['isToday'])) {
                $classes[] = 'today';
              }
              if ($isTeam) {
                $classes[] = 'team';
              } elseif ($isRest) {
                $classes[] = 'rest';
              } else {
                $classes[] = 'work';
              }
            ?>
            <div class="<?= e(implode(' ', $classes)) ?>" role="gridcell">
              <div class="sched-cal-daynum"><?= e((string)($cell['day'] ?? '')) ?></div>
              <?php if ($isTeam && $wcInt !== null): ?>
                <div class="sched-cal-sub"><?= e((string)$wcInt) ?> on duty</div>
              <?php elseif (!$isTeam): ?>

                <div class="sched-cal-sub"><?= $isRest ? 'Rest' : 'Work' ?></div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
