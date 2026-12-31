<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Upgrade;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * Which indexers update on schedule, and the triggers that feed them.
 */
class TriggerResource
{
    private ConvertDatabase $database;

    public function __construct(ConvertDatabase $database)
    {
        $this->database = $database;
    }

    /**
     * @return string[]
     */
    public function scheduledIndexers(): array
    {
        if (!$this->database->hasTable('mview_state') || !$this->database->hasTable('indexer_state')) {
            return [];
        }

        $sql = "SELECT v.view_id FROM mview_state v JOIN indexer_state i ON i.indexer_id = v.view_id"
            . " WHERE v.mode = 'enabled' ORDER BY v.view_id";

        return $this->database->rows($sql)->fetchAll(\PDO::FETCH_COLUMN);
    }

    /**
     * @return string[]
     */
    public function triggerStatements(): array
    {
        $sql = 'SELECT action_statement FROM information_schema.triggers WHERE trigger_schema = DATABASE()';

        return $this->database->rows($sql)->fetchAll(\PDO::FETCH_COLUMN);
    }

    /**
     * @return string[] Views that update on schedule.
     */
    public function enabledViews(): array
    {
        if (!$this->database->hasTable('mview_state')) {
            return [];
        }

        $sql = "SELECT view_id FROM mview_state WHERE mode = 'enabled' ORDER BY view_id";

        return $this->database->rows($sql)->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function setViewMode(string $view, string $mode): void
    {
        $this->database->execute('UPDATE mview_state SET mode = ' . $this->database->quote($mode)
            . ' WHERE view_id = ' . $this->database->quote($view));
    }

    public function hasTable(string $table): bool
    {
        return $this->database->hasTable($table);
    }
}
