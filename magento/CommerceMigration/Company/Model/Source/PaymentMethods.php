<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Payment\Helper\Data as PaymentData;

/**
 * Every payment method as one flat list; the grouped core list does not work in a form multiselect.
 */
class PaymentMethods implements OptionSourceInterface
{
    /** @var PaymentData */
    private PaymentData $payment;

    /**
     * Constructor.
     *
     * @param PaymentData $payment
     */
    public function __construct(
        PaymentData $payment
    ) {
        $this->payment = $payment;
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        $options = [];
        foreach ($this->payment->getPaymentMethodList(true, false) as $code => $title) {
            $options[] = ['value' => (string) $code, 'label' => (string) $title === '' ? (string) $code : $title];
        }

        return $options;
    }
}
