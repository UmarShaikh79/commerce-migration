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
 * Cancelling returns what was not invoiced.
 */
class ReturnOnCancel implements ObserverInterface
{
    /** @var \CommerceMigration\GiftCard\Service\RedemptionService */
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
        $amount = (float) $order->getData('base_gift_cards_amount')
            - (float) $order->getData('base_gift_cards_invoiced');
        if ($amount <= 0) {
            return;
        }

        $info = (string) __('Order #%1 cancelled.', $order->getIncrementId());
        $this->redemption->giveBack($order, $amount, $info);
    }
}
