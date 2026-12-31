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
use Magento\Framework\Message\ManagerInterface;

/**
 * Takes out of the cart what may no longer be bought, when the cart is changed.
 */
class CleanCart implements ObserverInterface
{
    /** @var AccessService */
    private AccessService $access;

    /** @var ManagerInterface */
    private ManagerInterface $messages;

    /**
     * Constructor.
     *
     * @param AccessService $access
     * @param ManagerInterface $messages
     */
    public function __construct(
        AccessService $access,
        ManagerInterface $messages
    ) {
        $this->access = $access;
        $this->messages = $messages;
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer)
    {
        $quote = $observer->getEvent()->getData('cart')->getQuote();
        $group = (int) $quote->getCustomerGroupId();
        $store = (int) $quote->getStoreId();
        foreach ($quote->getAllVisibleItems() as $item) {
            if ($this->access->canBuy((int) $item->getProductId(), $group, $store)) {
                continue;
            }

            $quote->deleteItem($item);
            $message = (string) __('You cannot add "%1" to the cart.', $item->getName());
            $quote->setHasError(true)->addMessage($message);
            // The quote's messages do not survive the redirect to the cart page.
            $this->messages->addErrorMessage($message);
        }
    }
}
