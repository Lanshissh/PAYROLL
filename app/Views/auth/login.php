<?php
use App\Core\CSRF;
use App\Core\Response;

$errorMessage = null;
$successMessage = null;

if (function_exists('flash_get')) {
    $errorMessage = flash_get('error');
    $successMessage = flash_get('success');
}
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
  font-size:70px;
  line-height:1.08;
  font-weight:900;
  color:#163355;
}

.auth-system-title{
  margin:14px 0 8px;
  font-size:22px;
  line-height:1.2;
  font-weight:800;
  color:#163355;
  letter-spacing:.02em;
}

.auth-subtitle{
  margin:8px 0 28px;
  font-size:16px;
  color:var(--muted);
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
  padding:12px 18px 12px 52px;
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

.auth-options{
  display:flex;
  align-items:center;
  justify-content:flex-start;
  gap:12px;
  margin:16px 0 24px;
  font-size:14px;
  color:var(--muted);
}

.remember-me{
  display:flex;
  align-items:center;
  gap:8px;
}

.remember-me input{
  width:18px;
  height:18px;
  accent-color:#0d4f91;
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

  .auth-system-title{
    font-size:18px;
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

  .auth-options{
    flex-direction:column;
    align-items:flex-start;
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
        <h3 class="auth-title">Sign in</h3>
        <div class="auth-subtitle">Enter your system user credentials to continue</div>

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

        <form method="post" action="<?= e(Response::url('/login')) ?>">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

          <div class="auth-field">
            <div class="auth-input-wrap">
              <span class="auth-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4Zm0 2c-3.33 0-6 1.79-6 4v1h12v-1c0-2.21-2.67-4-6-4Z"/></svg>
              </span>
              <input id="username" class="input" name="username" placeholder="User Name" required autofocus>
            </div>
          </div>

          <div class="auth-field">
            <div class="auth-input-wrap">
              <span class="auth-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 1 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2Zm-6-2a2 2 0 1 1 4 0v2h-4Zm6 13H7v-9h10Z"/></svg>
              </span>
              <input id="password" type="password" class="input" name="password" placeholder="Password" required>
              <button class="password-toggle" type="button" data-password-toggle>Show</button>
            </div>
          </div>

          <div class="auth-options">
            <label class="remember-me">
              <input type="checkbox" name="remember_me" value="1">
              <span>Remember me</span>
            </label>
          </div>

          <button class="btn primary" type="submit">Sign in</button>

          <div class="auth-footer">
            &copy; <?= date('Y') ?> Timekeeping Management System.
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var toggle = document.querySelector('[data-password-toggle]');
  var password = document.getElementById('password');

  if (!toggle || !password) {
    return;
  }

  toggle.addEventListener('click', function () {
    var isHidden = password.type === 'password';
    password.type = isHidden ? 'text' : 'password';
    toggle.textContent = isHidden ? 'Hide' : 'Show';
  });
});
</script>
