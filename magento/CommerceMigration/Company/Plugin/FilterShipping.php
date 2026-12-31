<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Service\MethodFilter;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Shipping\Model\Shipping;

/**
 * Skips carriers a company may not use.
 */
class FilterShipping
{
    /** @var \CommerceMigration\Company\Service\MethodFilter */
    private MethodFilter $filter;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param MethodFilter $filter
     * @param Config $config
     */
    public function __construct(
        MethodFilter $filter,
        Config $config
    ) {
        $this->filter = $filter;
        $this->config = $config;
    }

    /**
     * Runs around collectCarrierRates().
     *
     * @param Shipping $subject
     * @param callable $proceed
     * @param string $carrierCode
     * @param RateRequest $request
     * @return Shipping
     */
    public function aroundCollectCarrierRates(Shipping $subject, callable $proceed, $carrierCode, $request)
    {
        $items = (array) $request->getAllItems();
        $item = reset($items);
        $customerId = $item && $item->getQuote() ? (int) $item->getQuote()->getCustomerId() : 0;
        if ($this->config->isActive()) {
            if (!$this->filter->isAllowed('shipping', $customerId, (string) $carrierCode)) {
                return $subject;
            }
        }

        return $proceed($carrierCode, $request);
    }
}
