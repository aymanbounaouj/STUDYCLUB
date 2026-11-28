<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/recovery-verification.php';
try {
    if (count($argv) !== 3) { throw new RuntimeException('Arguments required.'); }
    if (!is_file($argv[1]) || !is_readable($argv[1]) || filesize($argv[1]) > 16000000) { throw new RuntimeException('Invalid manifest.'); }
    $manifest = @file_get_contents($argv[1]);
    if ($manifest === false || strlen($manifest) > 16000000) { throw new RuntimeException('Invalid manifest.'); }
    $data = json_decode($manifest, true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($data) || ($data['version'] ?? null) !== 1 || !is_array($data['files'] ?? null)) {
        throw new RuntimeException('Invalid manifest.');
    }
    $count = verify_recovery_files($argv[2], $data['files']);
    echo "INTEGRITY MATCH: $count files. RESTORATION NOT VERIFIED.\n";
} catch (Throwable $error) {
    // Never print artifact paths, contents, hashes or credentials on failure.
    fwrite(STDERR, "VERIFICATION FAILED: check approved manifest, root and immutable file bytes.\n");
    exit(1);
}
