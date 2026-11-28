<?php
declare(strict_types=1);

final class RateLimitStorageException extends RuntimeException
{
}

final class LoginRateLimiter
{
    private string $key;
    private string $storageDirectory;
    private int $windowSeconds;
    private int $lockSeconds;
    private int $identifierLimit;
    private int $ipLimit;

    public function __construct(?array $config = null)
    {
        $config ??= require dirname(__DIR__) . '/config/security.php';
        $this->key = (string) ($config['rate_limit_key'] ?? '');
        $this->storageDirectory = rtrim((string) ($config['storage_directory'] ?? ''), '\\/');
        $this->windowSeconds = (int) ($config['window_seconds'] ?? 600);
        $this->lockSeconds = (int) ($config['lock_seconds'] ?? 900);
        $this->identifierLimit = (int) ($config['identifier_limit'] ?? 5);
        $this->ipLimit = (int) ($config['ip_limit'] ?? 20);

        if (strlen($this->key) < 32 || $this->storageDirectory === ''
            || $this->windowSeconds < 1 || $this->lockSeconds < 1
            || $this->identifierLimit < 1 || $this->ipLimit < 1) {
            throw new RateLimitStorageException('Login rate limiter configuration is invalid.');
        }

        if (!is_dir($this->storageDirectory)
            && !@mkdir($this->storageDirectory, 0700, true)
            && !is_dir($this->storageDirectory)) {
            throw new RateLimitStorageException('Login rate limiter storage is unavailable.');
        }

        @chmod($this->storageDirectory, 0700);
    }

    public function withAttemptLock(string $ipAddress, callable $attempt): mixed
    {
        // Hold admission through verification/accounting so parallel sessions cannot
        // all pass a stale threshold check. Bucket locks remain independent.
        $digest = hash_hmac('sha256', 'admission' . "\0" . $this->normalizeIp($ipAddress), $this->key);
        $handle = @fopen($this->storageDirectory . '/admission-' . $digest . '.lock', 'c+b');
        if ($handle === false) {
            throw new RateLimitStorageException('Login admission storage is unavailable.');
        }
        @chmod($this->storageDirectory . '/admission-' . $digest . '.lock', 0600);
        try {
            $this->acquireLock($handle, 'Unable to serialize login admission.');
            return $attempt();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function check(string $email, string $ipAddress, ?int $now = null): array
    {
        $now ??= time();
        $ip = $this->readBucket($this->ipPath($ipAddress), $now);
        $identifierPath = $this->identifierPath($email, $ipAddress);
        // Do not create unlimited identifier files for new emails on an already blocked IP.
        $identifier = $ip['locked_until'] > $now && !is_file($identifierPath)
            ? ['attempts' => [], 'locked_until' => 0]
            : $this->readBucket($identifierPath, $now);
        $retryAfter = max(
            max(0, $identifier['locked_until'] - $now),
            max(0, $ip['locked_until'] - $now)
        );

        return [
            'blocked' => $retryAfter > 0,
            'retry_after' => $retryAfter,
            'identifier_attempts' => count($identifier['attempts']),
            'ip_attempts' => count($ip['attempts']),
        ];
    }

    public function recordFailure(string $email, string $ipAddress, ?int $now = null): void
    {
        $now ??= time();
        $this->mutateBucket(
            $this->identifierPath($email, $ipAddress),
            $now,
            function (array $state) use ($now): array {
                $state['attempts'][] = $now;

                if (count($state['attempts']) >= $this->identifierLimit) {
                    $state['locked_until'] = max($state['locked_until'], $now + $this->lockSeconds);
                }

                return $state;
            }
        );
        $this->mutateBucket(
            $this->ipPath($ipAddress),
            $now,
            function (array $state) use ($now): array {
                $state['attempts'][] = $now;

                if (count($state['attempts']) >= $this->ipLimit) {
                    $state['locked_until'] = max($state['locked_until'], $now + $this->lockSeconds);
                }

                return $state;
            }
        );
    }

    public function recordSuccess(string $email, string $ipAddress, ?int $now = null): void
    {
        $this->resetPath($this->identifierPath($email, $ipAddress), $now ?? time());
    }

    public function resetIdentifier(string $email, string $ipAddress, ?int $now = null): void
    {
        $this->resetPath($this->identifierPath($email, $ipAddress), $now ?? time());
    }

    public function resetIp(string $ipAddress, ?int $now = null): void
    {
        $this->resetPath($this->ipPath($ipAddress), $now ?? time());
    }

    public function cleanupExpired(?int $now = null): int
    {
        $now ??= time();
        $removed = 0;
        $files = glob($this->storageDirectory . '/*.json');

        if ($files === false) {
            throw new RateLimitStorageException('Unable to enumerate login rate limiter storage.');
        }

        foreach ($files as $path) {
            if (preg_match('/^(?:identifier|ip)-[a-f0-9]{64}\.json$/', basename($path)) !== 1) {
                continue;
            }

            $removed += $this->withBucketLock($path, function () use ($path, $now): int {
                $state = $this->mutateBucket($path, $now, static fn (array $state): array => $state, true);
                return $state['attempts'] === [] && $state['locked_until'] === 0 && @unlink($path) ? 1 : 0;
            });
        }

        return $removed;
    }

    public function aggregate(?int $now = null): array
    {
        $now ??= time();
        $result = ['bucket_files' => 0, 'active_attempts' => 0, 'active_locks' => 0];
        $files = glob($this->storageDirectory . '/*.json');

        if ($files === false) {
            throw new RateLimitStorageException('Unable to enumerate login rate limiter storage.');
        }

        foreach ($files as $path) {
            if (preg_match('/^(?:identifier|ip)-[a-f0-9]{64}\.json$/', basename($path)) !== 1) {
                continue;
            }

            $state = $this->readBucket($path, $now);
            $result['bucket_files']++;
            $result['active_attempts'] += count($state['attempts']);
            $result['active_locks'] += $state['locked_until'] > $now ? 1 : 0;
        }

        return $result;
    }

    private function identifierPath(string $email, string $ipAddress): string
    {
        $normalizedEmail = strtolower(trim($email));
        $normalizedIp = $this->normalizeIp($ipAddress);
        $digest = hash_hmac('sha256', "identifier\0{$normalizedEmail}\0{$normalizedIp}", $this->key);

        return $this->storageDirectory . '/identifier-' . $digest . '.json';
    }

    private function ipPath(string $ipAddress): string
    {
        $normalizedIp = $this->normalizeIp($ipAddress);
        $digest = hash_hmac('sha256', "ip\0{$normalizedIp}", $this->key);

        return $this->storageDirectory . '/ip-' . $digest . '.json';
    }

    private function normalizeIp(string $ipAddress): string
    {
        $normalized = strtolower(trim($ipAddress));

        if (filter_var($normalized, FILTER_VALIDATE_IP) === false) {
            throw new RateLimitStorageException('The request address is invalid.');
        }

        return $normalized;
    }

    private function readBucket(string $path, int $now): array
    {
        return $this->mutateBucket($path, $now, static fn (array $state): array => $state);
    }

    private function resetPath(string $path, int $now): void
    {
        $this->mutateBucket(
            $path,
            $now,
            static fn (array $state): array => ['attempts' => [], 'locked_until' => 0]
        );
    }

    private function acquireLock($handle, string $message): void
    {
        // Bound worker occupancy even when another process stalls while holding a lock.
        $deadline = hrtime(true) + 2_000_000_000;
        do {
            if (flock($handle, LOCK_EX | LOCK_NB)) {
                return;
            }
            usleep(10_000);
        } while (hrtime(true) < $deadline);
        throw new RateLimitStorageException($message);
    }

    private function withBucketLock(string $path, callable $operation): mixed
    {
        // Keep a stable lock inode when maintenance removes/recreates the JSON file.
        $handle = @fopen($path . '.lock', 'c+b');
        if ($handle === false) {
            throw new RateLimitStorageException('Unable to open login bucket lock.');
        }
        @chmod($path . '.lock', 0600);
        try {
            $this->acquireLock($handle, 'Login bucket lock timed out.');
            return $operation();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function mutateBucket(string $path, int $now, callable $mutation, bool $alreadyLocked = false): array
    {
        if (!$alreadyLocked) {
            return $this->withBucketLock($path, fn (): array => $this->mutateBucket($path, $now, $mutation, true));
        }
        $handle = @fopen($path, 'c+b');

        if ($handle === false) {
            throw new RateLimitStorageException('Unable to open login rate limiter storage.');
        }

        @chmod($path, 0600);

        try {
            $this->acquireLock($handle, 'Unable to lock login rate limiter storage.');
            rewind($handle);
            $contents = stream_get_contents($handle);

            if ($contents === false) {
                throw new RateLimitStorageException('Unable to read login rate limiter storage.');
            }

            $state = $contents === '' ? ['attempts' => [], 'locked_until' => 0] : json_decode($contents, true);

            if (!is_array($state) || !is_array($state['attempts'] ?? null)
                || !is_int($state['locked_until'] ?? null)) {
                throw new RateLimitStorageException('Login rate limiter storage is corrupt.');
            }

            foreach ($state['attempts'] as $attempt) {
                if (!is_int($attempt)) {
                    throw new RateLimitStorageException('Login rate limiter storage is corrupt.');
                }
            }

            $windowStart = $now - $this->windowSeconds;
            $state['attempts'] = array_values(array_filter(
                $state['attempts'],
                static fn (int $attempt): bool => $attempt >= $windowStart && $attempt <= $now
            ));

            if ($state['locked_until'] <= $now) {
                $state['locked_until'] = 0;
            }

            $state = $mutation($state);
            $encoded = json_encode($state, JSON_THROW_ON_ERROR);

            rewind($handle);

            if (!ftruncate($handle, 0) || fwrite($handle, $encoded) !== strlen($encoded) || !fflush($handle)) {
                throw new RateLimitStorageException('Unable to update login rate limiter storage.');
            }

            return $state;
        } catch (JsonException $exception) {
            throw new RateLimitStorageException('Unable to encode login rate limiter storage.', 0, $exception);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
