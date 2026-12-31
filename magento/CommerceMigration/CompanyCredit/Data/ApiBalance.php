<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Data;

use CommerceMigration\CompanyCredit\Api\Data\BalanceInterface;
use CommerceMigration\CompanyCredit\Data\Credit;

/**
 * A credit record shaped for the API.
 */
class ApiBalance implements BalanceInterface
{
    /** @var Credit */
    private $credit;

    /**
     * Constructor.
     *
     * @param Credit $credit
     */
    public function __construct(Credit $credit)
    {
        $this->credit = $credit;
    }

    /**
     * @inheritdoc
     */
    public function getCreditLimit(): float
    {
        return (float) $this->credit->getLimit();
    }

    /**
     * @inheritdoc
     */
    public function getBalance(): float
    {
        return $this->credit->getBalance();
    }

    /**
     * @inheritdoc
     */
    public function getAvailableCredit(): float
    {
        return $this->credit->getAvailable();
    }

    /**
     * @inheritdoc
     */
    public function getCurrencyCode(): string
    {
        return $this->credit->getCurrency();
    }
}
