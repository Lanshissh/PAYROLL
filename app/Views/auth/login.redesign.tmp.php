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
  padding:28px;
}

.auth-shell{
  width:min(100%, 1180px);
  min-height:560px;
  border-radius:24px;
  overflow:hidden;
  background:var(--card);
  display:grid;
  grid-template-columns:1fr 1fr;
  box-shadow:0 24px 60px rgba(3,25,55,.28);
  position:relative;
}

.auth-left,
.auth-right{
  position:relative;
  z-index:1;
}

.auth-left{
  padding:72px 64px;
  background:linear-gradient(180deg, var(--panel-blue-light), var(--panel-blue-dark));
  color:#fff;
  display:flex;
  align-items:center;
  overflow:hidden;
}

.auth-left::before{
  content:"";
  position:absolute;
  width:420px;
  height:420px;
  border-radius:50%;
  top:-110px;
  right:-120px;
  background:rgba(255,255,255,.96);
}

.auth-left::after{
  content:"";
  position:absolute;
  width:220px;
  height:220px;
  border-radius:50%;
  left:-70px;
  bottom:-90px;
  background:linear-gradient(180deg, #1b84de, #0d57a1);
  box-shadow:20px -10px 40px rgba(4,27,58,.2);
}

.auth-welcome{
  max-width:320px;
  position:relative;
  z-index:1;
}

.auth-welcome h1{
  margin:0 0 12px;
  font-size:52px;
  line-height:.95;
  letter-spacing:.04em;
  font-weight:900;
}

.auth-welcome h2{
  margin:0 0 20px;
  font-size:23px;
  line-height:1.2;
  font-weight:800;
  letter-spacing:.08em;
}

.auth-welcome p{
  margin:0;
  font-size:14px;
  line-height:1.8;
  color:rgba(255,255,255,.82);
}

.auth-center-orb{
  position:absolute;
  width:170px;
  height:170px;
  border-radius:50%;
  left:34%;
  bottom:34px;
  background:linear-gradient(180deg, #1e8bef, #0a4b8e);
  box-shadow:0 18px 30px rgba(2,31,67,.3);
  z-index:2;
}

.auth-right{
  padding:68px 58px 54px;
  background:#ffffff;
  display:flex;
  align-items:center;
  justify-content:center;
  overflow:hidden;
}

.auth-right::before{
  content:"";
  position:absolute;
  width:240px;
  height:240px;
  border-radius:50%;
  right:-120px;
  bottom:-150px;
  background:linear-gradient(180deg, #1a83dd, #0b4f92);
}

.auth-panel{
  width:100%;
  max-width:360px;
  position:relative;
  z-index:1;
}

.auth-title{
  margin:0;
  font-size:54px;
  line-height:.95;
  font-weight:900;
  color:#163355;
}

.auth-system-title{
  margin:14px 0 8px;
  font-size:20px;
  line-height:1.2;
  font-weight:800;
  color:#163355;
  letter-spacing:.02em;
}

.auth-subtitle{
  margin:0 0 28px;
  font-size:13px;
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
  width:18px;
  height:18px;
  color:#1d1d1d;
  opacity:.7;
  pointer-events:none;
}

.input{
  width:100%;
  height:46px;
  border:1px solid transparent;
  border-radius:8px;
  padding:12px 14px 12px 42px;
  font-size:14px;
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
  right:12px;
  top:50%;
  transform:translateY(-50%);
  border:none;
  background:none;
  color:#0d4f91;
  font-size:11px;
  font-weight:800;
  letter-spacing:.06em;
  cursor:pointer;
  text-transform:uppercase;
}

.auth-options{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  margin:12px 0 18px;
  font-size:12px;
  color:var(--muted);
}

.remember-me{
  display:flex;
  align-items:center;
  gap:8px;
}

.remember-me input{
  width:14px;
  height:14px;
  accent-color:#0d4f91;
}

.auth-link{
  color:#0d4f91;
  text-decoration:none;
  font-weight:700;
}

.auth-link:hover{
  text-decoration:underline;
}

.btn.primary{
  width:100%;
  height:46px;
  border:none;
  border-radius:8px;
  background:var(--button);
  color:#fff;
  font-size:15px;
  font-weight:800;
  cursor:pointer;
  transition:.2s ease;
  box-shadow:0 10px 20px rgba(13,79,145,.18);
}

.btn.primary:hover{
  background:var(--button-hover);
}

.auth-divider{
  display:flex;
  align-items:center;
  gap:12px;
  margin:12px 0;
  color:var(--muted);
  font-size:12px;
}

.auth-divider::before,
.auth-divider::after{
  content:"";
  flex:1;
  height:1px;
  background:#ccd6e4;
}

.btn.secondary{
  width:100%;
  height:46px;
  border-radius:8px;
  border:1.5px solid #1b1b1b;
  background:#fff;
  color:#1b1b1b;
  font-size:15px;
  font-weight:400;
}

.auth-footer{
  margin-top:18px;
  text-align:center;
  font-size:12px;
  color:var(--muted);
}

.auth-signup{
  margin-top:18px;
  text-align:center;
  font-size:12px;
  color:var(--muted);
}

@media (max-width: 980px){
  .auth-shell{
    grid-template-columns:1fr;
    max-width:540px;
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
  }

  .auth-system-title{
    font-size:18px;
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
        <p>Manage attendance, review records, and access payroll-related timekeeping tools from one secure portal.</p>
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
            <a class="auth-link" href="#">Forgot Password?</a>
          </div>

          <button class="btn primary" type="submit">Sing in</button>

          <div class="auth-divider">Or</div>

          <button class="btn secondary" type="button">Sing in with other</button>

          <div class="auth-signup">
            Don't have an account?
            <a class="auth-link" href="#">Sign Up</a>
          </div>

          <div class="auth-footer">
            &copy; <?= date('Y') ?> JDN Payroll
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
