<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Model\Payment;

use Magento\Payment\Model\Method\AbstractMethod;

/**
 * Pay on account. Nothing is charged: the company owes the amount.
 */
class CompanyCredit extends AbstractMethod
{
    public const CODE = 'companycredit';

    /** @var string */
    protected $_code = self::CODE;

    /** @var bool */
    protected $_isOffline = true;

    /** @var mixed */
    protected $_canCapture = true;

    /** @var mixed */
    protected $_canAuthorize = true;

    /** @var mixed */
    protected $_formBlockType = \CommerceMigration\CompanyCredit\Block\Form::class;

    /** @var mixed */
    protected $_infoBlockType = \CommerceMigration\CompanyCredit\Block\Info::class;

    /**
     * Assign data.
     *
     * @param \Magento\Framework\DataObject $data
     * @return $this
     */
    public function assignData(\Magento\Framework\DataObject $data)
    {
        parent::assignData($data);
        $additional = $data->getData('additional_data');
        $number = is_array($additional) ? ($additional['po_number'] ?? '') : '';
        $number = $data->getData('po_number') ?: $number;
        $this->getInfoInstance()->setPoNumber(mb_substr(trim((string) $number), 0, 60));

        return $this;
    }

    /**
     * With "Processing" as the new order status the order is invoiced at once, as in Commerce.
     *
     * @return bool
     */
    public function canCapture()
    {
        return $this->getConfigData('order_status') === 'processing';
    }

    /**
     * What happens when the order is placed.
     *
     * @return string|null
     */
    public function getConfigPaymentAction()
    {
        return $this->canCapture() ? self::ACTION_AUTHORIZE_CAPTURE : null;
    }

    /**
     * Capture needs nothing: the amount is already charged to the company.
     *
     * @param \Magento\Payment\Model\InfoInterface $payment
     * @param float $amount
     * @return $this
     */
    public function capture(\Magento\Payment\Model\InfoInterface $payment, $amount)
    {
        return $this;
    }

    /**
     * Nothing to authorize.
     *
     * @param \Magento\Payment\Model\InfoInterface $payment
     * @param float $amount
     * @return $this
     */
    public function authorize(\Magento\Payment\Model\InfoInterface $payment, $amount)
    {
        return $this;
    }
}
