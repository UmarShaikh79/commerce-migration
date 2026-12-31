<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Observer;

use CommerceMigration\AdminRoleLimits\Service\CurrentScope;
use CommerceMigration\AdminRoleLimits\Service\ProductGuard;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Checks catalog product delete before for a limited admin.
 */
class DeleteProduct implements ObserverInterface
{
    /** @var CurrentScope */
    private CurrentScope $scope;

    /** @var ProductGuard */
    private ProductGuard $products;

    /**
     * Constructor.
     *
     * @param CurrentScope $scope
     * @param ProductGuard $products
     */
    public function __construct(
        CurrentScope $scope,
        ProductGuard $products
    ) {
        $this->scope = $scope;
        $this->products = $products;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $productId = (int) $observer->getEvent()->getData('product')->getId();
        $this->products->beforeDelete($this->scope->get(), $productId);
    }
}
