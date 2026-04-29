<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Core\View;
use App\Models\Notification;

final class InboxController extends BaseController {
  public function index(): void {
    Auth::requireRole('admin', 'operation', 'finance', 'agency', 'bu_head', 'treasury');

    $userId = (int)Auth::id();
    $view = $this->viewMode($_GET['view'] ?? null);

    $this->view('notifications/index', [
      'title' => 'Inbox',
      'notifications' => Notification::inboxForUser($userId, $view === 'archived'),
      'counts' => Notification::countsForUser($userId),
      'currentView' => $view,
    ]);
  }

  public function live(): void {
    Auth::requireRole('admin', 'operation', 'finance', 'agency', 'bu_head', 'treasury');

    $userId = (int)Auth::id();
    $view = $this->viewMode($_GET['view'] ?? null);
    $includeList = $this->shouldIncludeList();

    Response::json($this->livePayloadForUser($userId, $view, $includeList));
  }

  public function stream(): void {
    Auth::requireRole('admin', 'operation', 'finance', 'agency', 'bu_head', 'treasury');

    $userId = (int)Auth::id();
    $view = $this->viewMode($_GET['view'] ?? null);
    $includeList = $this->shouldIncludeList();

    if (session_status() === PHP_SESSION_ACTIVE) {
      session_write_close();
    }

    @set_time_limit(0);
    @ignore_user_abort(true);
    @ini_set('output_buffering', 'off');
    @ini_set('zlib.output_compression', '0');
    @ini_set('implicit_flush', '1');

    if (function_exists('apache_setenv')) {
      @apache_setenv('no-gzip', '1');
    }

    while (ob_get_level() > 0) {
      @ob_end_clean();
    }

    header('Content-Type: text/event-stream; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Connection: keep-alive');
    header('X-Accel-Buffering: no');

    echo "retry: 5000\n\n";
    $this->flushStream();

    $startedAt = time();
    $lastSignature = '';
    $lastHeartbeatAt = 0;

    while (!connection_aborted() && (time() - $startedAt) < 30) {
      $state = Notification::liveStateForUser($userId, $view === 'archived');
      $signature = sha1(json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');

      if ($signature !== $lastSignature) {
        $payload = $this->livePayloadForUser($userId, $view, $includeList);
        $payload['meta']['signature'] = $signature;
        $this->sendStreamEvent('inbox', $payload);
        $lastSignature = $signature;
        $lastHeartbeatAt = time();
      } elseif ((time() - $lastHeartbeatAt) >= 15) {
        echo ": ping\n\n";
        $this->flushStream();
        $lastHeartbeatAt = time();
      }

      sleep(1);
    }

    exit;
  }

  public function markRead(): void {
    Auth::requireRole('admin', 'operation', 'finance', 'agency', 'bu_head', 'treasury');

    Notification::markRead((int)Auth::id(), (int)($_POST['id'] ?? 0));
    $this->redirect($this->redirectPath());
  }

  public function markAllRead(): void {
    Auth::requireRole('admin', 'operation', 'finance', 'agency', 'bu_head', 'treasury');

    Notification::markAllRead((int)Auth::id());
    $this->redirect($this->redirectPath());
  }

  public function archive(): void {
    Auth::requireRole('admin', 'operation', 'finance', 'agency', 'bu_head', 'treasury');

    Notification::setArchived((int)Auth::id(), (int)($_POST['id'] ?? 0), true);
    $this->redirect($this->redirectPath());
  }

  public function restore(): void {
    Auth::requireRole('admin', 'operation', 'finance', 'agency', 'bu_head', 'treasury');

    Notification::setArchived((int)Auth::id(), (int)($_POST['id'] ?? 0), false);
    $this->redirect($this->redirectPath('archived'));
  }

  public function delete(): void {
    Auth::requireRole('admin', 'operation', 'finance', 'agency', 'bu_head', 'treasury');

    Notification::deleteForUser((int)Auth::id(), (int)($_POST['id'] ?? 0));
    $this->redirect($this->redirectPath());
  }

  private function redirectPath(?string $defaultView = null): string {
    $view = trim((string)($_POST['view'] ?? ($defaultView ?? 'active')));

    return $view === 'archived'
      ? '/inbox?view=archived'
      : '/inbox';
  }

  private function viewMode($value): string {
    return trim((string)$value) === 'archived' ? 'archived' : 'active';
  }

  private function shouldIncludeList(): bool {
    return trim((string)($_GET['include_list'] ?? '1')) !== '0';
  }

  private function livePayloadForUser(int $userId, string $view, bool $includeList = true): array {
    $state = Notification::liveStateForUser($userId, $view === 'archived');
    $latestActive = Notification::latestForUser($userId, false);

    $payload = [
      'ok' => true,
      'counts' => [
        'active' => (int)($state['active'] ?? 0),
        'archived' => (int)($state['archived'] ?? 0),
        'unread' => (int)($state['unread'] ?? 0),
      ],
      'meta' => [
        'view' => $view,
        'latest_visible_id' => (int)($state['latest_visible_id'] ?? 0),
        'latest_visible_ts' => (int)($state['latest_visible_ts'] ?? 0),
        'latest_active_id' => (int)($latestActive['id'] ?? 0),
        'latest_active' => $latestActive ? $this->notificationSummary($latestActive) : null,
      ],
      'refreshed_at' => date(DATE_ATOM),
    ];

    if ($includeList) {
      $payload['sections'] = [
        'list' => View::capture('notifications/partials/list', [
          'notifications' => Notification::inboxForUser($userId, $view === 'archived'),
          'currentView' => $view,
          'standaloneLayout' => true,
        ]),
      ];
    }

    return $payload;
  }

  private function notificationSummary(array $notification): array {
    $linkUrl = trim((string)($notification['link_url'] ?? ''));

    return [
      'id' => (int)($notification['id'] ?? 0),
      'title' => trim((string)($notification['title'] ?? 'Notification')),
      'message' => trim((string)($notification['message'] ?? '')),
      'link_url' => $linkUrl !== '' ? Response::url($linkUrl) : '',
      'type' => trim((string)($notification['type'] ?? 'general')),
      'actor_name' => trim((string)($notification['actor_name'] ?? '')),
      'created_at' => trim((string)($notification['created_at'] ?? '')),
      'is_read' => (int)($notification['is_read'] ?? 0),
    ];
  }

  private function sendStreamEvent(string $event, array $payload): void {
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
      return;
    }

    echo 'event: ' . $event . "\n";
    foreach (explode("\n", $json) as $line) {
      echo 'data: ' . $line . "\n";
    }
    echo "\n";

    $this->flushStream();
  }

  private function flushStream(): void {
    @flush();
    if (function_exists('ob_flush')) {
      @ob_flush();
    }
    @flush();
  }
}
