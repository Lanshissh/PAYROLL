<?php
use App\Core\CSRF;
use App\Core\Response;
use App\Core\View;

$notifications = is_array($notifications ?? null) ? $notifications : [];
$counts = is_array($counts ?? null) ? $counts : [];
$currentView = ($currentView ?? 'active') === 'archived' ? 'archived' : 'active';
$activeCount = (int)($counts['active'] ?? 0);
$archivedCount = (int)($counts['archived'] ?? 0);
$unreadCount = (int)($counts['unread'] ?? 0);
?>

<style>
  .inbox-page{display:grid;gap:18px}
  .inbox-hero,.inbox-panel{background:#fff;border:1px solid rgba(15,23,42,.08);border-radius:24px;box-shadow:0 18px 40px rgba(15,23,42,.06)}
  .inbox-hero{padding:26px;background:
    radial-gradient(circle at top right, rgba(96,165,250,.16), transparent 32%),
    linear-gradient(135deg, #f8fbff 0%, #f5f9ff 40%, #fffdf6 100%)}
  .inbox-kicker{margin:0 0 8px;color:#0f766e;font-size:.74rem;font-weight:900;letter-spacing:.16em;text-transform:uppercase}
  .inbox-hero h2,.inbox-panel h2{margin:0;color:#0f172a;letter-spacing:-.03em}
  .inbox-hero p{margin:12px 0 0;color:#475569;max-width:860px;line-height:1.7}
  .inbox-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:18px}
  .inbox-stat{padding:16px;border-radius:18px;border:1px solid rgba(15,23,42,.08);background:rgba(255,255,255,.8)}
  .inbox-stat strong{display:block;font-size:1.9rem;line-height:1;color:#0f172a}
  .inbox-stat span{display:block;margin-top:8px;color:#64748b;font-size:.8rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
  .inbox-panel{padding:22px}
  .inbox-toolbar{display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}
  .inbox-tabs{display:flex;gap:10px;flex-wrap:wrap}
  .inbox-tab{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:999px;border:1px solid rgba(15,23,42,.08);background:#f8fafc;color:#334155;text-decoration:none;font-weight:700}
  .inbox-tab.active{background:#0f172a;color:#fff;border-color:#0f172a}
  .inbox-tab-count{display:inline-flex;min-width:24px;height:24px;padding:0 8px;border-radius:999px;align-items:center;justify-content:center;background:rgba(255,255,255,.18);font-size:.75rem}
  .inbox-actions{display:flex;gap:10px;flex-wrap:wrap}
  .inbox-list{display:grid;gap:14px;margin-top:18px}
  .inbox-item{padding:18px 18px 16px;border:1px solid rgba(15,23,42,.08);border-radius:20px;background:#fff}
  .inbox-item.is-unread{border-color:rgba(37,99,235,.24);box-shadow:0 12px 26px rgba(37,99,235,.08);background:linear-gradient(180deg, rgba(239,246,255,.7), #fff)}
  .inbox-item-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
  .inbox-item-title{margin:0;color:#0f172a;font-size:1.02rem}
  .inbox-meta{display:flex;gap:10px;flex-wrap:wrap;margin-top:10px}
  .inbox-pill{display:inline-flex;align-items:center;justify-content:center;min-height:28px;padding:6px 10px;border-radius:999px;border:1px solid rgba(15,23,42,.08);background:#f8fafc;color:#475569;font-size:.75rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
  .inbox-pill.unread{background:#dbeafe;color:#1d4ed8;border-color:rgba(29,78,216,.2)}
  .inbox-message{margin:12px 0 0;color:#475569;line-height:1.7;white-space:pre-line}
  .inbox-item-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}
  .inbox-inline-form{display:inline-flex}
  .inbox-empty{padding:28px;border-radius:20px;border:1px dashed rgba(15,23,42,.14);background:#f8fafc;color:#64748b;text-align:center}
  html[data-theme="dark"] .inbox-page{
    --inbox-surface:#171c26;
    --inbox-surface-soft:#111827;
    --inbox-surface-raised:#1b2331;
    --inbox-border:#2b3546;
    --inbox-border-strong:rgba(93,183,255,.28);
    --inbox-text:#e8edf5;
    --inbox-muted:#9aa7b8;
    --inbox-accent:#93c5fd;
    --inbox-kicker:#5eead4;
  }
  html[data-theme="dark"] .inbox-hero,
  html[data-theme="dark"] .inbox-panel{
    border-color:var(--inbox-border);
    box-shadow:var(--surface-shadow);
    color:var(--inbox-text);
  }
  html[data-theme="dark"] .inbox-hero{
    background:
      radial-gradient(circle at top right, rgba(93,183,255,.18), transparent 34%),
      linear-gradient(135deg, #1a2130 0%, #171d28 46%, #111824 100%);
  }
  html[data-theme="dark"] .inbox-panel{
    background:linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,0) 140px), var(--inbox-surface);
  }
  html[data-theme="dark"] .inbox-kicker{color:var(--inbox-kicker)}
  html[data-theme="dark"] .inbox-hero h2,
  html[data-theme="dark"] .inbox-panel h2,
  html[data-theme="dark"] .inbox-item-title{color:var(--inbox-text)}
  html[data-theme="dark"] .inbox-hero p,
  html[data-theme="dark"] .inbox-message{color:var(--inbox-muted)}
  html[data-theme="dark"] .inbox-stat{
    background:linear-gradient(180deg, rgba(255,255,255,.05), rgba(255,255,255,.02));
    border-color:var(--inbox-border);
  }
  html[data-theme="dark"] .inbox-stat strong{color:var(--inbox-text)}
  html[data-theme="dark"] .inbox-stat span{color:#b5c0cf}
  html[data-theme="dark"] .inbox-tab{
    background:var(--inbox-surface-soft);
    border-color:var(--inbox-border);
    color:#cbd5e1;
  }
  html[data-theme="dark"] .inbox-tab.active{
    background:linear-gradient(135deg, #1d4ed8, #2563eb);
    border-color:var(--inbox-border-strong);
    color:#f8fbff;
    box-shadow:0 12px 24px rgba(37,99,235,.24);
  }
  html[data-theme="dark"] .inbox-tab-count{
    background:rgba(255,255,255,.10);
    color:inherit;
  }
  html[data-theme="dark"] .inbox-item{
    background:var(--inbox-surface-soft);
    border-color:var(--inbox-border);
    box-shadow:none;
  }
  html[data-theme="dark"] .inbox-item.is-unread{
    border-color:var(--inbox-border-strong);
    box-shadow:0 14px 30px rgba(8,47,73,.18);
    background:
      linear-gradient(180deg, rgba(93,183,255,.09), rgba(93,183,255,0) 100%),
      #131a26;
  }
  html[data-theme="dark"] .inbox-pill{
    background:var(--inbox-surface-raised);
    border-color:var(--inbox-border);
    color:#c0cad7;
  }
  html[data-theme="dark"] .inbox-pill.unread{
    background:rgba(37,99,235,.18);
    border-color:var(--inbox-border-strong);
    color:var(--inbox-accent);
  }
  html[data-theme="dark"] .inbox-empty{
    background:var(--inbox-surface-soft);
    border-color:#334155;
    color:var(--inbox-muted);
  }
  @media (max-width: 880px){.inbox-stats{grid-template-columns:1fr}.inbox-item-head{display:grid}}
</style>

<section class="inbox-page">
  <div
    class="inbox-hero"
    id="inbox-page"
    data-live-url="<?= e(Response::url('/inbox/live')) ?>"
    data-live-interval="10000"
    data-current-view="<?= e($currentView) ?>"
  >
    <div class="inbox-kicker">Notifications</div>
    <h2>Inbox</h2>
    <p>
      Track workflow updates across submissions, approvals, rejections, payroll movement, and other system events.
      Archive items you want to keep out of the active list, or delete them once they are no longer useful.
    </p>

    <div class="inbox-stats">
      <div class="inbox-stat">
        <strong id="inboxUnreadCount"><?= e((string)$unreadCount) ?></strong>
        <span>Unread</span>
      </div>
      <div class="inbox-stat">
        <strong id="inboxActiveCount"><?= e((string)$activeCount) ?></strong>
        <span>Active</span>
      </div>
      <div class="inbox-stat">
        <strong id="inboxArchivedCount"><?= e((string)$archivedCount) ?></strong>
        <span>Archived</span>
      </div>
    </div>
  </div>

  <div class="inbox-panel">
    <div class="inbox-toolbar">
      <div class="inbox-tabs">
        <a class="inbox-tab <?= $currentView === 'active' ? 'active' : '' ?>" href="<?= e(Response::url('/inbox')) ?>">
          Active
          <span class="inbox-tab-count" id="inboxActiveTabCount"><?= e((string)$activeCount) ?></span>
        </a>
        <a class="inbox-tab <?= $currentView === 'archived' ? 'active' : '' ?>" href="<?= e(Response::url('/inbox?view=archived')) ?>">
          Archived
          <span class="inbox-tab-count" id="inboxArchivedTabCount"><?= e((string)$archivedCount) ?></span>
        </a>
      </div>

      <div class="inbox-actions" id="inboxActions">
        <?php if ($currentView === 'active' && $unreadCount > 0): ?>
          <form method="post" action="<?= e(Response::url('/inbox/read-all')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <button class="btn" type="submit">Mark All Read</button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <div id="inboxListSection">
      <?= View::capture('notifications/partials/list', [
        'notifications' => $notifications,
        'currentView' => $currentView,
        'standaloneLayout' => true,
      ]) ?>
    </div>
  </div>
</section>

<script>
(function () {
  var page = document.getElementById('inbox-page');
  if (!page) return;

  var currentView = page.getAttribute('data-current-view') || 'active';
  var listSection = document.getElementById('inboxListSection');
  if (!listSection) return;

  var unreadCountEl = document.getElementById('inboxUnreadCount');
  var activeCountEl = document.getElementById('inboxActiveCount');
  var archivedCountEl = document.getElementById('inboxArchivedCount');
  var activeTabCountEl = document.getElementById('inboxActiveTabCount');
  var archivedTabCountEl = document.getElementById('inboxArchivedTabCount');
  var actionsEl = document.getElementById('inboxActions');

  function applyCounts(counts) {
    if (!counts || typeof counts !== 'object') return;

    var unread = String(counts.unread || 0);
    var active = String(counts.active || 0);
    var archived = String(counts.archived || 0);

    if (unreadCountEl) unreadCountEl.textContent = unread;
    if (activeCountEl) activeCountEl.textContent = active;
    if (archivedCountEl) archivedCountEl.textContent = archived;
    if (activeTabCountEl) activeTabCountEl.textContent = active;
    if (archivedTabCountEl) archivedTabCountEl.textContent = archived;

    if (actionsEl && currentView === 'active') {
      actionsEl.innerHTML = '';
      if ((counts.unread || 0) > 0) {
        actionsEl.innerHTML =
          '<form method="post" action="<?= e(Response::url('/inbox/read-all')) ?>">' +
          '<input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">' +
          '<button class="btn" type="submit">Mark All Read</button>' +
          '</form>';
      }
    }
  }

  function applyPayload(payload) {
    if (!payload || typeof payload !== 'object') return;

    if (payload.meta && payload.meta.view && payload.meta.view !== currentView) {
      return;
    }

    if (payload.sections && typeof payload.sections.list === 'string') {
      listSection.innerHTML = payload.sections.list;
    }

    applyCounts(payload.counts || {});
  }

  window.addEventListener('jdn:inbox-live', function (event) {
    applyPayload(event.detail || {});
  });

  if (window.JDNInboxLive && typeof window.JDNInboxLive.getLastPayload === 'function') {
    applyPayload(window.JDNInboxLive.getLastPayload());
  }
})();
</script>
