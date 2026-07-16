<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;
use App\Models\Agency;
use App\Models\ChangeDayOffRequest;
use App\Models\EmployeeSchedule;
use App\Models\Holiday;
use App\Models\RelieverPostingRequest;

final class CalendarController extends BaseController
{
  public function index(): void
  {
    Auth::requireRole('admin', 'operation', 'agency', 'finance', 'finance_supervisor', 'bu_head', 'security_head');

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
    $visibleAgencyIds = $this->agencyIdsFromRows($agencies);
    $employees = $this->employeesForCalendarFilter($u, $agencyId);
    $calendarFilterCount =
      ((($role !== 'agency') && $agencyId !== null && $agencyId > 0) ? 1 : 0) +
      ($employeeId !== null ? 1 : 0);

    $holidayEvents = $this->holidayEvents($monthStart, $monthEnd);
    $scheduleEvents = $this->scheduleEvents($agencyId, $employeeId, $monthStart, $monthEnd, $visibleAgencyIds);
    $overtimeEvents = $this->overtimeEvents($agencyId, $employeeId, $monthStart, $monthEnd, $visibleAgencyIds);
    $relieverEvents = $this->relieverEvents($agencyId, $employeeId, $monthStart, $monthEnd, $visibleAgencyIds);
    $changeDayOffEvents = $this->changeDayOffEvents($agencyId, $employeeId, $monthStart, $monthEnd, $visibleAgencyIds);

    $calendarBarEvents = $holidayEvents;
    if ($employeeId !== null) {
      $calendarBarEvents = array_merge(
        $calendarBarEvents,
        $scheduleEvents,
        $overtimeEvents,
        $relieverEvents,
        $changeDayOffEvents
      );
    }

    $allEventsForDatePanel = array_merge(
      $holidayEvents,
      $scheduleEvents,
      $overtimeEvents,
      $relieverEvents,
      $changeDayOffEvents
    );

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

  private function scheduleEvents(?int $agencyId, ?int $employeeId, string $from, string $to, array $scopeAgencyIds = []): array
  {
    EmployeeSchedule::ensureSchema();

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
        es.remarks,
        e.id AS employee_id,
        e.agency_id,
        e.first_name,
        e.last_name
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      WHERE es.work_date BETWEEN ? AND ?
        AND EXISTS (
          SELECT 1
          FROM attendance_approvals aa
          WHERE aa.agency_id = es.agency_id
            AND aa.workflow_type = 'schedule'
            AND (aa.building_id = 0 OR aa.building_id = COALESCE(es.building_id, 0))
            AND es.work_date BETWEEN aa.period_start AND aa.period_end
            AND (aa.status = 'bu_head_approved' OR aa.bu_head_approved_at IS NOT NULL)
        )
    ";
    $params = [$from, $to];

    $this->applyAgencyFilter($sql, $params, 'es.agency_id', $agencyId, $scopeAgencyIds);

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
      $remarks = trim((string)($row['remarks'] ?? ''));

      $hasDutyTime =
        $this->hasTimeValue($row['first_duty_in'] ?? null) ||
        $this->hasTimeValue($row['first_duty_out'] ?? null) ||
        $this->hasTimeValue($row['second_duty_in'] ?? null) ||
        $this->hasTimeValue($row['second_duty_out'] ?? null) ||
        $this->hasTimeValue($row['overtime_in'] ?? null) ||
        $this->hasTimeValue($row['overtime_out'] ?? null);

      if ($hasDutyTime) {
        $timeParts = [];
        $wholeDutyRange = $this->wholeDutyRange($date, $row);

        if ($this->hasTimeValue($row['first_duty_in'] ?? null) || $this->hasTimeValue($row['first_duty_out'] ?? null)) {
          $timeParts[] = '1st: ' . $this->formatTimeRange($row['first_duty_in'] ?? null, $row['first_duty_out'] ?? null);
        }
        if ($this->hasTimeValue($row['second_duty_in'] ?? null) || $this->hasTimeValue($row['second_duty_out'] ?? null)) {
          $timeParts[] = '2nd: ' . $this->formatTimeRange($row['second_duty_in'] ?? null, $row['second_duty_out'] ?? null);
        }
        if ($this->hasTimeValue($row['overtime_in'] ?? null) || $this->hasTimeValue($row['overtime_out'] ?? null)) {
          $timeParts[] = 'OT: ' . $this->formatTimeRange($row['overtime_in'] ?? null, $row['overtime_out'] ?? null);
        }

        $meta = $wholeDutyRange !== ''
          ? 'Approved Schedule | Whole Duty: ' . $wholeDutyRange
          : (!empty($timeParts) ? 'Approved Schedule | ' . implode(' | ', $timeParts) : 'Approved Schedule');
        if ($remarks !== '') {
          $meta .= ' | Remarks: ' . $remarks;
        }

        $events[] = [
          'type' => 'duty',
          'variant' => 'duty',
          'title' => trim($employeeName . ' - Duty'),
          'start' => $date,
          'end' => $date,
          'meta' => $meta,
        ];
      } else {
        $meta = 'Approved Schedule | No duty time set';
        if ($remarks !== '') {
          $meta .= ' | Remarks: ' . $remarks;
        }

        $events[] = [
          'type' => 'dayoff',
          'variant' => 'dayoff',
          'title' => trim($employeeName . ' - Day Off'),
          'start' => $date,
          'end' => $date,
          'meta' => $meta,
        ];
      }
    }

    return $events;
  }

  private function overtimeEvents(?int $agencyId, ?int $employeeId, string $from, string $to, array $scopeAgencyIds = []): array
  {
    $sql = "
      SELECT
        otr.id,
        otr.employee_id,
        otr.agency_id,
        otr.work_date,
        otr.start_time,
        otr.end_time,
        otr.minutes_ot,
        otr.approved_minutes,
        otr.status,
        otr.reason,
        e.first_name,
        e.last_name
      FROM overtime_requests otr
      JOIN employees e ON e.id = otr.employee_id
      WHERE otr.work_date BETWEEN ? AND ?
        AND otr.status IN ('pending', 'pending_bu_head', 'approved')
    ";
    $params = [$from, $to];

    $this->applyAgencyFilter($sql, $params, 'otr.agency_id', $agencyId, $scopeAgencyIds);

    if ($employeeId !== null && $employeeId > 0) {
      $sql .= " AND otr.employee_id = ? ";
      $params[] = $employeeId;
    }

    $sql .= " ORDER BY otr.work_date ASC, e.first_name ASC, e.last_name ASC, otr.id ASC ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);

    $events = [];
    foreach ($st->fetchAll() as $row) {
      $date = (string)($row['work_date'] ?? '');
      if ($date === '') {
        continue;
      }

      $status = strtolower(trim((string)($row['status'] ?? '')));
      $minutes = (int)($row['minutes_ot'] ?? 0);
      $approvedMinutes = (int)($row['approved_minutes'] ?? 0);
      if ($minutes <= 0) {
        $minutes = (int)($row['minutes_ot'] ?? 0);
      }

      $timeText = $this->timeOrMinutes($row['start_time'] ?? null, $row['end_time'] ?? null, $minutes);
      $reason = trim((string)($row['reason'] ?? ''));
      $isApproved = $status === 'approved';
      $metaParts = [
        $isApproved ? 'Approved Overtime' : 'Overtime Approval',
        $timeText,
        $this->statusLabel($status),
      ];
      if ($isApproved && $approvedMinutes > 0) {
        $metaParts[] = 'Approved: ' . $this->formatMinutes($approvedMinutes);
      }
      if ($reason !== '') {
        $metaParts[] = 'Reason: ' . $reason;
      }

      $events[] = [
        'type' => 'overtime',
        'variant' => $isApproved ? 'overtime-approved' : 'overtime-pending',
        'title' => $this->employeeName($row) . ($isApproved ? ' - OT Approved' : ' - OT Pending'),
        'start' => $date,
        'end' => $date,
        'meta' => implode(' | ', array_filter($metaParts, static fn($part) => trim((string)$part) !== '')),
        'url' => $this->requestQueueUrl('/attendance/overtime', $status, $date, (int)($row['agency_id'] ?? 0)),
        'action_label' => $isApproved ? 'Open approved OT' : 'Open OT approval',
      ];
    }

    return $events;
  }

  private function relieverEvents(?int $agencyId, ?int $employeeId, string $from, string $to, array $scopeAgencyIds = []): array
  {
    RelieverPostingRequest::ensureRelieverEmployeeColumn();

    $sql = "
      SELECT
        rpr.id,
        rpr.employee_id,
        rpr.reliever_employee_id,
        rpr.agency_id,
        rpr.duty_date,
        rpr.reliever_name,
        rpr.reliever_contact,
        rpr.reason,
        rpr.status,
        e.first_name,
        e.last_name,
        rel.first_name AS reliever_first_name,
        rel.last_name AS reliever_last_name
      FROM reliever_posting_requests rpr
      JOIN employees e ON e.id = rpr.employee_id
      LEFT JOIN employees rel ON rel.id = rpr.reliever_employee_id
      WHERE rpr.duty_date BETWEEN ? AND ?
        AND rpr.status IN ('pending', 'approved')
    ";
    $params = [$from, $to];

    $this->applyAgencyFilter($sql, $params, 'rpr.agency_id', $agencyId, $scopeAgencyIds);

    if ($employeeId !== null && $employeeId > 0) {
      $sql .= " AND (rpr.employee_id = ? OR rpr.reliever_employee_id = ?) ";
      $params[] = $employeeId;
      $params[] = $employeeId;
    }

    $sql .= " ORDER BY rpr.duty_date ASC, e.first_name ASC, e.last_name ASC, rpr.id ASC ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);

    $events = [];
    foreach ($st->fetchAll() as $row) {
      $date = (string)($row['duty_date'] ?? '');
      if ($date === '') {
        continue;
      }

      $status = strtolower(trim((string)($row['status'] ?? '')));
      $isApproved = $status === 'approved';
      $coveredName = $this->employeeName($row);
      $relieverName = trim((string)($row['reliever_first_name'] ?? '') . ' ' . (string)($row['reliever_last_name'] ?? ''));
      if ($relieverName === '') {
        $relieverName = trim((string)($row['reliever_name'] ?? ''));
      }
      $reason = trim((string)($row['reason'] ?? ''));

      $metaParts = [
        $isApproved ? 'Approved Reliever' : 'Reliever Approval',
        $this->statusLabel($status),
        $relieverName !== '' ? 'Reliever: ' . $relieverName : '',
      ];
      if ($reason !== '') {
        $metaParts[] = 'Reason: ' . $reason;
      }

      $events[] = [
        'type' => 'reliever',
        'variant' => $isApproved ? 'reliever-approved' : 'reliever-pending',
        'title' => $coveredName . ($isApproved ? ' - Reliever Approved' : ' - Reliever Pending'),
        'start' => $date,
        'end' => $date,
        'meta' => implode(' | ', array_filter($metaParts, static fn($part) => trim((string)$part) !== '')),
        'url' => $this->requestQueueUrl('/attendance/reliever', $status, $date, (int)($row['agency_id'] ?? 0)),
        'action_label' => $isApproved ? 'Open approved reliever' : 'Open reliever approval',
      ];
    }

    return $events;
  }

  private function changeDayOffEvents(?int $agencyId, ?int $employeeId, string $from, string $to, array $scopeAgencyIds = []): array
  {
    ChangeDayOffRequest::ensureSchema();

    $sql = "
      SELECT
        cdr.id,
        cdr.employee_id,
        cdr.agency_id,
        cdr.current_rest_date,
        cdr.requested_rest_days,
        cdr.effective_date,
        cdr.reason,
        cdr.status,
        e.first_name,
        e.last_name
      FROM change_dayoff_requests cdr
      JOIN employees e ON e.id = cdr.employee_id
      WHERE cdr.effective_date BETWEEN ? AND ?
        AND cdr.status IN ('pending', 'approved')
    ";
    $params = [$from, $to];

    $this->applyAgencyFilter($sql, $params, 'cdr.agency_id', $agencyId, $scopeAgencyIds);

    if ($employeeId !== null && $employeeId > 0) {
      $sql .= " AND cdr.employee_id = ? ";
      $params[] = $employeeId;
    }

    $sql .= " ORDER BY cdr.effective_date ASC, e.first_name ASC, e.last_name ASC, cdr.id ASC ";

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);

    $events = [];
    foreach ($st->fetchAll() as $row) {
      $date = (string)($row['effective_date'] ?? '');
      if ($date === '') {
        continue;
      }

      $currentRestDate = trim((string)($row['current_rest_date'] ?? ''));
      $requestedRestDays = trim((string)($row['requested_rest_days'] ?? ''));
      $reason = trim((string)($row['reason'] ?? ''));
      $status = strtolower(trim((string)($row['status'] ?? '')));
      $isApproved = $status === 'approved';

      $metaParts = [
        $isApproved ? 'Approved Change Day-Off' : 'Change Day-Off Approval',
        $this->statusLabel($status),
      ];
      if ($currentRestDate !== '') {
        $metaParts[] = 'From: ' . $currentRestDate;
      }
      if ($requestedRestDays !== '') {
        $metaParts[] = 'Rest Day: ' . $requestedRestDays;
      }
      if ($reason !== '') {
        $metaParts[] = 'Reason: ' . $reason;
      }

      $events[] = [
        'type' => 'change_dayoff',
        'variant' => $isApproved ? 'change-dayoff-approved' : 'change-dayoff-pending',
        'title' => $this->employeeName($row) . ($isApproved ? ' - Day-Off Changed' : ' - Day-Off Pending'),
        'start' => $date,
        'end' => $date,
        'meta' => implode(' | ', array_filter($metaParts, static fn($part) => trim((string)$part) !== '')),
        'url' => $this->requestQueueUrl('/attendance/dayoff', $status, $date, (int)($row['agency_id'] ?? 0)),
        'action_label' => $isApproved ? 'Open approved day-off' : 'Open day-off approval',
      ];
    }

    return $events;
  }

  private function applyAgencyFilter(string &$sql, array &$params, string $column, ?int $agencyId, array $scopeAgencyIds): void
  {
    if ($agencyId !== null && $agencyId > 0) {
      $sql .= " AND {$column} = ? ";
      $params[] = $agencyId;
      return;
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $scopeAgencyIds), fn($id) => $id > 0)));
    if (empty($ids)) {
      $sql .= " AND 1 = 0 ";
      return;
    }

    $sql .= " AND {$column} IN (" . implode(',', array_fill(0, count($ids), '?')) . ") ";
    foreach ($ids as $id) {
      $params[] = $id;
    }
  }

  private function agencyIdsFromRows(array $agencies): array
  {
    return array_values(array_unique(array_filter(array_map(
      static fn($agency): int => (int)($agency['id'] ?? 0),
      $agencies
    ), static fn(int $id): bool => $id > 0)));
  }

  private function employeeName(array $row): string
  {
    $name = trim((string)($row['first_name'] ?? '') . ' ' . (string)($row['last_name'] ?? ''));
    return $name !== '' ? $name : 'Employee #' . (string)($row['employee_id'] ?? '');
  }

  private function timeOrMinutes($from, $to, int $minutes): string
  {
    if ($this->hasTimeValue($from) || $this->hasTimeValue($to)) {
      return $this->formatTimeRange($from, $to);
    }

    return $this->formatMinutes($minutes);
  }

  private function wholeDutyRange(string $workDate, array $row): string
  {
    $segments = [
      [$row['first_duty_in'] ?? null, $row['first_duty_out'] ?? null],
      [$row['second_duty_in'] ?? null, $row['second_duty_out'] ?? null],
      [$row['overtime_in'] ?? null, $row['overtime_out'] ?? null],
    ];

    $anchorTs = null;
    foreach ($segments as [$start, $end]) {
      $anchorValue = $this->hasTimeValue($start) ? $start : ($this->hasTimeValue($end) ? $end : null);
      if ($anchorValue === null) {
        continue;
      }

      $anchorTs = strtotime($workDate . ' ' . trim((string)$anchorValue));
      if ($anchorTs !== false) {
        break;
      }
    }

    $startTs = null;
    $endTs = null;

    foreach ($segments as [$start, $end]) {
      if (!$this->hasTimeValue($start) && !$this->hasTimeValue($end)) {
        continue;
      }

      $segmentStart = $this->hasTimeValue($start) ? strtotime($workDate . ' ' . trim((string)$start)) : null;
      $segmentEnd = $this->hasTimeValue($end) ? strtotime($workDate . ' ' . trim((string)$end)) : null;

      if ($segmentStart === false) {
        $segmentStart = null;
      }
      if ($segmentEnd === false) {
        $segmentEnd = null;
      }

      if ($anchorTs !== null && $segmentStart !== null && $segmentStart < $anchorTs) {
        $segmentStart = strtotime('+1 day', $segmentStart);
      }

      if ($segmentStart !== null && $segmentEnd !== null && $segmentEnd <= $segmentStart) {
        $segmentEnd = strtotime('+1 day', $segmentEnd);
      } elseif ($anchorTs !== null && $segmentEnd !== null && $segmentEnd < $anchorTs) {
        $segmentEnd = strtotime('+1 day', $segmentEnd);
      }

      if ($segmentStart !== null) {
        $startTs = $startTs === null ? $segmentStart : min($startTs, $segmentStart);
      }

      if ($segmentEnd !== null) {
        $endTs = $endTs === null ? $segmentEnd : max($endTs, $segmentEnd);
      }
    }

    if ($startTs === null || $endTs === null) {
      return '';
    }

    return date('H:i:s', $startTs) . ' - ' . date('H:i:s', $endTs);
  }

  private function formatMinutes(int $minutes): string
  {
    $minutes = max(0, $minutes);
    if ($minutes <= 0) {
      return 'Minutes not set';
    }

    $hours = intdiv($minutes, 60);
    $remaining = $minutes % 60;

    if ($hours > 0 && $remaining > 0) {
      return $hours . 'h ' . $remaining . 'm';
    }

    if ($hours > 0) {
      return $hours . 'h';
    }

    return $remaining . 'm';
  }

  private function statusLabel(string $status): string
  {
    $status = trim(str_replace('_', ' ', $status));
    return $status !== '' ? ucwords($status) : 'Pending';
  }

  private function requestQueueUrl(string $path, string $status, string $date, int $agencyId): string
  {
    $query = [
      'status' => $status,
      'from' => $date,
      'to' => $date,
    ];

    if ($agencyId > 0) {
      $query['agency_id'] = $agencyId;
    }

    return Response::url($path . '?' . http_build_query($query));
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
          'url' => (string)($event['url'] ?? ''),
          'action_label' => (string)($event['action_label'] ?? ''),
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
    } elseif (in_array($role, ['operation', 'finance', 'bu_head', 'finance_supervisor', 'security_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        return [];
      }

      $sql .= " AND e.agency_id IN (
        SELECT a.id
        FROM agencies a
        WHERE " . Agency::buildingExistsCondition('a', count($buildingIds)) . "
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

    if (!in_array($role, ['operation', 'finance', 'bu_head', 'finance_supervisor', 'security_head'], true)) {
      return false;
    }

    $agency = Agency::find($agencyId);
    if (!$agency) {
      return false;
    }

    if ($role === 'security_head' && strtolower(trim(($agency['category'] ?? ''))) !== 'security') {
      return false;
    }
    if ($role === 'operation' && strtolower(trim(($agency['category'] ?? ''))) !== 'housekeeping') {
      return false;
    }

    $buildingIds = $this->userBuildingIds($user);
    return Agency::overlapsBuildings($agency, $buildingIds);
  }

  private function agenciesForUser(array $user): array
  {
    $role = (string)($user['role'] ?? '');

    if ($role === 'admin') {
      return Agency::all();
    }

    if ($role === 'operation') {
      return array_values(array_filter(Agency::all(), static fn(array $a): bool => strtolower(trim(($a['category'] ?? 'housekeeping'))) === 'housekeeping'));
    }

    if ($role === 'agency') {
      $agencyId = (int)($user['agency_id'] ?? 0);
      if ($agencyId <= 0) {
        return [];
      }

      $agency = Agency::find($agencyId);
      return $agency ? [$agency] : [];
    }

    if (in_array($role, ['finance', 'bu_head', 'finance_supervisor', 'security_head'], true)) {
      $buildingIds = $this->userBuildingIds($user);
      if (empty($buildingIds)) {
        return [];
      }

      $all = Agency::all();
      return array_values(array_filter($all, function ($agency) use ($buildingIds, $role) {
        if (!Agency::overlapsBuildings($agency, $buildingIds)) {
          return false;
        }
        if ($role === 'security_head') {
          return strtolower(trim(($agency['category'] ?? ''))) === 'security';
        }
        if ($role === 'operation') {
          return strtolower(trim(($agency['category'] ?? ''))) === 'housekeeping';
        }
        return true;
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
