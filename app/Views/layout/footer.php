<?php
use App\Core\Auth;
use App\Core\CSRF;
use App\Core\Response;

// Normalize path same way as header (subfolder-safe)
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = Response::basePath();
if ($base !== '' && $base !== '/' && str_starts_with($path, $base)) {
  $path = substr($path, strlen($base));
  if ($path === '') $path = '/';
}
if ($path !== '/' && str_ends_with($path, '/')) $path = rtrim($path, '/');

$isAuthPage = in_array($path, ['/login', '/register', '/forgot-password', '/change-password'], true);
$user = Auth::user();
$role = strtolower(trim((string)($user['role'] ?? '')));
$biometricsRealtimeSyncEnabled = filter_var(
  $_ENV['BIOMETRICS_REALTIME_SYNC_ENABLED'] ?? '0',
  FILTER_VALIDATE_BOOLEAN
);
$attendanceRealtimeSyncEnabled = filter_var(
  $_ENV['ATTENDANCE_REALTIME_SYNC_ENABLED'] ?? '1',
  FILTER_VALIDATE_BOOLEAN
);
$canRunBiometricsHeartbeat = !$isAuthPage && $role === 'admin' && $biometricsRealtimeSyncEnabled;
$canRunAttendanceHeartbeat = !$isAuthPage
  && $attendanceRealtimeSyncEnabled
  && in_array($role, ['admin', 'operation', 'bu_head', 'security_head', 'agency'], true)
  && $path !== '/attendance';
$globalRealtimeGroupsByPath = [
  '/' => 'directory,timekeeping,manpower,billing',
  '/users' => 'directory',
  '/buildings' => 'directory',
  '/companies' => 'directory',
  '/agencies' => 'directory',
  '/employees' => 'directory,manpower,timekeeping',
  '/manpower' => 'directory,manpower,timekeeping',
  '/calendar' => 'directory,timekeeping',
  '/holidays' => 'directory,timekeeping,billing',
  '/attendance/personnel-deployment' => 'directory,timekeeping',
  '/payroll' => 'directory,timekeeping,billing',
  '/payroll/analytics' => 'directory,timekeeping,billing',
  '/payroll/show' => 'directory,timekeeping,billing',
  '/payroll/voucher' => 'directory,timekeeping,billing',
  '/position' => 'directory,billing',
  '/rates' => 'directory,billing',
  '/taxes' => 'directory,billing',
  '/audit-logs' => 'audit',
];
$globalRealtimeGroups = (string)($globalRealtimeGroupsByPath[$path] ?? '');
$canRunGlobalRealtime = !$isAuthPage && Auth::check() && $globalRealtimeGroups !== '';
$appJsPath = __DIR__ . '/../../../public/assets/app.js';
$appJsVersion = is_file($appJsPath) ? (string)filemtime($appJsPath) : '1';
$idleLogoPath = __DIR__ . '/../../../public/logo.png';
$idleLogoVersion = is_file($idleLogoPath) ? (string)filemtime($idleLogoPath) : '1';
$idleLogoUrl = Response::url('/logo.png') . '?v=' . rawurlencode($idleLogoVersion);
?>

<?php if (!$isAuthPage): ?>
    </div> <!-- /.container -->
  </main>
</div> <!-- /.layout -->

<style>
.app-footer{
  margin-top:14px;
  margin-left:calc(var(--sb-w, 80px) + 12px);
  padding:0 24px 20px;
  transition:margin-left .26s cubic-bezier(.4,0,.2,1);
}
.app-footer-inner{
  max-width:1480px;
  margin:0 auto;
  min-height:74px;
  display:grid;
  grid-template-columns:minmax(240px, 1fr) minmax(240px, auto);
  align-items:center;
  gap:14px;
  padding:14px 18px;
  background:
    linear-gradient(135deg, rgba(15, 59, 184, .08), rgba(255,255,255,.96) 42%, rgba(14, 165, 233, .08));
  border:1px solid var(--border,#e2e8f0);
  border-radius:22px;
  box-shadow:0 18px 40px rgba(15,23,42,.08);
  overflow:hidden;
  position:relative;
}
.app-footer-inner::before{
  content:"";
  position:absolute;
  inset:0 0 auto;
  height:3px;
  background:linear-gradient(90deg, #0b3bb8, #2563eb, #14b8a6);
}
.app-footer-brand{
  display:inline-flex;
  align-items:center;
  gap:10px;
  min-width:0;
  font-size:13px;
  font-weight:800;
  color:var(--accent,#002faa);
  letter-spacing:.02em;
  white-space:nowrap;
}
.app-footer-brand svg{
  flex:0 0 32px;
  width:32px;
  height:32px;
  padding:7px;
  border-radius:12px;
  background:#eff6ff;
  border:1px solid #bfdbfe;
  box-shadow:0 8px 18px rgba(37,99,235,.12);
}
.app-footer-brand small{
  display:block;
  margin-top:2px;
  color:var(--muted,#64748b);
  font-size:11px;
  font-weight:700;
  letter-spacing:0;
  white-space:normal;
}
.app-footer-copy{
  font-size:12px;
  color:var(--muted,#64748b);
  font-weight:700;
  text-align:right;
  white-space:nowrap;
}
.app-footer-meta{
  display:flex;
  align-items:center;
  justify-content:flex-end;
  gap:10px;
  min-width:0;
  flex-wrap:wrap;
}
.app-footer-pill{
  display:inline-flex;
  align-items:center;
  gap:7px;
  min-height:34px;
  padding:0 12px;
  border-radius:999px;
  border:1px solid #bfdbfe;
  background:#eff6ff;
  color:#1d4ed8;
  font-size:12px;
  font-weight:900;
  white-space:nowrap;
}
.app-footer-pill-dot{
  width:8px;
  height:8px;
  border-radius:999px;
  background:#22c55e;
  box-shadow:0 0 0 5px rgba(34,197,94,.14);
}

/* Unified floating help button */
.help-fab,
[class*="-help-fab"],
.employee-summary-fab,
.approval-workflow-help-button,
.ot-workflow-help-button{
  position:fixed !important;
  right:24px !important;
  bottom:24px !important;
  z-index:21000 !important;
  width:52px !important;
  height:52px !important;
  min-width:52px !important;
  min-height:52px !important;
  padding:0 !important;
  border-radius:999px !important;
  border:1px solid var(--accent-border,#bfdbfe) !important;
  background:var(--accent,#2563eb) !important;
  color:#fff !important;
  display:grid !important;
  place-items:center !important;
  font-size:24px !important;
  line-height:1 !important;
  font-weight:900 !important;
  text-decoration:none !important;
  box-shadow:0 18px 34px rgba(37,99,235,.28) !important;
  cursor:pointer !important;
  transition:transform .16s ease, box-shadow .16s ease, background .16s ease !important;
}

.help-fab:hover,
.help-fab:focus-visible,
[class*="-help-fab"]:hover,
[class*="-help-fab"]:focus-visible,
.employee-summary-fab:hover,
.employee-summary-fab:focus-visible,
.approval-workflow-help-button:hover,
.approval-workflow-help-button:focus-visible,
.ot-workflow-help-button:hover,
.ot-workflow-help-button:focus-visible{
  transform:translateY(-2px) !important;
  box-shadow:0 22px 42px rgba(37,99,235,.34) !important;
  background:#1d4ed8 !important;
  color:#fff !important;
  outline:none !important;
}

.help-fab svg,
[class*="-help-fab"] svg,
.employee-summary-fab svg,
.approval-workflow-help-button svg,
.ot-workflow-help-button svg{
  width:22px !important;
  height:22px !important;
}

html[data-theme="dark"] .app-footer-inner{
  background:linear-gradient(135deg, #182230 0%, #111827 100%) !important;
  border-color:#2b3546 !important;
  box-shadow:none !important;
}
html[data-theme="dark"] .app-footer-brand{
  color:#8ecbff !important;
}
html[data-theme="dark"] .app-footer-copy{
  color:#9aa7b8 !important;
}
html[data-theme="dark"] .app-footer-brand svg,
html[data-theme="dark"] .app-footer-pill{
  background:#111827 !important;
  border-color:#334155 !important;
  color:#bfdbfe !important;
  box-shadow:none !important;
}
html[data-theme="dark"] .help-fab,
html[data-theme="dark"] [class*="-help-fab"],
html[data-theme="dark"] .employee-summary-fab,
html[data-theme="dark"] .approval-workflow-help-button,
html[data-theme="dark"] .ot-workflow-help-button{
  border-color:rgba(93,183,255,.38) !important;
  background:#2563eb !important;
  color:#fff !important;
  box-shadow:0 18px 34px rgba(37,99,235,.26) !important;
}
@media(max-width:980px){
  .app-footer{
    margin-left:0;
    padding:0 14px 14px;
  }
}
@media(max-width:820px){
  .app-footer-inner{
    grid-template-columns:1fr;
    justify-items:stretch;
    text-align:left;
    gap:8px;
    padding:14px 16px;
  }
  .app-footer-meta{
    justify-content:flex-start;
  }
}
@media(max-width:640px){
  .app-footer-inner{
    justify-items:start;
    text-align:left;
  }
  .app-footer-copy{
    text-align:left;
    white-space:normal;
  }
  .help-fab,
  [class*="-help-fab"],
  .employee-summary-fab,
  .approval-workflow-help-button,
  .ot-workflow-help-button{
    right:16px !important;
    bottom:16px !important;
    width:52px !important;
    height:52px !important;
    min-width:52px !important;
    min-height:52px !important;
  }
}
</style>
<div class="app-footer">
  <div class="app-footer-inner">
    <span class="app-footer-brand">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l3 3"/></svg>
      <span>
        Timekeeping Management System
        <small>Workforce, attendance, and billing operations</small>
      </span>
    </span>
    <div class="app-footer-meta">
      <span class="app-footer-copy">&copy; <?= date('Y') ?> Timekeeping Management System</span>
      <span class="app-footer-pill" title="Local server time">
        <span class="app-footer-pill-dot" aria-hidden="true"></span>
        <span data-footer-clock><?= e(date('M d, Y h:i A')) ?></span>
      </span>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($canRunBiometricsHeartbeat): ?>
<div
  id="biometrics-realtime-heartbeat"
  data-realtime-heartbeat="1"
  data-url="<?= e(Response::url('/biometrics/realtime-heartbeat')) ?>"
  data-csrf="<?= e(CSRF::token()) ?>"
  data-interval="60000"
  hidden
></div>
<?php endif; ?>
<?php if ($canRunAttendanceHeartbeat): ?>
<div
  id="attendance-realtime-heartbeat"
  data-realtime-heartbeat="1"
  data-url="<?= e(Response::url('/attendance/realtime-heartbeat')) ?>"
  data-csrf="<?= e(CSRF::token()) ?>"
  data-interval="60000"
  hidden
></div>
<?php endif; ?>
<?php if ($canRunGlobalRealtime): ?>
<div
  id="global-realtime-state"
  data-stream-url="<?= e(Response::url('/realtime/stream')) ?>"
  data-state-url="<?= e(Response::url('/realtime/state')) ?>"
  data-groups="<?= e($globalRealtimeGroups) ?>"
  data-auto-reload="1"
  hidden
></div>
<?php endif; ?>

<script src="<?= e(Response::url('/assets/app.js') . '?v=' . $appJsVersion) ?>"></script>

<?php if (!$isAuthPage): ?>
<script>
(function(){
  var footerClock = document.querySelector('[data-footer-clock]');

  function updateFooterClock(){
    if (!footerClock || !('Intl' in window)) return;

    footerClock.textContent = new Intl.DateTimeFormat('en-US', {
      month: 'short',
      day: '2-digit',
      year: 'numeric',
      hour: 'numeric',
      minute: '2-digit'
    }).format(new Date());
  }

  updateFooterClock();
  if (footerClock) {
    window.setInterval(updateFooterClock, 30000);
  }
})();
</script>

<script>
(function(){
  var DEFAULT_PAGE_SIZE = 10;
  var PAGE_STORAGE_PREFIX = 'jdn:table-page:v1:';
  var renderTimer = 0;

  function storageAvailable(){
    try {
      return !!window.sessionStorage;
    } catch (error) {
      return false;
    }
  }

  function tableStateKey(table){
    if (!table) return '';

    var explicitKey = table.getAttribute('data-pagination-key') || table.id || '';
    if (explicitKey !== '') {
      return PAGE_STORAGE_PREFIX + window.location.pathname + window.location.search + ':table:' + explicitKey;
    }

    var scope = table.closest('[data-pagination-scope], [id]');
    var scopeKey = scope
      ? (scope.getAttribute('data-pagination-scope') || scope.id || scope.tagName.toLowerCase())
      : 'document';
    var scopeTables = scope
      ? Array.prototype.slice.call(scope.querySelectorAll('table.responsive-table, table.table'))
      : Array.prototype.slice.call(document.querySelectorAll('table.responsive-table, table.table'));
    var tableIndex = Math.max(0, scopeTables.indexOf(table));

    return PAGE_STORAGE_PREFIX + window.location.pathname + window.location.search + ':scope:' + scopeKey + ':table:' + tableIndex;
  }

  function rememberedPage(table, pages){
    if (!storageAvailable()) return 1;

    var key = tableStateKey(table);
    if (key === '') return 1;

    var stored = parseInt(window.sessionStorage.getItem(key) || '1', 10);
    if (!Number.isFinite(stored) || stored < 1) stored = 1;
    return Math.min(stored, Math.max(1, pages));
  }

  function rememberPage(table, page, pages){
    if (!storageAvailable()) return;

    var key = tableStateKey(table);
    if (key === '') return;

    var safePage = Math.min(Math.max(parseInt(page || '1', 10) || 1, 1), Math.max(1, pages || 1));
    try {
      window.sessionStorage.setItem(key, String(safePage));
    } catch (error) {}
  }

  function tableForPaginationFooter(footer){
    if (!footer) return null;

    var sibling = footer.previousElementSibling;
    if (sibling) {
      if (sibling.matches && sibling.matches('table.responsive-table, table.table')) return sibling;
      var siblingTable = sibling.querySelector && sibling.querySelector('table.responsive-table, table.table');
      if (siblingTable) return siblingTable;
    }

    var parent = footer.parentElement;
    return parent ? parent.querySelector('table.responsive-table, table.table') : null;
  }

  function paginationNumbers(footer){
    if (!footer) return null;
    var status = footer.querySelector('.card-pagination-status, .table-pagination-status');
    var match = status ? String(status.textContent || '').match(/Page\s+(\d+)\s+of\s+(\d+)/i) : null;
    if (!match) return null;

    return {
      page: Math.max(1, parseInt(match[1], 10) || 1),
      pages: Math.max(1, parseInt(match[2], 10) || 1)
    };
  }

  function restoreCustomPagination(){
    document.querySelectorAll('.card-pagination').forEach(function(footer){
      if (footer.dataset.paginationRestored === '1') return;

      var table = tableForPaginationFooter(footer);
      var numbers = paginationNumbers(footer);
      var next = footer.querySelector('[data-page-next]');
      if (!table || !numbers || !next) return;

      footer.dataset.paginationRestored = '1';
      var targetPage = rememberedPage(table, numbers.pages);
      var remaining = Math.max(0, targetPage - numbers.page);
      while (remaining > 0 && !next.disabled) {
        next.click();
        remaining -= 1;
      }

      var restoredNumbers = paginationNumbers(footer);
      if (restoredNumbers) {
        rememberPage(table, restoredNumbers.page, restoredNumbers.pages);
      }
    });
  }

  function shouldPaginateTable(table){
    if (!table || table.dataset.globalPaginated === '1') return false;
    if (table.dataset.paginated === '1') return false;
    if (table.closest('[data-no-table-pagination], .no-table-pagination')) return false;
    if (table.classList.contains('no-table-pagination')) return false;
    if (table.closest('.card-pagination, .analytics-card-pagination, .table-pagination')) return false;
    if (!table.matches('.responsive-table, .table')) return false;

    var tbody = table.tBodies && table.tBodies[0] ? table.tBodies[0] : null;
    if (!tbody) return false;

    var rows = Array.prototype.slice.call(tbody.rows || []);
    if (rows.length <= DEFAULT_PAGE_SIZE) return false;

    if (rows.length === 1) {
      var onlyCells = rows[0].cells || [];
      if (onlyCells.length === 1 && onlyCells[0].hasAttribute('colspan')) return false;
    }

    return true;
  }

  function tableWrapFor(table){
    return table.closest('.table-wrap, .analytics-table-wrap, .analytics-report-table-wrap') || table.parentNode;
  }

  function paginateTable(table){
    if (!shouldPaginateTable(table)) return;

    var tbody = table.tBodies[0];
    var rows = Array.prototype.slice.call(tbody.rows || []);
    var pageSize = parseInt(table.getAttribute('data-page-size') || String(DEFAULT_PAGE_SIZE), 10);
    if (!Number.isFinite(pageSize) || pageSize < 1) {
      pageSize = DEFAULT_PAGE_SIZE;
    }

    var pages = Math.ceil(rows.length / pageSize);
    var page = rememberedPage(table, pages);
    var wrap = tableWrapFor(table);
    if (!wrap) return;

    table.dataset.globalPaginated = '1';

    var footer = document.createElement('div');
    footer.className = 'table-pagination';
    footer.setAttribute('aria-label', 'Table pagination');
    footer.innerHTML = '<span class="table-pagination-status"></span><button class="btn" type="button" data-table-page-prev>Prev</button><button class="btn" type="button" data-table-page-next>Next</button>';
    wrap.insertAdjacentElement('afterend', footer);

    var status = footer.querySelector('.table-pagination-status');
    var prev = footer.querySelector('[data-table-page-prev]');
    var next = footer.querySelector('[data-table-page-next]');

    function render(){
      var start = (page - 1) * pageSize;
      var end = start + pageSize;
      rows.forEach(function(row, index){
        row.hidden = !(index >= start && index < end);
      });
      status.textContent = 'Page ' + page + ' of ' + pages + ' - ' + rows.length + ' rows';
      prev.disabled = page <= 1;
      next.disabled = page >= pages;
      table.dataset.paginationPage = String(page);
      rememberPage(table, page, pages);
    }

    prev.addEventListener('click', function(){
      if (page <= 1) return;
      page -= 1;
      render();
    });

    next.addEventListener('click', function(){
      if (page >= pages) return;
      page += 1;
      render();
    });

    render();
  }

  function setupTablePagination(){
    document.querySelectorAll('table.responsive-table, table.table').forEach(paginateTable);
    restoreCustomPagination();
  }

  function scheduleSetup(){
    window.clearTimeout(renderTimer);
    renderTimer = window.setTimeout(setupTablePagination, 80);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupTablePagination);
  } else {
    setupTablePagination();
  }

  if ('MutationObserver' in window) {
    new MutationObserver(scheduleSetup).observe(document.body, {
      childList: true,
      subtree: true
    });
  }

  document.addEventListener('jdn:table-updated', scheduleSetup);

  document.addEventListener('click', function(event){
    var button = event.target && event.target.closest
      ? event.target.closest('[data-page-prev], [data-page-next]')
      : null;
    if (!button) return;

    window.setTimeout(function(){
      var footer = button.closest('.card-pagination');
      var table = tableForPaginationFooter(footer);
      var numbers = paginationNumbers(footer);
      if (table && numbers) {
        rememberPage(table, numbers.page, numbers.pages);
      }
    }, 0);
  });
})();
</script>
<?php endif; ?>

<?php if ($canRunGlobalRealtime): ?>
<script>
(function(){
  var config = document.getElementById('global-realtime-state');
  if (!config) return;

  var streamUrl = config.getAttribute('data-stream-url') || '';
  var stateUrl = config.getAttribute('data-state-url') || '';
  var groups = (config.getAttribute('data-groups') || '')
    .split(',')
    .map(function(item){ return item.trim(); })
    .filter(Boolean);
  var autoReload = config.getAttribute('data-auto-reload') !== '0';
  var currentHash = '';
  var source = null;
  var reconnectTimer = 0;
  var pollTimer = 0;
  var pendingPayload = null;
  var formDirty = false;

  if (!groups.length || (!streamUrl && !stateUrl)) return;

  function watchedHash(payload){
    var sourceGroups = payload && payload.groups ? payload.groups : {};
    var state = {};
    groups.forEach(function(group){
      state[group] = String(sourceGroups[group] || '');
    });

    return JSON.stringify(state);
  }

  function isBusy(){
    var active = document.activeElement;
    if (formDirty) return true;
    if (document.querySelector('.modal-overlay[aria-hidden="false"]')) return true;
    if (!active) return false;
    if (active.isContentEditable) return true;
    return ['INPUT', 'TEXTAREA', 'SELECT'].indexOf(active.tagName) >= 0;
  }

  function ensureNotice(){
    var notice = document.getElementById('globalRealtimeNotice');
    if (notice) return notice;

    notice = document.createElement('button');
    notice.id = 'globalRealtimeNotice';
    notice.type = 'button';
    notice.textContent = 'Updates available. Refresh';
    notice.style.position = 'fixed';
    notice.style.right = '18px';
    notice.style.bottom = '18px';
    notice.style.zIndex = '9999';
    notice.style.border = '0';
    notice.style.borderRadius = '8px';
    notice.style.padding = '10px 14px';
    notice.style.boxShadow = '0 12px 28px rgba(15, 23, 42, .18)';
    notice.style.background = '#0f3bb8';
    notice.style.color = '#fff';
    notice.style.fontWeight = '800';
    notice.style.cursor = 'pointer';
    notice.hidden = true;
    notice.addEventListener('click', function(){
      window.location.reload();
    });
    document.body.appendChild(notice);

    return notice;
  }

  function showNotice(){
    ensureNotice().hidden = false;
  }

  function hideNotice(){
    var notice = document.getElementById('globalRealtimeNotice');
    if (notice) notice.hidden = true;
  }

  function requestRefresh(payload){
    document.dispatchEvent(new CustomEvent('jdn:global-realtime-change', {
      detail: payload || {}
    }));

    if (!autoReload) {
      return;
    }

    pendingPayload = payload || {};
    if (document.hidden || isBusy()) {
      showNotice();
      return;
    }

    hideNotice();
    window.location.reload();
  }

  function applyPayload(payload){
    if (!payload || !payload.ok) return;

    var nextHash = watchedHash(payload);
    if (currentHash === '') {
      currentHash = nextHash;
      return;
    }

    if (nextHash !== currentHash) {
      currentHash = nextHash;
      requestRefresh(payload);
    }
  }

  function schedulePoll(delay){
    if (!stateUrl || !window.fetch) return;
    window.clearTimeout(pollTimer);
    pollTimer = window.setTimeout(runPoll, delay);
  }

  function runPoll(){
    if (document.hidden) {
      schedulePoll(15000);
      return;
    }

    var separator = stateUrl.indexOf('?') === -1 ? '?' : '&';
    var scopedStateUrl = stateUrl + separator + 'groups=' + encodeURIComponent(groups.join(','));

    fetch(scopedStateUrl, {
      cache: 'no-store',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    }).then(function(response){
      if (!response.ok) throw new Error('Realtime state failed');
      return response.json();
    }).then(applyPayload).catch(function(){
      return null;
    }).finally(function(){
      schedulePoll(15000);
    });
  }

  function connectStream(){
    schedulePoll(1000);
  }

  document.addEventListener('input', function(event){
    if (event.target && event.target.closest && event.target.closest('form')) {
      formDirty = true;
    }
  }, true);
  document.addEventListener('change', function(event){
    if (event.target && event.target.closest && event.target.closest('form')) {
      formDirty = true;
    }
  }, true);
  document.addEventListener('submit', function(){
    formDirty = false;
  }, true);
  document.addEventListener('visibilitychange', function(){
    if (!document.hidden && pendingPayload && !isBusy()) {
      window.setTimeout(function(){
        if (pendingPayload && !isBusy()) {
          window.location.reload();
        }
      }, 500);
    }
  });
  window.addEventListener('beforeunload', function(){
    if (source) source.close();
    window.clearTimeout(reconnectTimer);
    window.clearTimeout(pollTimer);
  });

  connectStream();
})();
</script>
<?php endif; ?>

<?php if ($canRunBiometricsHeartbeat || $canRunAttendanceHeartbeat): ?>
<script>
(function(){
  if (!window.fetch) return;

  Array.prototype.forEach.call(document.querySelectorAll('[data-realtime-heartbeat]'), function(heartbeat){
    var url = heartbeat.getAttribute('data-url') || '';
    var csrfToken = heartbeat.getAttribute('data-csrf') || '';
    var interval = parseInt(heartbeat.getAttribute('data-interval') || '10000', 10);
    var timerId = 0;
    var isRunning = false;
    var leaseKey = 'jdn:realtime-heartbeat:' + url;

    if (!url || !csrfToken) return;
    if (!Number.isFinite(interval) || interval < 5000) {
      interval = 10000;
    }

    function schedule(delay){
      window.clearTimeout(timerId);
      timerId = window.setTimeout(runHeartbeat, delay);
    }

    function runHeartbeat(){
      if (isRunning) {
        schedule(interval);
        return;
      }

      if (document.hidden) {
        schedule(interval);
        return;
      }

      try {
        var now = Date.now();
        var lastRun = Number(window.localStorage.getItem(leaseKey) || '0');
        if (lastRun > 0 && (now - lastRun) < Math.max(5000, interval - 1000)) {
          schedule(interval);
          return;
        }
        window.localStorage.setItem(leaseKey, String(now));
      } catch (error) {}

      isRunning = true;

      fetch(url, {
        method: 'POST',
        cache: 'no-store',
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: '_csrf=' + encodeURIComponent(csrfToken)
      }).catch(function(){
        return null;
      }).finally(function(){
        isRunning = false;
        schedule(interval);
      });
    }

    document.addEventListener('visibilitychange', function(){
      if (!document.hidden) {
        schedule(1000);
      }
    });

    window.addEventListener('beforeunload', function(){
      window.clearTimeout(timerId);
    });

    schedule(1000);
  });
})();
</script>
<?php endif; ?>

<?php if (!$isAuthPage && Auth::check()): ?>
<style>
.idle-dvd-screensaver{
  position:fixed;
  inset:0;
  z-index:100000;
  overflow:hidden;
  visibility:hidden;
  opacity:0;
  pointer-events:none;
  background:
    radial-gradient(circle at 50% 35%, rgba(30,64,175,.24), transparent 48%),
    #020617;
  transition:opacity .2s ease, visibility 0s linear .2s;
}
.idle-dvd-screensaver.is-active{
  visibility:visible;
  opacity:1;
  transition:opacity .2s ease;
}
.idle-dvd-logo{
  position:absolute;
  top:0;
  left:0;
  width:min(380px, 72vw);
  aspect-ratio:3.45 / 1;
  overflow:hidden;
  background:transparent;
  will-change:transform;
}
.idle-dvd-logo img{
  display:none;
}
.idle-dvd-logo canvas{
  position:absolute;
  top:0;
  left:0;
  display:block;
  width:100%;
  height:100%;
  filter:hue-rotate(var(--dvd-hue, 0deg)) saturate(3.2) brightness(1.2);
  transition:filter .16s linear;
  user-select:none;
}
@media (prefers-reduced-motion: reduce){
  .idle-dvd-screensaver{ transition:none; }
}
</style>

<div id="idle-dvd-screensaver" class="idle-dvd-screensaver" aria-hidden="true">
  <div class="idle-dvd-logo" data-idle-dvd-logo role="img" aria-label="Timekeeping Management System">
    <img src="<?= htmlspecialchars($idleLogoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" data-idle-logo-source>
    <canvas data-idle-logo-canvas></canvas>
  </div>
</div>

<script>
(function(){
  var screensaver = document.getElementById('idle-dvd-screensaver');
  var logo = screensaver ? screensaver.querySelector('[data-idle-dvd-logo]') : null;
  var logoSource = logo ? logo.querySelector('[data-idle-logo-source]') : null;
  var logoCanvas = logo ? logo.querySelector('[data-idle-logo-canvas]') : null;
  var idleDelay = 30000;
  var idleTimer = 0;
  var animationFrame = 0;
  var active = false;
  var x = 0;
  var y = 0;
  var velocityX = 155;
  var velocityY = 125;
  var maxX = 0;
  var maxY = 0;
  var previousTime = 0;
  var logoHue = 0;

  if (!screensaver || !logo || !logoSource || !logoCanvas) return;

  function renderTransparentLogo(){
    var width = logoSource.naturalWidth;
    var height = logoSource.naturalHeight;
    var context;
    var imageData;
    var pixels;
    var minX = width;
    var minY = height;
    var maxX = -1;
    var maxY = -1;

    if (!width || !height) return;
    logoCanvas.width = width;
    logoCanvas.height = height;
    context = logoCanvas.getContext('2d', { willReadFrequently:true });
    if (!context) return;

    context.clearRect(0, 0, width, height);
    context.drawImage(logoSource, 0, 0);

    try {
      imageData = context.getImageData(0, 0, width, height);
      pixels = imageData.data;
      for (var index = 0; index < pixels.length; index += 4) {
        var distanceFromWhite = Math.max(
          255 - pixels[index],
          255 - pixels[index + 1],
          255 - pixels[index + 2]
        );
        var transparency = Math.max(0, Math.min(1, (distanceFromWhite - 4) / 28));
        pixels[index + 3] = Math.round(pixels[index + 3] * transparency);

        if (pixels[index + 3] > 8) {
          var pixelNumber = index / 4;
          var pixelX = pixelNumber % width;
          var pixelY = Math.floor(pixelNumber / width);
          minX = Math.min(minX, pixelX);
          minY = Math.min(minY, pixelY);
          maxX = Math.max(maxX, pixelX);
          maxY = Math.max(maxY, pixelY);
        }
      }
      context.putImageData(imageData, 0, 0);

      if (maxX >= minX && maxY >= minY) {
        var cropWidth = maxX - minX + 1;
        var cropHeight = maxY - minY + 1;
        var croppedCanvas = document.createElement('canvas');
        var croppedContext;
        croppedCanvas.width = cropWidth;
        croppedCanvas.height = cropHeight;
        croppedContext = croppedCanvas.getContext('2d');
        if (croppedContext) {
          croppedContext.drawImage(
            logoCanvas,
            minX, minY, cropWidth, cropHeight,
            0, 0, cropWidth, cropHeight
          );
          logoCanvas.width = cropWidth;
          logoCanvas.height = cropHeight;
          logoCanvas.getContext('2d').drawImage(croppedCanvas, 0, 0);
          logo.style.aspectRatio = cropWidth + ' / ' + cropHeight;
          updateBounds();
        }
      }
    } catch (error) {
      context.clearRect(0, 0, width, height);
    }
  }

  if (logoSource.complete && logoSource.naturalWidth) {
    renderTransparentLogo();
  } else {
    logoSource.addEventListener('load', renderTransparentLogo, { once:true });
  }

  function updateBounds(){
    var rect = logo.getBoundingClientRect();
    maxX = Math.max(0, window.innerWidth - rect.width);
    maxY = Math.max(0, window.innerHeight - rect.height);
    x = Math.min(Math.max(0, x), maxX);
    y = Math.min(Math.max(0, y), maxY);
  }

  function updateLogoColor(){
    logoHue = (logoHue + 67) % 360;
    logo.style.setProperty('--dvd-hue', logoHue + 'deg');
  }

  function animate(time){
    if (!active) return;

    if (!previousTime) previousTime = time;
    var elapsed = Math.min((time - previousTime) / 1000, .05);
    previousTime = time;
    x += velocityX * elapsed;
    y += velocityY * elapsed;

    var collided = false;
    if (x <= 0 || x >= maxX) {
      x = Math.min(Math.max(0, x), maxX);
      velocityX *= -1;
      collided = true;
    }
    if (y <= 0 || y >= maxY) {
      y = Math.min(Math.max(0, y), maxY);
      velocityY *= -1;
      collided = true;
    }
    if (collided) updateLogoColor();

    logo.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
    animationFrame = window.requestAnimationFrame(animate);
  }

  function showScreensaver(){
    if (document.hidden || active) {
      resetIdleTimer();
      return;
    }

    active = true;
    screensaver.classList.add('is-active');
    screensaver.setAttribute('aria-hidden', 'false');
    updateBounds();
    x = Math.random() * maxX;
    y = Math.random() * maxY;
    velocityX = (Math.random() < .5 ? -1 : 1) * 155;
    velocityY = (Math.random() < .5 ? -1 : 1) * 125;
    previousTime = 0;
    logo.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
    animationFrame = window.requestAnimationFrame(animate);
  }

  function hideScreensaver(){
    if (!active) return;
    active = false;
    screensaver.classList.remove('is-active');
    screensaver.setAttribute('aria-hidden', 'true');
    window.cancelAnimationFrame(animationFrame);
    animationFrame = 0;
  }

  function resetIdleTimer(){
    window.clearTimeout(idleTimer);
    idleTimer = window.setTimeout(showScreensaver, idleDelay);
  }

  function noteActivity(){
    hideScreensaver();
    resetIdleTimer();
  }

  ['mousemove', 'mousedown', 'keydown', 'input', 'touchstart', 'wheel', 'scroll'].forEach(function(eventName){
    window.addEventListener(eventName, noteActivity, { passive:true });
  });

  window.addEventListener('resize', updateBounds, { passive:true });
  document.addEventListener('visibilitychange', function(){
    hideScreensaver();
    if (!document.hidden) resetIdleTimer();
  });
  window.addEventListener('beforeunload', function(){
    window.clearTimeout(idleTimer);
    window.cancelAnimationFrame(animationFrame);
  });

  resetIdleTimer();
})();
</script>
<?php endif; ?>

</body>
</html>
