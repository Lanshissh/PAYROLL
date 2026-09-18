<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Response;

final class RealtimeController extends BaseController {
  private const STREAM_SECONDS = 60;
  private const POLL_SECONDS = 3;
  private const STATE_VERSION = 'polling-v2';

  public function state(): void {
    Auth::requireLogin();

    $this->releaseSessionLock();
    Response::json($this->buildStatePayload($this->requestedGroups()));
  }

  public function stream(): void {
    Auth::requireLogin();

    $this->releaseSessionLock();
    @set_time_limit(0);

    header('Content-Type: text/event-stream; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Accel-Buffering: no');

    $startedAt = time();
    $lastHash = '';

    while (!connection_aborted() && (time() - $startedAt) < self::STREAM_SECONDS) {
      $payload = $this->buildStatePayload($this->requestedGroups());
      $hash = (string)($payload['hash'] ?? '');

      if ($hash !== $lastHash) {
        $lastHash = $hash;
        $this->sendEvent('state', $payload);
      } else {
        echo ": keepalive\n\n";
        $this->flushStream();
      }

      sleep(self::POLL_SECONDS);
    }

    $this->sendEvent('done', [
      'ok' => true,
      'refreshed_at' => date(DATE_ATOM),
    ]);
  }

  private function buildStatePayload(array $requestedGroups = []): array {
    $groups = [
      'directory' => [
        'users',
        'user_buildings',
        'buildings',
        'companies',
        'company_buildings',
        'agencies',
        'agency_buildings',
        'employees',
        'employee_biometrics',
        'payroll_positions',
        'payroll_position_requests',
        'payroll_multiplier_profiles',
        'payroll_multiplier_profile_requests',
        'tax_settings',
        'tax_setting_requests',
        'holiday_groups',
        'holidays',
      ],
      'timekeeping' => [
        'employee_schedules',
        'attendance_approvals',
        'attendance_logs',
        'timesheets',
        'overtime_requests',
        'change_dayoff_requests',
        'reliever_posting_requests',
      ],
      'manpower' => [
        'manpower_posting_requests',
        'manpower_schedule_proposals',
      ],
      'payroll' => [
        'payroll_runs',
        'payroll_items',
        'payroll_approvals',
      ],
      'inbox' => [
        'notifications',
      ],
      'audit' => [
        'audit_logs',
      ],
    ];

    if ($requestedGroups !== []) {
      $groups = array_intersect_key($groups, array_fill_keys($requestedGroups, true));
    }

    $groupStates = [];
    foreach ($groups as $group => $tables) {
      $tableStates = [];
      foreach ($tables as $table) {
        $tableState = $this->tableState($table);
        if ($tableState !== null) {
          $tableStates[$table] = $tableState;
        }
      }

      $groupStates[$group] = [
        'hash' => hash(
          'sha256',
          self::STATE_VERSION . '|' . (json_encode($tableStates, JSON_UNESCAPED_SLASHES) ?: '')
        ),
        'tables' => $tableStates,
      ];
    }

    $hashParts = [];
    foreach ($groupStates as $group => $state) {
      $hashParts[$group] = (string)($state['hash'] ?? '');
    }

    return [
      'ok' => true,
      'hash' => hash('sha256', json_encode($hashParts, JSON_UNESCAPED_SLASHES) ?: ''),
      'groups' => $hashParts,
      'refreshed_at' => date(DATE_ATOM),
    ];
  }

  private function requestedGroups(): array {
    $rawGroups = explode(',', (string)($_GET['groups'] ?? ''));
    $allowedGroups = ['directory', 'timekeeping', 'manpower', 'payroll', 'inbox', 'audit'];

    return array_values(array_unique(array_filter(
      array_map(static fn(string $group): string => strtolower(trim($group)), $rawGroups),
      static fn(string $group): bool => in_array($group, $allowedGroups, true)
    )));
  }

  private function tableState(string $table): ?array {
    if (!preg_match('/^[a-z0-9_]+$/', $table)) {
      return null;
    }

    $columns = $this->tableColumns($table);
    if ($columns === []) {
      return null;
    }

    $select = ['COUNT(*) AS row_count'];
    $idColumn = $this->firstExistingColumn($columns, ['id', 'payroll_run_id']);
    if ($idColumn !== null) {
      $select[] = 'COALESCE(MAX(`' . $idColumn . '`), 0) AS max_id';
    } else {
      $select[] = '0 AS max_id';
    }

    foreach ($this->timestampColumns($columns) as $column) {
      $select[] = 'COALESCE(MAX(UNIX_TIMESTAMP(`' . $column . '`)), 0) AS `' . $column . '_ts`';
    }

    $sql = 'SELECT ' . implode(', ', $select) . ' FROM `' . $table . '`';
    $row = DB::pdo()->query($sql)->fetch(\PDO::FETCH_ASSOC) ?: [];

    return array_map(static function ($value) {
      return is_numeric($value) ? (string)$value : (string)($value ?? '');
    }, $row);
  }

  private function tableColumns(string $table): array {
    static $cache = [];

    if (array_key_exists($table, $cache)) {
      return $cache[$table];
    }

    try {
      $st = DB::pdo()->query('DESCRIBE `' . $table . '`');
      $columns = [];
      foreach ($st->fetchAll() as $row) {
        $field = (string)($row['Field'] ?? '');
        if ($field !== '' && preg_match('/^[a-z0-9_]+$/', $field)) {
          $columns[$field] = true;
        }
      }
      $cache[$table] = $columns;
    } catch (\Throwable $e) {
      $cache[$table] = [];
    }

    return $cache[$table];
  }

  private function firstExistingColumn(array $columns, array $candidates): ?string {
    foreach ($candidates as $candidate) {
      if (isset($columns[$candidate])) {
        return $candidate;
      }
    }

    return null;
  }

  private function timestampColumns(array $columns): array {
    $candidates = [
      'updated_at',
      'created_at',
      'submitted_at',
      'operation_approved_at',
      'bu_head_approved_at',
      'reviewed_at',
      'read_at',
      'archived_at',
      'locked_at',
      'deactivated_at',
      'agency_received_at',
      'finance_ack_at',
      'finalized_at',
      'bu_head_received_at',
      'requested_at',
    ];

    return array_values(array_filter($candidates, static fn(string $column): bool => isset($columns[$column])));
  }

  private function sendEvent(string $event, array $payload): void {
    echo 'event: ' . $event . "\n";
    echo 'data: ' . json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n\n";
    $this->flushStream();
  }

  private function flushStream(): void {
    if (function_exists('ob_get_level')) {
      while (ob_get_level() > 0) {
        @ob_end_flush();
      }
    }

    @flush();
  }
}
