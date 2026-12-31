<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use CommerceMigration\RewardPoints\Service\AwardService;
use CommerceMigration\RewardPoints\Service\PointsService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Points for the inviter when the invited customer pays an order.
 */
class AwardInvitationOrder implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var AwardService */
    private AwardService $awards;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var Points */
    private Points $resource;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param AwardService $awards
     * @param StoreManagerInterface $storeManager
     * @param Points $resource
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        AwardService $awards,
        StoreManagerInterface $storeManager,
        Points $resource,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->awards = $awards;
        $this->storeManager = $storeManager;
        $this->resource = $resource;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $invoice = $observer->getEvent()->getData('invoice');
        $order = $invoice->getOrder();
        // Only a new invoice that leaves nothing to pay.
        if ($invoice->getOrigData('entity_id')) {
            return;
        }

        if ((float) $order->getBaseTotalDue() > 0.0001) {
            return;
        }

        try {
            $invitation = $this->resource->invitationOf((int) $order->getCustomerId());
            if (empty($invitation['customer_id'])) {
                return;
            }

            $websiteId = (int) $this->storeManager->getStore($order->getStoreId())->getWebsiteId();
            $everyOrder = $this->config->text('points/invitation_order_frequency', $websiteId) === '*';
            $change = new Change(
                $this->config->number('points/invitation_order', $websiteId),
                PointsService::INVITATION_ORDER,
                '',
                $everyOrder ? null : (int) $invitation['invitation_id'],
                0.0,
                '',
                ['email' => $invitation['email']]
            );
            $limit = $this->config->number('points/invitation_order_limit', $websiteId);
            $this->awards->award((int) $invitation['customer_id'], $websiteId, $change, $limit);
        } catch (\Exception $exception) {
            $message = 'Reward points not added for an invitation';
            $this->logger->error($message . ': ' . $exception->getMessage(), ['exception' => $exception]);
        }
    }
}
