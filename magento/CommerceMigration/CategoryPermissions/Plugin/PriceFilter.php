<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Plugin;

use CommerceMigration\CategoryPermissions\Service\AccessService;
use Magento\Catalog\Model\Layer\FilterList;

/**
 * No filtering by price for those who may not see prices.
 */
class PriceFilter
{
    /** @var AccessService */
    private AccessService $access;

    /**
     * Constructor.
     *
     * @param AccessService $access
     */
    public function __construct(
        AccessService $access
    ) {
        $this->access = $access;
    }

    /**
     * Removes the price filter.
     *
     * @param FilterList $subject
     * @param array $result
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetFilters(FilterList $subject, array $result)
    {
        if ($this->access->canFilterByPrice()) {
            return $result;
        }

        return array_values(array_filter($result, static function ($filter) {
            $attribute = $filter->getData('attribute_model');

            return !$attribute || $attribute->getAttributeCode() !== 'price';
        }));
    }
}
