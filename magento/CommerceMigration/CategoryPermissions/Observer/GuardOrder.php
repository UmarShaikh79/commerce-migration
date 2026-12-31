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
use Magento\Framework\Exception\LocalizedException;

/**
 * Checks again when the order is placed, for products that were already in the cart.
 */
class GuardOrder implements ObserverInterface
{
    /** @var \CommerceMigration\CategoryPermissions\Service\AccessService */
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
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $quote = $observer->getEvent()->getData('quote');
        foreach ($quote->getAllVisibleItems() as $item) {
            if ($this->access->canBuy(
                (int) $item->getProductId(),
                (int) $quote->getCustomerGroupId(),
                (int) $quote->getStoreId()
            )) {
                continue;
            }

            throw new LocalizedException(__('%1 is not available to you. Remove it from the cart.', $item->getName()));
        }
    }
}
