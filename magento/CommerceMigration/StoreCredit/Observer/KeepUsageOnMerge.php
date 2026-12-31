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
 * A guest cart merged into the customer cart keeps the choice to use store credit.
 */
class KeepUsageOnMerge implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        if (!$observer->getEvent()->getData('source')->getData('use_customer_balance')) {
            return;
        }

        $observer->getEvent()->getData('quote')->setData('use_customer_balance', 1);
    }
}
