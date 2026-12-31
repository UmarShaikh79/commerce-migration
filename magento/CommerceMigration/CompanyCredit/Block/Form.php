<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Block;

use CommerceMigration\CompanyCredit\Service\CreditService;
use Magento\Backend\Model\Session\Quote as AdminQuote;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Template\Context;
use Magento\Payment\Block\Form as PaymentForm;

/**
 * Payment on account when an administrator creates an order: the available credit and the reference number.
 */
class Form extends PaymentForm
{
    /** @var mixed */
    protected $_template = 'CommerceMigration_CompanyCredit::form.phtml';

    /** @var CreditService */
    private CreditService $credits;

    /** @var \CommerceMigration\CompanyCredit\Model\ResourceModel\Credit */
    private \CommerceMigration\CompanyCredit\Model\ResourceModel\Credit $resource;

    /** @var AdminQuote */
    private AdminQuote $quote;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $prices;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param CreditService $credits
     * @param \CommerceMigration\CompanyCredit\Model\ResourceModel\Credit $resource
     * @param AdminQuote $quote
     * @param PriceCurrencyInterface $prices
     * @param array $data
     */
    public function __construct(
        Context $context,
        CreditService $credits,
        \CommerceMigration\CompanyCredit\Model\ResourceModel\Credit $resource,
        AdminQuote $quote,
        PriceCurrencyInterface $prices,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->credits = $credits;
        $this->resource = $resource;
        $this->quote = $quote;
        $this->prices = $prices;
    }

    /**
     * Available credit of the customer's company, empty when there is none.
     *
     * @return string
     */
    public function getAvailableCredit(): string
    {
        $companyId = $this->resource->companyOfCustomer((int) $this->quote->getQuote()->getCustomerId());
        if ($companyId === 0) {
            return '';
        }

        $credit = $this->credits->get($companyId);
        $currency = $credit->getCurrency() ?: null;

        return (string) $this->prices->format($credit->getAvailable(), false, 2, null, $currency);
    }
}
