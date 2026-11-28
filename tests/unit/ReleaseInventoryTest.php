<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../scripts/release-preflight.php';
final class ReleaseInventoryTest extends TestCase
{
    private string $root;
    protected function setUp(): void { $this->root=sys_get_temp_dir().'/studyclub-release-'.bin2hex(random_bytes(8));mkdir($this->root,0700);file_put_contents($this->root.'/index.php','synthetic source');file_put_contents($this->root.'/.env','synthetic private'); }
    protected function tearDown(): void { unlink($this->root.'/index.php');unlink($this->root.'/.env');if(is_file($this->root.'/.env.example')){unlink($this->root.'/.env.example');}rmdir($this->root); }
    public function testOnlyAllowlistedBytesAreInventoried():void { $files=release_inventory($this->root,['index.php']);self::assertCount(1,$files);self::assertSame(hash('sha256','synthetic source'),$files[0]['sha256']); }
    public function testAllCurrentRuntimeSourcesAndPreparedMigrationsAreAccountedFor():void {
        $root=dirname(__DIR__,2);$allowlist=json_decode((string)file_get_contents($root.'/release-files.json'),true,512,JSON_THROW_ON_ERROR);
        $required=['index.php','login.php','logout.php','register.php','assets/css/style.css','assets/images/logo.png','scripts/provision-administrator.php'];
        foreach(['includes','config','dashboard','locales','migrations'] as $directory){foreach(glob($root.'/'.$directory.'/*')?:[] as $path){if(is_file($path)&&in_array(pathinfo($path,PATHINFO_EXTENSION),['php','sql'],true)){$required[]=$directory.'/'.basename($path);}}}
        $previewOnly=['tests/product/lifecycle-preview.php','migrations/003_lifecycle_preview.sql'];
        self::assertSame(['migrations/003_lifecycle_preview.sql'],array_values(array_diff($required,$allowlist)));
        self::assertSame([],array_values(array_intersect($previewOnly,$allowlist)));
        self::assertCount(count($allowlist),release_inventory($root,$allowlist));
    }
    public static function forbidden():array { return [['.env'],['../index.php'],['C:/index.php'],['storage/cache/a.php'],['sql/schema.sql'],['tests/fixture.php'],['backup.php'],['index.php/../../outside'],['index.php:stream']]; }
    #[\PHPUnit\Framework\Attributes\DataProvider('forbidden')]
    public function testRejectsForbiddenPaths(string $path):void { $this->expectException(RuntimeException::class);release_inventory($this->root,[$path]); }
    public function testCaseInsensitiveDuplicatesFail():void { $this->expectException(RuntimeException::class);release_inventory($this->root,['index.php','INDEX.php']); }
    public function testMissingFileFails():void { $this->expectException(RuntimeException::class);release_inventory($this->root,['absent.php']); }
    public function testPrivateKeyMarkerFailsWithoutPrintingContent():void {file_put_contents($this->root.'/index.php','-----BEGIN PRIVATE KEY-----');$this->expectException(RuntimeException::class);release_inventory($this->root,['index.php']);}
    public function testUnexpectedPrivateFileNeverIncluded():void { self::assertSame(['index.php'],array_column(release_inventory($this->root,['index.php']),'path')); }
    public function testExampleWithNonPlaceholderSecretFails():void {file_put_contents($this->root.'/.env.example',"DB_PASS=synthetic-non-placeholder\nRATE_LIMIT_KEY=synthetic-non-placeholder\n");$this->expectException(RuntimeException::class);release_inventory($this->root,['.env.example']);}
    public function testDuplicateExampleSecretCannotHideAfterPlaceholder():void {file_put_contents($this->root.'/.env.example',"DB_PASS=your_database_password\nRATE_LIMIT_KEY=replace_with_a_random_secret_of_at_least_32_characters\nDB_PASS=synthetic-private-value\n");$this->expectException(RuntimeException::class);release_inventory($this->root,['.env.example']);}
}
