<?php
use App\Core\CSRF;
use App\Core\Response;

$notifications = is_array($notifications ?? null) ? $notifications : [];
$currentView = ($currentView ?? 'active') === 'archived' ? 'archived' : 'active';
?>

<div class="inbox-list">
  <?php if ($notifications === []): ?>
    <div class="inbox-empty">
      <?= $currentView === 'archived'
        ? 'No archived notifications yet.'
        : 'No notifications yet. Workflow updates will start appearing here.' ?>
    </div>
  <?php endif; ?>

  <?php foreach ($notifications as $notification): ?>
    <?php
      $notificationId = (int)($notification['id'] ?? 0);
      $isUnread = (int)($notification['is_read'] ?? 0) === 0;
      $titleText = trim((string)($notification['title'] ?? 'Notification'));
      $messageText = trim((string)($notification['message'] ?? ''));
      $linkUrl = trim((string)($notification['link_url'] ?? ''));
      $actorName = trim((string)($notification['actor_name'] ?? ''));
      $createdAt = trim((string)($notification['created_at'] ?? ''));
      $typeText = trim((string)($notification['type'] ?? 'general'));
    ?>
    <article class="inbox-item<?= $isUnread ? ' is-unread' : '' ?>">
      <div class="inbox-item-head">
        <div>
          <h3 class="inbox-item-title"><?= e($titleText !== '' ? $titleText : 'Notification') ?></h3>
          <div class="inbox-meta">
            <span class="inbox-pill<?= $isUnread ? ' unread' : '' ?>"><?= e($isUnread ? 'Unread' : 'Read') ?></span>
            <span class="inbox-pill"><?= e(str_replace('_', ' ', $typeText)) ?></span>
            <?php if ($actorName !== ''): ?>
              <span class="inbox-pill"><?= e('By ' . $actorName) ?></span>
            <?php endif; ?>
            <?php if ($createdAt !== ''): ?>
              <span class="inbox-pill"><?= e(date('M d, Y h:i A', strtotime($createdAt))) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if ($messageText !== ''): ?>
        <div class="inbox-message"><?= e($messageText) ?></div>
      <?php endif; ?>

      <div class="inbox-item-actions">
        <?php if ($linkUrl !== ''): ?>
          <a class="btn primary" href="<?= e(Response::url($linkUrl)) ?>">Open</a>
        <?php endif; ?>

        <?php if ($currentView === 'active' && $isUnread): ?>
          <form class="inbox-inline-form" method="post" action="<?= e(Response::url('/inbox/read')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$notificationId) ?>">
            <input type="hidden" name="view" value="active">
            <button class="btn" type="submit">Mark Read</button>
          </form>
        <?php endif; ?>

        <?php if ($currentView === 'active'): ?>
          <form class="inbox-inline-form" method="post" action="<?= e(Response::url('/inbox/archive')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$notificationId) ?>">
            <input type="hidden" name="view" value="active">
            <button class="btn" type="submit">Archive</button>
          </form>
        <?php else: ?>
          <form class="inbox-inline-form" method="post" action="<?= e(Response::url('/inbox/restore')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$notificationId) ?>">
            <input type="hidden" name="view" value="archived">
            <button class="btn" type="submit">Restore</button>
          </form>
        <?php endif; ?>

        <form class="inbox-inline-form" method="post" action="<?= e(Response::url('/inbox/delete')) ?>" onsubmit="return confirm('Delete this notification?');">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" value="<?= e((string)$notificationId) ?>">
          <input type="hidden" name="view" value="<?= e($currentView) ?>">
          <button class="btn danger" type="submit">Delete</button>
        </form>
      </div>
    </article>
  <?php endforeach; ?>
</div>
