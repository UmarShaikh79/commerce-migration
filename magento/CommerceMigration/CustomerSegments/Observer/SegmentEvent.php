<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Observer;

use CommerceMigration\CustomerSegments\Service\MembershipService;
use Magento\Customer\Model\Session;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * Matches the segments that listen to an event. A failure never stops what the customer was doing.
 */
class SegmentEvent implements ObserverInterface
{
    /** Events about the customer's own record. */
    private const CUSTOMER_EVENTS = [
        'customer_save_commit_after',
        'customer_address_save_commit_after',
        'customer_address_delete_commit_after',
        'customer_balance_save_commit_after',
    ];

    /** @var MembershipService */
    private MembershipService $membership;

    /** @var Session */
    private Session $session;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param MembershipService $membership
     * @param Session $session
     * @param LoggerInterface $logger
     */
    public function __construct(MembershipService $membership, Session $session, LoggerInterface $logger)
    {
        $this->membership = $membership;
        $this->session = $session;
        $this->logger = $logger;
    }

    /**
     * On the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $event = (string) $observer->getEvent()->getName();
        try {
            $customerId = $this->customerOf($observer);
            if (in_array($event, self::CUSTOMER_EVENTS, true)) {
                $customerId && $this->membership->onCustomerEvent($event, $customerId);

                return;
            }

            $this->membership->onEvent($event, $customerId ?: (int) $this->session->getCustomerId());
        } catch (\Exception $exception) {
            $this->logger->error('Segments not recorded after ' . $event . '.', ['exception' => $exception]);
        }
    }

    /**
     * The customer the event is about, 0 when it names none.
     *
     * @param Observer $observer
     * @return int
     */
    private function customerOf(Observer $observer): int
    {
        $event = $observer->getEvent();
        foreach (['customer', 'customer_address', 'order', 'quote', 'data_object'] as $key) {
            $object = $event->getData($key);
            if (!is_object($object)) {
                continue;
            }

            $isCustomer = $key === 'customer' || $object instanceof \Magento\Customer\Model\Customer;

            return (int) ($isCustomer ? $object->getId() : $object->getCustomerId());
        }

        return 0;
    }
}
