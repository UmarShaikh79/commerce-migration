<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert\Step;

use CommerceMigration\Service\Convert\Conversion;

/**
 * Writes every row that is about to be removed to a file, one per table.
 */
class ExportVersions implements ConversionStepInterface
{
    /**
     * Name of the step, as written in the run record.
     */
    public function name(): string
    {
        return 'export';
    }

    /**
     * Writes one file of removed rows per table.
     */
    public function execute(Conversion $conversion): void
    {
        $folder = $conversion->runDir . '/removed';
        if (!is_dir($folder)) {
            mkdir($folder, 0700, true);
        }

        foreach ($conversion->reference['removals'] as $table => $condition) {
            $file = fopen($folder . '/' . $table . '.jsonl', 'w');
            $name = $conversion->database->name($table);
            foreach ($conversion->database->rows("SELECT t.* FROM $name t WHERE $condition") as $row) {
                // Binary values are not text, so they are kept as base64.
                $row = array_map(
                    fn ($value) => $value === null || preg_match('//u', (string) $value) === 1
                        ? $value
                        : ['base64' => base64_encode((string) $value)],
                    $row
                );
                fwrite($file, json_encode($row, JSON_THROW_ON_ERROR) . "\n");
            }

            fclose($file);
        }
    }
}
