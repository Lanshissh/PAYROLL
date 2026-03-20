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
  --bg:#f8fafc;
  --card:#ffffff;
  --line:#e5e7eb;
  --text:#0f172a;
  --muted:#64748b;
  --accent:#2563eb;
  --danger-bg:#fef2f2;
  --danger-border:#fecaca;
  --danger-text:#991b1b;
  --success-bg:#ecfdf5;
  --success-border:#a7f3d0;
  --success-text:#065f46;
}

html, body{
  height:100%;
  margin:0;
  overflow:hidden;
}

body{
  background:var(--bg);
}

*{
  box-sizing:border-box;
}

.auth-wrapper{
  height:100vh;
  width:100%;
  display:flex;
  background:var(--bg);
  overflow:hidden;
}

/* ================= LEFT PANEL ================= */

.auth-left{
  flex:1.2;
  position:relative;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:32px;
  overflow:hidden;
  min-height:100vh;
  background: url('<?= e(Response::url('/assets/images/background.png')) ?>') center center / cover no-repeat;
}

.auth-left::before{
  content:"";
  position:absolute;
  inset:0;
  background:rgba(15,23,42,0.48);
  backdrop-filter:blur(2px);
  z-index:0;
}

.auth-left::after{
  content:"";
  position:absolute;
  width:520px;
  height:520px;
  border-radius:50%;
  background:radial-gradient(circle, rgba(37,99,235,.22), transparent 70%);
  z-index:0;
}

.auth-logo{
  position:relative;
  z-index:1;
  width:min(500px, 72%);
  text-align:center;
}

.auth-logo img{
  width:100%;
  max-width:420px;
  height:auto;
  object-fit:contain;
  filter:drop-shadow(0 20px 45px rgba(0,0,0,.45));
}

.auth-system-name{
  margin-top:18px;
  font-size:26px;
  font-weight:900;
  color:#ffffff;
  letter-spacing:.3px;
  text-shadow:0 2px 10px rgba(0,0,0,.35);
}

.auth-tagline{
  margin-top:8px;
  font-size:15px;
  color:rgba(255,255,255,.82);
  text-shadow:0 2px 8px rgba(0,0,0,.25);
}

/* ================= RIGHT PANEL ================= */

.auth-right{
  flex:0 0 650px;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:32px;
  background:#ffffff;
  min-height:100vh;
}

.auth-card{
  width:100%;
  max-width:400px;
  background:var(--card);
  border:1px solid var(--line);
  border-radius:20px;
  padding:28px;
  box-shadow:0 20px 50px rgba(2,6,23,.08);
  animation:fadeIn .35s ease forwards;
}

@keyframes fadeIn{
  from{opacity:0; transform:translateY(10px);}
  to{opacity:1; transform:translateY(0);}
}

.auth-title{
  font-size:24px;
  font-weight:900;
  margin-bottom:4px;
  color:var(--text);
}

.auth-subtitle{
  font-size:14px;
  color:var(--muted);
  margin-bottom:18px;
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

.auth-field label{
  font-size:13px;
  font-weight:700;
  margin-bottom:6px;
  display:block;
  color:#475569;
}

.input{
  width:100%;
  height:50px;
  border:1px solid var(--line);
  border-radius:12px;
  padding:12px 14px;
  font-size:15px;
  transition:.2s ease;
  background:#f8fafc;
}

.input:focus{
  border-color:var(--accent);
  box-shadow:0 0 0 4px rgba(37,99,235,.15);
  outline:none;
  background:#fff;
}

.btn.primary{
  width:100%;
  height:50px;
  border-radius:12px;
  font-weight:800;
  margin-top:10px;
  background:linear-gradient(135deg,#1e3a8a,#2563eb);
  border:none;
  color:#fff;
  transition:.2s ease;
  cursor:pointer;
  font-size:16px;
}

.btn.primary:hover{
  transform:translateY(-1px);
  box-shadow:0 12px 25px rgba(37,99,235,.25);
}

.auth-footer{
  margin-top:16px;
  text-align:center;
  font-size:12px;
  color:var(--muted);
}

/* ================= RESPONSIVE ================= */

@media (max-width: 1100px){
  .auth-left{
    flex:1;
  }

  .auth-right{
    flex:0 0 420px;
  }

  .auth-logo{
    width:min(420px, 78%);
  }

  .auth-system-name{
    font-size:22px;
  }
}

@media (max-width: 900px){
  html, body{
    overflow:auto;
  }

  .auth-wrapper{
    min-height:100vh;
    height:auto;
    flex-direction:column;
    overflow:auto;
  }

  .auth-left{
    min-height:300px;
    padding:32px 20px;
  }

  .auth-right{
    min-height:auto;
    flex:1 1 auto;
    width:100%;
    padding:24px 20px 32px;
  }

  .auth-card{
    max-width:460px;
  }

  .auth-logo{
    width:min(320px, 78%);
  }

  .auth-system-name{
    font-size:20px;
  }

  .auth-tagline{
    font-size:14px;
  }
}
</style>

<div class="auth-wrapper">

  <div class="auth-left">
    <div class="auth-logo">
      <img src="<?= e(Response::url('/assets/images/login-logo.png')) ?>" alt="JDN Logo">
      <div class="auth-system-name">JDN Payroll Management System</div>
      <div class="auth-tagline">Secure • Multi-Agency • Automated Payroll</div>
    </div>
  </div>

  <div class="auth-right">
    <div class="auth-card">

      <div class="auth-title">Sign in</div>
      <div class="auth-subtitle">Enter your credentials to continue</div>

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
          <label for="username">Username</label>
          <input id="username" class="input" name="username" required autofocus>
        </div>

        <div class="auth-field">
          <label for="password">Password</label>
          <input id="password" type="password" class="input" name="password" required>
        </div>

        <button class="btn primary" type="submit">Login</button>

        <div class="auth-footer">
          © <?= date('Y') ?> JDN Payroll
        </div>
      </form>

    </div>
  </div>

</div>