<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Observer;

use CommerceMigration\CompanyCredit\Model\Payment\CompanyCredit;
use CommerceMigration\CompanyCredit\Service\OrderCreditService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Credits a refund of an order paid on account back to the company.
 */
class ReturnOnRefund implements ObserverInterface
{
    /** @var OrderCreditService */
    private OrderCreditService $orders;

    /**
     * Constructor.
     *
     * @param OrderCreditService $orders
     */
    public function __construct(
        OrderCreditService $orders
    ) {
        $this->orders = $orders;
    }

    /**
     * Execute.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $creditmemo = $observer->getEvent()->getData('creditmemo');
        $order = $creditmemo->getOrder();
        if ($order->getPayment()->getMethod() !== CompanyCredit::CODE) {
            return;
        }

        $comment = '';
        foreach ($creditmemo->getComments() ?: [] as $item) {
            $comment = (string) $item->getComment();
            break;
        }

        $this->orders->refund($order, round((float) $creditmemo->getBaseGrandTotal(), 2), $comment);
    }
}
