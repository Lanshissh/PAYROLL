<?php
namespace App\Services;

final class CutoffPeriod {
  public static function currentRange(?string $date = null): array {
    $anchor = self::normalizeDate($date ?? '') ?? date('Y-m-d');
    return self::rangeForDate($anchor);
  }

  public static function rangeForDate(string $date): array {
    $normalized = self::normalizeDate($date) ?? date('Y-m-d');
    $ts = strtotime($normalized . ' 00:00:00');
    if ($ts === false) {
      $ts = time();
    }

    $year = (int)date('Y', $ts);
    $month = (int)date('n', $ts);

    return [
      'from' => sprintf('%04d-%02d-01', $year, $month),
      'to' => sprintf('%04d-%02d-%02d', $year, $month, self::daysInMonth($year, $month)),
    ];
  }

  public static function normalizeDate($value): ?string {
    if ($value === null || $value === '') {
      return null;
    }

    if (is_object($value) && method_exists($value, '__toString')) {
      $value = (string)$value;
    }

    if (is_numeric($value)) {
      $numeric = (float)$value;
      if ($numeric > 25569 && $numeric < 100000) {
        return gmdate('Y-m-d', (int)round(($numeric - 25569) * 86400));
      }
      if ($numeric > 1000000000 && $numeric < 2000000000) {
        return date('Y-m-d', (int)$numeric);
      }
    }

    $value = trim((string)$value);
    if ($value === '') {
      return null;
    }

    $dateOnly = self::stripTimePart($value);
    $candidates = self::numericDateCandidates($dateOnly);
    if ($candidates !== []) {
      foreach ($candidates as [$year, $month, $day]) {
        if (checkdate($month, $day, $year)) {
          return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }
      }

      return null;
    }

    $ts = strtotime(str_replace('/', '-', $value));
    if ($ts !== false && $ts > 0) {
      return date('Y-m-d', $ts);
    }

    try {
      $dt = new \DateTime($value);
      return $dt->format('Y-m-d');
    } catch (\Throwable $e) {
      return null;
    }
  }

  public static function normalizeCutoffEndDate($value): ?string {
    return self::normalizeDate($value);
  }

  private static function numericDateCandidates(string $value): array {
    if (!preg_match('/^\d{1,4}[\/\-.]\d{1,2}[\/\-.]\d{1,4}$/', $value)) {
      return [];
    }

    $parts = preg_split('/[\/\-.]/', $value);
    if (!is_array($parts) || count($parts) !== 3) {
      return [];
    }

    $p1 = (int)$parts[0];
    $p2 = (int)$parts[1];
    $p3 = (int)$parts[2];
    $candidates = [];

    if (strlen((string)$parts[0]) === 4 || ($p1 >= 1900 && $p1 <= 2100)) {
      $candidates[] = [$p1, $p2, $p3];
    }

    if (strlen((string)$parts[2]) === 4 || ($p3 >= 1900 && $p3 <= 2100)) {
      $candidates[] = [$p3, $p1, $p2];
      $candidates[] = [$p3, $p2, $p1];
    }

    return $candidates;
  }

  private static function stripTimePart(string $value): string {
    if (preg_match('/^(.+?)[ T]\d{1,2}:\d{2}(?::\d{2})?/', $value, $m)) {
      return trim((string)$m[1]);
    }

    return $value;
  }

  private static function daysInMonth(int $year, int $month): int {
    return (int)date('t', mktime(0, 0, 0, $month, 1, $year));
  }
}
