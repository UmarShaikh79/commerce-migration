<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Plugin;

use CommerceMigration\Company\Ui\DataProvider\CompanyFormDataProvider;
use CommerceMigration\CompanyCredit\Service\CreditService;

/**
 * Fills the Company Credit part of the company form.
 */
class CompanyFormCredit
{
    /** @var CreditService */
    private CreditService $credits;

    /**
     * Constructor.
     *
     * @param CreditService $credits
     */
    public function __construct(CreditService $credits)
    {
        $this->credits = $credits;
    }

    /**
     * After the form data is read.
     *
     * @param CompanyFormDataProvider $subject
     * @param array|null $result
     * @return array|null
     */
    public function afterGetData(CompanyFormDataProvider $subject, $result)
    {
        foreach ((array) $result as $companyId => $data) {
            if (!(int) $companyId) {
                continue;
            }

            if (isset($data['company_credit'])) {
                continue;
            }

            $credit = $this->credits->get((int) $companyId);
            if ($credit->getId() === 0) {
                continue;
            }

            $result[$companyId]['company_credit'] = [
                'currency_code' => $credit->getCurrency(),
                'credit_limit' => $credit->getLimit() === null ? '' : number_format($credit->getLimit(), 2, '.', ''),
                'exceed_limit' => $credit->isExceedAllowed() ? '1' : '0',
            ];
        }

        return $result;
    }
}
