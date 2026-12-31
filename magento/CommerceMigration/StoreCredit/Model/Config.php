<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings, under the same paths Commerce uses, so that a migrated store keeps its choices.
 */
class Config
{
    private const ENABLED = 'customer/magento_customerbalance/is_enabled';

    private const SHOW_HISTORY = 'customer/magento_customerbalance/show_history';

    private const AUTO_REFUND = 'customer/magento_customerbalance/refund_automatically';

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Whether customers can use store credit on this website.
     *
     * @param int|null $websiteId
     * @return bool
     */
    public function isEnabled(?int $websiteId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::ENABLED, ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    /**
     * Whether customers see the history.
     *
     * @return bool
     */
    public function showHistory(): bool
    {
        return $this->scopeConfig->isSetFlag(self::SHOW_HISTORY, ScopeInterface::SCOPE_WEBSITE);
    }

    /**
     * Whether a new credit memo starts with the refund to store credit ticked.
     *
     * @return bool
     */
    public function isRefundToCreditAutomatic(): bool
    {
        return $this->scopeConfig->isSetFlag(self::AUTO_REFUND, ScopeInterface::SCOPE_STORE);
    }
}
