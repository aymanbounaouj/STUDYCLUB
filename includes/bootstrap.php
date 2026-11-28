<?php
declare(strict_types=1);

require_once __DIR__ . '/output.php';
require_once __DIR__ . '/error-handler.php';
require_once __DIR__ . '/session.php';
start_studyclub_session();
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/mutations.php';
require_once __DIR__ . '/product.php';
require_once __DIR__ . '/membership.php';
require_once __DIR__ . '/club-lifecycle.php';
$productConfig = require __DIR__ . '/../config/product.php';
date_default_timezone_set($productConfig['timezone']);
require_once __DIR__ . '/i18n.php';
handle_submission(fn()=>initialize_locale(studyclub_environment_value('APP_LOCALE','fr')));
if (studyclub_fresh_installation()) {
    handle_submission(function (): void {
        $conn = app_connection();
        membership_verify_schema($conn);
        account_verify_schema($conn);
        club_lifecycle_verify_schema($conn);
        club_name_verify_schema($conn);
    });
}

if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
    header("Content-Security-Policy: default-src 'self'; script-src 'sha256-".ui_script_hash()."'; style-src 'self' 'unsafe-inline'; font-src 'self'; img-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
}
