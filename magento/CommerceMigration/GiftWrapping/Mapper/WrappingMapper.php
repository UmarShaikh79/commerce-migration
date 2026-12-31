<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Mapper;

use CommerceMigration\GiftWrapping\Data\Wrapping;

/**
 * Turns a stored row into a wrapping.
 */
class WrappingMapper
{
    /**
     * One wrapping.
     *
     * @param array<string,mixed> $row
     * @return Wrapping
     */
    public function map(array $row): Wrapping
    {
        $wrapping = new Wrapping();
        $wrapping->id = (int) $row['wrapping_id'];
        $wrapping->enabled = (bool) $row['status'];
        $wrapping->price = (float) $row['base_price'];
        $wrapping->image = (string) ($row['image'] ?? '');
        $wrapping->name = (string) ($row['name'] ?? '');

        return $wrapping;
    }
}
