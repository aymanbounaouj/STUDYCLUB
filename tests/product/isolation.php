<?php
declare(strict_types=1);

/** Conservative allowlist for disposable test-account grants; unknown/role grants fail closed. */
function disposable_grants_scoped(array $grants, string $target): bool
{
    if (preg_match('/^studyclub_test_(?:membership|accounts)_[a-f0-9]{12}$/D', $target) !== 1) { return false; }
    $hasTarget = false;
    foreach ($grants as $grant) {
        if (!is_string($grant) || stripos($grant, 'GRANT OPTION') !== false) { return false; }
        if (preg_match('/^GRANT USAGE ON \*\.\* TO /', $grant)) { continue; }
        if (!preg_match('/^GRANT ([A-Z, ]+) ON `([^`]+)`\.(\*|`[a-z_]+`) TO /D', $grant, $match)) { return false; }
        // Database-level grants interpret unescaped underscores as wildcards, even inside backticks.
        $expectedDatabase = $match[3] === '*' ? str_replace('_', '\\_', $target) : $target;
        if ($match[2] !== $expectedDatabase) { return false; }
        foreach (explode(',', $match[1]) as $privilege) {
            if (!in_array(trim($privilege), ['SELECT', 'INSERT', 'UPDATE', 'DELETE'], true)) { return false; }
        }
        $hasTarget = true;
    }
    return $hasTarget;
}

function require_disposable_account(PDO $db, string $target, string $username): void
{
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== $target) { throw new RuntimeException('Wrong disposable database.'); }
    $identity = (string)$db->query('SELECT CURRENT_USER()')->fetchColumn();
    if (!str_starts_with($identity, $username.'@')
        || !disposable_grants_scoped($db->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN), $target)) {
        throw new RuntimeException('Restricted disposable-only DML account required; no fixture writes performed.');
    }
}
