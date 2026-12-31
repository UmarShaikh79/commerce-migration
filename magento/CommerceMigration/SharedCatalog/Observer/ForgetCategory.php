<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Observer;

use CommerceMigration\SharedCatalog\Model\ResourceModel\CategoryAccess;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A deleted category is no longer part of any catalog.
 */
class ForgetCategory implements ObserverInterface
{
    /** @var CategoryAccess */
    private CategoryAccess $access;

    /**
     * Constructor.
     *
     * @param CategoryAccess $access
     */
    public function __construct(
        CategoryAccess $access
    ) {
        $this->access = $access;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $this->access->forgetCategory((int) $observer->getEvent()->getData('category')->getId());
    }
}
