<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1');

$logDirectory = dirname(__DIR__) . '/storage/logs';

if (!is_dir($logDirectory)) {
    @mkdir($logDirectory, 0700, true);
}

if (is_dir($logDirectory)) {
    ini_set('error_log', $logDirectory . '/app.log');
}

function app_log_throwable(Throwable $exception): void
{
    // Exception messages can contain credentials, query arguments or user content.
    $code = (string) $exception->getCode();
    $message = $exception instanceof PDOException && preg_match('/^[A-Z0-9]{5}$/D', $code) === 1
        ? 'Database operation failed; SQLSTATE ' . $code
        : 'Application operation failed';

    error_log(sprintf(
        '[%s] %s: %s in %s:%d',
        date(DATE_ATOM),
        $exception::class,
        $message,
        $exception->getFile(),
        $exception->getLine()
    ));
}

function app_safe_error_response(
    int $status = 500,
    string $title = 'Erreur de l’application',
    string $message = 'La demande n’a pas pu être traitée. Réessayez plus tard.'
): never {
    $scriptPolicy = function_exists('ui_script_hash') ? "'sha256-".ui_script_hash()."'" : "'none'";
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header("Content-Security-Policy: default-src 'none'; script-src $scriptPolicy; style-src 'self'; img-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
    }

    $presentation=[$title,$message,'Retour au tableau de bord','fr','ltr'];
    if(function_exists('translated_copy')){
        try{$presentation=[translated_copy($title),translated_copy($message),t('error.back'),current_locale(),locale_direction()];}
        catch(Throwable){/* Bootstrap/catalog errors must still produce a complete generic response. */}
    }
    [$title,$message,$backLabel,$language,$direction]=$presentation;
    $safeTitle=e($title);$safeMessage=e($message);

    echo '<!DOCTYPE html><html lang="' . e($language) . '" dir="' . e($direction) . '"><head><meta charset="UTF-8">';
    $errorScope = isset($_SESSION['id_user']) ? (string) $_SESSION['id_user'] : 'visitor';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . $safeTitle . '</title><link rel="stylesheet" href="/STUDYCLUB/assets/css/style.css"></head><body data-ui-error="true" data-ui-scope="'.e($errorScope).'">';
    echo '<main class="error-page panel" id="main-content"><h1>' . (function_exists('ui_error_icon') ? ui_error_icon($status) : '') . $safeTitle . '</h1><p>' . $safeMessage
        . '</p><a class="back-link" href="/STUDYCLUB/dashboard/dashboard.php">' . e($backLabel) . '</a>' . (function_exists('ui_recovery_link') ? ui_recovery_link() : '') . '</main>'; 
    if (function_exists('ui_script_tag')) { ui_script_tag(); }
    echo '</body></html>';
    exit;
}

set_error_handler(static function (
    int $severity,
    string $message,
    string $file,
    int $line
): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $exception): void {
    app_log_throwable($exception);
    app_safe_error_response();
});
