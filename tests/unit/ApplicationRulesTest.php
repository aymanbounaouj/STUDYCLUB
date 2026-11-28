<?php
declare(strict_types=1);
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ApplicationRulesTest extends TestCase
{
    public static function calendarCases():array{return [['2028-02-29',true],['1900-02-29',false],['2030-02-31',false],['0000-01-01',false],['2030-1-01',false]];}
    #[DataProvider('calendarCases')]
    public function testStrictCalendar(string $date,bool $valid):void{self::assertSame($valid,valid_calendar_date($date));}
    public function testLiteralSearch():void{self::assertSame('%100!%!_!!%',literal_search('100%_!'));}
    public function testCsvFormulaProtection():void{foreach(['=1+1',"\t@SUM(1)","\u{200B}+1"]as $text){self::assertStringStartsWith("'",csv_cell($text));}self::assertSame('Robotics',csv_cell('Robotics'));}
    public function testPasswordByteBoundaries():void{self::assertFalse(valid_new_password(str_repeat('a',11)));self::assertTrue(valid_new_password(str_repeat('a',72)));self::assertFalse(valid_new_password(str_repeat('a',73)));}
    public function testForeignSupervisorCannotApprove():void{try{membership_transition(['id_user'=>7,'role'=>'encadrant'],['id_user'=>2,'statut'=>'pending'],8,'approve');self::fail('Foreign supervisor accepted');}catch(InvalidSubmission $e){self::assertSame(403,$e->status);}}
    public function testTerminalApplicationCannotChange():void{try{membership_transition(['id_user'=>1,'role'=>'admin'],['id_user'=>2,'statut'=>'approved'],8,'reject');self::fail('Terminal application changed');}catch(InvalidSubmission $e){self::assertSame(409,$e->status);}}
    public function testStudentCancelsOnlyOwnPendingRequest():void{self::assertSame('cancelled',membership_transition(['id_user'=>2,'role'=>'etudiant'],['id_user'=>2,'statut'=>'pending'],8,'cancel'));}
    public function testMembershipRemainsDisabled():void{self::assertFalse(MEMBERSHIP_APPLICATIONS_ENABLED);}

    public static function applicationIdBoundaries(): array
    {
        return [
            ['1', true], ['2147483647', true], ['2147483648', true],
            ['9223372036854775808', true], ['18446744073709551614', true],
            ['18446744073709551615', true], ['18446744073709551616', false],
            ['0', false], ['-1', false], ['01', false], ['1e3', false],
            ['1.0', false], ['١', false], ['', false],
        ];
    }

    #[DataProvider('applicationIdBoundaries')]
    public function testExactUnsignedApplicationIdentifier(string $id, bool $valid): void
    {
        if (!$valid) {
            $this->expectException(InvalidSubmission::class);
        }
        self::assertSame($id, validated_application_id($id));
    }
}
