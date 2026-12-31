<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Data;

/**
 * What one place in a page asks for.
 */
class Selection
{
    /** @var string */
    public string $mode;

    /** @var int[] In the order to show them, empty for every one the mode allows. */
    public array $ids;

    /** @var string[] */
    public array $types;

    /** @var int */
    public int $storeId;

    /** @var int */
    public int $productId;

    /**
     * Constructor.
     *
     * @param string $mode
     * @param int[] $ids
     * @param string[] $types
     * @param int $storeId
     * @param int $productId
     */
    public function __construct(string $mode, array $ids, array $types, int $storeId, int $productId)
    {
        $this->mode = $mode;
        $this->ids = $ids;
        $this->types = $types;
        $this->storeId = $storeId;
        $this->productId = $productId;
    }
}
