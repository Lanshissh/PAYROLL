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
