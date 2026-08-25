<?php
namespace App\Services;

use App\Core\Config;
use App\Core\DB;

final class NotificationEmailService {
  public static function sendToUsers(array $userIds, array $notification): int {
    if (!MailService::isEnabled()) {
      return 0;
    }

    $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn(int $id): bool => $id > 0)));
    if ($userIds === [] || !self::shouldSendType((string)($notification['type'] ?? 'general'))) {
      return 0;
    }

    $sent = 0;
    foreach (self::recipients($userIds) as $recipient) {
      $email = trim((string)($recipient['email'] ?? ''));
      $name = trim((string)($recipient['name'] ?? ''));
      $title = trim((string)($notification['title'] ?? 'Notification'));

      if (MailService::send(
        $email,
        $name,
        self::subject($title),
        self::textBody($recipient, $notification),
        self::htmlBody($recipient, $notification)
      )) {
        $sent++;
      }
    }

    return $sent;
  }

  public static function sendNewUserCredentials(
    string $email,
    string $name,
    string $username,
    string $temporaryPassword,
    string $role
  ): bool {
    $email = trim($email);
    $name = trim($name);
    $username = trim($username);
    $roleLabel = self::humanizeType($role);

    if (!MailService::isEnabled() || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      return false;
    }

    $notification = [
      'type' => 'user_credentials',
      'title' => 'Your Timekeeping Account Is Ready',
      'message' => 'Your account has been created. Use the temporary credentials below to sign in. You will be required to create a new password after your first login.',
      'credentials' => [
        'Username' => $username,
        'Temporary password' => $temporaryPassword,
        'Role' => $roleLabel,
      ],
      'link_url' => '/login',
      'cta_label' => 'Open Timekeeping',
      'footer_message' => 'For security, sign in and change your temporary password immediately. If you did not expect this account, contact your system administrator.',
    ];
    $recipient = ['name' => $name, 'email' => $email];

    return MailService::send(
      $email,
      $name,
      self::subject((string)$notification['title']),
      self::textBody($recipient, $notification),
      self::htmlBody($recipient, $notification)
    );
  }

  private static function shouldSendType(string $type): bool {
    $type = trim($type) !== '' ? trim($type) : 'general';
    $allowedTypes = Config::get('mail.notify_types', []);

    if (!is_array($allowedTypes) || $allowedTypes === []) {
      return true;
    }

    return in_array($type, $allowedTypes, true);
  }

  private static function recipients(array $userIds): array {
    $placeholders = implode(',', array_fill(0, count($userIds), '?'));
    $st = DB::pdo()->prepare("
      SELECT id, name, email
      FROM users
      WHERE id IN ({$placeholders})
        AND email IS NOT NULL
        AND TRIM(email) <> ''
        AND (is_active = 1 OR is_active IS NULL)
    ");
    $st->execute($userIds);

    $byId = [];
    foreach ($st->fetchAll() ?: [] as $row) {
      $byId[(int)($row['id'] ?? 0)] = $row;
    }

    $ordered = [];
    foreach ($userIds as $userId) {
      if (isset($byId[$userId])) {
        $ordered[] = $byId[$userId];
      }
    }

    return $ordered;
  }

  private static function subject(string $title): string {
    $appName = self::brandName();
    $title = trim($title) !== '' ? trim($title) : 'Notification';

    return '[' . $appName . '] ' . $title;
  }

  private static function textBody(array $recipient, array $notification): string {
    $name = trim((string)($recipient['name'] ?? ''));
    $title = trim((string)($notification['title'] ?? 'Notification'));
    $message = trim((string)($notification['message'] ?? ''));
    $linkUrl = trim((string)($notification['link_url'] ?? ''));

    $lines = [
      'Hello ' . ($name !== '' ? $name : 'there') . ',',
      '',
      $title !== '' ? $title : 'Notification',
    ];

    if ($message !== '') {
      $lines[] = '';
      $lines[] = $message;
    }

    foreach (self::credentialRows($notification) as $label => $value) {
      $lines[] = $label . ': ' . $value;
    }

    if ($linkUrl !== '') {
      $lines[] = '';
      $lines[] = trim((string)($notification['cta_label'] ?? 'Open in the system')) . ': ' . self::absoluteUrl($linkUrl);
    }

    $lines[] = '';
    $footerMessage = trim((string)($notification['footer_message'] ?? ''));
    $lines[] = $footerMessage !== ''
      ? $footerMessage
      : 'This is an automated workflow email from ' . self::brandName() . '.';

    return implode("\n", $lines);
  }

  private static function htmlBody(array $recipient, array $notification): string {
    $appName = self::brandName();
    $fromName = trim((string)Config::get('mail.from_name', $appName));
    $fromName = $fromName !== '' ? $fromName : $appName;

    $name = trim((string)($recipient['name'] ?? ''));
    $title = trim((string)($notification['title'] ?? 'Notification'));
    $message = trim((string)($notification['message'] ?? ''));
    $type = trim((string)($notification['type'] ?? 'general'));
    $linkUrl = trim((string)($notification['link_url'] ?? ''));
    $absoluteUrl = $linkUrl !== '' ? self::absoluteUrl($linkUrl) : '';
    $ctaLabel = trim((string)($notification['cta_label'] ?? 'Open Workflow'));
    $ctaLabel = $ctaLabel !== '' ? $ctaLabel : 'Open Workflow';
    $footerMessage = trim((string)($notification['footer_message'] ?? ''));
    $tone = self::workflowTone($type, $title, $message);
    $sentAt = date('M d, Y h:i A');

    $safeTitle = self::h($title !== '' ? $title : 'Notification');
    $safeMessage = $message !== ''
      ? nl2br(self::h($message), false)
      : 'A workflow update is ready for review in the timekeeping system.';

    $credentialRows = self::credentialRows($notification);
    $credentialsHtml = '';
    if ($credentialRows !== []) {
      $rows = '';
      foreach ($credentialRows as $label => $value) {
        $rows .= '
                          <tr>
                            <td style="padding:11px 13px;border-bottom:1px solid #dbeafe;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:18px;color:#64748b;width:38%;">' . self::h($label) . '</td>
                            <td style="padding:11px 13px;border-bottom:1px solid #dbeafe;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:18px;color:#0f172a;font-weight:800;word-break:break-word;">' . self::h($value) . '</td>
                          </tr>';
      }
      $credentialsHtml = '
                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:18px;border-collapse:separate;border-spacing:0;background:#ffffff;border:1px solid #dbeafe;border-radius:12px;overflow:hidden;">' . $rows . '
                        </table>';
    }

    $cta = '';
    if ($absoluteUrl !== '') {
      $safeUrl = self::h($absoluteUrl);
      $cta = '
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:26px 0 6px;">
                      <tr>
                        <td bgcolor="' . self::h($tone['accent']) . '" style="border-radius:14px;">
                          <a href="' . $safeUrl . '" style="display:inline-block;padding:14px 24px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:800;line-height:20px;color:#ffffff;text-decoration:none;border-radius:14px;">' . self::h($ctaLabel) . '</a>
                        </td>
                      </tr>
                    </table>
                    <div style="font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:18px;color:#64748b;word-break:break-all;">' . $safeUrl . '</div>';
    }

    return '<!doctype html>
<html>
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . $safeTitle . '</title>
  </head>
  <body style="margin:0;padding:0;background:#edf3fb;">
    <center style="width:100%;background:#edf3fb;padding:34px 12px;">
      <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="width:100%;max-width:700px;border-collapse:collapse;">
        <tr>
          <td style="padding:0 4px 14px;">
            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
              <tr>
                <td style="font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
                  <div style="font-size:12px;line-height:16px;font-weight:900;letter-spacing:2px;text-transform:uppercase;color:' . self::h($tone['accent']) . ';">' . self::h($appName) . '</div>
                  <div style="font-size:24px;line-height:32px;font-weight:900;margin-top:5px;">' . $safeTitle . '</div>
                </td>
                <td align="right" style="vertical-align:top;padding-left:14px;">
                  <span style="display:inline-block;padding:8px 12px;border-radius:999px;background:' . self::h($tone['soft']) . ';border:1px solid ' . self::h($tone['border']) . ';font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:14px;font-weight:900;color:' . self::h($tone['accentDark']) . ';">' . self::h($tone['label']) . '</span>
                </td>
              </tr>
            </table>
          </td>
        </tr>

        <tr>
          <td style="background:#ffffff;border:1px solid #dbe6f4;border-radius:24px;overflow:hidden;box-shadow:0 18px 42px rgba(15,23,42,.12);">
            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="border-collapse:collapse;">
              <tr>
                <td bgcolor="' . self::h($tone['accentDark']) . '" style="padding:30px;background:' . self::h($tone['accentDark']) . ';">
                  <div style="font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:16px;font-weight:900;letter-spacing:1.7px;text-transform:uppercase;color:#bfdbfe;">Workflow Notice</div>
                  <div style="font-family:Arial,Helvetica,sans-serif;font-size:28px;line-height:36px;font-weight:900;color:#ffffff;margin-top:8px;">' . $safeTitle . '</div>
                  <div style="font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:18px;color:#dbeafe;margin-top:10px;">Sent by ' . self::h($fromName) . ' on ' . self::h($sentAt) . '</div>
                </td>
              </tr>

              <tr>
                <td style="padding:30px;">
                  <p style="margin:0 0 18px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:24px;color:#0f172a;">Hello <strong>' . self::h($name !== '' ? $name : 'there') . '</strong>,</p>

                  <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="border-collapse:separate;border-spacing:0;background:#f8fbff;border:1px solid #dbeafe;border-left:6px solid ' . self::h($tone['accent']) . ';border-radius:18px;">
                    <tr>
                      <td style="padding:22px 22px 20px;">
                        <div style="font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:16px;font-weight:900;letter-spacing:1.4px;text-transform:uppercase;color:' . self::h($tone['accentDark']) . ';">Update Summary</div>
                        <div style="font-family:Arial,Helvetica,sans-serif;font-size:17px;line-height:27px;color:#1e293b;margin-top:8px;">' . $safeMessage . '</div>
                        ' . $credentialsHtml . '
                        ' . $cta . '
                      </td>
                    </tr>
                  </table>

                  <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-top:22px;border-collapse:separate;border-spacing:0;border:1px solid #e2e8f0;border-radius:18px;overflow:hidden;">
                    <tr>
                      <td style="padding:16px 18px;background:#f8fafc;border-bottom:1px solid #e2e8f0;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:16px;font-weight:900;letter-spacing:1.3px;text-transform:uppercase;color:#475569;">Workflow Details</td>
                    </tr>
                    <tr>
                      <td style="padding:0;">
                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="border-collapse:collapse;">
                          <tr>
                            <td style="padding:14px 18px;border-bottom:1px solid #eef2f7;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:18px;color:#64748b;width:36%;">Type</td>
                            <td style="padding:14px 18px;border-bottom:1px solid #eef2f7;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:18px;color:#0f172a;font-weight:700;">' . self::h(self::humanizeType($type)) . '</td>
                          </tr>
                          <tr>
                            <td style="padding:14px 18px;border-bottom:1px solid #eef2f7;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:18px;color:#64748b;">Status</td>
                            <td style="padding:14px 18px;border-bottom:1px solid #eef2f7;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:18px;color:#0f172a;font-weight:700;">' . self::h($tone['label']) . '</td>
                          </tr>
                          <tr>
                            <td style="padding:14px 18px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:18px;color:#64748b;">Generated</td>
                            <td style="padding:14px 18px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:18px;color:#0f172a;font-weight:700;">' . self::h($sentAt) . '</td>
                          </tr>
                        </table>
                      </td>
                    </tr>
                  </table>
                </td>
              </tr>
            </table>
          </td>
        </tr>

        <tr>
          <td style="padding:18px 8px 0;text-align:center;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:18px;color:#64748b;">
            ' . self::h($footerMessage !== '' ? $footerMessage : 'This automated message was sent by ' . $appName . '. Please use the timekeeping system to approve, decline, or review the workflow item.') . '
          </td>
        </tr>
      </table>
    </center>
  </body>
</html>';
  }

  private static function workflowTone(string $type, string $title, string $message): array {
    $text = strtolower($type . ' ' . $title . ' ' . $message);

    if (str_contains($text, 'declined') || str_contains($text, 'rejected')) {
      return [
        'label' => 'Needs Correction',
        'accent' => '#dc2626',
        'accentDark' => '#7f1d1d',
        'soft' => '#fef2f2',
        'border' => '#fecaca',
      ];
    }

    if (str_contains($text, 'user_credentials') || str_contains($text, 'account is ready')) {
      return [
        'label' => 'Account Ready',
        'accent' => '#2563eb',
        'accentDark' => '#1e3a8a',
        'soft' => '#eff6ff',
        'border' => '#bfdbfe',
      ];
    }

    if (str_contains($text, 'approved') || str_contains($text, 'released') || str_contains($text, 'final')) {
      return [
        'label' => 'Approved',
        'accent' => '#16a34a',
        'accentDark' => '#14532d',
        'soft' => '#ecfdf5',
        'border' => '#bbf7d0',
      ];
    }

    if (str_contains($text, 'submitted') || str_contains($text, 'requested') || str_contains($text, 'pending') || str_contains($text, 'forwarded')) {
      return [
        'label' => 'For Review',
        'accent' => '#2563eb',
        'accentDark' => '#1e3a8a',
        'soft' => '#eff6ff',
        'border' => '#bfdbfe',
      ];
    }

    return [
      'label' => 'Workflow Update',
      'accent' => '#475569',
      'accentDark' => '#0f172a',
      'soft' => '#f8fafc',
      'border' => '#cbd5e1',
    ];
  }

  private static function humanizeType(string $type): string {
    $type = trim($type) !== '' ? trim($type) : 'general';
    $label = ucwords(str_replace('_', ' ', $type));
    return $label !== '' ? $label : 'General';
  }

  private static function credentialRows(array $notification): array {
    $credentials = $notification['credentials'] ?? [];
    if (!is_array($credentials)) {
      return [];
    }

    $rows = [];
    foreach ($credentials as $label => $value) {
      $label = trim((string)$label);
      $value = (string)$value;
      if ($label === '' || $value === '') {
        continue;
      }
      $rows[$label] = $value;
    }

    return $rows;
  }

  private static function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  }

  private static function brandName(): string {
    $brandName = trim((string)Config::get('mail.from_name', ''));
    if ($brandName === '') {
      $brandName = trim((string)Config::get('app.name', ''));
    }

    return $brandName !== '' ? $brandName : 'TIMEKEEPING';
  }

  private static function absoluteUrl(string $linkUrl): string {
    if (preg_match('#^https?://#i', $linkUrl)) {
      return $linkUrl;
    }

    $baseUrl = rtrim((string)Config::get('app.url', ''), '/');
    if ($baseUrl === '') {
      return $linkUrl;
    }

    return $baseUrl . '/' . ltrim($linkUrl, '/');
  }
}
