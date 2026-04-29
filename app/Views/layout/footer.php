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
$canRunBiometricsHeartbeat = !$isAuthPage && in_array($role, ['admin', 'operation'], true);
$canRunAttendanceHeartbeat = !$isAuthPage && $path !== '/attendance' && in_array($role, ['admin', 'operation'], true);
$appJsPath = __DIR__ . '/../../../public/assets/app.js';
$appJsVersion = is_file($appJsPath) ? (string)filemtime($appJsPath) : '1';
?>

<?php if (!$isAuthPage): ?>
    </div> <!-- /.container -->
  </main>
</div> <!-- /.layout -->

<div class="container footer">&copy; <?= date('Y') ?> Timekeeping Management System</div>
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

<script src="<?= e(Response::url('/assets/app.js') . '?v=' . $appJsVersion) ?>"></script>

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
