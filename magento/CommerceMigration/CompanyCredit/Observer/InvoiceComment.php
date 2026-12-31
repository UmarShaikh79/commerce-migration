<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Observer;

use CommerceMigration\CompanyCredit\Model\Payment\CompanyCredit;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;

/**
 * Notes the invoiced amount on an order paid on account.
 */
class InvoiceComment implements ObserverInterface
{
    /**
     * Execute.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        if ($order->getPayment()->getMethod() !== CompanyCredit::CODE) {
            return;
        }

        $invoice = $observer->getEvent()->getData('invoice');
        $amount = $order->getBaseCurrency()->formatTxt($invoice->getBaseGrandTotal());
        $order->addCommentToStatusHistory(__('Invoice created for %1', $amount), Order::STATE_PROCESSING);
    }
}
