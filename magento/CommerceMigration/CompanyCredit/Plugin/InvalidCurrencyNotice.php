<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Plugin;

use CommerceMigration\CompanyCredit\Service\CreditCurrency;
use CommerceMigration\CompanyCredit\Service\CreditService;
use CommerceMigration\Company\Controller\Adminhtml\Company\Edit;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Message\ManagerInterface;

/**
 * Point out a company whose credit currency is no website's base currency any more.
 */
class InvalidCurrencyNotice
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var CreditService */
    private CreditService $credits;

    /** @var CreditCurrency */
    private CreditCurrency $currencies;

    /** @var ManagerInterface */
    private ManagerInterface $messages;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param CreditService $credits
     * @param CreditCurrency $currencies
     * @param ManagerInterface $messages
     */
    public function __construct(
        RequestInterface $request,
        CreditService $credits,
        CreditCurrency $currencies,
        ManagerInterface $messages
    ) {
        $this->request = $request;
        $this->credits = $credits;
        $this->currencies = $currencies;
        $this->messages = $messages;
    }

    /**
     * Before the company page is shown.
     *
     * @param Edit $action
     * @return void
     */
    public function beforeExecute(Edit $action): void
    {
        $companyId = (int) $this->request->getParam('id');
        if ($companyId === 0) {
            return;
        }

        $currency = (string) $this->credits->get($companyId)->getCurrency();
        if ($currency === '') {
            return;
        }

        if (in_array($currency, $this->currencies->codes(), true)) {
            return;
        }

        $this->messages->addNoticeMessage(__(
            'The credit currency of this company is no longer the base currency of any website.'
            . ' Change it in the Company Credit section.'
        ));
    }
}
