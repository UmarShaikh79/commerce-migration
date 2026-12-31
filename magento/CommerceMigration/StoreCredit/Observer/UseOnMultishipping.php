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
 * Store credit ticked or unticked on the billing step of an order to several addresses.
 *
 * Only that step sends the field, so other checkouts keep what they set through their own calls.
 */
class UseOnMultishipping implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $quote = $observer->getEvent()->getPayment()->getQuote();
        if (!$quote->getIsMultiShipping()) {
            return;
        }

        $input = $observer->getEvent()->getInput();
        $additional = (array) $input->getData('additional_data');
        $value = $input->getData('use_customer_balance') ?? $additional['use_customer_balance'] ?? null;
        if ($value === null) {
            return;
        }

        $quote->setData('use_customer_balance', (int) (bool) $value);
    }
}
