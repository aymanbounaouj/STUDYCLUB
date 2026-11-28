<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=dirname(__DIR__);$catalogs=[];
foreach(['fr','en','ar'] as $locale){$catalogs[$locale]=require $root.'/locales/'.$locale.'.php';}
$files=array_merge(['index.php','login.php','register.php','includes/header.php','includes/footer.php','includes/product.php','includes/error-handler.php','includes/account-views.php'],array_map(fn($p)=>'dashboard/'.basename($p),glob($root.'/dashboard/*.php')?:[]));
$raw=[];$keys=[];
foreach($files as $file){
    $source=(string)file_get_contents($root.'/'.$file);
    preg_match_all('/\bt\(\s*[\'"]([^\'"]+)[\'"]\s*(?=[,)])/',$source,$matches);$keys=array_merge($keys,$matches[1]);
    $chunks=[];$markup='';
    foreach(token_get_all($source) as $token){
        if(!is_array($token)){continue;}
        if($token[0]===T_INLINE_HTML){$markup.=$token[1];}
        elseif($token[0]===T_OPEN_TAG||$token[0]===T_OPEN_TAG_WITH_ECHO){$markup.='__DYNAMIC__';}
        elseif($token[0]===T_CONSTANT_ENCAPSED_STRING&&preg_match('/<\/?[a-z]/i',$token[1])){
            preg_match_all('/>([^<>]+)</',$token[1],$inline);
            foreach($inline[1] as $copy){$chunks[]=[$copy,$token[2],false];}
        }
    }
    $chunks[]=[$markup,1,true];
    foreach($chunks as [$text,$line,$fullMarkup]){
        $text=preg_replace('/<!--.*?-->/s','',$text)??'';
        $segments=$fullMarkup?(preg_split('/<[^>]*>/',$text)?:[]):[$text];
        if($fullMarkup){preg_match_all('/(?:placeholder|aria-label|alt)="([^"]*)"/',$text,$attrs);$segments=array_merge($segments,$attrs[1]);}
        foreach($segments as $segment){
            $segment=str_replace('__DYNAMIC__','',$segment);
            $segment=trim($segment," \t\r\n\"'<>/=.·—©");
            if($segment===''||preg_match('/[\p{L}]/u',$segment)!==1||str_contains($segment,'$')||str_contains($segment,'t(')){continue;}
            // Proper name/format labels intentionally remain invariant across languages.
            if(in_array($segment,['STUDYCLUB','- STUDYCLUB','Pagination','CSV'],true)){continue;}
            $raw[]=['file'=>$file,'line'=>$line,'text'=>$segment];
        }
    }
}
$coverage=[];
foreach($catalogs as $locale=>$catalog){
    $missing=array_values(array_diff(array_keys($catalogs['fr']),array_keys($catalog)));
    $missingReferences=array_values(array_diff(array_unique($keys),array_keys($catalog)));
    $empty=array_keys(array_filter($catalog,fn($value)=>!is_string($value)||trim($value)===''));
    $placeholders=[];foreach($catalogs['fr'] as $key=>$value){preg_match_all('/\{[a-z_]+\}/',$value,$expected);preg_match_all('/\{[a-z_]+\}/',$catalog[$key]??'',$actual);if($expected[0]!==$actual[0]){$placeholders[]=$key;}}
    $coverage[$locale]=['keys'=>count($catalog),'missing_keys'=>count($missing),'missing_literal_references'=>count($missingReferences),'empty_values'=>count($empty),'placeholder_mismatches'=>count($placeholders)];
}
echo json_encode(['scope'=>'Static rendered HTML segments and literal translation references; dynamic data and PHP-computed prose require manual review.','files'=>count($files),'languages'=>$coverage,'raw_rendered_segments'=>count($raw),'raw_segments'=>$raw],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
foreach($coverage as $row){if($row['missing_keys']+$row['missing_literal_references']+$row['empty_values']+$row['placeholder_mismatches']>0){exit(1);}}
exit($raw?1:0);
