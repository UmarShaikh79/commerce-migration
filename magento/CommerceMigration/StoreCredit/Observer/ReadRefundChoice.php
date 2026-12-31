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
 * Remembers that the admin asked for the refund to go to store credit.
 */
class ReadRefundChoice implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $input = (array) $observer->getEvent()->getData('input');
        if (empty($input['refund_to_store_credit'])) {
            return;
        }

        $creditmemo = $observer->getEvent()->getData('creditmemo');
        $creditmemo->setData('commerce_refund_to_credit', true);
        // Without an amount the whole refund goes to store credit; a typed one is the total to put there.
        if (!isset($input['store_credit_amount'])) {
            return;
        }

        $creditmemo->setData('commerce_store_credit_amount', max(0.0, (float) $input['store_credit_amount']));
    }
}
