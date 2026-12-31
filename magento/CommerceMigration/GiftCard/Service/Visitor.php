<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;

/**
 * Who is asking, for counting wrong codes.
 */
class Visitor
{
    /** @var \Magento\Framework\HTTP\PhpEnvironment\RemoteAddress */
    private RemoteAddress $remoteAddress;

    /** @var \Magento\Customer\Model\Session */
    private CustomerSession $customerSession;

    /**
     * Constructor.
     *
     * @param RemoteAddress $remoteAddress
     * @param CustomerSession $customerSession
     */
    public function __construct(RemoteAddress $remoteAddress, CustomerSession $customerSession)
    {
        $this->remoteAddress = $remoteAddress;
        $this->customerSession = $customerSession;
    }

    /**
     * Identify.
     *
     * @return string[]
     */
    public function identify(): array
    {
        $customerId = (int) $this->customerSession->getCustomerId();

        return [
            'ip ' . (string) $this->remoteAddress->getRemoteAddress(),
            $customerId > 0 ? 'customer ' . $customerId : '',
        ];
    }
}
