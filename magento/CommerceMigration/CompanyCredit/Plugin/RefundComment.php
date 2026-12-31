<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Plugin;

use CommerceMigration\CompanyCredit\Model\Payment\CompanyCredit;
use Magento\Sales\Model\Order;

/**
 * Says where a refund went: to the company credit.
 */
class RefundComment
{
    /**
     * Before a comment is added to an order.
     *
     * @param Order $order
     * @param mixed $comment
     * @param mixed $status
     * @return array
     */
    public function beforeAddStatusHistoryComment(Order $order, $comment, $status = false): array
    {
        $payment = $order->getPayment();
        $creditmemo = $payment && $payment->getMethod() === CompanyCredit::CODE ? $payment->getCreditmemo() : null;
        if (!$creditmemo) {
            return [$comment, $status];
        }

        $amount = $order->getBaseCurrency()->formatTxt($creditmemo->getBaseGrandTotal());
        foreach ([__('We refunded %1 online.', $amount), __('We refunded %1 offline.', $amount)] as $core) {
            if (strpos((string) $comment, (string) $core) !== false) {
                return [__('We refunded %1 to the company credit.', $amount), $status];
            }
        }

        return [$comment, $status];
    }
}
