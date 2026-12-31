<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * Search results.
 */
interface CreditLimitSearchResultsInterface extends SearchResultsInterface
{
    /**
     * Items.
     *
     * @return \CommerceMigration\CompanyCredit\Api\Data\CreditLimitInterface[]
     */
    public function getItems();

    /**
     * Set items.
     *
     * @param \CommerceMigration\CompanyCredit\Api\Data\CreditLimitInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
