<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Cards applied before signing in stay on the cart after it is merged.
 */
class KeepCardsOnMerge implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $cards = $observer->getEvent()->getData('source')->getData('gift_cards');
        if (!$cards) {
            return;
        }

        $observer->getEvent()->getData('quote')->setData('gift_cards', $cards);
    }
}
