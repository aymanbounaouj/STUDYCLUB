<?php
declare(strict_types=1);
require_once __DIR__ . '/account-lifecycle.php';

const STUDYCLUB_ROLES = ['admin', 'encadrant', 'etudiant'];
const STUDYCLUB_AUTH_KEYS = ['id_user', 'nom', 'prenom', 'role', 'authenticated_at', 'last_activity', 'credential_version', 'account_session_version', 'submissions'];
const STUDYCLUB_IDLE_SECONDS = 1800;
const STUDYCLUB_ABSOLUTE_SECONDS = 28800;

function clear_authentication_state(): void
{
    foreach (STUDYCLUB_AUTH_KEYS as $key) {
        unset($_SESSION[$key]);
    }
}

function current_user(): ?array
{
    global $conn;
    if (!isset($_SESSION['id_user'], $_SESSION['role'])) {
        return null;
    }

    $userId = filter_var($_SESSION['id_user'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $role = is_string($_SESSION['role']) ? $_SESSION['role'] : '';

    if ($userId === false || !in_array($role, STUDYCLUB_ROLES, true)) {
        destroy_studyclub_session();
        return null;
    }

    $now = time();
    $started = $_SESSION['authenticated_at'] ?? null;
    $lastActivity = $_SESSION['last_activity'] ?? null;
    $credentialVersion = $_SESSION['credential_version'] ?? null;
    if (!is_int($started) || !is_int($lastActivity) || $started > $now || $lastActivity > $now
        || !is_string($credentialVersion) || preg_match('/^[a-f0-9]{64}$/D', $credentialVersion) !== 1
        || $now - $started >= STUDYCLUB_ABSOLUTE_SECONDS || $now - $lastActivity >= STUDYCLUB_IDLE_SECONDS) {
        destroy_studyclub_session();
        return null;
    }
    $accountColumns = ACCOUNT_MANAGEMENT_ENABLED ? ', is_active, session_version' : '';
    $query = $conn->prepare('SELECT nom, prenom, role, mot_de_passe' . $accountColumns . ' FROM users WHERE id_user=?');
    $query->execute([$userId]);
    $record = $query->fetch(PDO::FETCH_ASSOC);
    if (!$record || (ACCOUNT_MANAGEMENT_ENABLED && !account_session_valid($record, $_SESSION['account_session_version'] ?? null)) || !in_array($record['role'], STUDYCLUB_ROLES, true)
        || !hash_equals($credentialVersion, hash('sha256', $record['mot_de_passe']))) {
        destroy_studyclub_session();
        return null;
    }
    $_SESSION['nom'] = $record['nom'];
    $_SESSION['prenom'] = $record['prenom'];
    $_SESSION['role'] = $record['role'];
    $_SESSION['authenticated_at'] = $started;
    $_SESSION['last_activity'] = $now;
    $_SESSION['credential_version'] = hash('sha256', $record['mot_de_passe']);
    $role = $record['role'];

    return [
        'id_user' => (int) $userId,
        'nom' => is_string($_SESSION['nom'] ?? null) ? $_SESSION['nom'] : '',
        'prenom' => is_string($_SESSION['prenom'] ?? null) ? $_SESSION['prenom'] : '',
        'role' => $role,
        'credential_version' => $credentialVersion,
        'account_session_version' => ACCOUNT_MANAGEMENT_ENABLED ? $_SESSION['account_session_version'] : null,
    ];
}

function is_authenticated(): bool
{
    return current_user() !== null;
}

function redirect_internal(string $path): never
{
    if (!str_starts_with($path, '/STUDYCLUB/') || str_contains($path, '://')) {
        throw new InvalidArgumentException('Unsafe internal redirect destination.');
    }

    header('Location: ' . $path);
    exit;
}

function require_auth(): array
{
    $user = current_user();

    if ($user === null) {
        redirect_internal('/STUDYCLUB/login.php');
    }

    return $user;
}

function require_guest(): void
{
    if (is_authenticated()) {
        redirect_internal('/STUDYCLUB/dashboard/dashboard.php');
    }
}

function user_has_role(string $role): bool
{
    $user = current_user();

    return $user !== null && hash_equals($role, $user['role']);
}

function user_has_any_role(array $roles): bool
{
    $user = current_user();

    return $user !== null && in_array($user['role'], $roles, true);
}

function require_role(string $role): array
{
    return require_any_role([$role]);
}

function require_any_role(array $roles): array
{
    $user = require_auth();

    foreach ($roles as $role) {
        if (!in_array($role, STUDYCLUB_ROLES, true)) {
            throw new InvalidArgumentException('Unknown application role in authorization rule.');
        }
    }

    if (!in_array($user['role'], $roles, true)) {
        app_safe_error_response(403, 'Accès refusé', 'Vous n’êtes pas autorisé à effectuer cette opération.');
    }

    return $user;
}

function logout_user(): void
{
    clear_authentication_state();
    destroy_studyclub_session();
}
