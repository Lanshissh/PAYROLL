<?php
use App\Core\Response;

$requestedPath = Response::requestPath();
$title = $title ?? 'Forbidden';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($title) ?></title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700;800;900&display=swap');

    :root{
      --bg:#ffffff;
      --ink:#2b2f72;
      --muted:#7a83a4;
      --line:#dfe8f4;
      --soft:#eef4fb;
      --soft-2:#f7fbff;
      --cyan:#22c7ea;
      --cyan-dark:#17a8d1;
      --shadow:0 16px 36px rgba(34,199,234,.24);
    }

    *{ box-sizing:border-box; }

    html,
    body{
      min-height:100%;
    }

    body{
      margin:0;
      font-family:'DM Sans', system-ui, sans-serif;
      background:
        radial-gradient(circle at top center, rgba(34,199,234,.10), transparent 32%),
        linear-gradient(180deg, #ffffff 0%, #fdfefe 100%);
      color:var(--ink);
      display:grid;
      place-items:center;
      padding:24px;
    }

    .forbidden-shell{
      width:min(100%, 760px);
      display:grid;
      justify-items:center;
      text-align:center;
      gap:18px;
    }

    .forbidden-scene{
      position:relative;
      width:min(100%, 620px);
      height:280px;
      display:flex;
      align-items:flex-end;
      justify-content:center;
      overflow:hidden;
    }

    .forbidden-ground{
      position:absolute;
      left:46px;
      right:46px;
      bottom:52px;
      height:2px;
      background:linear-gradient(90deg, transparent, #d8e3ef 10%, #d8e3ef 90%, transparent);
    }

    .forbidden-number{
      position:absolute;
      bottom:62px;
      font-size:170px;
      line-height:.82;
      font-weight:900;
      letter-spacing:-.08em;
      color:#eef4fb;
      user-select:none;
      pointer-events:none;
    }

    .forbidden-number.left{
      left:42px;
    }

    .forbidden-number.right{
      right:56px;
    }

    .forbidden-door-wrap{
      position:absolute;
      left:50%;
      bottom:58px;
      transform:translateX(-50%);
      width:138px;
      height:176px;
      border-radius:72px 72px 18px 18px;
      background:#eef4fb;
      display:grid;
      place-items:end center;
      padding-bottom:12px;
    }

    .forbidden-door{
      position:relative;
      width:82px;
      height:122px;
      border-radius:42px 42px 10px 10px;
      background:#fff;
      border:2px solid #6d78a0;
      box-shadow:0 14px 24px rgba(125,143,176,.12);
    }

    .forbidden-door::before{
      content:"";
      position:absolute;
      left:50%;
      top:22px;
      width:18px;
      height:18px;
      margin-left:-9px;
      border-radius:999px;
      border:2px solid #6d78a0;
      background:#f7fbff;
    }

    .forbidden-door::after{
      content:"";
      position:absolute;
      right:14px;
      top:58px;
      width:8px;
      height:8px;
      border-radius:999px;
      background:#6d78a0;
    }

    .forbidden-sign{
      position:absolute;
      right:-8px;
      top:50px;
      width:30px;
      padding:5px 0;
      border-radius:8px;
      background:#ffffff;
      border:1px solid #cfdbea;
      color:#6d78a0;
      font-size:8px;
      font-weight:800;
      box-shadow:0 8px 18px rgba(125,143,176,.12);
    }

    .forbidden-sign::before{
      content:"";
      position:absolute;
      left:50%;
      top:-10px;
      width:1px;
      height:10px;
      background:#c5d3e4;
    }

    .forbidden-cloud,
    .forbidden-fragment{
      position:absolute;
      background:#f2f7fc;
      border-radius:999px;
      opacity:.92;
    }

    .forbidden-cloud.one{
      top:34px;
      left:108px;
      width:34px;
      height:10px;
    }

    .forbidden-cloud.two{
      top:18px;
      right:168px;
      width:42px;
      height:12px;
    }

    .forbidden-cloud.three{
      top:52px;
      right:128px;
      width:24px;
      height:8px;
    }

    .forbidden-fragment{
      height:8px;
      background:#edf4fb;
    }

    .forbidden-fragment.a{ top:56px; left:26px; width:20px; }
    .forbidden-fragment.b{ top:68px; left:14px; width:36px; }
    .forbidden-fragment.c{ top:88px; left:30px; width:24px; }
    .forbidden-fragment.d{ top:80px; right:24px; width:30px; }
    .forbidden-fragment.e{ top:98px; right:40px; width:18px; }

    .forbidden-person{
      position:absolute;
      bottom:56px;
      display:flex;
      align-items:flex-end;
      gap:10px;
    }

    .forbidden-person.left{
      left:154px;
      transform:scale(.84);
    }

    .forbidden-person.right{
      right:150px;
      transform:scale(.92);
    }

    .person-head{
      width:14px;
      height:14px;
      border-radius:999px;
      background:#2b2f72;
      margin:0 auto;
    }

    .person-body{
      position:relative;
      width:18px;
      height:34px;
      border-radius:10px 10px 6px 6px;
      margin-top:4px;
      background:linear-gradient(180deg, #1cc5c9, #159db6);
    }

    .person-body.red{
      background:linear-gradient(180deg, #ff7f73, #f05c5f);
    }

    .person-legs{
      display:flex;
      justify-content:center;
      gap:4px;
      margin-top:2px;
    }

    .person-legs span{
      display:block;
      width:4px;
      height:22px;
      border-radius:4px;
      background:#31407e;
    }

    .person-arm{
      position:absolute;
      top:10px;
      width:20px;
      height:4px;
      border-radius:4px;
      background:#31407e;
    }

    .person-arm.left-arm{
      left:-14px;
      transform:rotate(18deg);
    }

    .person-arm.right-arm{
      right:-14px;
      transform:rotate(-22deg);
    }

    .person-seat{
      width:26px;
      height:10px;
      border-radius:10px;
      background:#d8e7f5;
      margin-bottom:6px;
    }

    .forbidden-copy{
      display:grid;
      justify-items:center;
      gap:8px;
      max-width:500px;
      margin-top:-4px;
    }

    .forbidden-title{
      margin:0;
      font-size:clamp(34px, 6vw, 52px);
      line-height:1;
      font-weight:900;
      letter-spacing:-.04em;
      color:var(--ink);
    }

    .forbidden-text{
      margin:0;
      font-size:14px;
      line-height:1.7;
      color:var(--muted);
    }

    .forbidden-text strong{
      color:#616d93;
      font-weight:700;
    }

    .forbidden-action{
      margin-top:8px;
      display:inline-flex;
      align-items:center;
      justify-content:center;
      min-width:126px;
      min-height:44px;
      padding:0 24px;
      border:0;
      border-radius:999px;
      background:linear-gradient(135deg, var(--cyan) 0%, #43d2f0 100%);
      box-shadow:var(--shadow);
      color:#fff;
      font-size:14px;
      font-weight:800;
      text-decoration:none;
      cursor:pointer;
      transition:transform .16s ease, box-shadow .16s ease, filter .16s ease;
    }

    .forbidden-action:hover,
    .forbidden-action:focus-visible{
      transform:translateY(-2px);
      filter:brightness(.98);
      box-shadow:0 20px 40px rgba(34,199,234,.28);
      text-decoration:none;
    }

    .forbidden-meta{
      margin-top:4px;
      font-size:11px;
      color:#b0b8c9;
      letter-spacing:.02em;
    }

    @media (max-width: 640px){
      body{
        padding:18px;
      }

      .forbidden-scene{
        height:230px;
      }

      .forbidden-number{
        font-size:128px;
      }

      .forbidden-number.left{
        left:20px;
      }

      .forbidden-number.right{
        right:30px;
      }

      .forbidden-door-wrap{
        width:110px;
        height:150px;
      }

      .forbidden-door{
        width:68px;
        height:104px;
      }

      .forbidden-person.left{
        left:98px;
        transform:scale(.68);
      }

      .forbidden-person.right{
        right:96px;
        transform:scale(.74);
      }
    }
  </style>
</head>
<body>
  <main class="forbidden-shell" aria-labelledby="forbidden-title">
    <section class="forbidden-scene" aria-hidden="true">
      <div class="forbidden-cloud one"></div>
      <div class="forbidden-cloud two"></div>
      <div class="forbidden-cloud three"></div>
      <div class="forbidden-fragment a"></div>
      <div class="forbidden-fragment b"></div>
      <div class="forbidden-fragment c"></div>
      <div class="forbidden-fragment d"></div>
      <div class="forbidden-fragment e"></div>
      <div class="forbidden-number left">4</div>
      <div class="forbidden-number right">3</div>
      <div class="forbidden-door-wrap">
        <div class="forbidden-door">
          <div class="forbidden-sign">403</div>
        </div>
      </div>

      <div class="forbidden-person left">
        <div class="person-seat"></div>
        <div>
          <div class="person-head"></div>
          <div class="person-body">
            <div class="person-arm left-arm"></div>
            <div class="person-arm right-arm"></div>
          </div>
          <div class="person-legs"><span></span><span></span></div>
        </div>
      </div>

      <div class="forbidden-person right">
        <div>
          <div class="person-head"></div>
          <div class="person-body red">
            <div class="person-arm left-arm"></div>
            <div class="person-arm right-arm"></div>
          </div>
          <div class="person-legs"><span></span><span></span></div>
        </div>
      </div>

      <div class="forbidden-ground"></div>
    </section>

    <section class="forbidden-copy">
      <h1 id="forbidden-title" class="forbidden-title">We are Sorry...</h1>
      <p class="forbidden-text">
        The page you're trying to access has restricted access.<br>
        <strong>Please refer to your system administrator.</strong>
      </p>
      <button
        class="forbidden-action"
        type="button"
        onclick="window.history.length > 1 ? window.history.back() : window.location.href='<?= e(Response::url('/')) ?>'">
        Go back
      </button>
      <div class="forbidden-meta">Requested path: <?= e($requestedPath) ?></div>
    </section>
  </main>
</body>
</html>
