<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Service;

use CommerceMigration\CustomerSegments\Service\VisitorSegments;
use CommerceMigration\DynamicBlocks\Data\Visitor;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads the visitor of the current request from the session.
 */
class VisitorReader
{
    /** @var VisitorSegments */
    private VisitorSegments $segments;

    /** @var CheckoutSession */
    private CheckoutSession $checkoutSession;

    /** @var CustomerSession */
    private CustomerSession $customerSession;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param VisitorSegments $segments
     * @param CheckoutSession $checkoutSession
     * @param CustomerSession $customerSession
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        VisitorSegments $segments,
        CheckoutSession $checkoutSession,
        CustomerSession $customerSession,
        StoreManagerInterface $stores
    ) {
        $this->segments = $segments;
        $this->checkoutSession = $checkoutSession;
        $this->customerSession = $customerSession;
        $this->stores = $stores;
    }

    /**
     * The visitor.
     *
     * @return Visitor
     */
    public function read(): Visitor
    {
        $rules = '';
        if ($this->checkoutSession->getQuoteId()) {
            $rules = (string) $this->checkoutSession->getQuote()->getAppliedRuleIds();
        }

        return new Visitor(
            $this->segments->get(),
            array_values(array_filter(array_map('intval', explode(',', $rules)))),
            (int) $this->stores->getStore()->getWebsiteId(),
            (int) $this->customerSession->getCustomerGroupId()
        );
    }
}
