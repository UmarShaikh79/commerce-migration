<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings, under the same paths Commerce uses.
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
     * Whether permissions are on.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return (int) $this->value('enabled', $storeId) === 1;
    }

    /**
     * The answer for a category nothing is stated for.
     *
     * @param string $setting
     * @param int $groupId
     * @param int|null $storeId
     * @return bool
     */
    public function isGranted(string $setting, int $groupId, ?int $storeId = null): bool
    {
        $mode = (int) $this->value($setting, $storeId);
        if ($mode !== 2) {
            return $mode === 1;
        }

        $groups = array_map('intval', explode(',', $this->value($setting . '_groups', $storeId)));

        return in_array($groupId, $groups, true);
    }

    /**
     * The CMS page shown instead of a refused category.
     *
     * @return string
     */
    public function landingPage(): string
    {
        return $this->value('restricted_landing_page');
    }

    /**
     * One setting.
     *
     * @param string $field
     * @param int|null $storeId
     * @return string
     */
    private function value(string $field, ?int $storeId = null): string
    {
        $path = 'catalog/magento_catalogpermissions/' . $field;

        return (string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Whether the group may use the catalog search.
     *
     * @param int $groupId
     * @return bool
     */
    public function isSearchDenied(int $groupId): bool
    {
        $denied = $this->value('deny_catalog_search');

        return $denied !== '' && in_array($groupId, array_map('intval', explode(',', $denied)), true);
    }
}
