<?php
use App\Core\CSRF;
use App\Core\Response;
?>

<style>
:root{
  --bg:#f8fafc;
  --card:#ffffff;
  --line:#e5e7eb;
  --text:#0f172a;
  --muted:#64748b;
  --accent:#2563eb;
}

.auth-wrapper{
  min-height:100vh;
  width:100%;
  display:flex;
  background:var(--bg);
}

/* ================= LEFT PANEL ================= */

.auth-left{
  flex:1;
  position:relative;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:60px 40px;
  overflow:hidden;

  background: url('<?= e(Response::url('/assets/images/background.png')) ?>') center center / cover no-repeat;
}

/* Dark professional overlay */
.auth-left::before{
  content:"";
  position:absolute;
  inset:0;
  background: rgba(15,23,42,0.65);
  backdrop-filter: blur(2px);
  z-index:0;
}

/* Optional soft glow */
.auth-left::after{
  content:"";
  position:absolute;
  width:500px;
  height:500px;
  border-radius:50%;
  background: radial-gradient(circle, rgba(37,99,235,.25), transparent 70%);
  z-index:0;
}

.auth-logo{
  position:relative;
  z-index:1;
  width:min(420px, 80%);
  text-align:center;
}

.auth-logo img{
  width:100%;
  height:auto;
  object-fit:contain;
  filter: drop-shadow(0 20px 45px rgba(0,0,0,.5));
}

.auth-system-name{
  margin-top:20px;
  font-size:24px;
  font-weight:800;
  color:#ffffff;
  letter-spacing:.5px;
}

.auth-tagline{
  margin-top:8px;
  font-size:14px;
  color:rgba(255,255,255,.75);
}

/* ================= RIGHT PANEL ================= */

.auth-right{
  flex:1;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:60px 40px;
  background:#ffffff;
}

.auth-card{
  width:100%;
  max-width:440px;
  background:var(--card);
  border:1px solid var(--line);
  border-radius:18px;
  padding:28px;
  box-shadow:0 25px 60px rgba(2,6,23,.08);
  animation:fadeIn .4s ease forwards;
}

@keyframes fadeIn{
  from{opacity:0; transform:translateY(10px);}
  to{opacity:1; transform:translateY(0);}
}

.auth-title{
  font-size:24px;
  font-weight:900;
  margin-bottom:4px;
}

.auth-subtitle{
  font-size:13px;
  color:var(--muted);
  margin-bottom:18px;
}

.auth-field{
  margin-bottom:14px;
}

.auth-field label{
  font-size:13px;
  font-weight:700;
  margin-bottom:6px;
  display:block;
}

.input{
  width:100%;
  border:1px solid var(--line);
  border-radius:12px;
  padding:12px 14px;
  font-size:14px;
  transition:.2s ease;
}

.input:focus{
  border-color:var(--accent);
  box-shadow:0 0 0 4px rgba(37,99,235,.15);
  outline:none;
}

.btn.primary{
  width:100%;
  height:46px;
  border-radius:12px;
  font-weight:800;
  margin-top:14px;
  background:linear-gradient(135deg,#1e3a8a,#2563eb);
  border:none;
  color:#fff;
  transition:.2s ease;
}

.btn.primary:hover{
  transform:translateY(-1px);
  box-shadow:0 12px 25px rgba(37,99,235,.25);
}

.auth-footer{
  margin-top:14px;
  text-align:center;
  font-size:12px;
  color:var(--muted);
}

/* ================= RESPONSIVE ================= */

@media (max-width: 980px){
  .auth-wrapper{flex-direction:column;}

  .auth-left{
    min-height:260px;
    padding:40px 20px;
  }

  .auth-right{
    padding:30px 20px 50px;
  }

  .auth-logo{
    width:min(300px, 70%);
  }

  .auth-system-name{
    font-size:20px;
  }
}
</style>

<div class="auth-wrapper">

  <!-- LEFT SIDE -->
  <div class="auth-left">
    <div class="auth-logo">
      <img src="<?= e(Response::url('/assets/images/login-logo.png')) ?>" alt="JDN Logo">
      <div class="auth-system-name">JDN Payroll Management System</div>
      <div class="auth-tagline">Secure • Multi-Agency • Automated Payroll</div>
    </div>
  </div>

  <!-- RIGHT SIDE -->
  <div class="auth-right">
    <div class="auth-card">

      <div class="auth-title">Sign in</div>
      <div class="auth-subtitle">Enter your credentials to continue</div>

      <form method="post" action="<?= e(Response::url('/login')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">

        <div class="auth-field">
          <label>Username</label>
          <input class="input" name="username" required>
        </div>

        <div class="auth-field">
          <label>Password</label>
          <input type="password" class="input" name="password" required>
        </div>

        <button class="btn primary" type="submit">Login</button>

        <div class="auth-footer">
          © <?= date('Y') ?> JDN Payroll
        </div>

      </form>

    </div>
  </div>

</div>