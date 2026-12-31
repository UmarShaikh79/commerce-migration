<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Service\OrderGuard;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteManagement;

/**
 * Stops an order the company does not allow.
 */
class GuardOrder
{
    /** @var \CommerceMigration\Company\Service\OrderGuard */
    private OrderGuard $guard;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param OrderGuard $guard
     * @param Config $config
     */
    public function __construct(
        OrderGuard $guard,
        Config $config
    ) {
        $this->guard = $guard;
        $this->config = $config;
    }

    /**
     * Runs before submit().
     *
     * @param QuoteManagement $subject
     * @param Quote $quote
     * @param mixed[] $orderData
     * @return null
     */
    public function beforeSubmit(QuoteManagement $subject, Quote $quote, $orderData = [])
    {
        if (!$this->config->isActive()) {
            return null;
        }

        $websiteId = (int) $quote->getStore()->getWebsiteId();
        $this->guard->assertMayOrder((int) $quote->getCustomerId(), $websiteId);

        return null;
    }
}
