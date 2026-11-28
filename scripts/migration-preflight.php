<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc !== 3 || $argv[1] !== '--approved-disposable') {
    fwrite(STDERR, "Explicit disposable target approval required.\n");
    exit(77);
}

require_once __DIR__.'/../config/database-dsn.php';
require_once __DIR__.'/../tests/product/test-target.php';

try {
    $config = fixture_config();
    if ($argv[2] !== $config['database']) {
        throw new RuntimeException('Wrong disposable target');
    }
    $db = new PDO(studyclub_database_dsn($config), $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    require_test_target($db, $config);
    $duplicates = (int)$db->query('SELECT COUNT(*) FROM (SELECT id_user,id_club FROM membres GROUP BY id_user,id_club HAVING COUNT(*)>1) d')->fetchColumn();
    $orphans = (int)$db->query('SELECT COUNT(*) FROM membres m LEFT JOIN users u ON u.id_user=m.id_user LEFT JOIN clubs c ON c.id_club=m.id_club WHERE u.id_user IS NULL OR c.id_club IS NULL')->fetchColumn();
    echo "Read-only preflight: duplicate groups=$duplicates; membership orphans=$orphans. No migration executed.\n";
    exit(($duplicates || $orphans) ? 1 : 0);
} catch (Throwable) {
    fwrite(STDERR, "Read-only preflight rejected. Verify the disposable target and scoped account.\n");
    exit(1);
}
