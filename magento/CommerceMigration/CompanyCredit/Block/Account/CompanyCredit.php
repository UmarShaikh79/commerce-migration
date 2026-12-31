<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Block\Account;

use CommerceMigration\CompanyCredit\Data\Credit as CreditData;
use CommerceMigration\CompanyCredit\Service\HistoryList;
use CommerceMigration\CompanyCredit\Service\CompanyResolver;
use CommerceMigration\CompanyCredit\Service\CreditService;
use Magento\Customer\Model\Session;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Credit and history of the signed in customer's own company.
 */
class CompanyCredit extends Template
{
    /** @var Session */
    private Session $customerSession;

    /** @var CompanyResolver */
    private CompanyResolver $companyResolver;

    /** @var CreditService */
    private CreditService $credits;

    /** @var HistoryList */
    private HistoryList $history;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param CompanyResolver $companyResolver
     * @param CreditService $credits
     * @param HistoryList $history
     * @param PriceCurrencyInterface $priceCurrency
     * @param array $data
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        CompanyResolver $companyResolver,
        CreditService $credits,
        HistoryList $history,
        PriceCurrencyInterface $priceCurrency,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->customerSession = $customerSession;
        $this->companyResolver = $companyResolver;
        $this->credits = $credits;
        $this->history = $history;
        $this->priceCurrency = $priceCurrency;
    }

    /**
     * The credit of the customer's company.
     *
     * @return CreditData
     */
    public function getCredit(): CreditData
    {
        return $this->credits->get($this->companyId('Magento_Company::credit'));
    }

    /**
     * History entries of the page, for members allowed to see them.
     *
     * @return \CommerceMigration\CompanyCredit\Data\HistoryEntry[]
     */
    public function getHistory(): array
    {
        $companyId = $this->companyId('Magento_Company::credit_history');

        return $companyId === 0 ? [] : $this->history->page($companyId, $this->getPage());
    }

    /**
     * Current page.
     *
     * @return int
     */
    public function getPage(): int
    {
        return max(1, (int) $this->getRequest()->getParam('p'));
    }

    /**
     * Number of pages.
     *
     * @return int
     */
    public function getPages(): int
    {
        $companyId = $this->companyId('Magento_Company::credit_history');

        return $companyId === 0 ? 0 : (int) ceil($this->history->count($companyId) / 20);
    }

    /**
     * Amount in a given currency.
     *
     * @param float $amount
     * @param string $currency
     * @return string
     */
    public function money(float $amount, string $currency): string
    {
        return (string) $this->priceCurrency->format($amount, false, 2, null, $currency ?: null);
    }

    /**
     * Format an amount in the credit's currency.
     *
     * @param float $amount
     * @return string
     */
    public function price(float $amount): string
    {
        $currency = $this->getCredit()->getCurrency() ?: null;

        return $this->priceCurrency->format($amount, false, 2, null, $currency);
    }

    /**
     * Company id for a permission.
     *
     * @param string $permission
     * @return int
     */
    private function companyId(string $permission): int
    {
        return $this->companyResolver->companyFor((int) $this->customerSession->getCustomerId(), $permission);
    }
}
