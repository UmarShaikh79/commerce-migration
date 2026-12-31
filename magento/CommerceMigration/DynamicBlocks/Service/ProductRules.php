<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Service;

use CommerceMigration\DynamicBlocks\Data\Visitor;
use Magento\CatalogRule\Model\ResourceModel\Rule;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * The catalog price rules that price a product today.
 */
class ProductRules
{
    /** @var Rule */
    private Rule $rules;

    /** @var TimezoneInterface */
    private TimezoneInterface $timezone;

    /**
     * Constructor.
     *
     * @param Rule $rules
     * @param TimezoneInterface $timezone
     */
    public function __construct(Rule $rules, TimezoneInterface $timezone)
    {
        $this->rules = $rules;
        $this->timezone = $timezone;
    }

    /**
     * Rule ids.
     *
     * @param int $productId
     * @param int $storeId
     * @param Visitor $visitor
     * @return int[]
     */
    public function get(int $productId, int $storeId, Visitor $visitor): array
    {
        $rows = $this->rules->getRulesFromProduct(
            $this->timezone->scopeDate($storeId),
            $visitor->websiteId,
            $visitor->customerGroupId,
            $productId
        );

        return array_map('intval', array_column($rows, 'rule_id'));
    }
}
