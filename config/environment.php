<?php
declare(strict_types=1);

function studyclub_environment(): array
{
    static $environment = null;

    if (is_array($environment)) {
        return $environment;
    }

    $environmentFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';

    if (!is_readable($environmentFile)) {
        throw new RuntimeException('Missing local environment file. Copy .env.example to .env and configure it.');
    }

    $lines = file($environmentFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($lines === false) {
        throw new RuntimeException('Unable to read the local environment file.');
    }

    $environment = [];

    foreach ($lines as $lineNumber => $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (!str_contains($line, '=')) {
            throw new RuntimeException('Invalid environment entry on line ' . ($lineNumber + 1) . '.');
        }

        [$key, $value] = array_map('trim', explode('=', $line, 2));

        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
            throw new RuntimeException('Invalid environment key on line ' . ($lineNumber + 1) . '.');
        }

        $environment[$key] = $value;
    }

    return $environment;
}

function studyclub_environment_value(string $key, ?string $default = null): string
{
    $processValue = getenv($key);

    if ($processValue !== false) {
        return $processValue;
    }

    $environment = studyclub_environment();

    if (array_key_exists($key, $environment)) {
        return $environment[$key];
    }

    if ($default !== null) {
        return $default;
    }

    throw new RuntimeException('Missing required environment key: ' . $key);
}

function studyclub_fresh_installation(): bool
{
    // Read only the installation's private file. CLI or web-server overrides
    // cannot activate features on the original installation.
    $setting = is_readable(dirname(__DIR__) . '/.env')
        ? (studyclub_environment()['STUDYCLUB_EDITION'] ?? '')
        : '';
    if ($setting !== '' && $setting !== 'fresh-v1') {
        throw new RuntimeException('Unknown STUDYCLUB_EDITION.');
    }
    return $setting === 'fresh-v1';
}
