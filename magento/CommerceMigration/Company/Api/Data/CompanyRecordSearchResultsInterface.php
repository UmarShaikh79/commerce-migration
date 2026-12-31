<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * A page of results.
 */
interface CompanyRecordSearchResultsInterface extends SearchResultsInterface
{
    /**
     * Get items.
     *
     * @return \CommerceMigration\Company\Api\Data\CompanyRecordInterface[]
     */
    public function getItems();

    /**
     * Set items.
     *
     * @param \CommerceMigration\Company\Api\Data\CompanyRecordInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
