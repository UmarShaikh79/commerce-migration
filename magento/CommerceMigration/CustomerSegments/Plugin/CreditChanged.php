<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Plugin;

use CommerceMigration\CustomerSegments\Model\ResourceModel\Membership;
use Magento\Framework\Event\ManagerInterface;

/**
 * Store credit segments are matched again when a balance changes.
 */
class CreditChanged
{
    /** @var Membership */
    private Membership $membership;

    /** @var ManagerInterface */
    private ManagerInterface $events;

    /**
     * Constructor.
     *
     * @param Membership $membership
     * @param ManagerInterface $events
     */
    public function __construct(Membership $membership, ManagerInterface $events)
    {
        $this->membership = $membership;
        $this->events = $events;
    }

    /**
     * After an amount is written.
     *
     * @param object $subject
     * @param mixed $result
     * @param int $balanceId
     * @return mixed
     */
    public function afterWriteAmount(object $subject, $result, $balanceId)
    {
        $customerId = $this->membership->balanceOwner((int) $balanceId);
        if ($customerId) {
            $this->events->dispatch('customer_balance_save_commit_after', [
                'data_object' => new \Magento\Framework\DataObject(['customer_id' => $customerId]),
            ]);
        }

        return $result;
    }
}
