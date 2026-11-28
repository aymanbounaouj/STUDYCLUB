<?php
declare(strict_types=1);
// Private development server router, never a production Apache replacement.
if(PHP_SAPI!=='cli-server'||getenv('CI')!=='true'){http_response_code(404);exit;}
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if(!is_string($path)||!str_starts_with($path,'/STUDYCLUB/')){http_response_code(404);exit;}
$relative=substr($path,11);
if($relative===''){$relative='index.php';}
$root=realpath(__DIR__.'/../..');
$file=realpath($root.'/'.$relative);
$isPage=preg_match('~^(index|login|register|logout)\.php$|^dashboard/[a-z-]+\.php$~D',$relative)===1;
$isAsset=preg_match('~^assets/(css/[a-z0-9.-]+\.css|images/[a-z0-9.-]+\.(png|jpg|svg))$~iD',$relative)===1;
if(!$file||!is_file($file)||!str_starts_with($file,$root.DIRECTORY_SEPARATOR)||(!$isPage&&!$isAsset)){http_response_code(403);exit;}
if($isPage){$_SERVER['SCRIPT_NAME']='/STUDYCLUB/'.$relative;require $file;}
else{header('Content-Type: '.match(pathinfo($file,PATHINFO_EXTENSION)){'css'=>'text/css','png'=>'image/png','jpg'=>'image/jpeg','svg'=>'image/svg+xml',default=>'application/octet-stream'});readfile($file);}
