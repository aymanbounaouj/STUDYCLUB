<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../config/database-target.php';

final class DatabaseTargetBindingTest extends TestCase
{
    private const INSTALLATION = [
        'DB_APPROVED_HOST' => '127.0.0.1',
        'DB_APPROVED_PORT' => '33197',
        'DB_APPROVED_NAME' => 'fixture_application',
        'DB_APPROVED_ACCOUNT' => 'fixture_runtime@127.0.0.1',
        'DB_PROTECTED_NAMES' => 'historical_fixture, legacy_fixture',
    ];
    private const CONFIG = [
        'host' => '127.0.0.1', 'port' => '33197',
        'database' => 'fixture_application', 'username' => 'fixture_runtime',
    ];

    public function testAuthorizesExactInstallationIdentity(): void
    {
        $expected = ['name' => 'fixture_application', 'port' => '33197', 'account' => 'fixture_runtime@127.0.0.1'];
        self::assertSame($expected, studyclub_authorize_database(self::CONFIG, self::INSTALLATION));
        self::assertSame($expected, studyclub_authorize_database(self::CONFIG, self::INSTALLATION, 'fixture_application'));
    }

    public static function invalidConfiguration(): array
    {
        return [
            'missing private binding' => [[], [], null],
            'missing protected list' => [[], ['DB_PROTECTED_NAMES' => ''], null],
            'malformed protected list' => [[], ['DB_PROTECTED_NAMES' => 'historical_fixture,'], null],
            'protected names are case-insensitive' => [[], ['DB_PROTECTED_NAMES' => 'FIXTURE_APPLICATION'], null],
            'connection host does not match' => [['host' => 'other.example.test'], [], null],
            'socket alias refused' => [['host' => 'localhost'], ['DB_APPROVED_HOST' => 'localhost'], null],
            'invalid configured port' => [['port' => '033197'], [], null],
            'connection port does not match' => [['port' => '33198'], [], null],
            'schema override refused' => [['database' => 'other_fixture'], [], null],
            'principal override refused' => [['username' => 'another_account'], [], null],
            'root refused even with matching binding' => [['username' => 'root'], ['DB_APPROVED_ACCOUNT' => 'root@localhost'], null],
            'operator argument differs' => [[], [], 'other_fixture'],
            'operator argument missing' => [[], [], ''],
        ];
    }

    #[DataProvider('invalidConfiguration')]
    public function testRejectsUnsafeTargetBeforeConnection(array $config, array $installation, ?string $expected): void
    {
        $private = $installation === [] && $config === [] && $expected === null ? [] : $installation + self::INSTALLATION;
        $this->expectException(RuntimeException::class);
        studyclub_authorize_database($config + self::CONFIG, $private, $expected);
    }

    public static function connectedResults(): array
    {
        $row = ['db_name' => 'fixture_application', 'db_port' => 33197, 'db_account' => 'fixture_runtime@127.0.0.1'];
        return [
            'exact target' => [$row, true],
            'wrong schema' => [['db_name' => 'historical_fixture'] + $row, false],
            'wrong server port' => [['db_port' => 3306] + $row, false],
            'wrong authenticated user' => [['db_account' => 'root@localhost'] + $row, false],
            'same username but different account scope' => [['db_account' => 'fixture_runtime@%'] + $row, false],
            'missing result' => [false, false],
        ];
    }

    #[DataProvider('connectedResults')]
    public function testQueriesOnlyIdentityBeforeItReleasesConnection(array|false $row, bool $allowed): void
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('fetch')->with(PDO::FETCH_ASSOC)->willReturn($row);
        $db = $this->createMock(PDO::class);
        $db->expects(self::never())->method('exec');
        $db->expects(self::never())->method('prepare');
        $db->expects(self::once())->method('query')
            ->with('SELECT DATABASE() AS db_name, @@port AS db_port, CURRENT_USER() AS db_account')
            ->willReturn($statement);
        if (!$allowed) {
            $this->expectException(RuntimeException::class);
        }

        studyclub_verify_database_connection($db, studyclub_authorize_database(self::CONFIG, self::INSTALLATION));
    }
}
