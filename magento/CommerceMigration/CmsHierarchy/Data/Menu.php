<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Data;

use CommerceMigration\CmsHierarchy\Data\Node;

/**
 * The menu beside a page: its nodes by parent, and how to draw it.
 */
class Menu
{
    /** @var array<int, array<int, Node>> Parent id (0 for the top) => nodes by id. */
    public array $items;

    /** @var bool */
    public bool $ordered;

    /** @var string */
    public string $listType;

    /**
     * Constructor.
     *
     * @param array<int,array<int,Node>> $items
     * @param bool $ordered
     * @param string $listType
     */
    public function __construct(array $items, bool $ordered, string $listType)
    {
        $this->items = $items;
        $this->ordered = $ordered;
        $this->listType = $listType;
    }

    /**
     * How many nodes the menu holds.
     *
     * @return int
     */
    public function count(): int
    {
        return (int) array_sum(array_map('count', $this->items));
    }
}
