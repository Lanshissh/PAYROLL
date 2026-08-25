<?php
namespace App\Services\ZK;

use App\Core\DB;
use App\Models\Employee;
use App\Models\EmployeeBiometric;

final class ZKEmployeeSyncService
{
    public static function syncDeviceEmployees(array $device): array
    {
        $deviceId = (int)($device['id'] ?? 0);
        $buildingId = (int)($device['building_id'] ?? 0);
        $ip = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);

        if ($deviceId <= 0 || $buildingId <= 0 || $ip === '') {
            throw new \InvalidArgumentException('Biometrics device is missing required connection details.');
        }

        $deviceData = ZKService::fetchUsersData($ip, $port);
        $deviceUsers = is_array($deviceData['users'] ?? null) ? $deviceData['users'] : [];
        // Device identities are building-scoped. The same numeric user ID can
        // legitimately belong to a different employee in another building.
        $employees = Employee::activeByBuilding($buildingId);
        $indexes = self::buildIndexes($employees);

        $summary = [
            'total_users' => count($deviceUsers),
            'matched' => 0,
            'assigned' => 0,
            'updated' => 0,
            'already_synced' => 0,
            'unmatched' => 0,
            'conflicts' => 0,
            'invalid' => 0,
            'device_profiles_updated' => 0,
            'device_profile_failures' => 0,
        ];
        $details = [];
        $employeesToRefresh = [];
        $lockedEmployeeAssignments = [];
        $deviceProfileUpdates = [];

        $pdo = DB::pdo();
        $pdo->beginTransaction();

        try {
            foreach ($deviceUsers as $user) {
                $uid = trim((string)($user['uid'] ?? ''));
                $userId = trim((string)($user['user_id'] ?? ''));
                $name = self::normalizeDeviceName(
                    trim((string)($user['name'] ?? '')),
                    $uid,
                    $userId
                );

                if ($uid === '') {
                    $summary['invalid']++;
                    $details[] = self::formatDetail('invalid', $uid, $userId, $name, 'Missing device UID.');
                    continue;
                }

                $match = self::matchEmployee($uid, $userId, $name, $indexes);
                if ($match['employee'] === null) {
                    $bucket = $match['bucket'] ?? 'unmatched';
                    if (!isset($summary[$bucket])) {
                        $bucket = 'unmatched';
                    }

                    $summary[$bucket]++;
                    $details[] = self::formatDetail($bucket, $uid, $userId, $name, $match['reason'] ?? 'No matching employee found.');
                    continue;
                }

                /** @var array<string,mixed> $employee */
                $employee = $match['employee'];
                $employeeId = (int)($employee['id'] ?? 0);

                if ($employeeId <= 0) {
                    $summary['unmatched']++;
                    $details[] = self::formatDetail('unmatched', $uid, $userId, $name, 'Matched employee record is invalid.');
                    continue;
                }

                if (isset($lockedEmployeeAssignments[$employeeId]) && $lockedEmployeeAssignments[$employeeId] !== $uid) {
                    $summary['conflicts']++;
                    $details[] = self::formatDetail(
                        'conflicts',
                        $uid,
                        $userId,
                        $name,
                        'Another device enrollment in this sync already matched the same employee.'
                    );
                    continue;
                }

                $uidKey = self::normalizeKey($uid);
                $uidCandidates = self::uniqueEmployees($indexes['by_uid'][$uidKey] ?? []);
                if (count($uidCandidates) > 1) {
                    $summary['conflicts']++;
                    $details[] = self::formatDetail(
                        'conflicts',
                        $uid,
                        $userId,
                        $name,
                        'This UID is already assigned to multiple active employees.'
                    );
                    continue;
                }

                if (count($uidCandidates) === 1 && (int)($uidCandidates[0]['id'] ?? 0) !== $employeeId) {
                    $summary['conflicts']++;
                    $details[] = self::formatDetail(
                        'conflicts',
                        $uid,
                        $userId,
                        $name,
                        'This UID is already assigned to another active employee.'
                    );
                    continue;
                }

                $currentUid = trim((string)($employee['biometrics_uid'] ?? ''));
                $resolvedEmployeeUid = self::resolveEmployeeBiometricsUid($uid, $userId, $employee);
                if ($resolvedEmployeeUid === '') {
                    $resolvedEmployeeUid = $uid;
                }

                if ($currentUid === $resolvedEmployeeUid || $currentUid !== '') {
                    $summary['already_synced']++;
                } else {
                    Employee::updateBiometricsUid($employeeId, $resolvedEmployeeUid);
                    $summary['assigned']++;
                }

                EmployeeBiometric::setDeviceMapping($employeeId, $deviceId, $resolvedEmployeeUid);

                $summary['matched']++;
                $lockedEmployeeAssignments[$employeeId] = $uid;
                $employeesToRefresh[$employeeId] = true;
                $updatedEmployee = $employee;
                $updatedEmployee['biometrics_uid'] = $resolvedEmployeeUid;
                self::refreshIndexesForEmployee($indexes, $employee, $updatedEmployee);

                $desiredUserId = self::desiredDeviceUserId($uid, $userId, $employee);
                $desiredName = self::deviceUserName($name, $employee);
                if ($desiredUserId !== $userId || $desiredName !== $name) {
                    $deviceProfileUpdates[$uid] = [
                        'uid' => (int)$uid,
                        'user_id' => $desiredUserId,
                        'name' => $desiredName,
                        'password' => trim((string)($user['password'] ?? '')),
                        'privilege' => (int)($user['privilege'] ?? 0),
                    ];
                }
            }

            foreach (array_keys($employeesToRefresh) as $employeeId) {
                EmployeeBiometric::syncEmployeeHomeDeviceMappings((int)$employeeId);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        if ($deviceProfileUpdates !== []) {
            self::rewriteDeviceProfiles($ip, $port, $deviceProfileUpdates, $summary, $details);
        }

        $summary['device_time'] = $deviceData['device_time'] ?? null;
        $summary['details'] = $details;
        $summary['message'] = self::buildMessage($device, $summary);

        return $summary;
    }

    private static function buildIndexes(array $employees): array
    {
        $indexes = [
            'employees' => [],
            'by_uid' => [],
            'by_employee_no' => [],
            'by_full_name' => [],
            'by_last_first' => [],
        ];

        foreach ($employees as $employee) {
            $employeeId = (int)($employee['id'] ?? 0);
            if ($employeeId <= 0) {
                continue;
            }

            $indexes['employees'][$employeeId] = $employee;
            self::appendIndex($indexes['by_uid'], $employee['biometrics_uid'] ?? '', $employee);
            self::appendIndex($indexes['by_employee_no'], $employee['employee_no'] ?? '', $employee);
            self::appendIndex($indexes['by_full_name'], self::employeeFullName($employee), $employee);
            self::appendIndex($indexes['by_last_first'], self::employeeLastFirstName($employee), $employee);
        }

        return $indexes;
    }

    private static function rewriteDeviceProfiles(string $ip, int $port, array $updates, array &$summary, array &$details): void
    {
        $client = null;

        try {
            $client = ZKService::connectClient($ip, $port);
            ZKService::disableClient($client);

            if (!method_exists($client, 'setUser')) {
                throw new \RuntimeException('Device connection library does not support updating user IDs.');
            }

            $refreshed = false;
            foreach ($updates as $update) {
                $uid = (int)($update['uid'] ?? 0);
                $userId = trim((string)($update['user_id'] ?? ''));
                if ($uid <= 0 || $userId === '') {
                    continue;
                }

                try {
                    $written = $client->setUser(
                        $uid,
                        $userId,
                        trim((string)($update['name'] ?? $userId)),
                        trim((string)($update['password'] ?? '')),
                        (int)($update['privilege'] ?? 0)
                    );

                    if (!$written) {
                        throw new \RuntimeException('The device rejected the user ID update.');
                    }

                    $summary['device_profiles_updated']++;
                    $details[] = self::formatDetail('device_profile_updated', (string)$uid, $userId, (string)($update['name'] ?? ''), 'K40 user profile refreshed.');
                    $refreshed = true;
                } catch (\Throwable $e) {
                    $summary['device_profile_failures']++;
                    $details[] = self::formatDetail('device_profile_failed', (string)$uid, $userId, (string)($update['name'] ?? ''), $e->getMessage());
                }
            }

            if ($refreshed && method_exists($client, 'refreshData')) {
                try {
                    $client->refreshData();
                } catch (\Throwable $e) {
                }
            }
        } catch (\Throwable $e) {
            $summary['device_profile_failures'] += count($updates);
            $details[] = self::formatDetail('device_profile_failed', '', '', '', $e->getMessage());
        } finally {
            if ($client !== null) {
                ZKService::enableClient($client);
                ZKService::disconnectClient($client);
            }
        }
    }

    private static function deviceUserName(string $deviceName, array $employee): string
    {
        $deviceName = trim($deviceName);
        if ($deviceName !== '' && !self::isWarningDisplayName($deviceName)) {
            return $deviceName;
        }

        $fullName = self::employeeFullName($employee);
        if ($fullName !== '') {
            return $fullName;
        }

        return trim((string)($employee['employee_no'] ?? ''));
    }

    private static function isWarningDisplayName(string $name): bool
    {
        $name = strtoupper(trim($name));
        if ($name === '') {
            return false;
        }

        $warningNames = [
            'NO DUTY',
            'NO BUILDING',
            strtoupper(trim((string)($_ENV['ZK_NO_DUTY_DISPLAY_NAME'] ?? ''))),
            strtoupper(trim((string)($_ENV['ZK_WRONG_BUILDING_DISPLAY_NAME'] ?? ''))),
        ];

        return in_array($name, array_filter(array_unique($warningNames)), true);
    }

    private static function desiredDeviceUserId(string $uid, string $userId, array $employee): string
    {
        $userId = trim($userId);
        if ($userId !== '' && $userId !== '-') {
            return $userId;
        }

        if (preg_match('/^\d+$/', $uid) === 1) {
            return $uid;
        }

        $employeeUid = trim((string)($employee['biometrics_uid'] ?? ''));
        if ($employeeUid !== '') {
            return $employeeUid;
        }

        return trim((string)($employee['employee_no'] ?? ''));
    }

    private static function resolveEmployeeBiometricsUid(string $uid, string $userId, array $employee): string
    {
        $userId = trim($userId);
        if ($userId !== '' && $userId !== '-' && preg_match('/^\d+$/', $userId) === 1) {
            return $userId;
        }

        $currentUid = trim((string)($employee['biometrics_uid'] ?? ''));
        if ($currentUid !== '') {
            return $currentUid;
        }

        if (preg_match('/^\d+$/', $uid) === 1) {
            return $uid;
        }

        return $userId;
    }

    private static function matchEmployee(string $uid, string $userId, string $name, array $indexes): array
    {
        // user_id is the stable biometric ID assigned by the application.
        // uid is only the internal slot on this particular terminal and may
        // collide with another employee's biometric ID on another device.
        $userIdUidMatches = self::uniqueEmployees($indexes['by_uid'][self::normalizeKey($userId)] ?? []);
        if (count($userIdUidMatches) === 1) {
            return [
                'employee' => $userIdUidMatches[0],
                'bucket' => 'matched',
                'reason' => 'Matched by existing biometrics UID stored in the device user ID.',
            ];
        }

        if (count($userIdUidMatches) > 1) {
            return [
                'employee' => null,
                'bucket' => 'conflicts',
                'reason' => 'Multiple employees already use this device user ID as a biometrics UID.',
            ];
        }

        $uidMatches = $userId === '' || $userId === '-'
            ? self::uniqueEmployees($indexes['by_uid'][self::normalizeKey($uid)] ?? [])
            : [];
        if (count($uidMatches) === 1) {
            return [
                'employee' => $uidMatches[0],
                'bucket' => 'matched',
                'reason' => 'Matched by existing biometrics UID from the terminal internal UID fallback.',
            ];
        }

        if (count($uidMatches) > 1) {
            return [
                'employee' => null,
                'bucket' => 'conflicts',
                'reason' => 'Multiple employees already use this biometrics UID.',
            ];
        }

        $scoreBoard = [];
        self::addScores($scoreBoard, $indexes['by_employee_no'][self::normalizeKey($userId)] ?? [], 50, 'employee_no:user_id');
        self::addScores($scoreBoard, $indexes['by_employee_no'][self::normalizeKey($name)] ?? [], 40, 'employee_no:name');
        self::addScores($scoreBoard, $indexes['by_full_name'][self::normalizeKey($name)] ?? [], 20, 'full_name');
        self::addScores($scoreBoard, $indexes['by_last_first'][self::normalizeKey($name)] ?? [], 20, 'last_first');

        if ($scoreBoard === []) {
            return [
                'employee' => null,
                'bucket' => 'unmatched',
                'reason' => 'No employee matched the device user ID or exact employee name.',
            ];
        }

        $bestEmployee = null;
        $bestScore = -1;
        $bestSources = [];
        $hasTie = false;

        foreach ($scoreBoard as $employeeId => $entry) {
            $score = (int)($entry['score'] ?? 0);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestEmployee = $indexes['employees'][$employeeId] ?? null;
                $bestSources = $entry['sources'] ?? [];
                $hasTie = false;
                continue;
            }

            if ($score === $bestScore) {
                $hasTie = true;
            }
        }

        if ($bestEmployee === null || $hasTie) {
            return [
                'employee' => null,
                'bucket' => 'conflicts',
                'reason' => 'Multiple employees matched this device enrollment. Please set the UID manually.',
            ];
        }

        $reason = 'Matched by ' . implode(', ', $bestSources) . '.';

        return [
            'employee' => $bestEmployee,
            'bucket' => 'matched',
            'reason' => $reason,
        ];
    }

    private static function addScores(array &$scoreBoard, array $employees, int $weight, string $source): void
    {
        foreach (self::uniqueEmployees($employees) as $employee) {
            $employeeId = (int)($employee['id'] ?? 0);
            if ($employeeId <= 0) {
                continue;
            }

            if (!isset($scoreBoard[$employeeId])) {
                $scoreBoard[$employeeId] = [
                    'score' => 0,
                    'sources' => [],
                ];
            }

            $scoreBoard[$employeeId]['score'] += $weight;
            if (!in_array($source, $scoreBoard[$employeeId]['sources'], true)) {
                $scoreBoard[$employeeId]['sources'][] = $source;
            }
        }
    }

    private static function refreshIndexesForEmployee(array &$indexes, array $before, array $after): void
    {
        $employeeId = (int)($after['id'] ?? 0);
        if ($employeeId <= 0) {
            return;
        }

        $indexes['employees'][$employeeId] = $after;

        $oldUidKey = self::normalizeKey($before['biometrics_uid'] ?? '');
        if ($oldUidKey !== '') {
            unset($indexes['by_uid'][$oldUidKey][$employeeId]);
            if (empty($indexes['by_uid'][$oldUidKey])) {
                unset($indexes['by_uid'][$oldUidKey]);
            }
        }

        self::appendIndex($indexes['by_uid'], $after['biometrics_uid'] ?? '', $after);
    }

    private static function normalizeDeviceName(string $name, string $uid, string $userId): string
    {
        $name = trim($name);
        if ($name === '' || $name === '-') {
            return '';
        }

        $normalizedName = self::normalizeKey($name);
        if ($normalizedName === '') {
            return '';
        }

        $normalizedUid = self::normalizeKey($uid);
        if ($normalizedUid !== '' && $normalizedName === $normalizedUid) {
            return '';
        }

        $normalizedUserId = self::normalizeKey($userId);
        if ($normalizedUserId !== '' && $normalizedName === $normalizedUserId && preg_match('/^\d+$/', $userId) === 1) {
            return '';
        }

        return $name;
    }

    private static function appendIndex(array &$index, string $rawKey, array $employee): void
    {
        $key = self::normalizeKey($rawKey);
        $employeeId = (int)($employee['id'] ?? 0);

        if ($key === '' || $employeeId <= 0) {
            return;
        }

        if (!isset($index[$key])) {
            $index[$key] = [];
        }

        $index[$key][$employeeId] = $employee;
    }

    private static function uniqueEmployees(array $employees): array
    {
        return array_values($employees);
    }

    private static function employeeFullName(array $employee): string
    {
        return trim((string)($employee['first_name'] ?? '') . ' ' . (string)($employee['last_name'] ?? ''));
    }

    private static function employeeLastFirstName(array $employee): string
    {
        $last = trim((string)($employee['last_name'] ?? ''));
        $first = trim((string)($employee['first_name'] ?? ''));

        if ($last === '' && $first === '') {
            return '';
        }

        return $last !== '' && $first !== ''
            ? $last . ', ' . $first
            : trim($last . ' ' . $first);
    }

    private static function normalizeKey($value): string
    {
        $value = trim((string)$value);
        if ($value === '') {
            return '';
        }

        $value = preg_replace('/\s*,\s*/', ', ', $value);
        $value = preg_replace('/\s+/', ' ', $value ?? '');
        $value = trim((string)$value);

        if ($value === '') {
            return '';
        }

        return function_exists('mb_strtolower')
            ? mb_strtolower($value, 'UTF-8')
            : strtolower($value);
    }

    private static function formatDetail(string $bucket, string $uid, string $userId, string $name, string $reason): string
    {
        $parts = [
            'result=' . $bucket,
            'uid=' . ($uid !== '' ? $uid : '-'),
            'user_id=' . ($userId !== '' ? $userId : '-'),
            'name=' . ($name !== '' ? $name : '-'),
            'note=' . $reason,
        ];

        return implode(' | ', $parts);
    }

    private static function buildMessage(array $device, array $summary): string
    {
        $deviceName = trim((string)($device['device_name'] ?? 'Biometrics device'));

        return $deviceName . ' enrollment import completed. '
            . 'Device users: ' . (int)($summary['total_users'] ?? 0) . '. '
            . 'Matched: ' . (int)($summary['matched'] ?? 0) . '. '
            . 'New UID assignments: ' . (int)($summary['assigned'] ?? 0) . '. '
            . 'Updated existing UIDs: ' . (int)($summary['updated'] ?? 0) . '. '
            . 'Already synced: ' . (int)($summary['already_synced'] ?? 0) . '. '
            . 'Unmatched: ' . (int)($summary['unmatched'] ?? 0) . '. '
            . 'Conflicts: ' . (int)($summary['conflicts'] ?? 0) . '. '
            . 'Invalid device records: ' . (int)($summary['invalid'] ?? 0) . '. '
            . 'Device profiles refreshed: ' . (int)($summary['device_profiles_updated'] ?? 0) . '.';
    }
}
