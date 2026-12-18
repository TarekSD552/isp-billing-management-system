<?php

namespace App\Services\MikroTik;

use Illuminate\Support\Facades\Cache;

class RouterOSClient
{
    /**
     * Socket resource.
     *
     * @var resource|null
     */
    protected $socket = null;

    protected bool $connected = false;

    protected int $timeout = 2;

    protected ?string $lastError = null;

    public function __construct(int $timeout = 2)
    {
        $this->timeout = $timeout;
    }

    /**
     * Connect to RouterOS device.
     */
    public function connect(string $host, int $port = 8728, bool $ssl = false): bool
    {
        $this->disconnect();
        $this->lastError = null;

        // Resolve IPv4 if hostname provided to eliminate DNS latency inside stream_socket_client
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $resolvedHost = $host;
        } else {
            $dnsKey = 'mikrotik_dns_resolve_'.md5($host);
            $resolvedHost = Cache::remember($dnsKey, 300, function () use ($host) {
                return @gethostbyname($host);
            });
        }

        $target = ($ssl ? 'ssl://' : 'tcp://').$resolvedHost.':'.$port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'peer_name' => $host,
            ],
        ]);

        $errno = 0;
        $errstr = '';

        try {
            $socket = @stream_socket_client(
                $target,
                $errno,
                $errstr,
                (float) $this->timeout,
                STREAM_CLIENT_CONNECT,
                $context
            );

            if (! $socket) {
                $this->lastError = "Connection failed to {$host}:{$port} - [{$errno}] {$errstr}";

                return false;
            }

            stream_set_timeout($socket, $this->timeout);
            $this->socket = $socket;
            $this->connected = true;

            return true;
        } catch (\Throwable $e) {
            $this->lastError = 'Socket error: '.$e->getMessage();

            return false;
        }
    }

    /**
     * Login to RouterOS using RouterOS v6.43+ / v7 protocol or fallback to challenge-response.
     */
    public function login(string $username, string $password): bool
    {
        if (! $this->connected || ! $this->socket) {
            $this->lastError = 'Not connected to router socket.';

            return false;
        }

        try {
            // Modern RouterOS (v6.43+ & v7) login
            $res = $this->comm('/login', [
                '=name='.$username,
                '=password='.$password,
            ]);

            if (isset($res['!done'])) {
                return true;
            }

            // Legacy RouterOS (pre-6.43) challenge-response login
            if (isset($res['!trap']) && isset($res['=ret'])) {
                $challenge = $res['=ret'];
                $response = '00'.md5(chr(0).$password.pack('H*', $challenge));

                $res2 = $this->comm('/login', [
                    '=name='.$username,
                    '=response='.$response,
                ]);

                if (isset($res2['!done'])) {
                    return true;
                }
            }

            $errMsg = $res['!trap'][0]['message'] ?? 'Authentication rejected by router.';
            $this->lastError = "Login failed: {$errMsg}";

            return false;
        } catch (\Throwable $e) {
            $this->lastError = 'Authentication exception: '.$e->getMessage();

            return false;
        }
    }

    /**
     * Send a command with parameters and read the full response.
     */
    public function comm(string $command, array $params = []): array
    {
        if (! $this->connected || ! $this->socket) {
            return ['!trap' => [['message' => $this->lastError ?: 'No active connection']]];
        }

        try {
            $this->writeWord($command);
            foreach ($params as $param) {
                $this->writeWord((string) $param);
            }
            $this->writeWord(''); // End of sentence

            return $this->readResponse();
        } catch (\Throwable $e) {
            $this->lastError = 'Communication failure: '.$e->getMessage();

            return ['!trap' => [['message' => $this->lastError]]];
        }
    }

    /**
     * Read the full response sentences until !done or !trap.
     */
    protected function readResponse(): array
    {
        $response = [];
        $currentRe = [];

        while (true) {
            $sentence = $this->readSentence();
            if (empty($sentence)) {
                break;
            }

            $replyType = $sentence[0] ?? '';

            if ($replyType === '!re') {
                $item = [];
                for ($i = 1; $i < count($sentence); $i++) {
                    $word = $sentence[$i];
                    if (str_starts_with($word, '=')) {
                        $parts = explode('=', substr($word, 1), 2);
                        $item[$parts[0]] = $parts[1] ?? '';
                    }
                }
                $currentRe[] = $item;
            } elseif ($replyType === '!done') {
                $response['!done'] = true;
                if (! empty($currentRe)) {
                    $response['data'] = $currentRe;
                }
                for ($i = 1; $i < count($sentence); $i++) {
                    $word = $sentence[$i];
                    if (str_starts_with($word, '=')) {
                        $parts = explode('=', substr($word, 1), 2);
                        $response['='.$parts[0]] = $parts[1] ?? '';
                    }
                }
                break;
            } elseif ($replyType === '!trap') {
                $trap = [];
                for ($i = 1; $i < count($sentence); $i++) {
                    $word = $sentence[$i];
                    if (str_starts_with($word, '=')) {
                        $parts = explode('=', substr($word, 1), 2);
                        $trap[$parts[0]] = $parts[1] ?? '';
                    }
                }
                $response['!trap'][] = $trap;
                break;
            } elseif ($replyType === '!fatal') {
                $this->connected = false;
                $this->lastError = 'Fatal RouterOS API error received.';
                $response['!fatal'] = true;
                break;
            }
        }

        return $response;
    }

    /**
     * Write length-encoded word.
     */
    protected function writeWord(string $word): void
    {
        $len = strlen($word);

        if ($len < 0x80) {
            fwrite($this->socket, chr($len));
        } elseif ($len < 0x4000) {
            $len |= 0x8000;
            fwrite($this->socket, chr(($len >> 8) & 0xFF).chr($len & 0xFF));
        } elseif ($len < 0x200000) {
            $len |= 0xC00000;
            fwrite($this->socket, chr(($len >> 16) & 0xFF).chr(($len >> 8) & 0xFF).chr($len & 0xFF));
        } elseif ($len < 0x10000000) {
            $len |= 0xE0000000;
            fwrite($this->socket, chr(($len >> 24) & 0xFF).chr(($len >> 16) & 0xFF).chr(($len >> 8) & 0xFF).chr($len & 0xFF));
        } else {
            fwrite($this->socket, chr(0xF0).chr(($len >> 24) & 0xFF).chr(($len >> 16) & 0xFF).chr(($len >> 8) & 0xFF).chr($len & 0xFF));
        }

        fwrite($this->socket, $word);
    }

    /**
     * Read a single sentence (array of words).
     */
    protected function readSentence(): array
    {
        $sentence = [];
        while (true) {
            $word = $this->readWord();
            if ($word === '') {
                break;
            }
            $sentence[] = $word;
        }

        return $sentence;
    }

    /**
     * Read length-encoded word.
     */
    protected function readWord(): string
    {
        if (! $this->socket || feof($this->socket)) {
            return '';
        }

        $byte = ord(fread($this->socket, 1));
        $len = 0;

        if ($byte < 0x80) {
            $len = $byte;
        } elseif ($byte < 0xC0) {
            $len = (($byte & 0x3F) << 8) + ord(fread($this->socket, 1));
        } elseif ($byte < 0xE0) {
            $len = (($byte & 0x1F) << 16) + (ord(fread($this->socket, 1)) << 8) + ord(fread($this->socket, 1));
        } elseif ($byte < 0xF0) {
            $len = (($byte & 0x0F) << 24) + (ord(fread($this->socket, 1)) << 16) + (ord(fread($this->socket, 1)) << 8) + ord(fread($this->socket, 1));
        } elseif ($byte === 0xF0) {
            $len = (ord(fread($this->socket, 1)) << 24) + (ord(fread($this->socket, 1)) << 16) + (ord(fread($this->socket, 1)) << 8) + ord(fread($this->socket, 1));
        }

        if ($len === 0) {
            return '';
        }

        $word = '';
        $remaining = $len;
        while ($remaining > 0 && ! feof($this->socket)) {
            $chunk = fread($this->socket, min($remaining, 4096));
            if ($chunk === false || $chunk === '') {
                break;
            }
            $word .= $chunk;
            $remaining -= strlen($chunk);
        }

        return $word;
    }

    /**
     * Close connection cleanly by sending /quit to RouterOS if connected.
     */
    public function disconnect(): void
    {
        if ($this->socket && is_resource($this->socket)) {
            if ($this->connected) {
                try {
                    $this->writeWord('/quit');
                    $this->writeWord('');
                } catch (\Throwable) {
                    // Suppress teardown write failure if socket closed prematurely
                }
            }
            @fclose($this->socket);
        }
        $this->socket = null;
        $this->connected = false;
    }

    public function isConnected(): bool
    {
        if (! $this->connected || ! $this->socket) {
            return false;
        }

        // Probe real socket liveness: detect silently closed connections
        // (e.g., server-side timeout, firewall RST, NAT expiry) before
        // returning the cached client to callers.
        if (! is_resource($this->socket) || feof($this->socket)) {
            $this->connected = false;
            $this->socket = null;

            return false;
        }

        $meta = @stream_get_meta_data($this->socket);
        if (! $meta || ! empty($meta['timed_out']) || ! empty($meta['eof'])) {
            $this->connected = false;
            $this->socket = null;

            return false;
        }

        return true;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function __destruct()
    {
        $this->disconnect();
    }
}
