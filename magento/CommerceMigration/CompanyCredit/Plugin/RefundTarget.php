<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Plugin;

use CommerceMigration\CompanyCredit\Model\Payment\CompanyCredit;
use Magento\Sales\Model\Order\Payment;

/**
 * Keeps the credit memo on the payment while it is refunded. Offline methods do not get it from the core.
 */
class RefundTarget
{
    /**
     * Before a refund.
     *
     * @param Payment $payment
     * @param mixed $creditmemo
     * @return void
     */
    public function beforeRefund(Payment $payment, $creditmemo): void
    {
        if ($payment->getMethod() === CompanyCredit::CODE) {
            $payment->setCreditmemo($creditmemo);
        }
    }
}
