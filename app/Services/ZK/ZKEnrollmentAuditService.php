<?php
namespace App\Services\ZK;

use App\Models\EmployeeBiometric;

final class ZKEnrollmentAuditService
{
    private const CACHE_FRESH_SECONDS = 900;

    public static function auditDevice(array $device): array
    {
        $deviceId = (int)($device['id'] ?? 0);
        $buildingId = (int)($device['building_id'] ?? 0);
        $ipAddress = trim((string)($device['ip_address'] ?? ''));
        $port = (int)($device['port'] ?? 4370);

        if ($deviceId <= 0 || $buildingId <= 0 || $ipAddress === '') {
            throw new \InvalidArgumentException('The biometric device configuration is incomplete.');
        }

        $client = ZKService::connectClient($ipAddress, $port, 15);
        try {
            // Deliberately read only the user directory. Do not disable the
            // terminal or read/write fingerprint templates during an audit.
            $deviceUsers = ZKService::fetchUsersFromClient($client);
            if ($deviceUsers === [] && method_exists($client, 'getLastErrorMessage')) {
                $clientError = trim((string)$client->getLastErrorMessage());
                if ($clientError !== '') {
                    throw new \RuntimeException('The device did not return its user list. Device response: ' . $clientError);
                }
            }
        } finally {
            ZKService::disconnectClient($client);
        }

        $expectedEmployees = array_values(array_filter(
            EmployeeBiometric::activeRosterForDevice($deviceId, $buildingId),
            static fn(array $employee): bool => trim((string)($employee['device_biometrics_uid'] ?? $employee['biometrics_uid'] ?? '')) !== ''
        ));

        $audit = self::analyzeUsers($device, $deviceUsers, $expectedEmployees);
        self::storeCachedAudit($deviceId, $audit);

        return $audit;
    }

    public static function analyzeUsers(array $device, array $deviceUsers, array $expectedEmployees): array
    {
        $expectedById = [];
        foreach ($expectedEmployees as $employee) {
            $biometricId = trim((string)($employee['device_biometrics_uid'] ?? $employee['biometrics_uid'] ?? ''));
            if ($biometricId === '') {
                continue;
            }

            $expectedById[$biometricId] = [
                'employee_id' => (int)($employee['id'] ?? 0),
                'employee_no' => trim((string)($employee['employee_no'] ?? '')),
                'biometric_id' => $biometricId,
                'name' => self::employeeDisplayName($employee),
                'agency_name' => trim((string)($employee['agency_name'] ?? '')),
                'name_variants' => self::employeeNameVariants($employee),
            ];
        }

        $listedUsers = [];
        $seenExpectedIds = [];
        $unexpected = 0;
        $nameMismatches = 0;
        $adminCount = 0;

        foreach ($deviceUsers as $user) {
            if (!is_array($user)) {
                continue;
            }

            $userId = trim((string)($user['user_id'] ?? ''));
            $internalUid = trim((string)($user['uid'] ?? ''));
            $deviceName = trim((string)($user['name'] ?? ''));
            $privilege = (int)($user['privilege'] ?? 0);
            $lookupId = $userId !== '' ? $userId : $internalUid;
            $isAdmin = $privilege === 14 || strcasecmp($userId, 'ADM-001') === 0;
            $matched = !$isAdmin && isset($expectedById[$lookupId]) ? $expectedById[$lookupId] : null;
            $status = 'unexpected';

            if ($isAdmin) {
                $status = 'admin';
                $adminCount++;
            } elseif ($matched !== null && isset($seenExpectedIds[$lookupId])) {
                $status = 'duplicate_id';
                $unexpected++;
            } elseif ($matched !== null) {
                $seenExpectedIds[$lookupId] = true;
                if (self::matchesEmployeeName($deviceName, $matched['name_variants'])) {
                    $status = 'matched';
                } else {
                    $status = 'name_mismatch';
                    $nameMismatches++;
                }
            } else {
                $unexpected++;
            }

            $listedUsers[] = [
                'biometric_id' => $lookupId,
                'internal_uid' => $internalUid,
                'name' => $deviceName,
                'privilege' => $privilege,
                'status' => $status,
                'expected_employee' => $matched === null ? null : [
                    'employee_id' => $matched['employee_id'],
                    'employee_no' => $matched['employee_no'],
                    'name' => $matched['name'],
                    'agency_name' => $matched['agency_name'],
                ],
            ];
        }

        $expectedList = [];
        $missing = 0;
        foreach ($expectedById as $biometricId => $employee) {
            $isPresent = isset($seenExpectedIds[$biometricId]);
            if (!$isPresent) {
                $missing++;
            }
            unset($employee['name_variants']);
            $employee['status'] = $isPresent ? 'present' : 'missing';
            $expectedList[] = $employee;
        }

        usort($listedUsers, static function (array $left, array $right): int {
            return strnatcasecmp((string)$left['biometric_id'], (string)$right['biometric_id']);
        });
        usort($expectedList, static function (array $left, array $right): int {
            return strnatcasecmp((string)$left['biometric_id'], (string)$right['biometric_id']);
        });

        $issues = $missing + $unexpected + $nameMismatches;
        $auditedAt = time();

        return [
            'device_id' => (int)($device['id'] ?? 0),
            'device_name' => trim((string)($device['device_name'] ?? 'Biometric device')),
            'building_name' => trim((string)($device['building_name'] ?? '')),
            'audited_at' => $auditedAt,
            'audited_at_text' => date('M d, Y h:i:s A', $auditedAt),
            'summary' => [
                'expected' => count($expectedById),
                'enrolled' => max(0, count($listedUsers) - $adminCount),
                'matched' => max(0, count($seenExpectedIds) - $nameMismatches),
                'missing' => $missing,
                'unexpected' => $unexpected,
                'name_mismatches' => $nameMismatches,
                'admins' => $adminCount,
                'issues' => $issues,
            ],
            'has_issues' => $issues > 0,
            'device_users' => $listedUsers,
            'expected_employees' => $expectedList,
            'identity_note' => 'This audit compares biometric IDs and stored names only. It cannot prove which person owns a fingerprint template.',
        ];
    }

    public static function cachedAudit(int $deviceId): ?array
    {
        if ($deviceId <= 0) {
            return null;
        }

        $path = self::cachePath($deviceId);
        if (!is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        $audit = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($audit) || (int)($audit['device_id'] ?? 0) !== $deviceId || !isset($audit['summary'])) {
            return null;
        }

        $auditedAt = (int)($audit['audited_at'] ?? 0);
        $audit['is_fresh'] = $auditedAt > 0 && (time() - $auditedAt) <= self::CACHE_FRESH_SECONDS;
        return $audit;
    }

    private static function storeCachedAudit(int $deviceId, array $audit): void
    {
        $directory = dirname(self::cachePath($deviceId));
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create the biometric audit cache directory.');
        }

        $path = self::cachePath($deviceId);
        $temporaryPath = $path . '.tmp.' . bin2hex(random_bytes(4));
        $json = json_encode($audit, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if (!is_string($json) || @file_put_contents($temporaryPath, $json, LOCK_EX) === false) {
            @unlink($temporaryPath);
            throw new \RuntimeException('Unable to save the biometric audit result.');
        }

        @chmod($temporaryPath, 0664);
        if (!@rename($temporaryPath, $path)) {
            @unlink($temporaryPath);
            throw new \RuntimeException('Unable to publish the biometric audit result.');
        }
    }

    private static function cachePath(int $deviceId): string
    {
        return dirname(__DIR__, 2) . '/storage/realtime_sync/enrollment_audit_device_' . $deviceId . '.json';
    }

    private static function employeeDisplayName(array $employee): string
    {
        $lastName = trim((string)($employee['last_name'] ?? ''));
        $firstName = trim((string)($employee['first_name'] ?? ''));
        $middleName = trim((string)($employee['middle_name'] ?? ''));
        $givenNames = trim($firstName . ' ' . $middleName);

        return trim($lastName . ($lastName !== '' && $givenNames !== '' ? ', ' : '') . $givenNames);
    }

    private static function employeeNameVariants(array $employee): array
    {
        $first = trim((string)($employee['first_name'] ?? ''));
        $middle = trim((string)($employee['middle_name'] ?? ''));
        $last = trim((string)($employee['last_name'] ?? ''));
        $variants = [
            trim($last . ' ' . $first . ' ' . $middle),
            trim($first . ' ' . $middle . ' ' . $last),
            trim($last . ' ' . $first),
            trim($first . ' ' . $last),
        ];

        return array_values(array_unique(array_filter(array_map([self::class, 'normalizeName'], $variants))));
    }

    private static function matchesEmployeeName(string $deviceName, array $expectedVariants): bool
    {
        $normalized = self::normalizeName($deviceName);
        return $normalized !== '' && in_array($normalized, $expectedVariants, true);
    }

    private static function normalizeName(string $name): string
    {
        $name = function_exists('mb_strtoupper') ? mb_strtoupper($name, 'UTF-8') : strtoupper($name);
        $name = preg_replace('/[^A-Z0-9]+/u', ' ', $name) ?? '';
        return trim(preg_replace('/\s+/', ' ', $name) ?? '');
    }
}
