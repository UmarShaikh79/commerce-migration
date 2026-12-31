<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Data\Api;

use Magento\Framework\DataObject;
use CommerceMigration\CompanyCredit\Api\Data\HistoryInterface;

/**
 * One credit history entry.
 */
class History extends DataObject implements HistoryInterface
{
    /**
     * @inheritdoc
     */
    public function getId()
    {
        $value = $this->getData('id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function getCompanyCreditId()
    {
        $value = $this->getData('company_credit_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function getUserId()
    {
        $value = $this->getData('user_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function getUserType()
    {
        $value = $this->getData('user_type');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function getCurrencyCredit()
    {
        $value = $this->getData('currency_credit');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function getCurrencyOperation()
    {
        $value = $this->getData('currency_operation');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function getRate()
    {
        $value = $this->getData('rate');

        return $value === null ? null : (float) $value;
    }

    /**
     * @inheritdoc
     */
    public function getRateCredit()
    {
        $value = $this->getData('rate_credit');

        return $value === null ? null : (float) $value;
    }

    /**
     * @inheritdoc
     */
    public function getAmount()
    {
        $value = $this->getData('amount');

        return $value === null ? null : (float) $value;
    }

    /**
     * @inheritdoc
     */
    public function getBalance()
    {
        $value = $this->getData('balance');

        return $value === null ? null : (float) $value;
    }

    /**
     * @inheritdoc
     */
    public function getCreditLimit()
    {
        $value = $this->getData('credit_limit');

        return $value === null ? null : (float) $value;
    }

    /**
     * @inheritdoc
     */
    public function getAvailableLimit()
    {
        $value = $this->getData('available_limit');

        return $value === null ? null : (float) $value;
    }

    /**
     * @inheritdoc
     */
    public function getType()
    {
        $value = $this->getData('type');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function getDatetime()
    {
        $value = $this->getData('datetime');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function getPurchaseOrder()
    {
        $value = $this->getData('purchase_order');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function getCustomReferenceNumber()
    {
        $value = $this->getData('custom_reference_number');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function getComment()
    {
        $value = $this->getData('comment');

        return $value === null ? null : (string) $value;
    }
}
