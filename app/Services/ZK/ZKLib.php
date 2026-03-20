<?php
namespace App\Services\ZK;

/**
 * Minimal ZKTeco UDP protocol client (inspired by common ZK libraries).
 * Works with many ZK devices on port 4370 (including K40 variants).
 *
 * If your device firmware differs, you may need to adjust packet sizes/commands.
 */
final class ZKLib {
  private string $ip;
  private int $port;
  private $sock = null;
  private int $sessionId = 0;
  private int $replyId = 0;

  public function __construct(string $ip, int $port=4370) {
    $this->ip = $ip;
    $this->port = $port;
  }

  public function connect(): bool {
    $this->sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
    if (!$this->sock) return false;
    socket_set_option($this->sock, SOL_SOCKET, SO_RCVTIMEO, ['sec'=>3,'usec'=>0]);

    // CMD_CONNECT = 1000
    $res = $this->sendCommand(1000, '');
    return $res !== false;
  }

  public function disconnect(): void {
    if ($this->sock) {
      // CMD_EXIT = 1001
      $this->sendCommand(1001, '');
      socket_close($this->sock);
      $this->sock = null;
    }
  }

  public function getAttendance(): array {
    // CMD_ATTLOG_RRQ = 13
    $res = $this->sendCommand(13, pack('VV', 1, 0));
    if ($res === false) return [];

    // CMD_DATA_WRRQ = 1503 request data
    $data = $this->recvData();
    if ($data === false) return [];

    // Parse entries
    // Each record often: UID(2) + state(1) + time(4) + padding...
    // Many firmwares send 16 or 40 bytes. We'll try a flexible parse:
    $records = [];
    $payload = $data['payload'];

    // skip header bytes if present
    // heuristics: first 8 bytes often metadata
    $offset = 0;
    if (strlen($payload) > 8) $offset = 8;

    while ($offset + 16 <= strlen($payload)) {
      $chunk = substr($payload, $offset, 16);
      $uid = unpack('v', substr($chunk, 0, 2))[1];
      $timestamp = unpack('V', substr($chunk, 4, 4))[1];

      $dt = $this->decodeTime($timestamp);
      if ($dt) {
        $records[] = [
          'uid' => (string)$uid,
          'time' => $dt,
        ];
      }
      $offset += 16;
    }

    return $records;
  }

  private function sendCommand(int $command, string $data) {
    $this->replyId++;

    $packet = $this->buildPacket($command, $data);
    socket_sendto($this->sock, $packet, strlen($packet), 0, $this->ip, $this->port);

    $buf = '';
    $from = ''; $port = 0;
    $len = @socket_recvfrom($this->sock, $buf, 10240, 0, $from, $port);
    if ($len === false) return false;

    $header = unpack('vcommand/vchecksum/vsession/vreply', substr($buf, 0, 8));
    $this->sessionId = $header['session'];
    return $buf;
  }

  private function recvData() {
    // devices usually send data blocks with CMD_DATA and CMD_ACK_OK
    $buf = '';
    $from=''; $port=0;
    $len = @socket_recvfrom($this->sock, $buf, 65535, 0, $from, $port);
    if ($len === false) return false;

    $payload = substr($buf, 8);
    return ['payload' => $payload, 'raw' => $buf];
  }

  private function buildPacket(int $command, string $data): string {
    $checksum = 0;
    $session = $this->sessionId;
    $reply = $this->replyId;

    $packet = pack('vvvv', $command, $checksum, $session, $reply) . $data;
    $checksum = $this->checksum($packet);
    return pack('vvvv', $command, $checksum, $session, $reply) . $data;
  }

  private function checksum(string $buf): int {
    $sum = 0;
    $len = strlen($buf);
    for ($i=0; $i<$len; $i+=2) {
      $val = ord($buf[$i]) + ((($i+1)<$len) ? (ord($buf[$i+1])<<8) : 0);
      $sum += $val;
      $sum = $sum & 0xFFFF;
    }
    $sum = (~$sum) & 0xFFFF;
    return $sum;
  }

  private function decodeTime(int $t): ?string {
    // ZK time format: seconds since 2000-01-01 00:00:00
    $base = strtotime('2000-01-01 00:00:00');
    $ts = $base + $t;
    if ($ts <= 0) return null;
    return date('Y-m-d H:i:s', $ts);
  }
}
