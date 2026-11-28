<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../../config/database-dsn.php';
require_once __DIR__.'/../product/test-target.php';
final class DatabaseConfigurationTest extends TestCase
{
    public function testDefaultAndIsolatedPorts():void{
        $c=['host'=>'127.0.0.1','database'=>'studyclub_test_accounts_123456789abc','charset'=>'utf8mb4'];
        self::assertStringContainsString(';port=3306;',studyclub_database_dsn($c));$c['port']='33317';self::assertStringContainsString(';port=33317;',studyclub_database_dsn($c));
    }
    public function testRejectsPortAndHostDsnInjection():void{
        foreach([['host'=>'127.0.0.1;dbname=fixture_untouched'],['host'=>'localhost','port'=>'33317;dbname=fixture_untouched'],['host'=>'localhost','port'=>0],['host'=>'localhost','port'=>65536]] as $c){try{studyclub_database_dsn($c+['database'=>'test','charset'=>'utf8mb4']);self::fail('Invalid DSN accepted');}catch(RuntimeException){self::assertTrue(true);}}
    }
    public function testOriginalAndUnapprovedTargetsFailBeforeQueries():void{
        $db=new class extends PDO{public function __construct(){}};
        foreach(['institution_primary','INSTITUTION_PRIMARY','institution','studyclub_test_accounts_000000000000'] as $target){try{require_test_target($db,['database'=>$target]);self::fail('Unsafe target accepted');}catch(RuntimeException){self::assertTrue(true);}}
    }
}
