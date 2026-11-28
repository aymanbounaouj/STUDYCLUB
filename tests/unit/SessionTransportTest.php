<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class SessionTransportTest extends TestCase
{
    public function testSessionScopeAndCrossTransportReplay(): void
    {
        $directory = sys_get_temp_dir().'/studyclub-session-'.bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        $code = <<<'PHP'
require $argv[1];
$_SERVER['HTTPS'] = 'on';
start_studyclub_session();
$secure = [session_name(), session_get_cookie_params()];
$_SESSION['id_user'] = 1;
$oldId = session_id();
session_write_close();

$_SERVER['HTTPS'] = 'off';
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
$_SERVER['SERVER_PORT'] = 443;
session_id($oldId);
start_studyclub_session();
$http = [session_name(), session_get_cookie_params()];
$rejected = !isset($_SESSION['id_user']) && session_id() !== $oldId;
destroy_studyclub_session();
echo json_encode([$secure, $http, $rejected], JSON_THROW_ON_ERROR);
PHP;
        $process = proc_open([PHP_BINARY, '-d', 'session.save_path='.$directory, '-r', $code,
            dirname(__DIR__, 2).'/includes/session.php'], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
        self::assertIsResource($process);
        try {
            fclose($pipes[0]);
            $json = stream_get_contents($pipes[1]);
            $errors = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(0, proc_close($process));
            self::assertSame('', $errors);
            [$secure, $http, $rejected] = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
            self::assertSame('__Host-STUDYCLUBSESSID', $secure[0]);
            self::assertSame(['lifetime'=>0,'path'=>'/','domain'=>'','secure'=>true,'httponly'=>true,'samesite'=>'Lax'], $secure[1]);
            self::assertSame('STUDYCLUBSESSID', $http[0]);
            self::assertSame(['lifetime'=>0,'path'=>'/STUDYCLUB/','domain'=>'','secure'=>false,'httponly'=>true,'samesite'=>'Lax'], $http[1]);
            self::assertTrue($rejected);
        } finally {
            foreach (glob($directory.'/sess_*') ?: [] as $file) { unlink($file); }
            rmdir($directory);
        }
    }
}
