<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Data;

/**
 * What decides which blocks a visitor may see.
 */
class Visitor
{
    /** @var int[] */
    public array $segmentIds;

    /** @var int[] Cart price rules applied to the cart. */
    public array $cartRuleIds;

    /** @var int */
    public int $websiteId;

    /** @var int */
    public int $customerGroupId;

    /**
     * Constructor.
     *
     * @param int[] $segmentIds
     * @param int[] $cartRuleIds
     * @param int $websiteId
     * @param int $customerGroupId
     */
    public function __construct(array $segmentIds, array $cartRuleIds, int $websiteId, int $customerGroupId)
    {
        $this->segmentIds = $segmentIds;
        $this->cartRuleIds = $cartRuleIds;
        $this->websiteId = $websiteId;
        $this->customerGroupId = $customerGroupId;
    }
}
