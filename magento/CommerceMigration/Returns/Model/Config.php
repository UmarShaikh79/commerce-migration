<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Returns settings, at the paths Commerce used.
 */
class Config
{
    /** @var ScopeConfigInterface */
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
     * Whether customers may ask for returns.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return (bool) $this->value('sales/magento_rma/enabled', $storeId);
    }

    /**
     * Whether a product set to "use config" can be returned.
     *
     * @param int $storeId
     * @return bool
     */
    public function productsAllowed(int $storeId): bool
    {
        return (bool) $this->value('sales/magento_rma/enabled_on_product', $storeId);
    }

    /**
     * Any setting.
     *
     * @param string $path
     * @param int|null $storeId
     * @return string
     */
    public function value(string $path, ?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * The carriers that take returns.
     *
     * @param int $storeId
     * @return array<string, string> Title per code.
     */
    public function carriers(int $storeId): array
    {
        $carriers = [];
        foreach (['ups', 'usps', 'fedex', 'dhl'] as $code) {
            if ($this->value("carriers/$code/active_rma", $storeId)) {
                $carriers[$code] = $this->value("carriers/$code/title", $storeId) ?: strtoupper($code);
            }
        }

        return $carriers;
    }
}
