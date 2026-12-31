<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Model\Checkout;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\CompanyCredit\Exception\CreditException;
use CommerceMigration\CompanyCredit\Service\CompanyResolver;
use CommerceMigration\CompanyCredit\Service\CreditService;
use CommerceMigration\CompanyCredit\Service\ExchangeRate;
use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Pricing\PriceCurrencyInterface;

/**
 * What the checkout needs to show the credit of the company and whether the order fits.
 */
class CreditConfigProvider implements ConfigProviderInterface
{
    /** @var CheckoutSession */
    private CheckoutSession $checkoutSession;

    /** @var CompanyResolver */
    private CompanyResolver $resolver;

    /** @var CreditService */
    private CreditService $credits;

    /** @var ExchangeRate */
    private ExchangeRate $rates;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $prices;

    /**
     * Constructor.
     *
     * @param CheckoutSession $checkoutSession
     * @param CompanyResolver $resolver
     * @param CreditService $credits
     * @param ExchangeRate $rates
     * @param CompanyRepositoryInterface $companies
     * @param PriceCurrencyInterface $prices
     */
    public function __construct(
        CheckoutSession $checkoutSession,
        CompanyResolver $resolver,
        CreditService $credits,
        ExchangeRate $rates,
        CompanyRepositoryInterface $companies,
        PriceCurrencyInterface $prices
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->resolver = $resolver;
        $this->credits = $credits;
        $this->rates = $rates;
        $this->companies = $companies;
        $this->prices = $prices;
    }

    /**
     * Checkout settings.
     *
     * @return array
     */
    public function getConfig()
    {
        $quote = $this->checkoutSession->getQuote();
        $companyId = $this->resolver->payer((int) $quote->getCustomerId());
        if ($companyId === 0) {
            return [];
        }

        $credit = $this->credits->get($companyId);
        $currency = $credit->getCurrency() ?: (string) $quote->getBaseCurrencyCode();
        try {
            $rate = $this->rates->get((string) $quote->getBaseCurrencyCode(), $currency);
        } catch (CreditException $exception) {
            $rate = 0.0;
        }

        $money = fn (float $amount): string => (string) $this->prices->format($amount, false, 2, null, $currency);

        return ['payment' => ['companycredit' => [
            'available' => $credit->getAvailable(),
            'availableFormatted' => $money($credit->getAvailable()),
            'limitFormatted' => $money((float) $credit->getLimit()),
            'exceedLimit' => $credit->isExceedAllowed(),
            'currency' => $currency,
            'symbol' => (string) $this->prices->getCurrencySymbol(null, $currency),
            'rate' => $rate,
            'companyName' => (string) $this->companies->get($companyId)->getCompanyName(),
        ]]];
    }
}
