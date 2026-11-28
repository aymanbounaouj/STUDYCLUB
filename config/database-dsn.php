<?php
declare(strict_types=1);

/** Explicit ports support isolated instances without encoding DSN fragments in DB_HOST. */
function studyclub_database_dsn(array $config, ?string $database = null): string
{
    $host=$config['host']??'';$charset=$config['charset']??'utf8mb4';$database??=$config['database']??'';
    $port=filter_var($config['port']??3306,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]);
    if(!is_string($host)||preg_match('/^[A-Za-z0-9_.:-]+$/D',$host)!==1||$port===false
        ||!is_string($charset)||preg_match('/^[A-Za-z0-9_]+$/D',$charset)!==1
        ||($database!==''&&preg_match('/^[A-Za-z0-9_]{1,64}$/D',$database)!==1)){
        throw new RuntimeException('Invalid database connection configuration.');
    }
    return 'mysql:host='.$host.';port='.$port.($database===''?'':';dbname='.$database).';charset='.$charset;
}
