<?php
declare(strict_types=1);

/** Inventory only: never copies, archives, exports, or reads excluded files. */
function release_inventory(string $root, array $paths): array
{
    $base = realpath($root);
    if ($base === false || $paths === []) { throw new RuntimeException('Invalid release root or empty allowlist.'); }
    $result = [];
    $seen = [];
    foreach ($paths as $path) {
        if (!is_string($path) || !preg_match('~^[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)*$~D', $path)
            || preg_match('~(?:^|/)(?:\.{1,2}|\.git|\.env|storage|vendor|node_modules|tests|sql|test-results|playwright-report)(?:/|$)~i', $path)
            || preg_match('~(?:credential|secret|backup|dump)|\.(?:log|bak|zip|gz|pem|key|p12|sqlite)$~i', $path)) {
            throw new RuntimeException('Forbidden release entry.');
        }
        $key = strtolower($path);
        if (isset($seen[$key])) { throw new RuntimeException('Duplicate release entry.'); }
        $seen[$key] = true;
        $resolved = realpath($base . '/' . $path);
        if ($resolved === false || !is_file($resolved)
            || !str_starts_with(strtolower(str_replace('\\', '/', $resolved)), strtolower(str_replace('\\', '/', $base)) . '/')) {
            throw new RuntimeException('Missing or escaped release file.');
        }
        // Disallow symlinks at every component, including links contained within the root.
        $cursor = $base;
        foreach (explode('/', $path) as $part) {
            $cursor .= '/' . $part;
            if (is_link($cursor)) { throw new RuntimeException('Linked release file.'); }
        }
        $bytes = file_get_contents($resolved);
        if ($bytes === false) { throw new RuntimeException('Unreadable release file.'); }
        if ($path === '.env.example') {
            $entries = [];
            foreach (preg_split('/\r?\n/', $bytes) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) { continue; }
                if (!str_contains($line, '=')) { throw new RuntimeException('Malformed environment example.'); }
                [$name, $value] = array_map('trim', explode('=', $line, 2));
                if (array_key_exists($name, $entries)) { throw new RuntimeException('Duplicate environment example key.'); }
                $entries[$name] = $value;
            }
            if (($entries['DB_PASS'] ?? '') !== 'your_database_password'
                || ($entries['RATE_LIMIT_KEY'] ?? '') !== 'replace_with_a_random_secret_of_at_least_32_characters') {
                throw new RuntimeException('Environment example must contain placeholders only.');
            }
        }
        if (preg_match('/-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----|gh[pousr]_[A-Za-z0-9]{30,}|AKIA[0-9A-Z]{16}/i', $bytes)) {
            throw new RuntimeException('Sensitive-content marker in release entry.');
        }
        $result[] = ['path' => $path, 'bytes' => strlen($bytes), 'sha256' => hash('sha256', $bytes)];
    }
    return $result;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
    try {
        $root = dirname(__DIR__);
        $paths = json_decode((string)file_get_contents($root . '/release-files.json'), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($paths)) { throw new RuntimeException('Invalid allowlist.'); }
        $files = release_inventory($root, $paths);
        echo json_encode(['mode' => 'read-only inventory; not a distribution approval', 'files' => $files], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
    } catch (Throwable) {
        fwrite(STDERR, "Release inventory rejected: inspect allowlist, containment and sensitive-content rules privately.\n");
        exit(1);
    }
}
