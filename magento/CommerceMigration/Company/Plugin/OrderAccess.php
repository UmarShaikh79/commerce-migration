<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Service\OrderVisibility;
use Magento\Customer\Model\Session;
use Magento\Sales\Controller\AbstractController\OrderViewAuthorizationInterface;
use Magento\Sales\Model\Order;

/**
 * Viewing, printing and reordering follow the company rights.
 */
class OrderAccess
{
    /** @var OrderVisibility */
    private OrderVisibility $visibility;

    /** @var Session */
    private Session $session;

    /**
     * Constructor.
     *
     * @param OrderVisibility $visibility
     * @param Session $session
     */
    public function __construct(
        OrderVisibility $visibility,
        Session $session
    ) {
        $this->visibility = $visibility;
        $this->session = $session;
    }

    /**
     * Runs after canView().
     *
     * @param OrderViewAuthorizationInterface $subject
     * @param bool $result
     * @param Order $order
     * @return bool
     */
    public function afterCanView(OrderViewAuthorizationInterface $subject, $result, Order $order)
    {
        $customerId = (int) $this->session->getCustomerId();
        $ownerId = (int) $order->getCustomerId();
        if ($ownerId === $customerId) {
            return $result && $this->visibility->canViewOwn($customerId);
        }

        return $result || $this->visibility->canViewOthers($customerId, $ownerId);
    }
}
