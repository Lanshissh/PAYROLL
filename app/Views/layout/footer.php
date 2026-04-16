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

$isAuthPage = in_array($path, ['/login', '/register', '/forgot-password', '/change-password'], true);
$appJsPath = __DIR__ . '/../../../public/assets/app.js';
$appJsVersion = is_file($appJsPath) ? (string)filemtime($appJsPath) : '1';
?>

<?php if (!$isAuthPage): ?>
    </div> <!-- /.container -->
  </main>
</div> <!-- /.layout -->

<div class="container footer">© <?= date('Y') ?> Timekeeping Management System</div>
<?php endif; ?>

<script src="<?= e(Response::url('/assets/app.js') . '?v=' . $appJsVersion) ?>"></script>

</body>
</html>
