<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || ($argv[2] ?? '') !== '--approved-development-fixtures') { exit(77); }
require_once __DIR__.'/../../config/database-dsn.php';
require_once __DIR__.'/../product/test-target.php';
$config=fixture_config();
$db=new PDO(studyclub_database_dsn($config),$config['username'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
require_test_target($db,$config);
function browser_digest(PDO $db): string {
    $rows=[];foreach(['users'=>'id_user','clubs'=>'id_club','membres'=>'id_membre','evenements'=>'id_event','messages'=>'id_msg','notifications'=>'id_notif'] as $table=>$key){$rows[$table]=$db->query('SELECT * FROM '.$table.' ORDER BY '.$key)->fetchAll();}
    return hash('sha256',serialize($rows));
}
if(($argv[1]??'')==='create'){
    $fixture=['marker'=>'b4'.bin2hex(random_bytes(8)),'before'=>browser_digest($db),'actors'=>[]];
    $db->beginTransaction();
    try {
        foreach(['admin','encadrant','etudiant'] as $role){
            $password=bin2hex(random_bytes(24));$email=$fixture['marker'].'-'.$role.'@test.local';
            $db->prepare('INSERT INTO users(nom,prenom,email,mot_de_passe,role) VALUES(?,?,?,?,?)')->execute([$fixture['marker'],'Fixture',$email,password_hash($password,PASSWORD_DEFAULT),$role]);
            $fixture['actors'][$role]=['id'=>(int)$db->lastInsertId(),'email'=>$email,'password'=>$password];
        }
        $db->prepare('INSERT INTO clubs(nom_club,description,responsable_id) VALUES(?,?,?)')->execute([$fixture['marker'],'Synthetic browser fixture',$fixture['actors']['encadrant']['id']]);
        $fixture['club']=(int)$db->lastInsertId();$db->commit();
        // Private pipe consumed by Playwright; never log or persist this payload.
        echo json_encode($fixture,JSON_THROW_ON_ERROR);
    } catch(Throwable $e){if($db->inTransaction()){$db->rollBack();}throw new RuntimeException('Fixture setup failed.');}
} elseif(($argv[1]??'')==='cleanup'){
    $fixture=json_decode((string)stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR);
    if(!is_array($fixture)||preg_match('/^b4[a-f0-9]{16}$/D',$fixture['marker']??'')!==1||preg_match('/^[a-f0-9]{64}$/D',$fixture['before']??'')!==1){throw new RuntimeException('Invalid fixture receipt.');}
    $db->beginTransaction();
    try{
        foreach(['admin','encadrant','etudiant'] as $role){
            $id=$fixture['actors'][$role]['id']??null;if(!is_int($id)||$id<1){throw new RuntimeException('Invalid fixture ID.');}
            $q=$db->prepare('SELECT email FROM users WHERE id_user=? FOR UPDATE');$q->execute([$id]);
            if($q->fetchColumn()!==$fixture['marker'].'-'.$role.'@test.local'){throw new RuntimeException('Fixture ownership changed.');}
        }
        foreach($fixture['actors'] as $actor){
            $id=$actor['id'];
            $db->prepare('DELETE FROM messages WHERE id_emetteur=? OR id_recepteur=?')->execute([$id,$id]);
            $db->prepare('DELETE FROM notifications WHERE id_user=?')->execute([$id]);
            $db->prepare('DELETE FROM membres WHERE id_user=?')->execute([$id]);
            $q=$db->prepare('SELECT id_club FROM clubs WHERE responsable_id=?');$q->execute([$id]);
            foreach($q->fetchAll(PDO::FETCH_COLUMN) as $club){
                $db->prepare('DELETE FROM evenements WHERE id_club=?')->execute([$club]);
                $db->prepare('DELETE FROM membres WHERE id_club=?')->execute([$club]);
                $db->prepare('DELETE FROM clubs WHERE id_club=?')->execute([$club]);
            }
        }
        foreach($fixture['actors'] as $actor){$db->prepare('DELETE FROM users WHERE id_user=?')->execute([$actor['id']]);}
        if(!hash_equals($fixture['before'],browser_digest($db))){throw new RuntimeException('Preservation mismatch; cleanup transaction rolled back.');}
        $db->commit();echo "PASS: synthetic browser fixtures cleaned; pre-existing rows preserved.\n";
    }catch(Throwable $e){if($db->inTransaction()){$db->rollBack();}throw new RuntimeException('Fixture cleanup failed; inspect synthetic fixture receipt privately.');}
} else { exit(77); }
