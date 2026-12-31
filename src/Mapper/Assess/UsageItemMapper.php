<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Assess;

use CommerceMigration\Data\Assess\UsageItem;

/**
 * Turns a section, name and value into a UsageItem.
 */
class UsageItemMapper
{
    /**
     * @param array<string, mixed> $row
     * @return UsageItem
     */
    public function map(array $row): UsageItem
    {
        $item = new UsageItem();
        $item->setSection((string) $row['section']);
        $item->setName((string) ($row['name'] ?? 'none'));
        $item->setValue((string) $row['value']);

        return $item;
    }
}
