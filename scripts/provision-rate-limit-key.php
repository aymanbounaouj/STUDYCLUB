<?php
declare(strict_types=1);

$environmentPath = dirname(__DIR__) . '/.env';

if (!is_readable($environmentPath)) {
    throw new RuntimeException('The local .env file is unavailable.');
}

$contents = file_get_contents($environmentPath);

if ($contents === false) {
    throw new RuntimeException('Unable to read the local .env file.');
}

if (preg_match('/^RATE_LIMIT_KEY=(.{32,})$/m', $contents, $match) === 1
    && !str_contains($match[1], 'replace_')) {
    fwrite(STDOUT, "RATE_LIMIT_KEY is already provisioned.\n");
    exit(0);
}

$entry = 'RATE_LIMIT_KEY=' . bin2hex(random_bytes(32));
$updated = preg_match('/^RATE_LIMIT_KEY=.*$/m', $contents) === 1
    ? preg_replace('/^RATE_LIMIT_KEY=.*$/m', $entry, $contents)
    : rtrim($contents) . PHP_EOL . $entry . PHP_EOL;

if (!is_string($updated)) {
    throw new RuntimeException('Unable to prepare the local environment update.');
}

$temporaryPath = $environmentPath . '.tmp';

if (file_put_contents($temporaryPath, $updated, LOCK_EX) !== strlen($updated)) {
    @unlink($temporaryPath);
    throw new RuntimeException('Unable to write the local environment update.');
}

if (!rename($temporaryPath, $environmentPath)) {
    @unlink($temporaryPath);
    throw new RuntimeException('Unable to install the local environment update.');
}

fwrite(STDOUT, "RATE_LIMIT_KEY provisioned without displaying its value.\n");
