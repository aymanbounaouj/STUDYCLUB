<?php
declare(strict_types=1);

const STUDYCLUB_CSRF_SESSION_KEY = 'csrf';
const STUDYCLUB_CSRF_FIELD = '_csrf';
const STUDYCLUB_CSRF_TTL_SECONDS = 7200;

function rotate_csrf_token(): string
{
    $token = bin2hex(random_bytes(32));
    $_SESSION[STUDYCLUB_CSRF_SESSION_KEY] = [
        'token' => $token,
        'created_at' => time(),
    ];

    return $token;
}

function csrf_token(): string
{
    $state = $_SESSION[STUDYCLUB_CSRF_SESSION_KEY] ?? null;
    $createdAt = is_array($state) ? ($state['created_at'] ?? null) : null;
    $token = is_array($state) ? ($state['token'] ?? null) : null;

    if (!is_string($token) || !is_int($createdAt)
        || $createdAt > time() || time() - $createdAt > STUDYCLUB_CSRF_TTL_SECONDS) {
        return rotate_csrf_token();
    }

    return $token;
}

function csrf_field(): string
{
    return '<input type="hidden" name="' . STUDYCLUB_CSRF_FIELD
        . '" value="' . e(csrf_token()) . '">';
}

function csrf_token_is_valid(mixed $submittedToken): bool
{
    if (!is_string($submittedToken) || $submittedToken === '') {
        return false;
    }

    $state = $_SESSION[STUDYCLUB_CSRF_SESSION_KEY] ?? null;

    if (!is_array($state) || !is_string($state['token'] ?? null)
        || !is_int($state['created_at'] ?? null)) {
        return false;
    }

    $age = time() - $state['created_at'];

    return $age >= 0
        && $age <= STUDYCLUB_CSRF_TTL_SECONDS
        && hash_equals($state['token'], $submittedToken);
}

function require_valid_csrf(): void
{
    if (!csrf_token_is_valid($_POST[STUDYCLUB_CSRF_FIELD] ?? null)) {
        error_log('CSRF validation rejected a request.');
        app_safe_error_response(403, 'Demande refusée', 'La demande n’a pas pu être validée. Rechargez le formulaire.');
    }
}

function require_post_request(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        if (!headers_sent()) {
            header('Allow: POST');
        }

        app_safe_error_response(405, 'Méthode refusée', 'Cette opération nécessite une demande POST.');
    }
}
