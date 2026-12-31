<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\ResourceModel;

use CommerceMigration\Mapper\Assess\DuplicateCountMapper;
use CommerceMigration\Mapper\Assess\UniqueKeyMapper;
use CommerceMigration\Mapper\Assess\UsageItemMapper;
use CommerceMigration\Mapper\Assess\VersionCountsMapper;
use CommerceMigration\Mapper\Verify\ForeignKeyMapper;
use CommerceMigration\Mapper\Verify\TableHashMapper;
use CommerceMigration\ResourceModel\Assess\MysqlDatabaseReader;
use CommerceMigration\ResourceModel\Verify\MysqlVerifyReader;
use PHPUnit\Framework\TestCase;

/**
 * Every statement the reader sends only reads. This does not run the SQL on a server.
 */
final class MysqlDatabaseReaderTest extends TestCase
{
    public function testOnlySelectStatementsAreSent(): void
    {
        $sent = [];
        $statement = $this->createStub(\PDOStatement::class);
        $statement->method('fetch')->willReturn(['total_rows' => 1, 'ids' => 1, 'mismatched' => 0, 'not_live' => 0, 'future' => 0]);
        $statement->method('fetchAll')->willReturn([]);
        $statement->method('fetchColumn')->willReturn(0);
        $connection = $this->createStub(\PDO::class);
        $record = function (string $sql) use (&$sent, $statement): \PDOStatement {
            $sent[] = $sql;

            return $statement;
        };
        $connection->method('query')->willReturnCallback($record);
        $connection->method('prepare')->willReturnCallback($record);
        $connection->method('quote')->willReturn("'x'");
        $connection->method('exec')->willReturnCallback(fn () => self::fail('exec() must not be used.'));
        $countsMapper = new VersionCountsMapper();
        $usageMapper = new UsageItemMapper();
        $keyMapper = new UniqueKeyMapper();
        $duplicateMapper = new DuplicateCountMapper();
        $reader = new MysqlDatabaseReader($connection, '', $countsMapper, $usageMapper, $keyMapper, $duplicateMapper);
        $key = $keyMapper->map(['table' => 't', 'name' => 'U', 'columns' => ['`a`'], 'indexes' => ['U']]);

        $reader->tables();
        $reader->uniqueKeys();
        $reader->duplicateCount($key);
        $reader->rowIdTables();
        $reader->rowIdChildren(['cms_page']);
        $reader->versionCounts('cms_page', 'page_id', 1);
        $reader->countRows('cms_page', 5);
        $reader->sizeInBytes();
        $reader->paymentMethods();
        $reader->shippingCarriers();
        $reader->enabledCodes('payment');

        self::assertGreaterThan(8, count($sent));
        self::assertSame([], preg_grep('#^SELECT\b#', $sent, PREG_GREP_INVERT));
    }

    public function testVerifyReaderSendsOnlyReadingStatements(): void
    {
        $sent = [];
        $statement = $this->createStub(\PDOStatement::class);
        $statement->method('fetch')->willReturn(['rows_total' => 0, 'rows_hashed' => 0, 'digest_sum' => 0, 'digest_xor' => 0]);
        $statement->method('fetchAll')->willReturn([]);
        $statement->method('fetchColumn')->willReturn('shop');
        $connection = $this->createStub(\PDO::class);
        $record = function (string $sql) use (&$sent, $statement): \PDOStatement {
            $sent[] = $sql;

            return $statement;
        };
        $connection->method('query')->willReturnCallback($record);
        $connection->method('quote')->willReturn("'x'");
        $connection->method('exec')->willReturnCallback(fn () => self::fail('exec() must not be used.'));
        $hashMapper = new TableHashMapper();
        $foreignKeyMapper = new ForeignKeyMapper();
        $reader = new MysqlVerifyReader($connection, '', $hashMapper, $foreignKeyMapper);

        $reader->identity();
        foreach ($reader->sections() as $section) {
            $reader->structure($section);
        }

        $reader->fullTables();
        $reader->columns('t');
        $reader->tableHash('t', ['a']);
        $reader->checkTable('t');
        $reader->foreignKeys();
        $reader->indexNames('t');
        $reader->totals();

        self::assertGreaterThan(15, count($sent));
        self::assertSame([], preg_grep('#^(SELECT|CHECK TABLE)\b#', $sent, PREG_GREP_INVERT));
    }
}
