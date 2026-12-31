<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade\Module;

/**
 * A module whose settings may differ from one website to another.
 */
interface WebsiteSettingsInterface extends ProjectSettingsInterface
{
    /**
     * @param string $projectDir
     * @return array<string, array<string, string>> Website code => setting path => value.
     */
    public function websiteSettings(string $projectDir): array;
}
