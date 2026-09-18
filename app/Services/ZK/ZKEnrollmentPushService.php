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
        $ip = trim((string)($sourceDevice['ip_address'] ?? ''));
        $port = (int)($sourceDevice['port'] ?? 4370);

        if ($sourceDeviceId <= 0 || $ip === '') {
            throw new \InvalidArgumentException('Enrollment device is missing required connection details.');
        }

        $summary = [
            'source_users' => 0,
            'eligible_users' => 0,
            'target_devices' => 0,
            'replicated_writes' => 0,
            'failed_writes' => 0,
            'device_failures' => 0,
            'skipped_unassigned' => 0,
            'skipped_conflicts' => 0,
            'skipped_no_templates' => 0,
            'skipped_no_targets' => 0,
            'invalid_users' => 0,
        ];
        $details = [];
        $deviceTime = null;
        $workDate = date('Y-m-d');
        $employeesToRefresh = [];
        $sourceBuildingId = (int)($sourceDevice['building_id'] ?? 0);
        if ($sourceBuildingId <= 0) {
            throw new \InvalidArgumentException('Enrollment device is not assigned to a building.');
        }

        $employeeUidIndex = self::buildEmployeeUidIndex($sourceDeviceId, $sourceBuildingId);
        $targetDevices = self::buildTargetDevices($sourceDevice);
        $targetWrites = [];
        $targetDeviceCatalog = [];

        $sourceClient = ZKService::connectClient($ip, $port);

        try {
            $deviceTime = ZKService::getDeviceTimeForClient($sourceClient);
            $workDate = self::resolvePushWorkDate($deviceTime);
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

                // The device's user_id is the business biometric ID stored in
                // employees.biometrics_uid. The internal uid is only a slot on
                // this particular terminal and can legitimately differ across
                // devices. Prefer user_id so an internal slot collision cannot
                // associate a fingerprint with another employee.
                $sourceUserId = trim((string)($sourceUser['user_id'] ?? ''));
                $matchedEmployees = $sourceUserId !== ''
                    ? ($employeeUidIndex[$sourceUserId] ?? [])
                    : ($employeeUidIndex[$uid] ?? []);
                if ($matchedEmployees === []) {
                    $summary['skipped_unassigned']++;
                    $details[] = self::formatDetail('skipped_unassigned', null, $uid, null, 'UID is not assigned to an active employee.');
                    continue;
                }

                if (count($matchedEmployees) > 1) {
                    $summary['skipped_conflicts']++;
                    $details[] = self::formatDetail('skipped_conflicts', null, $uid, null, 'UID is assigned to multiple active employees.');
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

                if ($targetDevices === []) {
                    $summary['skipped_no_targets']++;
                    $details[] = self::formatDetail(
                        'skipped_no_targets',
                        null,
                        $uid,
                        self::employeeLabel($employee),
                        'No other active target devices were found.'
                    );
                    continue;
                }

                $summary['eligible_users']++;
                $employeesToRefresh[$employeeId] = true;
                $payload = [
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

                foreach ($targetDevices as $targetDevice) {
                    $targetDeviceId = (int)($targetDevice['id'] ?? 0);
                    if ($targetDeviceId <= 0) {
                        continue;
                    }

                    if (!isset($targetWrites[$targetDeviceId])) {
                        $targetWrites[$targetDeviceId] = [];
                    }

                    $targetWrites[$targetDeviceId][] = $payload;
                    $targetDeviceCatalog[$targetDeviceId] = $targetDevice;
                }
            }
        } finally {
            ZKService::enableClient($sourceClient);
            ZKService::disconnectClient($sourceClient);
        }

        foreach (array_keys($employeesToRefresh) as $employeeId) {
            EmployeeBiometric::syncEmployeeHomeDeviceMappings((int)$employeeId);
        }

        $summary['work_date'] = $workDate;
        $summary['target_devices'] = count($targetWrites);

        if ($targetWrites === []) {
            $summary['device_time'] = $deviceTime;
            $summary['details'] = $details;
            $summary['message'] = self::buildNoTargetMessage($sourceDevice, $summary);
            return $summary;
        }

        foreach ($targetWrites as $targetDeviceId => $payloads) {
            $targetDevice = $targetDeviceCatalog[$targetDeviceId] ?? null;
            if (!is_array($targetDevice)) {
                continue;
            }

            $targetClient = null;
            $replicatedForTarget = 0;
            $failedForTarget = 0;
            $targetLabel = self::targetLabel($targetDevice);

            try {
                $targetIp = trim((string)($targetDevice['ip_address'] ?? ''));
                $targetPort = (int)($targetDevice['port'] ?? 4370);

                $targetClient = ZKService::connectClient($targetIp, $targetPort);
                ZKService::disableClient($targetClient);

                $targetProfiles = ZKService::fetchUsersFromClient($targetClient);
                $targetUidState = self::buildTargetUidState($targetProfiles);

                foreach ($payloads as $payload) {
                    try {
                        $targetPayload = $payload;
                        $targetUserId = trim((string)($targetPayload['user']['user_id'] ?? ''));
                        $sourceUid = (int)($targetPayload['user']['uid'] ?? 0);
                        $targetUid = self::resolveTargetInternalUid(
                            $targetUserId,
                            $sourceUid,
                            $targetUidState
                        );
                        $targetPayload['user']['uid'] = $targetUid;
                        foreach ($targetPayload['templates'] as &$template) {
                            $template['uid'] = $targetUid;
                        }
                        unset($template);

                        ZKService::writeUserEnrollmentToClient(
                            $targetClient,
                            $targetPayload['user'],
                            $targetPayload['templates']
                        );

                        self::rememberTargetUid($targetUidState, $targetUid, $targetUserId);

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

    /**
     * Build a target-terminal UID catalogue. Internal UIDs are device-local;
     * user IDs are the stable biometric IDs used by the application.
     */
    private static function buildTargetUidState(array $profiles): array
    {
        $state = [
            'used' => [],
            'by_user_id' => [],
        ];

        foreach ($profiles as $profile) {
            $uid = (int)($profile['uid'] ?? 0);
            $userId = trim((string)($profile['user_id'] ?? ''));
            if ($uid <= 0) {
                continue;
            }

            $state['used'][$uid] = $userId;
            if ($userId !== '') {
                $state['by_user_id'][strtolower($userId)] = $uid;
            }
        }

        return $state;
    }

    private static function resolveTargetInternalUid(
        string $userId,
        int $sourceUid,
        array $state
    ): int {
        $userIdKey = strtolower(trim($userId));
        if ($userIdKey !== '' && isset($state['by_user_id'][$userIdKey])) {
            return (int)$state['by_user_id'][$userIdKey];
        }

        if ($sourceUid > 0 && $sourceUid <= 65535 && !isset($state['used'][$sourceUid])) {
            return $sourceUid;
        }

        // Keep the high UID range available for terminal administrators and
        // firmware-reserved profiles. Normal enrollment slots use 1..64999.
        for ($uid = 1; $uid < 65000; $uid++) {
            if (!isset($state['used'][$uid])) {
                return $uid;
            }
        }

        throw new \RuntimeException('No free internal UID is available on the target biometrics device.');
    }

    private static function rememberTargetUid(array &$state, int $uid, string $userId): void
    {
        $state['used'][$uid] = $userId;
        $userIdKey = strtolower(trim($userId));
        if ($userIdKey !== '') {
            $state['by_user_id'][$userIdKey] = $uid;
        }
    }

    private static function buildEmployeeUidIndex(int $deviceId, int $buildingId): array
    {
        $index = [];

        foreach (EmployeeBiometric::activeRosterForDevice($deviceId, $buildingId) as $employee) {
            $uid = trim((string)($employee['device_biometrics_uid'] ?? ''));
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

    private static function buildTargetDevices(array $sourceDevice): array
    {
        $sourceDeviceId = (int)($sourceDevice['id'] ?? 0);
        $devices = [];

        if ($sourceDeviceId <= 0) {
            return [];
        }

        foreach (BiometricsDevice::all() as $device) {
            $deviceId = (int)($device['id'] ?? 0);
            if ($deviceId <= 0 || $deviceId === $sourceDeviceId) {
                continue;
            }

            if ((int)($device['is_active'] ?? 0) !== 1) {
                continue;
            }

            if ((int)($device['building_id'] ?? 0) !== (int)($sourceDevice['building_id'] ?? 0)) {
                continue;
            }

            $devices[$deviceId] = $device;
        }

        return array_values($devices);
    }

    private static function resolvePushWorkDate(?string $deviceTime): string
    {
        $deviceTime = trim((string)$deviceTime);
        if ($deviceTime !== '') {
            $timestamp = strtotime($deviceTime);
            if ($timestamp !== false) {
                return date('Y-m-d', $timestamp);
            }
        }

        return date('Y-m-d');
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
            . 'No other active target devices were found. '
            . 'Eligible employees ready to push: ' . (int)($summary['eligible_users'] ?? 0) . '.';
    }

    private static function buildMessage(array $sourceDevice, array $summary): string
    {
        $deviceName = trim((string)($sourceDevice['device_name'] ?? 'Enrollment device'));

        return $deviceName . ' enrollment push completed. '
            . 'Scope: other active devices in the same building. '
            . 'Push date: ' . (string)($summary['work_date'] ?? date('Y-m-d')) . '. '
            . 'Target devices: ' . (int)($summary['target_devices'] ?? 0) . '. '
            . 'Eligible employees: ' . (int)($summary['eligible_users'] ?? 0) . '. '
            . 'Replicated writes: ' . (int)($summary['replicated_writes'] ?? 0) . '. '
            . 'Failed writes: ' . (int)($summary['failed_writes'] ?? 0) . '. '
            . 'Device failures: ' . (int)($summary['device_failures'] ?? 0) . '. '
            . 'Skipped unassigned: ' . (int)($summary['skipped_unassigned'] ?? 0) . '. '
            . 'Skipped conflicts: ' . (int)($summary['skipped_conflicts'] ?? 0) . '. '
            . 'Skipped no templates: ' . (int)($summary['skipped_no_templates'] ?? 0) . '. '
            . 'Skipped no targets: ' . (int)($summary['skipped_no_targets'] ?? 0) . '. '
            . 'Invalid users: ' . (int)($summary['invalid_users'] ?? 0) . '.';
    }
}
