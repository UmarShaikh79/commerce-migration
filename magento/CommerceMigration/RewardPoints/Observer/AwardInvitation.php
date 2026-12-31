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
use CommerceMigration\RewardPoints\Service\AwardService;
use CommerceMigration\RewardPoints\Service\PointsService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Points for the customer whose invitation was accepted.
 */
class AwardInvitation implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var AwardService */
    private AwardService $awards;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param AwardService $awards
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(Config $config, AwardService $awards, StoreManagerInterface $storeManager)
    {
        $this->config = $config;
        $this->awards = $awards;
        $this->storeManager = $storeManager;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $invitation = (array) $observer->getEvent()->getData('invitation');
        $websiteId = (int) $this->storeManager->getStore((int) $invitation['store_id'])->getWebsiteId();
        $change = new Change(
            $this->config->number('points/invitation_customer', $websiteId),
            PointsService::INVITATION_CUSTOMER,
            '',
            (int) $invitation['invitation_id'],
            0.0,
            '',
            ['email' => $invitation['email']]
        );
        $limit = $this->config->number('points/invitation_customer_limit', $websiteId);
        $this->awards->award((int) $invitation['customer_id'], $websiteId, $change, $limit);
    }
}
