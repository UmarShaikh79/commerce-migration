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
 * Runs before the payment: a card that cannot pay stops the order, and nothing is charged.
 */
class TakeBalance implements ObserverInterface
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
        $this->redemption->take($order);
        $order->setData('gift_cards_taken', true);
    }
}
