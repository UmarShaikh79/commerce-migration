<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Block\Adminhtml;

use CommerceMigration\CompanyCredit\Data\Credit;
use CommerceMigration\CompanyCredit\Data\HistoryEntry;
use CommerceMigration\CompanyCredit\Service\CreditService;
use CommerceMigration\CompanyCredit\Service\HistoryList;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Pricing\PriceCurrencyInterface;

/**
 * Payments received and the credit history on the company page.
 */
class CompanyHistory extends Template
{
    /** @var CreditService */
    private CreditService $credits;

    /** @var HistoryList */
    private HistoryList $history;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $prices;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param CreditService $credits
     * @param HistoryList $history
     * @param PriceCurrencyInterface $prices
     * @param array $data
     */
    public function __construct(
        Context $context,
        CreditService $credits,
        HistoryList $history,
        PriceCurrencyInterface $prices,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->credits = $credits;
        $this->history = $history;
        $this->prices = $prices;
    }

    /**
     * Company being edited, 0 for a new one.
     *
     * @return int
     */
    public function getCompanyId(): int
    {
        return (int) $this->getRequest()->getParam('id');
    }

    /**
     * Its account.
     *
     * @return Credit
     */
    public function getCredit(): Credit
    {
        return $this->credits->get($this->getCompanyId());
    }

    /**
     * Current page of the history.
     *
     * @return int
     */
    public function getPage(): int
    {
        return max(1, (int) $this->getRequest()->getParam('credit_page'));
    }

    /**
     * Entries of the page.
     *
     * @return HistoryEntry[]
     */
    public function getEntries(): array
    {
        return $this->history->page($this->getCompanyId(), $this->getPage());
    }

    /**
     * Number of pages.
     *
     * @return int
     */
    public function getPages(): int
    {
        return (int) ceil($this->history->count($this->getCompanyId()) / 20);
    }

    /**
     * Amount with its currency.
     *
     * @param float $amount
     * @param string $currency
     * @return string
     */
    public function money(float $amount, string $currency): string
    {
        return (string) $this->prices->format($amount, false, 2, null, $currency ?: null);
    }
}
