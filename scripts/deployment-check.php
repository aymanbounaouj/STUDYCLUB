<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=dirname(__DIR__);$checks=[];
function deployment_check(string $name,string $status):void {global $checks;$checks[$name]=$status;}
deployment_check('PHP >= 8.2 compatibility',PHP_VERSION_ID>=80200?'PASS':'FAIL');
foreach(['pdo_mysql','mbstring','session','openssl'] as $extension){deployment_check('Extension '.$extension,extension_loaded($extension)?'PASS':'FAIL');}
deployment_check('Runtime patch/support review','NOT VERIFIED');
$options=getopt('',['expected-db:','origin:']);
try{
    $config=require $root.'/config/database.php';
    $expected=$options['expected-db']??null;
    if (!is_string($expected)) {
        throw new RuntimeException('Explicit database target required.');
    }
    $target = studyclub_authorize_database($config, studyclub_environment(), $expected);
    $db = studyclub_connect_database($config, $target);
    deployment_check('Expected non-original database','PASS');
    $count=(int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','clubs','membres','evenements','messages','notifications') AND ENGINE='InnoDB'")->fetchColumn();
    deployment_check('Six required transactional tables',$count===6?'PASS':'FAIL');
    $grants=$db->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN);
    $broad=false;foreach($grants as $grant){if(preg_match('/ALL PRIVILEGES|ON \*\.\*.*(?!USAGE)|GRANT OPTION/i',$grant)&&!str_starts_with($grant,'GRANT USAGE ON *.*')){$broad=true;}}
    deployment_check('Dedicated least-privilege account',$config['username']==='root'||$broad?'FAIL':'NOT VERIFIED');
    deployment_check('At least one administrator',(int)$db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()>0?'PASS':'FAIL');
}catch(Throwable){deployment_check('Database inspection','FAIL');}
$origin=$options['origin']??null;
if(is_string($origin)&&extension_loaded('curl')){
    $url=parse_url($origin);
    if(!is_array($url)||($url['scheme']??'')!=='https'||isset($url['user'])||isset($url['pass'])||isset($url['query'])||isset($url['fragment'])||($url['path']??'')!=='/STUDYCLUB'){
        deployment_check('HTTPS application origin','FAIL');
    }else{
        $curl=curl_init($origin.'/login.php');curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>10,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $response=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_HTTP_CODE);$headerSize=curl_getinfo($curl,CURLINFO_HEADER_SIZE);$tlsError=curl_errno($curl);curl_close($curl);
        deployment_check('TLS transport diagnostic',$tlsError===0?'PASS':'FAIL (cURL code '.$tlsError.'; certificate/CA/hostname or transport requires operator diagnosis)');
        deployment_check('Trusted TLS login',$response!==false&&$status===200?'PASS':'FAIL');
        if($response!==false&&$status===200){
            $headers=substr($response,0,$headerSize);
            $found=preg_match('/^Set-Cookie: (__Host-STUDYCLUBSESSID=[^\r\n]*)/im',$headers,$cookie)===1;
            $secure=$found && preg_match('/;\s*path=\/(?:;|$)/i',$cookie[1])
                && preg_match('/;\s*secure(?:;|$)/i',$cookie[1])
                && preg_match('/;\s*httponly(?:;|$)/i',$cookie[1])
                && preg_match('/;\s*samesite=lax(?:;|$)/i',$cookie[1])
                && !preg_match('/;\s*domain=/i',$cookie[1]);
            deployment_check('Secure session cookie',$secure?'PASS':'FAIL');
        }
    }
}else{deployment_check('Trusted HTTPS/session acceptance','NOT VERIFIED');}
foreach(['Filesystem ACLs/private paths','Backup integrity and disposable restore','Initial administrator identity approval','Production upgrade and rollback rehearsal'] as $gate){deployment_check($gate,'NOT VERIFIED');}
echo json_encode(['checks'=>$checks,'production_ready'=>false,'scope'=>'Read-only CLI inspection; no credentials, records, grants or cookies are printed.'],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
exit(in_array('FAIL',$checks,true)?1:2);
