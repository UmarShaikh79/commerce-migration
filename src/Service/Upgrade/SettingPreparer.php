<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * Turns the listed NULL settings into empty strings, because Magento's own upgrade scripts stop on NULL.
 */
class SettingPreparer
{
    /** @var string[] */
    private array $paths;

    /**
     * @param string[] $paths Configuration paths.
     */
    public function __construct(array $paths)
    {
        $this->paths = $paths;
    }

    /**
     * @param ConvertDatabase $database The duplicate being upgraded.
     * @param callable $say
     * @return void
     */
    public function execute(ConvertDatabase $database, callable $say): void
    {
        if (!$database->hasTable('core_config_data')) {
            return;
        }

        foreach ($this->paths as $path) {
            $changed = $database->execute(
                "UPDATE core_config_data SET value = '' WHERE value IS NULL AND path = " . $database->quote($path)
            );
            if ($changed > 0) {
                $say("Made the empty setting $path an empty string ($changed rows).");
            }
        }
    }
}
