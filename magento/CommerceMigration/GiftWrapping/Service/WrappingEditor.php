<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Service;

use CommerceMigration\GiftWrapping\Data\Wrapping;
use CommerceMigration\GiftWrapping\Exception\WrappingException;
use CommerceMigration\GiftWrapping\Model\ResourceModel\Wrappings;

/**
 * What the admin may do with a wrapping design.
 */
class WrappingEditor
{
    /** @var Wrappings */
    private Wrappings $wrappings;

    /**
     * Constructor.
     *
     * @param Wrappings $wrappings
     */
    public function __construct(Wrappings $wrappings)
    {
        $this->wrappings = $wrappings;
    }

    /**
     * Checks and stores a design.
     *
     * @param Wrapping $wrapping
     * @param array<int,string> $names Store view id to name; 0 is required.
     * @param int[] $websiteIds
     * @return int
     * @throws WrappingException
     */
    public function save(Wrapping $wrapping, array $names, array $websiteIds): int
    {
        $names = array_filter(array_map('trim', $names), 'strlen');
        if (!isset($names[0])) {
            throw new WrappingException(__('Enter the name of the design.'));
        }

        if ($wrapping->price < 0) {
            throw new WrappingException(__('The price cannot be below zero.'));
        }

        return $this->wrappings->save($wrapping, $names, array_values(array_unique(array_map('intval', $websiteIds))));
    }

    /**
     * Removes a design.
     *
     * @param int $wrappingId
     * @return void
     */
    public function delete(int $wrappingId): void
    {
        $this->wrappings->delete($wrappingId);
    }
}
