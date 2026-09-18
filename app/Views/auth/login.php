<?php
use App\Core\CSRF;
use App\Core\Response;

$errorMessage = null;
$successMessage = null;

if (function_exists('flash_get')) {
    $errorMessage = flash_get('error');
    $successMessage = flash_get('success');
}

$logoPath = __DIR__ . '/../../../public/logo.png';
$logoVersion = is_file($logoPath) ? (string) filemtime($logoPath) : '1';
$faviconPath = __DIR__ . '/../../../public/favicon/android-chrome-512x512.png';
$faviconVersion = is_file($faviconPath) ? (string) filemtime($faviconPath) : '1';
$recaptchaEnabled = isset($recaptchaEnabled) && $recaptchaEnabled;
$recaptchaSiteKey = trim((string)($recaptchaSiteKey ?? ''));
$recaptchaAction = trim((string)($recaptchaAction ?? 'login'));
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
  padding:clamp(40px, 7vw, 88px);
  background:linear-gradient(180deg, var(--panel-blue-light), var(--panel-blue-dark));
  display:flex;
  align-items:center;
  justify-content:center;
  overflow:hidden;
}

.auth-left::before{
  content:"";
  position:absolute;
  width:min(42vw, 540px);
  height:min(42vw, 540px);
  border-radius:50%;
  top:-210px;
  right:-230px;
  background:rgba(255,255,255,.1);
}

.auth-left::after{
  content:"";
  position:absolute;
  width:min(24vw, 280px);
  height:min(24vw, 280px);
  border-radius:50%;
  left:-95px;
  bottom:-115px;
  background:rgba(255,255,255,.08);
}

.auth-logo-card{
  width:min(88%, 560px);
  aspect-ratio:2.65 / 1;
  position:relative;
  z-index:1;
  overflow:hidden;
  border:1px solid rgba(255,255,255,.75);
  border-radius:clamp(20px, 2.2vw, 30px);
  background:#fff;
  box-shadow:0 28px 60px rgba(3,35,72,.24);
}

.auth-logo{
  position:absolute;
  top:50%;
  left:0;
  width:100%;
  height:auto;
  display:block;
  transform:translateY(-50%);
}

.auth-logo-symbol{
  z-index:2;
  top:48%;
  left:6.5%;
  width:24.5%;
  transform:translate(128%, -50%) scale(.72) rotate(-12deg);
  transform-origin:50% 50%;
  opacity:0;
  animation:authClockIntro 2.4s cubic-bezier(.22, .9, .28, 1) .2s forwards;
  will-change:transform, opacity;
}

.auth-logo-word{
  z-index:1;
  clip-path:inset(0 100% 0 27%);
  opacity:0;
  animation:authWordReveal 1.15s cubic-bezier(.22, .9, .28, 1) 1.35s forwards;
  will-change:clip-path, transform, opacity;
}

@keyframes authClockIntro{
  0%{
    opacity:0;
    transform:translate(128%, -50%) scale(.58) rotate(-18deg);
  }
  20%{
    opacity:1;
    transform:translate(128%, -50%) scale(1.06) rotate(3deg);
  }
  38%{
    opacity:1;
    transform:translate(128%, -50%) scale(1) rotate(0);
  }
  45%{
    opacity:1;
    transform:translate(128%, -50%) scale(1) rotate(0);
    animation-timing-function:linear;
  }
  59%{
    opacity:1;
    transform:translate(96%, -50%) scale(1) rotate(-90deg);
    animation-timing-function:linear;
  }
  73%{
    opacity:1;
    transform:translate(64%, -50%) scale(1) rotate(-180deg);
    animation-timing-function:linear;
  }
  87%{
    opacity:1;
    transform:translate(32%, -50%) scale(1) rotate(-270deg);
    animation-timing-function:linear;
  }
  100%{
    opacity:1;
    transform:translate(0, -50%) scale(1) rotate(-360deg);
  }
}

@keyframes authWordReveal{
  0%{
    opacity:0;
    clip-path:inset(0 100% 0 27%);
    transform:translate(5%, -50%);
  }
  20%{
    opacity:1;
  }
  100%{
    opacity:1;
    clip-path:inset(0 3% 0 27%);
    transform:translate(0, -50%);
  }
}

@media (prefers-reduced-motion: reduce){
  .auth-logo-symbol,
  .auth-logo-word{
    animation:none;
    opacity:1;
    transform:translate(0, -50%);
  }

  .auth-logo-word{
    clip-path:inset(0 3% 0 27%);
  }
}

.auth-right{
  padding:clamp(44px, 7vw, 92px) clamp(26px, 6vw, 82px) clamp(34px, 5vw, 56px);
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
  font-size:clamp(44px, 5vw, 70px);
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

.recaptcha-client-error{
  display:none;
  margin-top:12px;
}

.grecaptcha-badge{
  visibility:visible !important;
  opacity:1 !important;
  z-index:2147483647 !important;
  bottom:14px !important;
  transition:right .38s cubic-bezier(.22, .8, .22, 1) !important;
  will-change:right;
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
    min-height:240px;
    padding:42px 34px;
  }

  .auth-left::before{
    width:280px;
    height:280px;
    top:-120px;
    right:-80px;
  }

  .auth-logo-card{
    width:min(78%, 430px);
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
    min-height:180px;
    padding:28px 20px;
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

  .auth-logo-card{
    width:min(100%, 340px);
    border-radius:18px;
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
      <div class="auth-logo-card">
        <img
          class="auth-logo auth-logo-symbol"
          src="<?= e(Response::url('/favicon/android-chrome-512x512.png') . '?v=' . $faviconVersion) ?>"
          alt=""
          aria-hidden="true"
        >
        <img
          class="auth-logo auth-logo-word"
          src="<?= e(Response::url('/logo.png') . '?v=' . $logoVersion) ?>"
          alt="One TMS"
        >
      </div>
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

        <form
          method="post"
          action="<?= e(Response::url('/login')) ?>"
          id="loginForm"
          data-recaptcha-enabled="<?= $recaptchaEnabled ? '1' : '0' ?>"
        >
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <?php if ($recaptchaEnabled): ?>
            <input type="hidden" name="g-recaptcha-response" id="recaptchaToken" value="">
          <?php endif; ?>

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

          <button class="btn primary" type="submit" id="loginSubmitButton">Sign in</button>

          <?php if ($recaptchaEnabled): ?>
            <div class="alert error recaptcha-client-error" id="recaptchaClientError">
              Security verification could not be completed. Please try again.
            </div>
          <?php endif; ?>

          <div class="auth-footer">
            &copy; <?= date('Y') ?> One TMS.
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php if ($recaptchaEnabled && $recaptchaSiteKey !== ''): ?>
<script src="https://www.google.com/recaptcha/api.js?render=<?= e(rawurlencode($recaptchaSiteKey)) ?>" async defer></script>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var toggle = document.querySelector('[data-password-toggle]');
  var password = document.getElementById('password');

  if (toggle && password) {
    toggle.addEventListener('click', function () {
      var isHidden = password.type === 'password';
      password.type = isHidden ? 'text' : 'password';
      toggle.textContent = isHidden ? 'Hide' : 'Show';
    });
  }

  var loginForm = document.getElementById('loginForm');
  if (!loginForm || loginForm.getAttribute('data-recaptcha-enabled') !== '1') {
    return;
  }

  var siteKey = <?= json_encode($recaptchaSiteKey) ?>;
  var actionName = <?= json_encode($recaptchaAction) ?>;
  var tokenInput = document.getElementById('recaptchaToken');
  var submitButton = document.getElementById('loginSubmitButton');
  var clientError = document.getElementById('recaptchaClientError');
  var submitting = false;

  function initializeRecaptchaBadge(attempt) {
    if (typeof grecaptcha !== 'undefined' && typeof grecaptcha.ready === 'function') {
      grecaptcha.ready(function () {
        document.documentElement.classList.add('recaptcha-ready');
      });
      return;
    }

    if (attempt < 30) {
      window.setTimeout(function () {
        initializeRecaptchaBadge(attempt + 1);
      }, 200);
    }
  }

  initializeRecaptchaBadge(0);

  function showRecaptchaError() {
    submitting = false;
    if (submitButton) {
      submitButton.disabled = false;
      submitButton.textContent = 'Sign in';
    }
    if (clientError) {
      clientError.style.display = 'block';
    }
  }

  loginForm.addEventListener('submit', function (event) {
    if (submitting) {
      return;
    }

    event.preventDefault();
    if (!siteKey || typeof grecaptcha === 'undefined' || !tokenInput) {
      showRecaptchaError();
      return;
    }

    submitting = true;
    if (clientError) {
      clientError.style.display = 'none';
    }
    if (submitButton) {
      submitButton.disabled = true;
      submitButton.textContent = 'Verifying...';
    }

    grecaptcha.ready(function () {
      grecaptcha.execute(siteKey, {action: actionName})
        .then(function (token) {
          if (!token) {
            showRecaptchaError();
            return;
          }

          tokenInput.value = token;
          HTMLFormElement.prototype.submit.call(loginForm);
        })
        .catch(showRecaptchaError);
    });
  });
});
</script>
