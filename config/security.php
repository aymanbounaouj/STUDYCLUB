<?php
declare(strict_types=1);

require_once __DIR__ . '/environment.php';

$rateLimitKey = studyclub_environment_value('RATE_LIMIT_KEY');

if (strlen($rateLimitKey) < 32 || str_contains($rateLimitKey, 'replace_')) {
    throw new RuntimeException('RATE_LIMIT_KEY must be a locally generated secret of at least 32 characters.');
}

return [
    'rate_limit_key' => $rateLimitKey,
    'storage_directory' => dirname(__DIR__) . '/storage/security/login-rate-limit',
    'window_seconds' => 600,
    'lock_seconds' => 900,
    'identifier_limit' => 5,
    'ip_limit' => 20,
];
