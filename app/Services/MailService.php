<?php
namespace App\Services;

use App\Core\Config;

final class MailService {
  public static function isEnabled(): bool {
    return (bool)Config::get('mail.enabled', false);
  }

  public static function send(string $toEmail, string $toName, string $subject, string $body, ?string $htmlBody = null): bool {
    if (!self::isEnabled()) {
      return false;
    }

    $toEmail = trim($toEmail);
    $toName = trim($toName);
    $subject = self::cleanHeaderText($subject);
    $body = self::normalizeBody($body);
    $htmlBody = $htmlBody !== null && trim($htmlBody) !== ''
      ? self::normalizeBody($htmlBody)
      : null;

    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
      self::log('Skipped invalid recipient email: ' . $toEmail);
      return false;
    }

    $fromEmail = trim((string)Config::get('mail.from_address', ''));
    $fromName = trim((string)Config::get('mail.from_name', 'TIMEKEEPING'));
    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
      self::log('MAIL_FROM_ADDRESS is missing or invalid.');
      return false;
    }

    $transport = strtolower(trim((string)Config::get('mail.transport', 'mail')));

    try {
      if ($transport === 'log') {
        self::log("LOG TRANSPORT\nTo: {$toEmail}\nSubject: {$subject}\nText Body:\n{$body}\nHTML Body:\n" . ($htmlBody ?? '(none)'));
        return true;
      }

      if ($transport === 'smtp') {
        return self::sendViaSmtp($toEmail, $toName, $fromEmail, $fromName, $subject, $body, $htmlBody);
      }

      if ($transport === 'graph') {
        return self::sendViaGraph($toEmail, $toName, $subject, $body, $htmlBody);
      }

      return self::sendViaPhpMail($toEmail, $toName, $fromEmail, $fromName, $subject, $body, $htmlBody);
    } catch (\Throwable $e) {
      self::log('Mail send failed to ' . $toEmail . ': ' . $e->getMessage());
      return false;
    }
  }

  private static function sendViaPhpMail(
    string $toEmail,
    string $toName,
    string $fromEmail,
    string $fromName,
    string $subject,
    string $body,
    ?string $htmlBody = null
  ): bool {
    $boundary = $htmlBody !== null ? self::mimeBoundary() : '';
    $headers = [
      'From: ' . self::formatMailbox($fromEmail, $fromName),
      'MIME-Version: 1.0',
      'X-Mailer: Timekeeping',
    ];

    if ($htmlBody !== null) {
      $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
      $message = self::multipartAlternativeBody($boundary, $body, $htmlBody);
    } else {
      $headers[] = 'Content-Type: text/plain; charset=UTF-8';
      $headers[] = 'Content-Transfer-Encoding: 8bit';
      $message = $body;
    }

    $replyTo = trim((string)Config::get('mail.reply_to', ''));
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
      $headers[] = 'Reply-To: ' . $replyTo;
    }

    $ok = @mail(
      self::formatMailbox($toEmail, $toName),
      self::encodeHeader($subject),
      $message,
      implode("\r\n", $headers)
    );

    if (!$ok) {
      self::log('PHP mail() returned false for ' . $toEmail . '.');
    }

    return $ok;
  }

  private static function sendViaSmtp(
    string $toEmail,
    string $toName,
    string $fromEmail,
    string $fromName,
    string $subject,
    string $body,
    ?string $htmlBody = null
  ): bool {
    $host = trim((string)Config::get('mail.host', ''));
    if ($host === '') {
      throw new \RuntimeException('MAIL_HOST is required for SMTP transport.');
    }

    $port = (int)Config::get('mail.port', 587);
    $timeout = max(1, (int)Config::get('mail.timeout', 15));
    $encryption = strtolower(trim((string)Config::get('mail.encryption', 'tls')));
    $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;

    $errno = 0;
    $errstr = '';
    $stream = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
    if (!is_resource($stream)) {
      throw new \RuntimeException('Unable to connect to SMTP server: ' . ($errstr !== '' ? $errstr : (string)$errno));
    }

    stream_set_timeout($stream, $timeout);

    try {
      self::smtpExpect($stream, [220]);
      self::smtpCommand($stream, 'EHLO ' . self::smtpDomain(), [250]);

      if ($encryption === 'tls') {
        self::smtpCommand($stream, 'STARTTLS', [220]);
        $cryptoOk = @stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($cryptoOk !== true) {
          throw new \RuntimeException('Unable to start SMTP TLS.');
        }
        self::smtpCommand($stream, 'EHLO ' . self::smtpDomain(), [250]);
      }

      $username = trim((string)Config::get('mail.username', ''));
      $password = (string)Config::get('mail.password', '');
      if ($username !== '') {
        self::smtpCommand($stream, 'AUTH LOGIN', [334]);
        self::smtpCommand($stream, base64_encode($username), [334]);
        self::smtpCommand($stream, base64_encode($password), [235]);
      }

      self::smtpCommand($stream, 'MAIL FROM:<' . $fromEmail . '>', [250]);
      self::smtpCommand($stream, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
      self::smtpCommand($stream, 'DATA', [354]);

      $payload = self::smtpPayload($toEmail, $toName, $fromEmail, $fromName, $subject, $body, $htmlBody);
      fwrite($stream, self::dotStuff($payload) . "\r\n.\r\n");
      self::smtpExpect($stream, [250]);
      self::smtpCommand($stream, 'QUIT', [221], false);
      fclose($stream);
      return true;
    } catch (\Throwable $e) {
      if (is_resource($stream)) {
        @fwrite($stream, "QUIT\r\n");
        @fclose($stream);
      }
      throw $e;
    }
  }

  private static function sendViaGraph(
    string $toEmail,
    string $toName,
    string $subject,
    string $body,
    ?string $htmlBody = null
  ): bool {
    if (!function_exists('curl_init')) {
      throw new \RuntimeException('PHP cURL extension is required for Microsoft Graph mail transport.');
    }

    $sender = trim((string)Config::get('mail.graph_sender', ''));
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL)) {
      throw new \RuntimeException('MAIL_GRAPH_SENDER must be a valid Microsoft 365 mailbox.');
    }

    $content = $htmlBody ?? $body;
    $payload = [
      'message' => [
        'subject' => $subject,
        'body' => [
          'contentType' => $htmlBody !== null ? 'HTML' : 'Text',
          'content' => str_replace(["\r\n", "\r"], "\n", $content),
        ],
        'toRecipients' => self::graphRecipients([[$toEmail, $toName]]),
      ],
      'saveToSentItems' => (bool)Config::get('mail.graph_save_to_sent', true),
    ];

    $replyTo = trim((string)Config::get('mail.reply_to', ''));
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
      $payload['message']['replyTo'] = self::graphRecipients([[$replyTo, '']]);
    }

    $senderPath = rawurlencode($sender);
    self::graphRequest(
      'POST',
      'https://graph.microsoft.com/v1.0/users/' . $senderPath . '/sendMail',
      [
        'Authorization: Bearer ' . self::graphAccessToken(),
        'Content-Type: application/json',
      ],
      json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
    );

    return true;
  }

  private static function graphAccessToken(): string {
    $tenantId = trim((string)Config::get('mail.graph_tenant_id', ''));
    $clientId = trim((string)Config::get('mail.graph_client_id', ''));
    $clientSecret = (string)Config::get('mail.graph_client_secret', '');

    if ($tenantId === '' || $clientId === '' || $clientSecret === '') {
      throw new \RuntimeException('MAIL_GRAPH_TENANT_ID, MAIL_GRAPH_CLIENT_ID, and MAIL_GRAPH_CLIENT_SECRET are required for Microsoft Graph mail transport.');
    }

    $response = self::graphRequest(
      'POST',
      'https://login.microsoftonline.com/' . rawurlencode($tenantId) . '/oauth2/v2.0/token',
      ['Content-Type: application/x-www-form-urlencoded'],
      http_build_query([
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'scope' => 'https://graph.microsoft.com/.default',
        'grant_type' => 'client_credentials',
      ], '', '&', PHP_QUERY_RFC3986)
    );

    $data = json_decode($response, true);
    if (!is_array($data) || !isset($data['access_token']) || !is_string($data['access_token'])) {
      throw new \RuntimeException('Microsoft Graph token response did not include an access token.');
    }

    return $data['access_token'];
  }

  private static function graphRequest(string $method, string $url, array $headers, ?string $body = null): string {
    $timeout = max(1, (int)Config::get('mail.timeout', 15));
    $ch = curl_init($url);
    if ($ch === false) {
      throw new \RuntimeException('Unable to initialize Microsoft Graph request.');
    }

    curl_setopt_array($ch, [
      CURLOPT_CUSTOMREQUEST => $method,
      CURLOPT_HTTPHEADER => $headers,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => $timeout,
      CURLOPT_CONNECTTIMEOUT => $timeout,
    ]);

    if ($body !== null) {
      curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
      throw new \RuntimeException('Microsoft Graph request failed: ' . ($error !== '' ? $error : 'unknown cURL error'));
    }

    if ($status < 200 || $status >= 300) {
      $details = trim((string)$response);
      if (strlen($details) > 500) {
        $details = substr($details, 0, 500) . '...';
      }
      throw new \RuntimeException('Microsoft Graph request returned HTTP ' . $status . ($details !== '' ? ': ' . $details : '.'));
    }

    return (string)$response;
  }

  private static function graphRecipients(array $recipients): array {
    $items = [];
    foreach ($recipients as [$email, $name]) {
      $email = trim((string)$email);
      $name = trim((string)$name);
      if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        continue;
      }

      $emailAddress = ['address' => $email];
      if ($name !== '') {
        $emailAddress['name'] = $name;
      }

      $items[] = ['emailAddress' => $emailAddress];
    }

    return $items;
  }

  private static function smtpPayload(
    string $toEmail,
    string $toName,
    string $fromEmail,
    string $fromName,
    string $subject,
    string $body,
    ?string $htmlBody = null
  ): string {
    $boundary = $htmlBody !== null ? self::mimeBoundary() : '';
    $headers = [
      'Date: ' . date(DATE_RFC2822),
      'From: ' . self::formatMailbox($fromEmail, $fromName),
      'To: ' . self::formatMailbox($toEmail, $toName),
      'Subject: ' . self::encodeHeader($subject),
      'MIME-Version: 1.0',
      'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . self::smtpDomain() . '>',
    ];

    if ($htmlBody !== null) {
      $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
      $messageBody = self::multipartAlternativeBody($boundary, $body, $htmlBody);
    } else {
      $headers[] = 'Content-Type: text/plain; charset=UTF-8';
      $headers[] = 'Content-Transfer-Encoding: 8bit';
      $messageBody = $body;
    }

    $replyTo = trim((string)Config::get('mail.reply_to', ''));
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
      $headers[] = 'Reply-To: ' . $replyTo;
    }

    return implode("\r\n", $headers) . "\r\n\r\n" . $messageBody;
  }

  private static function smtpCommand($stream, string $command, array $expectedCodes, bool $throw = true): bool {
    fwrite($stream, $command . "\r\n");
    return self::smtpExpect($stream, $expectedCodes, $throw);
  }

  private static function smtpExpect($stream, array $expectedCodes, bool $throw = true): bool {
    [$code, $lines] = self::smtpRead($stream);
    if (in_array($code, $expectedCodes, true)) {
      return true;
    }

    if ($throw) {
      throw new \RuntimeException('Unexpected SMTP response ' . $code . ': ' . trim(implode(' ', $lines)));
    }

    return false;
  }

  private static function smtpRead($stream): array {
    $lines = [];
    $code = 0;

    while (($line = fgets($stream, 515)) !== false) {
      $lines[] = rtrim($line, "\r\n");
      $code = (int)substr($line, 0, 3);
      if (strlen($line) < 4 || substr($line, 3, 1) !== '-') {
        break;
      }
    }

    if ($lines === []) {
      throw new \RuntimeException('SMTP server closed the connection.');
    }

    return [$code, $lines];
  }

  private static function formatMailbox(string $email, string $name): string {
    $name = self::cleanHeaderText($name);
    if ($name === '') {
      return '<' . $email . '>';
    }

    return self::encodeHeader($name) . ' <' . $email . '>';
  }

  private static function encodeHeader(string $value): string {
    $value = self::cleanHeaderText($value);
    if ($value === '') {
      return '';
    }

    return preg_match('/[^\x20-\x7E]/', $value)
      ? '=?UTF-8?B?' . base64_encode($value) . '?='
      : $value;
  }

  private static function cleanHeaderText(string $value): string {
    return trim(str_replace(["\r", "\n"], ' ', $value));
  }

  private static function normalizeBody(string $body): string {
    $body = str_replace(["\r\n", "\r"], "\n", $body);
    return str_replace("\n", "\r\n", $body);
  }

  private static function multipartAlternativeBody(string $boundary, string $textBody, string $htmlBody): string {
    return '--' . $boundary . "\r\n"
      . "Content-Type: text/plain; charset=UTF-8\r\n"
      . "Content-Transfer-Encoding: 8bit\r\n\r\n"
      . self::normalizeBody($textBody) . "\r\n\r\n"
      . '--' . $boundary . "\r\n"
      . "Content-Type: text/html; charset=UTF-8\r\n"
      . "Content-Transfer-Encoding: 8bit\r\n\r\n"
      . self::normalizeBody($htmlBody) . "\r\n\r\n"
      . '--' . $boundary . '--';
  }

  private static function mimeBoundary(): string {
    return 'jdn_payroll_' . bin2hex(random_bytes(12));
  }

  private static function dotStuff(string $payload): string {
    $payload = self::normalizeBody($payload);
    return preg_replace('/^\./m', '..', $payload) ?? $payload;
  }

  private static function smtpDomain(): string {
    $from = trim((string)Config::get('mail.from_address', ''));
    if (str_contains($from, '@')) {
      $domain = substr(strrchr($from, '@') ?: '', 1);
      if ($domain !== '') {
        return preg_replace('/[^A-Za-z0-9.-]/', '', $domain) ?: 'localhost';
      }
    }

    return 'localhost';
  }

  private static function log(string $message): void {
    $path = (string)Config::get('mail.log_path', dirname(__DIR__) . '/storage/mail.log');
    $dir = dirname($path);
    if (!is_dir($dir)) {
      @mkdir($dir, 0775, true);
    }

    @error_log('[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, 3, $path);
  }
}
