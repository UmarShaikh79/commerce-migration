<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Data;

/**
 * One sale event of a category.
 */
class Event
{
    /** Stored status values. */
    public const OPEN = 0;

    public const UPCOMING = 1;

    public const CLOSED = 2;

    /** Bits of display_state. */
    public const ON_CATEGORY_PAGE = 1;

    public const ON_PRODUCT_PAGE = 2;

    /** @var int */
    public int $id = 0;

    /** @var int */
    public int $categoryId = 0;

    /** @var string UTC, as "Y-m-d H:i:s". */
    public string $start = '';

    /** @var string */
    public string $end = '';

    /** @var int */
    public int $display = self::ON_CATEGORY_PAGE | self::ON_PRODUCT_PAGE;

    /** @var int */
    public int $sortOrder = 0;

    /** @var int */
    public int $status = self::UPCOMING;

    /** @var string File name of the image shown in the current store view, or empty. */
    public string $image = '';

    /**
     * Whether the sale is running.
     *
     * @return bool
     */
    public function isOpen(): bool
    {
        return $this->status === self::OPEN;
    }

    /**
     * Whether the banner shows on a kind of page.
     *
     * @param int $bit
     * @return bool
     */
    public function showsOn(int $bit): bool
    {
        return ($this->display & $bit) === $bit;
    }
}
