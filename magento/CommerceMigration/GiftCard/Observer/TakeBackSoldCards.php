<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Observer;

use CommerceMigration\GiftCard\Model\Product\Type\GiftCard;
use CommerceMigration\GiftCard\Service\SoldCardService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Refunded or cancelled lines give their unused cards back.
 */
class TakeBackSoldCards implements ObserverInterface
{
    /** @var SoldCardService */
    private SoldCardService $soldCards;

    /**
     * Constructor.
     *
     * @param SoldCardService $soldCards
     */
    public function __construct(SoldCardService $soldCards)
    {
        $this->soldCards = $soldCards;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $creditmemo = $observer->getEvent()->getData('creditmemo');
        if ($creditmemo) {
            foreach ($creditmemo->getAllItems() as $line) {
                $item = $line->getOrderItem();
                if ($item->getProductType() !== GiftCard::CODE) {
                    continue;
                }

                if ($line->getQty() <= 0) {
                    continue;
                }

                $this->soldCards->takeBack($item, (int) $line->getQty());
            }

            return;
        }

        foreach ($observer->getEvent()->getData('order')->getAllItems() as $item) {
            if ($item->getProductType() === GiftCard::CODE) {
                $this->soldCards->takeBack($item, (int) $item->getQtyCanceled());
            }
        }
    }
}
