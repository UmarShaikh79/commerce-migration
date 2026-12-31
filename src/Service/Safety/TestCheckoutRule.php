<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

use CommerceMigration\Data\Safety\SafetyContext;
use CommerceMigration\Data\Safety\SettingChange;
use CommerceMigration\Data\Safety\SettingEntry;

/**
 * A test order needs one way to pay and one way to ship that call nobody. When the store has none switched
 * on, the first of each list is switched on in the test copy.
 */
class TestCheckoutRule extends AbstractSafetyRule
{
    /** @var array<string, array<string, int>> */
    private array $groups;

    /**
     * @param array<string, array<string, int>> $groups By group, the setting of each method and Magento's default.
     */
    public function __construct(array $groups)
    {
        $this->groups = $groups;
    }

    /**
     * @param SettingEntry[] $entries
     * @param SafetyContext $context
     * @return SettingChange[]
     */
    public function changes(array $entries, SafetyContext $context): array
    {
        $changes = [];
        foreach ($this->groups as $methods) {
            if ($this->hasOneOn($entries, $methods)) {
                continue;
            }

            array_push($changes, ...$this->force($entries, (string) array_key_first($methods), '1'));
        }

        return $changes;
    }

    /**
     * @param SettingEntry[] $entries
     * @param array<string, int> $methods
     */
    private function hasOneOn(array $entries, array $methods): bool
    {
        $values = array_map('strval', $methods);
        foreach ($entries as $entry) {
            if ($entry->getScope() !== 'default') {
                continue;
            }

            if (isset($values[(string) $entry->getPath()])) {
                $values[(string) $entry->getPath()] = (string) $entry->getValue();
            }
        }

        return in_array('1', $values, true);
    }
}
