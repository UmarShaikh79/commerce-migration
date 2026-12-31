<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use CommerceMigration\RewardPoints\Service\VoidService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A refund takes back what the order earned.
 */
class VoidOnRefund implements ObserverInterface
{
    /** @var VoidService */
    private VoidService $voids;

    /**
     * Constructor.
     *
     * @param VoidService $voids
     */
    public function __construct(VoidService $voids)
    {
        $this->voids = $voids;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('creditmemo')->getOrder();
        $this->voids->purchase($order);
        $this->voids->promotion($order);
    }
}
