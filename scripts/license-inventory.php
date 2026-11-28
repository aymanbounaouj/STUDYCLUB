<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=dirname(__DIR__);$result=['application_license'=>'UNRESOLVED: owner decision required','dependencies'=>[],'assets'=>[]];
$composer=json_decode((string)file_get_contents($root.'/composer.lock'),true,512,JSON_THROW_ON_ERROR);
foreach(array_merge($composer['packages']??[],$composer['packages-dev']??[]) as $package){$result['dependencies'][]=['ecosystem'=>'composer','name'=>$package['name'],'version'=>$package['version'],'licenses'=>$package['license']??['UNVERIFIED']];}
$npm=json_decode((string)file_get_contents($root.'/package-lock.json'),true,512,JSON_THROW_ON_ERROR);
foreach($npm['packages'] as $path=>$package){if($path===''){continue;}$result['dependencies'][]=['ecosystem'=>'npm','name'=>preg_replace('~^.*node_modules/~','',$path),'version'=>$package['version'],'licenses'=>[$package['license']??'UNVERIFIED']];}
foreach(glob($root.'/assets/images/*')?:[] as $path){if(is_file($path)){$result['assets'][]=['path'=>'assets/images/'.basename($path),'sha256'=>hash_file('sha256',$path),'rights'=>'UNVERIFIED: ownership or redistribution grant required'];}}
echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
