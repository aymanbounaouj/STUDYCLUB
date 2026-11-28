<?php
declare(strict_types=1);
// CLI-only rendering of the real shared forms: no app bootstrap, connection or HTTP mock.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../../tests/unit/bootstrap.php';
require_once __DIR__.'/../../includes/output.php';
require_once __DIR__.'/../../includes/csrf.php';
require_once __DIR__.'/../../includes/account-views.php';
$locale=$argv[1]??'fr';$mode=$argv[2]??'create';
if(!in_array($locale,STUDYCLUB_LOCALES,true)||!in_array($mode,['create','manage'],true)){exit(1);}
$_SESSION=['locale'=>$locale];
?><!doctype html><html lang="<?=e($locale)?>" dir="<?=e(locale_direction())?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>STUDYCLUB</title><style><?=file_get_contents(__DIR__.'/../../assets/css/style.css')?></style></head><body><main class="container"><h1><?=e(t($mode==='create'?'account.create':'account.manage'))?></h1><?php
if($mode==='create'){render_account_provision_form(['nom'=>'Synthetic','prenom'=>'Test','email'=>'synthetic@example.test'],['mot_de_passe'=>t('account.password_help')]);}
else{render_account_manage_form(['nom'=>'Synthetic','prenom'=>'Test','role'=>'admin','is_active'=>1,'session_version'=>0],[],['current_password'=>t('account.confirm_failed')]);}
?></main></body></html>
