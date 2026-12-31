<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel;

use CommerceMigration\Data\Assess\DatabaseConfig;
use CommerceMigration\Exception\AssessException;
use CommerceMigration\Mapper\Assess\DuplicateCountMapper;
use CommerceMigration\Mapper\Assess\UniqueKeyMapper;
use CommerceMigration\Mapper\Assess\UsageItemMapper;
use CommerceMigration\Mapper\Assess\VersionCountsMapper;
use CommerceMigration\Mapper\Verify\ForeignKeyMapper;
use CommerceMigration\Mapper\Verify\TableHashMapper;
use CommerceMigration\ResourceModel\Assess\DatabaseReaderInterface;
use CommerceMigration\ResourceModel\Assess\MysqlDatabaseReader;
use CommerceMigration\ResourceModel\Verify\MysqlVerifyReader;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;

/**
 * Connects in a read-only session, except createWriter().
 */
class ReaderFactory
{
    /**
     * @param DatabaseConfig $config
     * @return DatabaseReaderInterface
     */
    public function create(DatabaseConfig $config): DatabaseReaderInterface
    {
        $connection = $this->connect($config);
        $countsMapper = new VersionCountsMapper();
        $usageMapper = new UsageItemMapper();
        $prefix = (string) $config->getTablePrefix();
        $keyMapper = new UniqueKeyMapper();
        $duplicateMapper = new DuplicateCountMapper();
        $reader = new MysqlDatabaseReader(
            $connection,
            $prefix,
            $countsMapper,
            $usageMapper,
            $keyMapper,
            $duplicateMapper
        );

        return $reader;
    }

    /**
     * @param DatabaseConfig $config
     * @return VerifyReaderInterface
     */
    public function createVerifier(DatabaseConfig $config): VerifyReaderInterface
    {
        $connection = $this->connect($config);
        // Without this, auto increment values come from a cache that may be a day old.
        $connection->exec('SET SESSION information_schema_stats_expiry = 0');
        $hashMapper = new TableHashMapper();
        $foreignKeyMapper = new ForeignKeyMapper();
        $prefix = (string) $config->getTablePrefix();
        $reader = new MysqlVerifyReader($connection, $prefix, $hashMapper, $foreignKeyMapper);

        return $reader;
    }

    /**
     * The only writable connection, for the conversion of a verified copy.
     */
    public function createWriter(DatabaseConfig $config): \PDO
    {
        $connection = $this->connect($config, false);
        $connection->exec('SET SESSION information_schema_stats_expiry = 0');
        // Old stores hold zero dates. A table rebuild must keep them as they are, not refuse them.
        $connection->exec(
            "SET SESSION sql_mode = REPLACE(REPLACE(@@sql_mode, 'NO_ZERO_DATE', ''), 'NO_ZERO_IN_DATE', '')"
        );

        return $connection;
    }

    private function connect(DatabaseConfig $config, bool $readOnly = true): \PDO
    {
        $address = $config->getSocket() === ''
            ? 'host=' . $config->getHost() . ';port=' . $config->getPort()
            : 'unix_socket=' . $config->getSocket();
        $options = [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ];

        try {
            $dsn = 'mysql:' . $address . ';dbname=' . $config->getDatabase() . ';charset=utf8mb4';
            $connection = new \PDO($dsn, $config->getUser(), $config->getPassword(), $options);
            if ($readOnly) {
                $connection->exec('SET SESSION TRANSACTION READ ONLY');
            }
        } catch (\PDOException $exception) {
            throw new AssessException('Cannot connect to the database (code ' . $exception->getCode() . ').');
        }

        return $connection;
    }
}
