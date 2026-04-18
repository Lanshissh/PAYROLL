<?php
use App\Core\CSRF;
use App\Core\Response;

$errorMessage = null;
$successMessage = null;

if (function_exists('flash_get')) {
    $errorMessage = flash_get('error');
    $successMessage = flash_get('success');
}

$displayName = trim((string) ($user['name'] ?? ''));
$username = trim((string) ($user['username'] ?? ''));
$isForced = !empty($isForced);
$accountLabel = $displayName !== '' ? $displayName : $username;
?>

<style>
:root{
  --page-bg-start:#0f6fca;
  --page-bg-end:#0b4f92;
  --panel-blue:#0c5fb3;
  --panel-blue-dark:#0a4b8e;
  --panel-blue-light:#1b84de;
  --card:#ffffff;
  --line:#dbe4f0;
  --text:#18314f;
  --muted:#7a8798;
  --button:#0d4f91;
  --button-hover:#0a447d;
  --danger-bg:#fff1f2;
  --danger-border:#fecdd3;
  --danger-text:#9f1239;
  --success-bg:#ecfdf5;
  --success-border:#a7f3d0;
  --success-text:#065f46;
}

html, body{
  height:100%;
  margin:0;
}

body{
  font-family:"Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
  background:linear-gradient(180deg, var(--page-bg-start), var(--page-bg-end));
}

*{
  box-sizing:border-box;
}

.auth-wrapper{
  min-height:100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:0;
}

.auth-shell{
  width:100vw;
  min-height:100vh;
  border-radius:0;
  overflow:hidden;
  background:var(--card);
  display:grid;
  grid-template-columns:1fr 1fr;
  position:relative;
}

.auth-left,
.auth-right{
  position:relative;
  z-index:1;
}

.auth-left{
  padding:88px 78px;
  background:linear-gradient(180deg, var(--panel-blue-light), var(--panel-blue-dark));
  color:#fff;
  display:flex;
  align-items:center;
  overflow:hidden;
}

.auth-left::before{
  content:"";
  position:absolute;
  width:540px;
  height:540px;
  border-radius:50%;
  top:-210px;
  right:-230px;
  background:rgba(255,255,255,.96);
}

.auth-left::after{
  content:"";
  position:absolute;
  width:280px;
  height:280px;
  border-radius:50%;
  left:-95px;
  bottom:-115px;
  background:linear-gradient(180deg, #1b84de, #0d57a1);
  box-shadow:20px -10px 40px rgba(4,27,58,.2);
}

.auth-welcome{
  max-width:430px;
  position:relative;
  z-index:1;
}

.auth-welcome h1{
  margin:0 0 12px;
  font-size:64px;
  line-height:.95;
  letter-spacing:.04em;
  font-weight:900;
}

.auth-welcome h2{
  margin:0 0 20px;
  font-size:29px;
  line-height:1.2;
  font-weight:800;
  letter-spacing:.08em;
}

.auth-welcome p{
  margin:0;
  font-size:18px;
  line-height:1.75;
  color:rgba(255,255,255,.82);
}

.auth-center-orb{
  position:absolute;
  width:210px;
  height:210px;
  border-radius:50%;
  left:33%;
  bottom:40px;
  background:linear-gradient(180deg, #1e8bef, #0a4b8e);
  box-shadow:0 18px 30px rgba(2,31,67,.3);
  z-index:2;
}

.auth-right{
  padding:92px 82px 56px;
  background:#ffffff;
  display:flex;
  align-items:center;
  justify-content:center;
  overflow:hidden;
}

.auth-right::before{
  content:"";
  position:absolute;
  width:260px;
  height:260px;
  border-radius:50%;
  right:-130px;
  bottom:-150px;
  background:linear-gradient(180deg, #1a83dd, #0b4f92);
}

.auth-panel{
  width:100%;
  max-width:450px;
  position:relative;
  z-index:1;
}

.auth-title{
  margin:0;
  font-size:58px;
  line-height:1.08;
  font-weight:900;
  color:#163355;
}

.auth-subtitle{
  margin:8px 0 22px;
  font-size:16px;
  color:var(--muted);
  line-height:1.6;
}

.account-chip{
  display:flex;
  align-items:center;
  gap:10px;
  min-height:58px;
  margin:0 0 14px;
  padding:12px 16px;
  border:1px solid transparent;
  border-radius:12px;
  background:#eef2f7;
  color:var(--text);
}

.account-chip strong{
  flex:0 0 auto;
  font-size:13px;
  font-weight:800;
  letter-spacing:.06em;
  text-transform:uppercase;
  color:#57708e;
}

.account-chip span{
  min-width:0;
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
  font-size:16px;
  font-weight:700;
}

.alert{
  border:1px solid;
  border-radius:12px;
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

.auth-field{
  margin-bottom:14px;
}

.auth-input-wrap{
  position:relative;
}

.auth-icon{
  position:absolute;
  left:14px;
  top:50%;
  transform:translateY(-50%);
  width:20px;
  height:20px;
  color:#1d1d1d;
  opacity:.7;
  pointer-events:none;
}

.input{
  width:100%;
  height:58px;
  border:1px solid transparent;
  border-radius:12px;
  padding:12px 72px 12px 52px;
  font-size:18px;
  background:#eef2f7;
  color:var(--text);
  outline:none;
  transition:.2s ease;
}

.input:focus{
  border-color:#8ebef0;
  background:#fff;
  box-shadow:0 0 0 3px rgba(17,111,202,.12);
}

.password-toggle{
  position:absolute;
  right:18px;
  top:50%;
  transform:translateY(-50%);
  border:none;
  background:none;
  color:#0d4f91;
  font-size:13px;
  font-weight:800;
  letter-spacing:.06em;
  cursor:pointer;
  text-transform:uppercase;
}

.password-help{
  margin:14px 0 24px;
  font-size:14px;
  line-height:1.7;
  color:var(--muted);
}

.btn.primary{
  width:100%;
  height:58px;
  border:none;
  border-radius:12px;
  background:var(--button);
  color:#fff;
  font-size:18px;
  font-weight:800;
  cursor:pointer;
  transition:.2s ease;
  box-shadow:0 10px 20px rgba(13,79,145,.18);
}

.btn.primary:hover{
  background:var(--button-hover);
}

.logout-form{
  margin-top:16px;
}

.auth-link{
  border:none;
  padding:0;
  background:none;
  color:#0d4f91;
  font-size:16px;
  font-weight:800;
  cursor:pointer;
}

.auth-footer{
  margin-top:26px;
  text-align:center;
  font-size:14px;
  color:var(--muted);
}

@media (max-width: 980px){
  .auth-shell{
    grid-template-columns:1fr;
    width:min(100%, 720px);
    min-height:auto;
    border-radius:24px;
    margin:24px 0;
    box-shadow:0 24px 60px rgba(3,25,55,.28);
  }

  .auth-left{
    min-height:280px;
    padding:46px 34px 70px;
  }

  .auth-left::before{
    width:280px;
    height:280px;
    top:-120px;
    right:-80px;
  }

  .auth-center-orb{
    width:128px;
    height:128px;
    left:auto;
    right:22px;
    bottom:-20px;
  }

  .auth-right{
    padding:44px 26px 34px;
  }

  .auth-title{
    font-size:44px;
    line-height:1.05;
  }
}

@media (max-width: 640px){
  .auth-wrapper{
    padding:16px;
  }

  .auth-left{
    padding:40px 24px 68px;
  }

  .auth-right{
    padding:36px 18px 28px;
  }

  .auth-title{
    font-size:38px;
    line-height:1.05;
  }

  .auth-welcome h1{
    font-size:48px;
  }

  .auth-welcome h2{
    font-size:22px;
  }

  .auth-welcome p{
    font-size:15px;
  }

  .account-chip{
    align-items:flex-start;
    flex-direction:column;
  }
}
</style>

<div class="auth-wrapper">
  <div class="auth-shell">
    <div class="auth-left">
      <div class="auth-welcome">
        <h1>WELCOME</h1>
        <h2>TIMEKEEPING MANAGEMENT SYSTEM</h2>
        <p>Manage attendance, review records, and access timekeeping tools from one secure portal.</p>
      </div>
      <div class="auth-center-orb"></div>
    </div>

    <div class="auth-right">
      <div class="auth-panel">
        <h3 class="auth-title">Change password</h3>
        <div class="auth-subtitle">
          <?= $isForced ? 'Set your password before continuing to your account.' : 'Use at least 8 characters and choose something different from your current password.' ?>
        </div>

        <?php if ($accountLabel !== ''): ?>
          <div class="account-chip" title="<?= e(trim($accountLabel . ' ' . $username)) ?>">
            <strong>Account</strong>
            <span>
              <?= e($accountLabel) ?><?= $username !== '' && $username !== $accountLabel ? ' (' . e($username) . ')' : '' ?>
            </span>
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

          <div class="auth-field">
            <div class="auth-input-wrap">
              <span class="auth-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 1 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2Zm-6-2a2 2 0 1 1 4 0v2h-4Zm6 13H7v-9h10Z"/></svg>
              </span>
              <input id="current_password" type="password" class="input" name="current_password" placeholder="Current Password" autocomplete="current-password" required autofocus>
              <button class="password-toggle" type="button" data-password-toggle="current_password">Show</button>
            </div>
          </div>

          <div class="auth-field">
            <div class="auth-input-wrap">
              <span class="auth-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 1 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2Zm-6-2a2 2 0 1 1 4 0v2h-4Zm6 13H7v-9h10Z"/></svg>
              </span>
              <input id="new_password" type="password" class="input" name="new_password" placeholder="New Password" autocomplete="new-password" minlength="8" required>
              <button class="password-toggle" type="button" data-password-toggle="new_password">Show</button>
            </div>
          </div>

          <div class="auth-field">
            <div class="auth-input-wrap">
              <span class="auth-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 1 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2Zm-6-2a2 2 0 1 1 4 0v2h-4Zm6 13H7v-9h10Z"/></svg>
              </span>
              <input id="confirm_password" type="password" class="input" name="confirm_password" placeholder="Confirm New Password" autocomplete="new-password" minlength="8" required>
              <button class="password-toggle" type="button" data-password-toggle="confirm_password">Show</button>
            </div>
          </div>

          <div class="password-help">
            <?= $isForced ? 'You will be sent to your dashboard after this password is saved.' : 'Your next sign in will use the new password.' ?>
          </div>

          <button class="btn primary" type="submit">Save password</button>
        </form>

        <form class="logout-form" method="post" action="<?= e(Response::url('/logout')) ?>">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <button class="auth-link" type="submit">Sign out instead</button>
        </form>

        <div class="auth-footer">
          &copy; <?= date('Y') ?> Timekeeping Management System.
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-password-toggle]').forEach(function (toggle) {
    var targetId = toggle.getAttribute('data-password-toggle');
    var input = document.getElementById(targetId);

    if (!input) {
      return;
    }

    toggle.addEventListener('click', function () {
      var isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      toggle.textContent = isHidden ? 'Hide' : 'Show';
    });
  });
});
</script>
