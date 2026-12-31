<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Observer;

use CommerceMigration\SharedCatalog\Model\ResourceModel\CategoryAccess;
use CommerceMigration\SharedCatalog\Service\CatalogFinder;
use CommerceMigration\SharedCatalog\Service\PermissionSync;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A new category is closed to every catalog until it is added to one.
 */
class CloseNewCategory implements ObserverInterface
{
    /** @var CatalogFinder */
    private CatalogFinder $finder;

    /** @var PermissionSync */
    private PermissionSync $sync;

    /**
     * Constructor.
     *
     * @param CatalogFinder $finder
     * @param PermissionSync $sync
     */
    public function __construct(
        CatalogFinder $finder,
        PermissionSync $sync
    ) {
        $this->finder = $finder;
        $this->sync = $sync;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $category = $observer->getEvent()->getData('category');
        if (!$category->isObjectNew()) {
            return;
        }

        if ((int) $category->getLevel() === 0) {
            return;
        }
        $groups = $this->finder->limitedGroups();
        $this->sync->state([(int) $category->getId()], $groups, CategoryAccess::DENY);
    }
}
