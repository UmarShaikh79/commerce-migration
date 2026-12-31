<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Verify;

use CommerceMigration\Data\Verify\ForeignKey;
use CommerceMigration\Data\Verify\TableHash;
use CommerceMigration\Mapper\Assess\DuplicateCountMapper;
use CommerceMigration\Mapper\Assess\UniqueKeyMapper;
use CommerceMigration\Mapper\Assess\UsageItemMapper;
use CommerceMigration\Mapper\Assess\VersionCountsMapper;
use CommerceMigration\Mapper\Verify\ForeignKeyMapper;
use CommerceMigration\Mapper\Verify\TableHashMapper;
use CommerceMigration\ResourceModel\Assess\MysqlDatabaseReader;

/**
 * Reads only: SELECT, SHOW CREATE TABLE and CHECK TABLE.
 */
class MysqlVerifyReader extends MysqlDatabaseReader implements VerifyReaderInterface
{
    private const SECTIONS = [
        'database' => 'SELECT default_character_set_name, default_collation_name FROM information_schema.schemata'
            . ' WHERE schema_name = DATABASE()',
        'tables' => 'SELECT table_name, table_type, engine, row_format, table_collation, create_options,'
            . ' table_comment FROM information_schema.tables WHERE table_schema = DATABASE()',
        'auto increment' => 'SELECT table_name, auto_increment FROM information_schema.tables'
            . ' WHERE table_schema = DATABASE() AND auto_increment IS NOT NULL',
        'columns' => 'SELECT table_name, ordinal_position, column_name, column_type, is_nullable, column_default,'
            . ' character_set_name, collation_name, extra, column_comment, generation_expression'
            . ' FROM information_schema.columns WHERE table_schema = DATABASE()',
        'indexes' => 'SELECT table_name, index_name, non_unique, seq_in_index, column_name, sub_part, collation,'
            . ' index_type, expression FROM information_schema.statistics WHERE table_schema = DATABASE()',
        'constraints' => 'SELECT table_name, constraint_name, constraint_type'
            . ' FROM information_schema.table_constraints WHERE table_schema = DATABASE()',
        'foreign key columns' => 'SELECT table_name, constraint_name, ordinal_position, column_name,'
            . ' referenced_table_name, referenced_column_name FROM information_schema.key_column_usage'
            . ' WHERE table_schema = DATABASE() AND referenced_table_name IS NOT NULL',
        'foreign key actions' => 'SELECT constraint_name, table_name, referenced_table_name, update_rule,'
            . ' delete_rule FROM information_schema.referential_constraints WHERE constraint_schema = DATABASE()',
        'views' => 'SELECT table_name, view_definition, check_option, security_type FROM information_schema.views'
            . ' WHERE table_schema = DATABASE()',
        'triggers' => 'SELECT trigger_name, event_manipulation, event_object_table, action_timing,'
            . ' action_statement, sql_mode FROM information_schema.triggers WHERE trigger_schema = DATABASE()',
        'routines' => 'SELECT routine_name, routine_type, routine_definition FROM information_schema.routines'
            . ' WHERE routine_schema = DATABASE()',
        'events' => 'SELECT event_name, event_definition FROM information_schema.events'
            . ' WHERE event_schema = DATABASE()',
        'partitions' => 'SELECT table_name, partition_name, partition_method FROM information_schema.partitions'
            . ' WHERE table_schema = DATABASE() AND partition_name IS NOT NULL',
    ];

    /** Figures a shop owner would notice. {p} is the table prefix. */
    private const TOTALS = [
        'websites' => ['store_website', 'SELECT COUNT(*) FROM {p}store_website'],
        'store views' => ['store', 'SELECT COUNT(*) FROM {p}store'],
        'configuration values' => ['core_config_data', 'SELECT COUNT(*) FROM {p}core_config_data'],
        'encrypted configuration values' => [
            'core_config_data',
            'SELECT COUNT(*) FROM {p}core_config_data WHERE value REGEXP \'^[0-9]+:[0-9]+:\'',
        ],
        'products' => ['catalog_product_entity', 'SELECT COUNT(*) FROM {p}catalog_product_entity'],
        'categories' => ['catalog_category_entity', 'SELECT COUNT(*) FROM {p}catalog_category_entity'],
        'customers' => ['customer_entity', 'SELECT COUNT(*) FROM {p}customer_entity'],
        'admin users' => ['admin_user', 'SELECT COUNT(*) FROM {p}admin_user'],
        'orders and total' => [
            'sales_order',
            'SELECT CONCAT(COUNT(*), \', \', COALESCE(SUM(base_grand_total), 0)) FROM {p}sales_order',
        ],
        'invoices and total' => [
            'sales_invoice',
            'SELECT CONCAT(COUNT(*), \', \', COALESCE(SUM(base_grand_total), 0)) FROM {p}sales_invoice',
        ],
        'latest order' => ['sales_order', 'SELECT MAX(created_at) FROM {p}sales_order'],
    ];

    /** @var \CommerceMigration\Mapper\Verify\TableHashMapper */
    private TableHashMapper $hashMapper;

    /** @var \CommerceMigration\Mapper\Verify\ForeignKeyMapper */
    private ForeignKeyMapper $foreignKeyMapper;

    public function __construct(\PDO $connection, string $prefix, TableHashMapper $hashMapper, ForeignKeyMapper $foreignKeyMapper)
    {
        $countsMapper = new VersionCountsMapper();
        $usageMapper = new UsageItemMapper();
        $keyMapper = new UniqueKeyMapper();
        $duplicateMapper = new DuplicateCountMapper();
        parent::__construct($connection, $prefix, $countsMapper, $usageMapper, $keyMapper, $duplicateMapper);
        $this->hashMapper = $hashMapper;
        $this->foreignKeyMapper = $foreignKeyMapper;
    }

    public function identity(): string
    {
        return (string) $this->connection->query("SELECT CONCAT(@@server_uuid, '/', DATABASE())")->fetchColumn();
    }

    public function sections(): array
    {
        return array_keys(self::SECTIONS);
    }

    public function structure(string $section): array
    {
        if ($section === 'auto increment') {
            $this->openTables();
        }

        $database = (string) $this->connection->query('SELECT DATABASE()')->fetchColumn();
        $lines = [];
        foreach ($this->connection->query(self::SECTIONS[$section])->fetchAll(\PDO::FETCH_NUM) as $row) {
            $line = implode(' | ', array_map(fn ($value) => (string) ($value ?? 'NULL'), $row));
            $lines[] = str_replace('`' . $database . '`.', '`<db>`.', $line);
        }

        return $lines;
    }

    /**
     * The counter of a table that nothing has opened since it was loaded can be reported one short, which
     * fails the check of a fresh copy. Reading a row opens the table.
     */
    private function openTables(): void
    {
        foreach ($this->fullTables() as $table) {
            $this->connection->query('SELECT 1 FROM ' . $this->identifier($table) . ' LIMIT 1')->fetchAll();
        }
    }

    public function fullTables(): array
    {
        $sql = 'SELECT table_name FROM information_schema.tables'
            . " WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name";

        return $this->column($sql);
    }

    public function createStatement(string $table): string
    {
        $row = $this->connection->query('SHOW CREATE TABLE ' . $this->identifier($table))->fetch(\PDO::FETCH_NUM);

        return (string) $row[1];
    }

    public function columns(string $table): array
    {
        $sql = 'SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE()'
            . ' AND table_name = ' . $this->connection->quote($table)
            . " AND extra NOT LIKE '%VIRTUAL%' ORDER BY ordinal_position";

        return $this->column($sql);
    }

    public function tableHash(string $table, array $columns): TableHash
    {
        $parts = [];
        foreach ($columns as $column) {
            $parts[] = 'COALESCE(HEX(CAST(' . $this->identifier($column) . " AS BINARY)), 'N')";
        }

        $sql = 'SELECT COUNT(*) AS rows_total, COUNT(h) AS rows_hashed,'
            . ' COALESCE(SUM(CAST(CONV(LEFT(h, 15), 16, 10) AS UNSIGNED)), 0) AS digest_sum,'
            . ' COALESCE(BIT_XOR(CAST(CONV(SUBSTRING(h, 17, 15), 16, 10) AS UNSIGNED)), 0) AS digest_xor'
            . " FROM (SELECT SHA2(CONCAT_WS(',', " . implode(', ', $parts) . '), 256) AS h FROM '
            . $this->identifier($table) . ') hashed_rows';
        $row = (array) $this->connection->query($sql)->fetch(\PDO::FETCH_ASSOC);
        $row['table'] = $table;
        $row['highest_id'] = $this->highestId($table);

        return $this->hashMapper->map($row);
    }

    public function checkTable(string $table): array
    {
        $messages = [];
        $sql = 'CHECK TABLE ' . $this->identifier($table);
        foreach ($this->connection->query($sql)->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if ($row['Msg_type'] === 'status' && $row['Msg_text'] === 'OK') {
                continue;
            }

            $messages[] = $row['Msg_type'] . ': ' . $row['Msg_text'];
        }

        return $messages;
    }

    public function foreignKeys(): array
    {
        $sql = 'SELECT table_name AS t, constraint_name AS k, column_name AS c, referenced_table_name AS rt,'
            . ' referenced_column_name AS rc FROM information_schema.key_column_usage'
            . ' WHERE table_schema = DATABASE() AND referenced_table_name IS NOT NULL'
            . ' ORDER BY table_name, constraint_name, ordinal_position';

        $rows = [];
        foreach ($this->connection->query($sql)->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $id = $row['t'] . '.' . $row['k'];
            $rows[$id] ??= ['table' => $row['t'], 'name' => $row['k'], 'parent' => $row['rt']];
            $rows[$id]['columns'][] = $row['c'];
            $rows[$id]['parent_columns'][] = $row['rc'];
        }

        return array_values(array_map([$this->foreignKeyMapper, 'map'], $rows));
    }

    public function orphanCount(ForeignKey $key): int
    {
        $filled = [];
        $joined = [];
        foreach ($key->getColumns() as $position => $column) {
            $child = 'c.' . $this->identifier($column);
            $filled[] = $child . ' IS NOT NULL';
            $joined[] = 'p.' . $this->identifier($key->getParentColumns()[$position]) . ' = ' . $child;
        }

        $sql = 'SELECT COUNT(*) FROM ' . $this->identifier($key->getTable()) . ' c WHERE ' . implode(' AND ', $filled)
            . ' AND NOT EXISTS (SELECT 1 FROM ' . $this->identifier($key->getParent()) . ' p WHERE '
            . implode(' AND ', $joined) . ')';

        return (int) $this->connection->query($sql)->fetchColumn();
    }

    public function indexNames(string $table): array
    {
        $sql = 'SELECT DISTINCT index_name FROM information_schema.statistics WHERE table_schema = DATABASE()'
            . " AND index_name <> 'PRIMARY' AND table_name = " . $this->connection->quote($this->prefix . $table);

        return $this->column($sql);
    }

    public function totals(): array
    {
        $tables = array_flip($this->fullTables());
        $totals = [];
        foreach (self::TOTALS as $name => [$table, $sql]) {
            if (!isset($tables[$this->prefix . $table])) {
                continue;
            }

            $totals[$name] = (string) $this->connection->query(str_replace('{p}', $this->prefix, $sql))->fetchColumn();
        }

        return $totals;
    }

    /**
     * Only for a primary key of one column.
     */
    private function highestId(string $table): ?string
    {
        $sql = 'SELECT column_name FROM information_schema.key_column_usage WHERE table_schema = DATABASE()'
            . " AND constraint_name = 'PRIMARY' AND table_name = " . $this->connection->quote($table);
        $columns = $this->column($sql);
        if (count($columns) !== 1) {
            return null;
        }

        $max = 'SELECT MAX(' . $this->identifier($columns[0]) . ') FROM ' . $this->identifier($table);

        return (string) $this->connection->query($max)->fetchColumn();
    }
}
