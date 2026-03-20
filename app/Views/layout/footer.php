<?php
use App\Core\Response;

// Normalize path same way as header (subfolder-safe)
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = Response::basePath();
if ($base !== '' && $base !== '/' && str_starts_with($path, $base)) {
  $path = substr($path, strlen($base));
  if ($path === '') $path = '/';
}
if ($path !== '/' && str_ends_with($path, '/')) $path = rtrim($path, '/');

$isAuthPage = in_array($path, ['/login', '/register', '/forgot-password'], true);
?>

<?php if (!$isAuthPage): ?>
    </div> <!-- /.container -->
  </main>
</div> <!-- /.layout -->

<div class="container footer">© <?= date('Y') ?> JDN Payroll</div>
<?php endif; ?>

<script src="<?= e(Response::url('/assets/app.js')) ?>"></script>

<?php if (!$isAuthPage): ?>
<script>
(function(){
  const btn = document.getElementById('mobileMenuBtn');
  const backdrop = document.getElementById('sideBackdrop');
  const side = document.getElementById('sideOverlay');

  if (!btn || !backdrop || !side) return;

  const open = () => document.body.classList.add('sidebar-open');
  const close = () => document.body.classList.remove('sidebar-open');
  const toggle = () => document.body.classList.toggle('sidebar-open');

  btn.addEventListener('click', function(e){
    e.preventDefault();
    toggle();
  });

  backdrop.addEventListener('click', function(){
    close();
  });

  // Close drawer after clicking a nav link (mobile UX)
  side.addEventListener('click', function(e){
    const a = e.target.closest('a.navitem');
    if (a) close();
  });

  // Close on ESC
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') close();
  });
})();
</script>
<?php endif; ?>

</body>
</html>