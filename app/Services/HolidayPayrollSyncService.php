<?php
namespace App\Services;

use App\Core\DB;
use App\Models\AuditLog;
use App\Models\Building;
use App\Models\Holiday;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Timesheet;

final class HolidayPayrollSyncService {

  public static function buildingIdsForHolidayGroup(int $holidayGroupId): array {
    if ($holidayGroupId <= 0) {
      return [];
    }

    Building::all();

    $st = DB::pdo()->prepare("SELECT id FROM buildings WHERE holiday_group_id = ?");
    $st->execute([$holidayGroupId]);

    $ids = [];
    foreach ($st->fetchAll() as $building) {
      $id = (int)($building['id'] ?? 0);
      if ($id > 0) {
        $ids[] = $id;
      }
    }

    return array_values(array_unique($ids));
  }

  public static function syncHolidayDate(int $holidayGroupId, string $date, ?int $actorId = null, string $reason = 'Holiday updated'): array {
    $date = self::normalizeDate($date);
    if ($date === null || $holidayGroupId <= 0) {
      $summary = self::emptySummary();
      $summary['errors']++;
      return $summary;
    }

    return self::syncHolidayGroup($holidayGroupId, $date, $date, $actorId, $reason);
  }

  public static function syncHolidayDatePairs(array $pairs, ?int $actorId = null, string $reason = 'Holiday updated'): array {
    $summary = self::emptySummary();
    $seen = [];

    foreach ($pairs as $pair) {
      if (!is_array($pair)) {
        continue;
      }

      $groupId = (int)($pair['holiday_group_id'] ?? $pair['group_id'] ?? 0);
      $date = self::normalizeDate((string)($pair['holiday_date'] ?? $pair['date'] ?? ''));
      if ($groupId <= 0 || $date === null) {
        $summary['errors']++;
        continue;
      }

      $key = $groupId . ':' . $date;
      if (isset($seen[$key])) {
        continue;
      }
      $seen[$key] = true;

      self::mergeSummary($summary, self::syncHolidayGroup($groupId, $date, $date, $actorId, $reason));
    }

    return $summary;
  }

  public static function syncHolidayGroup(int $holidayGroupId, ?string $from = null, ?string $to = null, ?int $actorId = null, string $reason = 'Holiday updated'): array {
    if ($holidayGroupId <= 0) {
      $summary = self::emptySummary();
      $summary['errors']++;
      return $summary;
    }

    return self::syncBuildings(self::buildingIdsForHolidayGroup($holidayGroupId), $from, $to, $actorId, $reason);
  }

  public static function syncBuilding(int $buildingId, ?string $from = null, ?string $to = null, ?int $actorId = null, string $reason = 'Building holiday set changed'): array {
    return self::syncBuildings([$buildingId], $from, $to, $actorId, $reason);
  }

  public static function syncBuildings(array $buildingIds, ?string $from = null, ?string $to = null, ?int $actorId = null, string $reason = 'Holiday updated'): array {
    $summary = self::emptySummary();
    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), static fn(int $id): bool => $id > 0)));
    if ($buildingIds === []) {
      return $summary;
    }

    $rangeRequested = $from !== null || $to !== null;
    [$from, $to] = self::normalizeRange($from, $to);
    if ($rangeRequested && ($from === null || $to === null)) {
      $summary['errors']++;
      return $summary;
    }

    $refreshedRanges = [];

    foreach ($buildingIds as $buildingId) {
      $summary['buildings_checked']++;

      if ($from !== null && $to !== null) {
        self::refreshTimesheetHolidayTypesOnce($buildingId, $from, $to, $actorId, $refreshedRanges, $summary);
      }

      foreach (self::payrollRunsForBuilding($buildingId, $from, $to) as $run) {
        $summary['payroll_runs_checked']++;

        $status = (string)($run['status'] ?? 'draft');
        if (PayrollRun::isReleased($status)) {
          $summary['payroll_runs_released']++;
          continue;
        }

        self::refreshOpenRun($run, $from, $to, $actorId, $reason, $refreshedRanges, $summary);
      }
    }

    return $summary;
  }

  public static function flashMessage(array $summary): string {
    $parts = [];

    if ((int)($summary['timesheets_generated'] ?? 0) > 0 || (int)($summary['timesheets_holiday_updated'] ?? 0) > 0) {
      $parts[] = 'holiday attendance was refreshed';
    }

    if ((int)($summary['payroll_runs_adjusted'] ?? 0) > 0) {
      $parts[] = (int)$summary['payroll_runs_adjusted'] . ' payroll voucher(s) adjusted';
    }

    if ((int)($summary['payroll_runs_released'] ?? 0) > 0) {
      $parts[] = (int)$summary['payroll_runs_released'] . ' released payroll voucher(s) left unchanged';
    }

    if ((int)($summary['errors'] ?? 0) > 0) {
      $parts[] = (int)$summary['errors'] . ' refresh issue(s) logged';
    }

    return $parts === [] ? '' : ' ' . ucfirst(implode('; ', $parts)) . '.';
  }

  private static function refreshOpenRun(
    array $run,
    ?string $changedFrom,
    ?string $changedTo,
    ?int $actorId,
    string $reason,
    array &$refreshedRanges,
    array &$summary
  ): void {
    $runId = (int)($run['id'] ?? 0);
    $agencyId = (int)($run['agency_id'] ?? 0);
    $buildingId = (int)($run['building_id'] ?? 0);
    $cutoffStart = self::normalizeDate((string)($run['cutoff_start'] ?? ''));
    $cutoffEnd = self::normalizeDate((string)($run['cutoff_end'] ?? ''));

    if ($runId <= 0 || $agencyId <= 0 || $buildingId <= 0 || $cutoffStart === null || $cutoffEnd === null) {
      return;
    }

    $refreshFrom = $changedFrom ?? $cutoffStart;
    $refreshTo = $changedTo ?? $cutoffEnd;

    try {
      $timesheetResult = TimesheetService::generateForAgency($agencyId, $refreshFrom, $refreshTo);
      $summary['timesheets_generated'] += (int)($timesheetResult['generated'] ?? 0);

      self::refreshTimesheetHolidayTypesOnce($buildingId, $refreshFrom, $refreshTo, $actorId, $refreshedRanges, $summary);

      $items = PayrollCalculator::computeForAgency($agencyId, $cutoffStart, $cutoffEnd, $buildingId);
      if (empty($items)) {
        return;
      }

      PayrollItem::deleteByRun($runId);
      PayrollItem::insertMany($runId, $items);

      $update = DB::pdo()->prepare("UPDATE payroll_runs SET updated_at = NOW() WHERE id = ?");
      $update->execute([$runId]);

      $summary['payroll_runs_adjusted']++;
      AuditLog::log(
        $actorId,
        'Payroll Auto-Adjusted After Holiday Change',
        "Run ID: {$runId}\nAgency ID: {$agencyId}\nBuilding ID: {$buildingId}\nCutoff: {$cutoffStart} to {$cutoffEnd}\nRefresh Range: {$refreshFrom} to {$refreshTo}\nReason: {$reason}\nStatus Kept: " . (string)($run['status'] ?? 'draft')
      );
    } catch (\Throwable $e) {
      $summary['errors']++;
      AuditLog::log(
        $actorId,
        'Payroll Auto-Adjust After Holiday Change Failed',
        "Run ID: {$runId}\nAgency ID: {$agencyId}\nBuilding ID: {$buildingId}\nRefresh Range: {$refreshFrom} to {$refreshTo}\nReason: {$reason}\nError: " . ($e->getMessage() !== '' ? $e->getMessage() : get_class($e))
      );
    }
  }

  private static function payrollRunsForBuilding(int $buildingId, ?string $from, ?string $to): array {
    PayrollRun::ensureBuildingScopeSchema();

    $sql = "
      SELECT pr.*
      FROM payroll_runs pr
      WHERE pr.building_id = ?
    ";
    $params = [$buildingId];

    if ($from !== null && $to !== null) {
      $sql .= "
        AND pr.cutoff_start <= ?
        AND pr.cutoff_end >= ?
      ";
      $params[] = $to;
      $params[] = $from;
    }

    $sql .= " ORDER BY pr.cutoff_start ASC, pr.id ASC";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  private static function refreshTimesheetHolidayTypesOnce(int $buildingId, string $from, string $to, ?int $actorId, array &$refreshedRanges, array &$summary): void {
    $key = $buildingId . ':' . $from . ':' . $to;
    if (isset($refreshedRanges[$key])) {
      return;
    }
    $refreshedRanges[$key] = true;

    try {
      $summary['timesheets_holiday_updated'] += self::refreshTimesheetHolidayTypes($buildingId, $from, $to);
    } catch (\Throwable $e) {
      $summary['errors']++;
      AuditLog::log(
        $actorId,
        'Timesheet Holiday Refresh Failed',
        "Building ID: {$buildingId}\nDate Range: {$from} to {$to}\nError: " . ($e->getMessage() !== '' ? $e->getMessage() : get_class($e))
      );
    }
  }

  private static function refreshTimesheetHolidayTypes(int $buildingId, string $from, string $to): int {
    Timesheet::ensureValidationColumns();
    Holiday::allForBuilding($buildingId, $from, $to);

    $st = DB::pdo()->prepare("
      UPDATE timesheets t
      LEFT JOIN employee_schedules es
        ON es.employee_id = t.employee_id
       AND es.work_date = t.work_date
      LEFT JOIN buildings b
        ON b.id = ?
      LEFT JOIN holidays h
        ON h.holiday_group_id = b.holiday_group_id
       AND h.holiday_date = t.work_date
       AND h.is_active = 1
      SET t.holiday_type = h.type,
          t.updated_at = NOW()
      WHERE COALESCE(t.building_id, es.building_id) = ?
        AND t.work_date BETWEEN ? AND ?
        AND (
          (t.holiday_type IS NULL AND h.type IS NOT NULL)
          OR (t.holiday_type IS NOT NULL AND h.type IS NULL)
          OR (t.holiday_type <> h.type)
        )
    ");
    $st->execute([$buildingId, $buildingId, $from, $to]);

    return (int)$st->rowCount();
  }

  private static function normalizeRange(?string $from, ?string $to): array {
    $from = self::normalizeDate((string)($from ?? ''));
    $to = self::normalizeDate((string)($to ?? ''));

    if ($from === null || $to === null) {
      return [null, null];
    }

    if (strcmp($from, $to) > 0) {
      return [$to, $from];
    }

    return [$from, $to];
  }

  private static function normalizeDate(string $date): ?string {
    $date = trim($date);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
      return null;
    }

    [$year, $month, $day] = array_map('intval', explode('-', $date));
    if (!checkdate($month, $day, $year)) {
      return null;
    }

    return sprintf('%04d-%02d-%02d', $year, $month, $day);
  }

  private static function emptySummary(): array {
    return [
      'buildings_checked' => 0,
      'timesheets_generated' => 0,
      'timesheets_holiday_updated' => 0,
      'payroll_runs_checked' => 0,
      'payroll_runs_adjusted' => 0,
      'payroll_runs_released' => 0,
      'errors' => 0,
    ];
  }

  private static function mergeSummary(array &$target, array $source): void {
    foreach (self::emptySummary() as $key => $_) {
      $target[$key] = (int)($target[$key] ?? 0) + (int)($source[$key] ?? 0);
    }
  }
}
