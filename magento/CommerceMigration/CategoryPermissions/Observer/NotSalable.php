<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Observer;

use CommerceMigration\CategoryPermissions\Service\AccessService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A product that may not be bought has no add to cart button.
 */
class NotSalable implements ObserverInterface
{
    /** @var AccessService */
    private AccessService $access;

    /**
     * Constructor.
     *
     * @param AccessService $access
     */
    public function __construct(
        AccessService $access
    ) {
        $this->access = $access;
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer)
    {
        $product = $observer->getEvent()->getData('product');
        if ($this->access->isBuyable((int) $product->getId())) {
            return;
        }

        $observer->getEvent()->getData('salable')->setIsSalable(false);
    }
}
