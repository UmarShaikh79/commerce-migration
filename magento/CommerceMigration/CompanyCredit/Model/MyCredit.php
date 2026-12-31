<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Model;

use CommerceMigration\CompanyCredit\Api\Data\BalanceInterface;
use CommerceMigration\CompanyCredit\Api\MyCreditInterface;
use CommerceMigration\CompanyCredit\Data\ApiBalance;
use CommerceMigration\CompanyCredit\Exception\CreditException;
use CommerceMigration\CompanyCredit\Service\CompanyResolver;
use CommerceMigration\CompanyCredit\Service\CreditService;

/**
 * Reads the credit for someone allowed to see it.
 */
class MyCredit implements MyCreditInterface
{
    /** @var \CommerceMigration\CompanyCredit\Service\CompanyResolver */
    private CompanyResolver $companies;

    /** @var \CommerceMigration\CompanyCredit\Service\CreditService */
    private CreditService $credits;

    /**
     * Constructor.
     *
     * @param CompanyResolver $companies
     * @param CreditService $credits
     */
    public function __construct(
        CompanyResolver $companies,
        CreditService $credits
    ) {
        $this->companies = $companies;
        $this->credits = $credits;
    }

    private const PERMISSION = 'Magento_Company::credit';

    /**
     * @inheritdoc
     */
    public function get(int $customerId): BalanceInterface
    {
        $companyId = $this->companies->companyFor($customerId, self::PERMISSION);
        if ($companyId === 0) {
            throw new CreditException(__('You cannot see the credit of a company.'));
        }

        return new ApiBalance($this->credits->get($companyId));
    }
}
