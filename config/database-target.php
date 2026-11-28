<?php
declare(strict_types=1);

require_once __DIR__.'/database-dsn.php';
require_once __DIR__.'/environment.php';

/** Identity fields come from the private installation file, even when connection values are overridden. */
function studyclub_authorize_database(array $config, array $installation, ?string $expected = null): array
{
    $host = $installation['DB_APPROVED_HOST'] ?? '';
    $port = $installation['DB_APPROVED_PORT'] ?? '';
    $name = $installation['DB_APPROVED_NAME'] ?? '';
    $account = $installation['DB_APPROVED_ACCOUNT'] ?? '';
    $protected = array_map('trim', explode(',', $installation['DB_PROTECTED_NAMES'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9_.:-]+$/D', $host)
        || strcasecmp($host, 'localhost') === 0
        || !preg_match('/^[1-9][0-9]{0,4}$/D', $port) || (int)$port > 65535
        || !preg_match('/^[A-Za-z0-9_]{1,64}$/D', $name)
        || preg_match('/^([A-Za-z0-9_.-]{1,64})@[A-Za-z0-9_.:%-]+$/D', $account, $identity) !== 1
        || strcasecmp($identity[1], 'root') === 0) {
        throw new RuntimeException('Explicit private database binding required.');
    }
    foreach ($protected as $reserved) {
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $reserved)) {
            throw new RuntimeException('Explicit protected database list required.');
        }
        if (strcasecmp($reserved, $name) === 0) {
            throw new RuntimeException('Protected database target refused.');
        }
    }
    if (($config['host'] ?? null) !== $host || (string)($config['port'] ?? '') !== $port
        || ($config['database'] ?? null) !== $name || ($config['username'] ?? null) !== $identity[1]
        || ($expected !== null && $expected !== $name)) {
        throw new RuntimeException('Database configuration does not match the private binding.');
    }

    return ['name' => $name, 'port' => $port, 'account' => $account];
}

function studyclub_verify_database_connection(PDO $connection, array $target): void
{
    $statement = $connection->query('SELECT DATABASE() AS db_name, @@port AS db_port, CURRENT_USER() AS db_account');
    $observed = $statement === false ? false : $statement->fetch(PDO::FETCH_ASSOC);
    if ($observed === false || $observed['db_name'] !== $target['name']
        || (string)$observed['db_port'] !== $target['port'] || $observed['db_account'] !== $target['account']) {
        throw new RuntimeException('Connected database identity does not match the private binding.');
    }
}

function studyclub_connect_database(array $config, array $target): PDO
{
    $connection = new PDO(
        studyclub_database_dsn($config, $target['name']),
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    studyclub_verify_database_connection($connection, $target);
    return $connection;
}
