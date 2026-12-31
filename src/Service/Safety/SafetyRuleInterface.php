<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

use CommerceMigration\Data\Safety\SafetyContext;

/**
 * One rule that keeps a test copy from acting on the outside world.
 */
interface SafetyRuleInterface
{
    /**
     * @param \CommerceMigration\Data\Safety\SettingEntry[] $entries
     * @param SafetyContext $context
     * @return \CommerceMigration\Data\Safety\SettingChange[]
     */
    public function changes(array $entries, SafetyContext $context): array;

    /**
     * @param \CommerceMigration\Data\Safety\SettingEntry[] $entries
     * @return string[] Paths that reach outside and need a person to look.
     */
    public function leftAlone(array $entries): array;
}
