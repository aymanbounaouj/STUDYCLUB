<?php
declare(strict_types=1);

require_once __DIR__.'/icons.php';

/** The only executable browser asset is authorized by its exact content hash. */
function ui_script_hash(): string
{
    static $digest = null;
    if ($digest === null) {
        $digest = base64_encode(hash_file('sha256', __DIR__.'/../assets/js/ui.js', true));
    }
    return $digest;
}

function ui_script_tag(): void
{
    echo '<script defer src="/STUDYCLUB/assets/js/ui.js" integrity="sha256-'
        . e(ui_script_hash()) . '"></script>';
}

function ui_cancel_link(string $destination): void
{
    echo '<a class="cancel-link" data-cancel href="' . e($destination) . '">'
        . ui_icon('x') . e(t('common.cancel')) . '</a>';
}

function ui_recovery_link(): string
{
    $route = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $allowed = ['login.php','register.php','clubs.php','club-edit.php','event-edit.php',
        'account-new.php','account.php','settings.php','membres.php','messages.php','applications.php','club.php'];
    if (!in_array($route, $allowed, true)) { return ''; }
    $path = '/STUDYCLUB/'.(in_array($route,['login.php','register.php'],true) ? '' : 'dashboard/').$route;
    $id = $_GET['id'] ?? null;
    if (is_string($id) && preg_match('/^[1-9][0-9]{0,9}$/D', $id)) { $path .= '?id='.$id; }
    try { $label = t('ui.reload'); } catch (Throwable) { return ''; }
    return '<a class="back-link" data-recovery href="'.e($path).'">'.ui_icon('arrow-left').e($label).'</a>';
}
