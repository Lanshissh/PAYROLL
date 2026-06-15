<?php
namespace App\Models;

use App\Core\DB;
use App\Services\NotificationEmailService;
use PDO;

final class Notification extends BaseModel {
  private static bool $tableReady = false;

  public static function unreadCountForUser(int $userId): int {
    self::ensureTable();

    $st = self::pdo()->prepare("
      SELECT COUNT(*)
      FROM notifications
      WHERE user_id = ?
        AND is_archived = 0
        AND is_read = 0
    ");
    $st->execute([(int)$userId]);

    return (int)($st->fetchColumn() ?: 0);
  }

  public static function countsForUser(int $userId): array {
    self::ensureTable();

    $st = self::pdo()->prepare("
      SELECT
        SUM(CASE WHEN is_archived = 0 THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN is_archived = 1 THEN 1 ELSE 0 END) AS archived_count,
        SUM(CASE WHEN is_archived = 0 AND is_read = 0 THEN 1 ELSE 0 END) AS unread_count
      FROM notifications
      WHERE user_id = ?
    ");
    $st->execute([(int)$userId]);
    $row = $st->fetch() ?: [];

    return [
      'active' => (int)($row['active_count'] ?? 0),
      'archived' => (int)($row['archived_count'] ?? 0),
      'unread' => (int)($row['unread_count'] ?? 0),
    ];
  }

  public static function inboxForUser(int $userId, bool $archived = false, int $limit = 200): array {
    self::ensureTable();

    $limit = max(1, min(500, $limit));
    $st = self::pdo()->prepare("
      SELECT
        n.*,
        actor.name AS actor_name,
        actor.username AS actor_username,
        actor.role AS actor_role
      FROM notifications n
      LEFT JOIN users actor ON actor.id = n.actor_user_id
      WHERE n.user_id = ?
        AND n.is_archived = ?
      ORDER BY n.created_at DESC, n.id DESC
      LIMIT {$limit}
    ");
    $st->execute([(int)$userId, $archived ? 1 : 0]);

    return array_map(
      static fn(array $row): array => self::normalizeRow($row),
      $st->fetchAll() ?: []
    );
  }

  public static function latestForUser(int $userId, bool $archived = false): ?array {
    $notifications = self::inboxForUser($userId, $archived, 1);
    return $notifications[0] ?? null;
  }

  public static function liveStateForUser(int $userId, bool $archived = false): array {
    self::ensureTable();

    $archivedFlag = $archived ? 1 : 0;
    $st = self::pdo()->prepare("
      SELECT
        COALESCE(SUM(CASE WHEN is_archived = 0 THEN 1 ELSE 0 END), 0) AS active_count,
        COALESCE(SUM(CASE WHEN is_archived = 1 THEN 1 ELSE 0 END), 0) AS archived_count,
        COALESCE(SUM(CASE WHEN is_archived = 0 AND is_read = 0 THEN 1 ELSE 0 END), 0) AS unread_count,
        COALESCE(MAX(CASE WHEN is_archived = ? THEN id ELSE NULL END), 0) AS latest_visible_id,
        COALESCE(MAX(CASE WHEN is_archived = ? THEN UNIX_TIMESTAMP(COALESCE(updated_at, created_at)) ELSE NULL END), 0) AS latest_visible_ts
      FROM notifications
      WHERE user_id = ?
    ");
    $st->execute([$archivedFlag, $archivedFlag, (int)$userId]);
    $row = $st->fetch() ?: [];

    return [
      'active' => (int)($row['active_count'] ?? 0),
      'archived' => (int)($row['archived_count'] ?? 0),
      'unread' => (int)($row['unread_count'] ?? 0),
      'latest_visible_id' => (int)($row['latest_visible_id'] ?? 0),
      'latest_visible_ts' => (int)($row['latest_visible_ts'] ?? 0),
    ];
  }

  public static function notifyUsers(array $userIds, array $data): int {
    self::ensureTable();

    $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn(int $id): bool => $id > 0)));
    $actorUserId = !empty($data['actor_user_id']) ? (int)$data['actor_user_id'] : null;
    if ($actorUserId !== null && $actorUserId > 0) {
      $userIds = array_values(array_filter(
        $userIds,
        static fn(int $id): bool => $id !== $actorUserId
      ));
    }

    if ($userIds === []) {
      return 0;
    }

    $title = trim((string)($data['title'] ?? 'Notification'));
    $message = trim((string)($data['message'] ?? ''));
    $type = trim((string)($data['type'] ?? 'general'));
    $linkUrl = self::normalizeLinkUrlForNotification([
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => trim((string)($data['link_url'] ?? '')),
    ]);

    $sql = "
      INSERT INTO notifications (
        user_id,
        actor_user_id,
        type,
        title,
        message,
        link_url,
        is_read,
        is_archived,
        created_at,
        updated_at
      ) VALUES (
        ?, ?, ?, ?, ?, ?, 0, 0, NOW(), NOW()
      )
    ";
    $st = self::pdo()->prepare($sql);

    $inserted = 0;
    $insertedUserIds = [];
    foreach ($userIds as $userId) {
      $st->execute([
        $userId,
        $actorUserId,
        $type !== '' ? $type : 'general',
        $title !== '' ? $title : 'Notification',
        $message,
        $linkUrl !== '' ? $linkUrl : null,
      ]);
      $inserted++;
      $insertedUserIds[] = $userId;
    }

    self::sendEmailNotifications($insertedUserIds, [
      'type' => $type !== '' ? $type : 'general',
      'title' => $title !== '' ? $title : 'Notification',
      'message' => $message,
      'link_url' => $linkUrl,
    ]);

    return $inserted;
  }

  public static function notifyUsersOnceByTypeAndLink(array $userIds, array $data): int {
    self::ensureTable();

    $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn(int $id): bool => $id > 0)));
    $actorUserId = !empty($data['actor_user_id']) ? (int)$data['actor_user_id'] : null;
    if ($actorUserId !== null && $actorUserId > 0) {
      $userIds = array_values(array_filter(
        $userIds,
        static fn(int $id): bool => $id !== $actorUserId
      ));
    }

    if ($userIds === []) {
      return 0;
    }

    $title = trim((string)($data['title'] ?? 'Notification'));
    $message = trim((string)($data['message'] ?? ''));
    $type = trim((string)($data['type'] ?? 'general'));
    $type = $type !== '' ? $type : 'general';
    $linkUrl = self::normalizeLinkUrlForNotification([
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => trim((string)($data['link_url'] ?? '')),
    ]);
    $linkKey = $linkUrl !== '' ? $linkUrl : '';

    $exists = self::pdo()->prepare("
      SELECT 1
      FROM notifications
      WHERE user_id = ?
        AND type = ?
        AND COALESCE(link_url, '') = ?
      LIMIT 1
    ");
    $insert = self::pdo()->prepare("
      INSERT INTO notifications (
        user_id,
        actor_user_id,
        type,
        title,
        message,
        link_url,
        is_read,
        is_archived,
        created_at,
        updated_at
      ) VALUES (
        ?, ?, ?, ?, ?, ?, 0, 0, NOW(), NOW()
      )
    ");

    $inserted = 0;
    $insertedUserIds = [];
    foreach ($userIds as $userId) {
      $exists->execute([$userId, $type, $linkKey]);
      if ($exists->fetchColumn()) {
        continue;
      }

      $insert->execute([
        $userId,
        $actorUserId,
        $type,
        $title !== '' ? $title : 'Notification',
        $message,
        $linkUrl !== '' ? $linkUrl : null,
      ]);
      $inserted++;
      $insertedUserIds[] = $userId;
    }

    self::sendEmailNotifications($insertedUserIds, [
      'type' => $type,
      'title' => $title !== '' ? $title : 'Notification',
      'message' => $message,
      'link_url' => $linkUrl,
    ]);

    return $inserted;
  }

  public static function markRead(int $userId, int $notificationId): void {
    self::ensureTable();

    $st = self::pdo()->prepare("
      UPDATE notifications
      SET is_read = 1,
          read_at = COALESCE(read_at, NOW()),
          updated_at = NOW()
      WHERE id = ?
        AND user_id = ?
    ");
    $st->execute([(int)$notificationId, (int)$userId]);
  }

  public static function markAllRead(int $userId): void {
    self::ensureTable();

    $st = self::pdo()->prepare("
      UPDATE notifications
      SET is_read = 1,
          read_at = COALESCE(read_at, NOW()),
          updated_at = NOW()
      WHERE user_id = ?
        AND is_archived = 0
        AND is_read = 0
    ");
    $st->execute([(int)$userId]);
  }

  public static function setArchived(int $userId, int $notificationId, bool $archived): void {
    self::ensureTable();

    $st = self::pdo()->prepare("
      UPDATE notifications
      SET is_archived = ?,
          archived_at = ?,
          is_read = CASE WHEN ? = 1 THEN 1 ELSE is_read END,
          read_at = CASE
            WHEN ? = 1 THEN COALESCE(read_at, NOW())
            ELSE read_at
          END,
          updated_at = NOW()
      WHERE id = ?
        AND user_id = ?
    ");
    $st->execute([
      $archived ? 1 : 0,
      $archived ? date('Y-m-d H:i:s') : null,
      $archived ? 1 : 0,
      $archived ? 1 : 0,
      (int)$notificationId,
      (int)$userId,
    ]);
  }

  public static function deleteForUser(int $userId, int $notificationId): void {
    self::ensureTable();

    $st = self::pdo()->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $st->execute([(int)$notificationId, (int)$userId]);
  }

  public static function recipientIds(
    array $agencyRoles = [],
    ?int $agencyId = null,
    array $globalRoles = [],
    array $extraUserIds = [],
    array $excludeUserIds = []
  ): array {
    self::ensureTable();

    $recipientIds = $extraUserIds;

    if ($globalRoles !== []) {
      $recipientIds = array_merge($recipientIds, self::userIdsByRoles($globalRoles, null));
    }

    if ($agencyRoles !== [] && $agencyId !== null && $agencyId > 0) {
      $recipientIds = array_merge($recipientIds, self::userIdsByRoles($agencyRoles, $agencyId));
    }

    $recipientIds = array_values(array_unique(array_filter(array_map('intval', $recipientIds), static fn(int $id): bool => $id > 0)));
    $excludeLookup = array_flip(array_values(array_unique(array_filter(array_map('intval', $excludeUserIds), static fn(int $id): bool => $id > 0))));

    return array_values(array_filter(
      $recipientIds,
      static fn(int $id): bool => !isset($excludeLookup[$id])
    ));
  }

  public static function userIdsByRoles(array $roles, ?int $agencyId = null): array {
    self::ensureTable();

    $roles = array_values(array_unique(array_filter(array_map(static fn($role): string => trim((string)$role), $roles), static fn(string $role): bool => $role !== '')));
    if ($roles === []) {
      return [];
    }

    if ($agencyId !== null && $agencyId > 0) {
      $agency = Agency::find($agencyId);
      if (!$agency) {
        return [];
      }

      $sql = "
        SELECT
          u.id,
          u.role,
          u.agency_id,
          u.building_id,
          GROUP_CONCAT(DISTINCT ub.building_id ORDER BY ub.building_id SEPARATOR ',') AS building_ids_csv
        FROM users u
        LEFT JOIN user_buildings ub ON ub.user_id = u.id
        WHERE (" . implode(' OR ', array_fill(0, count($roles), 'u.role = ?')) . ")
          AND (u.is_active = 1 OR u.is_active IS NULL)
        GROUP BY u.id, u.role, u.agency_id, u.building_id
        ORDER BY u.id ASC
      ";

      $st = self::pdo()->prepare($sql);
      $st->execute($roles);

      $agencyBuildingIds = Agency::assignedBuildingIds($agency);
      $recipientIds = [];

      foreach ($st->fetchAll() ?: [] as $row) {
        if (self::userMatchesAgencyScope($row, $agencyId, $agencyBuildingIds)) {
          $recipientIds[] = (int)($row['id'] ?? 0);
        }
      }

      return array_values(array_unique(array_filter(array_map('intval', $recipientIds), static fn(int $id): bool => $id > 0)));
    }

    $sql = "
      SELECT id
      FROM users
      WHERE (" . implode(' OR ', array_fill(0, count($roles), 'role = ?')) . ")
        AND (is_active = 1 OR is_active IS NULL)
    ";
    $params = $roles;

    if ($agencyId !== null && $agencyId > 0) {
      $sql .= " AND agency_id = ?";
      $params[] = $agencyId;
    }

    $sql .= " ORDER BY id ASC";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);

    return array_values(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []));
  }

  private static function userMatchesAgencyScope(array $user, int $agencyId, array $agencyBuildingIds): bool {
    $role = trim((string)($user['role'] ?? ''));

    if ($role === 'admin') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if (!in_array($role, ['operation', 'finance', 'bu_head', 'treasury', 'finance_supervisor', 'security_head'], true)) {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if ($role === 'operation' || $role === 'security_head') {
      $category = self::agencyCategory($agencyId);
      if ($role === 'operation' && $category !== 'housekeeping') {
        return false;
      }
      if ($role === 'security_head' && $category !== 'security') {
        return false;
      }
    }

    return self::buildingsOverlap($agencyBuildingIds, self::userBuildingIds($user));
  }

  private static function agencyCategory(int $agencyId): string {
    static $cache = [];
    if (!isset($cache[$agencyId])) {
      $st = self::pdo()->prepare("SELECT category FROM agencies WHERE id = ? LIMIT 1");
      $st->execute([$agencyId]);
      $row = $st->fetch();
      $cache[$agencyId] = strtolower(trim((string)($row['category'] ?? 'housekeeping')));
    }
    return $cache[$agencyId];
  }

  private static function userBuildingIds(array $user): array {
    $ids = [];

    $single = (int)($user['building_id'] ?? 0);
    if ($single > 0) {
      $ids[] = $single;
    }

    $csv = trim((string)($user['building_ids_csv'] ?? ''));
    if ($csv !== '') {
      foreach (explode(',', $csv) as $value) {
        $id = (int)trim($value);
        if ($id > 0) {
          $ids[] = $id;
        }
      }
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
    sort($ids);

    return $ids;
  }

  private static function buildingsOverlap(array $left, array $right): bool {
    if ($left === [] || $right === []) {
      return false;
    }

    foreach ($left as $buildingId) {
      if (in_array((int)$buildingId, $right, true)) {
        return true;
      }
    }

    return false;
  }

  private static function normalizeRow(array $row): array {
    $row['link_url'] = self::normalizeLinkUrlForNotification($row);
    return $row;
  }

  private static function normalizeLinkUrlForNotification(array $notification): string {
    $linkUrl = trim((string)($notification['link_url'] ?? ''));
    if ($linkUrl === '') {
      return $linkUrl;
    }

    $parts = parse_url($linkUrl);
    if (!is_array($parts)) {
      return $linkUrl;
    }

    $path = (string)($parts['path'] ?? '');
    if ($path === '') {
      return $linkUrl;
    }

    $normalizedPath = $path;
    if (self::isSchedulePeriodNotification($notification)) {
      if ($path === 'attendance') {
        $normalizedPath = 'timekeeping';
      } elseif ($path === '/attendance' || str_ends_with($path, '/attendance')) {
        $normalizedPath = preg_replace('#/attendance$#', '/timekeeping', $path) ?: $path;
      }
    }

    $stripQuery = self::shouldStripNotificationQuery($normalizedPath);

    $prefix = '';
    if (!empty($parts['scheme']) && !empty($parts['host'])) {
      $prefix = $parts['scheme'] . '://' . $parts['host'];
      if (!empty($parts['port'])) {
        $prefix .= ':' . (string)$parts['port'];
      }
    }

    $query = !$stripQuery && isset($parts['query']) && (string)$parts['query'] !== ''
      ? '?' . (string)$parts['query']
      : '';
    $fragment = isset($parts['fragment']) && (string)$parts['fragment'] !== ''
      ? '#' . (string)$parts['fragment']
      : '';

    return $prefix . $normalizedPath . $query . $fragment;
  }

  private static function shouldStripNotificationQuery(string $path): bool {
    $path = '/' . trim($path, '/');
    $filterListPaths = [
      '/attendance',
      '/timekeeping',
      '/attendance/overtime',
      '/attendance/dayoff',
      '/attendance/reliever',
      '/employees',
      '/employees/schedule',
      '/payroll',
      '/calendar',
    ];

    foreach ($filterListPaths as $filterPath) {
      if ($path === $filterPath || str_ends_with($path, $filterPath)) {
        return true;
      }
    }

    return false;
  }

  private static function isSchedulePeriodNotification(array $notification): bool {
    $title = strtolower(trim((string)($notification['title'] ?? '')));
    $message = strtolower(trim((string)($notification['message'] ?? '')));

    return str_contains($title, 'schedule period')
      || str_contains($message, 'schedule period');
  }

  private static function sendEmailNotifications(array $userIds, array $notification): void {
    if ($userIds === []) {
      return;
    }

    try {
      NotificationEmailService::sendToUsers($userIds, $notification);
    } catch (\Throwable $e) {
      // Email delivery must never block the in-app workflow notification.
    }
  }

  private static function ensureTable(): void {
    if (self::$tableReady) {
      return;
    }

    $pdo = self::pdo();
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS notifications (
        id int(11) NOT NULL AUTO_INCREMENT,
        user_id int(11) NOT NULL,
        actor_user_id int(11) DEFAULT NULL,
        type varchar(80) NOT NULL DEFAULT 'general',
        title varchar(255) NOT NULL,
        message text DEFAULT NULL,
        link_url varchar(255) DEFAULT NULL,
        is_read tinyint(1) NOT NULL DEFAULT 0,
        is_archived tinyint(1) NOT NULL DEFAULT 0,
        read_at datetime DEFAULT NULL,
        archived_at datetime DEFAULT NULL,
        created_at datetime NOT NULL DEFAULT current_timestamp(),
        updated_at datetime DEFAULT NULL,
        PRIMARY KEY (id),
        KEY idx_notifications_user_state (user_id, is_archived, is_read, created_at),
        KEY idx_notifications_actor (actor_user_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS actor_user_id int(11) DEFAULT NULL AFTER user_id");
    $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS type varchar(80) NOT NULL DEFAULT 'general' AFTER actor_user_id");
    $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS title varchar(255) NOT NULL AFTER type");
    $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS message text DEFAULT NULL AFTER title");
    $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS link_url varchar(255) DEFAULT NULL AFTER message");
    $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS is_read tinyint(1) NOT NULL DEFAULT 0 AFTER link_url");
    $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS is_archived tinyint(1) NOT NULL DEFAULT 0 AFTER is_read");
    $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS read_at datetime DEFAULT NULL AFTER is_archived");
    $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS archived_at datetime DEFAULT NULL AFTER read_at");
    $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS created_at datetime NOT NULL DEFAULT current_timestamp() AFTER archived_at");
    $pdo->exec("ALTER TABLE notifications ADD COLUMN IF NOT EXISTS updated_at datetime DEFAULT NULL AFTER created_at");

    self::$tableReady = true;
  }
}
