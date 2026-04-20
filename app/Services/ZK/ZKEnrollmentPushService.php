<?php
namespace App\Services\ZK;

use App\Models\BiometricsDevice;
use App\Models\Employee;
use App\Models\EmployeeBiometric;

final class ZKEnrollmentPushService
{
    public static function pushBuildingEnrollments(array $sourceDevice): array
    {
        $sourceDeviceId = (int)($sourceDevice['id'] ?? 0);
        $buildingId = (int)($sourceDevice['building_id'] ?? 0);
        $ip = trim((string)($sourceDevice['ip_address'] ?? ''));
        $port = (int)($sourceDevice['port'] ?? 4370);

        if ($sourceDeviceId <= 0 || $buildingId <= 0 || $ip === '') {
            throw new \InvalidArgumentException('Enrollment device is missing required connection details.');
        }

        $targetDevices = array_values(array_filter(
            BiometricsDevice::activeByBuilding($buildingId),
            static fn(array $device): bool => (int)($device['id'] ?? 0) !== $sourceDeviceId
        ));

        $summary = [
            'source_users' => 0,
            'eligible_users' => 0,
            'target_devices' => count($targetDevices),
            'replicated_writes' => 0,
            'failed_writes' => 0,
            'device_failures' => 0,
            'skipped_unassigned' => 0,
            'skipped_conflicts' => 0,
            'skipped_no_templates' => 0,
            'invalid_users' => 0,
        ];
        $details = [];
        $deviceTime = null;
        $replicableUsers = [];
        $employeesToRefresh = [];
        $employeeUidIndex = self::buildEmployeeUidIndex($buildingId);

        $sourceClient = ZKService::connectClient($ip, $port);

        try {
            $deviceTime = ZKService::getDeviceTimeForClient($sourceClient);
            ZKService::disableClient($sourceClient);

            $sourceUsers = ZKService::fetchUsersFromClient($sourceClient);
            $summary['source_users'] = count($sourceUsers);

            foreach ($sourceUsers as $sourceUser) {
                $uid = trim((string)($sourceUser['uid'] ?? ''));
                if ($uid === '' || preg_match('/^\d+$/', $uid) !== 1) {
                    $summary['invalid_users']++;
                    $details[] = self::formatDetail('invalid_user', null, $uid, null, 'Device UID is missing or not numeric.');
                    continue;
                }

                $matchedEmployees = $employeeUidIndex[$uid] ?? [];
                if ($matchedEmployees === []) {
                    $summary['skipped_unassigned']++;
                    $details[] = self::formatDetail('skipped_unassigned', null, $uid, null, 'UID is not assigned to an active employee in this building.');
                    continue;
                }

                if (count($matchedEmployees) > 1) {
                    $summary['skipped_conflicts']++;
                    $details[] = self::formatDetail('skipped_conflicts', null, $uid, null, 'UID is assigned to multiple active employees in this building.');
                    continue;
                }

                $employee = $matchedEmployees[0];
                $employeeId = (int)($employee['id'] ?? 0);
                $uidInt = (int)$uid;
                $templates = ZKService::fetchUserTemplatesFromClient($sourceClient, $uidInt);

                if ($templates === []) {
                    $summary['skipped_no_templates']++;
                    $details[] = self::formatDetail(
                        'skipped_no_templates',
                        null,
                        $uid,
                        self::employeeLabel($employee),
                        'No readable fingerprint templates were found on the enrollment device.'
                    );
                    continue;
                }

                $summary['eligible_users']++;
                $employeesToRefresh[$employeeId] = true;
                $replicableUsers[] = [
                    'employee' => $employee,
                    'user' => [
                        'uid' => $uidInt,
                        'user_id' => self::resolveUserId($sourceUser, $employee),
                        'name' => self::resolveUserName($sourceUser, $employee),
                        'password' => trim((string)($sourceUser['password'] ?? '')),
                        'privilege' => (int)($sourceUser['privilege'] ?? 0),
                    ],
                    'templates' => $templates,
                ];
            }
        } finally {
            ZKService::enableClient($sourceClient);
            ZKService::disconnectClient($sourceClient);
        }

        foreach (array_keys($employeesToRefresh) as $employeeId) {
            EmployeeBiometric::syncEmployeeHomeDeviceMappings((int)$employeeId);
        }

        if ($targetDevices === []) {
            $summary['device_time'] = $deviceTime;
            $summary['details'] = $details;
            $summary['message'] = self::buildNoTargetMessage($sourceDevice, $summary);
            return $summary;
        }

        if ($replicableUsers === []) {
            $summary['device_time'] = $deviceTime;
            $summary['details'] = $details;
            $summary['message'] = self::buildMessage($sourceDevice, $summary);
            return $summary;
        }

        foreach ($targetDevices as $targetDevice) {
            $targetClient = null;
            $replicatedForTarget = 0;
            $failedForTarget = 0;
            $targetLabel = self::targetLabel($targetDevice);

            try {
                $targetIp = trim((string)($targetDevice['ip_address'] ?? ''));
                $targetPort = (int)($targetDevice['port'] ?? 4370);

                $targetClient = ZKService::connectClient($targetIp, $targetPort);
                ZKService::disableClient($targetClient);

                foreach ($replicableUsers as $payload) {
                    try {
                        ZKService::writeUserEnrollmentToClient(
                            $targetClient,
                            $payload['user'],
                            $payload['templates']
                        );

                        $replicatedForTarget++;
                        $summary['replicated_writes']++;
                    } catch (\Throwable $e) {
                        $failedForTarget++;
                        $summary['failed_writes']++;
                        $details[] = self::formatDetail(
                            'write_failed',
                            $targetLabel,
                            (string)($payload['user']['uid'] ?? ''),
                            self::employeeLabel($payload['employee']),
                            $e->getMessage()
                        );
                    }
                }
            } catch (\Throwable $e) {
                $summary['device_failures']++;
                $details[] = self::formatDetail('device_failed', $targetLabel, null, null, $e->getMessage());
            } finally {
                if ($targetClient !== null) {
                    ZKService::enableClient($targetClient);
                    ZKService::disconnectClient($targetClient);
                }
            }

            $details[] = self::formatDetail(
                'target_summary',
                $targetLabel,
                null,
                null,
                'Replicated=' . $replicatedForTarget . ', Failed=' . $failedForTarget
            );
        }

        $summary['device_time'] = $deviceTime;
        $summary['details'] = $details;
        $summary['message'] = self::buildMessage($sourceDevice, $summary);

        return $summary;
    }

    private static function buildEmployeeUidIndex(int $buildingId): array
    {
        $index = [];

        foreach (Employee::activeByBuilding($buildingId) as $employee) {
            $uid = trim((string)($employee['biometrics_uid'] ?? ''));
            if ($uid === '') {
                continue;
            }

            if (!isset($index[$uid])) {
                $index[$uid] = [];
            }

            $index[$uid][] = $employee;
        }

        return $index;
    }

    private static function resolveUserId(array $sourceUser, array $employee): string
    {
        $uid = trim((string)($employee['biometrics_uid'] ?? ''));
        if ($uid !== '' && preg_match('/^\d+$/', $uid) === 1) {
            return $uid;
        }

        $uid = trim((string)($sourceUser['uid'] ?? ''));
        if ($uid !== '' && preg_match('/^\d+$/', $uid) === 1) {
            return $uid;
        }

        $userId = trim((string)($sourceUser['user_id'] ?? ''));
        if ($userId !== '') {
            return $userId;
        }

        return '';
    }

    private static function resolveUserName(array $sourceUser, array $employee): string
    {
        $name = trim((string)($sourceUser['name'] ?? ''));
        if ($name !== '') {
            return $name;
        }

        return self::employeeLabel($employee);
    }

    private static function employeeLabel(array $employee): string
    {
        $employeeNo = trim((string)($employee['employee_no'] ?? ''));
        $fullName = trim((string)($employee['first_name'] ?? '') . ' ' . (string)($employee['last_name'] ?? ''));

        if ($employeeNo !== '' && $fullName !== '') {
            return $employeeNo . ' - ' . $fullName;
        }

        return $fullName !== '' ? $fullName : ($employeeNo !== '' ? $employeeNo : 'Unknown employee');
    }

    private static function targetLabel(array $device): string
    {
        $deviceName = trim((string)($device['device_name'] ?? 'Target device'));
        $ip = trim((string)($device['ip_address'] ?? ''));

        return $ip !== '' ? $deviceName . ' (' . $ip . ')' : $deviceName;
    }

    private static function formatDetail(string $result, ?string $target, ?string $uid, ?string $employee, string $note): string
    {
        $parts = ['result=' . $result];

        if ($target !== null && $target !== '') {
            $parts[] = 'target=' . $target;
        }

        if ($uid !== null && $uid !== '') {
            $parts[] = 'uid=' . $uid;
        }

        if ($employee !== null && $employee !== '') {
            $parts[] = 'employee=' . $employee;
        }

        $parts[] = 'note=' . $note;

        return implode(' | ', $parts);
    }

    private static function buildNoTargetMessage(array $sourceDevice, array $summary): string
    {
        $deviceName = trim((string)($sourceDevice['device_name'] ?? 'Enrollment device'));

        return $deviceName . ' enrollment push skipped. '
            . 'No other active target devices were found in this building. '
            . 'Eligible employees ready to push: ' . (int)($summary['eligible_users'] ?? 0) . '.';
    }

    private static function buildMessage(array $sourceDevice, array $summary): string
    {
        $deviceName = trim((string)($sourceDevice['device_name'] ?? 'Enrollment device'));

        return $deviceName . ' enrollment push completed. '
            . 'Target devices: ' . (int)($summary['target_devices'] ?? 0) . '. '
            . 'Eligible employees: ' . (int)($summary['eligible_users'] ?? 0) . '. '
            . 'Replicated writes: ' . (int)($summary['replicated_writes'] ?? 0) . '. '
            . 'Failed writes: ' . (int)($summary['failed_writes'] ?? 0) . '. '
            . 'Device failures: ' . (int)($summary['device_failures'] ?? 0) . '. '
            . 'Skipped unassigned: ' . (int)($summary['skipped_unassigned'] ?? 0) . '. '
            . 'Skipped conflicts: ' . (int)($summary['skipped_conflicts'] ?? 0) . '. '
            . 'Skipped no templates: ' . (int)($summary['skipped_no_templates'] ?? 0) . '. '
            . 'Invalid users: ' . (int)($summary['invalid_users'] ?? 0) . '.';
    }
}
