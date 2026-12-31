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
 * Runs before the order is saved: too little credit stops it.
 */
class TakeCredit implements ObserverInterface
{
    /** @var \CommerceMigration\CompanyCredit\Service\OrderCreditService */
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
     * React to the event.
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

        $this->orders->take($order);
        $order->setData('company_credit_taken', true);
    }
}
