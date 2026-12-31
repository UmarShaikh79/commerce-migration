<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * A page of returns.
 */
interface ReturnSearchResultsInterface extends SearchResultsInterface
{
    /**
     * The returns.
     *
     * @return \CommerceMigration\Returns\Api\Data\ReturnInterface[]
     */
    public function getItems();

    /**
     * Sets the returns.
     *
     * @param \CommerceMigration\Returns\Api\Data\ReturnInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
