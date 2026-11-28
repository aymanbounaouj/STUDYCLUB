<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../../includes/account-lifecycle.php';
final class AccountLifecycleTest extends TestCase
{
    private function admin(int $id=1):array{return ['id_user'=>$id,'role'=>'admin','is_active'=>1,'session_version'=>0];}
    public function testStudentCannotEscalate():void{$actor=$this->admin();$actor['role']='etudiant';$this->expectException(InvalidSubmission::class);account_change_policy($actor,$this->admin(2),'role','admin',2);}
    public function testInactiveAdminCannotAct():void{$actor=$this->admin();$actor['is_active']=0;$this->expectException(InvalidSubmission::class);account_change_policy($actor,$this->admin(2),'revoke',null,2);}
    public function testLastAdminCannotBeDisabled():void{$this->expectException(InvalidSubmission::class);account_change_policy($this->admin(),$this->admin(2),'disable',null,1);}
    public function testLastAdminCannotBeDemoted():void{$this->expectException(InvalidSubmission::class);account_change_policy($this->admin(),$this->admin(2),'role','encadrant',1);}
    public function testSelfDisableFailsEvenWithAnotherAdmin():void{$this->expectException(InvalidSubmission::class);account_change_policy($this->admin(),$this->admin(),'disable',null,2);}
    public function testAnotherAdminCanBeDisabledWithSurvivor():void{self::assertSame(['role'=>'admin','is_active'=>0],account_change_policy($this->admin(),$this->admin(2),'disable',null,2));}
    public function testReactivationDoesNotChangeRole():void{$target=$this->admin(2);$target['role']='encadrant';$target['is_active']=0;self::assertSame(['role'=>'encadrant','is_active'=>1],account_change_policy($this->admin(),$target,'reactivate','admin',1));}
    public function testUnknownRoleFails():void{$this->expectException(InvalidSubmission::class);account_change_policy($this->admin(),$this->admin(2),'role','superadmin',2);}
    public function testDisabledAccountRejectsCurrentSession():void{$row=$this->admin();$row['is_active']=0;self::assertFalse(account_session_valid($row,0));}
    public function testRevocationRejectsOldSession():void{$row=$this->admin();$row['session_version']=1;self::assertFalse(account_session_valid($row,0));self::assertTrue(account_session_valid($row,1));}
    public function testMissingOrMalformedStateFailsClosed():void{self::assertFalse(account_session_valid([],0));self::assertFalse(account_session_valid($this->admin(),'0'));}
    public function testDisabledServiceRejectsBeforeConnecting():void{$db=new class extends PDO{public function __construct(){}};$this->expectException(InvalidSubmission::class);account_manage($db,1,2,'disable',null,0);}
}
