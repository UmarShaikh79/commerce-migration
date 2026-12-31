<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Observer;

use CommerceMigration\GiftCard\Service\RedemptionService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A payment that was not finished brings the cart back, so the cards get their money back too.
 */
class ReturnOnRestoredCart implements ObserverInterface
{
    /** @var RedemptionService */
    private RedemptionService $redemption;

    /**
     * Constructor.
     *
     * @param RedemptionService $redemption
     */
    public function __construct(RedemptionService $redemption)
    {
        $this->redemption = $redemption;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        // A canceled order has already given the money back.
        if (!$order) {
            return;
        }

        if ($order->isCanceled()) {
            return;
        }

        $amount = round((float) $order->getData('base_gift_cards_amount')
            - (float) $order->getData('base_gift_cards_invoiced'), 4);
        if ($amount <= 0) {
            return;
        }

        $info = (string) __('Order #%1 was not paid.', $order->getIncrementId());
        if ($this->redemption->giveBack($order, $amount, $info) === []) {
            return;
        }

        $order->getResource()->saveAttribute($order, 'gift_cards');
    }
}
