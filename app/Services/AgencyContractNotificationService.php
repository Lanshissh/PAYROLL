<?php
namespace App\Services;

use App\Models\Agency;
use App\Models\Notification;

final class AgencyContractNotificationService {
  private const DEFAULT_WARNING_DAYS = 30;

  public static function notifyAdminsForExpiringContracts(?int $warningDays = null): array {
    $warningDays = self::normalizeWarningDays($warningDays);
    $adminIds = Notification::recipientIds([], null, ['admin']);

    if ($adminIds === []) {
      return [
        'checked' => 0,
        'sent' => 0,
        'recipients' => 0,
      ];
    }

    $today = new \DateTimeImmutable(date('Y-m-d'));
    $limit = $today->modify('+' . $warningDays . ' days');
    $checked = 0;
    $sent = 0;

    foreach (Agency::all() as $agency) {
      $endDate = self::contractEndDate($agency);
      if ($endDate === null || $endDate > $limit) {
        continue;
      }

      $checked++;
      $sent += self::notifyAdminsForAgency($adminIds, $agency, $endDate, $today, $warningDays);
    }

    return [
      'checked' => $checked,
      'sent' => $sent,
      'recipients' => count($adminIds),
    ];
  }

  public static function notifyAdminsForAgencyIfNeeded(int $agencyId, ?int $warningDays = null): int {
    $agency = Agency::find($agencyId);
    if (!$agency) {
      return 0;
    }

    $warningDays = self::normalizeWarningDays($warningDays);
    $endDate = self::contractEndDate($agency);
    $today = new \DateTimeImmutable(date('Y-m-d'));
    $limit = $today->modify('+' . $warningDays . ' days');

    if ($endDate === null || $endDate > $limit) {
      return 0;
    }

    $adminIds = Notification::recipientIds([], null, ['admin']);
    if ($adminIds === []) {
      return 0;
    }

    return self::notifyAdminsForAgency($adminIds, $agency, $endDate, $today, $warningDays);
  }

  private static function notifyAdminsForAgency(array $adminIds, array $agency, \DateTimeImmutable $endDate, \DateTimeImmutable $today, int $warningDays): int {
    $isExpired = $endDate < $today;
    $agencyName = self::agencyDisplayName($agency);
    $dateText = $endDate->format('M d, Y');
    $type = $isExpired ? 'agency_contract_expired' : 'agency_contract_expiring';
    $title = $isExpired ? 'Agency Contract Expired' : 'Agency Contract Expiring Soon';

    $message = $isExpired
      ? 'The contract for ' . $agencyName . ' ended on ' . $dateText . '. Please review the agency record and record the renewed contract.'
      : 'The contract for ' . $agencyName . ' has an end date of ' . $dateText . ' and is inside the ' . $warningDays . '-day warning window. Please review renewal before it lapses.';

    return Notification::notifyUsersOnceByTypeAndLink($adminIds, [
      'type' => $type,
      'title' => $title,
      'message' => $message,
      'link_url' => self::agencyLink($agency, $isExpired ? 'expired' : 'expiring', $endDate),
    ]);
  }

  private static function contractEndDate(array $agency): ?\DateTimeImmutable {
    $value = trim((string)($agency['contract_end_date'] ?? ''));
    if ($value === '' || $value === '0000-00-00') {
      return null;
    }

    try {
      return new \DateTimeImmutable($value);
    } catch (\Throwable $e) {
      return null;
    }
  }

  private static function agencyDisplayName(array $agency): string {
    $code = trim((string)($agency['agency_code'] ?? ''));
    $name = trim((string)($agency['name'] ?? ''));

    if ($code !== '' && $name !== '') {
      return $name . ' (' . $code . ')';
    }

    if ($name !== '') {
      return $name;
    }

    return $code !== '' ? $code : 'Agency #' . (string)($agency['id'] ?? '');
  }

  private static function agencyLink(array $agency, string $status, \DateTimeImmutable $endDate): string {
    $agencyId = (int)($agency['id'] ?? 0);
    $search = trim((string)($agency['agency_code'] ?? ''));
    if ($search === '') {
      $search = trim((string)($agency['name'] ?? ''));
    }

    $query = http_build_query([
      'q' => $search,
      'contract_notice' => $status . '-' . $agencyId . '-' . $endDate->format('Y-m-d'),
    ]);

    return '/agencies' . ($query !== '' ? '?' . $query : '');
  }

  private static function normalizeWarningDays(?int $warningDays): int {
    if ($warningDays === null || $warningDays <= 0) {
      $warningDays = (int)($_ENV['AGENCY_CONTRACT_WARNING_DAYS'] ?? self::DEFAULT_WARNING_DAYS);
    }

    return max(1, min(365, $warningDays));
  }
}
