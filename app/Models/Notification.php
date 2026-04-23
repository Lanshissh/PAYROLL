<?php
namespace App\Models;

use App\Core\DB;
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

    return $st->fetchAll() ?: [];
  }

  public static function notifyUsers(array $userIds, array $data): int {
    self::ensureTable();

    $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn(int $id): bool => $id > 0)));
    if ($userIds === []) {
      return 0;
    }

    $title = trim((string)($data['title'] ?? 'Notification'));
    $message = trim((string)($data['message'] ?? ''));
    $type = trim((string)($data['type'] ?? 'general'));
    $linkUrl = trim((string)($data['link_url'] ?? ''));
    $actorUserId = !empty($data['actor_user_id']) ? (int)$data['actor_user_id'] : null;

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
    }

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
