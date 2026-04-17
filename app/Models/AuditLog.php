<?php
namespace App\Models;

use App\Core\DB;
use PDOException;

final class AuditLog
{
    private static function pdo(): \PDO
    {
        // Your project uses DB::pdo()
        return DB::pdo();
    }

    public static function actionOptions(): array
    {
        $sql = "SELECT DISTINCT action
                FROM audit_logs
                WHERE action IS NOT NULL
                  AND action <> ''
                ORDER BY action ASC";

        $stmt = self::pdo()->query($sql);
        $actions = $stmt ? $stmt->fetchAll(\PDO::FETCH_COLUMN) : [];

        return array_values(array_filter(
            array_map(static fn($action) => trim((string)$action), $actions ?: []),
            static fn(string $action): bool => $action !== ''
        ));
    }

    public static function latest(int $limit = 300, int $offset = 0): array
    {
        $pdo = self::pdo();

        $sql = "SELECT
                    al.*,
                    u.name AS user_name,
                    u.username AS user_username,
                    u.role AS user_role
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.user_id
                ORDER BY al.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    public static function count(array $filters = []): int
    {
        $pdo = self::pdo();

        $where = [];
        $params = [];

        if (!empty($filters['action'])) {
            $where[] = "al.action = :action";
            $params[':action'] = $filters['action'];
        }
        if (!empty($filters['q'])) {
            $where[] = "(al.action LIKE :q OR al.description LIKE :q OR u.name LIKE :q OR u.username LIKE :q)";
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['from'])) {
            $where[] = "al.created_at >= :from";
            $params[':from'] = $filters['from'] . " 00:00:00";
        }
        if (!empty($filters['to'])) {
            $where[] = "al.created_at <= :to";
            $params[':to'] = $filters['to'] . " 23:59:59";
        }

        $sql = "SELECT COUNT(*) AS c
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.user_id"
                . ($where ? (" WHERE " . implode(" AND ", $where)) : "");

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return (int)($row['c'] ?? 0);
    }

    public static function search(array $filters, int $limit = 50, int $offset = 0): array
    {
        $pdo = self::pdo();

        $where = [];
        $params = [];

        if (!empty($filters['action'])) {
            $where[] = "al.action = :action";
            $params[':action'] = $filters['action'];
        }
        if (!empty($filters['q'])) {
            $where[] = "(al.action LIKE :q OR al.description LIKE :q OR u.name LIKE :q OR u.username LIKE :q)";
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['from'])) {
            $where[] = "al.created_at >= :from";
            $params[':from'] = $filters['from'] . " 00:00:00";
        }
        if (!empty($filters['to'])) {
            $where[] = "al.created_at <= :to";
            $params[':to'] = $filters['to'] . " 23:59:59";
        }

        $sql = "SELECT
                    al.*,
                    u.name AS user_name,
                    u.username AS user_username,
                    u.role AS user_role
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.user_id"
                . ($where ? (" WHERE " . implode(" AND ", $where)) : "") .
                " ORDER BY al.id DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), \PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    public static function create(array $data): bool
    {
        $params = [
            ':user_id' => array_key_exists('user_id', $data) && $data['user_id'] !== null ? (int)$data['user_id'] : null,
            ':action' => $data['action'] ?? 'unknown',
            ':description' => $data['description'] ?? null,
            ':ip_address' => $data['ip_address'] ?? ($_SERVER['REMOTE_ADDR'] ?? null),
            ':user_agent' => $data['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? null),
        ];

        try {
            return self::insert($params);
        } catch (PDOException $e) {
            if (!self::isDisconnected($e)) {
                return false;
            }

            try {
                DB::reconnect();
                return self::insert($params);
            } catch (PDOException $retryException) {
                return false;
            }
        }
    }

    /**
     * Backward-compatible alias (for old code that calls AuditLog::log)
     */
    public static function log($userId, string $action, ?string $description = null): bool
    {
        return self::create([
            'user_id' => $userId !== null ? (int)$userId : null,
            'action' => $action,
            'description' => $description,
        ]);
    }

    private static function insert(array $params): bool
    {
        $sql = "INSERT INTO audit_logs (user_id, action, description, ip_address, user_agent, created_at)
                VALUES (:user_id, :action, :description, :ip_address, :user_agent, NOW())";

        $stmt = self::pdo()->prepare($sql);
        return $stmt->execute($params);
    }

    private static function isDisconnected(PDOException $e): bool
    {
        $message = strtolower($e->getMessage());
        $driverCode = (int)($e->errorInfo[1] ?? 0);

        return $driverCode === 2006
            || $driverCode === 2013
            || str_contains($message, 'server has gone away')
            || str_contains($message, 'lost connection');
    }
}
