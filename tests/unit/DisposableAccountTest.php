<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../product/isolation.php';
final class DisposableAccountTest extends TestCase
{
    private const TARGET='studyclub_test_membership_012345abcdef';
    public function testScopedDmlAccepted():void{self::assertTrue(disposable_grants_scoped(['GRANT USAGE ON *.* TO test','GRANT SELECT, INSERT, UPDATE, DELETE ON `'.str_replace('_','\\_',self::TARGET).'`.* TO test'],self::TARGET));}
    public static function denied():array{return [['GRANT ALL PRIVILEGES ON *.* TO test'],['GRANT SELECT ON *.* TO test'],['GRANT SELECT ON `fixture_unrelated`.* TO test'],['GRANT SELECT, CREATE ON `'.str_replace('_','\\_',self::TARGET).'`.* TO test'],['GRANT SELECT ON `'.str_replace('_','\\_',self::TARGET).'`.* TO test WITH GRANT OPTION'],['GRANT administrator TO test']];}
    #[\PHPUnit\Framework\Attributes\DataProvider('denied')]
    public function testExcessPrivilegesRejected(string $grant):void{self::assertFalse(disposable_grants_scoped([$grant],self::TARGET));}
    public function testUsageAloneRejected():void{self::assertFalse(disposable_grants_scoped(['GRANT USAGE ON *.* TO test'],self::TARGET));}
    public function testUnescapedSchemaUnderscoresAreRejected():void{self::assertFalse(disposable_grants_scoped(['GRANT SELECT ON `'.self::TARGET.'`.* TO test'],self::TARGET));}
    public function testLiteralTableScopeAccepted():void{self::assertTrue(disposable_grants_scoped(['GRANT SELECT ON `'.self::TARGET.'`.`users` TO test'],self::TARGET));}
}
