<?php
use App\Core\CSRF;
use App\Core\Response;

$errorMessage = null;
$successMessage = null;

if (function_exists('flash_get')) {
    $errorMessage = flash_get('error');
    $successMessage = flash_get('success');
}

$displayName = trim((string)($user['name'] ?? ''));
$username = trim((string)($user['username'] ?? ''));
$isForced = !empty($isForced);
?>

<script>
(function(){
  try {
    var theme = localStorage.getItem('jdn_theme');
    document.documentElement.setAttribute('data-theme', theme === 'dark' ? 'dark' : 'light');
  } catch (e) {
    document.documentElement.setAttribute('data-theme', 'light');
  }
})();
</script>

<style>
:root{
  --page:#f4f7fb;
  --panel:#ffffff;
  --ink:#18314f;
  --muted:#6d7c90;
  --line:#dbe4f0;
  --primary:#0d4f91;
  --primary-hover:#0a447d;
  --accent:#18a999;
  --danger-bg:#fff1f2;
  --danger-border:#fecdd3;
  --danger-text:#9f1239;
  --success-bg:#ecfdf5;
  --success-border:#a7f3d0;
  --success-text:#065f46;
}

html[data-theme="dark"]{
  --page:#0f131b;
  --panel:#171e2a;
  --ink:#e8edf5;
  --muted:#9aa7b8;
  --line:#2b3546;
  --primary:#5db7ff;
  --primary-hover:#38bdf8;
  --danger-bg:rgba(251,113,133,.14);
  --danger-border:rgba(251,113,133,.30);
  --danger-text:#fda4af;
  --success-bg:rgba(74,222,128,.14);
  --success-border:rgba(74,222,128,.28);
  --success-text:#86efac;
  color-scheme:dark;
}

html,
body{
  min-height:100%;
  margin:0;
}

body{
  font-family:"Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
  background:var(--page);
}

*{
  box-sizing:border-box;
}

.password-page{
  min-height:100vh;
  display:grid;
  grid-template-columns:minmax(320px, .86fr) minmax(360px, 1fr);
}

.password-side{
  color:#fff;
  background:
    linear-gradient(135deg, rgba(13,79,145,.94), rgba(24,169,153,.86)),
    url("<?= e(Response::url('/assets/images/background.png')) ?>");
  background-size:cover;
  background-position:center;
  padding:72px;
  display:flex;
  align-items:center;
}

.password-side-inner{
  max-width:470px;
}

.password-kicker{
  margin:0 0 14px;
  font-size:14px;
  font-weight:800;
  text-transform:uppercase;
}

.password-side h1{
  margin:0 0 18px;
  font-size:48px;
  line-height:1.05;
  font-weight:900;
}

.password-side p{
  margin:0;
  font-size:18px;
  line-height:1.65;
  color:rgba(255,255,255,.84);
}

.password-main{
  display:flex;
  align-items:center;
  justify-content:center;
  padding:48px 28px;
  background:var(--panel);
}

.password-panel{
  width:100%;
  max-width:460px;
}

.password-title{
  margin:0 0 10px;
  font-size:38px;
  line-height:1.1;
  color:var(--ink);
  font-weight:900;
}

.password-subtitle{
  margin:0 0 22px;
  color:var(--muted);
  font-size:15px;
  line-height:1.55;
}

.account-chip{
  display:inline-flex;
  align-items:center;
  gap:8px;
  max-width:100%;
  margin:0 0 22px;
  padding:8px 10px;
  border:1px solid var(--line);
  border-radius:8px;
  color:var(--ink);
  background:color-mix(in srgb, var(--panel) 92%, var(--ink) 8%);
  font-size:13px;
  font-weight:700;
}

.account-chip span{
  min-width:0;
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
}

.alert{
  border:1px solid;
  border-radius:8px;
  padding:12px 14px;
  font-size:13px;
  margin-bottom:14px;
}

.alert.error{
  background:var(--danger-bg);
  border-color:var(--danger-border);
  color:var(--danger-text);
}

.alert.success{
  background:var(--success-bg);
  border-color:var(--success-border);
  color:var(--success-text);
}

.form-field{
  margin-bottom:14px;
}

.form-label{
  display:block;
  margin-bottom:7px;
  color:var(--ink);
  font-size:13px;
  font-weight:800;
}

.password-input{
  width:100%;
  height:52px;
  border:1px solid var(--line);
  border-radius:8px;
  padding:12px 14px;
  font-size:16px;
  color:var(--ink);
  background:color-mix(in srgb, var(--panel) 92%, var(--ink) 8%);
  outline:none;
  transition:.2s ease;
}

.password-input:focus{
  border-color:#80b8ec;
  background:var(--panel);
  box-shadow:0 0 0 3px rgba(13,79,145,.12);
}

html[data-theme="dark"] .password-input:focus{
  box-shadow:0 0 0 3px rgba(93,183,255,.16);
}

.password-help{
  margin:2px 0 20px;
  color:var(--muted);
  font-size:13px;
  line-height:1.45;
}

.button-row{
  display:flex;
  gap:12px;
  align-items:center;
  flex-wrap:wrap;
}

.btn-primary{
  height:52px;
  border:none;
  border-radius:8px;
  padding:0 22px;
  background:var(--primary);
  color:#fff;
  font-size:16px;
  font-weight:800;
  cursor:pointer;
  box-shadow:0 10px 20px rgba(13,79,145,.18);
}

.btn-primary:hover{
  background:var(--primary-hover);
}

.logout-form{
  margin-top:18px;
}

.btn-link{
  border:none;
  padding:0;
  background:none;
  color:var(--primary);
  font-size:14px;
  font-weight:800;
  cursor:pointer;
}

@media (max-width: 820px){
  .password-page{
    grid-template-columns:1fr;
  }

  .password-side{
    padding:44px 28px;
  }

  .password-side h1{
    font-size:36px;
  }

  .password-side p{
    font-size:16px;
  }

  .password-main{
    align-items:flex-start;
  }
}
</style>

<div class="password-page">
  <section class="password-side" aria-label="Password security">
    <div class="password-side-inner">
      <p class="password-kicker"><?= $isForced ? 'First login' : 'Account security' ?></p>
      <h1><?= $isForced ? 'Set your own password' : 'Keep your access secure' ?></h1>
      <p><?= $isForced ? 'Before you continue, replace the temporary password with one only you know.' : 'Update your password whenever you need a fresh one.' ?></p>
    </div>
  </section>

  <main class="password-main">
    <div class="password-panel">
      <h2 class="password-title">Change password</h2>
      <p class="password-subtitle">Use at least 8 characters and choose something different from your current password.</p>

      <?php if ($displayName !== '' || $username !== ''): ?>
        <div class="account-chip" title="<?= e(trim($displayName . ' ' . $username)) ?>">
          <strong>Account</strong>
          <span><?= e($displayName !== '' ? $displayName : $username) ?><?= $username !== '' ? ' (' . e($username) . ')' : '' ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($errorMessage)): ?>
        <div class="alert error">
          <?= e($errorMessage) ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($successMessage)): ?>
        <div class="alert success">
          <?= e($successMessage) ?>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= e(Response::url('/change-password')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <div class="form-field">
          <label class="form-label" for="current_password">Current password</label>
          <input class="password-input" type="password" id="current_password" name="current_password" autocomplete="current-password" required autofocus>
        </div>

        <div class="form-field">
          <label class="form-label" for="new_password">New password</label>
          <input class="password-input" type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>
        </div>

        <div class="form-field">
          <label class="form-label" for="confirm_password">Confirm new password</label>
          <input class="password-input" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="8" required>
        </div>

        <p class="password-help"><?= $isForced ? 'You will be sent to your dashboard after this password is saved.' : 'Your next sign in will use the new password.' ?></p>

        <div class="button-row">
          <button class="btn-primary" type="submit">Save password</button>
        </div>
      </form>

      <form class="logout-form" method="post" action="<?= e(Response::url('/logout')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
        <button class="btn-link" type="submit">Sign out instead</button>
      </form>
    </div>
  </main>
</div>
