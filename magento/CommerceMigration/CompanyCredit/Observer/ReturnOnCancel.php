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
 * Returns the credit of a canceled order and says so on the order.
 */
class ReturnOnCancel implements ObserverInterface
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
        $order = $observer->getEvent()->getData('order');
        if ($order->getPayment()->getMethod() !== CompanyCredit::CODE) {
            return;
        }

        $returned = $this->orders->cancel($order);
        $amount = $order->getBaseCurrency()->formatTxt($order->getBaseGrandTotal());
        $message = __('Order is canceled. We reverted %1 to the company credit.', $amount);
        if ($returned === false) {
            $message = __('Order is canceled. The order amount is not reverted to the company credit.');
        }

        if ($returned === null) {
            $message = __(
                'Order is cancelled. The order amount is not reverted to the company credit '
                . 'because the company to which this customer belongs does not exist.'
            );
        }

        $order->addCommentToStatusHistory($message);
    }
}
