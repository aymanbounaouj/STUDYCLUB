<?php
declare(strict_types=1);

require_once __DIR__.'/isolation.php';

function fixture_config(): array
{
    $config = [
        'host' => getenv('DB_HOST'),
        'port' => getenv('DB_PORT'),
        'database' => getenv('DB_NAME'),
        'username' => getenv('DB_USER'),
        'password' => getenv('DB_PASS'),
        'charset' => 'utf8mb4',
    ];
    require_fixture_configuration($config);
    return $config;
}

function require_fixture_configuration(array $config): void
{
    $target = $config['database'] ?? null;
    $port = filter_var($config['port'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1024, 'max_range' => 65535],
    ]);
    $username = $config['username'] ?? null;
    $password = $config['password'] ?? null;
    if (getenv('APP_ENV') !== 'test'
        || !is_string($target)
        || preg_match('/^studyclub_test_(membership|accounts)_[a-f0-9]{12}$/D', $target) !== 1
        || getenv('STUDYCLUB_APPROVED_ISOLATED_TARGET') !== $target
        || ($config['host'] ?? null) !== '127.0.0.1'
        || $port === false
        || $port === 3306
        || getenv('STUDYCLUB_ISOLATED_PORT') !== (string)$port
        || !is_string($username)
        || preg_match('/^[A-Za-z0-9_]{1,64}$/D', $username) !== 1
        || strcasecmp($username, 'root') === 0
        || !is_string($password)
        || $password === ''
        || fixture_datadir(getenv('STUDYCLUB_ISOLATED_DATADIR')) === null) {
        throw new RuntimeException('Explicit isolated test configuration required.');
    }
}

function fixture_datadir(mixed $directory): ?string
{
    if (!is_string($directory) || str_contains($directory, "\0")) {
        return null;
    }
    $directory = rtrim(str_replace('\\', '/', $directory), '/');
    if (preg_match('~^/(?:[^/]+/)*[^/]+$~D', $directory) === 1) {
        if (!preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $directory)) {
            return $directory;
        }
    }
    if (preg_match('~^[A-Za-z]:/(?:[^/]+/)*[^/]+$~D', $directory) === 1
        && !preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $directory)) {
        return strtolower($directory);
    }
    return null;
}

function require_test_target(PDO $db, array $config): void
{
    require_fixture_configuration($config);
    $directory = fixture_datadir(getenv('STUDYCLUB_ISOLATED_DATADIR'));
    if (fixture_datadir($db->query('SELECT @@datadir')->fetchColumn()) !== $directory
        || (string)$db->query('SELECT @@port')->fetchColumn() !== (string)$config['port']) {
        throw new RuntimeException('Isolated instance mismatch.');
    }

    require_disposable_account($db, $config['database'], $config['username']);
}

/** Snapshot a synthetic identity for the same service contract as a web request. */
function fixture_actor(PDO $db, int $id): array
{
    $query = $db->prepare('SELECT role,mot_de_passe'.(ACCOUNT_MANAGEMENT_ENABLED ? ',session_version' : '').' FROM users WHERE id_user=?');
    $query->execute([$id]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Synthetic actor is missing.');
    }
    return [
        'id_user' => $id,
        'role' => $row['role'],
        'credential_version' => hash('sha256', $row['mot_de_passe']),
        'account_session_version' => isset($row['session_version']) ? (int)$row['session_version'] : null,
    ];
}
