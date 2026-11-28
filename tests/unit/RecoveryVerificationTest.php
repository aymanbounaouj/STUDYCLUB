<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../includes/recovery-verification.php';
final class RecoveryVerificationTest extends TestCase
{
    private string $root;
    protected function setUp(): void {
        $this->root = sys_get_temp_dir() . '/studyclub-integrity-' . bin2hex(random_bytes(8));
        mkdir($this->root,0700);
        file_put_contents($this->root . '/synthetic.txt','synthetic verification fixture');
    }
    protected function tearDown(): void { unlink($this->root . '/synthetic.txt'); rmdir($this->root); }
    private function entry(): array { return ['path'=>'synthetic.txt','bytes'=>30,'sha256'=>hash('sha256','synthetic verification fixture')]; }
    public function testMatchingBytes(): void { self::assertSame(1,verify_recovery_files($this->root,[$this->entry()])); }
    public function testChangedBytesFail(): void { file_put_contents($this->root . '/synthetic.txt','tampered');$this->expectException(RuntimeException::class);verify_recovery_files($this->root,[$this->entry()]); }
    public function testTraversalFails(): void { $entry=$this->entry();$entry['path']='../synthetic.txt';$this->expectException(RuntimeException::class);verify_recovery_files($this->root,[$entry]); }
    public function testDuplicateFails(): void { $this->expectException(RuntimeException::class);verify_recovery_files($this->root,[$this->entry(),$this->entry()]); }
    public function testEmptyManifestFails(): void { $this->expectException(RuntimeException::class);verify_recovery_files($this->root,[]); }
    public function testMissingFileFails(): void { $entry=$this->entry();$entry['path']='absent';$this->expectException(RuntimeException::class);verify_recovery_files($this->root,[$entry]); }
    public static function unsafePaths():array {return [['/etc/passwd'],['C:\\private\\file'],['\\\\host\\share\\file'],['..\\synthetic.txt'],['nested/../../synthetic.txt'],["bad\0path"]];}
    #[\PHPUnit\Framework\Attributes\DataProvider('unsafePaths')]
    public function testUnsafePathsFail(string $path):void {$entry=$this->entry();$entry['path']=$path;$this->expectException(RuntimeException::class);verify_recovery_files($this->root,[$entry]);}
    public function testWrongDigestSameSizeFails():void {$entry=$this->entry();$entry['sha256']=str_repeat('0',64);$this->expectException(RuntimeException::class);verify_recovery_files($this->root,[$entry]);}
    public function testNegativeSizeFails():void {$entry=$this->entry();$entry['bytes']=-1;$this->expectException(RuntimeException::class);verify_recovery_files($this->root,[$entry]);}
}
