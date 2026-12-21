<?php
namespace VnServer\Modules\Pterodactyl;

/** Short, read-only Wings log snapshots for PHP hosts without persistent WebSocket workers. */
final class ConsoleStream
{
    public static function read(string $origin, array $grant, string $id, ?string $node = null): array
    {
        $url = parse_url($grant['socket'] ?? '');
        $host = $url['host'] ?? '';
        $path = $url['path'] ?? '';
        $secure = ($url['scheme'] ?? '') === 'wss';
        $port = $url['port'] ?? ($secure ? 443 : 80);
        if (!$host || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || (strcasecmp($host, parse_url($origin, PHP_URL_HOST)) !== 0 && $host !== $node)
            || (!$secure && ($url['scheme'] ?? '') !== 'ws') || empty($grant['token'])
            || !preg_match('~^/api/servers/([a-f0-9-]{36})/ws$~iD', $path, $match)
            || !str_starts_with($match[1], $id)) {
            throw new \RuntimeException('Unverified Wings endpoint');
        }
        $stream = @stream_socket_client(($secure ? 'tls' : 'tcp') . "://$host:$port", $errno, $error, 3);
        if (!$stream) throw new \RuntimeException('Wings unavailable');
        try {
            stream_set_timeout($stream, 2);
            $key = base64_encode(random_bytes(16));
            $origin = preg_replace('~^(http://[^/:]+):80$|^(https://[^/:]+):443$~', '$1$2', $origin);
            fwrite($stream, "GET $path HTTP/1.1\r\nHost: $host:$port\r\nOrigin: $origin\r\n"
                . "Upgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Version: 13\r\nSec-WebSocket-Key: $key\r\n\r\n");
            $response = stream_get_line($stream, 8192, "\r\n\r\n");
            $accept = base64_encode(sha1($key . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true));
            if (!$response || !str_starts_with($response, 'HTTP/1.1 101 ')
                || !preg_match('/^Sec-WebSocket-Accept:\s*(\S+)/mi', $response, $m) || $m[1] !== $accept) {
                throw new \RuntimeException('Wings rejected upgrade');
            }
            self::send($stream, 'auth', [$grant['token']]);
            $lines = [];
            $authenticated = false;
            $end = microtime(true) + 3;
            $remaining = 524288;
            while ($remaining > 0 && microtime(true) < $end) {
                $head = stream_get_contents($stream, 2);
                if (!$head || strlen($head) !== 2) break;
                $opcode = ord($head[0]) & 15;
                $length = ord($head[1]);
                if ($length > 127 || $opcode === 8) break;
                if ($length === 126) $length = unpack('n', stream_get_contents($stream, 2))[1];
                elseif ($length === 127) $length = unpack('J', stream_get_contents($stream, 8))[1];
                if ($length < 0 || $length > $remaining) break;
                $remaining -= $length + 2;
                $contents = stream_get_contents($stream, $length);
                if ($opcode !== 1) continue;
                $packet = json_decode($contents, true);
                $event = $packet['event'] ?? '';
                if ($event === 'auth success' && !$authenticated) {
                    $authenticated = true;
                    self::send($stream, 'send logs', []);
                    stream_set_timeout($stream, 0, 500000);
                } elseif ($authenticated && in_array($event, ['console output', 'daemon message', 'install output'], true)) {
                    foreach ($packet['args'] ?? [] as $line) {
                        if (is_string($line)) $lines[] = $line;
                    }
                    stream_set_timeout($stream, 0, 120000);
                }
            }
            if (!$authenticated) throw new \RuntimeException('Wings authentication failed');
            return array_slice($lines, -300);
        } finally {
            fclose($stream);
        }
    }

    private static function send($stream, string $event, array $args): void
    {
        $data = json_encode(compact('event', 'args'), JSON_THROW_ON_ERROR);
        $size = strlen($data);
        if ($size > 65535) throw new \RuntimeException('Oversized frame');
        $mask = random_bytes(4);
        $header = $size < 126 ? chr(128 | $size) : "\xfe" . pack('n', $size);
        fwrite($stream, "\x81" . $header . $mask . ($data ^ str_repeat($mask, (int)ceil($size / 4))));
    }
}
