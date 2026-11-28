<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/rate-limiter.php';

$arguments = array_slice($argv, 1);
$command = $arguments[0] ?? '';
$limiter = new LoginRateLimiter();

if ($command === '--stats' && count($arguments) === 1) {
    $stats = $limiter->aggregate();
    fwrite(STDOUT, sprintf(
        "Bucket files: %d\nActive attempts: %d\nActive locks: %d\n",
        $stats['bucket_files'],
        $stats['active_attempts'],
        $stats['active_locks']
    ));
    exit(0);
}

if ($command === '--cleanup' && count($arguments) === 1) {
    fwrite(STDOUT, 'Expired buckets removed: ' . $limiter->cleanupExpired() . PHP_EOL);
    exit(0);
}

if ($command === '--reset-test-bucket' && count($arguments) === 3) {
    $email = str_starts_with($arguments[1], '--email=') ? substr($arguments[1], 8) : '';
    $ip = str_starts_with($arguments[2], '--ip=') ? substr($arguments[2], 5) : '';

    if (!str_ends_with(strtolower($email), '@test.local') || filter_var($ip, FILTER_VALIDATE_IP) === false) {
        throw new InvalidArgumentException('Only an explicit @test.local identifier and valid IP may be reset.');
    }

    $limiter->resetIdentifier($email, $ip);
    $limiter->resetIp($ip);
    fwrite(STDOUT, "The isolated test buckets were reset.\n");
    exit(0);
}

throw new InvalidArgumentException(
    'Usage: php scripts/rate-limit-maintenance.php --stats|--cleanup|'
    . '--reset-test-bucket --email=<account@test.local> --ip=<address>'
);
