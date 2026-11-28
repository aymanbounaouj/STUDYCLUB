<?php
declare(strict_types=1);

function studyclub_request_is_https(): bool
{
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));

    return in_array($https, ['on', '1'], true);
}

function start_studyclub_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    $secure = studyclub_request_is_https();
    session_name($secure ? '__Host-STUDYCLUBSESSID' : 'STUDYCLUBSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $secure ? '/' : '/STUDYCLUB/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!session_start()) {
        throw new RuntimeException('Unable to start session.');
    }
    // PHP session storage is keyed by ID, not by the cookie name.
    if ($_SESSION !== [] && ($_SESSION['secure_transport'] ?? null) !== $secure) {
        $_SESSION = [];
        regenerate_studyclub_session();
    }
    $_SESSION['secure_transport'] = $secure;
}

function regenerate_studyclub_session(): void
{
    if (!session_regenerate_id(true)) {
        destroy_studyclub_session();
        throw new RuntimeException('Unable to rotate session.');
    }
}

function destroy_studyclub_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parameters = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $parameters['path'],
            'domain' => $parameters['domain'],
            'secure' => $parameters['secure'],
            'httponly' => $parameters['httponly'],
            'samesite' => $parameters['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}
