<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Data\Api;

use Magento\Framework\DataObject;
use CommerceMigration\CompanyCredit\Api\Data\CreditLimitInterface;

/**
 * Credit account of a company, with the field names Commerce uses in its API.
 */
class CreditLimit extends DataObject implements CreditLimitInterface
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
    public function setId($value)
    {
        return $this->setData('id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCompanyId()
    {
        $value = $this->getData('company_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCompanyId($value)
    {
        return $this->setData('company_id', $value);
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
    public function setCreditLimit($value)
    {
        return $this->setData('credit_limit', $value);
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
    public function setBalance($value)
    {
        return $this->setData('balance', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCurrencyCode()
    {
        $value = $this->getData('currency_code');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCurrencyCode($value)
    {
        return $this->setData('currency_code', $value);
    }

    /**
     * @inheritdoc
     */
    public function getExceedLimit()
    {
        $value = $this->getData('exceed_limit');

        return $value === null ? null : (bool) $value;
    }

    /**
     * @inheritdoc
     */
    public function setExceedLimit($value)
    {
        return $this->setData('exceed_limit', $value);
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
    public function setAvailableLimit($value)
    {
        return $this->setData('available_limit', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCreditComment()
    {
        $value = $this->getData('credit_comment');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCreditComment($value)
    {
        return $this->setData('credit_comment', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCurrencyRate()
    {
        $value = $this->getData('currency_rate');

        return $value === null ? null : (float) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCurrencyRate($value)
    {
        return $this->setData('currency_rate', $value);
    }
}
