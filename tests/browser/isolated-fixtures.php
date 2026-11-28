<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||($argv[2]??'')!=='--approved-isolated-fixtures'){exit(77);}
require_once __DIR__.'/../unit/bootstrap.php';
require_once __DIR__.'/../../includes/account-lifecycle.php';
require_once __DIR__.'/../product/test-target.php';
require_once __DIR__.'/../../config/database-dsn.php';
$config=fixture_config();$target=$config['database'];
if(preg_match('/^studyclub_test_(membership|accounts)_[a-f0-9]{12}$/D',$target,$match)!==1){throw new RuntimeException('Disposable target required.');}
$kind=$argv[3]??$match[1];
if(!in_array($kind,['membership','accounts'],true)||($kind==='accounts'&&$match[1]!=='accounts')){throw new RuntimeException('Unsupported fixture mode for the isolated database.');}
$db=new PDO(studyclub_database_dsn($config),$config['username'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);require_test_target($db,$config);
function isolated_fixture_digest(PDO $db):string{$data=[];foreach($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table){if(!preg_match('/^[a-z_]+$/D',$table)){throw new RuntimeException('Unexpected table');}$rows=$db->query('SELECT * FROM '.$table)->fetchAll();usort($rows,fn($a,$b)=>strcmp(serialize($a),serialize($b)));$data[$table]=$rows;}ksort($data);return hash('sha256',serialize($data));}
if(($argv[1]??'')==='create'){
    $fixture=['marker'=>'iso'.bin2hex(random_bytes(8)),'before'=>isolated_fixture_digest($db),'actors'=>[],'kind'=>$kind];$owner=null;
    if($kind==='accounts'){$path=getenv('STUDYCLUB_BOOTSTRAP_CREDENTIAL_FILE');if(!is_string($path)||!is_file($path)){throw new RuntimeException('Private synthetic owner receipt required.');}$owner=json_decode((string)file_get_contents($path),true,16,JSON_THROW_ON_ERROR);$q=$db->prepare('SELECT id_user FROM users WHERE email=?');$q->execute([$owner['email']]);$owner['id']=(int)$q->fetchColumn();}
    foreach(['admin'=>'admin','other_admin'=>'admin','encadrant'=>'encadrant','foreign'=>'encadrant','etudiant'=>'etudiant','pending'=>'etudiant','approved'=>'etudiant','rejected'=>'etudiant','disabled'=>'etudiant'] as $key=>$role){
        $password=bin2hex(random_bytes(24));$email=$fixture['marker'].'-'.$key.'@example.test';
        if($kind==='accounts'){$id=account_provision_transaction($db,$owner['id'],$fixture['marker'],'Synthetic '.$key,$email,$password,$role,$owner['password']);}
        else{$db->prepare('INSERT INTO users(nom,prenom,email,mot_de_passe,role) VALUES(?,?,?,?,?)')->execute([$fixture['marker'],'Synthetic '.$key,$email,password_hash($password,PASSWORD_DEFAULT),$role]);$id=(int)$db->lastInsertId();}
        $fixture['actors'][$key]=['id'=>$id,'id_user'=>$id,'role'=>$role,'email'=>$email,'password'=>$password];
    }
    foreach(['main'=>$fixture['actors']['encadrant']['id'],'foreign'=>$fixture['actors']['foreign']['id'],'unassigned'=>null] as $key=>$responsible){$db->prepare('INSERT INTO clubs(nom_club,description,responsable_id) VALUES(?,?,?)')->execute([$fixture['marker'].' '.$key.' نادي Français English',str_repeat('Synthetic تعلم coopération ',8),$responsible]);$fixture['clubs'][$key]=(int)$db->lastInsertId();}
    if($kind==='membership'){
        foreach(['pending','approved','rejected'] as $key){$actor=fixture_actor($db,$fixture['actors'][$key]['id']);membership_apply_transaction($db,$actor,$fixture['clubs']['main']);if($key!=='pending'){$q=$db->prepare('SELECT * FROM membership_applications WHERE id_user=?');$q->execute([$actor['id_user']]);$row=$q->fetch();membership_decide_transaction($db,fixture_actor($db,$fixture['actors']['admin']['id']),(int)$row['id_application'],$key==='approved'?'approve':'reject',entity_version($row));}}
    }else{
        $db->prepare("INSERT INTO membres(id_user,id_club,role_membre) VALUES(?,?,'Membre')")->execute([$fixture['actors']['approved']['id'],$fixture['clubs']['main']]);
        account_manage_transaction($db,$owner['id'],$fixture['actors']['disabled']['id'],'disable',null,0,$owner['password']);
    }
    $db->prepare("INSERT INTO evenements(titre,description,date_event,id_club,statut) VALUES(?,?,DATE_ADD(CURRENT_DATE,INTERVAL 2 DAY),?,'à venir')")->execute([$fixture['marker'].' Synthetic activité','اختبار Français English',$fixture['clubs']['main']]);$fixture['event']=(int)$db->lastInsertId();
    $db->prepare('INSERT INTO messages(id_emetteur,id_recepteur,contenu) VALUES(?,?,?)')->execute([$fixture['actors']['etudiant']['id'],$fixture['actors']['admin']['id'],'Synthetic private message رسالة fictive']);$fixture['message']=(int)$db->lastInsertId();
    $db->prepare('INSERT INTO notifications(id_user,message,lu) VALUES(?,?,0)')->execute([$fixture['actors']['admin']['id'],'Synthetic notification إشعار']);
    // Private pipe only. Never print the fixture receipt in reports or tool output.
    echo json_encode($fixture,JSON_THROW_ON_ERROR);
}elseif(($argv[1]??'')==='inspect'){
    $fixture=json_decode((string)stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR);$marker=$fixture['marker']??'';if(preg_match('/^iso[a-f0-9]{16}$/D',$marker)!==1){throw new RuntimeException('Invalid marker.');}
    $q=$db->prepare('SELECT id_user,role'.($kind==='accounts'?',is_active,session_version':'').' FROM users WHERE email LIKE ? ORDER BY id_user');$q->execute([$marker.'-%@example.test']);$result=['users'=>$q->fetchAll()];
    if($kind==='membership'){$q=$db->prepare('SELECT a.id_application,a.id_user,a.statut,a.reviewed_by FROM membership_applications a JOIN users u ON u.id_user=a.id_user WHERE u.email LIKE ?');$q->execute([$marker.'-%@example.test']);$result['applications']=$q->fetchAll();}
    $q=$db->prepare('SELECT m.id_user,m.id_club,m.role_membre FROM membres m JOIN users u ON u.id_user=m.id_user WHERE u.email LIKE ?');$q->execute([$marker.'-%@example.test']);$result['members']=$q->fetchAll();
    $q=$db->prepare('SELECT n.id_user,n.lu FROM notifications n JOIN users u ON u.id_user=n.id_user WHERE u.email LIKE ?');$q->execute([$marker.'-%@example.test']);$result['notifications']=$q->fetchAll();
    if($kind==='accounts'){$q=$db->prepare('SELECT a.target_id,a.action FROM account_audit a JOIN users u ON u.id_user=a.target_id WHERE u.email LIKE ?');$q->execute([$marker.'-%@example.test']);$result['audit']=$q->fetchAll();}
    $result['digest']=isolated_fixture_digest($db);echo json_encode($result,JSON_THROW_ON_ERROR);
}elseif(($argv[1]??'')==='cleanup'){
    $fixture=json_decode((string)stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR);$marker=$fixture['marker']??'';if(preg_match('/^iso[a-f0-9]{16}$/D',$marker)!==1||preg_match('/^[a-f0-9]{64}$/D',$fixture['before']??'')!==1){throw new RuntimeException('Invalid receipt.');}
    $q=$db->prepare('SELECT id_user FROM users WHERE email LIKE ?');$q->execute([$marker.'-%@example.test']);$ids=$q->fetchAll(PDO::FETCH_COLUMN);$db->beginTransaction();
    try{
        $tables=$db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('club_membership_audit',$tables,true)) {
            $audit=$db->prepare("DELETE a FROM club_membership_audit a JOIN clubs c ON c.id_club=a.club_id WHERE c.id_club=? AND c.nom_club LIKE ?");
            foreach($fixture['clubs'] as $club){$audit->execute([$club,$marker.' %']);}
        }
        foreach($ids as $id){if($kind==='accounts'){$db->prepare('DELETE FROM account_audit WHERE actor_id=? OR target_id=?')->execute([$id,$id]);}if(in_array('membership_applications',$tables,true)){$db->prepare('DELETE FROM membership_applications WHERE id_user=?')->execute([$id]);}$db->prepare('DELETE FROM messages WHERE id_emetteur=? OR id_recepteur=?')->execute([$id,$id]);$db->prepare('DELETE FROM notifications WHERE id_user=?')->execute([$id]);$db->prepare('DELETE FROM membres WHERE id_user=?')->execute([$id]);}
        foreach($fixture['clubs'] as $club){$db->prepare('DELETE FROM evenements WHERE id_club=?')->execute([$club]);$db->prepare('DELETE FROM clubs WHERE id_club=?')->execute([$club]);}foreach($ids as $id){$db->prepare('DELETE FROM users WHERE id_user=?')->execute([$id]);}$db->commit();
    }catch(Throwable $error){$db->rollBack();throw $error;}
    if(isolated_fixture_digest($db)!==$fixture['before']){throw new RuntimeException('Pre-existing isolated records changed.');}echo 'PASS: isolated synthetic fixtures cleaned; pre-existing rows preserved.';
}else{exit(77);}
