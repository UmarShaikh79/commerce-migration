<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Guide;

use CommerceMigration\Exception\ProbeException;

/**
 * Looks at what a step left behind.
 */
interface ProbeInterface
{
    /**
     * @param string $step
     * @param array $settings
     * @param string $runDir
     * @return array<string, string> What is there now, by what was looked at. Equal means unchanged.
     * @throws ProbeException When it cannot be looked at.
     */
    public function look(string $step, array $settings, string $runDir): array;
}
