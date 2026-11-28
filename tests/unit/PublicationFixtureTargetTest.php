<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../product/test-target.php';

final class PublicationFixtureTargetTest extends TestCase
{
    private const DATABASE = 'studyclub_test_accounts_012345abcdef';
    private const PORT = '33197';
    private const DIRECTORY = '/synthetic-fixtures/run/data';
    private const USER = 'fixture_writer';
    private array $saved = [];

    protected function setUp(): void
    {
        $this->withEnvironment('APP_ENV', 'test');
        $this->withEnvironment('STUDYCLUB_APPROVED_ISOLATED_TARGET', self::DATABASE);
        $this->withEnvironment('STUDYCLUB_ISOLATED_PORT', self::PORT);
        $this->withEnvironment('STUDYCLUB_ISOLATED_DATADIR', self::DIRECTORY);
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $key => $value) {
            putenv($value === false ? $key : $key.'='.$value);
        }
    }

    public static function configurationRejections(): array
    {
        return [
            'production environment' => ['APP_ENV', 'production', []],
            'unmarked environment' => ['APP_ENV', null, []],
            'missing approval' => ['STUDYCLUB_APPROVED_ISOLATED_TARGET', null, []],
            'wrong approval' => ['STUDYCLUB_APPROVED_ISOLATED_TARGET', 'other_database', []],
            'ordinary institution database' => [null, null, ['database' => 'institution_primary']],
            'synthetic name with wrong suffix' => [null, null, ['database' => 'studyclub_test_accounts_invalid']],
            'remote host' => [null, null, ['host' => 'database.example.test']],
            'implicit socket' => [null, null, ['host' => 'localhost']],
            'default database port' => ['STUDYCLUB_ISOLATED_PORT', '3306', ['port' => '3306']],
            'mismatched explicit port' => ['STUDYCLUB_ISOLATED_PORT', '33198', []],
            'absent data directory' => ['STUDYCLUB_ISOLATED_DATADIR', null, []],
            'relative data directory' => ['STUDYCLUB_ISOLATED_DATADIR', 'data', []],
            'noncanonical data directory' => ['STUDYCLUB_ISOLATED_DATADIR', '/sandbox/../data', []],
            'root account' => [null, null, ['username' => 'ROOT']],
            'missing explicit password' => [null, null, ['password' => false]],
        ];
    }

    #[DataProvider('configurationRejections')]
    public function testRefusesUnsafeConfigurationBeforeDatabaseQueries(?string $key, ?string $value, array $configOverride): void
    {
        if ($key !== null) {
            $this->withEnvironment($key, $value);
        }
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::never())->method('query');

        $this->expectExceptionMessage('Explicit isolated test configuration required.');
        require_test_target($pdo, $configOverride + $this->configuration());
    }

    public static function connectionRejections(): array
    {
        $prefix = [
            'SELECT @@datadir' => self::DIRECTORY.'/',
            'SELECT @@port' => (int)self::PORT,
        ];

        return [
            'mismatched data directory' => [['SELECT @@datadir' => '/another/data/']],
            'Unix paths differing in case' => [['SELECT @@datadir' => '/synthetic-fixtures/Run/data/']],
            'mismatched server port' => [array_replace($prefix, ['SELECT @@port' => 33198])],
            'wrong selected database' => [$prefix + ['SELECT DATABASE()' => 'institution_primary']],
            'root authenticated' => [$prefix + ['SELECT DATABASE()' => self::DATABASE, 'SELECT CURRENT_USER()' => 'root@localhost']],
            'unexpected authenticated account' => [$prefix + ['SELECT DATABASE()' => self::DATABASE, 'SELECT CURRENT_USER()' => 'unexpected@localhost']],
            'excessive grants' => [$prefix + [
                'SELECT DATABASE()' => self::DATABASE,
                'SELECT CURRENT_USER()' => self::USER.'@localhost',
                'SHOW GRANTS' => ['GRANT CREATE ON `'.self::DATABASE.'`.`users` TO fixture_writer'],
            ]],
        ];
    }

    #[DataProvider('connectionRejections')]
    public function testRejectsMismatchedDatabaseIdentityOrPrivileges(array $answers): void
    {
        $this->expectException(RuntimeException::class);
        require_test_target($this->mockDatabase($answers), $this->configuration());
    }

    public function testAllowsVerifiedDisposableIdentityAndScopedGrants(): void
    {
        $pdo = $this->mockDatabase([
            'SELECT @@datadir' => self::DIRECTORY.'/',
            'SELECT @@port' => (int)self::PORT,
            'SELECT DATABASE()' => self::DATABASE,
            'SELECT CURRENT_USER()' => self::USER.'@localhost',
            'SHOW GRANTS' => ['GRANT SELECT, INSERT, UPDATE, DELETE ON `'.self::DATABASE.'`.`users` TO fixture_writer'],
        ]);
        require_test_target($pdo, $this->configuration());
    }

    private function configuration(): array
    {
        return [
            'database' => self::DATABASE,
            'port' => self::PORT,
            'host' => '127.0.0.1',
            'username' => self::USER,
            'password' => 'synthetic-placeholder',
        ];
    }

    private function withEnvironment(string $key, ?string $value): void
    {
        if (!array_key_exists($key, $this->saved)) {
            $this->saved[$key] = getenv($key);
        }
        putenv($value === null ? $key : $key.'='.$value);
    }

    private function mockDatabase(array $answers): PDO
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::exactly(count($answers)))->method('query')
            ->willReturnCallback(function (string $query) use (&$answers): PDOStatement {
                self::assertSame(array_key_first($answers), $query);
                $value = array_shift($answers);
                $statement = $this->createMock(PDOStatement::class);
                if (is_array($value)) {
                    $statement->expects(self::once())->method('fetchAll')->with(PDO::FETCH_COLUMN)->willReturn($value);
                } else {
                    $statement->expects(self::once())->method('fetchColumn')->willReturn($value);
                }
                return $statement;
            });
        $pdo->expects(self::never())->method('exec');
        $pdo->expects(self::never())->method('prepare');
        return $pdo;
    }
}
