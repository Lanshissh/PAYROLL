<?php
namespace App\Services\ZK;

final class ZKTcpClient
{
    private const CMD_CONNECT = 1000;
    private const CMD_EXIT = 1001;
    private const CMD_ENABLEDEVICE = 1002;
    private const CMD_DISABLEDEVICE = 1003;
    private const CMD_AUTH = 1102;
    private const CMD_ACK_OK = 2000;
    private const CMD_ACK_UNAUTH = 2005;
    private const CMD_PREPARE_DATA = 1500;
    private const CMD_DATA = 1501;
    private const CMD_FREE_DATA = 1502;
    private const CMD_SAVE_USERTEMPS = 110;
    private const CMD_USER_WRQ = 8;
    private const CMD_USERTEMP_RRQ = 9;
    private const CMD_USERTEMP_WRQ = 10;
    private const CMD_ATTLOG_RRQ = 13;
    private const CMD_CLEAR_DATA = 14;
    private const CMD_CLEAR_ATTLOG = 15;
    private const CMD_DELETE_USER = 18;
    private const CMD_CLEAR_ADMIN = 20;
    private const CMD_STARTVERIFY = 60;
    private const CMD_STARTENROLL = 61;
    private const CMD_CANCELCAPTURE = 62;
    private const CMD_WRITE_LCD = 66;
    private const CMD_CLEAR_LCD = 67;
    private const CMD_REFRESHDATA = 1013;
    private const CMD_GET_TIME = 201;
    private const CMD_SET_TIME = 202;
    private const USHRT_MAX = 65535;
    private const MACHINE_START = 0x5050;
    private const MACHINE_HEADER = 0x7D82;

    private ?string $ip = null;
    private ?int $port = null;
    private ?\Socket $socket = null;
    private int $sessionId = 0;
    private int $replyId = self::USHRT_MAX - 1;
    private int $timeoutSec = 5;
    private int $timeoutUsec = 0;
    private string $readBuffer = '';
    private int $password = 0;
    private string $lastErrorMessage = '';

    public function __construct(?string $ip = null, ?int $port = null, int $password = 0)
    {
        $this->ip = $ip;
        $this->port = $port;
        $this->password = $password;
    }

    public function __destruct()
    {
        $this->disconnect();
    }

    public function setTimeout(int $sec = 0, int $usec = 0): void
    {
        if ($sec > 0) {
            $this->timeoutSec = $sec;
        }

        if ($usec >= 0) {
            $this->timeoutUsec = $usec;
        }

        if ($this->socket !== null) {
            $timeout = ['sec' => $this->timeoutSec, 'usec' => $this->timeoutUsec];
            @socket_set_option($this->socket, SOL_SOCKET, SO_RCVTIMEO, $timeout);
            @socket_set_option($this->socket, SOL_SOCKET, SO_SNDTIMEO, $timeout);
        }
    }

    public function ping(int $timeout = 1)
    {
        if ($this->ip === null || $this->port === null) {
            return 'down';
        }

        $time1 = microtime(true);
        $probe = @fsockopen($this->ip, (int)$this->port, $errno, $errstr, $timeout);
        if (!$probe) {
            return 'down';
        }

        $time2 = microtime(true);
        fclose($probe);

        return round((($time2 - $time1) * 1000), 0);
    }

    public function connectionMode(): string
    {
        return 'php-socket-library-tcp';
    }

    public function getLastErrorMessage(): string
    {
        return $this->lastErrorMessage;
    }

    public function connect($ip = null, $port = 4370): bool
    {
        if ($ip !== null) {
            $this->ip = (string)$ip;
        }

        if ($port !== null) {
            $this->port = (int)$port;
        }

        if ($this->ip === null || $this->ip === '' || $this->port === null || $this->port <= 0) {
            return $this->fail('TCP ZKTeco client is missing the target IP address or port.');
        }

        $this->disconnect();
        $this->replyId = self::USHRT_MAX - 1;
        $this->sessionId = 0;
        $this->readBuffer = '';
        $this->lastErrorMessage = '';

        $this->socket = @socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        if ($this->socket === false) {
            return $this->fail('Unable to create a TCP socket for the ZKTeco device.');
        }

        $this->setTimeout($this->timeoutSec, $this->timeoutUsec);

        if (!@socket_connect($this->socket, $this->ip, $this->port)) {
            $message = @socket_strerror(@socket_last_error($this->socket));
            return $this->fail('Unable to open a TCP connection to the ZKTeco device.' . ($message ? ' ' . $message : ''));
        }

        $frame = $this->sendAndReadFrame(self::CMD_CONNECT, '');
        if ($frame === false) {
            return false;
        }

        $this->sessionId = (int)($frame['session_id'] ?? 0);

        if ((int)$frame['command'] === self::CMD_ACK_OK) {
            return true;
        }

        if ((int)$frame['command'] !== self::CMD_ACK_UNAUTH) {
            return $this->fail('ZKTeco TCP connect failed with device response code ' . (int)$frame['command'] . '.');
        }

        $authFrame = $this->sendAndReadFrame(self::CMD_AUTH, $this->makeCommKey($this->password, $this->sessionId));
        if ($authFrame === false) {
            return false;
        }

        if ((int)$authFrame['command'] !== self::CMD_ACK_OK) {
            return $this->fail(
                'ZKTeco TCP authentication failed. Check the device communication password/key. '
                . 'Device response code: ' . (int)$authFrame['command'] . '.'
            );
        }

        return true;
    }

    public function disconnect()
    {
        if ($this->socket === null) {
            return false;
        }

        try {
            $this->sendCommandOnly(self::CMD_EXIT, '');
        } catch (\Throwable $e) {
        }

        @socket_close($this->socket);
        $this->socket = null;
        $this->readBuffer = '';

        return true;
    }

    public function getTime()
    {
        $payload = $this->execCommand(self::CMD_GET_TIME);
        if (!is_string($payload) || strlen($payload) < 4) {
            return false;
        }

        $encoded = unpack('Vtime', substr($payload, 0, 4));
        if ($encoded === false) {
            return false;
        }
        return $this->decodeTime((int)$encoded['time']);
    }

    public function setTime($time)
    {
        return $this->execCommand(self::CMD_SET_TIME, pack('V', $this->encodeTime((string)$time))) !== false;
    }

    public function enableDevice()
    {
        return $this->execCommand(self::CMD_ENABLEDEVICE) !== false;
    }

    public function disableDevice()
    {
        return $this->execCommand(self::CMD_DISABLEDEVICE, chr(0) . chr(0)) !== false;
    }

    public function getUser()
    {
        $payload = $this->requestDataCommand(self::CMD_USERTEMP_RRQ, chr(5));
        if (!is_string($payload) || strlen($payload) <= 3) {
            return false;
        }

        $users = [];
        $userData = substr($payload, 3);

        while (strlen($userData) > 72) {
            $u = unpack('H144', substr($userData, 0, 72));
            if ($u === false) {
                break;
            }
            $hex = $u[1];
            $u1 = hexdec(substr($hex, 2, 2));
            $u2 = hexdec(substr($hex, 4, 2));
            $uid = $u1 + ($u2 * 256);
            $role = hexdec(substr($hex, 6, 2)) . ' ';
            $password = hex2bin(substr($hex, 8, 16)) . ' ';
            $name = hex2bin(substr($hex, 24, 74)) . ' ';
            $userId = hex2bin(substr($hex, 98, 72)) . ' ';

            $password = explode(chr(0), $password, 2)[0];
            $userId = explode(chr(0), $userId, 2)[0];
            $name = explode(chr(0), $name, 3)[0];

            if ($name === '') {
                $name = (string)$uid;
            }

            $users[$uid] = [$userId, $name, (int)$role, $password];
            $userData = substr($userData, 72);
        }

        return $users;
    }

    public function getUserTemplateAll($uid)
    {
        $template = [];
        $j = 0;
        for ($i = 5; $i < 10; $i++, $j++) {
            $template[$j] = $this->getUserTemplate($uid, $i);
        }
        for ($i = 4; $i >= 0; $i--, $j++) {
            $template[$j] = $this->getUserTemplate($uid, $i);
        }

        return $template;
    }

    public function getUserTemplate($uid, $finger)
    {
        $uid = (int)$uid;
        $finger = (int)$finger;
        $commandString = chr($uid % 256) . chr($uid >> 8) . chr($finger);
        $payload = $this->requestDataCommand(self::CMD_USERTEMP_RRQ, $commandString);

        if (!is_string($payload) || $payload === '') {
            return false;
        }

        $templateSize = strlen($payload) + 6;
        $prefix = chr($templateSize % 256)
            . chr(intdiv($templateSize, 256))
            . chr($uid % 256)
            . chr($uid >> 8)
            . chr($finger)
            . chr(1);
        $templateData = $prefix . $payload;

        if (strlen($templateData) <= 6) {
            return false;
        }

        return [$templateSize, $uid, $finger, 1, $templateData];
    }

    public function setUser($uid, $userId, $name, $password, $role)
    {
        $uid = (int)$uid;
        $role = (int)$role;
        if ($uid > self::USHRT_MAX) {
            return false;
        }

        if ($role > 255) {
            $role = 255;
        }

        $name = substr((string)$name, 0, 28);
        $commandString =
            chr($uid % 256)
            . chr($uid >> 8)
            . chr($role)
            . str_pad((string)$password, 8, chr(0))
            . str_pad($name, 28, chr(0))
            . str_pad(chr(1), 9, chr(0))
            . str_pad((string)$userId, 8, chr(0))
            . str_repeat(chr(0), 16);

        return $this->execCommand(self::CMD_USER_WRQ, $commandString) !== false;
    }

    public function setUserTemplate($data)
    {
        return $this->execCommand(self::CMD_USERTEMP_WRQ, (string)$data) !== false;
    }

    /**
     * Save a ZK8 user profile and its fingerprint templates using the buffered
     * high-rate packet required by K40-class devices.
     */
    public function setUserEnrollmentBuffered(array $user, array $templates): bool
    {
        $uid = (int)($user['uid'] ?? 0);
        if ($uid <= 0 || $uid > self::USHRT_MAX) {
            return $this->fail('User UID is invalid for buffered enrollment push.');
        }

        $privilege = max(0, min(255, (int)($user['privilege'] ?? 0)));
        $password = substr((string)($user['password'] ?? ''), 0, 8);
        $name = substr((string)($user['name'] ?? ''), 0, 24);
        $userId = substr((string)($user['user_id'] ?? $uid), 0, 24);

        $userPacket = chr(2)
            . pack('v', $uid)
            . chr($privilege)
            . str_pad($password, 8, chr(0))
            . str_pad($name, 24, chr(0))
            . pack('V', 0)
            . chr(1)
            . str_repeat(chr(0), 8)
            . str_pad($userId, 24, chr(0));

        $templateTable = '';
        $templatePacket = '';
        foreach ($templates as $template) {
            $finger = (int)($template['finger'] ?? -1);
            $data = $template['data'] ?? null;
            if ($finger < 0 || $finger > 9 || !is_string($data) || strlen($data) <= 6) {
                continue;
            }

            $rawTemplate = substr($data, 6);
            if ($rawTemplate === '') {
                continue;
            }

            $templateTable .= chr(2)
                . pack('v', $uid)
                . chr(0x10 + $finger)
                . pack('V', strlen($templatePacket));
            $templatePacket .= pack('v', strlen($rawTemplate)) . $rawTemplate;
        }

        if ($templateTable === '' || $templatePacket === '') {
            return $this->fail('No valid fingerprint templates were supplied for buffered enrollment push.');
        }

        $packet = pack('VVV', strlen($userPacket), strlen($templateTable), strlen($templatePacket))
            . $userPacket
            . $templateTable
            . $templatePacket;

        if (!$this->sendBufferedData($packet)) {
            return false;
        }

        if ($this->execCommand(self::CMD_SAVE_USERTEMPS, pack('Vvv', 12, 0, 8)) === false) {
            return $this->fail('The target device rejected the buffered enrollment packet.');
        }

        return $this->refreshData();
    }

    public function clearData()
    {
        return $this->execCommand(self::CMD_CLEAR_DATA) !== false;
    }

    public function deleteUser($uid)
    {
        $uid = (int)$uid;
        return $this->execCommand(self::CMD_DELETE_USER, chr($uid % 256) . chr($uid >> 8)) !== false;
    }

    public function clearAdmin()
    {
        return $this->execCommand(self::CMD_CLEAR_ADMIN) !== false;
    }

    public function startEnroll($uid, $finger)
    {
        $uid = (int)$uid;
        $finger = (int)$finger;
        if ($uid <= 0 || $uid > self::USHRT_MAX || $finger < 0 || $finger > 9) {
            return false;
        }

        return $this->execCommand(self::CMD_STARTENROLL, chr($uid % 256) . chr($uid >> 8) . chr($finger)) !== false;
    }

    public function startEnrollEx(string $userId, int $finger, int $flag = 1): bool
    {
        $userId = trim($userId);
        if ($userId === '' || strlen($userId) > 24 || $finger < 0 || $finger > 9) {
            return false;
        }

        if (!in_array($flag, [0, 1, 3], true)) {
            $flag = 1;
        }

        $payload = str_pad(substr($userId, 0, 24), 24, chr(0)) . chr($finger) . chr($flag);
        return $this->execCommand(self::CMD_STARTENROLL, $payload) !== false;
    }

    public function startIdentify(): bool
    {
        return $this->execCommand(self::CMD_STARTVERIFY, '') !== false;
    }

    public function cancelCapture()
    {
        return $this->execCommand(self::CMD_CANCELCAPTURE) !== false;
    }

    public function writeLCD($rank, $text)
    {
        $rank = max(0, (int)$rank);
        $text = substr((string)$text, 0, 80);
        $payload = chr($rank % 256) . chr($rank >> 8) . chr(0) . ' ' . $text;

        return $this->execCommand(self::CMD_WRITE_LCD, $payload) !== false;
    }

    public function clearLCD()
    {
        return $this->execCommand(self::CMD_CLEAR_LCD) !== false;
    }

    public function refreshData()
    {
        return $this->execCommand(self::CMD_REFRESHDATA) !== false;
    }

    public function getAttendance()
    {
        $payload = $this->requestDataCommand(self::CMD_ATTLOG_RRQ, '');
        if (!is_string($payload) || strlen($payload) <= 2) {
            return false;
        }

        $attendance = [];
        $attendanceData = substr($payload, 2);

        while (strlen($attendanceData) > 40) {
            $u = unpack('H78', substr($attendanceData, 0, 39));
            if ($u === false) {
                break;
            }
            $hex = $u[1];
            $u1 = hexdec(substr($hex, 4, 2));
            $u2 = hexdec(substr($hex, 6, 2));
            $uid = $u1 + ($u2 * 256);
            $id = str_replace("\0", '', hex2bin(substr($hex, 8, 16)));
            $state = hexdec(substr($hex, 56, 2));
            $timestamp = $this->decodeTime(hexdec($this->reverseHex(substr($hex, 58, 8))));
            $attendance[] = [$uid, $id, $state, $timestamp];
            $attendanceData = substr($attendanceData, 40);
        }

        return $attendance;
    }

    public function clearAttendance()
    {
        return $this->execCommand(self::CMD_CLEAR_ATTLOG) !== false;
    }

    private function execCommand(int $command, string $commandString = '')
    {
        $frame = $this->sendAndReadFrame($command, $commandString);
        if ($frame === false) {
            return false;
        }

        return (int)$frame['command'] === self::CMD_ACK_OK ? $frame['payload'] : false;
    }

    private function requestDataCommand(int $command, string $commandString)
    {
        $frame = $this->sendAndReadFrame($command, $commandString);
        if ($frame === false) {
            return false;
        }

        if ((int)$frame['command'] === self::CMD_ACK_OK) {
            return $frame['payload'];
        }

        if ((int)$frame['command'] !== self::CMD_PREPARE_DATA) {
            return false;
        }

        $size = $this->prepareDataSize($frame['payload']);
        if ($size <= 0) {
            return false;
        }

        $data = '';
        while (strlen($data) < $size) {
            $nextFrame = $this->readFrame();
            if ($nextFrame === false) {
                return false;
            }

            if ((int)$nextFrame['command'] !== self::CMD_DATA) {
                return false;
            }

            $data .= $nextFrame['payload'];
        }

        $ackFrame = $this->readFrame();
        if ($ackFrame === false || (int)$ackFrame['command'] !== self::CMD_ACK_OK) {
            return false;
        }

        return substr($data, 0, $size);
    }

    private function sendAndReadFrame(int $command, string $commandString): array|false
    {
        if (!$this->sendCommandOnly($command, $commandString)) {
            return false;
        }

        return $this->readFrame();
    }

    private function sendBufferedData(string $data): bool
    {
        // Clear any previous device-side transfer buffer before allocating a
        // new one. Some firmware returns an empty ACK payload on success.
        $this->execCommand(self::CMD_FREE_DATA);

        if ($this->execCommand(self::CMD_PREPARE_DATA, pack('V', strlen($data))) === false) {
            return $this->fail('Unable to prepare the target device transfer buffer.');
        }

        $offset = 0;
        $length = strlen($data);
        while ($offset < $length) {
            $chunk = substr($data, $offset, 1024);
            if ($this->execCommand(self::CMD_DATA, $chunk) === false) {
                return $this->fail('Unable to send a buffered enrollment chunk to the target device.');
            }
            $offset += strlen($chunk);
        }

        return true;
    }

    private function sendCommandOnly(int $command, string $commandString): bool
    {
        if ($this->socket === null) {
            return $this->fail('The TCP ZKTeco socket is not connected.');
        }

        $packet = $this->wrapTcpPacket($this->createHeader($command, $commandString));
        $written = 0;
        $length = strlen($packet);

        while ($written < $length) {
            $bytes = @socket_write($this->socket, substr($packet, $written), $length - $written);
            if (!is_int($bytes) || $bytes <= 0) {
                $message = @socket_strerror(@socket_last_error($this->socket));
                return $this->fail('Failed to send a TCP packet to the ZKTeco device.' . ($message ? ' ' . $message : ''));
            }

            $written += $bytes;
        }

        return true;
    }

    private function readFrame(): array|false
    {
        if (!$this->fillReadBuffer(8)) {
            return false;
        }

        $header = unpack('vstart/vmarker/Vlength', substr($this->readBuffer, 0, 8));
        if ($header === false) {
            return $this->fail('Failed to unpack TCP frame header from the ZKTeco device.');
        }
        $frameLength = (int)($header['length'] ?? 0);

        if ((int)($header['start'] ?? 0) !== self::MACHINE_START || (int)($header['marker'] ?? 0) !== self::MACHINE_HEADER) {
            return $this->fail('Received an invalid TCP frame header from the ZKTeco device.');
        }

        if ($frameLength < 8) {
            return $this->fail('Received an incomplete TCP frame from the ZKTeco device.');
        }

        if (!$this->fillReadBuffer(8 + $frameLength)) {
            return false;
        }

        $frame = substr($this->readBuffer, 8, $frameLength);
        $this->readBuffer = substr($this->readBuffer, 8 + $frameLength);

        $zk = unpack('vcmd/vchecksum/vsession/vreply', substr($frame, 0, 8));
        if ($zk === false) {
            return $this->fail('Failed to unpack ZK frame data from the ZKTeco device.');
        }

        return [
            'command' => (int)($zk['cmd'] ?? 0),
            'checksum' => (int)($zk['checksum'] ?? 0),
            'session_id' => (int)($zk['session'] ?? 0),
            'reply_id' => (int)($zk['reply'] ?? 0),
            'payload' => substr($frame, 8),
            'raw' => $frame,
        ];
    }

    private function fillReadBuffer(int $requiredBytes): bool
    {
        if ($this->socket === null) {
            return $this->fail('The TCP ZKTeco socket is not connected.');
        }

        while (strlen($this->readBuffer) < $requiredBytes) {
            $chunk = '';
            if (function_exists('socket_clear_error')) {
                @socket_clear_error($this->socket);
            }

            $bytes = @socket_recv($this->socket, $chunk, max(8192, $requiredBytes - strlen($this->readBuffer)), 0);
            if (!is_int($bytes) || $bytes <= 0) {
                $message = @socket_strerror(@socket_last_error($this->socket));
                return $this->fail('Failed while reading from the ZKTeco TCP socket.' . ($message ? ' ' . $message : ''));
            }

            $this->readBuffer .= substr($chunk, 0, $bytes);
        }

        return true;
    }

    private function prepareDataSize(string $payload): int
    {
        if (strlen($payload) < 4) {
            return 0;
        }

        $data = unpack('Vsize', substr($payload, 0, 4));
        if ($data === false) {
            return 0;
        }
        return (int)($data['size'] ?? 0);
    }

    private function wrapTcpPacket(string $packet): string
    {
        return pack('vvV', self::MACHINE_START, self::MACHINE_HEADER, strlen($packet)) . $packet;
    }

    private function createHeader(int $command, string $commandString): string
    {
        $buf = pack('SSSS', $command, 0, $this->sessionId, $this->replyId) . $commandString;
        $rawBytes = unpack('C' . (8 + strlen($commandString)) . 'c', $buf) ?: [];
        $checksum = unpack('S', $this->checkSum($rawBytes));
        if (is_array($checksum)) {
            reset($checksum);
            $checksum = current($checksum);
        }

        $this->replyId += 1;
        if ($this->replyId >= self::USHRT_MAX) {
            $this->replyId -= self::USHRT_MAX;
        }

        return pack('SSSS', $command, (int)$checksum, $this->sessionId, $this->replyId) . $commandString;
    }

    private function checkSum(array $bytes): string
    {
        $length = count($bytes);
        $checksum = 0;
        $remaining = $length;
        $index = 1;

        while ($remaining > 1) {
            $u = unpack('S', pack('C2', $bytes['c' . $index] ?? 0, $bytes['c' . ($index + 1)] ?? 0));
            $checksum += (int)($u[1] ?? 0);
            if ($checksum > self::USHRT_MAX) {
                $checksum -= self::USHRT_MAX;
            }

            $remaining -= 2;
            $index += 2;
        }

        if ($remaining) {
            $checksum += $bytes['c' . $length];
        }

        while ($checksum > self::USHRT_MAX) {
            $checksum -= self::USHRT_MAX;
        }

        if ($checksum > 0) {
            $checksum = -$checksum;
        } else {
            $checksum = abs($checksum);
        }

        $checksum -= 1;
        while ($checksum < 0) {
            $checksum += self::USHRT_MAX;
        }

        return pack('S', $checksum);
    }

    private function makeCommKey(int $key, int $sessionId, int $ticks = 50): string
    {
        $k = 0;
        for ($i = 0; $i < 32; $i++) {
            if ($key & (1 << $i)) {
                $k = ($k << 1) | 1;
            } else {
                $k <<= 1;
            }
        }

        $k += $sessionId;
        $packed = pack('V', $k);
        $bytes = array_values(unpack('C4', $packed) ?: [0, 0, 0, 0]);
        $packed = pack(
            'C4',
            $bytes[0] ^ ord('Z'),
            $bytes[1] ^ ord('K'),
            $bytes[2] ^ ord('S'),
            $bytes[3] ^ ord('O')
        );

        $parts = array_values(unpack('v2', $packed) ?: [0, 0]);
        $packed = pack('v2', $parts[1], $parts[0]);
        $b = $ticks & 0xFF;
        $bytes = array_values(unpack('C4', $packed) ?: [0, 0, 0, 0]);

        return pack(
            'C4',
            $bytes[0] ^ $b,
            $bytes[1] ^ $b,
            $b,
            $bytes[3] ^ $b
        );
    }

    private function reverseHex(string $input): string
    {
        $output = '';
        for ($i = strlen($input) - 2; $i >= 0; $i -= 2) {
            $output .= substr($input, $i, 2);
        }

        return $output;
    }

    private function encodeTime(string $time): int
    {
        $str = str_replace([':', ' '], ['-', '-'], $time);
        $arr = explode('-', $str);
        $year = ((int)($arr[0] ?? 0));
        $month = ((int)ltrim((string)($arr[1] ?? '0'), '0'));
        $day = ((int)ltrim((string)($arr[2] ?? '0'), '0'));
        $hour = ((int)ltrim((string)($arr[3] ?? '0'), '0'));
        $minute = ((int)ltrim((string)($arr[4] ?? '0'), '0'));
        $second = ((int)ltrim((string)($arr[5] ?? '0'), '0'));

        return (($year % 100) * 12 * 31 + (($month - 1) * 31) + $day - 1) * (24 * 60 * 60)
            + ($hour * 60 + $minute) * 60
            + $second;
    }

    private function decodeTime(int $data): string
    {
        $second = $data % 60;
        $data = (int)($data / 60);
        $minute = $data % 60;
        $data = (int)($data / 60);
        $hour = $data % 24;
        $data = (int)($data / 24);
        $day = $data % 31 + 1;
        $data = (int)($data / 31);
        $month = $data % 12 + 1;
        $data = (int)($data / 12);
        $year = (int)floor($data + 2000);

        return date('Y-m-d H:i:s', strtotime($year . '-' . $month . '-' . $day . ' ' . $hour . ':' . $minute . ':' . $second));
    }

    private function fail(string $message): bool
    {
        $this->lastErrorMessage = trim($message);
        return false;
    }
}
