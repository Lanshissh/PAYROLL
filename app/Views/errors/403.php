<?php
use App\Core\Response;

$safeTitle = htmlspecialchars((string) ($title ?? 'Forbidden'), ENT_QUOTES, 'UTF-8');
$safeRequestedPath = htmlspecialchars((string) Response::requestPath(), ENT_QUOTES, 'UTF-8');
$imageUrl = htmlspecialchars(Response::url('/assets/images/403-Space.png'), ENT_QUOTES, 'UTF-8');
$homeUrl = htmlspecialchars(Response::url('/'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $safeTitle ?></title>
  <style>
    :root {
      color-scheme: dark;
      --space-bg: #090a19;
      --space-panel: #0d1022;
      --space-line: rgba(255, 255, 255, 0.58);
      --space-line-strong: rgba(255, 255, 255, 0.82);
      --space-text: rgba(255, 255, 255, 0.78);
      --space-shadow: 0 28px 80px rgba(0, 0, 0, 0.42);
      --error403-frame-padding-x: 0px;
      --error403-frame-padding-y: 0px;
    }

    * {
      box-sizing: border-box;
    }

    html,
    body {
      margin: 0;
      height: 100%;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      background:
        radial-gradient(circle at top center, rgba(64, 79, 135, 0.28), transparent 26%),
        linear-gradient(180deg, #0c0d1c, var(--space-bg));
      color: #ffffff;
      overflow: hidden;
    }

    .sr-only {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      margin: -1px;
      overflow: hidden;
      clip: rect(0, 0, 0, 0);
      white-space: nowrap;
      border: 0;
    }

    .error403-shell {
      min-height: 100dvh;
      height: 100dvh;
      display: grid;
      place-items: center;
      padding: var(--error403-frame-padding-y) var(--error403-frame-padding-x);
      overflow: hidden;
    }

    .error403-stage {
      width: 100%;
      max-width: none;
      position: relative;
    }

    .error403-figure {
      margin: 0;
      position: relative;
      aspect-ratio: 1600 / 960;
      border-radius: 22px;
      overflow: hidden;
      box-shadow: var(--space-shadow);
      background: var(--space-panel);
    }

    .error403-image {
      display: block;
      width: 100%;
      height: auto;
    }

    .error403-requested {
      position: absolute;
      top: 24px;
      left: 50%;
      transform: translateX(-50%);
      width: min(calc(100% - 32px), 520px);
      display: flex;
      justify-content: center;
      z-index: 2;
    }

    .error403-controls {
      position: absolute;
      left: 50%;
      top: 68.8%;
      transform: translate(-50%, -50%);
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 14px;
      z-index: 2;
    }

    .error403-actions {
      display: flex;
      align-items: center;
      gap: 22px;
    }

    .error403-button {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 136px;
      padding: 10px 18px;
      border: 1px solid var(--space-line);
      border-radius: 6px;
      background: rgba(10, 12, 27, 0.12);
      color: #ffffff;
      text-decoration: none;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      font-size: 0.92rem;
      line-height: 1;
      backdrop-filter: blur(2px);
      transition: border-color 0.18s ease, background 0.18s ease, transform 0.18s ease;
    }

    .error403-button:hover {
      border-color: var(--space-line-strong);
      background: rgba(255, 255, 255, 0.08);
      transform: translateY(-1px);
    }

    .error403-button:focus-visible {
      outline: 3px solid rgba(255, 255, 255, 0.28);
      outline-offset: 3px;
    }

    .error403-path {
      display: inline-block;
      max-width: 100%;
      padding: 9px 14px;
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.04);
      color: var(--space-text);
      font-size: 0.88rem;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      vertical-align: middle;
    }

    .error403-path strong {
      color: #ffffff;
      font-weight: 600;
    }

    @media (max-height: 940px) {
      :root {
        --error403-frame-padding-y: 4px;
      }

      .error403-shell {
        padding: var(--error403-frame-padding-y) var(--error403-frame-padding-x);
      }

      .error403-requested {
        top: 18px;
        width: min(calc(100% - 24px), 460px);
      }

      .error403-controls {
        top: 67.8%;
        gap: 12px;
      }
    }

    @media (max-width: 900px) {
      :root {
        --error403-frame-padding-x: 16px;
        --error403-frame-padding-y: 10px;
      }

      .error403-shell {
        padding: var(--error403-frame-padding-y) var(--error403-frame-padding-x);
      }

      .error403-requested {
        top: 18px;
        width: min(calc(100% - 24px), 420px);
      }

      .error403-controls {
        top: 69.6%;
        gap: 12px;
      }

      .error403-actions {
        gap: 14px;
      }

      .error403-button {
        min-width: 116px;
        padding: 8px 14px;
        font-size: 0.78rem;
      }
    }

    @media (max-width: 640px) {
      :root {
        --error403-frame-padding-x: 12px;
        --error403-frame-padding-y: 8px;
      }

      .error403-shell {
        padding: var(--error403-frame-padding-y) var(--error403-frame-padding-x);
      }

      .error403-figure {
        border-radius: 16px;
      }

      .error403-requested {
        top: 12px;
        width: calc(100% - 20px);
      }

      .error403-controls {
        top: auto;
        bottom: 21%;
        width: calc(100% - 28px);
        transform: translateX(-50%);
        gap: 10px;
      }

      .error403-actions {
        width: 100%;
        gap: 10px;
      }

      .error403-button {
        min-width: 0;
        flex: 1 1 0;
        padding: 8px 10px;
        font-size: 0.72rem;
      }

      .error403-path {
        max-width: 100%;
        white-space: normal;
        border-radius: 16px;
      }
    }
  </style>
</head>
<body>
  <main class="error403-shell">
    <section class="error403-stage" aria-labelledby="error403-title">
      <h1 id="error403-title" class="sr-only">403 Forbidden</h1>

      <figure class="error403-figure">
        <img
          class="error403-image"
          src="<?= $imageUrl ?>"
          alt="Space-themed 403 forbidden illustration"
        >

        <?php if ($safeRequestedPath !== ''): ?>
          <div class="error403-requested">
            <span class="error403-path">Requested path: <strong><?= $safeRequestedPath ?></strong></span>
          </div>
        <?php endif; ?>

        <div class="error403-controls">
          <div class="error403-actions">
            <a class="error403-button" href="<?= $homeUrl ?>">Go Home</a>
            <a
              class="error403-button"
              href="<?= $homeUrl ?>"
              onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }"
            >
              Go Back
            </a>
          </div>
        </div>
      </figure>
    </section>
  </main>
</body>
</html>
