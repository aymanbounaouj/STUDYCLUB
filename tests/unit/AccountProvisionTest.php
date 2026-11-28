<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../../includes/account-lifecycle.php';
require_once __DIR__.'/../../includes/account-views.php';
require_once __DIR__.'/../../includes/output.php';
require_once __DIR__.'/../../includes/csrf.php';
final class AccountProvisionTest extends TestCase
{
    public function testFailedConfirmationIsRateLimitedBeforeFurtherOperations():void{
        require_once __DIR__.'/../../includes/rate-limiter.php';
        $directory=sys_get_temp_dir().'/studyclub-confirmation-'.bin2hex(random_bytes(12));
        $limiter=new LoginRateLimiter(['rate_limit_key'=>bin2hex(random_bytes(32)),'storage_directory'=>$directory,'identifier_limit'=>2,'ip_limit'=>10]);
        $calls=0;
        $previousAddress=$_SERVER['REMOTE_ADDR']??null;$_SERVER['REMOTE_ADDR']='127.0.0.1';
        try{
            foreach([403,403,429] as $expected){
                try{account_confirmed_operation(123,static function()use(&$calls):void{$calls++;throw new InvalidSubmission(403);},$limiter);self::fail('Confirmation accepted');}
                catch(InvalidSubmission $error){self::assertSame($expected,$error->status);}
            }
            self::assertSame(2,$calls);
        }finally{if($previousAddress===null){unset($_SERVER['REMOTE_ADDR']);}else{$_SERVER['REMOTE_ADDR']=$previousAddress;}foreach(glob($directory.'/*')?:[] as $file){unlink($file);}rmdir($directory);}
    }
    public function testOnlyExistingRolesAreProvisioned():void{
        foreach(['admin','encadrant','etudiant'] as $role){self::assertSame([],account_provision_errors('Test','Synthetic','synthetic@example.test','synthetic-password',$role));}
        self::assertSame('account.invalid_role',account_provision_errors('Test','Synthetic','synthetic@example.test','synthetic-password','superadmin')['role']);
        self::assertNotEmpty(account_provision_errors('','','invalid','short','admin'));
    }
    public function testConfirmationRejectsWrongPasswordAndInactiveOrDemotedActor():void{
        $actor=['role'=>'admin','is_active'=>1,'mot_de_passe'=>password_hash('synthetic-confirmation',PASSWORD_DEFAULT)];
        account_assert_actor($actor,'synthetic-confirmation');
        foreach([[$actor,'wrong'],[array_replace($actor,['is_active'=>0]),'synthetic-confirmation'],[array_replace($actor,['role'=>'encadrant']),'synthetic-confirmation']] as [$record,$password]){
            try{account_assert_actor($record,$password);self::fail('Confirmation accepted');}catch(InvalidSubmission $error){self::assertSame(403,$error->status);}
        }
    }
    public function testProvisioningGatePrecedesAnyDatabaseQuery():void{
        $db=new class extends PDO{public function __construct(){} public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs):PDOStatement|false{throw new LogicException('Database touched');}};
        try{account_provision($db,1,'Synthetic','Test','test@example.test','synthetic-password','admin','synthetic-confirmation');self::fail('Disabled gate accepted');}catch(InvalidSubmission $error){self::assertSame(503,$error->status);}
    }
    public function testFormsEscapeRetainedValuesAndNeverRetainPasswords():void{
        foreach(['fr','en','ar'] as $locale){
            $_SESSION=['locale'=>$locale];foreach(['revoke','role','disable','reactivate','provision','bootstrap'] as $action){self::assertArrayHasKey('account.action_'.$action,translation_catalog($locale));}ob_start();render_account_provision_form(['nom'=>'<script>unsafe</script>','mot_de_passe'=>'private-sentinel','current_password'=>'private-sentinel'],['mot_de_passe'=>'Synthetic error']);$html=(string)ob_get_clean();
            self::assertStringNotContainsString('<script>',$html);self::assertStringContainsString('&lt;script&gt;',$html);self::assertStringNotContainsString('private-sentinel',$html);
            self::assertSame(1,substr_count($html,'aria-describedby="password-help error-mot_de_passe"'));self::assertStringContainsString('id="error-mot_de_passe"',$html);
            self::assertStringNotContainsString('account.',$html);
            ob_start();render_account_manage_form(['prenom'=>'Synthetic','nom'=>'<b>name</b>','role'=>'admin','is_active'=>0,'session_version'=>3],['current_password'=>'private-sentinel'],[]);$manage=(string)ob_get_clean();
            self::assertStringContainsString('value="reactivate"',$manage);self::assertStringNotContainsString('value="disable"',$manage);self::assertStringNotContainsString('private-sentinel',$manage);self::assertStringNotContainsString('<b>',$manage);self::assertStringNotContainsString('account.',$manage);
        }
    }
}
