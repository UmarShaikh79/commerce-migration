<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Whether several wish lists are on for the current store, and how many a customer may keep.
 */
class Config
{
    private const ACTIVE = 'wishlist/general/active';
    private const MULTIPLE = 'wishlist/general/multiple_enabled';
    private const LIMIT = 'wishlist/general/multiple_wishlist_number';

    private ScopeConfigInterface $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Wish lists are on, and more than one is allowed.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        if (!$this->scopeConfig->isSetFlag(self::ACTIVE, ScopeInterface::SCOPE_STORE)) {
            return false;
        }

        return $this->scopeConfig->isSetFlag(self::MULTIPLE, ScopeInterface::SCOPE_STORE);
    }

    /**
     * The most lists one customer may create.
     *
     * @return int
     */
    public function limit(): int
    {
        return (int) $this->scopeConfig->getValue(self::LIMIT, ScopeInterface::SCOPE_STORE);
    }
}
