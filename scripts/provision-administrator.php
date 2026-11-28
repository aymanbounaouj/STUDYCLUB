<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../includes/validation.php';
require_once __DIR__.'/../includes/product.php';
require_once __DIR__.'/../includes/account-lifecycle.php';
// No connection or input is read before the activation and explicit target gates.
if(!ACCOUNT_MANAGEMENT_ENABLED || ($argv[1]??'')!=='--approved-initial-administrator'){
    echo "BLOCKED: accepted migration 002, activation and initial-administrator approval required. No database operation executed.\n";exit(77);
}
$expected = $argv[2] ?? '';
try{
    $config = require __DIR__.'/../config/database.php';
    $target = studyclub_authorize_database($config, studyclub_environment(), $expected);
    $input=json_decode((string)stream_get_contents(STDIN,8193),true,16,JSON_THROW_ON_ERROR);
    foreach(['nom','prenom','email','password'] as $field){if(!isset($input[$field])||!is_string($input[$field])){throw new InvalidSubmission(400);}}
    $db = studyclub_connect_database($config, $target);
    account_provision_transaction($db,null,$input['nom'],$input['prenom'],$input['email'],$input['password'],'admin');
    unset($input);echo "PASS: initial administrator and audit entry created atomically.\n";
}catch(Throwable $error){unset($input);echo "FAIL: provisioning rejected; inspect target, schema, empty-user prerequisite and private input. No diagnostic data disclosed.\n";exit(1);}
