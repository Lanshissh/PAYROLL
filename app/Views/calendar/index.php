<?php
use App\Core\Response;

$agencies = $agencies ?? [];
$employees = $employees ?? [];
$agencyId = $agencyId ?? null;
$employeeId = $employeeId ?? null;
$selectedEmployee = $selectedEmployee ?? null;
$year = (int)($year ?? date('Y'));
$month = (int)($month ?? date('n'));
$monthLabel = $monthLabel ?? date('F Y');
$weeks = $weeks ?? [];
$segmentsByWeek = $segmentsByWeek ?? [];
$dateEventMap = $dateEventMap ?? [];
$prevYear = (int)($prevYear ?? $year);
$prevMonth = (int)($prevMonth ?? max(1, $month - 1));
$nextYear = (int)($nextYear ?? $year);
$nextMonth = (int)($nextMonth ?? min(12, $month + 1));

$selectedAgencyId = ($agencyId !== null && (int)$agencyId > 0) ? (int)$agencyId : null;
$selectedEmployeeId = ($employeeId !== null && (int)$employeeId > 0) ? (int)$employeeId : null;

$buildUrl = function (int $y, int $m, ?int $selectedAgencyId = null, ?int $selectedEmployeeId = null): string {
  $params = [
    'year' => $y,
    'month' => $m,
  ];

  if ($selectedAgencyId !== null && $selectedAgencyId > 0) {
    $params['agency_id'] = $selectedAgencyId;
  }

  if ($selectedEmployeeId !== null && $selectedEmployeeId > 0) {
    $params['employee_id'] = $selectedEmployeeId;
  }

  return Response::url('/calendar') . '?' . http_build_query($params);
};
?>
<style>
  .calendar-shell{
    display:flex;
    flex-direction:column;
    gap:16px;
  }
  .calendar-toolbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
    background:#ffffff;
    border:1px solid #dbe3ef;
    border-radius:18px;
    padding:16px 18px;
  }
  .calendar-toolbar-left,
  .calendar-toolbar-right{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
  }
  .calendar-title{
    margin:0;
    font-size:28px;
    font-weight:800;
    color:#0f172a;
  }
  .calendar-subtitle{
    font-size:13px;
    color:#64748b;
  }
  .calendar-nav{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:42px;
    height:42px;
    border-radius:12px;
    border:1px solid #dbe3ef;
    background:#fff;
    color:#0f172a;
    text-decoration:none;
    font-weight:700;
  }
  .calendar-filter{
    min-width:220px;
  }
  .calendar-filter-modal .modal{
    max-width:560px;
    border-radius:20px;
  }
  .calendar-filter-form{
    display:grid;
    gap:14px;
  }
  .calendar-filter-modal .modal-body{
    display:grid;
    gap:14px;
  }
  .calendar-filter-modal .calendar-filter{
    min-width:0;
    width:100%;
  }
  .calendar-filter-actions{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
    padding-top:4px;
  }
  .calendar-legend{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
  }
  .legend-chip{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:8px 12px;
    border-radius:999px;
    font-size:12px;
    font-weight:700;
    background:#fff;
    border:1px solid #dbe3ef;
    color:#334155;
  }
  .legend-dot{
    width:10px;
    height:10px;
    border-radius:999px;
    flex:0 0 10px;
  }
  .calendar-board{
    background:#ffffff;
    border:1px solid #dbe3ef;
    border-radius:22px;
    overflow:hidden;
  }
  .calendar-grid{
    display:grid;
    grid-template-columns:repeat(7, minmax(0, 1fr));
  }
  .calendar-head{
    background:#f8fafc;
    border-bottom:1px solid #dbe3ef;
  }
  .calendar-head-cell{
    padding:14px 10px;
    text-align:center;
    font-weight:800;
    color:#0f172a;
    border-right:1px solid #dbe3ef;
  }
  .calendar-head-cell:last-child{
    border-right:none;
  }
  .calendar-week{
    position:relative;
    background:#fff;
  }
  .calendar-cells{
    display:grid;
    grid-template-columns:repeat(7, minmax(0, 1fr));
  }
  .calendar-cell{
    min-height:170px;
    padding:10px;
    border-right:1px solid #e5e7eb;
    border-bottom:1px solid #e5e7eb;
    background:#fff;
    cursor:pointer;
    transition:background .15s ease;
  }
  .calendar-cell:hover{
    background:#f8fbff;
  }
  .calendar-cell:last-child{
    border-right:none;
  }
  .calendar-cell.muted{
    background:#f8fafc;
  }
  .calendar-cell.today{
    background:#f8fbff;
  }
  .calendar-day{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:8px;
    font-size:14px;
    font-weight:800;
    color:#0f172a;
  }
  .calendar-day.today-badge{
    color:#2563eb;
  }
  .calendar-day-count{
    font-size:11px;
    font-weight:700;
    color:#64748b;
    background:#eef2ff;
    border-radius:999px;
    padding:4px 8px;
  }
  .calendar-bars{
    position:absolute;
    left:0;
    right:0;
    top:46px;
    pointer-events:none;
    padding:0 8px 8px 8px;
  }
  .calendar-bar{
    position:absolute;
    height:34px;
    display:flex;
    align-items:center;
    padding:0 14px;
    border-radius:14px;
    color:#fff;
    font-size:13px;
    font-weight:800;
    line-height:1;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
    box-shadow:0 1px 2px rgba(15,23,42,.08);
    pointer-events:auto;
  }
  .event-holiday-regular{ background:#15803d; }
  .event-holiday-special{ background:#f59e0b; }
  .event-leave-approved{ background:#4b74a3; }
  .event-leave-pending{ background:#9333ea; }
  .event-leave-rejected{ background:#cc2b1d; }
  .event-duty{ background:#2f6fe4; }
  .event-dayoff{ background:#64748b; }

  .calendar-layout{
    display:block;
  }
  .day-event-list{
    display:flex;
    flex-direction:column;
    gap:10px;
  }
  .day-event-item{
    border:1px solid #e5e7eb;
    border-left-width:5px;
    border-radius:16px;
    padding:14px 16px;
    background:#fff;
    box-shadow:0 8px 18px rgba(15,23,42,.04);
  }
  .day-event-title{
    font-size:15px;
    font-weight:800;
    color:#0f172a;
    margin-bottom:6px;
  }
  .day-event-meta{
    font-size:13px;
    color:#64748b;
  }
  .day-event-item.event-holiday-regular{ border-left-color:#15803d; }
  .day-event-item.event-holiday-special{ border-left-color:#f59e0b; }
  .day-event-item.event-leave-approved{ border-left-color:#4b74a3; }
  .day-event-item.event-leave-pending{ border-left-color:#9333ea; }
  .day-event-item.event-leave-rejected{ border-left-color:#cc2b1d; }
  .day-event-item.event-duty{ border-left-color:#2f6fe4; }
  .day-event-item.event-dayoff{ border-left-color:#64748b; }

  .selected-filter-note{
    font-size:13px;
    color:#334155;
    background:#eff6ff;
    border:1px solid #bfdbfe;
    border-radius:12px;
    padding:10px 12px;
  }

  .calendar-modal-overlay{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,.36);
    display:none;
    align-items:center;
    justify-content:center;
    padding:20px;
    z-index:120;
    backdrop-filter:blur(3px);
    overflow-y:auto;
    overscroll-behavior:contain;
  }
  .calendar-modal-overlay.is-open{
    display:flex;
  }
  .calendar-modal{
    width:min(100%, 430px);
    max-height:calc(100vh - 40px);
    background:#fff;
    border:1px solid #dbe3ef;
    border-radius:24px;
    box-shadow:0 30px 70px rgba(15,23,42,.22);
    overflow:hidden;
    display:flex;
    flex-direction:column;
  }
  .calendar-modal-overlay.is-open .calendar-modal{
    animation:calendar-modal-pop .18s ease-out;
  }
  .calendar-modal.calendar-modal-static-bump{
    animation:calendar-modal-static-bump .18s ease-out;
  }
  .calendar-modal-header{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:12px;
    padding:18px 18px 10px;
  }
  .calendar-modal-title{
    margin:0;
    font-size:20px;
    font-weight:900;
    color:#0f172a;
  }
  .calendar-modal-subtitle{
    margin-top:6px;
    font-size:13px;
    color:#64748b;
  }
  .calendar-modal-close{
    width:36px;
    height:36px;
    border:none;
    border-radius:12px;
    background:#f1f5f9;
    color:#334155;
    font-size:22px;
    line-height:1;
    cursor:pointer;
    flex:0 0 auto;
  }
  .calendar-modal-body{
    padding:0 18px 18px;
    overflow-y:auto;
  }
  @keyframes calendar-modal-pop{
    from{
      opacity:.92;
      transform:translateY(8px) scale(.985);
    }
    to{
      opacity:1;
      transform:translateY(0) scale(1);
    }
  }
  @keyframes calendar-modal-static-bump{
    0%{ transform:scale(1); }
    40%{ transform:scale(.992); }
    100%{ transform:scale(1); }
  }
  .calendar-modal-empty{
    padding:16px;
    border-radius:16px;
    background:#f8fafc;
    color:#64748b;
    font-size:13px;
    border:1px dashed #cbd5e1;
  }

  html[data-theme="dark"] .calendar-toolbar,
  html[data-theme="dark"] .calendar-board,
  html[data-theme="dark"] .calendar-filter-modal .modal,
  html[data-theme="dark"] .calendar-modal{
    border-color:#2b3546 !important;
    background:#171e2a !important;
    color:#e8edf5 !important;
    box-shadow:none !important;
  }

  html[data-theme="dark"] .calendar-title,
  html[data-theme="dark"] .calendar-modal-title,
  html[data-theme="dark"] .day-event-title{
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .calendar-subtitle,
  html[data-theme="dark"] .calendar-modal-subtitle,
  html[data-theme="dark"] .day-event-meta{
    color:#9aa7b8 !important;
  }

  html[data-theme="dark"] .calendar-nav,
  html[data-theme="dark"] .legend-chip,
  html[data-theme="dark"] .calendar-modal-close{
    border-color:#2b3546 !important;
    background:#141b26 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .calendar-nav:hover,
  html[data-theme="dark"] .calendar-modal-close:hover{
    border-color:rgba(93,183,255,.38) !important;
    background:#1b2432 !important;
    color:#bfdbfe !important;
  }

  html[data-theme="dark"] .selected-filter-note{
    border-color:rgba(93,183,255,.34) !important;
    background:rgba(93,183,255,.14) !important;
    color:#dbeafe !important;
  }

  html[data-theme="dark"] .calendar-head{
    border-color:#2b3546 !important;
    background:#121824 !important;
  }

  html[data-theme="dark"] .calendar-head-cell{
    border-color:#2b3546 !important;
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .calendar-week{
    background:#10131b !important;
  }

  html[data-theme="dark"] .calendar-cell{
    border-color:#2b3546 !important;
    background:#111823 !important;
    color:#e8edf5 !important;
  }

  html[data-theme="dark"] .calendar-cell:hover,
  html[data-theme="dark"] .calendar-cell.today{
    background:#162133 !important;
  }

  html[data-theme="dark"] .calendar-cell.muted{
    background:#0f151f !important;
  }

  html[data-theme="dark"] .calendar-day{
    background:transparent !important;
    color:#f4f7fb !important;
  }

  html[data-theme="dark"] .calendar-day.today-badge{
    color:#8ecbff !important;
  }

  html[data-theme="dark"] .calendar-day-count{
    background:#e8edf5 !important;
    color:#101722 !important;
  }

  html[data-theme="dark"] .calendar-modal-overlay{
    background:rgba(0,0,0,.68) !important;
  }

  html[data-theme="dark"] .calendar-modal-header,
  html[data-theme="dark"] .calendar-modal-body{
    border-color:#2b3546 !important;
  }

  html[data-theme="dark"] .day-event-item,
  html[data-theme="dark"] .calendar-modal-empty{
    border-color:#2b3546 !important;
    background:#141b26 !important;
    color:#9aa7b8 !important;
    box-shadow:none !important;
  }

  @media (max-width: 1280px){
  }

  @media (max-width: 1100px){
    .calendar-board{
      overflow-x:auto;
    }
    .calendar-grid,
    .calendar-cells{
      min-width:980px;
    }
  }
</style>

<div class="calendar-shell">
  <div class="calendar-toolbar">
    <div class="calendar-toolbar-left">
      <a class="calendar-nav" href="<?= e($buildUrl($prevYear, $prevMonth, $selectedAgencyId, $selectedEmployeeId)) ?>">&#10094;</a>
      <div>
        <h1 class="calendar-title"><?= e($monthLabel) ?></h1>
        <div class="calendar-subtitle">
          <?php if ($selectedEmployeeId && $selectedEmployee): ?>
            Showing duties, day off, leaves, and holidays for <?= e(trim(($selectedEmployee['first_name'] ?? '') . ' ' . ($selectedEmployee['last_name'] ?? ''))) ?>
          <?php else: ?>
            Showing leaves and holidays. Click a date to view duty/day off details.
          <?php endif; ?>
        </div>
      </div>
      <a class="calendar-nav" href="<?= e($buildUrl($nextYear, $nextMonth, $selectedAgencyId, $selectedEmployeeId)) ?>">&#10095;</a>
    </div>
  </div>

  <div class="modal-overlay calendar-filter-modal" id="calendarFilterModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="calendarFilterTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="calendarFilterTitle">Filter Calendar</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Choose an agency or employee to focus the calendar view.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close filters">&times;</button>
      </div>

      <form method="get" action="<?= e(Response::url('/calendar')) ?>" class="calendar-filter-form">
        <div class="modal-body">
          <input type="hidden" name="year" value="<?= e((string)$year) ?>">
          <input type="hidden" name="month" value="<?= e((string)$month) ?>">

          <div>
            <label for="calendar_agency_filter">Agency</label>
            <select class="input calendar-filter" name="agency_id" id="calendar_agency_filter">
              <option value="">All accessible agencies</option>
              <?php foreach ($agencies as $agency): ?>
                <option value="<?= e((string)$agency['id']) ?>" <?= ((string)$selectedAgencyId === (string)$agency['id']) ? 'selected' : '' ?>>
                  <?= e((string)$agency['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="calendar_employee_filter">Employee</label>
            <select class="input calendar-filter" name="employee_id" id="calendar_employee_filter">
              <option value="">All employees</option>
              <?php foreach ($employees as $employee): ?>
                <option
                  value="<?= e((string)$employee['id']) ?>"
                  data-agency-id="<?= e((string)$employee['agency_id']) ?>"
                  <?= ((string)$selectedEmployeeId === (string)$employee['id']) ? 'selected' : '' ?>
                >
                  <?= e((string)$employee['employee_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="calendar-filter-actions">
            <button class="btn primary" type="submit">Apply Filter</button>
            <?php if ($selectedAgencyId !== null || $selectedEmployeeId !== null): ?>
              <a class="btn" href="<?= e($buildUrl($year, $month, null, null)) ?>">Clear</a>
            <?php endif; ?>
          </div>
        </div>
      </form>
    </div>
  </div>

  <?php if (!$selectedEmployeeId): ?>
    <div class="selected-filter-note">
      Duty and Day Off are hidden until you select an employee. You can still click any date to see the full duty/day off details for that day.
    </div>
  <?php endif; ?>

  <div class="calendar-legend">
    <span class="legend-chip"><span class="legend-dot" style="background:#4b74a3;"></span> Approved Leave</span>
    <span class="legend-chip"><span class="legend-dot" style="background:#9333ea;"></span> Pending Leave</span>
    <span class="legend-chip"><span class="legend-dot" style="background:#cc2b1d;"></span> Rejected Leave</span>
    <span class="legend-chip"><span class="legend-dot" style="background:#2f6fe4;"></span> Duty</span>
    <span class="legend-chip"><span class="legend-dot" style="background:#64748b;"></span> Day Off</span>
    <span class="legend-chip"><span class="legend-dot" style="background:#15803d;"></span> Regular Holiday</span>
    <span class="legend-chip"><span class="legend-dot" style="background:#f59e0b;"></span> Special Holiday</span>
  </div>

  <div class="calendar-layout">
    <div class="calendar-board">
      <div class="calendar-grid calendar-head">
        <div class="calendar-head-cell">Sun</div>
        <div class="calendar-head-cell">Mon</div>
        <div class="calendar-head-cell">Tue</div>
        <div class="calendar-head-cell">Wed</div>
        <div class="calendar-head-cell">Thu</div>
        <div class="calendar-head-cell">Fri</div>
        <div class="calendar-head-cell">Sat</div>
      </div>

      <?php foreach ($weeks as $weekIndex => $week): ?>
        <?php
          $weekSegments = $segmentsByWeek[$weekIndex] ?? [];
          $barAreaHeight = max(170, 50 + (count($weekSegments) * 40));
        ?>
        <div class="calendar-week">
          <div class="calendar-cells">
            <?php foreach ($week as $cell): ?>
              <?php
                $cellClasses = ['calendar-cell'];
                if (!$cell['isCurrentMonth']) {
                  $cellClasses[] = 'muted';
                }
                if ($cell['isToday']) {
                  $cellClasses[] = 'today';
                }
                $cellDate = (string)$cell['date'];
                $cellEventCount = isset($dateEventMap[$cellDate]) ? count($dateEventMap[$cellDate]) : 0;
              ?>
              <div
                class="<?= e(implode(' ', $cellClasses)) ?> js-calendar-date"
                style="min-height:<?= e((string)$barAreaHeight) ?>px;"
                data-date="<?= e($cellDate) ?>"
              >
                <div class="calendar-day <?= $cell['isToday'] ? 'today-badge' : '' ?>">
                  <span><?= e((string)$cell['day']) ?></span>
                  <?php if ($cellEventCount > 0): ?>
                    <span class="calendar-day-count"><?= e((string)$cellEventCount) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="calendar-bars" style="height:<?= e((string)max(0, count($weekSegments) * 40)) ?>px;">
            <?php foreach ($weekSegments as $segment): ?>
              <?php
                $leftPercent = (($segment['start_col'] - 1) / 7) * 100;
                $widthPercent = ($segment['span'] / 7) * 100;
                $topPx = $segment['lane'] * 40;
              ?>
              <div
                class="calendar-bar event-<?= e($segment['variant']) ?>"
                title="<?= e($segment['title']) ?><?= $segment['meta'] !== '' ? ' (' . e($segment['meta']) . ')' : '' ?>"
                style="left:calc(<?= e((string)$leftPercent) ?>% + 8px); width:calc(<?= e((string)$widthPercent) ?>% - 16px); top:<?= e((string)$topPx) ?>px;"
              >
                <?= e($segment['title']) ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="calendar-modal-overlay" id="calendarDateModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="calendar-modal-title">
  <div class="calendar-modal">
    <div class="calendar-modal-header">
      <div>
        <h3 class="calendar-modal-title" id="calendar-modal-title">Date details</h3>
        <div class="calendar-modal-subtitle" id="calendar-modal-subtitle">Click a day to view events.</div>
      </div>
      <button class="calendar-modal-close" type="button" id="calendar-modal-close" aria-label="Close">&times;</button>
    </div>
    <div class="calendar-modal-body">
      <div class="day-event-list" id="calendar-day-event-list"></div>
    </div>
  </div>
</div>

<script>
(function(){
  var dateEventMap = <?= json_encode($dateEventMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  var dateButtons = document.querySelectorAll('.js-calendar-date');
  var modalEl = document.getElementById('calendarDateModal');
  var modalCloseBtn = document.getElementById('calendar-modal-close');
  var titleEl = document.getElementById('calendar-modal-title');
  var subtitleEl = document.getElementById('calendar-modal-subtitle');
  var listEl = document.getElementById('calendar-day-event-list');
  var agencyFilter = document.getElementById('calendar_agency_filter');
  var employeeFilter = document.getElementById('calendar_employee_filter');
  var lastTrigger = null;
  var modalPanel = modalEl ? modalEl.querySelector('.calendar-modal') : null;

  function bumpModal(){
    if (!modalPanel) return;
    modalPanel.classList.remove('calendar-modal-static-bump');
    void modalPanel.offsetWidth;
    modalPanel.classList.add('calendar-modal-static-bump');
    setTimeout(function(){
      modalPanel.classList.remove('calendar-modal-static-bump');
    }, 220);
  }

  function escapeHtml(text){
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function formatDateLabel(dateText){
    var date = new Date(dateText + 'T00:00:00');
    if (isNaN(date.getTime())) {
      return dateText;
    }

    return date.toLocaleDateString(undefined, {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  }

  function openModal(){
    if (!modalEl) return;
    if (document.activeElement && !modalEl.contains(document.activeElement)) {
      lastTrigger = document.activeElement;
    }
    modalEl.classList.add('is-open');
    modalEl.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');
    if (modalCloseBtn) {
      setTimeout(function(){
        modalCloseBtn.focus({ preventScroll: true });
      }, 0);
    }
  }

  function closeModal(){
    if (!modalEl) return; 
    modalEl.classList.remove('is-open');
    modalEl.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('modal-open');
    if (lastTrigger && document.contains(lastTrigger) && typeof lastTrigger.focus === 'function') {
      setTimeout(function(){
        lastTrigger.focus({ preventScroll: true });
      }, 0);
    }
  }

  function renderDateDetails(dateText){
    var items = dateEventMap[dateText] || [];

    titleEl.textContent = formatDateLabel(dateText);
    subtitleEl.textContent = items.length > 0
      ? (items.length + ' event(s) found on this date.')
      : 'No events found on this date.';

    if (items.length === 0) {
      listEl.innerHTML = '<div class="calendar-modal-empty">No leaves, holidays, duty, or day off records for this date.</div>';
      openModal();
      return;
    }

    var html = '';
    items.forEach(function(item){
      html += ''
        + '<div class="day-event-item event-' + escapeHtml(item.variant) + '">'
        +   '<div class="day-event-title">' + escapeHtml(item.title) + '</div>'
        +   '<div class="day-event-meta">' + escapeHtml(item.meta || '') + '</div>'
        + '</div>';
    });

    listEl.innerHTML = html;
    openModal();
  }

  dateButtons.forEach(function(btn){
    btn.addEventListener('click', function(){
      var dateText = btn.getAttribute('data-date') || '';
      if (dateText !== '') {
        renderDateDetails(dateText);
      }
    });
  });

  if (dateButtons.length > 0) {
    var firstToday = document.querySelector('.js-calendar-date.today');
    if (firstToday) {
      titleEl.textContent = formatDateLabel(firstToday.getAttribute('data-date') || '');
    }
  }

  if (modalCloseBtn) {
    modalCloseBtn.addEventListener('click', closeModal);
  }

  if (modalEl) {
    modalEl.addEventListener('click', function(e){
      if (e.target === modalEl) {
        bumpModal();
      }
    });
  }

  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && modalEl && modalEl.classList.contains('is-open')) {
      e.preventDefault();
      bumpModal();
    }
  });

  if (titleEl && !titleEl.textContent.trim()) {
    titleEl.textContent = 'Date details';
  }

  if (agencyFilter && employeeFilter) {
    agencyFilter.addEventListener('change', function(){
      var selectedAgency = agencyFilter.value;

      Array.prototype.forEach.call(employeeFilter.options, function(option, index){
        if (index === 0) {
          option.hidden = false;
          return;
        }

        var optionAgencyId = option.getAttribute('data-agency-id') || '';
        option.hidden = (selectedAgency !== '' && optionAgencyId !== selectedAgency);
      });

      if (employeeFilter.selectedIndex > 0) {
        var selectedOption = employeeFilter.options[employeeFilter.selectedIndex];
        if (selectedOption.hidden) {
          employeeFilter.value = '';
        }
      }
    });

    agencyFilter.dispatchEvent(new Event('change'));
  }
})();
</script>
