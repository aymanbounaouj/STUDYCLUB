<?php
declare(strict_types=1);

/** Read-only integrity check. A matching manifest proves bytes, never recoverability. */
function verify_recovery_files(string $root, array $entries): int
{
    $base = realpath($root);
    if ($base === false || !is_dir($base) || !$entries || count($entries) > 100000) {
        throw new RuntimeException('Invalid verification root or manifest.');
    }
    $seen = [];
    foreach ($entries as $entry) {
        if (!is_array($entry) || !is_string($entry['path'] ?? null)
            || !is_int($entry['bytes'] ?? null) || $entry['bytes'] < 0
            || !is_string($entry['sha256'] ?? null)
            || preg_match('/^[a-f0-9]{64}$/D', $entry['sha256']) !== 1) {
            throw new RuntimeException('Invalid manifest entry.');
        }
        $relative = $entry['path'];
        if ($relative === '' || preg_match('~(^[/\\\\]|[:\x00]|(^|[/\\\\])\.\.?([/\\\\]|$))~', $relative)
            || isset($seen[strtolower(str_replace('\\', '/', $relative))])) {
            throw new RuntimeException('Unsafe or duplicate manifest path.');
        }
        $seen[strtolower(str_replace('\\', '/', $relative))] = true;
        $path = realpath($base . DIRECTORY_SEPARATOR . $relative);
        $prefix = $base . DIRECTORY_SEPARATOR;
        $inside = $path !== false && (PHP_OS_FAMILY === 'Windows'
            ? strncasecmp($path, $prefix, strlen($prefix)) === 0
            : str_starts_with($path, $prefix));
        if (!$inside || !is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Manifest file unavailable or outside root.');
        }
        clearstatcache(true, $path);
        $before = stat($path);
        $digest = hash_file('sha256', $path);
        clearstatcache(true, $path);
        $after = stat($path);
        if (!$before || !$after || $before['size'] !== $entry['bytes']
            || $before !== $after || !is_string($digest) || !hash_equals($entry['sha256'], $digest)) {
            throw new RuntimeException('Integrity mismatch or file changed during verification.');
        }
    }
    return count($entries);
}
