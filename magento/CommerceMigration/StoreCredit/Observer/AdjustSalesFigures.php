<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Money put on store credit stays with the store, so the sales figures count it.
 */
class AdjustSalesFigures implements ObserverInterface
{
    private const EXPRESSION = ' + IF(main_table.bs_customer_bal_total_refunded IS NULL, 0,'
        . ' main_table.bs_customer_bal_total_refunded - IFNULL(main_table.base_tax_refunded, 0)'
        . ' - IFNULL(main_table.base_shipping_refunded, 0))';

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $transfer = $observer->getData('expression_object');
        $transfer->setExpression((string) $transfer->getExpression() . self::EXPRESSION);
    }
}
