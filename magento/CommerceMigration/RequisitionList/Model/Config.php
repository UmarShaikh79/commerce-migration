<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings, under the same paths Commerce uses, so that a migrated store keeps its choices.
 */
class Config
{
    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig
    ) {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Whether customers have requisition lists.
     *
     * @return bool
     */
    public function isListEnabled(): bool
    {
        return $this->isOn('requisition_list_active');
    }

    /**
     * Whether the quick order page is open.
     *
     * @return bool
     */
    /**
     * How many lists one customer may have; zero is no limit.
     *
     * @return int
     */
    public function maximumLists(): int
    {
        return (int) $this->scopeConfig->getValue(
            'requisitionlist/general/number_requisition_lists',
            ScopeInterface::SCOPE_WEBSITE
        );
    }

    /**
     * Whether the quick order page is open.
     *
     * @return bool
     */
    public function isQuickOrderEnabled(): bool
    {
        return $this->isOn('quickorder_active');
    }

    /**
     * A yes or no setting of the current website.
     *
     * @param string $field
     * @return bool
     */
    private function isOn(string $field): bool
    {
        return $this->scopeConfig->isSetFlag('btob/website_configuration/' . $field, ScopeInterface::SCOPE_WEBSITE);
    }
}
