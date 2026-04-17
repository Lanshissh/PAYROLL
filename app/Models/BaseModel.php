<?php
namespace App\Models;

use App\Core\DB;
use PDO;
use PDOException;

abstract class BaseModel {
  protected static function pdo(): PDO {
    return DB::pdo();
  }

  /**
   * Retry a single database operation once after reconnecting if MySQL dropped the session.
   *
   * @param callable(PDO): mixed $operation
   */
  protected static function retryOnDisconnect(callable $operation) {
    try {
      return $operation(self::pdo());
    } catch (PDOException $e) {
      if (!self::isDisconnected($e)) {
        throw $e;
      }

      return $operation(DB::reconnect());
    }
  }

  protected static function isDisconnected(PDOException $e): bool {
    $message = strtolower($e->getMessage());
    $driverCode = (int)($e->errorInfo[1] ?? 0);

    return $driverCode === 2006
      || $driverCode === 2013
      || str_contains($message, 'server has gone away')
      || str_contains($message, 'lost connection');
  }
}
