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
 * The places other than attributes where a database names classes. Read only.
 */
class ClassPlaceResource
{
    /** Table => column => what finds a class name in its text. */
    private const PLACES = [
        'eav_entity_type' => [
            'entity_model' => self::WHOLE,
            'attribute_model' => self::WHOLE,
            'increment_model' => self::WHOLE,
            'entity_attribute_collection' => self::WHOLE,
        ],
        'widget_instance' => ['instance_type' => self::WHOLE],
        'cms_block' => ['content' => self::WIDGET],
        'cms_page' => ['content' => self::WIDGET, 'layout_update_xml' => self::LAYOUT],
        'email_template' => ['template_text' => self::WIDGET],
        'layout_update' => ['xml' => self::LAYOUT],
        'core_config_data' => ['value' => self::WHOLE],
    ];

    private const NAME = '[A-Z][A-Za-z0-9_]*(?:\\\\+[A-Za-z0-9_]+)+';
    private const WHOLE = '/^\\\\*(' . self::NAME . ')(?:::\w+)?$/';
    private const WIDGET = '/\{\{(?:widget|block)\s[^}]*?(?:type|class)=\\\\*["\']\\\\*(' . self::NAME . ')/';
    private const LAYOUT = '/\bclass=["\'](' . self::NAME . ')/';

    private ConvertDatabase $database;

    public function __construct(ConvertDatabase $database)
    {
        $this->database = $database;
    }

    /**
     * @return array<string, array<string, int>> Class => "table.column" => rows that name it.
     */
    public function places(): array
    {
        $found = [];
        foreach (self::PLACES as $table => $columns) {
            if (!$this->database->hasTable($table)) {
                continue;
            }

            foreach (array_intersect_key($columns, $this->database->columns($table)) as $column => $pattern) {
                $this->read($table, $column, $pattern, $found);
            }
        }

        ksort($found);

        return $found;
    }

    private function read(string $table, string $column, string $pattern, array &$found): void
    {
        $name = $this->database->name($column);
        // Every class name has a backslash, so other rows are not fetched.
        $sql = "SELECT $name AS v FROM {$this->database->name($table)} WHERE LOCATE(CHAR(92), $name) > 0";
        foreach ($this->database->rows($sql) as $row) {
            preg_match_all($pattern, (string) $row['v'], $matches);
            foreach (array_unique($matches[1]) as $class) {
                $class = (string) preg_replace('/\\\\+/', '\\', $class);
                $found[$class]["$table.$column"] = ($found[$class]["$table.$column"] ?? 0) + 1;
            }
        }
    }
}
