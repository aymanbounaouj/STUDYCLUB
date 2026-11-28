<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$expected = $argv[1] ?? '';
try {
    $config = require __DIR__ . '/../config/database.php';
    $target = studyclub_authorize_database($config, studyclub_environment(), $expected);
    $db = studyclub_connect_database($config, $target);
    // Match migration 005. Report IDs and group numbers without exposing names.
    $groups = $db->query("
        WITH names AS (
            SELECT id_club,
                   TRIM(REGEXP_REPLACE(CONVERT(nom_club USING utf8mb4) COLLATE utf8mb4_bin,
                     CONVERT(0x5b5c707b5a7d5c787b303030397d2d5c787b303030447d5c787b303038357d5d2b USING utf8mb4), ' '))
                       COLLATE uca1400_nopad_as_ci AS name_key
            FROM clubs
        ), grouped AS (
            SELECT id_club, COUNT(*) OVER (PARTITION BY name_key) AS group_size,
                   DENSE_RANK() OVER (ORDER BY name_key) AS group_id
            FROM names
        )
        SELECT id_club, group_id FROM grouped WHERE group_size > 1 ORDER BY group_id, id_club");
    $found = false;
    while ($row = $groups->fetch(PDO::FETCH_ASSOC)) {
        printf("Duplicate group %d, club ID %d\n", $row['group_id'], $row['id_club']);
        $found = true;
    }
    echo $found ? "Duplicate groups require institution review before migration.\n" : "No duplicate club names found.\n";
    exit($found ? 1 : 0);
} catch (Throwable) {
    fwrite(STDERR, "Preflight failed. Verify the configured database, read privileges and UCA 14 collation support.\n");
    exit(2);
}
