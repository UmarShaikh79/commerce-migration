<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Whether shared catalogs are switched on.
 */
class Config
{
    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
    }

    public const ACTIVE = 'btob/website_configuration/sharedcatalog_active';

    /**
     * Tells whether it is active.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isActive(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::ACTIVE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Where the category permissions of the catalogs apply.
     *
     * [null] for every website, else the websites that have the feature on, none when it is off.
     *
     * @return array<int, int|null>
     */
    public function websiteScopes(): array
    {
        $websites = $this->storeManager->getWebsites();
        $active = [];
        foreach ($websites as $website) {
            $id = (int) $website->getId();
            if ($this->scopeConfig->isSetFlag(self::ACTIVE, ScopeInterface::SCOPE_WEBSITE, $id)) {
                $active[] = $id;
            }
        }
        if ($active === []) {
            return $active;
        }

        if (count($active) !== count($websites)) {
            return $active;
        }

        return [null];
    }
}
