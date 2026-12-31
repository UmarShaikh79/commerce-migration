<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Guide;

/**
 * Cheap questions about a database: its shape and which tables hold rows. Only reads.
 */
class StateResource
{
    /** Tables that fill and empty by themselves while a store runs. */
    private const VOLATILE = '/(_cl|_tmp|_temp|_replica|_log)$|^(cache|cron_schedule|session|queue|report_|search_query)/';

    private \PDO $connection;

    public function __construct(\PDO $connection)
    {
        $this->connection = $connection;
    }

    public function shape(): string
    {
        $sql = 'SELECT table_name, column_name, column_type FROM information_schema.columns'
            . ' WHERE table_schema = DATABASE() ORDER BY table_name, column_name';
        $rows = array_filter(
            $this->connection->query($sql)->fetchAll(\PDO::FETCH_NUM),
            static fn (array $row): bool => preg_match(self::VOLATILE, (string) $row[0]) !== 1
        );

        return hash('sha256', (string) json_encode(array_values($rows)));
    }

    public function filledTables(): string
    {
        $filled = [];
        foreach ($this->tables() as $table) {
            $name = '`' . str_replace('`', '``', $table) . '`';
            if ($this->connection->query("SELECT 1 FROM $name LIMIT 1")->fetchColumn() !== false) {
                $filled[] = $table;
            }
        }

        return hash('sha256', implode("\n", $filled));
    }

    public function tableCount(): int
    {
        return count($this->tables());
    }

    public function moduleVersions(): string
    {
        $sql = 'SELECT module, schema_version FROM setup_module ORDER BY module';

        return hash('sha256', (string) json_encode($this->connection->query($sql)->fetchAll(\PDO::FETCH_NUM)));
    }

    public function invalidIndexers(): int
    {
        $sql = "SELECT COUNT(*) FROM indexer_state WHERE status <> 'valid'";

        return (int) $this->connection->query($sql)->fetchColumn();
    }

    private function tables(): array
    {
        $sql = 'SELECT table_name FROM information_schema.tables'
            . " WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name";

        return array_values(array_filter(
            $this->connection->query($sql)->fetchAll(\PDO::FETCH_COLUMN),
            static fn (string $table): bool => preg_match(self::VOLATILE, $table) !== 1
        ));
    }
}
