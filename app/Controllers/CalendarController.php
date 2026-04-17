<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\Agency;
use App\Models\Holiday;
use App\Models\Leave;

final class CalendarController extends BaseController
{
  public function index(): void
  {
    Auth::requireRole('admin', 'operator', 'agency', 'finance', 'bu_head');

    $u = Auth::user();
    $role = (string)($u['role'] ?? '');

    $agencyId = null;

    if ($role === 'agency') {
      $agencyId = (int)($u['agency_id'] ?? 0);
    } else {
      $agencyId = (int)($_GET['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        $agencyId = null;
      }
    }

    if ($agencyId !== null && $agencyId > 0 && !$this->canAccessAgency($u, $agencyId)) {
      http_response_code(403);
      echo 'Forbidden';
      exit;
    }

    $employeeId = (int)($_GET['employee_id'] ?? 0);
    if ($employeeId <= 0) {
      $employeeId = null;
    }

    if ($employeeId !== null) {
      $employee = $this->findEmployeeById($employeeId);
      if (!$employee) {
        http_response_code(404);
        echo 'Employee not found';
        exit;
      }

      $employeeAgencyId = (int)($employee['agency_id'] ?? 0);

      if ($agencyId !== null && $employeeAgencyId !== $agencyId) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
      }

      if (!$this->canAccessAgency($u, $employeeAgencyId)) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
      }

      if ($agencyId === null) {
        $agencyId = $employeeAgencyId;
      }
    }

    $year = (int)($_GET['year'] ?? date('Y'));
    $month = (int)($_GET['month'] ?? date('n'));

    if ($year < 1970 || $year > 2100) {
      $year = (int)date('Y');
    }

    if ($month < 1 || $month > 12) {
      $month = (int)date('n');
    }

    $firstDay = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
    $monthStart = $firstDay->format('Y-m-d');
    $monthEnd = $firstDay->modify('last day of this month')->format('Y-m-d');

    $calendarStart = $firstDay->modify('-' . (int)$firstDay->format('w') . ' days');
    $calendarEnd = $firstDay->modify('last day of this month');
    $calendarEnd = $calendarEnd->modify('+' . (6 - (int)$calendarEnd->format('w')) . ' days');

    $agencies = $this->agenciesForUser($u);
    $employees = $this->employeesForCalendarFilter($u, $agencyId);
    $calendarFilterCount =
      ((($role !== 'agency') && $agencyId !== null && $agencyId > 0) ? 1 : 0) +
      ($employeeId !== null ? 1 : 0);

    $holidayEvents = $this->holidayEvents($monthStart, $monthEnd);
    $leaveEvents = $this->leaveEvents($agencyId, $employeeId, $monthStart, $monthEnd);
    $scheduleEvents = $this->scheduleEvents($agencyId, $employeeId, $monthStart, $monthEnd);

    $calendarBarEvents = array_merge($holidayEvents, $leaveEvents);
    if ($employeeId !== null) {
      $calendarBarEvents = array_merge($calendarBarEvents, $scheduleEvents);
    }

    $allEventsForDatePanel = array_merge($holidayEvents, $leaveEvents, $scheduleEvents);

    $weeks = [];
    $cursor = $calendarStart;
    while ($cursor <= $calendarEnd) {
      $week = [];
      for ($i = 0; $i < 7; $i++) {
        $week[] = [
          'date' => $cursor->format('Y-m-d'),
          'day' => (int)$cursor->format('j'),
          'isCurrentMonth' => ((int)$cursor->format('n') === $month),
          'isToday' => ($cursor->format('Y-m-d') === date('Y-m-d')),
        ];
        $cursor = $cursor->modify('+1 day');
      }
      $weeks[] = $week;
    }

    $segments = $this->buildSegmentsForWeeks($weeks, $calendarBarEvents);
    $dateEventMap = $this->buildDateEventMap($allEventsForDatePanel);

    $selectedEmployee = null;
    if ($employeeId !== null) {
      $selectedEmployee = $this->findEmployeeById($employeeId);
    }

    $prev = $firstDay->modify('-1 month');
    $next = $firstDay->modify('+1 month');

    $this->view('calendar/index', [
      'title' => 'Calendar',
      'headerFilter' => [
        'modal' => 'calendarFilterModal',
        'label' => 'Filter',
        'active' => $calendarFilterCount > 0,
        'count' => $calendarFilterCount,
      ],
      'agencies' => $agencies,
      'employees' => $employees,
      'agencyId' => $agencyId,
      'employeeId' => $employeeId,
      'selectedEmployee' => $selectedEmployee,
      'year' => $year,
      'month' => $month,
      'monthLabel' => $firstDay->format('F Y'),
      'weeks' => $weeks,
      'segmentsByWeek' => $segments,
      'dateEventMap' => $dateEventMap,
      'prevYear' => (int)$prev->format('Y'),
      'prevMonth' => (int)$prev->format('n'),
      'nextYear' => (int)$next->format('Y'),
      'nextMonth' => (int)$next->format('n'),
    ]);
  }

  private function holidayEvents(string $from, string $to): array
  {
    $events = [];

    foreach (Holiday::all() as $row) {
      $date = (string)($row['holiday_date'] ?? '');
      if ($date === '' || $date < $from || $date > $to) {
        continue;
      }

      $type = strtolower((string)($row['type'] ?? 'regular'));
      $variant = ($type === 'special') ? 'holiday-special' : 'holiday-regular';

      $events[] = [
        'type' => 'holiday',
        'variant' => $variant,
        'title' => (string)($row['name'] ?? 'Holiday'),
        'start' => $date,
        'end' => $date,
        'meta' => ucfirst($type) . ' Holiday',
      ];
    }

    return $events;
  }

  private function leaveEvents(?int $agencyId, ?int $employeeId, string $from, string $to): array
  {
    $rows = Leave::all($agencyId);
    $events = [];

    foreach ($rows as $row) {
      $start = (string)($row['start_date'] ?? '');
      $end = (string)($row['end_date'] ?? '');
      $status = strtolower((string)($row['status'] ?? 'pending'));
      $rowEmployeeId = (int)($row['employee_id'] ?? 0);

      if ($employeeId !== null && $rowEmployeeId !== $employeeId) {
        continue;
      }

      if ($start === '' || $end === '') {
        continue;
      }

      if ($end < $from || $start > $to) {
        continue;
      }

      $employeeName = trim((string)($row['first_name'] ?? '') . ' ' . (string)($row['last_name'] ?? ''));
      $leaveType = $this->humanizeLeaveType((string)($row['leave_type'] ?? 'Leave'));

      $variant = match ($status) {
        'approved' => 'leave-approved',
        'rejected' => 'leave-rejected',
        default => 'leave-pending',
      };

      $events[] = [
        'type' => 'leave',
        'variant' => $variant,
        'title' => trim($employeeName . ' - ' . $leaveType),
        'start' => max($start, $from),
        'end' => min($end, $to),
        'meta' => ucfirst($status),
      ];
    }

    return $events;
  }

  private function scheduleEvents(?int $agencyId, ?int $employeeId, string $from, string $to): array
  {
    $pdo = DB::pdo();

    $sql = "
      SELECT
        es.work_date,
        es.first_duty_in,
        es.first_duty_out,
        es.second_duty_in,
        es.second_duty_out,
        es.overtime_in,
        es.overtime_out,
        e.id AS employee_id,
        e.agency_id,
        e.first_name,
        e.last_name
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      WHERE es.work_date BETWEEN ? AND ?
    ";
    $params = [$from, $to];

    if ($agencyId !== null && $agencyId > 0) {
      $sql .= " AND es.agency_id = ? ";
      $params[] = $agencyId;
    }

    if ($employeeId !== null && $employeeId > 0) {
      $sql .= " AND es.employee_id = ? ";
      $params[] = $employeeId;
    }

    $sql .= " ORDER BY es.work_date ASC, e.first_name ASC, e.last_name ASC ";

    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();

    $events = [];
    foreach ($rows as $row) {
      $date = (string)($row['work_date'] ?? '');
      if ($date === '') {
        continue;
      }

      $employeeName = trim((string)($row['first_name'] ?? '') . ' ' . (string)($row['last_name'] ?? ''));

      $hasDutyTime =
        $this->hasTimeValue($row['first_duty_in'] ?? null) ||
        $this->hasTimeValue($row['first_duty_out'] ?? null) ||
        $this->hasTimeValue($row['second_duty_in'] ?? null) ||
        $this->hasTimeValue($row['second_duty_out'] ?? null) ||
        $this->hasTimeValue($row['overtime_in'] ?? null) ||
        $this->hasTimeValue($row['overtime_out'] ?? null);

      if ($hasDutyTime) {
        $timeParts = [];

        if ($this->hasTimeValue($row['first_duty_in'] ?? null) || $this->hasTimeValue($row['first_duty_out'] ?? null)) {
          $timeParts[] = '1st: ' . $this->formatTimeRange($row['first_duty_in'] ?? null, $row['first_duty_out'] ?? null);
        }
        if ($this->hasTimeValue($row['second_duty_in'] ?? null) || $this->hasTimeValue($row['second_duty_out'] ?? null)) {
          $timeParts[] = '2nd: ' . $this->formatTimeRange($row['second_duty_in'] ?? null, $row['second_duty_out'] ?? null);
        }
        if ($this->hasTimeValue($row['overtime_in'] ?? null) || $this->hasTimeValue($row['overtime_out'] ?? null)) {
          $timeParts[] = 'OT: ' . $this->formatTimeRange($row['overtime_in'] ?? null, $row['overtime_out'] ?? null);
        }

        $events[] = [
          'type' => 'duty',
          'variant' => 'duty',
          'title' => trim($employeeName . ' - Duty'),
          'start' => $date,
          'end' => $date,
          'meta' => !empty($timeParts) ? implode(' | ', $timeParts) : 'Duty',
        ];
      } else {
        $events[] = [
          'type' => 'dayoff',
          'variant' => 'dayoff',
          'title' => trim($employeeName . ' - Day Off'),
          'start' => $date,
          'end' => $date,
          'meta' => 'No duty time set',
        ];
      }
    }

    return $events;
  }

  private function buildSegmentsForWeeks(array $weeks, array $events): array
  {
    $segmentsByWeek = [];

    foreach ($weeks as $weekIndex => $week) {
      $weekStart = (string)$week[0]['date'];
      $weekEnd = (string)$week[6]['date'];

      $segments = [];
      $laneEndDates = [];

      foreach ($events as $event) {
        $eventStart = (string)$event['start'];
        $eventEnd = (string)$event['end'];

        if ($eventEnd < $weekStart || $eventStart > $weekEnd) {
          continue;
        }

        $segmentStart = max($eventStart, $weekStart);
        $segmentEnd = min($eventEnd, $weekEnd);

        $startCol = $this->dateDiffDays($weekStart, $segmentStart) + 1;
        $endCol = $this->dateDiffDays($weekStart, $segmentEnd) + 1;
        $span = max(1, ($endCol - $startCol) + 1);

        $lane = 0;
        while (isset($laneEndDates[$lane]) && $laneEndDates[$lane] >= $segmentStart) {
          $lane++;
        }
        $laneEndDates[$lane] = $segmentEnd;

        $segments[] = [
          'lane' => $lane,
          'start_col' => $startCol,
          'span' => $span,
          'title' => (string)$event['title'],
          'variant' => (string)$event['variant'],
          'meta' => (string)($event['meta'] ?? ''),
        ];
      }

      $segmentsByWeek[$weekIndex] = $segments;
    }

    return $segmentsByWeek;
  }

  private function buildDateEventMap(array $events): array
  {
    $map = [];

    foreach ($events as $event) {
      $start = new \DateTimeImmutable((string)$event['start']);
      $end = new \DateTimeImmutable((string)$event['end']);

      while ($start <= $end) {
        $dateKey = $start->format('Y-m-d');
        if (!isset($map[$dateKey])) {
          $map[$dateKey] = [];
        }

        $map[$dateKey][] = [
          'type' => (string)$event['type'],
          'variant' => (string)$event['variant'],
          'title' => (string)$event['title'],
          'meta' => (string)($event['meta'] ?? ''),
        ];

        $start = $start->modify('+1 day');
      }
    }

    foreach ($map as &$items) {
      usort($items, function (array $a, array $b): int {
        return strcmp($a['title'], $b['title']);
      });
    }

    return $map;
  }

  private function findEmployeeById(int $employeeId): ?array
  {
    $st = DB::pdo()->prepare("
      SELECT
        e.id,
        e.agency_id,
        e.employee_no,
        e.first_name,
        e.last_name
      FROM employees e
      WHERE e.id = ?
      LIMIT 1
    ");
    $st->execute([$employeeId]);
    $row = $st->fetch();

    return $row ?: null;
  }

  private function employeesForCalendarFilter(array $user, ?int $agencyId): array
  {
    $params = [];
    $sql = "
      SELECT
        e.id,
        e.agency_id,
        e.employee_no,
        CONCAT(TRIM(COALESCE(e.first_name, '')), ' ', TRIM(COALESCE(e.last_name, ''))) AS employee_name
      FROM employees e
      WHERE (e.status IS NULL OR e.status = '' OR e.status = 'active')
    ";

    $role = (string)($user['role'] ?? '');

    if ($role === 'agency') {
      $sql .= " AND e.agency_id = ? ";
      $params[] = (int)($user['agency_id'] ?? 0);
    } elseif ($agencyId !== null && $agencyId > 0) {
      $sql .= " AND e.agency_id = ? ";
      $params[] = $agencyId;
    } elseif (in_array($role, ['operator', 'finance', 'bu_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        return [];
      }

      $placeholders = implode(',', array_fill(0, count($buildingIds), '?'));
      $sql .= " AND e.agency_id IN (
        SELECT a.id
        FROM agencies a
        WHERE a.building_id IN ({$placeholders})
      ) ";
      foreach ($buildingIds as $buildingId) {
        $params[] = (int)$buildingId;
      }
    }

    $sql .= " ORDER BY employee_name ASC, e.id ASC ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();

    return is_array($rows) ? $rows : [];
  }

  private function dateDiffDays(string $from, string $to): int
  {
    $fromDate = new \DateTimeImmutable($from);
    $toDate = new \DateTimeImmutable($to);
    return (int)$fromDate->diff($toDate)->format('%a');
  }

  private function humanizeLeaveType(string $value): string
  {
    $value = trim($value);
    if ($value === '') {
      return 'Leave';
    }

    $value = str_replace(['_', '-'], ' ', $value);
    return ucwords(strtolower($value));
  }

  private function hasTimeValue($value): bool
  {
    if ($value === null) {
      return false;
    }

    return trim((string)$value) !== '';
  }

  private function formatTimeRange($from, $to): string
  {
    $fromText = $this->hasTimeValue($from) ? trim((string)$from) : '--';
    $toText = $this->hasTimeValue($to) ? trim((string)$to) : '--';
    return $fromText . ' - ' . $toText;
  }

  private function canAccessAgency(array $user, int $agencyId): bool
  {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin') {
      return true;
    }

    if ($role === 'agency') {
      return (int)($user['agency_id'] ?? 0) === $agencyId;
    }

    if (!in_array($role, ['operator', 'finance', 'bu_head'], true)) {
      return false;
    }

    $agency = Agency::find($agencyId);
    if (!$agency) {
      return false;
    }

    $buildingIds = $this->userBuildingIds($user);
    $agencyBuildingId = (int)($agency['building_id'] ?? 0);

    return $agencyBuildingId > 0 && in_array($agencyBuildingId, $buildingIds, true);
  }

  private function agenciesForUser(array $user): array
  {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin' || $role === 'operator') {
      return Agency::all();
    }

    if ($role === 'agency') {
      $agencyId = (int)($user['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        return [];
      }

      $agency = Agency::find($agencyId);
      return $agency ? [$agency] : [];
    }

    if (in_array($role, ['finance', 'bu_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        return [];
      }

      $all = Agency::all();
      return array_values(array_filter($all, function ($agency) use ($buildingIds) {
        $buildingId = (int)($agency['building_id'] ?? 0);
        return $buildingId > 0 && in_array($buildingId, $buildingIds, true);
      }));
    }

    return [];
  }

  private function userBuildingIds(array $user): array
  {
    $ids = $user['building_ids'] ?? [];

    if (!is_array($ids) || empty($ids)) {
      $single = (int)($user['building_id'] ?? 0);
      $ids = $single > 0 ? [$single] : [];
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
    sort($ids);

    return $ids;
  }
}
