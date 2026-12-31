<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Plugin;

use CommerceMigration\CategoryPermissions\Model\Config;
use CommerceMigration\CategoryPermissions\Model\ResourceModel\Permissions;
use Magento\Catalog\Model\Category\DataProvider;
use Magento\Framework\AuthorizationInterface;

/**
 * Fills the permission section of the category form.
 */
class CategoryFormData
{
    /** @var Config */
    private Config $config;

    /** @var Permissions */
    private Permissions $permissions;

    /** @var AuthorizationInterface */
    private AuthorizationInterface $authorization;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Permissions $permissions
     * @param AuthorizationInterface $authorization
     */
    public function __construct(
        Config $config,
        Permissions $permissions,
        AuthorizationInterface $authorization
    ) {
        $this->config = $config;
        $this->permissions = $permissions;
        $this->authorization = $authorization;
    }

    /**
     * Adds the category's rows.
     *
     * @param DataProvider $subject
     * @param array|null $result
     * @return array|null
     */
    public function afterGetData(DataProvider $subject, $result)
    {
        $category = $subject->getCurrentCategory();
        if (!$category) {
            return $result;
        }

        if (!$category->getId()) {
            return $result;
        }

        if (!isset($result[$category->getId()])) {
            return $result;
        }

        $rows = [];
        foreach ($this->permissions->ofCategory((int) $category->getId()) as $row) {
            $rows[] = [
                'website_id' => (string) ($row['website_id'] ?? -1),
                'customer_group_id' => (string) ($row['customer_group_id'] ?? -1),
                'grant_catalog_category_view' => (string) $row['grant_catalog_category_view'],
                'grant_catalog_product_price' => (string) $row['grant_catalog_product_price'],
                'grant_checkout_items' => (string) $row['grant_checkout_items'],
            ];
        }

        $result[$category->getId()]['permissions'] = $rows;

        return $result;
    }

    /**
     * Hides the section when the feature is off or the administrator may not use it.
     *
     * @param DataProvider $subject
     * @param array $result
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterPrepareMeta(DataProvider $subject, $result)
    {
        $allowed = $this->authorization->isAllowed('Magento_CatalogPermissions::catalog_magento_catalogpermissions');
        $usable = $allowed ? $this->config->isEnabled() : false;
        if (!$usable) {
            $result['category_permissions']['arguments']['data']['config']['componentType'] = 'fieldset';
            $result['category_permissions']['arguments']['data']['config']['visible'] = false;
        }

        return $result;
    }
}
