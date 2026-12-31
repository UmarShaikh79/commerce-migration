<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Assess;

use CommerceMigration\Data\Assess\DuplicateCount;
use CommerceMigration\Data\Assess\UniqueKey;
use CommerceMigration\Data\Assess\UsageItem;
use CommerceMigration\Data\Assess\VersionCounts;
use CommerceMigration\Mapper\Assess\DuplicateCountMapper;
use CommerceMigration\Mapper\Assess\UniqueKeyMapper;
use CommerceMigration\Mapper\Assess\UsageItemMapper;
use CommerceMigration\Mapper\Assess\VersionCountsMapper;

/**
 * SELECT statements only. No customer columns are read.
 */
class MysqlDatabaseReader implements DatabaseReaderInterface
{
    /** @var \PDO */
    protected \PDO $connection;

    /** @var string */
    protected string $prefix;

    /** @var \CommerceMigration\Mapper\Assess\VersionCountsMapper */
    private VersionCountsMapper $countsMapper;

    /** @var \CommerceMigration\Mapper\Assess\UsageItemMapper */
    private UsageItemMapper $usageMapper;

    /** @var \CommerceMigration\Mapper\Assess\UniqueKeyMapper */
    private UniqueKeyMapper $keyMapper;

    /** @var \CommerceMigration\Mapper\Assess\DuplicateCountMapper */
    private DuplicateCountMapper $duplicateMapper;

    public function __construct(
        \PDO $connection,
        string $prefix,
        VersionCountsMapper $countsMapper,
        UsageItemMapper $usageMapper,
        UniqueKeyMapper $keyMapper,
        DuplicateCountMapper $duplicateMapper
    ) {
        $this->connection = $connection;
        $this->prefix = $prefix;
        $this->countsMapper = $countsMapper;
        $this->usageMapper = $usageMapper;
        $this->keyMapper = $keyMapper;
        $this->duplicateMapper = $duplicateMapper;
    }

    public function tables(): array
    {
        $sql = 'SELECT table_name FROM information_schema.tables'
            . " WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'";

        return $this->unprefixed($this->column($sql));
    }

    public function rowIdTables(): array
    {
        $sql = 'SELECT c.table_name FROM information_schema.columns c'
            . ' JOIN information_schema.tables t ON t.table_schema = c.table_schema AND t.table_name = c.table_name'
            . " WHERE c.table_schema = DATABASE() AND c.column_name = 'row_id' AND t.table_type = 'BASE TABLE'";

        return $this->unprefixed($this->column($sql));
    }

    public function rowIdChildren(array $parents): array
    {
        $names = [];
        foreach ($parents as $parent) {
            $names[] = $this->connection->quote($this->prefix . $parent);
        }

        $sql = 'SELECT DISTINCT table_name FROM information_schema.key_column_usage'
            . " WHERE table_schema = DATABASE() AND referenced_column_name = 'row_id'"
            . ' AND referenced_table_name IN (' . implode(',', $names) . ')';

        return $this->unprefixed($this->column($sql));
    }

    public function versionCounts(string $table, string $idColumn, int $now): VersionCounts
    {
        $name = $this->identifier($this->prefix . $table);
        $id = $this->identifier($idColumn);
        $live = sprintf('(created_in <= %d AND updated_in > %d)', $now, $now);
        $sql = 'SELECT COUNT(*) AS total_rows, COUNT(DISTINCT ' . $id . ') AS ids,'
            . ' SUM(row_id <> ' . $id . ') AS mismatched, SUM(NOT ' . $live . ') AS not_live,'
            . ' SUM(created_in > ' . $now . ') AS future FROM ' . $name;
        $row = (array) $this->connection->query($sql)->fetch(\PDO::FETCH_ASSOC);

        $perId = 'SELECT COUNT(*) FROM (SELECT ' . $id . ' FROM ' . $name . ' GROUP BY ' . $id
            . ' HAVING SUM(' . $live . ')';
        $row['multiple_live'] = $this->connection->query($perId . ' > 1) grouped')->fetchColumn();
        $row['none_live'] = $this->connection->query($perId . ' = 0) grouped')->fetchColumn();

        return $this->countsMapper->map($row);
    }

    public function countRows(string $table, int $limit): int
    {
        $name = $this->identifier($this->prefix . $table);
        $sql = sprintf('SELECT COUNT(*) FROM (SELECT 1 FROM %s LIMIT %d) limited', $name, $limit + 1);

        return (int) $this->connection->query($sql)->fetchColumn();
    }

    public function sizeInBytes(): int
    {
        $sql = 'SELECT SUM(data_length + index_length) FROM information_schema.tables'
            . ' WHERE table_schema = DATABASE()';

        return (int) $this->connection->query($sql)->fetchColumn();
    }

    public function paymentMethods(): array
    {
        $sql = 'SELECT method AS name, COUNT(*) AS value FROM '
            . $this->identifier($this->prefix . 'sales_order_payment') . ' GROUP BY method ORDER BY value DESC';

        return $this->usage('Orders per payment method', $sql);
    }

    public function shippingCarriers(): array
    {
        $sql = "SELECT SUBSTRING_INDEX(shipping_method, '_', 1) AS name, COUNT(*) AS value FROM "
            . $this->identifier($this->prefix . 'sales_order') . ' GROUP BY name ORDER BY value DESC';

        return $this->usage('Orders per carrier (code up to the first underscore)', $sql);
    }

    public function enabledCodes(string $section): array
    {
        $table = $this->identifier($this->prefix . 'core_config_data');
        $statement = $this->connection->prepare(
            "SELECT DISTINCT SUBSTRING_INDEX(SUBSTRING_INDEX(path, '/', 2), '/', -1) FROM " . $table
            . " WHERE path LIKE ? AND value = '1' ORDER BY 1"
        );
        $statement->execute([$section . '/%/active']);

        return $statement->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function uniqueKeys(): array
    {
        $sql = 'SELECT table_name AS t, index_name AS i, non_unique AS n, column_name AS c, sub_part AS p'
            . ' FROM information_schema.statistics WHERE table_schema = DATABASE()'
            . " AND index_name <> 'PRIMARY' AND index_type = 'BTREE' ORDER BY table_name, index_name, seq_in_index";

        $indexes = [];
        $unique = [];
        foreach ($this->connection->query($sql)->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $indexes[$row['t']][$row['i']] = $row['i'];
            if ((int) $row['n'] === 1) {
                continue;
            }

            $unique[$row['t']][$row['i']][] = $this->keyColumn($row);
        }

        return $this->keys($unique, $indexes);
    }

    public function duplicateCount(UniqueKey $key): DuplicateCount
    {
        $columns = implode(', ', $key->getColumns());
        $filled = implode(' IS NOT NULL AND ', $key->getColumns()) . ' IS NOT NULL';
        $ignored = implode(', ', array_map([$this, 'identifier'], $key->getIndexes()));
        $table = $this->identifier($this->prefix . $key->getTable());
        $sql = 'SELECT COUNT(*) AS duplicated, SUM(copies - 1) AS extra_rows FROM (SELECT COUNT(*) AS copies FROM '
            . $table . ' IGNORE INDEX (' . $ignored . ') WHERE ' . $filled . ' GROUP BY ' . $columns
            . ' HAVING COUNT(*) > 1) grouped';
        $row = (array) $this->connection->query($sql)->fetch(\PDO::FETCH_ASSOC);

        return $this->duplicateMapper->map($row);
    }

    /**
     * A key on the start of a column is unique on that start only.
     *
     * @param array<string, mixed> $row
     */
    private function keyColumn(array $row): string
    {
        $column = $this->identifier((string) $row['c']);
        if ($row['p'] === null) {
            return $column;
        }

        return 'LEFT(' . $column . ', ' . (int) $row['p'] . ')';
    }

    /**
     * @return UniqueKey[]
     */
    private function keys(array $unique, array $indexes): array
    {
        $keys = [];
        foreach ($unique as $table => $names) {
            if (!str_starts_with((string) $table, $this->prefix)) {
                continue;
            }

            foreach ($names as $name => $columns) {
                $row = ['table' => substr((string) $table, strlen($this->prefix)), 'name' => $name];
                $row['columns'] = $columns;
                $row['indexes'] = array_values($indexes[$table]);
                $keys[] = $this->keyMapper->map($row);
            }
        }

        return $keys;
    }

    /**
     * @return UsageItem[]
     */
    private function usage(string $section, string $sql): array
    {
        $items = [];
        foreach ($this->connection->query($sql)->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $row['section'] = $section;
            $items[] = $this->usageMapper->map($row);
        }

        return $items;
    }

    /**
     * @return string[]
     */
    protected function column(string $sql): array
    {
        return $this->connection->query($sql)->fetchAll(\PDO::FETCH_COLUMN);
    }

    /**
     * @param string[] $tables
     * @return string[]
     */
    private function unprefixed(array $tables): array
    {
        $names = [];
        foreach ($tables as $table) {
            if (str_starts_with($table, $this->prefix)) {
                $names[] = substr($table, strlen($this->prefix));
            }
        }

        sort($names);

        return $names;
    }

    protected function identifier(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }
}
