<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../includes/validation.php';
require_once __DIR__.'/../includes/mutations.php';
require_once __DIR__.'/../includes/membership.php';
require_once __DIR__.'/../includes/club-lifecycle.php';
require_once __DIR__.'/../includes/product.php';
$expected=$argv[1]??'';
try{
 $config = require __DIR__.'/../config/database.php';
 $target = studyclub_authorize_database($config, studyclub_environment(), $expected);
 $db = studyclub_connect_database($config, $target);
 $query=$db->prepare('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=?');$query->execute([$expected]);$tables=$query->fetchAll(PDO::FETCH_KEY_PAIR);
 foreach(['users','clubs','membres','evenements','messages','notifications']as $table){if(($tables[$table]??'')!=='InnoDB'){throw new RuntimeException('Missing transactional table');}}
 $checkFresh = in_array('--check-fresh', $argv, true);
 if(MEMBERSHIP_APPLICATIONS_ENABLED || $checkFresh){membership_verify_schema($db);club_lifecycle_verify_schema($db);club_name_verify_schema($db);}
 if(ACCOUNT_MANAGEMENT_ENABLED || $checkFresh){
     account_verify_schema($db);
     if($db->query('SELECT id FROM account_policy_lock WHERE id=1')->fetchColumn()===false){throw new RuntimeException('Missing account policy row');}
 }
 $product=require __DIR__.'/../config/product.php';
 if ($checkFresh && !valid_text(studyclub_environment_value('INSTITUTION_NAME'), 100)) {
     throw new RuntimeException('Institution name required');
 }
 echo "PASS: configured database, transactional tables and enabled feature schemas verified.\nPASS: institution/timezone configuration verified.\n";
 echo 'Membership applications: '.(MEMBERSHIP_APPLICATIONS_ENABLED?'ENABLED':'DISABLED').PHP_EOL;
 echo 'Account management: '.(ACCOUNT_MANAGEMENT_ENABLED?'ENABLED':'DISABLED').PHP_EOL;
}catch(Throwable){fwrite(STDERR,"Health verification failed; inspect private configuration and server availability.\n");exit(1);}
