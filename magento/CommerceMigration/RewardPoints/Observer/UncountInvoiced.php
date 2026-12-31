<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A cancelled invoice gives its part back to the order.
 */
class UncountInvoiced implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $invoice = $observer->getEvent()->getData('invoice');
        $order = $invoice->getOrder();
        $fields = [
            'rwrd_currency_amount_invoiced' => 'reward_currency_amount',
            'base_rwrd_crrncy_amt_invoiced' => 'base_reward_currency_amount',
        ];
        foreach ($fields as $total => $part) {
            $order->setData($total, (float) $order->getData($total) - (float) $invoice->getData($part));
        }
    }
}
