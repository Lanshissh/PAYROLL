<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Core\View;
use App\Models\Notification;

final class InboxController extends BaseController {
  public function index(): void {
    Auth::requireRole('admin', 'operator', 'finance', 'agency', 'bu_head', 'treasury');

    $userId = (int)Auth::id();
    $view = ((string)($_GET['view'] ?? '')) === 'archived' ? 'archived' : 'active';

    $this->view('notifications/index', [
      'title' => 'Inbox',
      'notifications' => Notification::inboxForUser($userId, $view === 'archived'),
      'counts' => Notification::countsForUser($userId),
      'currentView' => $view,
    ]);
  }

  public function live(): void {
    Auth::requireRole('admin', 'operator', 'finance', 'agency', 'bu_head', 'treasury');

    $userId = (int)Auth::id();
    $view = ((string)($_GET['view'] ?? '')) === 'archived' ? 'archived' : 'active';
    $notifications = Notification::inboxForUser($userId, $view === 'archived');
    $counts = Notification::countsForUser($userId);

    Response::json([
      'ok' => true,
      'counts' => $counts,
      'sections' => [
        'list' => View::capture('notifications/partials/list', [
          'notifications' => $notifications,
          'currentView' => $view,
          'standaloneLayout' => true,
        ]),
      ],
      'refreshed_at' => date(DATE_ATOM),
    ]);
  }

  public function markRead(): void {
    Auth::requireRole('admin', 'operator', 'finance', 'agency', 'bu_head', 'treasury');

    Notification::markRead((int)Auth::id(), (int)($_POST['id'] ?? 0));
    $this->redirect($this->redirectPath());
  }

  public function markAllRead(): void {
    Auth::requireRole('admin', 'operator', 'finance', 'agency', 'bu_head', 'treasury');

    Notification::markAllRead((int)Auth::id());
    $this->redirect($this->redirectPath());
  }

  public function archive(): void {
    Auth::requireRole('admin', 'operator', 'finance', 'agency', 'bu_head', 'treasury');

    Notification::setArchived((int)Auth::id(), (int)($_POST['id'] ?? 0), true);
    $this->redirect($this->redirectPath());
  }

  public function restore(): void {
    Auth::requireRole('admin', 'operator', 'finance', 'agency', 'bu_head', 'treasury');

    Notification::setArchived((int)Auth::id(), (int)($_POST['id'] ?? 0), false);
    $this->redirect($this->redirectPath('archived'));
  }

  public function delete(): void {
    Auth::requireRole('admin', 'operator', 'finance', 'agency', 'bu_head', 'treasury');

    Notification::deleteForUser((int)Auth::id(), (int)($_POST['id'] ?? 0));
    $this->redirect($this->redirectPath());
  }

  private function redirectPath(?string $defaultView = null): string {
    $view = trim((string)($_POST['view'] ?? ($defaultView ?? 'active')));

    return $view === 'archived'
      ? '/inbox?view=archived'
      : '/inbox';
  }
}
