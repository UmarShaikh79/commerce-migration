<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Observer;

use CommerceMigration\CategoryPermissions\Model\Config;
use CommerceMigration\CategoryPermissions\Service\CategoryRows;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * The category form's permission section is saved with the category.
 */
class SaveCategoryRows implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var CategoryRows */
    private CategoryRows $rows;

    /** @var AuthorizationInterface */
    private AuthorizationInterface $authorization;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param CategoryRows $rows
     * @param AuthorizationInterface $authorization
     */
    public function __construct(
        Config $config,
        CategoryRows $rows,
        AuthorizationInterface $authorization
    ) {
        $this->config = $config;
        $this->rows = $rows;
        $this->authorization = $authorization;
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer)
    {
        $category = $observer->getEvent()->getData('category');
        // The form marks that the section was sent, so an emptied list removes the rows.
        if (!$category->getData('permissions_sent')) {
            return;
        }

        if (!$this->config->isEnabled()) {
            return;
        }

        if (!$this->authorization->isAllowed('Magento_CatalogPermissions::catalog_magento_catalogpermissions')) {
            return;
        }

        $this->rows->save((int) $category->getId(), (array) $category->getData('permissions'));
    }
}
