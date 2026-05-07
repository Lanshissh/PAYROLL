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
$canRunBiometricsHeartbeat = !$isAuthPage && $role === 'admin';
$canRunAttendanceHeartbeat = !$isAuthPage && $path !== '/attendance' && in_array($role, ['admin', 'operation'], true);
$globalRealtimeGroupsByPath = [
  '/' => 'directory,timekeeping,manpower,payroll',
  '/users' => 'directory',
  '/buildings' => 'directory',
  '/companies' => 'directory',
  '/agencies' => 'directory',
  '/employees' => 'directory,manpower,timekeeping',
  '/manpower' => 'directory,manpower,timekeeping',
  '/calendar' => 'directory,timekeeping',
  '/holidays' => 'directory,timekeeping,payroll',
  '/payroll' => 'directory,timekeeping,payroll',
  '/payroll/analytics' => 'directory,timekeeping,payroll',
  '/payroll/show' => 'directory,timekeeping,payroll',
  '/payroll/voucher' => 'directory,timekeeping,payroll',
  '/position' => 'directory,payroll',
  '/rates' => 'directory,payroll',
  '/taxes' => 'directory,payroll',
  '/audit-logs' => 'audit',
];
$globalRealtimeGroups = (string)($globalRealtimeGroupsByPath[$path] ?? '');
$canRunGlobalRealtime = !$isAuthPage && Auth::check() && $globalRealtimeGroups !== '';
$appJsPath = __DIR__ . '/../../../public/assets/app.js';
$appJsVersion = is_file($appJsPath) ? (string)filemtime($appJsPath) : '1';
?>

<?php if (!$isAuthPage): ?>
    </div> <!-- /.container -->
  </main>
</div> <!-- /.layout -->

<style>
.app-footer{
  margin-top:8px;
  margin-left:calc(var(--sb-w, 80px) + 12px);
  padding:0 24px 18px;
  transition:margin-left .26s cubic-bezier(.4,0,.2,1);
}
.app-footer-inner{
  max-width:1480px;
  margin:0 auto;
  min-height:56px;
  display:grid;
  grid-template-columns:minmax(220px, 1fr) auto minmax(220px, 1fr);
  align-items:center;
  gap:12px;
  padding:12px 18px;
  background:var(--card,#fff);
  border:1px solid var(--border,#e2e8f0);
  border-radius:16px;
  box-shadow:var(--shadow-card,0 2px 8px rgba(15,23,42,.04));
}
.app-footer-brand{
  display:inline-flex;
  align-items:center;
  gap:7px;
  min-width:0;
  font-size:12px;
  font-weight:800;
  color:var(--accent,#002faa);
  letter-spacing:.02em;
  white-space:nowrap;
}
.app-footer-brand svg{
  flex:0 0 14px;
}
.app-footer-copy{
  font-size:11px;
  color:var(--muted,#64748b);
  font-weight:500;
  text-align:center;
  white-space:nowrap;
}
.app-footer-links{
  display:flex;
  gap:14px;
  align-items:center;
  justify-content:flex-end;
  min-width:0;
}
.app-footer-links a{
  font-size:11px;
  color:var(--muted,#64748b);
  text-decoration:none;
  font-weight:600;
  transition:color .12s;
}
.app-footer-links a:hover{
  color:var(--accent,#002faa);
  text-decoration:none;
}
html[data-theme="dark"] .app-footer-inner{
  background:#171c26 !important;
  border-color:#2b3546 !important;
}
html[data-theme="dark"] .app-footer-brand{
  color:#8ecbff !important;
}
html[data-theme="dark"] .app-footer-copy,
html[data-theme="dark"] .app-footer-links a{
  color:#9aa7b8 !important;
}
html[data-theme="dark"] .app-footer-links a:hover{
  color:#8ecbff !important;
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
    justify-items:center;
    text-align:center;
    gap:8px;
    padding:14px 16px;
  }
  .app-footer-links{
    justify-content:center;
    flex-wrap:wrap;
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
  .app-footer-links{
    justify-content:flex-start;
  }
}
</style>
<div class="app-footer">
  <div class="app-footer-inner">
    <span class="app-footer-brand">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l3 3"/></svg>
      Timekeeping Management System
    </span>
    <span class="app-footer-copy">&copy; <?= date('Y') ?> Timekeeping Management System. All rights reserved.</span>
    <nav class="app-footer-links" aria-label="Footer navigation">
      <a href="<?= e(\App\Core\Response::url('/')) ?>">Dashboard</a>
      <a href="<?= e(\App\Core\Response::url('/calendar')) ?>">Calendar</a>
      <a href="<?= e(\App\Core\Response::url('/inbox')) ?>">Inbox</a>
    </nav>
  </div>
</div>
<?php endif; ?>

<?php if ($canRunBiometricsHeartbeat): ?>
<div
  id="biometrics-realtime-heartbeat"
  data-realtime-heartbeat="1"
  data-url="<?= e(Response::url('/biometrics/realtime-heartbeat')) ?>"
  data-csrf="<?= e(CSRF::token()) ?>"
  data-interval="10000"
  hidden
></div>
<?php endif; ?>
<?php if ($canRunAttendanceHeartbeat): ?>
<div
  id="attendance-realtime-heartbeat"
  data-realtime-heartbeat="1"
  data-url="<?= e(Response::url('/attendance/realtime-heartbeat')) ?>"
  data-csrf="<?= e(CSRF::token()) ?>"
  data-interval="10000"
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
      schedulePoll(5000);
      return;
    }

    fetch(stateUrl, {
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
      schedulePoll(5000);
    });
  }

  function connectStream(){
    window.clearTimeout(reconnectTimer);

    if (!streamUrl || !('EventSource' in window)) {
      schedulePoll(1000);
      return;
    }

    if (source) {
      source.close();
      source = null;
    }

    source = new EventSource(streamUrl);
    source.addEventListener('state', function(event){
      try {
        applyPayload(JSON.parse(event.data || '{}'));
      } catch (e) {}
    });
    source.addEventListener('done', function(){
      if (source) {
        source.close();
        source = null;
      }
      reconnectTimer = window.setTimeout(connectStream, 1000);
    });
    source.onerror = function(){
      if (source) {
        source.close();
        source = null;
      }
      reconnectTimer = window.setTimeout(connectStream, 3000);
    };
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

</body>
</html>
