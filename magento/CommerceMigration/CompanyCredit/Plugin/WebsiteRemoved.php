<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Plugin;

use CommerceMigration\CompanyCredit\Service\CurrencyWarning;
use Magento\Store\Model\Website;

/**
 * A deleted website may take a credit currency with it.
 */
class WebsiteRemoved
{
    /** @var CurrencyWarning */
    private CurrencyWarning $warning;

    /**
     * Constructor.
     *
     * @param CurrencyWarning $warning
     */
    public function __construct(CurrencyWarning $warning)
    {
        $this->warning = $warning;
    }

    /**
     * Warn once the website is gone.
     *
     * @param Website $website
     * @param Website $result
     * @return Website
     */
    public function afterAfterDelete(Website $website, $result)
    {
        $this->warning->leftBehind((string) $website->getName(), (string) $website->getBaseCurrencyCode());

        return $result;
    }
}
