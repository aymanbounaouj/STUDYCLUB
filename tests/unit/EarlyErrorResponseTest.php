<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class EarlyErrorResponseTest extends TestCase
{
    public function testUnexpectedExceptionLogsOnlyDiagnosticMetadata(): void
    {
        $code = <<<'PHP'
require $argv[1];
require $argv[2];
ini_set('error_log', '');
app_log_throwable(new RuntimeException("synthetic-private-message\nsynthetic-forged-line"));
app_log_throwable(new PDOException('synthetic-db-secret'));
PHP;
        $root = dirname(__DIR__, 2);
        $process = proc_open([PHP_BINARY, '-r', $code, $root.'/includes/output.php', $root.'/includes/error-handler.php'],
            [0=>['pipe','r'], 1=>['pipe','w'], 2=>['pipe','w']], $pipes);
        self::assertIsResource($process);
        fclose($pipes[0]);
        $body = stream_get_contents($pipes[1]);
        $logs = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        self::assertSame(0, proc_close($process));
        self::assertSame('', $body);
        self::assertSame(2, substr_count($logs, 'Application operation failed'));
        self::assertStringNotContainsString('synthetic-', $logs);
    }

    public static function initializationStates():array{return [[''],['function translated_copy(string $s):string{throw new RuntimeException("Synthetic catalog failure");}']];}
    #[\PHPUnit\Framework\Attributes\DataProvider('initializationStates')]
    public function testCompleteErrorWithoutWorkingCatalog(string $setup):void{
        $root=dirname(__DIR__,2);
        $process=proc_open([PHP_BINARY,'-r',$setup.'require $argv[1];require $argv[2];app_safe_error_response();',$root.'/includes/output.php',$root.'/includes/error-handler.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($process);fclose($pipes[0]);$body=stream_get_contents($pipes[1]);$stderr=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        self::assertSame(0,proc_close($process));self::assertSame('',$stderr);self::assertStringContainsString('Retour au tableau de bord',$body);self::assertStringEndsWith('</body></html>',$body);
    }
}
