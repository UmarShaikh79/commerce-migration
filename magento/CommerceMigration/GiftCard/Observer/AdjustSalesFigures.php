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
 * Takes the refunds that went back to gift cards out of the dashboard sales figures.
 */
class AdjustSalesFigures implements ObserverInterface
{
    private const EXPRESSION = ' - IF(main_table.base_gift_cards_refunded IS NOT NULL,'
        . ' main_table.base_gift_cards_refunded - IFNULL(main_table.base_tax_refunded, 0)'
        . ' - IFNULL(main_table.base_shipping_refunded, 0), 0)';

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $transfer = $observer->getData('expression_object');
        $transfer->setExpression((string) $transfer->getExpression() . self::EXPRESSION);
    }
}
