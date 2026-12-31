<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Block;

use Magento\Payment\Block\Info as PaymentInfo;

/**
 * Payment information of an order paid on account: the amount charged and the reference number.
 */
class Info extends PaymentInfo
{
    /**
     * Lines shown under the method name.
     *
     * @param \Magento\Framework\DataObject|array|null $transport
     * @return \Magento\Framework\DataObject
     */
    protected function _prepareSpecificInformation($transport = null)
    {
        $transport = parent::_prepareSpecificInformation($transport);
        $info = $this->getInfo();
        $order = $info->getData('order') ?: ($info instanceof \Magento\Sales\Model\Order\Payment
            ? $info->getOrder() : null);
        if (!$order) {
            return $transport;
        }

        $data = [(string) __('Amount charged') => $order->getOrderCurrency()->formatTxt($order->getGrandTotal())];
        if ($info->getPoNumber()) {
            $data[(string) __('Custom Reference Number')] = $info->getPoNumber();
        }

        return $transport->addData($data);
    }
}
