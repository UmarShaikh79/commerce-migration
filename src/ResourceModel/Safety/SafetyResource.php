<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Safety;

use CommerceMigration\Data\Convert\TableKey;
use CommerceMigration\Data\Safety\SettingEntry;
use CommerceMigration\Mapper\Safety\SettingEntryMapper;
use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * Database access for the safety rules.
 */
class SafetyResource
{
    private const MARKER = 'migration/safety/applied';

    /** @var \CommerceMigration\ResourceModel\Convert\ConvertDatabase */
    private ConvertDatabase $database;

    /** @var \CommerceMigration\Mapper\Safety\SettingEntryMapper */
    private SettingEntryMapper $entryMapper;

    public function __construct(ConvertDatabase $database, SettingEntryMapper $entryMapper)
    {
        $this->database = $database;
        $this->entryMapper = $entryMapper;
    }

    /**
     * @return SettingEntry[]
     */
    public function entries(): array
    {
        $entries = [];
        foreach ($this->database->rows('SELECT scope, scope_id, path, value FROM core_config_data') as $row) {
            $entries[] = $this->entryMapper->map($row);
        }

        return $entries;
    }

    public function save(SettingEntry $entry, string $value): void
    {
        $this->database->execute(sprintf(
            'INSERT INTO core_config_data (scope, scope_id, path, value) VALUES (%s, %d, %s, %s)'
            . ' ON DUPLICATE KEY UPDATE value = VALUES(value)',
            $this->database->quote((string) $entry->getScope()),
            (int) $entry->getScopeKey(),
            $this->database->quote((string) $entry->getPath()),
            $this->database->quote($value)
        ));
    }

    /**
     * @return array<int, array{table: string, key: string, id: string, content: string}> Pages and blocks
     *         that hold a script.
     */
    public function scriptedContent(): array
    {
        $found = [];
        foreach (['cms_page' => 'page_id', 'cms_block' => 'block_id'] as $table => $key) {
            if (!$this->database->hasTable($table)) {
                continue;
            }

            $sql = "SELECT $key AS id, content FROM {$this->database->name($table)}"
                . " WHERE content LIKE '%<script%' OR content LIKE '%&lt;script%'";
            foreach ($this->database->rows($sql) as $row) {
                $found[] = ['table' => $table, 'key' => $key, 'id' => (string) $row['id'], 'content' => $row['content']];
            }
        }

        return $found;
    }

    /**
     * @param array{table: string, key: string, id: string} $place
     * @param string $content
     * @return void
     */
    public function saveContent(array $place, string $content): void
    {
        $this->database->execute(sprintf(
            'UPDATE %s SET content = %s WHERE %s = %d',
            $this->database->name($place['table']),
            $this->database->quote($content),
            $this->database->name($place['key']),
            (int) $place['id']
        ));
    }

    /**
     * @return array<string, string[]> Text column names, by table.
     */
    public function textColumns(): array
    {
        $sql = 'SELECT c.table_name AS t, c.column_name AS c FROM information_schema.columns c'
            . ' JOIN information_schema.tables b ON b.table_schema = c.table_schema AND b.table_name = c.table_name'
            . " WHERE c.table_schema = DATABASE() AND b.table_type = 'BASE TABLE'"
            . " AND c.data_type IN ('char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext')"
            . ' ORDER BY c.table_name, c.ordinal_position';
        $found = [];
        foreach ($this->database->rows($sql) as $row) {
            $found[$row['t']][] = $row['c'];
        }

        return $found;
    }

    /**
     * @return array<int, array{key: array<string, string>, value: string}> Rows where the column holds something.
     */
    public function filled(string $table, string $column): array
    {
        $keys = [];
        foreach ($this->database->indexes($table) as $index) {
            if ($index->getType() === TableKey::PRIMARY) {
                $keys = $index->getColumns();
            }
        }

        $name = $this->database->name($column);
        $select = array_merge(array_map([$this->database, 'name'], $keys), [$name . ' AS filled_value']);
        $sql = 'SELECT ' . implode(', ', $select) . ' FROM ' . $this->database->name($table)
            . " WHERE $name IS NOT NULL AND $name <> ''";
        $rows = [];
        foreach ($this->database->rows($sql) as $row) {
            $value = (string) $row['filled_value'];
            unset($row['filled_value']);
            $rows[] = ['key' => array_map('strval', $row), 'value' => $value];
        }

        return $rows;
    }

    /**
     * A table without a primary key is matched by the value itself.
     *
     * @param array<string, string> $key
     */
    public function emptyValue(string $table, string $column, array $key, string $value): void
    {
        $where = [];
        foreach ($key === [] ? [$column => $value] : $key as $name => $part) {
            $where[] = $this->database->name($name) . ' = ' . $this->database->quote($part);
        }

        $empty = $this->database->columns($table)[$column]['nullable'] ? 'NULL' : "''";
        $this->database->execute('UPDATE ' . $this->database->name($table) . ' SET '
            . $this->database->name($column) . ' = ' . $empty . ' WHERE ' . implode(' AND ', $where));
    }

    /**
     * @return string[] One line for each integration that has an outside address: id, endpoint, identity link.
     */
    public function integrationEndpoints(): array
    {
        if (!$this->database->hasTable('integration')) {
            return [];
        }

        $lines = [];
        $sql = 'SELECT integration_id, endpoint, identity_link_url FROM integration'
            . " WHERE COALESCE(endpoint, '') <> '' OR COALESCE(identity_link_url, '') <> ''";
        foreach ($this->database->rows($sql) as $row) {
            $lines[] = implode("\t", [$row['integration_id'], $row['endpoint'], $row['identity_link_url']]);
        }

        return $lines;
    }

    public function clearIntegrationEndpoints(): void
    {
        if (!$this->database->hasTable('integration')) {
            return;
        }

        $this->database->execute("UPDATE integration SET endpoint = '', identity_link_url = ''");
    }

    public function isSecured(): bool
    {
        $sql = 'SELECT COUNT(*) FROM core_config_data WHERE path = ' . $this->database->quote(self::MARKER);

        return $this->database->value($sql) !== '0';
    }

    public function markSecured(string $time): void
    {
        $this->database->saveSetting(self::MARKER, $time);
    }
}
