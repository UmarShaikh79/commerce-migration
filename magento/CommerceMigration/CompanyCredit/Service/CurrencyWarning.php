<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;
use Magento\Framework\Message\ManagerInterface;

/**
 * Tells the administrator when companies are left with credit in a currency no website uses as before.
 */
class CurrencyWarning
{
    /** @var CreditResource */
    private CreditResource $resource;

    /** @var ManagerInterface */
    private ManagerInterface $messages;

    /**
     * Constructor.
     *
     * @param CreditResource $resource
     * @param ManagerInterface $messages
     */
    public function __construct(CreditResource $resource, ManagerInterface $messages)
    {
        $this->resource = $resource;
        $this->messages = $messages;
    }

    /**
     * Warn when companies still keep their credit in the currency a website had.
     *
     * @param string $website Names of the websites that lost the currency.
     * @param string $currency
     * @return void
     */
    public function leftBehind(string $website, string $currency): void
    {
        if (!$this->resource->companiesIn($currency)) {
            return;
        }

        $this->messages->addWarningMessage(__(
            'The base currency of %1 has changed, and one or more companies still keep their credit in %2.'
            . ' Convert it under Customers > Company Credit.',
            $website,
            $currency
        ));
    }
}
