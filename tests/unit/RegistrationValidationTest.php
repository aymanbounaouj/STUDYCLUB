<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class RegistrationValidationTest extends TestCase
{
    public function testValidFields():void {self::assertSame([],registration_errors('Student','Fixture','synthetic@test.local',str_repeat('a',12)));}
    public function testInvalidFieldsRemainSpecific():void {self::assertSame(['nom','prenom','email','mot_de_passe'],array_keys(registration_errors('','','invalid','short')));}
    public function testOversizedNameDoesNotInvalidateOtherFields():void {self::assertSame(['nom'=>'validation.name'],registration_errors(str_repeat('a',101),'Fixture','synthetic@test.local',str_repeat('a',12)));}
    public function testPasswordByteLimit():void {self::assertSame(['mot_de_passe'=>'validation.password'],registration_errors('Student','Fixture','synthetic@test.local',str_repeat('a',73)));}
}
