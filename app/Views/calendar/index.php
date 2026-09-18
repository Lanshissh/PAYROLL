<?php
use App\Core\Response;

/** @var array[] $agencies */
$agencies         = $agencies  ?? [];
/** @var array[] $employees */
$employees        = $employees ?? [];
$agencyId         = $agencyId         ?? null;
$employeeId       = $employeeId       ?? null;
$selectedEmployee = $selectedEmployee ?? null;
$year             = (int)($year  ?? date('Y'));
$month            = (int)($month ?? date('n'));
$monthLabel       = $monthLabel ?? date('F Y');
$weeks            = $weeks            ?? [];
$segmentsByWeek   = $segmentsByWeek   ?? [];
$dateEventMap     = $dateEventMap     ?? [];
$prevYear         = (int)($prevYear  ?? $year);
$prevMonth        = (int)($prevMonth ?? max(1, $month - 1));
$nextYear         = (int)($nextYear  ?? $year);
$nextMonth        = (int)($nextMonth ?? min(12, $month + 1));

$selectedAgencyId   = ($agencyId   !== null && (int)$agencyId   > 0) ? (int)$agencyId   : null;
$selectedEmployeeId = ($employeeId !== null && (int)$employeeId > 0) ? (int)$employeeId : null;

$buildUrl = function (int $y, int $m, ?int $aId = null, ?int $eId = null): string {
  $p = ['year' => $y, 'month' => $m];
  if ($aId !== null && $aId > 0) $p['agency_id']   = $aId;
  if ($eId !== null && $eId > 0) $p['employee_id'] = $eId;
  return Response::url('/calendar') . '?' . http_build_query($p);
};

$todayYear      = (int)date('Y');
$todayMonth     = (int)date('n');
$isCurrentMonth = ($year === $todayYear && $month === $todayMonth);
$todayUrl       = $buildUrl($todayYear, $todayMonth, $selectedAgencyId, $selectedEmployeeId);

/* event-variant → display label mapping */
$variantLabels = [
  'holiday-regular'  => 'Regular Holiday',
  'holiday-special'  => 'Special Holiday',
  'duty'             => 'Duty',
  'dayoff'           => 'Day Off',
  'overtime-pending' => 'OT Pending',
  'overtime-approved'=> 'OT Approved',
  'reliever-pending' => 'Reliever Pending',
  'reliever-approved'=> 'Reliever Approved',
  'change-dayoff-pending'  => 'Day-Off Pending',
  'change-dayoff-approved' => 'Day-Off Approved',
];
?>
<style>
/* ================================================================
   CALENDAR v3 — modern, responsive, interactive
   ================================================================ */

/* Shell */
.calv3{
  display:flex;
  flex-direction:column;
  gap:14px;
}

/* ── Toolbar ── */
.calv3-toolbar{
  display:flex;
  align-items:center;
  gap:10px;
  flex-wrap:wrap;
  background:var(--card);
  border:1px solid var(--border);
  border-radius:18px;
  padding:14px 18px;
  box-shadow:var(--shadow-card);
}
.calv3-toolbar-nav{
  display:flex;
  align-items:center;
  gap:8px;
  flex:1;
  min-width:0;
}
.calv3-nav-btn{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  width:38px;
  height:38px;
  border-radius:10px;
  border:1px solid var(--border);
  background:var(--bg-soft);
  color:var(--text);
  text-decoration:none;
  flex:0 0 38px;
  transition:background .13s, border-color .13s, color .13s;
}
.calv3-nav-btn:hover{
  background:var(--accent);
  border-color:var(--accent);
  color:#fff;
  text-decoration:none;
}
.calv3-month-wrap{
  flex:1;
  min-width:0;
}
.calv3-month-title{
  margin:0;
  font-size:22px;
  font-weight:900;
  color:var(--text);
  line-height:1.1;
  white-space:nowrap;
  overflow:hidden;
  text-overflow:ellipsis;
}
.calv3-month-sub{
  font-size:12px;
  color:var(--muted);
  margin-top:2px;
  white-space:nowrap;
  overflow:hidden;
  text-overflow:ellipsis;
}
.calv3-today-btn{
  display:inline-flex;
  align-items:center;
  gap:5px;
  font-size:12px;
  font-weight:800;
  color:var(--accent);
  border:1px solid var(--accent-soft);
  background:var(--accent-soft);
  border-radius:8px;
  padding:6px 12px;
  text-decoration:none;
  white-space:nowrap;
  transition:background .13s, color .13s, border-color .13s;
}
.calv3-today-btn:hover{
  background:var(--accent);
  border-color:var(--accent);
  color:#fff;
  text-decoration:none;
}

/* ── Filter modal ── */
.calv3-filter-modal .modal{
  max-width:520px;
  border-radius:20px;
}
.calv3-filter-modal .modal-body{
  display:grid;
  gap:14px;
}
.calv3-filter-actions{
  display:flex;
  gap:10px;
  flex-wrap:wrap;
  padding-top:4px;
}

/* ── Info note ── */
.calv3-info{
  display:flex;
  align-items:flex-start;
  gap:10px;
  padding:10px 14px;
  background:rgba(0,47,170,.06);
  border:1px solid rgba(0,47,170,.2);
  border-radius:12px;
  font-size:13px;
  color:#1e40af;
  line-height:1.5;
}
.calv3-info-icon{
  flex:0 0 18px;
  margin-top:1px;
  opacity:.7;
}

/* ── Legend ── */
.calv3-legend{
  display:flex;
  gap:6px;
  flex-wrap:wrap;
  align-items:center;
}
.calv3-chip{
  display:inline-flex;
  align-items:center;
  gap:5px;
  padding:5px 10px;
  border-radius:999px;
  font-size:11px;
  font-weight:700;
  background:var(--card);
  border:1px solid var(--border);
  color:var(--muted);
  white-space:nowrap;
  letter-spacing:.02em;
}
.calv3-chip-dot{
  width:8px;
  height:8px;
  border-radius:999px;
  flex:0 0 8px;
}

/* ── Board ── */
.calv3-board{
  background:var(--card);
  border:1px solid var(--border);
  border-radius:20px;
  overflow:hidden;
  box-shadow:var(--shadow-card);
}

/* Day-of-week header */
.calv3-head{
  display:grid;
  grid-template-columns:repeat(7,minmax(0,1fr));
  background:var(--bg-soft);
  border-bottom:1px solid var(--border);
}
.calv3-head-cell{
  padding:11px 6px;
  text-align:center;
  font-size:11px;
  font-weight:800;
  color:var(--muted);
  letter-spacing:.07em;
  text-transform:uppercase;
  border-right:1px solid var(--border);
  user-select:none;
}
.calv3-head-cell:last-child{ border-right:none; }
.calv3-head-cell.is-weekend{ color:var(--accent); }

/* Week row */
.calv3-week{
  position:relative;
}
.calv3-cells{
  display:grid;
  grid-template-columns:repeat(7,minmax(0,1fr));
}

/* Calendar cell */
.calv3-cell{
  min-height:130px;
  padding:8px 6px 6px;
  border-right:1px solid var(--border);
  border-bottom:1px solid var(--border);
  cursor:pointer;
  transition:background .12s ease, box-shadow .12s ease;
  position:relative;
  outline:none;
  box-shadow:inset 0 0 0 999px transparent;
}
.calv3-cell:last-child{ border-right:none; }
.calv3-cell:hover{
  background:rgba(0,47,170,.035);
  box-shadow:inset 0 0 0 999px rgba(0,47,170,.025);
}
.calv3-cell:focus-visible{
  outline:2px solid var(--accent);
  outline-offset:-2px;
  z-index:1;
}
.calv3-cell.is-muted{
  background:var(--bg-soft);
}
.calv3-cell.is-muted .calv3-day-num{
  color:var(--muted) !important;
  font-weight:500;
}
.calv3-cell.is-today{
  background:rgba(0,47,170,.04);
}
.calv3-cell.is-weekend{
  background:rgba(248,250,252,.8);
}
.calv3-cell.is-today.is-weekend{
  background:rgba(0,47,170,.05);
}
/* Selected state */
.calv3-cell.is-selected{
  background:rgba(0,47,170,.09) !important;
}

/* Day number area */
.calv3-day-head{
  display:flex;
  align-items:center;
  justify-content:space-between;
  margin-bottom:3px;
}
.calv3-day-num{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  width:28px;
  height:28px;
  border-radius:999px;
  font-size:12px;
  font-weight:800;
  color:var(--text);
  line-height:1;
  flex:0 0 28px;
  transition:background .12s, color .12s;
}
.calv3-cell.is-today .calv3-day-num{
  background:var(--accent);
  color:#fff;
}
.calv3-event-count{
  font-size:10px;
  font-weight:800;
  background:var(--accent-soft);
  color:var(--accent);
  border-radius:999px;
  padding:2px 6px;
  line-height:1.4;
}

/* Dot indicators (mobile only) */
.calv3-dots{
  display:none;
  gap:3px;
  flex-wrap:wrap;
  margin-top:3px;
}
.calv3-dot-el{
  width:5px;
  height:5px;
  border-radius:999px;
}

/* Event bars container */
.calv3-bars{
  position:absolute;
  left:0;
  right:0;
  top:44px;
  pointer-events:none;
  padding:0 4px 4px;
}
.calv3-bar{
  position:absolute;
  height:24px;
  display:flex;
  align-items:center;
  padding:0 9px;
  border-radius:7px;
  color:#fff;
  font-size:11px;
  font-weight:700;
  line-height:1;
  white-space:nowrap;
  overflow:hidden;
  text-overflow:ellipsis;
  pointer-events:auto;
  cursor:pointer;
  transition:filter .12s, box-shadow .12s;
  box-shadow:0 1px 3px rgba(15,23,42,.15);
}
.calv3-bar:hover{
  filter:brightness(1.08);
  box-shadow:0 2px 8px rgba(15,23,42,.22);
}

/* Event colour palette */
.ev-holiday-regular  { background:#15803d; }
.ev-holiday-special  { background:#d97706; }
.ev-duty             { background:#2563eb; }
.ev-dayoff           { background:#64748b; }
.ev-overtime-pending { background:#ea580c; }
.ev-overtime-approved{ background:#16a34a; }
.ev-reliever-pending { background:#7c3aed; }
.ev-reliever-approved{ background:#0891b2; }
.ev-change-dayoff-pending  { background:#db2777; }
.ev-change-dayoff-approved { background:#be123c; }

/* ── Day-detail drawer ── */
.calv3-drawer-mask{
  position:fixed;
  inset:0;
  background:rgba(15,23,42,.32);
  display:none;
  z-index:110;
  backdrop-filter:blur(2px);
}
.calv3-drawer-mask.is-open{ display:block; }

.calv3-drawer{
  position:fixed;
  right:0;
  top:0;
  bottom:0;
  width:min(400px,100vw);
  background:var(--card);
  border-left:1px solid var(--border);
  box-shadow:-10px 0 36px rgba(15,23,42,.14);
  display:flex;
  flex-direction:column;
  z-index:111;
  transform:translateX(100%);
  transition:transform .24s cubic-bezier(.4,0,.2,1);
}
.calv3-drawer-mask.is-open .calv3-drawer{
  transform:translateX(0);
}

.calv3-drawer-header{
  display:flex;
  align-items:flex-start;
  justify-content:space-between;
  gap:12px;
  padding:18px 18px 12px;
  border-bottom:1px solid var(--border);
  flex:0 0 auto;
}
.calv3-drawer-hd-left{
  flex:1;
  min-width:0;
}
.calv3-drawer-title{
  margin:0;
  font-size:17px;
  font-weight:900;
  color:var(--text);
}
.calv3-drawer-sub{
  font-size:12px;
  color:var(--muted);
  margin-top:4px;
}
.calv3-drawer-close{
  width:32px;
  height:32px;
  border:none;
  border-radius:9px;
  background:var(--bg-soft);
  color:var(--muted);
  font-size:19px;
  line-height:1;
  cursor:pointer;
  flex:0 0 32px;
  transition:background .12s, color .12s;
  display:flex;
  align-items:center;
  justify-content:center;
}
.calv3-drawer-close:hover{
  background:var(--border);
  color:var(--text);
}

.calv3-drawer-body{
  padding:14px 16px;
  overflow-y:auto;
  flex:1;
  overscroll-behavior:contain;
}

/* Event cards in drawer */
.calv3-ev-list{
  display:flex;
  flex-direction:column;
  gap:9px;
}
.calv3-ev-card{
  border-radius:13px;
  border:1px solid var(--border);
  border-left-width:4px;
  padding:11px 13px;
  background:var(--card);
  transition:box-shadow .12s;
}
.calv3-ev-card:hover{
  box-shadow:0 3px 10px rgba(15,23,42,.08);
}
.calv3-ev-badge{
  display:inline-block;
  font-size:9px;
  font-weight:800;
  letter-spacing:.05em;
  text-transform:uppercase;
  border-radius:999px;
  padding:2px 8px;
  margin-bottom:5px;
  color:#fff;
}
.calv3-ev-title{
  font-size:13px;
  font-weight:800;
  color:var(--text);
  margin-bottom:3px;
  line-height:1.3;
}
.calv3-ev-meta{
  font-size:11px;
  color:var(--muted);
  line-height:1.55;
}
.calv3-ev-link{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  margin-top:9px;
  padding:6px 10px;
  border-radius:8px;
  border:1px solid var(--border);
  background:var(--bg-soft);
  color:var(--accent);
  font-size:11px;
  font-weight:800;
  text-decoration:none;
}
.calv3-ev-link:hover{
  border-color:var(--accent);
  background:var(--accent);
  color:#fff;
  text-decoration:none;
}

/* border-left colours */
.calv3-ev-card.ev-holiday-regular  { border-left-color:#15803d; }
.calv3-ev-card.ev-holiday-special  { border-left-color:#d97706; }
.calv3-ev-card.ev-duty             { border-left-color:#2563eb; }
.calv3-ev-card.ev-dayoff           { border-left-color:#64748b; }
.calv3-ev-card.ev-overtime-pending { border-left-color:#ea580c; }
.calv3-ev-card.ev-overtime-approved{ border-left-color:#16a34a; }
.calv3-ev-card.ev-reliever-pending { border-left-color:#7c3aed; }
.calv3-ev-card.ev-reliever-approved{ border-left-color:#0891b2; }
.calv3-ev-card.ev-change-dayoff-pending  { border-left-color:#db2777; }
.calv3-ev-card.ev-change-dayoff-approved { border-left-color:#be123c; }

.calv3-empty{
  padding:28px 16px;
  text-align:center;
  color:var(--muted);
  font-size:13px;
  border:1.5px dashed var(--border);
  border-radius:14px;
}
.calv3-empty-ico{ font-size:28px; margin-bottom:8px; }

/* ================================================================
   Responsive breakpoints
   ================================================================ */
@media (max-width: 900px){
  .calv3-cell{ min-height:100px; }
  .calv3-bar{ height:22px; font-size:10px; padding:0 7px; }
  .calv3-bars{ top:40px; }
}

@media (max-width: 640px){
  .calv3-month-title{ font-size:18px; }
  .calv3-board{ border-radius:14px; }

  /* Compact cells */
  .calv3-cell{
    min-height:56px;
    padding:5px 3px 3px;
  }
  .calv3-day-num{
    width:24px;
    height:24px;
    font-size:11px;
  }
  .calv3-event-count{ display:none; }
  .calv3-day-head{ justify-content:center; }

  /* Hide bars; show dots instead */
  .calv3-bars{ display:none; }
  .calv3-dots{ display:flex; }

  /* Drawer becomes bottom-sheet */
  .calv3-drawer{
    right:0;
    left:0;
    top:auto;
    bottom:0;
    width:100%;
    height:80dvh;
    height:80vh;
    border-left:none;
    border-top:1px solid var(--border);
    border-radius:20px 20px 0 0;
    box-shadow:0 -8px 30px rgba(15,23,42,.2);
    transform:translateY(100%);
  }
  .calv3-drawer-mask.is-open .calv3-drawer{
    transform:translateY(0);
  }

  /* Drag handle visual cue */
  .calv3-drawer-header::before{
    content:'';
    display:block;
    position:absolute;
    top:10px;
    left:50%;
    transform:translateX(-50%);
    width:36px;
    height:4px;
    border-radius:999px;
    background:var(--border);
  }
  .calv3-drawer-header{ position:relative; }
}

/* ================================================================
   Dark mode
   ================================================================ */
html[data-theme="dark"] .calv3-toolbar,
html[data-theme="dark"] .calv3-board{
  background:#171e2a !important;
  border-color:#2b3546 !important;
}
html[data-theme="dark"] .calv3-head{
  background:#121824 !important;
  border-color:#2b3546 !important;
}
html[data-theme="dark"] .calv3-head-cell{
  color:#9aa7b8 !important;
  border-color:#2b3546 !important;
}
html[data-theme="dark"] .calv3-head-cell.is-weekend{ color:#8ecbff !important; }
html[data-theme="dark"] .calv3-cell{
  background:#111823 !important;
  border-color:#2b3546 !important;
}
html[data-theme="dark"] .calv3-cell:hover{
  background:#162133 !important;
  box-shadow:inset 0 0 0 999px rgba(93,183,255,.045);
}
html[data-theme="dark"] .calv3-cell.is-muted{ background:#0d1119 !important; }
html[data-theme="dark"] .calv3-cell.is-today{ background:#122040 !important; }
html[data-theme="dark"] .calv3-cell.is-weekend{ background:#0f141c !important; }
html[data-theme="dark"] .calv3-cell.is-today.is-weekend{ background:#122040 !important; }
html[data-theme="dark"] .calv3-cell.is-selected{ background:#183050 !important; }
html[data-theme="dark"] .calv3-day-num{ color:#f4f7fb !important; }
html[data-theme="dark"] .calv3-cell.is-today .calv3-day-num{ background:var(--accent) !important; color:#fff !important; }
html[data-theme="dark"] .calv3-cell.is-muted .calv3-day-num{ color:#3d4d62 !important; }
html[data-theme="dark"] .calv3-event-count{ background:rgba(93,183,255,.15) !important; color:#8ecbff !important; }
html[data-theme="dark"] .calv3-month-title{ color:#f4f7fb !important; }
html[data-theme="dark"] .calv3-month-sub{ color:#9aa7b8 !important; }
html[data-theme="dark"] .calv3-nav-btn{
  background:#141b26 !important;
  border-color:#2b3546 !important;
  color:#e8edf5 !important;
}
html[data-theme="dark"] .calv3-nav-btn:hover{
  background:var(--accent) !important;
  border-color:var(--accent) !important;
  color:#fff !important;
}
html[data-theme="dark"] .calv3-today-btn{
  background:rgba(93,183,255,.1) !important;
  border-color:rgba(93,183,255,.3) !important;
  color:#8ecbff !important;
}
html[data-theme="dark"] .calv3-today-btn:hover{
  background:var(--accent) !important;
  border-color:var(--accent) !important;
  color:#fff !important;
}
html[data-theme="dark"] .calv3-chip{
  background:#141b26 !important;
  border-color:#2b3546 !important;
  color:#9aa7b8 !important;
}
html[data-theme="dark"] .calv3-info{
  background:rgba(93,183,255,.08) !important;
  border-color:rgba(93,183,255,.25) !important;
  color:#93c5fd !important;
}
html[data-theme="dark"] .calv3-drawer{
  background:#171e2a !important;
  border-color:#2b3546 !important;
  box-shadow:-10px 0 36px rgba(0,0,0,.5) !important;
}
html[data-theme="dark"] .calv3-drawer-header{
  border-color:#2b3546 !important;
}
html[data-theme="dark"] .calv3-drawer-title{ color:#f4f7fb !important; }
html[data-theme="dark"] .calv3-drawer-sub{ color:#9aa7b8 !important; }
html[data-theme="dark"] .calv3-drawer-close{
  background:#141b26 !important;
  color:#9aa7b8 !important;
}
html[data-theme="dark"] .calv3-drawer-close:hover{
  background:#1e2d42 !important;
  color:#e8edf5 !important;
}
html[data-theme="dark"] .calv3-drawer-mask{
  background:rgba(0,0,0,.58) !important;
}
html[data-theme="dark"] .calv3-ev-card{
  background:#141b26 !important;
  border-color:#2b3546 !important;
}
html[data-theme="dark"] .calv3-ev-card:hover{
  box-shadow:0 3px 10px rgba(0,0,0,.3) !important;
}
html[data-theme="dark"] .calv3-ev-title{ color:#f4f7fb !important; }
html[data-theme="dark"] .calv3-ev-meta{ color:#9aa7b8 !important; }
html[data-theme="dark"] .calv3-ev-link{
  background:#101722 !important;
  border-color:#2b3546 !important;
  color:#8ecbff !important;
}
html[data-theme="dark"] .calv3-ev-link:hover{
  background:var(--accent) !important;
  border-color:var(--accent) !important;
  color:#fff !important;
}
html[data-theme="dark"] .calv3-empty{
  border-color:#2b3546 !important;
  color:#9aa7b8 !important;
}
</style>

<div class="calv3">

  <!-- ── Toolbar ── -->
  <div class="calv3-toolbar">
    <div class="calv3-toolbar-nav">
      <a
        class="calv3-nav-btn"
        href="<?= e($buildUrl($prevYear, $prevMonth, $selectedAgencyId, $selectedEmployeeId)) ?>"
        aria-label="Previous month"
        title="Previous month"
      >
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
      </a>
      <div class="calv3-month-wrap">
        <h1 class="calv3-month-title"><?= e($monthLabel) ?></h1>
        <div class="calv3-month-sub">
          <?php if ($selectedEmployeeId && $selectedEmployee): ?>
            <?= e(trim(($selectedEmployee['first_name'] ?? '') . ' ' . ($selectedEmployee['last_name'] ?? ''))) ?> — schedule &amp; requests
          <?php else: ?>
            Holidays &amp; team events · click any date for details
          <?php endif; ?>
        </div>
      </div>
      <a
        class="calv3-nav-btn"
        href="<?= e($buildUrl($nextYear, $nextMonth, $selectedAgencyId, $selectedEmployeeId)) ?>"
        aria-label="Next month"
        title="Next month"
      >
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
      </a>
    </div>

    <?php if (!$isCurrentMonth): ?>
      <a class="calv3-today-btn" href="<?= e($todayUrl) ?>" title="Jump to today">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l3 3"/></svg>
        Today
      </a>
    <?php endif; ?>
  </div>

  <!-- ── Filter modal (opened via header filter button) ── -->
  <div
    class="modal-overlay calv3-filter-modal"
    id="calendarFilterModal"
    role="dialog"
    aria-modal="true"
    aria-hidden="true"
    aria-labelledby="calv3FilterTitle"
    data-modal-static="false"
  >
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="calv3FilterTitle">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:middle; margin-right:6px;"><path d="M4 5h16"/><path d="M7 12h10"/><path d="M10 19h4"/></svg>
            Filter Calendar
          </h3>
          <div class="small" style="margin-top:4px; opacity:.75;">Focus the calendar on a specific agency or employee.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close filter">&times;</button>
      </div>

      <form method="get" action="<?= e(Response::url('/calendar')) ?>">
        <div class="modal-body" style="display:grid; gap:14px;">
          <input type="hidden" name="year"  value="<?= e((string)$year)  ?>">
          <input type="hidden" name="month" value="<?= e((string)$month) ?>">

          <div>
            <label for="calv3_agency_filter">Agency</label>
            <select class="input" name="agency_id" id="calv3_agency_filter">
              <option value="">All accessible agencies</option>
              <?php foreach ($agencies as $ag): ?>
                <option
                  value="<?= e((string)$ag['id']) ?>"
                  <?= ((string)$selectedAgencyId === (string)$ag['id']) ? 'selected' : '' ?>
                ><?= e((string)$ag['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="calv3_employee_filter">Employee</label>
            <select class="input" name="employee_id" id="calv3_employee_filter">
              <option value="">All employees</option>
              <?php foreach ($employees as $emp): ?>
                <option
                  value="<?= e((string)$emp['id']) ?>"
                  data-agency-id="<?= e((string)$emp['agency_id']) ?>"
                  <?= ((string)$selectedEmployeeId === (string)$emp['id']) ? 'selected' : '' ?>
                ><?= e((string)$emp['employee_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="calv3-filter-actions">
            <button class="btn primary" type="submit">Apply</button>
            <?php if ($selectedAgencyId !== null || $selectedEmployeeId !== null): ?>
              <a class="btn" href="<?= e($buildUrl($year, $month, null, null)) ?>">Clear filter</a>
            <?php endif; ?>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- ── Info note (no employee selected) ── -->
  <?php if (!$selectedEmployeeId): ?>
    <div class="calv3-info">
      <svg class="calv3-info-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
      <span>Select an employee via <strong>Filter</strong> to see duty bars, overtime, relievers, and day-off changes on the grid. Holidays are always visible.</span>
    </div>
  <?php endif; ?>

  <!-- ── Legend ── -->
  <div class="calv3-legend">
    <span class="calv3-chip"><span class="calv3-chip-dot" style="background:#2563eb;"></span>Duty</span>
    <span class="calv3-chip"><span class="calv3-chip-dot" style="background:#64748b;"></span>Day Off</span>
    <span class="calv3-chip"><span class="calv3-chip-dot" style="background:#ea580c;"></span>OT Pending</span>
    <span class="calv3-chip"><span class="calv3-chip-dot" style="background:#16a34a;"></span>OT Approved</span>
    <span class="calv3-chip"><span class="calv3-chip-dot" style="background:#7c3aed;"></span>Reliever Pending</span>
    <span class="calv3-chip"><span class="calv3-chip-dot" style="background:#0891b2;"></span>Reliever Approved</span>
    <span class="calv3-chip"><span class="calv3-chip-dot" style="background:#db2777;"></span>Day-Off Pending</span>
    <span class="calv3-chip"><span class="calv3-chip-dot" style="background:#be123c;"></span>Day-Off Approved</span>
    <span class="calv3-chip"><span class="calv3-chip-dot" style="background:#15803d;"></span>Regular Holiday</span>
    <span class="calv3-chip"><span class="calv3-chip-dot" style="background:#d97706;"></span>Special Holiday</span>
  </div>

  <!-- ── Calendar board ── -->
  <div class="calv3-board">

    <!-- Day-of-week header -->
    <div class="calv3-head">
      <div class="calv3-head-cell is-weekend">
        <span class="d-none d-sm-inline">Sun</span><span class="d-sm-none">S</span>
      </div>
      <?php foreach (['Mon','Tue','Wed','Thu','Fri'] as $d): ?>
        <div class="calv3-head-cell"><?= $d ?></div>
      <?php endforeach; ?>
      <div class="calv3-head-cell is-weekend">
        <span class="d-none d-sm-inline">Sat</span><span class="d-sm-none">S</span>
      </div>
    </div>

    <!-- Weeks -->
    <?php foreach ($weeks as $weekIndex => $week): ?>
      <?php
        $weekSegs    = $segmentsByWeek[$weekIndex] ?? [];
        $laneCount   = empty($weekSegs) ? 0 : (max(array_column($weekSegs, 'lane')) + 1);
        $barAreaH    = $laneCount > 0 ? ($laneCount * 28 + 4) : 0;
        $cellMinH    = max(130, 48 + $barAreaH + 8);
      ?>
      <div class="calv3-week">
        <div class="calv3-cells">
          <?php foreach ($week as $ci => $cell): ?>
            <?php
              $isWeekend   = ($ci === 0 || $ci === 6);
              $cellDate    = (string)$cell['date'];
              $evCount     = isset($dateEventMap[$cellDate]) ? count($dateEventMap[$cellDate]) : 0;
              $cellCls     = 'calv3-cell js-calv3-cell';
              if (!$cell['isCurrentMonth']) $cellCls .= ' is-muted';
              if ($cell['isToday'])         $cellCls .= ' is-today';
              if ($isWeekend)               $cellCls .= ' is-weekend';

              /* Dot colours for mobile (up to 5) */
              $dotColors = [];
              if ($evCount > 0) {
                $evColorMap = [
                  'holiday-regular'  => '#15803d',
                  'holiday-special'  => '#d97706',
                  'duty'             => '#2563eb',
                  'dayoff'           => '#64748b',
                  'overtime-pending' => '#ea580c',
                  'overtime-approved'=> '#16a34a',
                  'reliever-pending' => '#7c3aed',
                  'reliever-approved'=> '#0891b2',
                  'change-dayoff-pending'  => '#db2777',
                  'change-dayoff-approved' => '#be123c',
                ];
                $seen = [];
                foreach ($dateEventMap[$cellDate] as $ev) {
                  $v = $ev['variant'] ?? '';
                  if (!isset($seen[$v]) && isset($evColorMap[$v])) {
                    $seen[$v] = true;
                    $dotColors[] = $evColorMap[$v];
                    if (count($dotColors) >= 5) break;
                  }
                }
              }
            ?>
            <div
              class="<?= e($cellCls) ?>"
              style="min-height:<?= e((string)$cellMinH) ?>px;"
              data-date="<?= e($cellDate) ?>"
              tabindex="0"
              role="button"
              aria-label="<?= e(date('F j, Y', strtotime($cellDate))) ?><?= $evCount > 0 ? ', ' . $evCount . ' event' . ($evCount > 1 ? 's' : '') : '' ?>"
            >
              <div class="calv3-day-head">
                <span class="calv3-day-num"><?= e((string)$cell['day']) ?></span>
                <?php if ($evCount > 0): ?>
                  <span class="calv3-event-count"><?= e((string)$evCount) ?></span>
                <?php endif; ?>
              </div>

              <!-- Mobile dot indicators -->
              <?php if (!empty($dotColors)): ?>
                <div class="calv3-dots">
                  <?php foreach ($dotColors as $dc): ?>
                    <span class="calv3-dot-el" style="background:<?= e($dc) ?>;"></span>
                  <?php endforeach; ?>
                  <?php if ($evCount > count($dotColors)): ?>
                    <span style="font-size:9px; color:var(--muted); font-weight:700; line-height:1; margin-top:1px;">+<?= e((string)($evCount - count($dotColors))) ?></span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Absolutely-positioned event bars -->
        <?php if (!empty($weekSegs)): ?>
          <div class="calv3-bars" style="height:<?= e((string)$barAreaH) ?>px;">
            <?php foreach ($weekSegs as $seg): ?>
              <?php
                $leftPct  = (($seg['start_col'] - 1) / 7) * 100;
                $widthPct = ($seg['span'] / 7) * 100;
                $topPx    = $seg['lane'] * 28;
                $tooltip  = $seg['title'] . ($seg['meta'] !== '' ? ' (' . $seg['meta'] . ')' : '');
              ?>
              <div
                class="calv3-bar ev-<?= e($seg['variant']) ?>"
                title="<?= e($tooltip) ?>"
                style="left:calc(<?= e((string)$leftPct) ?>% + 5px);width:calc(<?= e((string)$widthPct) ?>% - 10px);top:<?= e((string)$topPx) ?>px;"
                data-bar-date="<?= e((string)$week[$seg['start_col'] - 1]['date']) ?>"
                tabindex="0"
                role="button"
                aria-label="<?= e($tooltip) ?>"
              ><?= e($seg['title']) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

  </div><!-- /.calv3-board -->
</div><!-- /.calv3 -->

<!-- ── Day detail drawer ── -->
<div class="calv3-drawer-mask" id="calv3DrawerMask" aria-hidden="true">
  <div
    class="calv3-drawer"
    role="dialog"
    aria-modal="true"
    aria-labelledby="calv3DrawerTitle"
    id="calv3Drawer"
  >
    <div class="calv3-drawer-header">
      <div class="calv3-drawer-hd-left">
        <h2 class="calv3-drawer-title" id="calv3DrawerTitle">Date details</h2>
        <div class="calv3-drawer-sub" id="calv3DrawerSub">Click a date to view events.</div>
      </div>
      <button class="calv3-drawer-close" id="calv3DrawerClose" type="button" aria-label="Close">&times;</button>
    </div>
    <div class="calv3-drawer-body">
      <div class="calv3-ev-list" id="calv3EvList"></div>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  /* ── Data from PHP ── */
  var dateEventMap = <?= json_encode($dateEventMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  var variantLabels = <?= json_encode($variantLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

  /* ── DOM refs ── */
  var mask        = document.getElementById('calv3DrawerMask');
  var drawer      = document.getElementById('calv3Drawer');
  var closeBtn    = document.getElementById('calv3DrawerClose');
  var titleEl     = document.getElementById('calv3DrawerTitle');
  var subEl       = document.getElementById('calv3DrawerSub');
  var listEl      = document.getElementById('calv3EvList');
  var agencyFlt   = document.getElementById('calv3_agency_filter');
  var employeeFlt = document.getElementById('calv3_employee_filter');

  var lastTrigger = null;
  var openDate    = null;

  /* ── Helpers ── */
  function esc(text) {
    return String(text)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function fmtDate(str) {
    var d = new Date(str + 'T00:00:00');
    if (isNaN(d.getTime())) return str;
    return d.toLocaleDateString(undefined, { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
  }

  /* ── Drawer open / close ── */
  function openDrawer() {
    if (!mask) return;
    mask.classList.add('is-open');
    mask.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');
    if (closeBtn) setTimeout(function () { closeBtn.focus({ preventScroll: true }); }, 30);
  }

  function closeDrawer() {
    if (!mask) return;
    mask.classList.remove('is-open');
    mask.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('modal-open');

    /* deselect active cell */
    if (openDate) {
      var prevCell = document.querySelector('.js-calv3-cell[data-date="' + openDate + '"]');
      if (prevCell) prevCell.classList.remove('is-selected');
    }
    openDate = null;

    if (lastTrigger && document.contains(lastTrigger) && typeof lastTrigger.focus === 'function') {
      setTimeout(function () { lastTrigger.focus({ preventScroll: true }); }, 30);
    }
  }

  /* ── Render event list for a date ── */
  function renderDate(dateStr) {
    var items = dateEventMap[dateStr] || [];

    titleEl.textContent = fmtDate(dateStr);
    subEl.textContent = items.length > 0
      ? items.length + ' event' + (items.length > 1 ? 's' : '') + ' on this date'
      : 'No events on this date';

    if (items.length === 0) {
      listEl.innerHTML =
        '<div class="calv3-empty">' +
        '<div class="calv3-empty-ico">📅</div>' +
        'No holidays, schedules, overtime, relievers, or day-off changes recorded for this date.' +
        '</div>';
      return;
    }

    var html = '';
    items.forEach(function (item) {
      var variant = item.variant || '';
      var label   = variantLabels[variant] || variant;
      var metaLines = (item.meta || '').split(' | ').filter(Boolean);
      var metaHtml  = metaLines.map(function (l) { return '<span style="display:block;">' + esc(l) + '</span>'; }).join('');
      var url = item.url || '';
      var actionLabel = item.action_label || 'Open request queue';
      var actionHtml = url
        ? '<a class="calv3-ev-link" href="' + esc(url) + '">' + esc(actionLabel) + '</a>'
        : '';

      html +=
        '<div class="calv3-ev-card ev-' + esc(variant) + '">' +
        '  <span class="calv3-ev-badge ev-' + esc(variant) + '">' + esc(label) + '</span>' +
        '  <div class="calv3-ev-title">' + esc(item.title || '') + '</div>' +
        (metaHtml ? '<div class="calv3-ev-meta">' + metaHtml + '</div>' : '') +
        actionHtml +
        '</div>';
    });

    listEl.innerHTML = html;
  }

  /* ── Open drawer for a specific date ── */
  function showDate(dateStr, trigger) {
    if (dateStr === '') return;

    /* deselect previous */
    if (openDate && openDate !== dateStr) {
      var prev = document.querySelector('.js-calv3-cell[data-date="' + openDate + '"]');
      if (prev) prev.classList.remove('is-selected');
    }

    /* select current */
    var cell = document.querySelector('.js-calv3-cell[data-date="' + dateStr + '"]');
    if (cell) cell.classList.add('is-selected');

    openDate = dateStr;
    renderDate(dateStr);

    if (trigger && !mask.contains(trigger)) {
      lastTrigger = trigger;
    }

    openDrawer();
  }

  /* ── Cell clicks ── */
  document.querySelectorAll('.js-calv3-cell').forEach(function (cell) {
    cell.addEventListener('click', function () {
      showDate(cell.getAttribute('data-date') || '', cell);
    });
    cell.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        showDate(cell.getAttribute('data-date') || '', cell);
      }
    });
  });

  /* ── Bar clicks (open drawer for that date) ── */
  document.querySelectorAll('.calv3-bar').forEach(function (bar) {
    bar.addEventListener('click', function (e) {
      e.stopPropagation();
      var dateStr = bar.getAttribute('data-bar-date') || '';
      showDate(dateStr, bar);
    });
    bar.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        var dateStr = bar.getAttribute('data-bar-date') || '';
        showDate(dateStr, bar);
      }
    });
  });

  /* ── Close controls ── */
  if (closeBtn) closeBtn.addEventListener('click', closeDrawer);

  if (mask) {
    mask.addEventListener('click', function (e) {
      if (e.target === mask) closeDrawer();
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && mask && mask.classList.contains('is-open')) {
      e.preventDefault();
      closeDrawer();
    }
  });

  /* ── Auto-highlight today on load ── */
  var todayCell = document.querySelector('.js-calv3-cell.is-today');
  if (todayCell) {
    titleEl.textContent = fmtDate(todayCell.getAttribute('data-date') || '');
  }

  /* ── Agency → employee filter dependency ── */
  if (agencyFlt && employeeFlt) {
    function syncEmployeeOptions() {
      var selected = agencyFlt.value;
      Array.prototype.forEach.call(employeeFlt.options, function (opt, i) {
        if (i === 0) { opt.hidden = false; return; }
        var optAgency = opt.getAttribute('data-agency-id') || '';
        opt.hidden = (selected !== '' && optAgency !== selected);
      });
      if (employeeFlt.selectedIndex > 0 && employeeFlt.options[employeeFlt.selectedIndex].hidden) {
        employeeFlt.value = '';
      }
    }
    agencyFlt.addEventListener('change', syncEmployeeOptions);
    syncEmployeeOptions();
  }
})();
</script>
