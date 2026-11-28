<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=dirname(__DIR__);$files=[];
$walk=function(string $directory)use(&$walk,&$files):void{
    foreach(new DirectoryIterator($directory)as $entry){
        if($entry->isDot()||$entry->isLink()){continue;}
        if($entry->isDir()){if(!in_array($entry->getFilename(),['.git','vendor','node_modules','storage','test-results','playwright-report'],true)){$walk($entry->getPathname());}}
        elseif($entry->getExtension()==='php'){$files[]=$entry->getPathname();}
    }
};$walk($root);sort($files);$failed=0;
foreach($files as $file){$process=proc_open([PHP_BINARY,'-l',$file],[1=>['pipe','w'],2=>['pipe','w']],$pipes);if(!is_resource($process)){throw new RuntimeException('Cannot run PHP lint');}stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);if(proc_close($process)!==0){$failed++;echo 'FAIL|'.substr($file,strlen($root)+1).PHP_EOL;}}
echo 'PHP_LINT|TOTAL='.count($files).'|PASSED='.(count($files)-$failed).'|FAILED='.$failed.PHP_EOL;exit($failed?1:0);
