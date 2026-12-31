<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade\Module;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * A module that needs the project to decide something before its data works.
 */
interface ProjectSettingsInterface
{
    /**
     * @param ConvertDatabase $database
     * @param string $projectDir
     * @return string[] What the project still has to decide. Anything here stops the upgrade.
     */
    public function problems(ConvertDatabase $database, string $projectDir): array;

    /**
     * @param ConvertDatabase $database
     * @param string $modulesDir
     * @return string[] Data the module keeps but does not use.
     */
    public function notes(ConvertDatabase $database, string $modulesDir): array;

    /**
     * @param string $projectDir
     * @return array<string, string> Magento setting path => value.
     */
    public function settings(string $projectDir): array;
}
